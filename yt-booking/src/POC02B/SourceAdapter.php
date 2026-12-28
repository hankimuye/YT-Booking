<?php
declare(strict_types=1);
namespace YTBooking\POC02B;

use YTBooking\POC02A\NativeAdapter;

if (!defined('ABSPATH')) { exit; }

/** Original, optional Source definitions. All resolver callbacks are static and cache-serializable. */
final class SourceAdapter
{
    public const LOCATION_TYPE = 'YtbDemoLocation';
    public const OFFER_TYPE = 'YtbDemoOffer';
    public const QUERY_FIELDS = ['ytb_demo_location','ytb_demo_locations','ytb_demo_offer','ytb_demo_offers'];

    private static string $state = 'not_started';
    private static ?\WeakMap $sources = null;

    public static function status(): string { return self::$state; }

    /** Invoked by the theme's source.init event, never loads the app on its own. */
    public static function register(mixed $source): void
    {
        $adapter = NativeAdapter::status();
        if (!$adapter['active'] || !in_array($adapter['state'], ['module_loading','module_queued','registered'], true)) {
            self::$state = 'native_unavailable'; return;
        }
        try {
            if (!is_object($source) || !method_exists($source, 'hasType') ||
                !method_exists($source, 'objectType') || !method_exists($source, 'queryType')) {
                self::$state = 'source_unavailable'; return;
            }
            self::$sources ??= new \WeakMap();
            if (isset(self::$sources[$source])) { self::$state = self::$sources[$source]; return; }
            if ($source->hasType(self::LOCATION_TYPE) || $source->hasType(self::OFFER_TYPE)) {
                self::$sources[$source] = self::$state = 'type_collision'; return;
            }
            // Do not materialize Query/schema during source.init: other listeners may still be adding types.
            $source->objectType(self::LOCATION_TYPE, self::locationConfig());
            $source->objectType(self::OFFER_TYPE, self::offerConfig());
            $source->queryType(self::queryConfig());
            self::$sources[$source] = self::$state = 'registered';
        } catch (\Throwable $ignored) {
            self::$state = 'source_error';
            if (is_object($source) && self::$sources !== null) { self::$sources[$source] = self::$state; }
        }
    }

    private static function publicFields(array $labels): array
    {
        $fields = [];
        foreach ($labels as $field => $label) { $fields[$field] = ['type' => 'String', 'metadata' => ['label' => $label]]; }
        return $fields;
    }

    public static function locationConfig(): array
    {
        $fields = self::publicFields([
            'demo_id' => __('Demo location ID', 'yt-booking'), 'title' => __('Title', 'yt-booking'),
            'description' => __('Description', 'yt-booking'), 'country' => __('Country', 'yt-booking'),
            'image' => __('Demo image', 'yt-booking'), 'image_alt' => __('Image alt text', 'yt-booking'),
            'link' => __('Demo anchor link', 'yt-booking'), 'notice' => __('Demo notice', 'yt-booking'),
        ]);
        $fields['offers'] = [
            'type' => ['listOf' => self::OFFER_TYPE],
            'args' => ['limit' => self::limitArg()],
            'metadata' => ['label' => __('Offers at this location (demo)', 'yt-booking'), 'fields' => ['limit' => self::limitField()]],
            'extensions' => ['call' => self::class . '::resolveLocationOffers'],
        ];
        return ['fields' => $fields, 'metadata' => ['type' => true, 'label' => __('YT Booking Demo Location', 'yt-booking')]];
    }

    public static function offerConfig(): array
    {
        return ['fields' => self::publicFields([
            'demo_id' => __('Demo offer ID', 'yt-booking'), 'title' => __('Title', 'yt-booking'),
            'description' => __('Description', 'yt-booking'), 'location_id' => __('Demo location ID', 'yt-booking'),
            'location_title' => __('Location title', 'yt-booking'), 'country' => __('Country', 'yt-booking'),
            'sample_rate' => __('Example rate (not bookable)', 'yt-booking'), 'currency' => __('Currency code', 'yt-booking'),
            'rental_period' => __('Rental period', 'yt-booking'), 'image' => __('Demo image', 'yt-booking'),
            'image_alt' => __('Image alt text', 'yt-booking'), 'link' => __('Demo anchor link', 'yt-booking'),
            'notice' => __('Demo notice', 'yt-booking'),
        ]), 'metadata' => ['type' => true, 'label' => __('YT Booking Demo Offer', 'yt-booking')]];
    }

