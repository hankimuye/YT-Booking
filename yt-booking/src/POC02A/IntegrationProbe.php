<?php
declare(strict_types=1);
namespace YTBooking\POC02A;

if (!defined('ABSPATH')) { exit; }

final class IntegrationProbe
{
    private const ACTION = 'ytb_poc02a_integration';

    public static function register(): void
    {
        add_action('admin_post_' . self::ACTION, [self::class, 'download']);
    }

    public static function controls(): void
    {
        $state = NativeAdapter::status();
        echo '<h2>' . esc_html__('Visual integration qualification (POC-02A)', 'yt-booking') . '</h2>';
        echo '<p>' . esc_html__('Use a draft test page. In YOOtheme Builder, add YT Booking Preview from Custom and edit its settings. On a regular WordPress page use a Shortcode block with:', 'yt-booking') . '</p>';
        echo '<p><code>[yt_booking_preview fixture="cottage" show_rate="1"]</code></p>';
        echo '<p>' . esc_html__('All displayed data is fictional. Neither channel accepts bookings. The report tests server-side registration and rendering, not manual editor actions.', 'yt-booking') . '</p>';
        echo '<p><strong>' . esc_html__('YOOtheme adapter:', 'yt-booking') . '</strong> <code>' .
            esc_html($state['state']) . '</code></p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="' . esc_attr(self::ACTION) . '">';
        wp_nonce_field(self::ACTION);
        submit_button(__('Run visual integration checks and download JSON', 'yt-booking'));
        echo '</form>';
    }

    public static function download(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Access denied.', 'yt-booking'), '', ['response' => 403]);
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            wp_die(esc_html__('POST required.', 'yt-booking'), '', ['response' => 405]);
        }
        check_admin_referer(self::ACTION);
        if (!is_ssl()) {
            wp_die(esc_html__('HTTPS required.', 'yt-booking'), '', ['response' => 400]);
        }
        $json = wp_json_encode(self::report(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) {
            wp_die(esc_html__('Could not encode integration report.', 'yt-booking'), '', ['response' => 500]);
        }
        nocache_headers();
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="YT_Booking_POC_02A_integration.json"');
        echo $json . "\n";
        exit;
    }

    public static function report(): array
    {
        global $shortcode_tags, $wp_version;
        $checks = [
            'shortcode_registered' => 'blocked', 'standalone_render' => 'not_checked',
            'standalone_settings' => 'not_checked', 'escaped_and_allowlisted' => 'not_checked',
        ];
        // Never invoke a colliding third-party shortcode.
        try {
            if (($shortcode_tags[Preview::SHORTCODE] ?? null) === [Preview::class, 'shortcode']) {
                $checks['shortcode_registered'] = 'ready';
                $html = do_shortcode('[yt_booking_preview fixture="cottage" show_rate="1"]');
                $checks['standalone_render'] = str_contains($html, 'data-ytb-poc02a="standalone"') &&
                    str_contains($html, 'data-ytb-rate="demo"') && str_contains($html, '900.00') &&
                    str_contains($html, 'data-ytb-notice="synthetic"') && !str_contains($html, 'uk-card') ? 'ready' : 'blocked';
                $html = do_shortcode('[yt_booking_preview fixture="suite" heading="Example heading" heading_tag="h2" show_rate="0"]');
                $checks['standalone_settings'] = str_contains($html, '<h2>Example heading</h2>') &&
                    !str_contains($html, 'data-ytb-rate="demo"') && str_contains($html, 'data-ytb-notice="synthetic"') ? 'ready' : 'blocked';
                $bad = Preview::shortcode(['fixture' => '../../other', 'heading' => '<script>x</script>', 'heading_tag' => 'script',
                    'show_rate' => '1', 'style' => 'arbitrary-class', 'amount' => '0']);
                $checks['escaped_and_allowlisted'] = str_contains($bad, '&lt;script&gt;x&lt;/script&gt;') &&
                    !str_contains($bad, '<script>') && !str_contains($bad, '../../other') &&
                    !str_contains($bad, 'arbitrary-class') && str_contains($bad, '75.00') &&
                    str_contains($bad, 'data-ytb-notice="synthetic"') ? 'ready' : 'blocked';
            }
        } catch (\Throwable $ignored) {
            foreach ($checks as &$status) { if ($status === 'not_checked') { $status = 'blocked'; } }
            unset($status);
        }
        $native = NativeAdapter::proof();
        foreach ($native as $id => $status) { $checks[$id] = $status; }
        $state = NativeAdapter::status();
        $passed = count(array_filter($checks, static fn($status) => $status === 'ready'));
        $outcome = 'blocked';
        if ($passed === count($checks)) {
            $outcome = $state['exact_target'] ? 'native_probe_passed' : 'native_preview_other_version';
        } elseif ($passed === 4 && in_array($state['state'], ['inactive', 'too_old', 'unsupported_version'], true) &&
            count(array_filter($native, static fn($status) => $status === 'not_checked')) === count($native)) {
            $outcome = 'standalone_probe_passed';
        }
        return [
            'format' => 'yt-booking-poc02a-integration-v1', 'build' => \YTBooking\POC01A\Diagnostics::VERSION,
            'round' => 'POC-02A', 'generated_utc' => gmdate('Y-m-d\TH:i:s\Z'),
            'platform' => ['wordpress' => \YTBooking\POC01A\Diagnostics::numericVersion($wp_version ?? null),
                'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION,
                'yootheme' => $state],
            'outcome' => $outcome, 'ready_checks' => $passed, 'total_checks' => count($checks),
            'qualification' => 'not_checked', 'booking_enabled' => false, 'real_data_used' => false,
            'manual_editor_insert_edit_save_preview' => 'not_checked', 'manual_standalone_theme' => 'not_checked',
            'checks' => $checks,
        ];
    }
}
