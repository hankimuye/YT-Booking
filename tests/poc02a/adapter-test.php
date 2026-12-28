<?php
// Isolated mock-only PHP harness; not a WordPress/YOOtheme runtime qualification.
// php tests/poc02a/adapter-test.php exact|inactive|older|future|collision|shortcode_collision|missing_app
declare(strict_types=1);
namespace {
    define('ABSPATH', __DIR__);
    $mode = $argv[1] ?? 'exact';
    if (!in_array($mode, ['exact','inactive','older','future','collision','shortcode_collision','missing_app'], true)) { exit(2); }
    $wp_version = '7.2';
    $shortcode_tags = [];
    $admin = false; $nonce = false; $ssl = true;
    function __(string $s, string $domain = ''): string { return $s; }
    function esc_html(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8', false); }
    function add_action(...$args): void {}
    function get_template(): string { return $GLOBALS['mode'] === 'inactive' ? 'ordinary-theme' : 'yootheme'; }
    function wp_get_theme(string $name): object {
        return new class($name) {
            public function __construct(private string $name) {}
            public function exists(): bool { return true; }
            public function get(string $key): string {
                if ($key === 'Name') return $this->name === 'yootheme' ? 'YOOtheme' : 'Ordinary Theme';
                return match ($GLOBALS['mode']) { 'older' => '5.0.59', 'future' => '5.0.61', default => '5.0.60' };
            }
        };
    }
    function shortcode_exists(string $tag): bool { return isset($GLOBALS['shortcode_tags'][$tag]); }
    function add_shortcode(string $tag, callable $cb): void { $GLOBALS['shortcode_tags'][$tag] = $cb; }
    function do_shortcode(string $raw): string {
        preg_match_all('/([a-z_]+)="([^"]*)"/', $raw, $m, PREG_SET_ORDER);
        $atts = []; foreach ($m as $pair) $atts[$pair[1]] = $pair[2];
        return ($GLOBALS['shortcode_tags']['yt_booking_preview'])($atts, null, 'yt_booking_preview');
    }
    function current_user_can(string $cap): bool { return $GLOBALS['admin'] && $cap === 'manage_options'; }
    function check_admin_referer(string $action): void { if (!$GLOBALS['nonce']) throw new \RuntimeException('nonce', 403); }
    function is_ssl(): bool { return $GLOBALS['ssl']; }
    function wp_die(string $message, string $title, array $args): never { throw new \RuntimeException($message, $args['response']); }
    function check(bool $truth, string $id): void { if (!$truth) throw new \RuntimeException($id); }
}
namespace YOOtheme {
    if ($GLOBALS['mode'] !== 'missing_app') {
        final class Application {
            private static ?self $instance = null;
            private ?Builder $builder = null;
            private $extension;
            public static int $loads = 0;
            public static function getInstance(): self { return self::$instance ??= new self(); }
            public function load(string $file): void {
                self::$loads++;
                $config = require $file;
                $this->extension = $config['extend'][Builder::class];
            }
            public function __invoke(string $id): Builder {
                if (!$this->builder) {
                    $this->builder = new Builder();
                    if ($this->extension) ($this->extension)($this->builder);
                }
                return $this->builder;
            }
        }
    }
    final class Builder {
        private array $types = [];
        public function getType(string $name): ?object {
            if ($GLOBALS['mode'] === 'collision') return (object)['name' => $name];
            return isset($this->types[$name]) ? (object)(require $this->types[$name]) : null;
        }
        public function addType(string $name, string $file): void { $this->types[$name] = $file; }
        public function render(string $json): string {
            $node = json_decode($json, true);
            $type = $this->getType($node['type']);
            $props = $node['props']; $attrs = [];
            ob_start();
            try { include $type->templates['render']; return (string) ob_get_clean(); }
            catch (\Throwable $e) { ob_end_clean(); throw $e; }
        }
        public function el(string $tag, array $attrs): object {
            return new class($tag, $attrs) {
                public function __construct(private string $tag, private array $attrs) {}
                public function __invoke(array $props, array $extra): string {
                    $str = '<' . $this->tag;
                    foreach ($this->attrs as $key => $value) $str .= ' ' . $key . '="' . \esc_html(is_array($value) ? implode(' ', $value) : $value) . '"';
                    return $str . '>';
                }
                public function end(): string { return '</' . $this->tag . '>'; }
            };
        }
    }
}
namespace {
    use YTBooking\POC02A\{Preview,NativeAdapter,IntegrationProbe};
    require __DIR__ . '/../../yt-booking/src/Diagnostics.php';
    foreach (['Preview', 'NativeAdapter', 'IntegrationProbe'] as $file) require __DIR__ . '/../../yt-booking/src/POC02A/' . $file . '.php';
    if ($mode === 'shortcode_collision') $shortcode_tags[Preview::SHORTCODE] = static function () { throw new \RuntimeException('must not invoke colliding shortcode'); };
    Preview::registerShortcode();
    NativeAdapter::boot();
    NativeAdapter::boot(); // idempotent.
    $r = IntegrationProbe::report();
    $expected = match ($mode) {
        'exact' => 'native_probe_passed',
        'inactive', 'older' => 'standalone_probe_passed',
        'future' => 'native_preview_other_version',
        default => 'blocked',
    };
    check($r['outcome'] === $expected, 'outcome=' . $r['outcome'] . ' expected=' . $expected);
    if (in_array($mode, ['inactive', 'older'], true)) check(\YOOtheme\Application::$loads === 0, 'theme must not load');
    if (in_array($mode, ['exact','future'], true)) check($r['ready_checks'] === 8 && \YOOtheme\Application::$loads === 1, 'eight checks/one load');
    if ($mode === 'collision') check($r['platform']['yootheme']['state'] === 'element_collision', 'no overwrite');
    if ($mode === 'missing_app') check($r['platform']['yootheme']['state'] === 'application_unavailable', 'missing app');
    check(!str_contains(Preview::shortcode(['heading'=>'<img onerror=x>','heading_tag'=>'script']), '<img'), 'escape literal');
    check(!str_contains(Preview::shortcode(['fixture'=>['invalid'], 'show_rate'=>false]), 'data-ytb-rate'), 'malformed fixture safe');
    check(Preview::settings(['heading'=>str_repeat('x',161)])['heading'] === '', 'bounded heading');
    function denied(int $status): void {
        try { IntegrationProbe::download(); }
        catch (\RuntimeException $e) { check($e->getCode()===$status,'guard status'); return; }
        throw new \RuntimeException('guard unexpectedly accepted');
    }
    denied(403);
    $admin=true; $_SERVER['REQUEST_METHOD']='GET'; denied(405);
    $_SERVER['REQUEST_METHOD']='POST'; denied(403);
    $nonce=true; $ssl=false; denied(400);
    echo "Mock scenario passed: $mode; negative request guards passed\n";
}
