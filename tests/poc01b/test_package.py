"""POC-01B static source/packaging checks only, not PHP/MySQL runtime tests."""
from pathlib import Path
from zipfile import ZipFile
import hashlib
import re
import sys
import unittest

ROOT = Path(__file__).resolve().parents[2]
PACKAGE = Path(sys.argv.pop(1))
ENTRY = (ROOT / "yt-booking/yt-booking.php").read_text()
DIAG = (ROOT / "yt-booking/src/Diagnostics.php").read_text()
PROBE = (ROOT / "yt-booking/src/DatabaseProbe.php").read_text()
TRANSPORT = (ROOT / "yt-booking/src/TransportDiagnostics.php").read_text()
SOURCE = ENTRY + DIAG + PROBE + TRANSPORT

def section(text, first, last):
    return text.split(first, 1)[1].split(last, 1)[0]

class POC01B(unittest.TestCase):
    def test_archive_exact_and_crc(self):
        expected = {"yt-booking/" + p for p in ("yt-booking.php", "src/Diagnostics.php",
            "src/DatabaseProbe.php", "src/TransportDiagnostics.php", "readme.txt", "CHANGELOG.md", "LICENSE")}
        with ZipFile(PACKAGE) as archive:
            self.assertEqual(set(archive.namelist()), expected)
            self.assertEqual(len(archive.namelist()), len(expected))
            self.assertIsNone(archive.testzip())
            for p in archive.namelist():
                self.assertEqual(archive.read(p), (ROOT / p).read_bytes())

    def test_minimum_version_and_license(self):
        for header in ("Version: 0.0.4", "Requires at least: 7.2", "Requires PHP: 8.3",
                       "License: GPL-3.0-only", "Text Domain: yt-booking"):
            self.assertIn(header, ENTRY)
        self.assertIn("Version 3, 29 June 2007", (ROOT / "yt-booking/LICENSE").read_text())

    def test_bootstrap_has_no_db_work(self):
        boot = ENTRY.split("if (is_admin())")[0]
        self.assertNotIn("DatabaseProbe", boot)
        self.assertIn("version_compare(PHP_VERSION, '8.3.0', '<')", boot)
        self.assertIn("version_compare($wp_version, '7.2', '<')", boot)
        self.assertIn("if ($network_wide)", boot)
        self.assertNotIn("->run(", ENTRY)
        self.assertNotIn("real_connect", ENTRY)
        for source in ENTRY, DIAG, PROBE, TRANSPORT:
            self.assertIn("if (!defined('ABSPATH'))", source)

    def test_metadata_screen_is_read_only(self):
        self.assertNotIn("->run(", DIAG)
        self.assertNotIn("DatabaseProbe::runAction", DIAG)
        self.assertIn("DatabaseProbe::controls()", DIAG)
        self.assertIn("TransportDiagnostics::controls()", DIAG)
        self.assertIn("'qualification' => 'not_checked'", DIAG)
        self.assertIn("'booking_enabled' => false", DIAG)

    def test_explicit_protected_post(self):
        action = section(PROBE, "private static function download", "public static function tableNames")
        for a,b in (("current_user_can('manage_options')", "REQUEST_METHOD"),
                    ("REQUEST_METHOD", "check_admin_referer"),
                    ("check_admin_referer", "$_POST['ytb_confirm']"),
                    ("$_POST['ytb_confirm']", "(new self())->run("),
                    ("!is_ssl()", "(new self())->run(")):
            self.assertLess(action.index(a), action.index(b))
        self.assertIn("wp_nonce_field($action)", PROBE)
        self.assertIn("value=\"yes\" required", PROBE)
        self.assertNotIn("admin_post_nopriv", SOURCE)

    def test_no_automatic_jobs_or_other_domain_writes(self):
        self.assertIsNone(re.search(r"\b(?:update_option|add_option|delete_option|wp_insert_post|wp_update_post|wp_delete_post|wp_mail|wp_schedule_event|wp_schedule_single_event|wp_remote_get|wp_remote_post|wp_remote_request|curl_exec|dbDelta|register_rest_route|add_shortcode)\s*\(", SOURCE))
        self.assertIsNone(re.search(r"\$wpdb->(?:query|insert|update|delete|replace|get_results|get_var|get_row)\s*\(", SOURCE))
        self.assertNotIn("register_uninstall_hook", SOURCE)
        self.assertNotIn("register_deactivation_hook", SOURCE)

    def test_writer_transport_and_routing_fail_closed(self):
        self.assertIn("get_class($wpdb) === 'wpdb'", PROBE)
        self.assertIn("!file_exists(WP_CONTENT_DIR . '/db.php')", PROBE)
        self.assertIn("MYSQL_CLIENT_FLAGS === 0", PROBE)
        self.assertIn("!str_starts_with(strtolower(DB_HOST), 'p:')", PROBE)
        self.assertIn("['localhost', '127.0.0.1', '::1']", PROBE)
        self.assertIn("SHOW SESSION STATUS LIKE 'Ssl_cipher'", PROBE)
        self.assertIn("$this->identity($db) === $identity", PROBE)
        self.assertIn("['read_only'] === '0'", PROBE)
        self.assertIn("MYSQLI_OPT_LOCAL_INFILE, 0", PROBE)
        self.assertIn("MYSQLI_OPT_CONNECT_TIMEOUT, 3", PROBE)
        self.assertIn("MYSQLI_OPT_READ_TIMEOUT, 8", PROBE)
        self.assertNotIn("mysqli_ping(", PROBE)

    def test_pinned_sessions_and_settings(self):
        self.assertIn("SELECT CONNECTION_ID()", PROBE)
        self.assertIn("session_identity_changed", PROBE)
        self.assertIn("sessions_not_independent", PROBE)
        self.assertIn("SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED", PROBE)
        self.assertIn("SET SESSION innodb_lock_wait_timeout = 1", PROBE)
        self.assertIn("SET SESSION lock_wait_timeout = 3", PROBE)
        self.assertIn("SET SESSION time_zone = '+00:00'", PROBE)
        self.assertIn("SET SESSION autocommit = 1", PROBE)
        self.assertIn("character_set_connection", PROBE)

    def test_names_and_ownership(self):
        self.assertIn("['gate', 'data', 'journal']", PROBE)
        self.assertIn("preg_match('/^[A-Za-z0-9_]+$/D'", PROBE)
        self.assertIn("strlen($name) <= 64", PROBE)
        self.assertIn("TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME)", PROBE)
        self.assertIn("TABLE_COMMENT", PROBE)
        self.assertIn("bin2hex(random_bytes(16))", PROBE)
        self.assertIn("reserved_probe_table_exists", PROBE)
        self.assertNotIn("CREATE TABLE IF NOT EXISTS", PROBE)

    def test_schema_only_reserved(self):
        self.assertEqual(PROBE.count("CREATE TABLE "), 1)
        self.assertEqual(PROBE.count("DROP TABLE "), 1)
        self.assertEqual(PROBE.count("ALTER TABLE "), 1)
        self.assertIn("ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", PROBE)
        self.assertIn("VARBINARY(32)", PROBE)
        self.assertIn("UNIQUE KEY code_unique", PROBE)
        self.assertNotIn("DROP DATABASE", PROBE)
        self.assertNotIn("TRUNCATE", PROBE)
        self.assertNotIn("KILL CONNECTION", PROBE)

    def test_prepared_data_and_negative_uniqueness(self):
        self.assertIn("->bind_param($types, ...$args)", PROBE)
        self.assertIn("VALUES (?,?,?)", PROBE)
        self.assertIn("'Case', 100", PROBE)
        self.assertIn("'case', 200", PROBE)
        self.assertIn("1062", PROBE)
        self.assertIn("HEX(code)", PROBE)

    def test_transaction_and_lock_experiments(self):
        for sql in ("START TRANSACTION", "ROLLBACK", "COMMIT", "FOR UPDATE",
                    "LOCK IN SHARE MODE", "GET_LOCK(", "IS_USED_LOCK("):
            self.assertIn(sql, PROBE)
        self.assertEqual(PROBE.count("1205"), 2)
        self.assertIn("uncommitted_data_visible", PROBE)
        self.assertIn("rollback_not_atomic", PROBE)
        self.assertIn("commit_not_visible", PROBE)
        self.assertIn("maintenance_admission_not_blocked", PROBE)

    def test_interrupted_migration_and_replay(self):
        self.assertIn("$this->migrationStep($a, true)", PROBE)
        self.assertEqual(PROBE.count("$this->migrationStep($b, false)"), 2)
        self.assertIn("journalled_existing", PROBE)
        self.assertIn("verified_noop", PROBE)
        self.assertIn("migration_journal_mismatch", PROBE)
        self.assertIn("$a->close()", PROBE)
        self.assertIn("closed_session_accepted_query", PROBE)
        self.assertIn("disconnect_rollback_failed", PROBE)
        self.assertIn("$this->acquire($b)", PROBE)

    def test_cleanup_prevalidation_and_rollback(self):
        drop = section(PROBE, "private function dropOwned", "private function reason")
        self.assertLess(drop.index("validMarker"), drop.index("array_reverse($present)"))
        self.assertLess(drop.index("ownedMetadata"), drop.index("'DROP TABLE '"))
        self.assertIn("requireLock($s)", drop)
        self.assertIn("probe_cleanup_incomplete", drop)
        self.assertIn("$s->write('ROLLBACK')", PROBE)
        self.assertIn("cleanup_session_unavailable", PROBE)
        self.assertIn("exclusive_named_lock']['status'] === 'ready'", PROBE)

    def test_sensitive_values_not_in_report(self):
        report = PROBE.split("'format' => 'yt-booking-poc01b-database-v1'", 1)[1]
        for s in ("DB_PASSWORD", "DB_HOST", "DB_NAME", "DB_USER", "$identity", "$this->names",
                  "$this->marker", "$this->lock", "getMessage(", "$wpdb->prefix"):
            self.assertNotIn(s, report)
        self.assertIn("'qualification' => 'not_checked'", report)
        self.assertIn("'booking_enabled' => false", report)
        self.assertIn("'cleanup_required'", report)
        self.assertIn("count(self::IDS)", PROBE)


    def test_discovery_is_explicit_and_protected(self):
        action = section(TRANSPORT, "public static function download", "public static function hostKind")
        for a,b in (("current_user_can('manage_options')", "REQUEST_METHOD"),
                    ("REQUEST_METHOD", "check_admin_referer"),
                    ("check_admin_referer", "!is_ssl()"),
                    ("!is_ssl()", "self::report()")):
            self.assertLess(action.index(a), action.index(b))
        self.assertIn("wp_nonce_field(self::ACTION)", TRANSPORT)
        self.assertIn("admin_post_' . self::ACTION", TRANSPORT)

    def test_discovery_reads_existing_handle_only(self):
        self.assertIn("$wpdb->dbh", TRANSPORT)
        self.assertIn("$standard && !$dropin", TRANSPORT)
        self.assertIn("ProbeSession::rows($db, $sql)", TRANSPORT)
        for forbidden in ("real_connect", "mysqli_init", "->write(", "->prepared(", "->connect(",
                          "->run(", "CREATE TABLE", "ALTER TABLE", "DROP TABLE",
                          "gethostbyname(", "dns_get_record(", "DB_PASSWORD", "DB_USER"):
            self.assertNotIn(forbidden, TRANSPORT)
        self.assertIn("'new_connection_opened' => false", TRANSPORT)
        self.assertIn("'probe_run' => false", TRANSPORT)

    def test_discovery_has_no_raw_endpoint_or_credentials(self):
        self.assertIn("self::hostKind($host[0])", TRANSPORT)
        self.assertIn("self::transportKind($db->host_info)", TRANSPORT)
        self.assertIn("$selected === DB_NAME", TRANSPORT)
        self.assertIn("Diagnostics::databaseVersion($version)", TRANSPORT)
        export = TRANSPORT.split("'format' => 'yt-booking-poc01b-transport-v1'", 1)[1]
        for raw in ("$host", "$db->host_info", "$selected", "DB_NAME", "DB_HOST", "$cipher", "$protocol", "$version"):
            self.assertNotIn(raw, export)
        self.assertIn("'tls_peer_verification' => 'not_checked'", TRANSPORT)

    def test_discovery_queries_are_read_only_and_fixed(self):
        for query in ("SHOW SESSION STATUS LIKE 'Ssl_cipher'",
                      "SHOW SESSION STATUS LIKE 'Ssl_version'",
                      "SHOW VARIABLES LIKE 'require_secure_transport'",
                      "SELECT @@read_only AS read_only_status",
                      "SELECT DATABASE() AS selected_db", "SELECT VERSION() AS server_version"):
            self.assertIn(query, TRANSPORT)
        self.assertIn("$cipher === '' ? 'not_encrypted' : 'encrypted'", TRANSPORT)
        self.assertIn("['TLSv1', 'TLSv1.1', 'TLSv1.2', 'TLSv1.3']", TRANSPORT)

    def test_discovery_does_not_run_or_auto_enable_probe(self):
        self.assertIn("in_array($host[0], ['localhost', '127.0.0.1', '::1'], true)", PROBE)
        self.assertIn("self::isTransipEndpoint(DB_HOST, $host)", PROBE)
        self.assertIn("'remote_or_custom_transport_unsupported'", PROBE)
        self.assertIn("!$this->owns($s)", PROBE)
        self.assertNotIn("TransportDiagnostics::report()", PROBE)


    def test_transip_confirmation_is_separate_and_request_scoped(self):
        action = section(PROBE, "private static function download", "public static function tableNames")
        self.assertIn("name=\"ytb_transip_confirm\" value=\"yes\"", PROBE)
        self.assertIn("($_POST['ytb_transip_confirm'] ?? null) === 'yes'", action)
        self.assertLess(action.index("check_admin_referer"), action.index("$transipConfirmed ="))
        self.assertLess(action.index("$_POST['ytb_confirm']"), action.index("$transipConfirmed ="))
        self.assertIn("run($recovery, $transipConfirmed)", action)
        self.assertIn("bool $transipConfirmed = false", PROBE)
        self.assertIn("transip_test_confirmation_required", PROBE)

    def test_transip_endpoint_match_is_strict_and_provider_specific(self):
        match = section(PROBE, "public static function isTransipEndpoint", "public static function matchesTransipTcpInfo")
        self.assertIn("array_is_list($parsed)", match)
        self.assertIn("($parsed[0] ?? null) !== $configured", match)
        self.assertIn("$parsed[1] !== null", match)
        self.assertIn("$parsed[2] !== null", match)
        self.assertIn("$parsed[3] !== false", match)
        self.assertIn(r"\.db\.transip\.me$/iD", match)
        self.assertIn("isTransipEndpoint(DB_HOST, $hostData)", PROBE)
        self.assertIn("self::isTransipEndpoint(DB_HOST, $host)", PROBE)
        self.assertIn("strcasecmp($info, $configured . ' via TCP/IP') === 0", PROBE)

    def test_transport_and_writer_guard_before_schema(self):
        setup = section(PROBE, "private function setup()", "private function owns")
        self.assertLess(setup.index("self::isTransipEndpoint"), setup.index("$this->connect("))
        self.assertLess(setup.index("$this->transipConfirmed"), setup.index("$this->connect("))
        self.assertLess(setup.index("$this->isMatchingTransport"), setup.index("$this->connect("))
        connect = section(PROBE, "private function connect(", "private function configure")
        self.assertLess(connect.index("self::isTransipEndpoint"), connect.index("mysqli_init()"))
        self.assertIn("$this->isMatchingTransport($db, $host)", connect)
        self.assertIn("$this->identity($db) === $identity", connect)
        matching = section(PROBE, "private function isMatchingTransport", "private function connect(")
        self.assertLess(matching.index("Ssl_cipher"), matching.index("matchesTransipTcpInfo"))
        self.assertIn("($ssl[0]['Value'] ?? null) !== ''", matching)
        run = PROBE.split("public function run(bool", 1)[1]
        self.assertLess(run.index("$this->setup()"), run.index("$this->create("))

    def test_transport_candidate_is_not_security_qualification(self):
        self.assertIn("'transip_shared_tcp_candidate'", PROBE)
        self.assertIn("'network_isolation_verified' => false", PROBE)
        self.assertIn("'database_tls'] = 'not_encrypted'", PROBE)
        self.assertIn("'transip_test_opt_in' => $this->transipConfirmed", PROBE)
        self.assertIn("'qualification' => 'not_checked'", PROBE)
        self.assertIn("'documented_transip_endpoint_shape'", TRANSPORT)

if __name__ == "__main__":
    unittest.main(verbosity=2)
