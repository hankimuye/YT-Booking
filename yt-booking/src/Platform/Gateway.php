<?php
declare(strict_types=1);
namespace YTBooking\Platform;
if (!defined('ABSPATH')) { exit; }

/** Internal typed command identity. Digests must be server-derived by the authorized service
 * (M01-B); no raw guest data or bearer secrets accepted here. */
final class CommandIdentity
{
    public function __construct(public readonly string $scope,public readonly string $keyHash,public readonly string $fingerprint)
    {
        PlatformFailure::require(preg_match('/^[a-z][a-z0-9_.:-]{0,95}$/D',$scope)===1 &&
            preg_match('/^[a-f0-9]{64}$/D',$keyHash)===1 && preg_match('/^[a-f0-9]{64}$/D',$fingerprint)===1,'command_identity_invalid');
    }
}

/** Last-lock idempotency repository. Invocation requires upstream fresh authorization
 * and lock-order enforcement; no WP handler calls this for business work in M01-A. */
final class CommandKeys
{
    private string $table;
    public function __construct(private readonly Session $session,Schema $schema) { $this->table=$schema->table('command_keys'); }
    public static function match(array $row,CommandIdentity $id): array
    {
        PlatformFailure::require(is_string($row['input_fingerprint']??null) && hash_equals($id->fingerprint,$row['input_fingerprint']),'command_fingerprint_conflict');
        $out=$row['outcome_code']??null; $ref=$row['result_reference']??null;
        self::validateOutcome($out,$ref);
        return ['outcome_code'=>$out,'result_reference'=>$ref];
    }
    private static function validateOutcome(mixed $outcome,mixed $ref): void
    {
        PlatformFailure::require(is_string($outcome) && preg_match('/^[a-z][a-z0-9_]{0,47}$/D',$outcome)===1 &&
            ($ref===null || is_string($ref) && preg_match('/^[A-Za-z0-9_.:-]{1,128}$/D',$ref)===1),'command_result_invalid');
    }
    public function lookup(CommandIdentity $id): ?array
    {
        PlatformFailure::require($this->session->inTransaction(),'command_transaction_required');
        $rows=$this->session->rows("SELECT input_fingerprint,outcome_code,result_reference FROM {$this->table} WHERE command_scope=? AND key_hash=? FOR UPDATE",[$id->scope,$id->keyHash]);
        PlatformFailure::require(count($rows)<=1,'command_identity_collision');
        return $rows?self::match($rows[0],$id):null;
    }
    public function record(CommandIdentity $id,string $outcome,?string $ref): void
    {
        PlatformFailure::require($this->session->inTransaction(),'command_transaction_required');
        self::validateOutcome($outcome,$ref);
        // No generic retry/upsert: concurrent insert conflict rolls entire transaction back.
        PlatformFailure::require($this->session->change("INSERT INTO {$this->table} (command_scope,key_hash,input_fingerprint,outcome_code,result_reference,created_at_utc,expiry_at_utc) VALUES (?,?,?,?,?,UTC_TIMESTAMP(6),NULL)",
            [$id->scope,$id->keyHash,$id->fingerprint,$outcome,$ref])===1,'command_insert_failed');
    }
}

final class Gateway
{
    // Deliberate compile-time deny until capability registry, audit/outbox and foundation approval.
    public const BUSINESS_ENABLED=false;
    public static function requireGate(Session $s,Schema $schema,string $state='ready'): void
    {
        PlatformFailure::require($s->inTransaction(),'gate_transaction_required');
        $rows=$s->rows('SELECT singleton_id,schema_version,state,generation FROM '.$schema->table('runtime_gate').' WHERE singleton_id=1 LOCK IN SHARE MODE');
        PlatformFailure::require(count($rows)===1 && (int)$rows[0]['singleton_id']===1 &&
            (int)$rows[0]['schema_version']===Schema::VERSION && $rows[0]['state']===$state && (int)$rows[0]['generation']>0,'schema_not_ready');
    }
    /** Only internal, locally qualified writer. No remote test opt-in, no route.
     * Authorization, lock ladder and atomic audit/outbox remain mandatory before enabling. */
    public static function transaction(Schema $schema,callable $work): mixed
    {
        PlatformFailure::require(self::BUSINESS_ENABLED,'business_commands_disabled');
        $s=Writer::open();
        try {
            $s->begin(); self::requireGate($s,$schema);
            $result=$work($s); $s->commit(); return $result;
        } catch (\Throwable $e) {
            // Unknown commit is NOT retried. Caller reconciles via fresh authorized command-key lookup when built.
            $s->rollback(); throw $e;
        } finally { $s->close(); }
    }

    /** Fixed synthetic proof, on staging only after explicit install.
     * Shared gate locked on provisioning, no booking data, never commits the fixture. */
    public static function qualifyCommandKeys(Schema $schema,bool $transip): array
    {
        $s=Writer::open($transip);
        $key=new CommandIdentity('m01a.synthetic',hash('sha256','m01a-fixed-key'),hash('sha256','m01a-fixed-input'));
        $conflict=new CommandIdentity($key->scope,$key->keyHash,hash('sha256','different-synthetic-input'));
        $checks=[];
        try {
            $s->begin(); self::requireGate($s,$schema,'provisioning');
            $repo=new CommandKeys($s,$schema);
            PlatformFailure::require($repo->lookup($key)===null,'command_fixture_preexisting');
            $repo->record($key,'synthetic_ok','fixture:one');
            PlatformFailure::require($repo->lookup($key)===['outcome_code'=>'synthetic_ok','result_reference'=>'fixture:one'],'command_replay_failed');
            $checks['command_same_fingerprint']='ready';
            try { $repo->lookup($conflict); throw new PlatformFailure('command_conflict_not_rejected'); }
            catch (PlatformFailure $e) { if ($e->reason!=='command_fingerprint_conflict') { throw $e; } }
            $checks['command_conflicting_fingerprint']='ready';
            // No committed fixture remains; column/index metadata verifies the key contract.
            $s->rollback();
            $s->begin(); self::requireGate($s,$schema,'provisioning');
            PlatformFailure::require($repo->lookup($key)===null,'command_rollback_failed');
            $s->rollback();
            $checks['command_rollback']='ready';
            // Ready-only gateway is deliberately closed, even on successful provisioning.
            try { self::transaction($schema,static fn()=>throw new PlatformFailure('unexpected_business_execution')); }
            catch (PlatformFailure $e) {
                PlatformFailure::require($e->reason==='business_commands_disabled','gateway_guard_failed');
                $checks['business_gateway_denied']='ready';
            }
            PlatformFailure::require(isset($checks['business_gateway_denied']),'gateway_guard_failed');
            return $checks;
        } finally {
            try { $s->rollback(); } finally { $s->close(); }
        }
    }
}
