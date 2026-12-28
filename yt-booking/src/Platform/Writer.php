<?php
declare(strict_types=1);
namespace YTBooking\Platform;
if (!defined('ABSPATH')) { exit; }

final class PlatformFailure extends \RuntimeException
{
    public function __construct(public readonly string $reason) { parent::__construct($reason); }
    public static function require(bool $ok,string $reason): void { if (!$ok) { throw new self($reason); } }
}

/** One short-lived, explicitly pinned connection; no reconnect or transparent retry. */
final class Session
{
    private ?\mysqli $db;
    public readonly int $id;
    private bool $transaction = false;
    public function __construct(\mysqli $db)
    {
        $this->db=$db;
        $this->id=(int)self::rawRows($db,'SELECT CONNECTION_ID() AS sid')[0]['sid'];
        PlatformFailure::require($this->id>0,'session_identity_missing');
    }
    public static function rawRows(\mysqli $db,string $sql): array
    {
        try {
            $r=@$db->query($sql);
            PlatformFailure::require($r instanceof \mysqli_result,'sql_read_failed');
            try { return $r->fetch_all(MYSQLI_ASSOC); } finally { $r->free(); }
        } catch (\mysqli_sql_exception $e) { throw new PlatformFailure('sql_read_failed'); }
    }
    private function pinned(): \mysqli
    {
        PlatformFailure::require($this->db!==null,'session_closed');
        $rows=self::rawRows($this->db,'SELECT CONNECTION_ID() AS sid');
        PlatformFailure::require((int)($rows[0]['sid']??0)===$this->id,'session_identity_changed');
        return $this->db;
    }
    /** Internal trusted SQL, caller values bound (never caller SQL). */
    private function prepared(string $sql,array $args,bool $read): array|int
    {
        $db=$this->pinned(); $stmt=null;
        try {
            $stmt=@$db->prepare($sql);
            PlatformFailure::require($stmt instanceof \mysqli_stmt,'sql_prepare_failed');
            PlatformFailure::require(@$stmt->execute($args),'sql_execute_failed');
            if (!$read) { return $stmt->affected_rows; }
            $r=$stmt->get_result();
            PlatformFailure::require($r instanceof \mysqli_result,'sql_read_failed');
            try { return $r->fetch_all(MYSQLI_ASSOC); } finally { $r->free(); }
        } catch (\mysqli_sql_exception $e) { throw new PlatformFailure('sql_execute_failed'); }
        finally { if ($stmt instanceof \mysqli_stmt) { $stmt->close(); } $this->pinned(); }
    }
    public function rows(string $sql,array $args=[]): array { return $this->prepared($sql,$args,true); }
    public function value(string $sql,array $args=[]): mixed
    {
        $r=$this->rows($sql,$args);
        PlatformFailure::require(count($r)===1 && count($r[0])===1,'unexpected_result');
        return reset($r[0]);
    }
    public function change(string $sql,array $args=[]): int { return $this->prepared($sql,$args,false); }
    /** Only fixed trusted lifecycle/DDL statements. DDL is forbidden during domain transactions. */
    public function control(string $sql): void
    {
        PlatformFailure::require(!$this->transaction,'control_inside_transaction');
        $this->queryControl($sql);
    }
    private function queryControl(string $sql): void
    {
        $db=$this->pinned();
        try { PlatformFailure::require(@$db->query($sql)===true,'sql_control_failed'); }
        catch (\mysqli_sql_exception $e) { throw new PlatformFailure('sql_control_failed'); }
        finally { $this->pinned(); }
    }
    public function begin(): void
    {
        PlatformFailure::require(!$this->transaction,'nested_transaction');
        $this->queryControl('START TRANSACTION'); $this->transaction=true;
    }
    public function inTransaction(): bool { return $this->transaction; }
    public function commit(): void
    {
        PlatformFailure::require($this->transaction,'no_transaction');
        // Even an error after server commit is ambiguous. Close, never retry.
        try { $this->queryControl('COMMIT'); $this->transaction=false; }
        catch (\Throwable $e) { $this->close(); throw new PlatformFailure('commit_outcome_unknown'); }
    }
    public function rollback(): void
    {
        if (!$this->transaction) { return; }
        try { $this->queryControl('ROLLBACK'); $this->transaction=false; }
        catch (\Throwable $e) { $this->close(); throw new PlatformFailure('rollback_unconfirmed'); }
    }
    public function close(): void
    {
        $db=$this->db; $this->db=null; $this->transaction=false;
        if ($db!==null) { try { @$db->close(); } catch (\Throwable $ignored) {} }
    }
}

