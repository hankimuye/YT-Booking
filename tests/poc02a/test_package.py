"""Source/packaging gates only, not execution of PHP or YOOtheme."""
from pathlib import Path
import re
import sys
import unittest
import zipfile
import xml.etree.ElementTree as ET

ROOT = Path(__file__).resolve().parents[2]
P = ROOT / "yt-booking"
ARCHIVE = Path(sys.argv.pop(1))
PRIOR = Path(sys.argv.pop(1))
OLD = ("src/DatabaseProbe.php", "src/TransportDiagnostics.php",
       "src/POC01C/ExactMoney.php", "src/POC01C/CalendarMath.php", "src/POC01C/CanonicalCrypto.php", "src/POC01C/CoreProbe.php")
NEW = ("src/POC02A/Preview.php", "src/POC02A/NativeAdapter.php", "src/POC02A/IntegrationProbe.php",
       "yootheme/bootstrap.php", "yootheme/elements/booking-preview/element.php",
       "yootheme/elements/booking-preview/template.php", "yootheme/elements/booking-preview/icon.svg")
MANIFEST = (*OLD, *NEW, "yt-booking.php", "src/Diagnostics.php", "readme.txt", "CHANGELOG.md", "LICENSE")
def src(path): return (P / path).read_text(encoding="utf-8")
BOOT, PREVIEW, NATIVE, PROBE, MODULE, ELEMENT, TEMPLATE = (src(path) for path in ("yt-booking.php", *NEW[:-1]))

