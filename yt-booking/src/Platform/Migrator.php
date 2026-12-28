<?php
declare(strict_types=1);
namespace YTBooking\Platform;
if (!defined('ABSPATH')) { exit; }

/** No destructive repair. One connection/named lock across nontransactional DDL. */
final class Migrator
{
    private string $lock;
    private bool $held=false;
    private bool $gateChanged=false;
    private ?int $generation=null;
    private ?array $active=null;
    private array $checks=[];
    private float $start;
    public function __construct(private readonly Session $s,private readonly Schema $schema)
    {
        $this->lock=$schema->lockName();
        $this->start=microtime(true);
    }
    private function t(string $suffix): string { return $this->schema->table($suffix); }
    private function owns(): void
    {
        PlatformFailure::require($this->held && (int)$this->s->value('SELECT IS_USED_LOCK(?)',[$this->lock])===$this->s->id,'migration_lock_lost');
    }
    private function bounded(): void
    {
        $this->owns();
        PlatformFailure::require(microtime(true)-$this->start<18,'resume_required');
    }
    private function ensureTable(array $t,bool $mayCreate): void
    {
        $this->bounded();
        if (!$this->schema->exists($this->s,$t)) {
            PlatformFailure::require($mayCreate,'applied_table_missing');
            $this->owns(); $this->s->control($this->schema->ddl($t)); $this->owns();
        }
        PlatformFailure::require($this->schema->exists($this->s,$t),'schema_verification_failed');
    }
    private function gate(): array
    {
        $r=$this->s->rows('SELECT singleton_id,schema_version,state,generation FROM '.$this->t('runtime_gate').' FOR UPDATE');
        PlatformFailure::require(count($r)===1 && (int)$r[0]['singleton_id']===1 && (int)$r[0]['generation']>0 &&
            (int)$r[0]['schema_version']>=0 && (int)$r[0]['schema_version']<=Schema::VERSION &&
            in_array($r[0]['state'],['provisioning','migrating','blocked'],true),'incompatible_gate');
        return $r[0];
    }
    private function startGate(): int
    {
        $this->s->begin();
        try {
            $gate=$this->gate(); $old=(int)$gate['generation'];
            PlatformFailure::require($old<PHP_INT_MAX,'generation_overflow');
            $this->generation=$old+1;
            PlatformFailure::require($this->s->change('UPDATE '.$this->t('runtime_gate')." SET state='migrating',generation=?,updated_at_utc=UTC_TIMESTAMP(6),failure_code=NULL WHERE singleton_id=1 AND generation=?",[$this->generation,$old])===1,'gate_update_failed');
            $this->s->commit();
            $this->gateChanged=true;
            return (int)$gate['schema_version'];
        } catch (\Throwable $e) { $this->s->rollback(); throw $e; }
    }
    private function journal(array $m): ?array
    {
        $r=$this->s->rows('SELECT migration_id,checksum,target_version,state,attempt_count,last_verified_step FROM '.$this->t('schema_migrations').' WHERE migration_id=?',[$m['id']]);
        PlatformFailure::require(count($r)<=1,'journal_identity_mismatch');
        if (!$r) { return null; }
        $j=$r[0];
        PlatformFailure::require(hash_equals($m['checksum'],$j['checksum']) && (int)$j['target_version']===$m['target_version'] &&
            (int)$j['attempt_count']>0 && in_array($j['state'],['started','failed','applied'],true),'journal_checksum_or_state_mismatch');
        $steps=array_column($m['tables'],'suffix');
        PlatformFailure::require($j['last_verified_step']===null || in_array($j['last_verified_step'],$steps,true),'journal_step_mismatch');
        if ($j['state']==='applied') { PlatformFailure::require($j['last_verified_step']===end($steps),'applied_journal_incomplete'); }
        return $j;
    }
    private function beginJournal(array $m,?array $j): void
    {
        $this->owns();
        $t=$this->t('schema_migrations');
        if (!$j) {
            PlatformFailure::require($this->s->change("INSERT INTO $t (migration_id,checksum,target_version,state,attempt_count,last_verified_step,started_at_utc,updated_at_utc,completed_at_utc,failure_code) VALUES (?,?,?,'started',1,NULL,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6),NULL,NULL)",[$m['id'],$m['checksum'],$m['target_version']])===1,'journal_insert_failed');
        } else {
            PlatformFailure::require((int)$j['attempt_count']<4294967295,'journal_attempt_overflow');
            PlatformFailure::require($this->s->change("UPDATE $t SET state='started',attempt_count=attempt_count+1,updated_at_utc=UTC_TIMESTAMP(6),failure_code=NULL WHERE migration_id=? AND checksum=? AND state<>'applied'",[$m['id'],$m['checksum']])===1,'journal_update_failed');
        }
        $this->active=$m;
    }
    private function recordStep(array $m,string $suffix): void
    {
        $this->owns();
        $this->s->change('UPDATE '.$this->t('schema_migrations')." SET last_verified_step=?,updated_at_utc=UTC_TIMESTAMP(6) WHERE migration_id=? AND checksum=? AND state='started'",[$suffix,$m['id'],$m['checksum']]);
        PlatformFailure::require($this->journal($m)['last_verified_step']===$suffix,'journal_step_failed');
    }
    private function finish(array $m): void
    {
        $this->owns(); $this->s->begin();
        try {
            $gate=$this->gate();
            PlatformFailure::require($gate['state']==='migrating' && (int)$gate['generation']===$this->generation &&
                (int)$gate['schema_version']===$m['target_version']-1,'gate_version_changed');
            PlatformFailure::require($this->s->change('UPDATE '.$this->t('schema_migrations')." SET state='applied',completed_at_utc=UTC_TIMESTAMP(6),updated_at_utc=UTC_TIMESTAMP(6),failure_code=NULL WHERE migration_id=? AND checksum=? AND state='started'",[$m['id'],$m['checksum']])===1,'journal_complete_failed');
            PlatformFailure::require($this->s->change('UPDATE '.$this->t('runtime_gate').' SET schema_version=?,updated_at_utc=UTC_TIMESTAMP(6) WHERE singleton_id=1 AND generation=?',[$m['target_version'],$this->generation])===1,'gate_version_update_failed');
            $this->s->commit(); $this->active=null;
        } catch (\Throwable $e) { $this->s->rollback(); throw $e; }
    }
    private function block(string $reason): void
    {
        if (!$this->gateChanged) { return; }
        // On lost/ambiguous session no retry; earlier committed migrating remains closed.
        try {
            $this->s->rollback(); $this->owns();
            if ($this->active!==null) {
                $m=$this->active;
                $this->s->change('UPDATE '.$this->t('schema_migrations')." SET state='failed',failure_code=?,updated_at_utc=UTC_TIMESTAMP(6) WHERE migration_id=? AND checksum=? AND state='started'",[$reason,$m['id'],$m['checksum']]);
            }
            $this->s->change('UPDATE '.$this->t('runtime_gate')." SET state='blocked',failure_code=?,updated_at_utc=UTC_TIMESTAMP(6) WHERE singleton_id=1 AND generation=? AND state='migrating'",[$reason,$this->generation]);
        } catch (\Throwable $ignored) {}
    }
    public function run(): array
    {
        try {
            $ms=Schema::manifests(); $this->checks['manifest']='ready';
            PlatformFailure::require((int)$this->s->value('SELECT GET_LOCK(?,2)',[$this->lock])===1,'migration_lock_busy');
            $this->held=true; $this->owns(); $this->checks['named_lock']='ready';
            $tables=array_merge(...array_column($ms,'tables'));
            $present=[];
            foreach ($tables as $t) { $present[$t['suffix']]=$this->schema->exists($this->s,$t); }
            // Preflight all known names before any DDL; never adopt unknown schemas.
            if (!$present['runtime_gate']) {
                PlatformFailure::require(!in_array(true,$present,true),'orphaned_schema_requires_review');
            }
            $this->checks['collision_preflight']='ready';
            $this->ensureTable($tables[0],true);
            $g=$this->t('runtime_gate');
            if ((int)$this->s->value("SELECT COUNT(*) FROM $g")===0) {
                PlatformFailure::require(!in_array(true,array_slice($present,1),true),'orphaned_schema_requires_review');
                $this->owns();
                PlatformFailure::require($this->s->change("INSERT INTO $g (singleton_id,schema_version,state,generation,updated_at_utc,failure_code) VALUES (1,0,'provisioning',1,UTC_TIMESTAMP(6),NULL)")===1,'gate_seed_failed');
            }
            // Drain prior shared gate and persist migrating before DDL of journal/effects.
            $version=$this->startGate(); $this->checks['exclusive_gate']='ready';
            $this->ensureTable($tables[1],$version===0);
            $jtable=$this->t('schema_migrations');
            $existing=$this->s->rows("SELECT migration_id FROM $jtable");
            foreach ($existing as $j) {
                PlatformFailure::require(array_key_exists($j['migration_id'],Schema::MIGRATIONS),'unexpected_migration');
            }
            foreach ($ms as $m) {
                $this->bounded(); $j=$this->journal($m);
                $already=$m['target_version']<=$version;
                PlatformFailure::require($already===($j!==null && $j['state']==='applied'),'journal_gate_version_mismatch');
                if (!$already) {
                    PlatformFailure::require($m['target_version']===$version+1,'migration_order_mismatch');
                    $this->beginJournal($m,$j);
                }
                // Recheck previously journaled schema (missing verified tables block, only unverified DDL can resume).
                $verified=$j && $j['last_verified_step']!==null ? array_search($j['last_verified_step'],array_column($m['tables'],'suffix'),true) : -1;
                foreach ($m['tables'] as $n=>$t) {
                    $this->ensureTable($t,!$already && $n>$verified);
                    if ($t['suffix']==='inventory_guard') {
                        $ig=$this->t('inventory_guard');
                        $rows=$this->s->rows("SELECT singleton_id,generation FROM $ig");
                        if (!$rows && !$already && $n>$verified) {
                            $this->owns();
                            PlatformFailure::require($this->s->change("INSERT INTO $ig (singleton_id,generation,updated_at_utc) VALUES (1,1,UTC_TIMESTAMP(6))")===1,'inventory_guard_seed_failed');
                        }
                        $rows=$this->s->rows("SELECT singleton_id,generation FROM $ig");
                        PlatformFailure::require(count($rows)===1 && (int)$rows[0]['singleton_id']===1 && (int)$rows[0]['generation']>0,'inventory_guard_invalid');
                    }
                    if (!in_array($t['suffix'],['runtime_gate','schema_migrations','inventory_guard'],true)) {
                        // No business rows are permitted in this alpha revision; do not erase anything.
                        PlatformFailure::require((int)$this->s->value('SELECT COUNT(*) FROM '.$this->t($t['suffix']))===0,'unexpected_business_rows');
                    }
                    if (!$already && $n>$verified) { $this->recordStep($m,$t['suffix']); }
                    $this->checks['table_'.$t['suffix']]='ready';
                }
                if (!$already) { $this->finish($m); $version=$m['target_version']; }
                $this->checks['migration_'.$m['target_version']]='ready';
            }
            $this->owns();
            // M01-B capability registry and audit/outbox precede any ready/business state.
            $this->s->begin();
            $gate=$this->gate();
            PlatformFailure::require((int)$gate['schema_version']===Schema::VERSION && (int)$gate['generation']===$this->generation && $gate['state']==='migrating','completion_gate_mismatch');
            PlatformFailure::require($this->s->change("UPDATE $g SET state='provisioning',failure_code=NULL,updated_at_utc=UTC_TIMESTAMP(6) WHERE singleton_id=1 AND generation=?",[$this->generation])===1,'completion_gate_failed');
            $this->s->commit(); $this->gateChanged=false;
            $this->checks['foundation_gate_closed']='ready';
            return ['outcome'=>'foundation_schema_verified','schema_version'=>Schema::VERSION,'gate'=>'provisioning','checks'=>$this->checks];
        } catch (\Throwable $e) {
            $code=$e instanceof PlatformFailure?$e->reason:'foundation_internal_error';
            $this->block($code);
            return ['outcome'=>'blocked','failure_code'=>$code,'checks'=>$this->checks];
        } finally {
            if ($this->held) { try { $this->owns(); $this->s->value('SELECT RELEASE_LOCK(?)',[$this->lock]); } catch (\Throwable $ignored) {} }
            $this->s->close();
        }
    }
}
