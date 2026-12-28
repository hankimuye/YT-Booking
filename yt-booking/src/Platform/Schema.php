<?php
declare(strict_types=1);
namespace YTBooking\Platform;
if (!defined('ABSPATH')) { exit; }

final class Schema
{
    public const VERSION=2;
    public const MIGRATIONS=[
        '0001-platform-bootstrap'=>'86c68e695b026e916519295034baaabf6c2314964b563d99c5d48a64440e4be3',
        '0002-platform-effects'=>'fe3e8da8446c93846fe2cc7c31cf03e15039966a72a7bef5b30a35b11806af6a',
    ];
    private const SUFFIXES=['runtime_gate','schema_migrations','command_keys','inventory_guard','outbox','jobs','job_attempts','audit_events','abuse_buckets'];
    public readonly string $base;
    public function __construct(string $prefix)
    {
        PlatformFailure::require(preg_match('/^[a-zA-Z0-9_]+$/D',$prefix)===1 && strlen($prefix)+4+strlen('schema_migrations')<=64,'invalid_site_prefix');
        $this->base=$prefix.'ytb_';
    }
    public static function identifier(string $name): string
    {
        PlatformFailure::require(strlen($name)<=64 && preg_match('/^[A-Za-z0-9_]+$/D',$name)===1,'invalid_identifier');
        return '`'.$name.'`';
    }
    public function name(string $suffix): string
    {
        PlatformFailure::require(in_array($suffix,self::SUFFIXES,true),'unknown_table');
        return $this->base.$suffix;
    }
    public function table(string $suffix): string { return self::identifier($this->name($suffix)); }
    public function fkName(string $suffix,string $column): string
    {
        return 'ytb_fk_'.substr(hash('sha256',strtolower($this->name($suffix)).':'.$column),0,40);
    }
    public static function manifests(): array
    {
        $all=[];$seen=[];
        foreach (self::MIGRATIONS as $id=>$sha) {
            $path=dirname(__DIR__,2).'/migrations/'.$id.'.json';
            $raw=is_readable($path)?file_get_contents($path,false,null,0,65537):false;
            PlatformFailure::require(is_string($raw) && strlen($raw)<=65536 && hash_equals($sha,hash('sha256',$raw)),'migration_checksum_mismatch');
            $m=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
            PlatformFailure::require(is_array($m) && $m['id']===$id && $m['target_version']===count($all)+1,'migration_manifest_invalid');
            foreach ($m['tables'] as $t) { $seen[]=$t['suffix']; }
            $all[]=$m+['checksum'=>$sha];
        }
        PlatformFailure::require($seen===self::SUFFIXES,'migration_manifest_order_invalid');
        return $all;
    }
    private static function type(string $t): array
    {
        if (str_ends_with($t,' ascii')) { return [substr($t,0,-6),'ascii_bin',' CHARACTER SET ascii COLLATE ascii_bin']; }
        return [$t,$t==='mediumtext'?'utf8mb4_unicode_ci':null,''];
    }
    private static function normalizedType(string $type): string
    {
        return preg_replace('/^(tinyint|int|bigint)\(\d+\)( unsigned)?$/D','$1$2',strtolower($type));
    }
    public function marker(string $suffix): string { return 'yt-booking:foundation-v1:'.$suffix; }
    public function ddl(array $t): string
    {
        $parts=[];
        foreach ($t['columns'] as $c) {
            [$sql,,$charset]=self::type($c['type']);
            $parts[]=self::identifier($c['name']).' '.$sql.$charset.($c['nullable']?' NULL':' NOT NULL').($c['auto']?' AUTO_INCREMENT':'');
        }
        foreach ($t['indexes'] as $i) {
            $kind=$i['name']==='PRIMARY'?'PRIMARY KEY':($i['unique']?'UNIQUE KEY ':'KEY ').self::identifier($i['name']);
            $parts[]=$kind.' ('.implode(',',array_map([self::class,'identifier'],$i['columns'])).')';
        }
        foreach ($t['foreign'] as $f) {
            $parts[]='CONSTRAINT '.self::identifier($this->fkName($t['suffix'],$f['column'])).' FOREIGN KEY ('.self::identifier($f['column']).') REFERENCES '.
                $this->table($f['parent']).' ('.self::identifier($f['parent_column']).') ON DELETE RESTRICT ON UPDATE RESTRICT';
        }
        return 'CREATE TABLE '.$this->table($t['suffix']).' ('.implode(',',$parts).") ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='".$this->marker($t['suffix'])."'";
    }
    /** Exact metadata predicate, not merely absence or a matching table name. */
    public function exists(Session $s,array $t): bool
    {
        $name=$this->name($t['suffix']);
        $meta=$s->rows('SELECT ENGINE engine,TABLE_COLLATION coll,TABLE_COMMENT marker,TABLE_TYPE kind FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$name]);
        if (!$meta) { return false; }
        PlatformFailure::require(count($meta)===1 && $meta[0]['kind']==='BASE TABLE' && strcasecmp((string)$meta[0]['engine'],'InnoDB')===0 &&
            $meta[0]['coll']==='utf8mb4_unicode_ci' && $meta[0]['marker']===$this->marker($t['suffix']),'schema_table_collision');
        $cols=$s->rows('SELECT COLUMN_NAME cname,COLUMN_TYPE ctype,IS_NULLABLE nullable,COLLATION_NAME coll,EXTRA extra,COLUMN_DEFAULT defval FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION',[$name]);
        PlatformFailure::require(count($cols)===count($t['columns']),'schema_columns_mismatch');
        foreach ($t['columns'] as $n=>$c) {
            [$type,$coll]=self::type($c['type']); $actual=$cols[$n];
            PlatformFailure::require($actual['cname']===$c['name'] && self::normalizedType($actual['ctype'])===$type &&
                $actual['nullable']===($c['nullable']?'YES':'NO') && $actual['coll']===$coll &&
                strtolower($actual['extra'])===($c['auto']?'auto_increment':'') &&
                ($actual['defval']===null || ($c['nullable'] && $actual['defval']==='NULL')),'schema_columns_mismatch');
        }
        $rows=$s->rows('SELECT INDEX_NAME iname,NON_UNIQUE nonunique,SEQ_IN_INDEX seq,COLUMN_NAME cname,SUB_PART subpart,INDEX_TYPE itype FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY INDEX_NAME,SEQ_IN_INDEX',[$name]);
        $actual=[];
        foreach ($rows as $r) {
            PlatformFailure::require($r['subpart']===null && $r['itype']==='BTREE' && is_string($r['cname']),'schema_index_mismatch');
            $key=$r['iname'];
            if (!isset($actual[$key])) { $actual[$key]=['unique'=>(int)$r['nonunique']===0,'columns'=>[]]; }
            PlatformFailure::require((int)$r['seq']===count($actual[$key]['columns'])+1 && $actual[$key]['unique']===((int)$r['nonunique']===0),'schema_index_mismatch');
            $actual[$key]['columns'][]=$r['cname'];
        }
        $expected=[]; foreach ($t['indexes'] as $i) { $expected[$i['name']]=['unique'=>$i['unique'],'columns'=>$i['columns']]; }
        ksort($actual);ksort($expected);
        PlatformFailure::require($actual===$expected,'schema_index_mismatch');
        $fk=$s->rows('SELECT k.CONSTRAINT_NAME cname,k.COLUMN_NAME col,k.REFERENCED_TABLE_SCHEMA parent_schema,k.REFERENCED_TABLE_NAME parent_table,k.REFERENCED_COLUMN_NAME parent_col,r.UPDATE_RULE urule,r.DELETE_RULE drule FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME AND r.TABLE_NAME=k.TABLE_NAME WHERE k.TABLE_SCHEMA=DATABASE() AND k.TABLE_NAME=? AND k.REFERENCED_TABLE_NAME IS NOT NULL',[$name]);
        PlatformFailure::require(count($fk)===count($t['foreign']),'schema_foreign_key_mismatch');
        foreach ($t['foreign'] as $n=>$f) {
            $r=$fk[$n];
            PlatformFailure::require($r['cname']===$this->fkName($t['suffix'],$f['column']) && $r['col']===$f['column'] &&
                $r['parent_schema']===DB_NAME && $r['parent_table']===$this->name($f['parent']) && $r['parent_col']===$f['parent_column'] &&
                in_array($r['urule'],['RESTRICT','NO ACTION'],true) && in_array($r['drule'],['RESTRICT','NO ACTION'],true),'schema_foreign_key_mismatch');
        }
        // Prevent adopting an otherwise matching table with externally attached triggers.
        PlatformFailure::require((int)$s->value('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE=?',[$name])===0,'schema_trigger_collision');
        return true;
    }
    public function lockName(): string { return 'ytb_migrate_'.substr(hash('sha256',DB_NAME."\0".strtolower($this->base)),0,48); }
}
