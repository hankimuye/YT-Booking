"""Read-only API inspection of the user-supplied licensed YOOtheme 5.0.60 ZIP.
No vendor sources extracted or redistributed. This is not live execution."""
import re
import sys
import unittest
import zipfile

ZIP = sys.argv.pop(1)
with zipfile.ZipFile(ZIP) as z:
    vendor = {name: z.read("yootheme/" + name).decode("utf-8") for name in (
        "style.css", "functions.php", "packages/application/src/Application.php",
        "packages/container/src/Container.php", "packages/builder/src/Builder.php",
        "packages/builder/src/Builder/ElementType.php",
        "packages/builder/src/Builder/BuilderConfig.php",
        "packages/builder/bootstrap.php", "packages/view/src/View/HtmlHelper.php",
        "packages/view/src/View/HtmlElement.php", "packages/theme-wordpress/bootstrap.php",
        "packages/theme-wordpress/src/ThemeLoader.php",
        "packages/view/src/View.php",
    )}

class ThemeContract(unittest.TestCase):
    def test_exact_version(self):
        self.assertRegex(vendor["style.css"], r"(?m)^\s*\*?\s*Version:\s*5\.0\.60\s*$")
    def test_application_bootstrap(self):
        self.assertIn("bootstrap.php", vendor["functions.php"])
        self.assertIn("$app->load(", vendor["functions.php"])
        self.assertRegex(vendor["packages/application/src/Application.php"], r"function getInstance\(")
        self.assertRegex(vendor["packages/application/src/Application.php"], r"function load\(string \$files\)")
    def test_service_extension(self):
        self.assertIn("function extend(string $id, callable $callback)", vendor["packages/container/src/Container.php"])
        self.assertIn("function __invoke(string $id", vendor["packages/container/src/Container.php"])
        self.assertIn("Builder::class => function", vendor["packages/builder/bootstrap.php"])
    def test_theme_setup(self):
        self.assertIn("'after_setup_theme'", vendor["packages/theme-wordpress/bootstrap.php"])
        self.assertIn("function setupTheme", vendor["packages/theme-wordpress/src/ThemeLoader.php"])
        self.assertIn("childDir", vendor["packages/theme-wordpress/src/ThemeLoader.php"])
    def test_builder_registration_and_render(self):
        s = vendor["packages/builder/src/Builder.php"]
        for name in ("addType", "getType", "getTypes", "render"):
            self.assertRegex(s, r"function " + name + r"\(")
        self.assertIn("$type->templates", s)
        self.assertIn("$builder->getTypes()", vendor["packages/builder/src/Builder/BuilderConfig.php"])
    def test_element_metadata(self):
        s = vendor["packages/builder/src/Builder/ElementType.php"]
        for name in ("name", "title", "group", "icon", "iconSmall", "element", "defaults", "templates", "fields", "fieldset"):
            self.assertRegex(s, r"public [^;\n]+\$" + name + r"\b")
        self.assertIn("function jsonSerialize", s)
    def test_view_wrapper_contract(self):
        self.assertIn("function el(string $name, array $attrs", vendor["packages/view/src/View/HtmlHelper.php"])
        elem = vendor["packages/view/src/View/HtmlElement.php"]
        self.assertIn("function __invoke(", elem)
        self.assertIn("function end()", elem)
        self.assertIn("function __call(", vendor["packages/view/src/View.php"])
if __name__ == "__main__":
    unittest.main(verbosity=2)
