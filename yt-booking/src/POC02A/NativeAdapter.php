<?php
declare(strict_types=1);
namespace YTBooking\POC02A;

if (!defined('ABSPATH')) { exit; }

/** Optional adapter. No YOOtheme class is loaded or required by the standalone renderer. */
final class NativeAdapter
{
    public const MIN_VERSION = '5.0.60';
    private static string $state = 'not_started';
    private static ?string $version = null;
    private static bool $active = false;

    public static function register(): void
    {
        // Theme functions have loaded the application before this WordPress action.
        add_action('after_setup_theme', [self::class, 'boot'], 20);
    }

    public static function boot(): void
    {
        if (self::$state !== 'not_started') { return; }
        try {
            $template = get_template();
            $theme = wp_get_theme($template);
            self::$active = $theme->exists() && ($template === 'yootheme' ||
                in_array($theme->get('Name'), ['YOOtheme', 'YOOtheme Pro'], true));
            if (!self::$active) { self::$state = 'inactive'; return; }
            $raw = $theme->get('Version');
            if (!is_string($raw) || preg_match('/^[0-9]{1,4}\.[0-9]{1,4}\.[0-9]{1,4}$/D', $raw) !== 1) {
                self::$state = 'unsupported_version'; return;
            }
            self::$version = $raw;
            if (version_compare($raw, self::MIN_VERSION, '<')) { self::$state = 'too_old'; return; }
            // No forced theme loading; the selected theme must already have bootstrapped.
            if (!class_exists('YOOtheme\\Application', false) || !class_exists('YOOtheme\\Builder')) {
                self::$state = 'application_unavailable'; return;
            }
            self::$state = 'module_loading';
            $app = \YOOtheme\Application::getInstance();
            $app->load(dirname(__DIR__, 2) . '/yootheme/bootstrap.php');
            if (self::$state === 'module_loading') { self::$state = 'module_queued'; }
        } catch (\Throwable $ignored) {
            self::$state = 'module_error'; // Redacted category; don't break WordPress.
        }
    }

    /** Called by the app's normal service extension mechanism, lazy or immediately resolved. */
    public static function extendBuilder(mixed $builder): void
    {
        if (!in_array(self::$state, ['module_loading', 'module_queued'], true)) { return; }
        try {
            if (!is_object($builder) || !method_exists($builder, 'addType') || !method_exists($builder, 'getType')) {
                self::$state = 'builder_unavailable'; return;
            }
            if ($builder->getType(Preview::ELEMENT) !== null) {
                self::$state = 'element_collision'; return;
            }
            $path = dirname(__DIR__, 2) . '/yootheme/elements/booking-preview/element.php';
            $builder->addType(Preview::ELEMENT, $path);
            self::$state = 'registered';
        } catch (\Throwable $ignored) {
            self::$state = 'builder_error';
        }
    }

    public static function status(): array
    {
        return ['active' => self::$active, 'version' => self::$version, 'minimum' => self::MIN_VERSION,
            'exact_target' => self::$version === self::MIN_VERSION, 'state' => self::$state];
    }

    /** Explicit admin probe only. Resolves the normal service, checks metadata and renders a fixed node. */
    public static function proof(): array
    {
        $result = ['registration' => 'not_checked', 'editor_metadata' => 'not_checked',
            'native_render' => 'not_checked', 'settings_applied' => 'not_checked'];
        if (in_array(self::$state, ['inactive', 'too_old', 'unsupported_version'], true)) {
            return $result; // standalone is still usable.
        }
        if (!in_array(self::$state, ['module_queued', 'registered'], true)) {
            $result['registration'] = 'blocked'; return $result;
        }
        try {
            $app = \YOOtheme\Application::getInstance();
            $builder = $app(\YOOtheme\Builder::class);
            if (self::$state !== 'registered') { $result['registration'] = 'blocked'; return $result; }
            $type = $builder->getType(Preview::ELEMENT);
            if (!is_object($type) || $type->name !== Preview::ELEMENT || $type->element !== true ||
                ($type->templates['render'] ?? null) !== dirname(__DIR__, 2) . '/yootheme/elements/booking-preview/template.php') {
                $result['registration'] = 'blocked'; return $result;
            }
            $result['registration'] = 'ready';
            $meta = json_decode(json_encode($type, JSON_THROW_ON_ERROR), true, 32, JSON_THROW_ON_ERROR);
            $result['editor_metadata'] = is_array($meta) && ($meta['name'] ?? null) === Preview::ELEMENT &&
                ($meta['element'] ?? false) === true && isset($meta['fields']['fixture'], $meta['fields']['heading'],
                    $meta['fields']['show_rate'], $meta['fields']['style'], $meta['fields']['heading_tag'], $meta['fieldset']['default']) ?
                'ready' : 'blocked';
            $node = ['type' => Preview::ELEMENT, 'props' => ['fixture' => 'studio', 'show_rate' => true, 'style' => 'card', 'heading_tag' => 'h3']];
            $html = $builder->render(json_encode($node, JSON_THROW_ON_ERROR));
            $result['native_render'] = is_string($html) && str_contains($html, 'data-ytb-poc02a="native"') &&
                str_contains($html, 'data-ytb-rate="demo"') && str_contains($html, '75.00') &&
                str_contains($html, 'data-ytb-notice="synthetic"') && str_contains($html, 'uk-card-default') ? 'ready' : 'blocked';
            $node['props'] = ['fixture' => 'cottage', 'heading' => 'POC <test>', 'show_rate' => false, 'style' => 'plain', 'heading_tag' => 'h2'];
            $changed = $builder->render(json_encode($node, JSON_THROW_ON_ERROR));
            $result['settings_applied'] = is_string($changed) && str_contains($changed, 'POC &lt;test&gt;') &&
                !str_contains($changed, 'data-ytb-rate="demo"') && str_contains($changed, '<h2') &&
                str_contains($changed, 'data-ytb-notice="synthetic"') && !str_contains($changed, 'uk-card-default') ? 'ready' : 'blocked';
        } catch (\Throwable $ignored) {
            foreach ($result as &$status) { if ($status === 'not_checked') { $status = 'blocked'; } }
            unset($status);
        }
        return $result;
    }
}
