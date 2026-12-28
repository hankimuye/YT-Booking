"""Static source/manifest/package checks; not PHP or YOOtheme runtime."""
import json,re,sys,unittest,zipfile
from pathlib import Path
ROOT=Path(__file__).resolve().parents[2]; P=ROOT/'yt-booking'
NEW={'src/POC02C/PresetCatalog.php','src/POC02C/PresetAdapter.php','src/POC02C/PresetProbe.php',
     'yootheme/presets/manifest.json','yootheme/presets/library.js'}
CHANGED={'yt-booking.php','src/Diagnostics.php','yootheme/bootstrap.php','readme.txt','CHANGELOG.md'}
ZIP, PRIOR=(Path(sys.argv.pop(1)),Path(sys.argv.pop(1)))
def read(n):return (P/n).read_text()
manifest=json.loads(read('yootheme/presets/manifest.json'))
boot=read('yt-booking.php'); module=read('yootheme/bootstrap.php')
catalog=read('src/POC02C/PresetCatalog.php'); adapter=read('src/POC02C/PresetAdapter.php'); probe=read('src/POC02C/PresetProbe.php')
script=read('yootheme/presets/library.js'); combined=catalog+adapter+probe+script
layout=manifest['layout']['node']; col=layout['children'][0]['children'][0]['children'][0]
grid=col['children'][2]; item=grid['children'][0]
class Package(unittest.TestCase):
    def test_exact_package(self):
        with zipfile.ZipFile(ZIP) as z, zipfile.ZipFile(PRIOR) as old:
            self.assertEqual(len(z.namelist()),27)
            self.assertEqual(set(z.namelist()),set(old.namelist())|{'yt-booking/'+f for f in NEW})
            self.assertIsNone(z.testzip())
            for n in z.namelist(): self.assertEqual(z.read(n),(ROOT/n).read_bytes())
    def test_prior_source_preservation(self):
        with zipfile.ZipFile(ZIP) as z, zipfile.ZipFile(PRIOR) as old:
            unchanged=[n for n in old.namelist() if n.removeprefix('yt-booking/') not in CHANGED]
            self.assertEqual(len(unchanged),17)
            for n in unchanged: self.assertEqual(z.read(n),old.read(n),n)
    def test_platform_version(self):
        for v in ['Version: 0.0.8','Requires PHP: 8.3','Requires at least: 7.2','GPL-3.0-only']:
            self.assertIn(v,boot)
        self.assertIn("VERSION = '0.0.8'",read('src/Diagnostics.php'))
        self.assertIn("MIN_VERSION = '5.0.60'",read('src/POC02A/NativeAdapter.php'))
    def test_optional_module_and_admin_only(self):
        self.assertLess(boot.index('unset($ytb_block);'),boot.index('PresetAdapter.php'))
        self.assertGreater(boot.index('PresetProbe::register();'),boot.index('if (is_admin())'))
        self.assertIn("'customizer.init' => [PresetAdapter::class => ['register', -20]]",module)
        self.assertIn("'source.init' => [SourceAdapter::class => 'register']",module)
        self.assertIn("current_user_can('edit_theme_options')",adapter)
        self.assertIn("NativeAdapter::status()",adapter)
        self.assertIn("SourceAdapter::status() !== 'registered'",adapter)
    def test_element_fixed_editable(self):
        self.assertEqual(manifest['element']['node'],{'type':'ytb_booking_preview','props':{'fixture':'cottage','heading':'','show_rate':True,'style':'card','heading_tag':'h3'}})
    def test_layout_native_structure(self):
        self.assertEqual(layout['type'],'layout')
        self.assertEqual(layout['version'],'5.0.60')
        self.assertEqual(layout['children'][0]['type'],'section')
        self.assertEqual(layout['children'][0]['children'][0]['type'],'row')
        self.assertEqual(col['type'],'column')
        self.assertEqual([x['type'] for x in col['children']],['headline','text','grid'])
        self.assertIn('Booking is not available',col['children'][1]['props']['content'])
        self.assertEqual(grid['props'],{'grid_default':'1','grid_medium':'2','show_link':False})
        self.assertEqual(len(grid['children']),1)
        self.assertEqual(item['type'],'grid_item')
    def test_mapped_bounded_fields(self):
        self.assertEqual(item['source']['query'],{'name':'ytb_demo_offers','arguments':{'location':'all','limit':4}})
        self.assertEqual(item['source']['props'],{k:{'name':v} for k,v in [('title','title'),('meta','sample_rate'),('content','description'),('image','image'),('image_alt','image_alt')]})
        self.assertNotIn('link',item['source']['props'])
    def test_local_strict_manifest(self):
        self.assertIn("file_get_contents($path, false, null, 0, 32769)",catalog)
        self.assertIn('JSON_THROW_ON_ERROR',catalog); self.assertIn('self::valid($data)',catalog)
        self.assertIn("return $l['node'] ===",catalog)
        self.assertIn("self::objectProps($layout)",catalog)
        self.assertNotRegex(json.dumps(manifest),r'https?://|<script|iframe')
    def test_metadata_asset_safety(self):
        for t in ('JSON_HEX_TAG','JSON_HEX_AMP','JSON_HEX_APOS','JSON_HEX_QUOT','wp_make_link_relative','wp_json_encode',
                  "str_starts_with($url, '//')","'type'=>'module'","$metadata->del(self::SCRIPT)"):
            self.assertIn(t,adapter)
        self.assertNotIn('wp_enqueue_script',adapter)
    def test_no_persistence_or_remote_calls(self):
        self.assertNotRegex(combined,r'\$wpdb\b|wp_remote_|wp_mail\(|update_option\(|wp_insert_post\(|wp_schedule_|register_rest_route\(|file_put_contents\(|fetch\(|XMLHttpRequest|document\.|localStorage|innerHTML')
        self.assertNotRegex(catalog+adapter,r'\$_(?:POST|GET|REQUEST)')
    def test_native_client_hooks(self):
        for t in ("events.on('elementsModalTabs'","events.on('layoutsModalTabs'","node?.type === 'layout'",
                  "createTab(data.element, 'resolve')","createTab(data.layout, 'select')","JSON.parse(JSON.stringify(preset.node))","event.result"):
            self.assertIn(t,script)
    def test_admin_post_order(self):
        positions=[probe.index(s) for s in ("current_user_can('manage_options')","REQUEST_METHOD","check_admin_referer","!is_ssl()","self::report()")]
        self.assertEqual(positions,sorted(positions))
        self.assertNotIn('admin_post_nopriv',probe)
        self.assertIn('YT_Booking_POC_02C_presets.json',probe)
    def test_probe_scope_redacted(self):
        for t in ("'manual_native_library_tabs_import_edit_preview_save'=>'not_checked'",
                  "'manual_existing_layout_preserved'=>'not_checked'","'manual_standalone_theme'=>'not_checked'",
                  "'qualification'=>'not_checked'","'booking_enabled'=>false","'real_data_used'=>false"):
            self.assertIn(t,probe)
        self.assertNotIn('getMessage(',probe)
        self.assertNotIn('wp_update_post(',probe)
    def test_probe_distinguishes_native_runtime_and_model(self):
        for t in ('manifest_valid','original_copy_isolation','local_assets','native_types','source_registered',
                  'metadata_wiring_in_memory','native_element_render','native_element_edit_model','native_layout_load',
                  'native_layout_save_load_in_memory','native_directory_dynamic_mapping','preset_probe_passed',
                  'preset_preview_other_version','standalone_manifest_passed'):
            self.assertIn(t,probe)
        self.assertIn("['context'=>'save']",probe)
        self.assertIn("['context'=>'render']",probe)
        self.assertIn('new \\YOOtheme\\View\\MetadataManager()',probe)
if __name__=='__main__':unittest.main(verbosity=2)
