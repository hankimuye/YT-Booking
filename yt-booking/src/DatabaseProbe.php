<?php
namespace YTBooking\POC01B;

if (!defined('ABSPATH')) {
    exit;
}

/** POC-only failures contain machine codes, never server messages. */
final class ProbeFailure extends \RuntimeException {}
final class SqlFailure extends \RuntimeException {}

/** A single explicitly pinned, nonpersistent mysqli connection. No retries. */
final class ProbeSession
{
    private ?\mysqli $db;
    public readonly int $id;

    public function __construct(\mysqli $db)
    {
        $this->db = $db;
        $this->id = (int) self::first($db, 'SELECT CONNECTION_ID()');
        self::ensure($this->id > 0, 'session_identity_missing');
    }

    public static function ensure(bool $ok, string $reason): void
    {
        if (!$ok) {
            throw new ProbeFailure($reason);
        }
    }

    /** Raw metadata on a known handle only. Never report the returned identity fields. */
    public static function rows(\mysqli $db, string $sql): array
    {
        try {
            $result = @$db->query($sql);
        } catch (\mysqli_sql_exception $e) {
            throw new SqlFailure('sql_error', (int) $e->getCode());
        }
        if (!$result instanceof \mysqli_result) {
            throw new SqlFailure('sql_error', (int) $db->errno);
        }
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
        return $rows;
    }

    public static function first(\mysqli $db, string $sql): mixed
    {
        $rows = self::rows($db, $sql);
        self::ensure(count($rows) === 1, 'unexpected_result_count');
        return reset($rows[0]);
    }

    private function handle(): \mysqli
    {
        self::ensure($this->db !== null, 'session_closed');
        return $this->db;
    }

    private function pinned(): \mysqli
    {
        $db = $this->handle();
        self::ensure((int) self::first($db, 'SELECT CONNECTION_ID()') === $this->id, 'session_identity_changed');
        return $db;
    }

    public function read(string $sql): array
    {
        $db = $this->pinned();
        try {
            return self::rows($db, $sql);
        } finally {
            $this->pinned();
        }
    }

    public function scalar(string $sql): mixed
    {
        $rows = $this->read($sql);
        self::ensure(count($rows) === 1, 'unexpected_result_count');
        return reset($rows[0]);
    }

    public function write(string $sql): int
    {
        $db = $this->pinned();
        try {
            try {
                $result = @$db->query($sql);
            } catch (\mysqli_sql_exception $e) {
                throw new SqlFailure('sql_error', (int) $e->getCode());
            }
            if ($result !== true) {
                if ($result instanceof \mysqli_result) {
                    $result->free();
                }
                throw new SqlFailure('sql_error', (int) $db->errno);
            }
            return $db->affected_rows;
        } finally {
            $this->pinned();
        }
    }

    public function prepared(string $sql, string $types, mixed ...$args): int
    {
        $db = $this->pinned();
        $stmt = null;
        try {
            try {
                $stmt = @$db->prepare($sql);
                if (!$stmt) {
                    throw new SqlFailure('sql_error', (int) $db->errno);
                }
                if (!@$stmt->bind_param($types, ...$args) || !@$stmt->execute()) {
                    throw new SqlFailure('sql_error', (int) $stmt->errno);
                }
                return $stmt->affected_rows;
            } catch (\mysqli_sql_exception $e) {
                throw new SqlFailure('sql_error', (int) $e->getCode());
            }
        } finally {
            if ($stmt instanceof \mysqli_stmt) {
                $stmt->close();
            }
            $this->pinned();
        }
    }

    public function close(): void
    {
        $db = $this->db;
        $this->db = null;
        if ($db !== null) {
            @$db->close();
        }
    }

    public function isOpen(): bool { return $this->db !== null; }
}

