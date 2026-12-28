<?php
declare(strict_types=1);
namespace YTBooking\POC02C;

use YTBooking\POC01A\Diagnostics;
use YTBooking\POC02A\NativeAdapter;
use YTBooking\POC02B\DemoCatalog;
use YTBooking\POC02B\SourceAdapter;

if (!defined('ABSPATH')) { exit; }

/** Fixed, explicit proof. No page, template, library, configuration or post writes. */
final class PresetProbe
{
    private const ACTION = 'ytb_poc02c_presets';

    public static function register(): void
    {
        add_action('admin_post_' . self::ACTION, [self::class, 'download']);
    }

    public static function controls(): void
    {
        echo '<h2>' . esc_html__('Native preset qualification (POC-02C)', 'yt-booking') . '</h2>';
        echo '<p>' . esc_html__('On a draft YOOtheme page, open the element library and select YT Booking. Insert the long-stay example. Then open the layout library, select YT Booking, choose Insert at the bottom to keep the existing page, and select the demo directory. Edit, preview and save your draft, then reopen it.', 'yt-booking') . '</p>';
        echo '<p>' . esc_html__('This report checks the original preset structure, metadata wiring and native Builder transforms in memory. It does not check the actual library tabs, visual styling, page preservation or saving in the browser.', 'yt-booking') . '</p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="' . esc_attr(self::ACTION) . '">';
        wp_nonce_field(self::ACTION);
        submit_button(__('Run preset checks and download JSON', 'yt-booking'));
        echo '</form>';
    }

    public static function download(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Access denied.', 'yt-booking'), '', ['response'=>403]);
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            wp_die(esc_html__('POST required.', 'yt-booking'), '', ['response'=>405]);
        }
        check_admin_referer(self::ACTION);
        if (!is_ssl()) { wp_die(esc_html__('HTTPS required.', 'yt-booking'), '', ['response'=>400]); }
        $json = wp_json_encode(self::report(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) { wp_die(esc_html__('Could not encode preset report.', 'yt-booking'), '', ['response'=>500]); }
        nocache_headers();
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="YT_Booking_POC_02C_presets.json"');
        echo $json . "\n";
        exit;
    }

    private static function check(array &$checks, string $id, callable $fn): void
    {
        try { $checks[$id] = $fn() === true ? 'ready' : 'blocked'; }
        catch (\Throwable $ignored) { $checks[$id] = 'blocked'; }
    }

    private static function grid(mixed $layout): mixed
    {
        return $layout->children[0]->children[0]->children[0]->children[2] ?? null;
    }

    private static function fixedMapping(mixed $grid): bool
    {
        if (!is_object($grid) || $grid->type !== 'grid' || count($grid->children ?? []) !== 1) { return false; }
        $item = $grid->children[0];
        $query = $item->source->query ?? null;
        if ($item->type !== 'grid_item' || ($query->name ?? null) !== 'ytb_demo_offers' ||
            ($query->arguments->location ?? null) !== 'all' || ($query->arguments->limit ?? null) !== 4) { return false; }
        foreach (PresetCatalog::MAPPING as $target=>$field) {
            if (($item->source->props->{$target}->name ?? null) !== $field) { return false; }
        }
        return count((array)($item->source->props ?? [])) === count(PresetCatalog::MAPPING);
    }

