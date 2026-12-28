"""Static/source and archive checks only; not a PHP, GraphQL or Builder runtime."""
from pathlib import Path
import re
import sys
import unittest
import zipfile
import struct

ROOT = Path(__file__).resolve().parents[2]
P = ROOT / "yt-booking"
ARCHIVE = Path(sys.argv.pop(1))
PRIOR = Path(sys.argv.pop(1))
def src(path): return (P / path).read_text(encoding="utf-8")
BOOT = src("yt-booking.php")
MODULE = src("yootheme/bootstrap.php")
CAT = src("src/POC02B/DemoCatalog.php")
ADAPTER = src("src/POC02B/SourceAdapter.php")
PROBE = src("src/POC02B/SourceProbe.php")
NEW = ("src/POC02B/DemoCatalog.php", "src/POC02B/SourceAdapter.php", "src/POC02B/SourceProbe.php", "assets/demo-accommodation.png")
CHANGED = {"yt-booking.php","src/Diagnostics.php","yootheme/bootstrap.php","readme.txt","CHANGELOG.md"}

class Package(unittest.TestCase):
    def test_archive_exact_curated_update(self):
        with zipfile.ZipFile(PRIOR) as old, zipfile.ZipFile(ARCHIVE) as z:
            expected = set(old.namelist()) | {"yt-booking/" + x for x in NEW}
            self.assertEqual(set(z.namelist()), expected)
            self.assertEqual(len(z.namelist()), 22)
            self.assertIsNone(z.testzip())
            for filename in z.namelist():
                self.assertEqual(z.read(filename), (ROOT/filename).read_bytes())
    def test_prior_proof_sources_byte_identical(self):
        with zipfile.ZipFile(PRIOR) as old, zipfile.ZipFile(ARCHIVE) as z:
            unchanged = [n for n in old.namelist() if n.removeprefix("yt-booking/") not in CHANGED]
            self.assertEqual(len(unchanged), 13)
            for n in unchanged:
                self.assertEqual(z.read(n),old.read(n),n)
    def test_version_platform_floors(self):
        for t in ("Version: 0.0.7","Requires at least: 7.2","Requires PHP: 8.3","GPL-3.0-only"):
            self.assertIn(t,BOOT)
        self.assertIn("VERSION = '0.0.7'", src("src/Diagnostics.php"))
        self.assertIn("MIN_VERSION = '5.0.60'",src("src/POC02A/NativeAdapter.php"))
    def test_optional_module_and_admin_gate(self):
        gate = BOOT.index("unset($ytb_block);")
        self.assertLess(gate, BOOT.index("DemoCatalog.php"))
        self.assertLess(BOOT.index("DemoCatalog.php"), BOOT.index("NativeAdapter::register();"))
        self.assertGreater(BOOT.index("SourceProbe::register();"), BOOT.index("if (is_admin())"))
        self.assertIn("'source.init' => [SourceAdapter::class => 'register']",MODULE)
        self.assertIn("NativeAdapter::extendBuilder($builder)",MODULE)
        self.assertNotIn("YOOtheme\\", CAT)
    def test_service_registration_collision_and_lifecycle(self):
        self.assertIn("NativeAdapter::status()",ADAPTER)
        self.assertIn("!$adapter['active']",ADAPTER)
        self.assertIn("new \\WeakMap()",ADAPTER)
        self.assertLess(ADAPTER.index("$source->hasType(self::LOCATION_TYPE)"), ADAPTER.index("$source->objectType(self::LOCATION_TYPE"))
        self.assertIn("$source->hasType(self::OFFER_TYPE)",ADAPTER)
        self.assertIn("$source->queryType(self::queryConfig())",ADAPTER)
        registration=ADAPTER.split("private static function publicFields",1)[0]
        self.assertNotIn("$source->getSchema(",registration)
        self.assertNotIn("$source->getType(",registration)
    def test_fixed_catalog_and_shared_prior_fixtures(self):
        self.assertIn("Preview::fixtures()",CAT)
        self.assertIn("MAX_RESULTS = 4",CAT)
        for key in ("portugal","usa","spain","studio","room","suite","cottage"):
            self.assertIn(f"'{key}'",CAT)
        self.assertIn("'period' => 'night'",CAT)
        self.assertIn("Example rate:",CAT)
        self.assertIn("Fictional demo only",CAT)
        self.assertIn("Demo · %s",CAT)
    def test_public_field_projection(self):
        for key in ("demo_id","title","description","country","image","image_alt","link","notice","location_id","location_title","sample_rate","currency","rental_period"):
            self.assertIn(f"'{key}'",CAT)
            self.assertIn(f"'{key}'",ADAPTER)
        for private in ("guest_email","customer_name","private_booking_token","payment_token","provider_key","password","booking_id"):
            self.assertNotIn(f"'{private}'",ADAPTER+CAT)
        self.assertIn("['type' => 'String', 'metadata'",ADAPTER)
        self.assertIn("::resolveLocationOffers",ADAPTER)
    def test_graphql_namespace_and_metadata(self):
        self.assertIn("LOCATION_TYPE = 'YtbDemoLocation'",ADAPTER)
        self.assertIn("OFFER_TYPE = 'YtbDemoOffer'",ADAPTER)
        for id in ("ytb_demo_location","ytb_demo_locations","ytb_demo_offer","ytb_demo_offers"):
            self.assertIn(f"'{id}' => self::query(",ADAPTER)
        self.assertIn("['listOf' => self::LOCATION_TYPE]",ADAPTER)
        self.assertIn("['listOf' => self::OFFER_TYPE]",ADAPTER)
        self.assertIn("'type' => true",ADAPTER)
        self.assertIn("YT Booking (Demo)",ADAPTER)
        self.assertIn("'extensions' => ['call' => self::class",ADAPTER)
        self.assertIn("'defaultValue' => DemoCatalog::MAX_RESULTS",ADAPTER)
    def test_strict_scope_limit_and_parent(self):
        self.assertIn("!is_string($value) || strlen($value) > 24",CAT)
        self.assertIn("isset(self::locationRecords()[$value])",CAT)
        self.assertIn("!is_int($value) || $value < 1",CAT)
        self.assertIn("min($value, self::MAX_RESULTS)",CAT)
        self.assertIn("$scope !== 'all' && $scope !== $row['location_id']",CAT)
        self.assertIn("$scope === null || $limit === 0",CAT)
        self.assertIn("$parent['demo_id'] === 'all'",ADAPTER)
        self.assertIn("DemoCatalog::offers($parent['demo_id']",ADAPTER)
        self.assertIn("array_key_exists($name, $args)",ADAPTER)
    def test_media_and_anchor_not_query_controlled(self):
        self.assertIn("plugins_url('assets/demo-accommodation.png'",CAT)
        self.assertIn("esc_url_raw(",CAT)
        self.assertIn("'#ytb-demo-location-' . $id",CAT)
        self.assertIn("'#ytb-demo-offer-' . $id",CAT)
        self.assertNotIn("$_GET",CAT+ADAPTER)
        self.assertNotIn("$_POST",CAT+ADAPTER)
        self.assertNotIn("$_SERVER",CAT+ADAPTER)
    def test_original_png(self):
        data=(P / "assets/demo-accommodation.png").read_bytes()
        self.assertEqual(data[:8],b'\x89PNG\r\n\x1a\n')
        self.assertEqual(struct.unpack(">II",data[16:24]),(640,400))
        self.assertLess(len(data),32000)
    def test_admin_guard_order_and_fixed_endpoint(self):
        positions=[PROBE.index(x) for x in ("current_user_can('manage_options')","REQUEST_METHOD","check_admin_referer","!is_ssl()","self::report()")]
        self.assertEqual(positions,sorted(positions))
        self.assertIn("YT_Booking_POC_02B_sources.json",PROBE)
        self.assertNotIn("admin_post_nopriv",PROBE)
        self.assertNotIn("$_POST",PROBE)
        self.assertNotIn("$_GET",PROBE)
    def test_fixed_queries_and_probe_coverage(self):
        for id in ('catalog_public_projection','catalog_scope_bounds','catalog_local_media_and_links',
                   'source_registered','schema_public_fields','editor_source_metadata','graphql_locations','graphql_offer_filters',
                   'graphql_parent_scope','graphql_invalid_scope','graphql_private_field_rejected','schema_reuse_scope_isolation',
                   'native_text_mapping','native_grid_mapping','native_image_button_mapping'):
            self.assertIn(f"'{id}'",PROBE)
        self.assertIn("private_booking_token",PROBE)
        self.assertIn("$source->getSchema() === $schema",PROBE)
        self.assertIn("array_column($first['data']['ytb_demo_offers']",PROBE)
        for t in ("mappedNode('text'","mappedNode('grid_item'","mappedNode('image'","mappedNode('button_item'"):
            self.assertIn(t,PROBE)
    def test_report_only_redacted_state(self):
        self.assertIn("'manual_builder_source_selection_mapping_preview_save'=>'not_checked'",PROBE)
        self.assertIn("'manual_standalone_theme'=>'not_checked'",PROBE)
        self.assertIn("'qualification'=>'not_checked'",PROBE)
        self.assertIn("'booking_enabled'=>false",PROBE)
        self.assertIn("'real_data_used'=>false",PROBE)
        self.assertNotIn("getMessage(",CAT+ADAPTER+PROBE)
        self.assertNotIn("'data'=>$",PROBE)
    def test_no_persistent_or_outbound_booking_behavior(self):
        combined=CAT+ADAPTER+PROBE+MODULE
        for regex in (r"\$wpdb\b",r"wp_remote_",r"wp_mail\(",r"update_option\(",r"add_option\(",r"wp_insert_post\(",r"wp_schedule_",r"register_rest_route\(",r"set_transient\(",r"wp_cache_set\(",r"file_put_contents\(",r"add_shortcode\("):
            self.assertNotRegex(combined,regex)
    def test_target_outcomes_distinguished(self):
        self.assertIn("'source_probe_passed'",PROBE)
        self.assertIn("'source_preview_other_version'",PROBE)
        self.assertIn("'standalone_catalog_passed'",PROBE)
        self.assertIn("$state['exact_target']",PROBE)
        self.assertIn("$passed === count($checks)",PROBE)

if __name__ == "__main__":
    unittest.main(verbosity=2)