/** Explicitly invoked disposable, synthetic proof, NOT the production writer. */
final class DatabaseProbe
{
    private const IDS = [
        'writer_configuration', 'writer_identity', 'independent_sessions', 'session_settings',
        'exclusive_named_lock', 'probe_names_available', 'probe_schema', 'binary_unique_key',
        'transaction_rollback', 'transaction_commit', 'row_lock_timeout', 'shared_gate_drain',
        'maintenance_admission', 'ddl_before_journal', 'disconnect_rollback',
        'named_lock_reentry', 'migration_resume', 'migration_replay', 'cleanup',
    ];
    private const ACTION = 'ytb_poc01b_run';
    private const RECOVER = 'ytb_poc01b_cleanup';
    private const COMMENT = 'yt-booking-poc01b-v1:';
    private const IDENTITY = 'SELECT DATABASE() AS db_name, @@hostname AS server_host, @@port AS server_port,
        @@server_id AS server_id, VERSION() AS server_version, @@read_only AS read_only';
    private array $checks = [];
    private array $names = [];
    private array $platform = [];
    private string $lock = '';
    private ?string $marker = null;
    private ?ProbeSession $a = null;
    private ?ProbeSession $b = null;
    private ?ProbeSession $owner = null;
    private string $step = 'writer_configuration';
    private bool $mayHaveTables = false;
    private bool $recovery = false;
    private bool $transipConfirmed = false;
    private string $transportMode = 'local';

    public static function register(): void
    {
        add_action('admin_post_' . self::ACTION, [self::class, 'runAction']);
        add_action('admin_post_' . self::RECOVER, [self::class, 'cleanupAction']);
    }

    public static function controls(): void
    {
        echo '<h2>' . esc_html__('Database qualification (POC-01B)', 'yt-booking') . '</h2>';
        echo '<p>' . esc_html__('Use only on an isolated development or test installation. The probe creates three isolated synthetic InnoDB test tables, performs bounded locking and migration experiments, then removes them. No booking data is created.', 'yt-booking') . '</p>';
        foreach ([self::ACTION => __('Run database probe and download JSON', 'yt-booking'),
            self::RECOVER => __('Recover interrupted probe tables and download JSON', 'yt-booking')] as $action => $label) {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            echo '<input type="hidden" name="action" value="' . esc_attr($action) . '">';
            wp_nonce_field($action);
            echo '<label><input type="checkbox" name="ytb_confirm" value="yes" required> ' .
                esc_html__('I confirm this is an authorized test database and consent to this action.', 'yt-booking') . '</label>';
            echo '<p><label><input type="checkbox" name="ytb_transip_confirm" value="yes"> ' .
                esc_html__('TransIP shared webhosting only: I confirm that this is the existing provider-managed database endpoint, restricted from external servers, and allow the synthetic test to reuse its current non-TLS connection mode.', 'yt-booking') . '</label></p>';
            submit_button($label, $action === self::ACTION ? 'primary' : 'secondary');
            echo '</form>';
        }
        echo '<p>' . esc_html__('Recovery is only needed after an interrupted run or cleanup failure. Unrecognized tables are never removed.', 'yt-booking') . '</p>';
    }

    public static function runAction(): void { self::download(false); }
    public static function cleanupAction(): void { self::download(true); }