class Package(unittest.TestCase):
    def test_build_and_manifest(self):
        with zipfile.ZipFile(ARCHIVE) as z:
            self.assertEqual(set(z.namelist()), {"yt-booking/" + path for path in MANIFEST})
            self.assertEqual(len(z.namelist()), 18)
            self.assertIsNone(z.testzip())
            for path in MANIFEST:
                self.assertEqual(z.read("yt-booking/" + path), (P / path).read_bytes())
    def test_prior_accepted_primitives_unchanged(self):
        with zipfile.ZipFile(PRIOR) as z:
            for path in OLD:
                self.assertEqual(z.read("yt-booking/" + path), (P / path).read_bytes(), path)
    def test_version_and_platform_floors(self):
        for entry in ("Version: 0.0.6", "Requires at least: 7.2", "Requires PHP: 8.3", "GPL-3.0-only"):
            self.assertIn(entry, BOOT)
        self.assertIn("VERSION = '0.0.6'", src("src/Diagnostics.php"))
        self.assertIn("MIN_VERSION = '5.0.60'", NATIVE)
    def test_public_bootstrap_after_platform_guard(self):
        gate = BOOT.index("unset($ytb_block);")
        stand = BOOT.index("Preview::register();")
        admin = BOOT.index("if (is_admin())")
        self.assertLess(gate, stand)
        self.assertLess(stand, admin)
        self.assertLess(BOOT.index("NativeAdapter::register();"), admin)
        self.assertGreater(BOOT.index("IntegrationProbe::register();"), admin)
    def test_only_explicit_shortcode(self):
        self.assertIn("add_action('init'", PREVIEW)
        self.assertIn("!shortcode_exists(self::SHORTCODE)", PREVIEW)
        self.assertIn("add_shortcode(self::SHORTCODE", PREVIEW)
        self.assertNotIn("the_content", PREVIEW)
        self.assertNotIn("wp_enqueue", PREVIEW)
        self.assertNotIn("YOOtheme\\", PREVIEW)
        self.assertIn("self::content($atts)", PREVIEW)
        self.assertNotIn("do_shortcode(", PREVIEW)
    def test_native_gate_before_theme_application(self):
        self.assertIn("add_action('after_setup_theme', [self::class, 'boot'], 20)", NATIVE)
        self.assertIn("wp_get_theme($template)", NATIVE)
        self.assertLess(NATIVE.index("if (!self::$active)"), NATIVE.index("class_exists("))
        self.assertLess(NATIVE.index("version_compare("), NATIVE.index("class_exists("))
        self.assertIn("class_exists('YOOtheme\\\\Application', false)", NATIVE)
        self.assertIn("catch (\\Throwable", NATIVE)
    def test_documented_service_extension_and_collision(self):
        self.assertIn("Application::getInstance()", NATIVE)
        self.assertIn("$app->load(", NATIVE)
        self.assertIn("'extend' =>", MODULE)
        self.assertIn("Builder::class", MODULE)
        self.assertIn("NativeAdapter::extendBuilder($builder)", MODULE)
        self.assertLess(NATIVE.index("$builder->getType(Preview::ELEMENT)"), NATIVE.index("$builder->addType("))
    def test_original_element_metadata(self):
        for pattern in ["'name' => Preview::ELEMENT", "'element' => true", "'group' => 'custom'",
                        "'templates' =>", "'defaults' =>", "'fields' =>", "'fieldset' =>",
                        "'fixture'", "'heading'", "'show_rate'", "'heading_tag'", "'style'"]:
            self.assertIn(pattern, ELEMENT)
        self.assertIn("YT Booking Preview", ELEMENT)
        self.assertNotIn("'source' =>", ELEMENT)
        self.assertNotIn("'type' => 'editor'", ELEMENT)
    def test_native_wrapper_and_inherited_style(self):
        self.assertIn("uk-card-default", TEMPLATE)
        self.assertIn("uk-panel", TEMPLATE)
        self.assertIn("$this->el('article'", TEMPLATE)
        self.assertIn("$element($props, $attrs ?? [])", TEMPLATE)
        self.assertIn("Preview::content($props, true)", TEMPLATE)
        self.assertNotIn("style=", TEMPLATE)
        self.assertNotIn("color:", TEMPLATE)
        self.assertNotIn("uk-card", PREVIEW)
    def test_fixture_and_accessibility(self):
        for k in ["'studio' =>", "'suite' =>", "'cottage' =>", "'period' => 'month'", "'period' => 'night'"]:
            self.assertIn(k, PREVIEW)
        self.assertIn("Demo only — fictional", PREVIEW)
        self.assertIn('data-ytb-notice="synthetic"', PREVIEW)
        self.assertIn("['h2', 'h3', 'h4']", PREVIEW)
        self.assertIn("esc_html($title)", PREVIEW)
        self.assertIn("esc_html($rate)", PREVIEW)
    def test_allowlisted_inputs_and_no_dynamic_amount(self):
        self.assertIn("isset(self::fixtures()[$fixture])", PREVIEW)
        self.assertIn("strlen($heading) > 160", PREVIEW)
        self.assertIn("preg_match('//u', $heading)", PREVIEW)
        self.assertIn("in_array($raw['show_rate']", PREVIEW)
        self.assertNotIn("$raw['amount']", PREVIEW)
        self.assertNotIn("$raw['currency']", PREVIEW)
        self.assertNotIn("$raw['url']", PREVIEW)
    def test_admin_guard_order(self):
        pos = [PROBE.index(x) for x in ("current_user_can('manage_options')", "REQUEST_METHOD", "check_admin_referer", "!is_ssl()", "self::report()")]
        self.assertEqual(pos, sorted(pos))
        self.assertNotIn("admin_post_nopriv", PROBE)
        self.assertIn("YT_Booking_POC_02A_integration.json", PROBE)
    def test_redacted_manual_evidence_and_collision(self):
        self.assertIn("[Preview::class, 'shortcode']", PROBE)
        self.assertLess(PROBE.index("[Preview::class, 'shortcode']"), PROBE.index("do_shortcode("))
        self.assertIn("'manual_editor_insert_edit_save_preview' => 'not_checked'", PROBE)
        self.assertIn("'manual_standalone_theme' => 'not_checked'", PROBE)
        self.assertIn("'booking_enabled' => false", PROBE)
        self.assertIn("'qualification' => 'not_checked'", PROBE)
        self.assertIn("'real_data_used' => false", PROBE)
        self.assertNotIn("getMessage(", PROBE + NATIVE)
        self.assertNotIn("'html' =>", PROBE + NATIVE)
    def test_no_new_booking_storage_or_remote_side_effects(self):
        all_new = PREVIEW + NATIVE + PROBE + MODULE + ELEMENT + TEMPLATE
        for pattern in (r'\$wpdb\b', r'wp_remote_', r'wp_mail\(', r'update_option\(', r'add_option\(', r'wp_insert_post\(', r'wp_schedule_', r'register_rest_route\(', r'<form', r'<button'):
            if pattern == r'<form':  # diagnostic form explicitly admin-only
                self.assertNotRegex(PREVIEW + TEMPLATE, pattern)
            else: self.assertNotRegex(all_new, pattern)
    def test_original_icon_no_vendor_assets(self):
        path = P / NEW[-1]
        root = ET.parse(path).getroot()
        self.assertEqual(root.tag, "{http://www.w3.org/2000/svg}svg")
        self.assertEqual(root.attrib["viewBox"], "0 0 48 48")
        self.assertNotIn("href=", path.read_text())
        self.assertEqual([x for x in MANIFEST if x.endswith(".svg")], [NEW[-1]])
    def test_exact_target_distinguished(self):
        self.assertIn("'exact_target' => self::$version === self::MIN_VERSION", NATIVE)
        self.assertIn("'native_preview_other_version'", PROBE)
        self.assertIn("'standalone_probe_passed'", PROBE)
        self.assertIn("'native_probe_passed'", PROBE)

if __name__ == "__main__":
    unittest.main(verbosity=2)
