"""Static source and archive checks; not a PHP or WordPress runtime test."""
from pathlib import Path
from zipfile import ZipFile
import re
import sys
import unittest

ROOT = Path(__file__).resolve().parents[2]
PACKAGE = Path(sys.argv.pop(1))
ENTRY = (ROOT / "yt-booking/yt-booking.php").read_text()
DIAG = (ROOT / "yt-booking/src/Diagnostics.php").read_text()
SOURCE = ENTRY + DIAG

class PackageTests(unittest.TestCase):
    def test_exact_files_and_crc(self):
        expected = {"yt-booking/" + p for p in
                    ("yt-booking.php", "src/Diagnostics.php", "readme.txt", "CHANGELOG.md", "LICENSE")}
        with ZipFile(PACKAGE) as z:
            self.assertEqual(set(z.namelist()), expected)
            self.assertEqual(len(z.namelist()), len(expected))
            self.assertIsNone(z.testzip())

    def test_byte_identical_source(self):
        with ZipFile(PACKAGE) as z:
            for name in z.namelist():
                self.assertEqual(z.read(name), (ROOT / name).read_bytes())

    def test_version_and_minima(self):
        for header in ["Version: 0.0.1", "Requires at least: 7.2", "Requires PHP: 8.3",
                       "License: GPL-3.0-only", "Text Domain: yt-booking"]:
            self.assertIn(header, ENTRY)
        self.assertIn("GNU GENERAL PUBLIC LICENSE", (ROOT / "yt-booking/LICENSE").read_text())
        self.assertIn("Version 3, 29 June 2007", (ROOT / "yt-booking/LICENSE").read_text())

    def test_gate_before_php83_class(self):
        self.assertLess(ENTRY.index("if ($ytb_block !== '')"), ENTRY.index("require_once"))
        self.assertIn("register_activation_hook", ENTRY)
        self.assertIn("version_compare(PHP_VERSION, '8.3.0', '<')", ENTRY)
        self.assertIn("version_compare($wp_version, '7.2', '<')", ENTRY)
        self.assertIn("if ($network_wide)", ENTRY)
        self.assertIn("if (is_admin())", ENTRY)

    def test_direct_access_guards(self):
        for source in (ENTRY, DIAG):
            self.assertIn("if (!defined('ABSPATH'))", source)

    def test_only_admin_actions(self):
        self.assertNotIn("admin_post_nopriv", SOURCE)
        self.assertNotIn("register_rest_route", SOURCE)
        self.assertNotIn("wp_ajax", SOURCE)
        self.assertNotIn("add_shortcode", SOURCE)
        self.assertIn("'admin_menu'", DIAG)
        self.assertIn("'admin_post_' . self::EXPORT", DIAG)

    def test_export_guard_order(self):
        export = DIAG.split("public static function export()", 1)[1].split("public static function numericVersion", 1)[0]
        for earlier, later in (("self::guard()", "REQUEST_METHOD"), ("REQUEST_METHOD", "check_admin_referer"),
                               ("check_admin_referer", "self::report()"), ("self::report()", "Content-Disposition")):
            self.assertLess(export.index(earlier), export.index(later))
        self.assertIn("'manage_options'", DIAG)
        self.assertIn("current_user_can(self::CAP)", DIAG)
        self.assertIn("public static function screen(): void\n    {\n        self::guard();", DIAG)
        self.assertIn("wp_nonce_field(self::EXPORT)", DIAG)

    def test_no_mutation_or_outbound_calls(self):
        forbidden = r"\b(?:update_option|add_option|delete_option|wp_insert_post|wp_update_post|wp_delete_post|wp_mail|wp_schedule_event|wp_schedule_single_event|wp_remote_get|wp_remote_post|wp_remote_request|curl_exec|dbDelta)\s*\("
        self.assertIsNone(re.search(forbidden, SOURCE, re.I))
        self.assertIsNone(re.search(r"\$wpdb->(?:query|insert|update|delete|replace|get_results|get_var|get_row)\s*\(", SOURCE))
        self.assertIsNone(re.search(r"\b(?:CREATE TABLE|DROP TABLE|ALTER TABLE)\b", SOURCE, re.I))

    def test_no_raw_secret_or_site_data(self):
        for item in ["DB_PASSWORD", "DB_HOST", "DB_NAME", "DB_USER", "AUTH_KEY", "get_site_url(",
                     "get_current_user_id(", "getMessage(", "$_COOKIE", "$_GET", "$_POST", "$wpdb->last_error"]:
            self.assertNotIn(item, SOURCE)
        self.assertIn("self::databaseVersion($wpdb->db_server_info())", DIAG)
        self.assertIn("self::numericVersion($raw)", DIAG)

    def test_qualification_never_claimed(self):
        self.assertIn("'qualification' => 'not_checked'", DIAG)
        self.assertIn("'booking_enabled' => false", DIAG)
        for id in ["innodb_transactions", "locking_and_migrations", "crypto_roundtrip",
                   "cron_execution", "mail_delivery", "yootheme_integration"]:
            self.assertIn("'" + id + "'", DIAG)
        self.assertIn("self::check($checks, $id, 'not_checked')", DIAG)
        self.assertIn("version_compare($raw, '5.0.60', '>=')", DIAG)

if __name__ == "__main__":
    unittest.main(verbosity=2)