    private static function limitArg(): array { return ['type' => 'Int', 'defaultValue' => DemoCatalog::MAX_RESULTS]; }
    private static function limitField(): array
    {
        return ['label' => __('Maximum demo items', 'yt-booking'), 'type' => 'select',
            'options' => ['1' => 1, '2' => 2, '3' => 3, '4' => 4]];
    }
    private static function choice(string $label, array $options): array
    {
        return ['label' => $label, 'type' => 'select', 'options' => $options];
    }
    private static function query(string $label, mixed $type, array $args, array $fields, string $method): array
    {
        return ['type' => $type, 'args' => $args, 'metadata' => ['label' => $label,
            'group' => __('YT Booking (Demo)', 'yt-booking'), 'fields' => $fields],
            'extensions' => ['call' => self::class . '::' . $method]];
    }

    public static function queryConfig(): array
    {
        $locationScope = self::choice(__('Demo location filter', 'yt-booking'), DemoCatalog::locationOptions(true));
        return ['fields' => [
            'ytb_demo_location' => self::query(__('YT Booking: Demo location', 'yt-booking'), self::LOCATION_TYPE,
                ['id' => ['type' => 'String', 'defaultValue' => 'portugal']],
                ['id' => self::choice(__('Location', 'yt-booking'), DemoCatalog::locationOptions())], 'resolveLocation'),
            'ytb_demo_locations' => self::query(__('YT Booking: Demo locations', 'yt-booking'), ['listOf' => self::LOCATION_TYPE],
                ['limit' => self::limitArg()], ['limit' => self::limitField()], 'resolveLocations'),
            'ytb_demo_offer' => self::query(__('YT Booking: Demo accommodation', 'yt-booking'), self::OFFER_TYPE,
                ['id' => ['type' => 'String', 'defaultValue' => 'studio'], 'location' => ['type' => 'String', 'defaultValue' => 'all']],
                ['id' => self::choice(__('Accommodation', 'yt-booking'), DemoCatalog::offerOptions()), 'location' => $locationScope], 'resolveOffer'),
            'ytb_demo_offers' => self::query(__('YT Booking: Demo accommodations', 'yt-booking'), ['listOf' => self::OFFER_TYPE],
                ['location' => ['type' => 'String', 'defaultValue' => 'all'], 'limit' => self::limitArg()],
                ['location' => $locationScope, 'limit' => self::limitField()], 'resolveOffers'),
        ]];
    }

    // Ignore GraphQL root/context/preview input except the explicit allowlisted arguments.
    // Defaults apply only to missing arguments; explicit null/invalid values fail closed.
    private static function arg(array $args, string $name, mixed $default): mixed
    {
        return array_key_exists($name, $args) ? $args[$name] : $default;
    }
    public static function resolveLocation(mixed $root, array $args): ?array { return DemoCatalog::location(self::arg($args, 'id', 'portugal')); }
    public static function resolveLocations(mixed $root, array $args): array { return DemoCatalog::locations(self::arg($args, 'limit', DemoCatalog::MAX_RESULTS)); }
    public static function resolveOffer(mixed $root, array $args): ?array
    {
        return DemoCatalog::offer(self::arg($args, 'id', 'studio'), self::arg($args, 'location', 'all'));
    }
    public static function resolveOffers(mixed $root, array $args): array
    {
        return DemoCatalog::offers(self::arg($args, 'location', 'all'), self::arg($args, 'limit', DemoCatalog::MAX_RESULTS));
    }
    public static function resolveLocationOffers(mixed $parent, array $args): array
    {
        // Lists resolve on the current selected location only; no global selected-location state.
        if (!is_array($parent) || !isset($parent['demo_id']) || $parent['demo_id'] === 'all') { return []; }
        return DemoCatalog::offers($parent['demo_id'], self::arg($args, 'limit', DemoCatalog::MAX_RESULTS));
    }
}