final class Writer
{
    private const IDENTITY='SELECT DATABASE() db_name, @@hostname server_host, @@port server_port, @@server_id server_id, VERSION() server_version, @@read_only read_only';
    private static function identity(\mysqli $db): array
    {
        $rows=Session::rawRows($db,self::IDENTITY);
        PlatformFailure::require(count($rows)===1 && $rows[0]['db_name']===DB_NAME && (string)$rows[0]['read_only']==='0','writer_identity_unverified');
        $uuid=Session::rawRows($db,"SHOW VARIABLES LIKE 'server_uuid'");
        return $rows[0]+['uuid'=>$uuid[0]['Value']??null];
    }
    private static function transport(\mysqli $db,string $host,bool $test): bool
    {
        $ssl=Session::rawRows($db,"SHOW SESSION STATUS LIKE 'Ssl_cipher'");
        if (count($ssl)!==1 || ($ssl[0]['Value']??null)!=='') { return false; }
        if ($test) { return strcasecmp($db->host_info,$host.' via TCP/IP')===0; }
        $info=strtolower($db->host_info);
        return $host==='localhost' && str_contains($info,'unix socket') ||
            in_array($host,['localhost','127.0.0.1','::1','[::1]'],true) && str_contains($info,'tcp/ip');
    }
    /** Test-only exact provider transport is callable ONLY by explicit staging admin action.
     * Never use it in Gateway or normal activation. No custom TLS flag downgrade. */
    public static function open(bool $confirmedStagingTransip=false): Session
    {
        global $wpdb;
        PlatformFailure::require(PHP_INT_SIZE===8 && extension_loaded('mysqli') && extension_loaded('mysqlnd') &&
            function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_encrypt') && !is_multisite(),'platform_unsupported');
        PlatformFailure::require(is_object($wpdb) && get_class($wpdb)==='wpdb' && !file_exists(WP_CONTENT_DIR.'/db.php') &&
            (!defined('MYSQL_CLIENT_FLAGS') || MYSQL_CLIENT_FLAGS===0) &&
            in_array(strtolower((string)ini_get('mysqli.reconnect')),['','0','off','false'],true),'custom_database_transport_unsupported');
        PlatformFailure::require(defined('DB_HOST') && defined('DB_NAME') && defined('DB_USER') && defined('DB_PASSWORD') &&
            is_string(DB_HOST) && !str_starts_with(strtolower(DB_HOST),'p:'),'database_config_unsupported');
        $parts=$wpdb->parse_db_host(DB_HOST);
        PlatformFailure::require(is_array($parts) && array_is_list($parts) && count($parts)===4 && is_string($parts[0]),'database_config_unsupported');
        [$host,$port,$socket,$ipv6]=$parts;
        $local=in_array($host,['localhost','127.0.0.1','::1'],true);
        $test=!$local && $confirmedStagingTransip && $host===DB_HOST && $port===null && $socket===null && $ipv6===false &&
            preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.db\.transip\.me$/iD',$host)===1;
        PlatformFailure::require($local || $test,'remote_transport_not_qualified');
        $wp=$wpdb->dbh;
        PlatformFailure::require($wp instanceof \mysqli && self::transport($wp,$host,$test),'wordpress_transport_unverified');
        $identity=self::identity($wp);
        $version=$identity['server_version'];
        $maria=stripos($version,'MariaDB')!==false;
        if ($maria && str_starts_with($version,'5.5.5-')) { $version=substr($version,6); }
        PlatformFailure::require(preg_match('/^\d+\.\d+\.\d+/',$version,$m)===1 &&
            version_compare($m[0],$maria?'10.11.0':'8.0.0','>='),'database_version_below_candidate');
        $wpId=(int)Session::rawRows($wp,'SELECT CONNECTION_ID() sid')[0]['sid'];
        $db=mysqli_init(); PlatformFailure::require($db instanceof \mysqli,'mysqli_init_failed');
        try {
            PlatformFailure::require(@$db->options(MYSQLI_OPT_CONNECT_TIMEOUT,3) && defined('MYSQLI_OPT_READ_TIMEOUT') &&
                @$db->options(MYSQLI_OPT_READ_TIMEOUT,8) && @$db->options(MYSQLI_OPT_LOCAL_INFILE,0),'connection_guards_failed');
            $connectHost=$ipv6?'['.$host.']':$host;
            PlatformFailure::require(@$db->real_connect($connectHost,DB_USER,DB_PASSWORD,DB_NAME,$port,$socket,0),'writer_connect_failed');
            PlatformFailure::require(self::transport($db,$connectHost,$test) && self::identity($db)===$identity,'writer_identity_or_transport_mismatch');
            PlatformFailure::require(@$db->set_charset('utf8mb4'),'charset_unavailable');
            $s=new Session($db);
            PlatformFailure::require($wpId>0 && $wpId!==$s->id,'writer_not_independent');
            $s->control('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $s->control("SET SESSION time_zone = '+00:00'");
            $s->control("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
            $s->control('SET SESSION innodb_lock_wait_timeout = 2');
            $s->control('SET SESSION lock_wait_timeout = 3');
            $s->control('SET SESSION autocommit = 1');
            $iso=$s->rows("SHOW SESSION VARIABLES LIKE 'transaction_isolation'");
            if (!$iso) { $iso=$s->rows("SHOW SESSION VARIABLES LIKE 'tx_isolation'"); }
            PlatformFailure::require(($iso[0]['Value']??null)==='READ-COMMITTED' &&
                $s->value('SELECT @@session.time_zone')==='+00:00' && (int)$s->value('SELECT @@session.autocommit')===1 &&
                $s->value('SELECT @@session.character_set_connection')==='utf8mb4' &&
                (int)$s->value('SELECT @@session.innodb_lock_wait_timeout')===2 &&
                (int)$s->value('SELECT @@session.lock_wait_timeout')===3 &&
                str_contains((string)$s->value('SELECT @@session.sql_mode'),'STRICT_ALL_TABLES'),'session_configuration_mismatch');
            return $s;
        } catch (\Throwable $e) {
            try { @$db->close(); } catch (\Throwable $ignored) {}
            if ($e instanceof PlatformFailure) { throw $e; }
            throw new PlatformFailure('writer_connect_failed');
        }
    }
}
