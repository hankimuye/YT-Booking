<?php
declare(strict_types=1);
namespace YTBooking\POC02A;

if (!defined('ABSPATH')) { exit; }

/** Public, explicitly inserted synthetic accommodation preview. No booking or storage. */
final class Preview
{
    public const SHORTCODE = 'yt_booking_preview';
    public const ELEMENT = 'ytb_booking_preview';
    public const DEFAULT_FIXTURE = 'studio';

    public static function register(): void
    {
        add_action('init', [self::class, 'registerShortcode']);
    }

    public static function registerShortcode(): void
    {
        // Do not replace another extension's shortcode.
        if (!shortcode_exists(self::SHORTCODE)) {
            add_shortcode(self::SHORTCODE, [self::class, 'shortcode']);
        }
    }

    public static function fixtures(): array
    {
        return [
            'studio' => ['name' => __('Garden Studio', 'yt-booking'), 'location' => __('Demo property · Portugal', 'yt-booking'),
                'description' => __('A compact studio with space for two guests.', 'yt-booking'), 'currency' => 'EUR', 'amount' => '75.00', 'period' => 'night'],
            'suite' => ['name' => __('Harbour Suite', 'yt-booking'), 'location' => __('Demo property · United States', 'yt-booking'),
                'description' => __('A spacious suite with a separate living area.', 'yt-booking'), 'currency' => 'USD', 'amount' => '140.00', 'period' => 'night'],
            'cottage' => ['name' => __('Hill Cottage', 'yt-booking'), 'location' => __('Demo property · Spain', 'yt-booking'),
                'description' => __('A furnished cottage for longer stays.', 'yt-booking'), 'currency' => 'EUR', 'amount' => '900.00', 'period' => 'month'],
        ];
    }

    /** Allowlisted properties. Unrecognized fixtures fall back to the labelled demo studio. */
    public static function settings(mixed $raw): array
    {
        $raw = is_array($raw) ? $raw : [];
        $fixture = $raw['fixture'] ?? self::DEFAULT_FIXTURE;
        if (!is_string($fixture) || !isset(self::fixtures()[$fixture])) { $fixture = self::DEFAULT_FIXTURE; }
        $heading = $raw['heading'] ?? '';
        if (!is_string($heading) || strlen($heading) > 160 || preg_match('//u', $heading) !== 1 ||
            preg_match('/[\x00-\x1f\x7f]/', $heading) === 1) { $heading = ''; }
        $show = in_array($raw['show_rate'] ?? true, [true, 1, '1', 'true', 'yes'], true);
        return [
            'fixture' => $fixture, 'heading' => trim($heading), 'show_rate' => $show,
            'style' => ($raw['style'] ?? '') === 'card' ? 'card' : 'plain',
            'heading_tag' => in_array($raw['heading_tag'] ?? '', ['h2', 'h3', 'h4'], true) ? $raw['heading_tag'] : 'h3',
        ];
    }

    /** Both channels render the same fixture; only native presentation has theme utility classes. */
    public static function content(mixed $raw, bool $native = false): string
    {
        $settings = self::settings($raw);
        $item = self::fixtures()[$settings['fixture']];
        $title = $settings['heading'] !== '' ? $settings['heading'] : $item['name'];
        $tag = $settings['heading_tag']; // The settings allowlist confines this to h2/h3/h4.
        $locationClass = $native ? ' class="uk-text-meta uk-margin-small-bottom"' : '';
        $titleClass = $native ? ' class="uk-margin-remove-top uk-margin-small-bottom"' : '';
        $priceClass = $native ? ' class="uk-text-lead uk-margin-small-top"' : '';
        $noticeClass = $native ? ' class="uk-text-meta uk-margin-small-top"' : '';
        $html = '<p' . $locationClass . '>' . esc_html($item['location']) . '</p>';
        $html .= '<' . $tag . $titleClass . '>' . esc_html($title) . '</' . $tag . '>';
        $html .= '<p>' . esc_html($item['description']) . '</p>';
        if ($settings['show_rate']) {
            $period = $item['period'] === 'month' ? __('per month', 'yt-booking') : __('per night', 'yt-booking');
            /* translators: 1: ISO currency, 2: synthetic decimal amount, 3: rental period. */
            $rate = sprintf(__('%1$s %2$s %3$s', 'yt-booking'), $item['currency'], $item['amount'], $period);
            $html .= '<p data-ytb-rate="demo"' . $priceClass . '><strong>' . esc_html($rate) . '</strong></p>';
        }
        $html .= '<p data-ytb-notice="synthetic"' . $noticeClass . '>' .
            esc_html__('Demo only — fictional accommodation and rate. Booking is not available.', 'yt-booking') . '</p>';
        return $html;
    }

    public static function shortcode(mixed $atts = [], mixed $content = null, string $tag = ''): string
    {
        // Ignore nested shortcode/content and every attribute outside settings().
        return '<article class="ytb-booking-preview" data-ytb-poc02a="standalone">' . self::content($atts) . '</article>';
    }
}