    private static function native(array &$checks): void
    {
        $state = NativeAdapter::status();
        if (!$state['active'] || in_array($state['state'], ['inactive','too_old','unsupported_version'], true)) { return; }
        try {
            if (!in_array($state['state'], ['module_queued','registered'], true)) {
                $checks['native_types'] = 'blocked'; return;
            }
            $app = \YOOtheme\Application::getInstance();
            $builder = $app(\YOOtheme\Builder::class);
            $payload = PresetCatalog::payload();
        } catch (\Throwable $ignored) { $checks['native_types'] = 'blocked'; return; }

        self::check($checks, 'native_types', static function () use ($builder): bool {
            if (NativeAdapter::status()['state'] !== 'registered') { return false; }
            foreach (['ytb_booking_preview','layout','section','row','column','headline','text','grid','grid_item'] as $name) {
                if (!$builder->getType($name)) { return false; }
            }
            return true;
        });
        self::check($checks, 'source_registered', static function () use ($app): bool {
            $source = $app(\YOOtheme\Builder\Source::class);
            return SourceAdapter::status() === 'registered' &&
                isset($source->getSchema()->getQueryType()->getFields()['ytb_demo_offers']);
        });
        self::check($checks, 'metadata_wiring_in_memory', static function (): bool {
            $metadata = new \YOOtheme\View\MetadataManager();
            if (!PresetAdapter::prepare($metadata)) { return false; }
            $data = $metadata->get(PresetAdapter::DATA);
            $script = $metadata->get(PresetAdapter::SCRIPT);
            $attrs = $script?->getAttributes() ?? [];
            return $data?->getTag() === 'script' && is_string($data->getValue()) &&
                str_starts_with($data->getValue(), 'window.ytBookingPresetData = ') &&
                $script?->getTag() === 'script' && ($attrs['type'] ?? null) === 'module' &&
                str_contains((string)($attrs['src'] ?? ''), '/yootheme/presets/library.js') &&
                !PresetAdapter::prepare($metadata) && $metadata->get(PresetAdapter::DATA) === $data;
        });
        self::check($checks, 'native_element_render', static function () use ($builder, $payload): bool {
            $html = $builder->render(json_encode($payload['element']['node'], JSON_THROW_ON_ERROR));
            return is_string($html) && str_contains($html, 'data-ytb-poc02a="native"') &&
                str_contains($html, '900.00') && str_contains($html, 'data-ytb-rate="demo"') &&
                str_contains($html, 'data-ytb-notice="synthetic"') && str_contains($html, 'uk-card-default');
        });
        self::check($checks, 'native_element_edit_model', static function () use ($builder, $payload): bool {
            $copy = $payload['element']['node'];
            $copy['props']['heading'] = 'Edited <demo>';
            $copy['props']['style'] = 'plain';
            $copy['props']['show_rate'] = false;
            $html = $builder->render(json_encode($copy, JSON_THROW_ON_ERROR));
            return is_string($html) && str_contains($html, 'Edited &lt;demo&gt;') &&
                !str_contains($html, 'data-ytb-rate="demo"') && !str_contains($html, 'uk-card-default') &&
                PresetCatalog::payload()['element']['node']['props']['show_rate'] === true;
        });
        self::check($checks, 'native_layout_load', static function () use ($builder, $payload): bool {
            $layout = $builder->load(json_encode($payload['layout']['node'], JSON_THROW_ON_ERROR));
            return is_object($layout) && $layout->type === 'layout' &&
                ($layout->children[0]->type ?? null) === 'section' &&
                ($layout->children[0]->children[0]->type ?? null) === 'row' &&
                ($layout->children[0]->children[0]->children[0]->type ?? null) === 'column' &&
                ($layout->children[0]->children[0]->children[0]->children[0]->type ?? null) === 'headline' &&
                ($layout->children[0]->children[0]->children[0]->children[1]->type ?? null) === 'text' &&
                self::fixedMapping(self::grid($layout));
        });
        self::check($checks, 'native_layout_save_load_in_memory', static function () use ($builder,$payload): bool {
            // Standard save transforms only, no route call or persistent storage operation.
            $encoded = $builder->load(json_encode($payload['layout']['node'], JSON_THROW_ON_ERROR), ['context'=>'save']);
            $loaded = $builder->load(json_encode($encoded, JSON_THROW_ON_ERROR));
            return is_object($loaded) && $loaded->type === 'layout' && self::fixedMapping(self::grid($loaded));
        });
        self::check($checks, 'native_directory_dynamic_mapping', static function () use ($builder,$payload): bool {
            // Load original layout, exercise its Grid in the native render context without rendering media or page header.
            $layout = $builder->load(json_encode($payload['layout']['node'], JSON_THROW_ON_ERROR));
            $grid = self::grid($layout);
            if (!self::fixedMapping($grid)) { return false; }
            $mapped = $builder->load(json_encode($grid, JSON_THROW_ON_ERROR), ['context'=>'render']);
            $rows = DemoCatalog::offers('all',4);
            if (!is_object($mapped) || count($mapped->children ?? []) !== 4 || count($rows) !== 4) { return false; }
            foreach ($mapped->children as $i=>$child) {
                foreach (PresetCatalog::MAPPING as $target=>$field) {
                    if (($child->props[$target] ?? null) !== $rows[$i][$field]) { return false; }
                }
                if (!empty($child->props['link'])) { return false; }
            }
            return true;
        });
    }

    public static function report(): array
    {
        global $wp_version;
        $checks = array_fill_keys(['manifest_valid','original_copy_isolation','local_assets',
            'native_types','source_registered','metadata_wiring_in_memory','native_element_render',
            'native_element_edit_model','native_layout_load','native_layout_save_load_in_memory','native_directory_dynamic_mapping'], 'not_checked');
        self::check($checks,'manifest_valid',static function (): bool {
            $manifest = PresetCatalog::read();
            $bad = $manifest;
            $bad['layout']['node']['children'][0]['props']['image'] = 'https://example.invalid/';
            return PresetCatalog::valid($manifest) && !PresetCatalog::valid($bad);
        });
        self::check($checks,'original_copy_isolation',static function (): bool {
            $a = PresetCatalog::payload(); $b = PresetCatalog::payload();
            $a['element']['node']['props']['heading'] = 'Changed';
            $a['layout']['node']['children'][0]['props']['style'] = 'mutated';
            return json_encode($a) !== json_encode($b) && json_encode($b) === json_encode(PresetCatalog::payload()) &&
                $b['element']['node']['props']['heading'] === '' && $b['layout']['node']['children'][0]['props']['style'] === 'default';
        });
        self::check($checks,'local_assets',static function (): bool {
            $root = dirname(__DIR__,2);
            return is_readable($root.'/yootheme/presets/manifest.json') &&
                is_readable($root.'/yootheme/presets/library.js') && is_readable($root.'/assets/demo-accommodation.png');
        });
        self::native($checks);
        $state = NativeAdapter::status();
        $passed = count(array_filter($checks,static fn($s)=>$s === 'ready'));
        $outcome = 'blocked';
        if ($passed === count($checks)) { $outcome = $state['exact_target'] ? 'preset_probe_passed' : 'preset_preview_other_version'; }
        elseif ($passed === 3 && in_array($state['state'],['inactive','too_old','unsupported_version'],true)) {
            $outcome = 'standalone_manifest_passed';
        }
        return ['format'=>'yt-booking-poc02c-presets-v1','build'=>Diagnostics::VERSION,'round'=>'POC-02C',
            'generated_utc'=>gmdate('Y-m-d\TH:i:s\Z'),
            'platform'=>['wordpress'=>Diagnostics::numericVersion($wp_version ?? null),
                'php'=>PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION.'.'.PHP_RELEASE_VERSION,'yootheme'=>$state],
            'outcome'=>$outcome,'ready_checks'=>$passed,'total_checks'=>count($checks),'qualification'=>'not_checked',
            'booking_enabled'=>false,'real_data_used'=>false,
            'manual_native_library_tabs_import_edit_preview_save'=>'not_checked',
            'manual_existing_layout_preserved'=>'not_checked','manual_standalone_theme'=>'not_checked','checks'=>$checks];
    }
}
