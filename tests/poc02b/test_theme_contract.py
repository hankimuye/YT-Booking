"""Read-only inspection of supplied licensed YOOtheme 5.0.60 signatures; not runtime."""
import re,sys,unittest,zipfile
ZIP=sys.argv.pop(1)
with zipfile.ZipFile(ZIP) as z:
    def read(n): return z.read("yootheme/"+n).decode("utf-8")
    files={n:read(n) for n in (
        "style.css","packages/builder-source/bootstrap.php","packages/builder-source/src/Source.php",
        "packages/graphql/src/SchemaBuilder.php","packages/graphql/src/Plugin/ContainerPlugin.php",
        "packages/graphql/src/Directive/CallDirective.php",
        "packages/builder-source/src/SchemaController.php",
        "packages/builder-source/src/Source/SourceTransform.php",
        "packages/builder-source/src/Source/SourceQuery.php",
        "packages/builder/src/Builder.php",
        "packages/builder/elements/grid_item/element.php","packages/builder/elements/text/element.php",
        "packages/builder/elements/image/element.php","packages/builder/elements/button_item/element.php",
        "packages/builder-wordpress-source/src/Type/CustomPostQueryType.php",
    )}
class Contract(unittest.TestCase):
    def test_exact_version(self): self.assertRegex(files["style.css"],r"(?m)^\s*\*?\s*Version:\s*5\.0\.60\s*$")
    def test_native_source_lifecycle(self):
        s=files["packages/builder-source/bootstrap.php"]
        self.assertIn("Source::class =>",s)
        self.assertIn("Event::emit('source.init', $source)",s)
        self.assertIn("addTransform('prerender'",s)
    def test_schema_methods(self):
        s=files["packages/graphql/src/SchemaBuilder.php"]
        for n in ("hasType","objectType","queryType","getType","buildSchema"):
            self.assertRegex(s,r"function "+n+r"\(")
        self.assertIn("objectType('Query', $config)",s)
    def test_native_scope_and_schema_identity(self):
        s=files["packages/builder-source/src/Source.php"]
        self.assertIn("return $this->schema ??= $this->buildSchema()",s)
        self.assertIn("function query(",s)
        self.assertIn("function queryIntrospection(",s)
        self.assertIn("getSchema()",s)
        self.assertIn("queryIntrospection()",files["packages/builder-source/src/SchemaController.php"])
    def test_static_resolver_directive(self):
        self.assertIn("$extensions['call']",files["packages/graphql/src/Plugin/ContainerPlugin.php"])
        self.assertIn("$resolver->setHandler($params['func'])",files["packages/graphql/src/Directive/CallDirective.php"])
    def test_native_query_mapping(self):
        s=files["packages/builder-source/src/Source/SourceQuery.php"]
        for token in ("$source->query->name","$source->props","$field->arguments"):
            self.assertIn(token,s)
        s=files["packages/builder-source/src/Source/SourceTransform.php"]
        for token in ("function repeatSource(","function mapSource(","function resolveSource(","app(Source::class)->query("):
            self.assertIn(token,s)
    def test_native_builder_load_render(self):
        s=files["packages/builder/src/Builder.php"]
        for n in ("load","render","getType","applyTransforms"):
            self.assertRegex(s,r"function "+n+r"\(")
    def test_ordinary_elements_fields(self):
        for element,fields in {"grid_item":["title","meta","content","image","image_alt","link"],"text":["content"],"image":["image","image_alt"],"button_item":["content","link"]}.items():
            s=files[f"packages/builder/elements/{element}/element.php"]
            for f in fields: self.assertIn(f"'{f}' =>",s)
            self.assertIn("'source' => true",s)
    def test_repeatable_type_and_limit_args(self):
        s=files["packages/builder-wordpress-source/src/Type/CustomPostQueryType.php"]
        self.assertIn("'listOf' => $name",s)
        self.assertIn("'limit' =>",s)
        self.assertIn("'type' => 'Int'",s)
if __name__=="__main__":unittest.main(verbosity=2)
