"""Read-only API signature/flow checks against supplied exact reference. No vendor files stored."""
import sys,unittest,zipfile,re
ZIP=sys.argv.pop(1)
with zipfile.ZipFile(ZIP) as z:
    def read(n):return z.read('yootheme/'+n).decode()
    s=read('assets/admin/js/customizer.js')
    files={n:read(n) for n in (
        'style.css','packages/theme-wordpress/src/CustomizerController.php','packages/theme/src/Listener/LoadCustomizerScript.php',
        'packages/builder/bootstrap.php','packages/builder/src/Builder.php','packages/builder/src/Builder/BuilderController.php',
        'packages/view-metadata/src/Metadata.php','packages/view-metadata/src/View/MetadataManager.php',
        'packages/view-metadata/src/View/MetadataObject.php','packages/builder/elements/grid/element.php',
        'packages/builder/elements/row/element.php','packages/builder/elements/grid_item/element.php')}
class Contract(unittest.TestCase):
    def test_target_version(self):
        self.assertRegex(files['style.css'],r'(?m)^\s*\*?\s*Version:\s*5\.0\.60\s*$')
    def test_customizer_event(self):
        self.assertIn("Event::emit('customizer.init')",files['packages/theme-wordpress/src/CustomizerController.php'])
        self.assertIn("'type' => 'module'",files['packages/theme/src/Listener/LoadCustomizerScript.php'])
        self.assertIn("'customizer.init' => [",files['packages/builder/bootstrap.php'])
        self.assertIn("Listener\\LoadBuilderData::class => ['@handle', -10]",files['packages/builder/bootstrap.php'])
    def test_native_metadata_contract(self):
        for n in ('get','set','del'): self.assertIn('function '+n+'(',files['packages/view-metadata/src/Metadata.php'])
        for n in ('getTag','getValue','getAttributes'): self.assertIn('function '+n+'(',files['packages/view-metadata/src/View/MetadataObject.php'])
        self.assertIn('class MetadataManager implements Metadata',files['packages/view-metadata/src/View/MetadataManager.php'])
    def test_vue_event_bus(self):
        for t in ('window.Vue??=M','on(e,t,r=0)','off(e,t)','i.result=p','h.call(h,i,...i.params)'):
            self.assertIn(t,s)
    def test_element_hook_and_resolve(self):
        i=s.index('elementsModalTabs'); snippet=s[i:i+2200]
        self.assertIn('i.component',snippet); self.assertIn('builder:e.builder',snippet)
        self.assertIn('r.emit("resolve",s)',snippet)
    def test_layout_hook_native_select_and_mode(self):
        i=s.index('layoutsModalTabs'); snippet=s[i:i+2400]
        for t in ('[t.node]','i.component','r.emit("resolve",{node:s,replace:r.replace})',
                  'value:"replace"','value:"prepend"','value:"append"'):
            self.assertIn(t,snippet)
    def test_normal_native_insert_and_clone(self):
        i=s.index('async openLibrary('); snippet=s[i:i+1900]
        for t in ('bp(r,s.node)','r.replaceWith','r.append','s.replace==="replace"','confirm(','bp(r,i)'):
            self.assertIn(t,snippet)
        self.assertIn('n.clone(e)',s[s.index('function bp('):s.index('function bp(')+350])
    def test_native_storage_is_explicit(self):
        f=files['packages/builder/src/Builder/BuilderController.php']
        for t in ('function index(', 'function addElement(', 'function removeElement('):
            self.assertIn(t,f)
    def test_layout_model_and_fields(self):
        f=files['packages/builder/src/Builder.php']
        self.assertIn('function load(',f);self.assertIn('function render(',f)
        grid=files['packages/builder/elements/grid/element.php']
        for t in ("'show_link' =>","'grid_default' =>","'grid_medium' =>"):self.assertIn(t,grid)
        for t in ('title','meta','content','image','image_alt'):
            self.assertIn("'"+t+"' =>",files['packages/builder/elements/grid_item/element.php'])
        self.assertIn("'label' => 'Whole'",files['packages/builder/elements/row/element.php'])
if __name__=='__main__':unittest.main(verbosity=2)
