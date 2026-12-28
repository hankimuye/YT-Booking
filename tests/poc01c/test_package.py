"""Static source/ZIP checks only; not PHP execution."""
from pathlib import Path
from zipfile import ZipFile
import re
import sys
import unittest

ROOT = Path(__file__).resolve().parents[2]
PACKAGE = Path(sys.argv.pop(1))
ENTRY = (ROOT / 'yt-booking/yt-booking.php').read_text()
DIAG = (ROOT / 'yt-booking/src/Diagnostics.php').read_text()
MONEY = (ROOT / 'yt-booking/src/POC01C/ExactMoney.php').read_text()
DATE = (ROOT / 'yt-booking/src/POC01C/CalendarMath.php').read_text()
CRYPTO = (ROOT / 'yt-booking/src/POC01C/CanonicalCrypto.php').read_text()
CORE = (ROOT / 'yt-booking/src/POC01C/CoreProbe.php').read_text()
SOURCES = MONEY + DATE + CRYPTO + CORE

class Package(unittest.TestCase):
    def test_exact_archive_manifest_and_bytes(self):
        names = {'yt-booking/' + p for p in ('yt-booking.php','src/Diagnostics.php','src/DatabaseProbe.php',
            'src/TransportDiagnostics.php','src/POC01C/ExactMoney.php','src/POC01C/CalendarMath.php',
            'src/POC01C/CanonicalCrypto.php','src/POC01C/CoreProbe.php','readme.txt','CHANGELOG.md','LICENSE')}
        with ZipFile(PACKAGE) as z:
            self.assertEqual(set(z.namelist()), names)
            self.assertEqual(len(z.namelist()), len(names))
            self.assertIsNone(z.testzip())
            for name in names:
                self.assertEqual(z.read(name), (ROOT / name).read_bytes())

    def test_version_minima_and_license(self):
        for field in ('Version: 0.0.5','Requires at least: 7.2','Requires PHP: 8.3','License: GPL-3.0-only',
                      'Text Domain: yt-booking'):
            self.assertIn(field, ENTRY)
        self.assertIn("VERSION = '0.0.5'", DIAG)
        self.assertIn('Version 3, 29 June 2007', (ROOT / 'yt-booking/LICENSE').read_text())

    def test_guarded_admin_only_loading(self):
        self.assertIn("version_compare(PHP_VERSION, '8.3.0', '<')", ENTRY)
        self.assertIn("version_compare($wp_version, '7.2', '<')", ENTRY)
        self.assertIn("if ($network_wide)", ENTRY)
        self.assertLess(ENTRY.index('if (is_admin())'), ENTRY.index("'/src/POC01C/ExactMoney.php'"))
        for src in (MONEY, DATE, CRYPTO, CORE):
            self.assertIn("if (!defined('ABSPATH'))", src)
        self.assertIn('CoreProbe::controls()', DIAG)
        self.assertNotIn('CoreProbe::report()', DIAG)
        self.assertNotIn('admin_post_nopriv', CORE)

    def test_validation_before_probe(self):
        action = CORE.split('public static function download()',1)[1].split('private function ok',1)[0]
        for a,b in (("current_user_can('manage_options')","REQUEST_METHOD"),
                    ("REQUEST_METHOD","check_admin_referer"),("check_admin_referer","is_ssl()"),
                    ("is_ssl()","(new self())->report()"),("(new self())->report()","Content-Disposition")):
            self.assertLess(action.index(a), action.index(b))
        self.assertIn('wp_nonce_field(self::ACTION)', CORE)
        self.assertIn('nocache_headers()', CORE)

    def test_no_db_or_external_side_effects(self):
        self.assertIsNone(re.search(r'\b(?:add_option|update_option|delete_option|wp_insert_post|wp_mail|wp_remote_get|wp_remote_post|wp_remote_request|curl_exec|mysqli_init|mysqli_connect|real_connect|register_rest_route|wp_schedule_event|file_put_contents)\s*\(', SOURCES))
        for forbidden in ('$wpdb','CREATE TABLE','DROP TABLE','ALTER TABLE','DatabaseProbe::run','$_GET','$_POST',
                          'DB_PASSWORD','DB_HOST','DB_NAME','DB_USER','wp_salt('):
            self.assertNotIn(forbidden, SOURCES)
        self.assertIn("'database_probe_run' => false", CORE)
        self.assertIn("'real_data_used' => false", CORE)

    def test_real_secret_values_not_used(self):
        self.assertIn('configuredConstantsDefined()', CORE)
        section = CORE.split('private static function configuredConstantsDefined',1)[1].split('private function cases',1)[0]
        self.assertIn('defined($name)', section)
        self.assertNotIn('constant(', section)
        self.assertNotIn('get_option(', section)
        self.assertIn("'actual_site_keys_used' => false", CORE)
        self.assertIn("'live_key_qualification' => 'not_checked'", CORE)

    def test_crypto_domain_binding_and_fail_closed(self):
        self.assertIn("hash_hkdf('sha256'", CRYPTO)
        self.assertIn("'delivery_envelope', 'grant_digest', 'provider_test', 'provider_live', 'feed_secret'", CRYPTO)
        self.assertIn('random_bytes(24)', CRYPTO)
        self.assertIn('sodium_crypto_aead_xchacha20poly1305_ietf_encrypt', CRYPTO)
        self.assertIn('sodium_crypto_aead_xchacha20poly1305_ietf_decrypt', CRYPTO)
        self.assertIn('authentication_failed', CRYPTO)
        self.assertIn("strcmp($now, $ctx['expires_utc']) < 0", CRYPTO)
        self.assertIn('key_epoch', CRYPTO)
        self.assertNotIn('openssl_encrypt(', CRYPTO)
        self.assertNotIn('openssl_decrypt(', CRYPTO)
        self.assertIn('SensitiveParameter', CRYPTO)

    def test_known_vectors_and_crypto_negative_cases(self):
        for name in ['hkdf_rfc5869_vector','sodium_known_vector','key_domain_separation','token_keyed_digest',
                     'aead_roundtrip','aead_tamper_rejection','aead_expiry','key_rotation_restore']:
            self.assertIn("'" + name + "' => function", CORE)
        self.assertIn('41dde31ee2cb2253869036300cef8b73124f2a41f8df6c52aa6a4ff17277b608', CORE)
        self.assertIn('3cb25f25faacd57a90434f64d0362f2a2d2d0a90cf1a5a4c5db02d56ecc4c5bf34007208d5b887185865', CORE)
        self.assertIn('c7962f3dffbde6c75d23069e841185d87a0408d398b569840d8625122875959603704cdd38ba2ee3fa', CORE)

    def test_canonical_types_and_bounded_order(self):
        self.assertIn('array_is_list($value)', CRYPTO)
        self.assertIn('ksort($value, SORT_STRING)', CRYPTO)
        self.assertIn('invalid_canonical_type', CRYPTO)
        self.assertIn('JSON_THROW_ON_ERROR', CRYPTO)
        self.assertIn('$depth > 12', CRYPTO)
        self.assertIn('$nodes > 200', CRYPTO)
        self.assertIn('array_reverse', CORE)

    def test_date_civil_and_original_anchor(self):
        self.assertIn("createFromFormat('!Y-m-d'", DATE)
        self.assertIn("$date->format('Y-m-d') === $input", DATE)
        self.assertIn('$s->diff($e)->days', DATE)
        self.assertNotIn('86400', DATE)
        self.assertIn('$index = (int) $a->format', DATE)
        self.assertIn("min((int) $a->format('j'), (int) $first->format('t'))", DATE)
        self.assertIn('open_requires_null', DATE)
        self.assertIn('partial_not_allowed', DATE)
        self.assertIn('date_overflow', DATE)

    def test_dst_explicit_transition_policy(self):
        self.assertIn('getTransitions(', DATE)
        self.assertIn('min($candidates)', DATE)
        self.assertIn('$new > $old', DATE)
        self.assertIn('$ts = $transition', DATE)
        self.assertIn('DateTimeZone::listIdentifiers', DATE)
        self.assertIn("'Australia/Lord_Howe'", CORE)

    def test_money_no_float_or_extension_dependency(self):
        for s in ('floatval(', '(float)', 'bcadd(', 'bcmul(', 'bcdiv(', 'round(', 'pow('):
            self.assertNotIn(s, MONEY)
        self.assertIn("MAX = '9223372036854775807'", MONEY)
        self.assertIn("MIN_MAG = '9223372036854775808'", MONEY)
        self.assertIn('strcmp($a, $b)', MONEY)
        self.assertIn('strlen($a) + strlen($b) <= 64', MONEY)
        self.assertIn('intdiv(', MONEY)
        self.assertIn('self::addMag($r, $r)', MONEY)

    def test_money_precision_ratio_and_currency_isolation(self):
        self.assertIn("['VND' => 0, 'JPY' => 0, 'EUR' => 2, 'USD' => 2, 'KWD' => 3]", MONEY)
        self.assertIn('currency_precision', MONEY)
        self.assertIn('minor_overflow', MONEY)
        self.assertIn('self::decimalParts($rate, 19, 6)', MONEY)
        self.assertIn('self::decimalParts($percent, 9, 4)', MONEY)
        self.assertIn('self::cmp($used, $full) <= 0', MONEY)
        self.assertIn('mixed_currency', MONEY)
        self.assertIn('allocation_invariant', MONEY)
        self.assertIn('$a <=> $b', MONEY)

    def test_fixed_check_ids_and_redacted_report(self):
        ids = re.findall(r"^            '([a-z0-9_]+)' => function", CORE, re.M)
        self.assertEqual(len(ids), 37)
        self.assertEqual(len(set(ids)), 37)
        report = CORE.split("'format' => 'yt-booking-poc01c-core-v1'",1)[1]
        for s in ('$root','$message','$nonce','$ciphertext','$token','$key','$a','$ctx','getMessage('):
            if s == '$a': continue  # assertions_passed property begins with $assertions
            self.assertNotIn(s, report)
        self.assertIn("'qualification' => 'not_checked'", report)
        self.assertIn("'booking_enabled' => false", report)
        self.assertIn("'actual_site_keys_used' => false", report)
        self.assertIn("$passed === count($checks)", report)

if __name__ == '__main__':
    unittest.main(verbosity=2)