    private static function download(bool $recovery): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Access denied.', 'yt-booking'), '', ['response' => 403]);
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            wp_die(esc_html__('POST required.', 'yt-booking'), '', ['response' => 405]);
        }
        check_admin_referer($recovery ? self::RECOVER : self::ACTION);
        if (($_POST['ytb_confirm'] ?? null) !== 'yes' || !is_ssl()) {
            wp_die(esc_html__('Explicit test confirmation and HTTPS are required.', 'yt-booking'), '', ['response' => 400]);
        }
        $transipConfirmed = ($_POST['ytb_transip_confirm'] ?? null) === 'yes';
        $report = (new self())->run($recovery, $transipConfirmed);
        $json = wp_json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) {
            wp_die(esc_html__('Could not encode probe result.', 'yt-booking'), '', ['response' => 500]);
        }
        nocache_headers();
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="YT_Booking_POC_01B_' .
            ($recovery ? 'cleanup' : 'database') . '.json"');
        echo $json . "\n";
        exit;
    }

    /** Three fixed, reserved names; no caller-selected table or SQL input. */
    public static function tableNames(string $prefix): array
    {
        ProbeSession::ensure(preg_match('/^[A-Za-z0-9_]+$/D', $prefix) === 1, 'unsafe_prefix');
        $names = [];
        foreach (['gate', 'data', 'journal'] as $key) {
            $name = $prefix . 'ytb_p1b_' . $key;
            ProbeSession::ensure(strlen($name) <= 64, 'prefix_too_long');
            $names[$key] = $name;
        }
        return $names;
    }

    public static function validMarker(string $comment): bool
    {
        return preg_match('/^yt-booking-poc01b-v1:[a-f0-9]{32}$/D', $comment) === 1;
    }

    private function table(string $key): string { return '`' . $this->names[$key] . '`'; }
    private function start(string $id): void { $this->step = $id; }
    private function pass(string $id): void { $this->checks[$id] = ['status' => 'ready']; }

    private function identity(\mysqli $db): array
    {
        $rows = ProbeSession::rows($db, self::IDENTITY);
        ProbeSession::ensure(count($rows) === 1 && $rows[0]['db_name'] === DB_NAME &&
            (string) $rows[0]['read_only'] === '0', 'writer_identity_unverified');
        $uuid = ProbeSession::rows($db, "SHOW VARIABLES LIKE 'server_uuid'");
        $identity = $rows[0];
        $identity['uuid'] = $uuid[0]['Value'] ?? null;
        return $identity;
    }

    /**
     * Narrow provider-specific candidate, not a generic remote connection grant.
     * WordPress must already be configured with this exact documented DNS name.
     */
    public static function isTransipEndpoint(mixed $configured, mixed $parsed): bool
    {
        if (!is_string($configured) || !is_array($parsed) || !array_is_list($parsed) || count($parsed) !== 4 ||
            ($parsed[0] ?? null) !== $configured || $parsed[1] !== null ||
            $parsed[2] !== null || $parsed[3] !== false) {
            return false;
        }
        return preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.db\.transip\.me$/iD', $configured) === 1;
    }

    /** Exact mysqlnd host_info endpoint, never exported or rewired. */
    public static function matchesTransipTcpInfo(string $configured, mixed $info): bool
    {
        return is_string($info) && strcasecmp($info, $configured . ' via TCP/IP') === 0;
    }

    private function isMatchingTransport(\mysqli $db, string $host): bool
    {
        $info = strtolower($db->host_info);
        $ssl = ProbeSession::rows($db, "SHOW SESSION STATUS LIKE 'Ssl_cipher'");
        // Cannot reproduce unknown/custom TLS securely. No downgrade or fallback.
        if (count($ssl) !== 1 || ($ssl[0]['Value'] ?? null) !== '') {
            return false;
        }
        if ($this->transportMode === 'transip_shared_candidate') {
            return $this->transipConfirmed && self::matchesTransipTcpInfo($host, $db->host_info);
        }
        if (str_contains($info, 'unix socket')) {
            return $host === 'localhost';
        }
        $local = in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true);
        return $local && str_contains($info, 'tcp/ip');
    }

    private function connect(array $hostData, array $identity): ProbeSession
    {
        [$host, $port, $socket, $ipv6] = $hostData;
        if ($this->transportMode === 'transip_shared_candidate') {
            ProbeSession::ensure($this->transipConfirmed && self::isTransipEndpoint(DB_HOST, $hostData),
                'transip_test_confirmation_required');
        } else {
            ProbeSession::ensure(in_array($host, ['localhost', '127.0.0.1', '::1'], true),
                'remote_or_custom_transport_unsupported');
        }
        if ($ipv6 && extension_loaded('mysqlnd')) {
            $host = '[' . $host . ']';
        }
        $db = mysqli_init();
        ProbeSession::ensure($db instanceof \mysqli, 'mysqli_init_failed');
        try {
            ProbeSession::ensure(@$db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 3), 'connect_timeout_unavailable');
            ProbeSession::ensure(defined('MYSQLI_OPT_READ_TIMEOUT') &&
                @$db->options(MYSQLI_OPT_READ_TIMEOUT, 8), 'read_timeout_unavailable');
            ProbeSession::ensure(@$db->options(MYSQLI_OPT_LOCAL_INFILE, 0), 'local_infile_guard_failed');
            ProbeSession::ensure(@$db->real_connect($host, DB_USER, DB_PASSWORD, DB_NAME, $port, $socket, 0), 'writer_connect_failed');
            ProbeSession::ensure($this->isMatchingTransport($db, $host), 'transport_unverified');
            ProbeSession::ensure($this->identity($db) === $identity, 'writer_identity_mismatch');
            ProbeSession::ensure(@$db->set_charset('utf8mb4'), 'charset_unavailable');
            return new ProbeSession($db);
        } catch (\Throwable $e) {
            try { @$db->close(); } catch (\Throwable $ignored) {}
            if ($e instanceof ProbeFailure || $e instanceof SqlFailure) { throw $e; }
            throw new ProbeFailure('writer_connect_failed');
        }
    }

    private function configure(ProbeSession $s): void
    {
        $s->write('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $s->write("SET SESSION time_zone = '+00:00'");
        $s->write('SET SESSION innodb_lock_wait_timeout = 1');
        $s->write('SET SESSION lock_wait_timeout = 3');
        $s->write('SET SESSION autocommit = 1');
        $iso = $s->read("SHOW SESSION VARIABLES LIKE 'transaction_isolation'");
        if ($iso === []) {
            $iso = $s->read("SHOW SESSION VARIABLES LIKE 'tx_isolation'");
        }
        ProbeSession::ensure(($iso[0]['Value'] ?? '') === 'READ-COMMITTED' &&
            $s->scalar('SELECT @@session.time_zone') === '+00:00' &&
            (int) $s->scalar('SELECT @@session.innodb_lock_wait_timeout') === 1 &&
            (int) $s->scalar('SELECT @@session.lock_wait_timeout') === 3 &&
            (int) $s->scalar('SELECT @@session.autocommit') === 1 &&
            $s->scalar('SELECT @@session.character_set_connection') === 'utf8mb4', 'session_settings_mismatch');
    }

    private function setup(): void
    {
        global $wpdb, $wp_version;
        $this->platform = [
            'wordpress' => \YTBooking\POC01A\Diagnostics::numericVersion($wp_version ?? null),
            'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION,
            'database' => null, 'client' => extension_loaded('mysqlnd') ? 'mysqlnd' : 'other',
            'transport' => 'not_checked',
            'transip_test_opt_in' => $this->transipConfirmed,
            'database_tls' => 'not_checked',
            'network_isolation_verified' => false,
        ];
        $this->start('writer_configuration');
        ProbeSession::ensure(!is_multisite() && PHP_INT_SIZE >= 8 && extension_loaded('mysqli') &&
            extension_loaded('mysqlnd'), 'writer_platform_unsupported');
        ProbeSession::ensure(is_object($wpdb) && get_class($wpdb) === 'wpdb' &&
            !file_exists(WP_CONTENT_DIR . '/db.php'), 'custom_database_routing_unsupported');
        ProbeSession::ensure(!defined('MYSQL_CLIENT_FLAGS') || MYSQL_CLIENT_FLAGS === 0, 'custom_client_flags_unsupported');
        ProbeSession::ensure(in_array(strtolower((string) ini_get('mysqli.reconnect')), ['', '0', 'off', 'false'], true), 'automatic_reconnect_configured');
        ProbeSession::ensure(defined('DB_HOST') && defined('DB_USER') && defined('DB_PASSWORD') &&
            defined('DB_NAME') && is_string(DB_HOST) && !str_starts_with(strtolower(DB_HOST), 'p:'), 'database_configuration_unsupported');
        // WordPress declares parse_db_host public and exposes dbh through its accessor.
        $host = $wpdb->parse_db_host(DB_HOST);
        ProbeSession::ensure(is_array($host) && array_is_list($host) && count($host) === 4 && is_string($host[0]), 'remote_or_custom_transport_unsupported');
        $local = in_array($host[0], ['localhost', '127.0.0.1', '::1'], true);
        if (!$local) {
            ProbeSession::ensure(self::isTransipEndpoint(DB_HOST, $host), 'remote_or_custom_transport_unsupported');
            ProbeSession::ensure($this->transipConfirmed, 'transip_test_confirmation_required');
            $this->transportMode = 'transip_shared_candidate';
        }
        $wpdbHandle = $wpdb->dbh;
        ProbeSession::ensure($wpdbHandle instanceof \mysqli &&
            $this->isMatchingTransport($wpdbHandle, $host[0]), 'wordpress_transport_unverified');
        $this->platform['transport'] = $local ?
            (str_contains(strtolower($wpdbHandle->host_info), 'unix socket') ? 'local_socket' : 'local_tcp') :
            'transip_shared_tcp_candidate';
        $this->platform['database_tls'] = 'not_encrypted';
        $this->names = self::tableNames($wpdb->prefix);
        $this->lock = 'ytb_p1b_' . substr(hash('sha256', DB_NAME . "\0" . strtolower($wpdb->prefix)), 0, 48);
        $this->pass('writer_configuration');

        $this->start('writer_identity');
        $identity = $this->identity($wpdbHandle);
        $version = \YTBooking\POC01A\Diagnostics::databaseVersion($identity['server_version']);
        $this->platform['database'] = $version;
        $floor = $version['family'] === 'MariaDB' ? '10.11' : '8.0';
        ProbeSession::ensure($version['version'] !== null && version_compare($version['version'], $floor, '>='), 'database_version_below_candidate');
        $wpId = (int) ProbeSession::first($wpdbHandle, 'SELECT CONNECTION_ID()');
        $this->a = $this->connect($host, $identity);
        $this->b = $this->connect($host, $identity);
        $this->pass('writer_identity');
        $this->start('independent_sessions');
        ProbeSession::ensure($wpId > 0 && count(array_unique([$wpId, $this->a->id, $this->b->id])) === 3, 'sessions_not_independent');
        $this->pass('independent_sessions');
        $this->start('session_settings');
        $this->configure($this->a);
        $this->configure($this->b);
        $this->pass('session_settings');
    }

    private function owns(ProbeSession $s): bool
    {
        return (int) $s->scalar("SELECT IS_USED_LOCK('{$this->lock}')") === $s->id;
    }

    private function requireLock(ProbeSession $s): void
    {
        ProbeSession::ensure($this->owns($s), 'migration_lock_lost');
    }

    private function acquire(ProbeSession $s): void
    {
        ProbeSession::ensure((int) $s->scalar("SELECT GET_LOCK('{$this->lock}', 0)") === 1, 'probe_lock_busy');
        $this->requireLock($s);
        $this->owner = $s;
    }

    /** A precise read of reserved identifiers only, never a schema-wide listing. */
    private function metadata(ProbeSession $s, string $key): ?array
    {
        $name = $this->names[$key]; // validated alphanumeric underscore only
        $rows = $s->read("SELECT TABLE_NAME, TABLE_TYPE, ENGINE, TABLE_COLLATION, TABLE_COMMENT
            FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = LOWER('$name')");
        ProbeSession::ensure(count($rows) <= 1, 'ambiguous_probe_name');
        return $rows[0] ?? null;
    }

    private function ownedMetadata(ProbeSession $s, string $key, string $marker): array
    {
        $row = $this->metadata($s, $key);
        ProbeSession::ensure($row !== null && $row['TABLE_TYPE'] === 'BASE TABLE' &&
            $row['ENGINE'] === 'InnoDB' && $row['TABLE_COLLATION'] === 'utf8mb4_unicode_ci' &&
            $row['TABLE_COMMENT'] === $marker &&
            ($row['TABLE_NAME'] === $this->names[$key] ||
                ((int) $s->scalar('SELECT @@lower_case_table_names') === 1 &&
                    $row['TABLE_NAME'] === strtolower($this->names[$key]))), 'probe_table_ownership_unverified');
        return $row;
    }

    private function create(ProbeSession $s): void
    {
        $this->start('probe_names_available');
        foreach (array_keys($this->names) as $key) {
            ProbeSession::ensure($this->metadata($s, $key) === null, 'reserved_probe_table_exists');
        }
        $this->pass('probe_names_available');
        $this->start('probe_schema');
        $this->marker = self::COMMENT . bin2hex(random_bytes(16));
        $this->mayHaveTables = true;
        $defs = [
            'gate' => "id TINYINT UNSIGNED NOT NULL PRIMARY KEY, state VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL",
            'data' => 'id INT UNSIGNED NOT NULL PRIMARY KEY, code VARBINARY(32) NOT NULL, amount BIGINT NOT NULL, UNIQUE KEY code_unique (code)',
            'journal' => 'step SMALLINT UNSIGNED NOT NULL PRIMARY KEY, checksum CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL',
        ];
        foreach ($defs as $key => $definition) {
            $this->requireLock($s);
            $s->write('CREATE TABLE ' . $this->table($key) . ' (' . $definition .
                ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='{$this->marker}'");
            $this->ownedMetadata($s, $key, $this->marker);
            $this->ownedMetadata($this->b, $key, $this->marker);
        }
        $gate = $this->table('gate');
        ProbeSession::ensure($s->write("INSERT INTO $gate (id,state) VALUES (1,'ready')") === 1, 'gate_seed_failed');
        $this->pass('probe_schema');
    }

    private function expectSql(callable $fn, int $errno): void
    {
        try {
            $fn();
        } catch (SqlFailure $e) {
            ProbeSession::ensure($e->getCode() === $errno, 'unexpected_sql_error');
            return;
        }
        throw new ProbeFailure('expected_sql_error_missing');
    }

    private function insert(ProbeSession $s, int $id, string $code, int $amount): void
    {
        $data = $this->table('data');
        ProbeSession::ensure($s->prepared("INSERT INTO $data (id,code,amount) VALUES (?,?,?)",
            'isi', $id, $code, $amount) === 1, 'insert_affected_rows_mismatch');
    }

    private function value(ProbeSession $s): int { return (int) $s->scalar("SELECT amount FROM " . $this->table('data') . " WHERE id=1"); }
    private function countRows(ProbeSession $s): int { return (int) $s->scalar("SELECT COUNT(*) FROM " . $this->table('data')); }
    private function gate(ProbeSession $s, string $clause = ''): string
    {
        return (string) $s->scalar("SELECT state FROM " . $this->table('gate') . " WHERE id=1 $clause");
    }

    private function transactions(): void
    {
        $a = $this->a; $b = $this->b;
        $data = $this->table('data'); $gate = $this->table('gate');
        $this->start('binary_unique_key');
        $this->insert($a, 1, 'Case', 100);
        $this->insert($a, 2, 'case', 200);
        $this->expectSql(fn() => $this->insert($a, 3, 'Case', 999), 1062);
        // A quote/backslash-bearing value is bound as data, not SQL.
        $this->insert($a, 3, "quote'\\test", 300);
        ProbeSession::ensure($this->countRows($b) === 3 &&
            $b->scalar("SELECT HEX(code) FROM $data WHERE id=3") === strtoupper(bin2hex("quote'\\test")), 'binary_identity_mismatch');
        $this->pass('binary_unique_key');

        $this->start('transaction_rollback');
        $a->write('START TRANSACTION');
        $a->write("UPDATE $data SET amount=101 WHERE id=1");
        $this->insert($a, 4, 'rollback', 400);
        ProbeSession::ensure($this->value($b) === 100 && $this->countRows($b) === 3, 'uncommitted_data_visible');
        $a->write('ROLLBACK');
        ProbeSession::ensure($this->value($b) === 100 && $this->countRows($b) === 3, 'rollback_not_atomic');
        $this->pass('transaction_rollback');

        $this->start('transaction_commit');
        $a->write('START TRANSACTION');
        $a->write("UPDATE $data SET amount=102 WHERE id=1");
        $this->insert($a, 4, 'commit', 400);
        ProbeSession::ensure($this->value($b) === 100 && $this->countRows($b) === 3, 'uncommitted_data_visible');
        $a->write('COMMIT');
        ProbeSession::ensure($this->value($b) === 102 && $this->countRows($b) === 4, 'commit_not_visible');
        $this->pass('transaction_commit');

        $this->start('row_lock_timeout');
        $a->write('START TRANSACTION');
        ProbeSession::ensure($this->gate($a, 'FOR UPDATE') === 'ready', 'gate_state_wrong');
        $b->write('START TRANSACTION');
        $this->expectSql(fn() => $b->write("UPDATE $gate SET state='maintenance' WHERE id=1"), 1205);
        $b->write('ROLLBACK'); $a->write('ROLLBACK');
        ProbeSession::ensure($this->gate($b) === 'ready', 'row_lock_failed');
        $this->pass('row_lock_timeout');

        $this->start('shared_gate_drain');
        $a->write('START TRANSACTION');
        ProbeSession::ensure($this->gate($a, 'LOCK IN SHARE MODE') === 'ready', 'gate_state_wrong');
        $b->write('START TRANSACTION');
        $this->expectSql(fn() => $b->write("UPDATE $gate SET state='maintenance' WHERE id=1"), 1205);
        $b->write('ROLLBACK'); $a->write('COMMIT');
        $b->write('START TRANSACTION');
        ProbeSession::ensure($b->write("UPDATE $gate SET state='maintenance' WHERE id=1") === 1, 'gate_drain_failed');
        $b->write('COMMIT');
        $this->pass('shared_gate_drain');

        $this->start('maintenance_admission');
        $a->write('START TRANSACTION');
        // The synthetic admission never writes if the locked state is not ready.
        $admitted = $this->gate($a, 'LOCK IN SHARE MODE') === 'ready';
        if ($admitted) { $this->insert($a, 5, 'admission', 500); }
        $a->write('ROLLBACK');
        ProbeSession::ensure(!$admitted && $this->countRows($b) === 4, 'maintenance_admission_not_blocked');
        $this->pass('maintenance_admission');
    }

    private function revisionColumn(ProbeSession $s): bool
    {
        $rows = $s->read("SHOW COLUMNS FROM " . $this->table('data') . " LIKE 'revision'");
        if ($rows === []) { return false; }
        $column = $rows[0];
        ProbeSession::ensure(count($rows) === 1 && preg_match('/^int(?:\(\d+\))? unsigned$/D', strtolower($column['Type'])) === 1 &&
            $column['Null'] === 'NO' && (string) $column['Default'] === '0' &&
            $column['Extra'] === '', 'migration_column_mismatch');
        return true;
    }

    /** One replayable POC-only migration. The journal records a verified step, never intention. */
    private function migrationStep(ProbeSession $s, bool $interrupt): string
    {
        $this->requireLock($s);
        ProbeSession::ensure($this->gate($s) === 'maintenance', 'migration_precondition_failed');
        $data = $this->table('data'); $journal = $this->table('journal');
        $template = 'ALTER TABLE {probe_data} ADD COLUMN revision INT UNSIGNED NOT NULL DEFAULT 0';
        $checksum = hash('sha256', $template);
        $rows = $s->read("SELECT step,checksum FROM $journal");
        if ($rows !== []) {
            ProbeSession::ensure(count($rows) === 1 && (int) $rows[0]['step'] === 1 &&
                $rows[0]['checksum'] === $checksum && $this->revisionColumn($s), 'migration_journal_mismatch');
            return 'verified_noop';
        }
        $alreadyApplied = $this->revisionColumn($s);
        if (!$alreadyApplied) {
            $this->requireLock($s);
            $s->write(str_replace('{probe_data}', $data, $template));
        }
        ProbeSession::ensure($this->revisionColumn($s), 'migration_column_mismatch');
        if ($interrupt) { return 'applied_unjournalled'; }
        $this->requireLock($s);
        ProbeSession::ensure($s->prepared("INSERT INTO $journal (step,checksum) VALUES (?,?)", 'is', 1, $checksum) === 1 &&
            $s->scalar("SELECT checksum FROM $journal WHERE step=1") === $checksum, 'migration_journal_failed');
        return $alreadyApplied ? 'journalled_existing' : 'journalled_new';
    }

    private function migration(): void
    {
        $a = $this->a; $b = $this->b;
        $data = $this->table('data'); $journal = $this->table('journal');
        $this->start('ddl_before_journal');
        ProbeSession::ensure(!$this->revisionColumn($a) && $this->migrationStep($a, true) === 'applied_unjournalled' &&
            $this->revisionColumn($b) && (int) $b->scalar("SELECT COUNT(*) FROM $journal") === 0 &&
            $this->countRows($b) === 4, 'ddl_interruption_boundary_failed');
        $this->pass('ddl_before_journal');

        $this->start('disconnect_rollback');
        $a->write('START TRANSACTION');
        $this->insert($a, 5, 'disconnect', 500);
        $a->close(); // releases the named lock and rolls back the uncommitted transaction
        $this->owner = null;
        try {
            $a->scalar('SELECT 1');
            throw new ProbeFailure('closed_session_accepted_query');
        } catch (ProbeFailure $e) {
            ProbeSession::ensure($e->getMessage() === 'session_closed', 'closed_session_query_unexpected');
        }
        ProbeSession::ensure($this->countRows($b) === 4, 'disconnect_rollback_failed');
        $this->pass('disconnect_rollback');

        $this->start('named_lock_reentry');
        $this->acquire($b);
        $this->pass('named_lock_reentry');
        $this->start('migration_resume');
        ProbeSession::ensure($this->migrationStep($b, false) === 'journalled_existing', 'migration_reentry_failed');
        $this->pass('migration_resume');

        $this->start('migration_replay');
        ProbeSession::ensure($this->migrationStep($b, false) === 'verified_noop' &&
            (int) $b->scalar("SELECT COUNT(*) FROM $journal") === 1 &&
            $this->countRows($b) === 4 && $this->value($b) === 102 &&
            (int) $b->scalar("SELECT COUNT(*) FROM $data WHERE revision=0") === 4, 'migration_replay_mismatch');
        $this->pass('migration_replay');
    }

    /** Prevalidate ALL present reserved names before dropping any of them. */
    private function dropOwned(ProbeSession $s, ?string $marker): void
    {
        $present = [];
        foreach (array_keys($this->names) as $key) {
            $row = $this->metadata($s, $key);
            if ($row === null) { continue; }
            $comment = $row['TABLE_COMMENT'];
            ProbeSession::ensure(is_string($comment) && self::validMarker($comment), 'unrecognized_probe_table');
            $marker ??= $comment;
            $this->ownedMetadata($s, $key, $marker);
            $present[] = $key;
        }
        foreach (array_reverse($present) as $key) {
            $this->requireLock($s);
            $this->ownedMetadata($s, $key, $marker);
            $s->write('DROP TABLE ' . $this->table($key));
        }
        foreach (array_keys($this->names) as $key) {
            ProbeSession::ensure($this->metadata($s, $key) === null, 'probe_cleanup_incomplete');
        }
    }

    private function reason(\Throwable $e): string
    {
        // All ProbeFailure messages are compiled literal codes, never raw DB messages.
        if ($e instanceof ProbeFailure && preg_match('/^[a-z0-9_]+$/D', $e->getMessage()) === 1) {
            return $e->getMessage();
        }
        return $e instanceof SqlFailure ? 'sql_operation_failed' : 'unexpected_failure';
    }

    private function fail(string $id, \Throwable $e): void
    {
        $this->checks[$id] = ['status' => 'blocked', 'reason' => $this->reason($e)];
        if ($e instanceof SqlFailure) {
            $this->checks[$id]['sql_errno'] = $e->getCode();
        }
    }

    public function run(bool $recovery = false, bool $transipConfirmed = false): array
    {
        $this->recovery = $recovery;
        $this->transipConfirmed = $transipConfirmed;
        foreach (self::IDS as $id) { $this->checks[$id] = ['status' => 'not_checked']; }
        try {
            $this->setup();
            $this->start('exclusive_named_lock');
            $this->acquire($this->a);
            ProbeSession::ensure((string) $this->b->scalar("SELECT GET_LOCK('{$this->lock}', 0)") === '0', 'named_lock_not_exclusive');
            $this->pass('exclusive_named_lock');
            if (!$recovery) {
                $this->create($this->a);
                $this->transactions();
                $this->migration();
            }
        } catch (\Throwable $e) {
            $this->fail($this->step, $e);
        } finally {
            foreach ([$this->a, $this->b] as $s) {
                if ($s !== null && $s->isOpen()) {
                    try { $s->write('ROLLBACK'); } catch (\Throwable $ignored) {
                        // Closing its exact handle rolls back; never retry a lost transaction.
                        try { $s->close(); } catch (\Throwable $ignoredAgain) {}
                    }
                }
            }
            if ($this->mayHaveTables || ($recovery && $this->owner !== null && $this->checks['exclusive_named_lock']['status'] === 'ready')) {
                try {
                    $s = $this->owner;
                    // On connection loss, only an already-established peer may reacquire.
                    if ($s === null || !$s->isOpen() || !$this->owns($s)) {
                        $s = $this->b !== null && $this->b->isOpen() ? $this->b : $this->a;
                        ProbeSession::ensure($s !== null && $s->isOpen(), 'cleanup_session_unavailable');
                        $this->acquire($s);
                    }
                    $this->dropOwned($s, $this->marker);
                    $this->pass('cleanup');
                } catch (\Throwable $e) { $this->fail('cleanup', $e); }
            }
            foreach ([$this->a, $this->b] as $s) {
                if ($s !== null) { try { $s->close(); } catch (\Throwable $ignored) {} }
            }
        }
        $statuses = array_column($this->checks, 'status');
        $outcome = $recovery
            ? ($this->checks['cleanup']['status'] === 'ready' && !in_array('blocked', $statuses, true) ? 'recovery_completed' : 'blocked')
            : (count(array_filter($statuses, static fn($s) => $s === 'ready')) === count(self::IDS) ? 'probe_passed' : 'blocked');
        return [
            'format' => 'yt-booking-poc01b-database-v1', 'build' => \YTBooking\POC01A\Diagnostics::VERSION, 'round' => 'POC-01B',
            'mode' => $this->recovery ? 'recovery' : 'probe', 'generated_utc' => gmdate('Y-m-d\TH:i:s\Z'),
            'platform' => $this->platform,
            'outcome' => $outcome, 'qualification' => 'not_checked', 'booking_enabled' => false,
            'cleanup_required' => ($this->mayHaveTables && $this->checks['cleanup']['status'] !== 'ready') ||
                in_array($this->checks['probe_names_available']['reason'] ?? '', ['reserved_probe_table_exists', 'ambiguous_probe_name'], true) ||
                ($recovery && $this->checks['cleanup']['status'] !== 'ready'),
            'checks' => $this->checks,
        ];
    }
}
