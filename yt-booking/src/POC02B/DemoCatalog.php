<?php
declare(strict_types=1);
namespace YTBooking\POC02B;

use YTBooking\POC02A\Preview;

if (!defined('ABSPATH')) { exit; }

/** Fixed public projection for developer/demo use. No WP posts, database, or real inventory. */
final class DemoCatalog
{
    public const MAX_RESULTS = 4;
    public const LOCATION_FIELDS = ['demo_id','title','description','country','image','image_alt','link','notice'];
    public const OFFER_FIELDS = ['demo_id','title','description','location_id','location_title','country',
        'sample_rate','currency','rental_period','image','image_alt','link','notice'];

    public static function locationOptions(bool $all = false): array
    {
        $options = [];
        if ($all) { $options[__('All demo locations', 'yt-booking')] = 'all'; }
        $options[__('Portugal — Demo', 'yt-booking')] = 'portugal';
        $options[__('United States — Demo', 'yt-booking')] = 'usa';
        $options[__('Spain — Demo', 'yt-booking')] = 'spain';
        return $options;
    }

    public static function offerOptions(): array
    {
        return [__('Garden Studio — Demo', 'yt-booking') => 'studio', __('Garden Room — Demo', 'yt-booking') => 'room',
            __('Harbour Suite — Demo', 'yt-booking') => 'suite', __('Hill Cottage — Demo', 'yt-booking') => 'cottage'];
    }

    private static function locationRecords(): array
    {
        return [
            'portugal' => ['title' => __('Garden House', 'yt-booking'), 'country' => __('Portugal', 'yt-booking'),
                'description' => __('Fictional location with a studio and a guest room.', 'yt-booking')],
            'usa' => ['title' => __('Harbour House', 'yt-booking'), 'country' => __('United States', 'yt-booking'),
                'description' => __('Fictional location with a suite for short stays.', 'yt-booking')],
            'spain' => ['title' => __('Hill House', 'yt-booking'), 'country' => __('Spain', 'yt-booking'),
                'description' => __('Fictional location with a cottage for longer stays.', 'yt-booking')],
        ];
    }

    private static function offerRecords(): array
    {
        // Reuse the earlier proof's fixed fixture values without making its renderer depend on sources.
        $base = Preview::fixtures();
        return [
            'studio' => $base['studio'] + ['location_id' => 'portugal'],
            'room' => ['name' => __('Garden Room', 'yt-booking'), 'description' => __('A guest room for one or two people.', 'yt-booking'),
                'currency' => 'EUR', 'amount' => '55.00', 'period' => 'night', 'location_id' => 'portugal'],
            'suite' => $base['suite'] + ['location_id' => 'usa'],
            'cottage' => $base['cottage'] + ['location_id' => 'spain'],
        ];
    }

    private static function imageUrl(): string
    {
        // A local bundled illustration, not a URL or file path accepted from a query.
        $path = wp_make_link_relative(plugins_url('assets/demo-accommodation.png', dirname(__DIR__, 2) . '/yt-booking.php'));
        if (!str_starts_with($path, '/') || str_starts_with($path, '//')) { return ''; }
        return esc_url_raw($path);
    }

    private static function notice(): string
    {
        return esc_html__('Fictional demo only — not bookable.', 'yt-booking');
    }

    private static function title(string $name): string
    {
        /* translators: %s: fictional demo name. */
        return esc_html(sprintf(__('Demo · %s', 'yt-booking'), $name));
    }

    private static function imageAlt(): string
    {
        return esc_html__('Illustration marking fictional accommodation data.', 'yt-booking');
    }

    /** No arbitrary identifier, URL, amount, property or field arguments. Invalid scopes fail closed. */
    private static function scope(mixed $value, bool $allowAll = false): ?string
    {
        if (!is_string($value) || strlen($value) > 24) { return null; }
        if ($allowAll && $value === 'all') { return 'all'; }
        return isset(self::locationRecords()[$value]) ? $value : null;
    }

    private static function limit(mixed $value): int
    {
        if (!is_int($value) || $value < 1) { return 0; }
        return min($value, self::MAX_RESULTS);
    }

    public static function location(mixed $id): ?array
    {
        $id = self::scope($id);
        if ($id === null) { return null; }
        $row = self::locationRecords()[$id];
        return [
            'demo_id' => $id, 'title' => self::title($row['title']), 'description' => esc_html($row['description']),
            'country' => esc_html($row['country']), 'image' => self::imageUrl(), 'image_alt' => self::imageAlt(),
            'link' => '#ytb-demo-location-' . $id, 'notice' => self::notice(),
        ];
    }

    public static function locations(mixed $limit = self::MAX_RESULTS): array
    {
        $limit = self::limit($limit);
        if ($limit === 0) { return []; }
        $result = [];
        foreach (array_slice(array_keys(self::locationRecords()), 0, $limit) as $id) { $result[] = self::location($id); }
        return $result;
    }

    public static function offer(mixed $id, mixed $scope = 'all'): ?array
    {
        $scope = self::scope($scope, true);
        if ($scope === null || !is_string($id) || strlen($id) > 24) { return null; }
        $row = self::offerRecords()[$id] ?? null;
        if ($row === null || ($scope !== 'all' && $scope !== $row['location_id'])) { return null; }
        $location = self::locationRecords()[$row['location_id']];
        $period = $row['period'] === 'month' ? __('per month', 'yt-booking') : __('per night', 'yt-booking');
        /* translators: 1: ISO currency, 2: fixed decimal amount, 3: period. */
        $rate = sprintf(__('Example rate: %1$s %2$s %3$s', 'yt-booking'), $row['currency'], $row['amount'], $period);
        return [
            'demo_id' => $id, 'title' => self::title($row['name']), 'description' => esc_html($row['description']),
            'location_id' => $row['location_id'], 'location_title' => self::title($location['title']),
            'country' => esc_html($location['country']), 'sample_rate' => esc_html($rate),
            'currency' => $row['currency'], 'rental_period' => esc_html($period),
            'image' => self::imageUrl(), 'image_alt' => self::imageAlt(),
            'link' => '#ytb-demo-offer-' . $id, 'notice' => self::notice(),
        ];
    }

    public static function offers(mixed $scope = 'all', mixed $limit = self::MAX_RESULTS): array
    {
        $scope = self::scope($scope, true); $limit = self::limit($limit);
        if ($scope === null || $limit === 0) { return []; }
        $result = [];
        foreach (array_keys(self::offerRecords()) as $id) {
            if (($row = self::offer($id, $scope)) !== null) { $result[] = $row; }
            if (count($result) >= $limit) { break; }
        }
        return $result;
    }
}
