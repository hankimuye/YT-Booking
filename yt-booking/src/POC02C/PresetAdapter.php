<?php
declare(strict_types=1);
namespace YTBooking\POC02C;

use YTBooking\POC02A\NativeAdapter;
use YTBooking\POC02B\SourceAdapter;

if (!defined('ABSPATH')) { exit; }

/** Optional native customizer module; never enqueues on public pages or writes Builder storage. */
final class PresetAdapter
{
    public const DATA = 'script:yt-booking-presets-data';
    public const SCRIPT = 'script:yt-booking-presets';

    /** Normal customizer.init event. The report calls prepare separately, in memory. */
    public static function register(): void
    {
        try {
            if (!self::eligible()) { return; }
            $app = \YOOtheme\Application::getInstance();
            // Resolve the normal services after the native Builder data listener, but do not build a schema.
            $builder = $app(\YOOtheme\Builder::class);
            $app(\YOOtheme\Builder\Source::class);
            if (NativeAdapter::status()['state'] !== 'registered' || SourceAdapter::status() !== 'registered' ||
                !$builder->getType('ytb_booking_preview') || !$builder->getType('grid')) { return; }
            self::prepare($app(\YOOtheme\Metadata::class));
        } catch (\Throwable $ignored) {
            // An unsupported editor must not break WordPress or its standalone booking plugin.
        }
    }

    private static function eligible(): bool
    {
        $native = NativeAdapter::status();
        return $native['active'] && in_array($native['state'], ['module_loading','module_queued','registered'], true) &&
            current_user_can('edit_theme_options');
    }

    public static function prepare(mixed $metadata): bool
    {
        if (!self::eligible() || !$metadata instanceof \YOOtheme\Metadata) { return false; }
        if ($metadata->get(self::DATA) !== null || $metadata->get(self::SCRIPT) !== null) { return false; }
        $root = dirname(__DIR__, 2);
        if (!is_readable($root . '/yootheme/presets/library.js')) { return false; }
        $payload = wp_json_encode(PresetCatalog::payload(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if (!is_string($payload)) { return false; }
        $url = wp_make_link_relative(plugins_url('yootheme/presets/library.js', $root . '/yt-booking.php'));
        if (!is_string($url) || !str_starts_with($url, '/') || str_starts_with($url, '//') ||
            !str_ends_with($url, '/yootheme/presets/library.js')) { return false; }
        $url = add_query_arg('ver', '0.0.8', $url);
        // Metadata is request-local; roll back only our own tags if an unexpected failure occurs.
        try {
            $metadata->set(self::DATA, 'window.ytBookingPresetData = ' . $payload . ';');
            $metadata->set(self::SCRIPT, ['src'=>$url,'type'=>'module']);
            return true;
        } catch (\Throwable $ignored) {
            $metadata->del(self::DATA);
            $metadata->del(self::SCRIPT);
            return false;
        }
    }
}
