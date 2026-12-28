<?php
namespace YTBooking\POC01A;

if (!defined('ABSPATH')) {
    exit;
}

/** Read-only metadata probe. No verification of transactions or external services. */
final class Diagnostics
{
    public const VERSION = '0.1.0-alpha.1';
    public const FORMAT = 'yt-booking-m01a-diagnostics-v1';
    private const CAP = 'manage_options';
    private const EXPORT = 'ytb_poc01a_export';

    public static function register(): void
    {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_post_' . self::EXPORT, [self::class, 'export']);
    }

    public static function menu(): void
    {
        add_menu_page(__('YT Booking diagnostics', 'yt-booking'), __('YT Booking', 'yt-booking'),
            self::CAP, 'yt-booking', [self::class, 'screen'], 'dashicons-calendar-alt');
    }

    private static function guard(): void
    {
        if (!current_user_can(self::CAP)) {
            wp_die(esc_html__('You are not permitted to access this diagnostic.', 'yt-booking'), '', ['response' => 403]);
        }
    }

    public static function export(): void
    {
        self::guard();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            wp_die(esc_html__('POST required.', 'yt-booking'), '', ['response' => 405]);
        }
        check_admin_referer(self::EXPORT);
        $json = wp_json_encode(self::report(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) {
            wp_die(esc_html__('Could not encode the diagnostic report.', 'yt-booking'), '', ['response' => 500]);
        }
        nocache_headers();
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="YT_Booking_M01A_diagnostics.json"');
        echo $json . "\n";
        exit;
    }

    /** Strip vendor suffixes, paths and other input: return only numerical version. */
    public static function numericVersion(mixed $raw): ?string
    {
        if (!is_string($raw) || !preg_match('/^(\d{1,4}\.\d{1,4}(?:\.\d{1,4})?)(?![\d.])/', $raw, $m)) {
            return null;
        }
        return $m[1];
    }

    public static function databaseVersion(mixed $raw): array
    {
        if (!is_string($raw)) {
            return ['family' => 'unknown', 'version' => null];
        }
        $family = stripos($raw, 'MariaDB') !== false ? 'MariaDB' :
            (stripos($raw, 'Percona') !== false ? 'Percona' : 'MySQL-compatible');
        // Some MariaDB servers report a 5.5.5 compatibility prefix.
        if ($family === 'MariaDB' && str_starts_with($raw, '5.5.5-')) {
            $raw = substr($raw, 6);
        }
        return ['family' => $family, 'version' => self::numericVersion($raw)];
    }

    private static function check(array &$checks, string $id, string $status, mixed $value = null): void
    {
        $checks[$id] = ['status' => $status, 'value' => $value];
    }

    private static function flag(array &$checks, string $id, bool $value, string $negative = 'blocked'): void
    {
        self::check($checks, $id, $value ? 'ready' : $negative, $value);
    }

    private static function yootheme(): array
    {
        $current = wp_get_theme();
        $template = $current->get_template();
        $root = wp_get_theme($template);
        $active = $template === 'yootheme' ||
            in_array($root->get('Name'), ['YOOtheme', 'YOOtheme Pro'], true);
        $candidate = $active ? $root : wp_get_theme('yootheme');
        if (!$candidate->exists()) {
            return ['status' => 'not_configured', 'value' => ['state' => 'not_detected', 'version' => null]];
        }
        $raw = $candidate->get('Version');
        $version = self::numericVersion($raw);
        $status = !$active ? 'not_configured' :
            ($version !== null && version_compare($raw, '5.0.60', '>=') ? 'ready' : 'warning');
        return ['status' => $status, 'value' => ['state' => $active ? 'active' : 'installed_inactive', 'version' => $version]];
    }

    public static function report(): array
    {
        global $wpdb, $wp_version;
        $checks = [];
        $wp = self::numericVersion($wp_version ?? null);
        self::check($checks, 'wordpress', $wp !== null && version_compare($wp_version, '7.2', '>=') ? 'ready' : 'blocked', $wp);
        self::check($checks, 'php', version_compare(PHP_VERSION, '8.3', '>=') ? 'ready' : 'blocked',
            PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION);
        self::flag($checks, 'php_64bit', PHP_INT_SIZE >= 8);
        self::flag($checks, 'mysqli', extension_loaded('mysqli'));
        self::flag($checks, 'runtime_functions', function_exists('random_bytes') && function_exists('hash_hmac') &&
            function_exists('json_encode') && class_exists('DateTimeImmutable') && class_exists('DateTimeZone'));
        $sodium = function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_encrypt') &&
            function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_decrypt');
        $openssl = function_exists('openssl_get_cipher_methods') && function_exists('openssl_encrypt') &&
            function_exists('openssl_decrypt') && in_array('aes-256-gcm', openssl_get_cipher_methods(), true);
        self::check($checks, 'crypto_candidate', $sodium || $openssl ? 'ready' : 'blocked',
            ['sodium_xchacha20poly1305' => $sodium, 'openssl_aes256gcm' => $openssl]);
        $database = ['family' => 'unknown', 'version' => null];
        try {
            if (is_object($wpdb) && method_exists($wpdb, 'db_server_info')) {
                $database = self::databaseVersion($wpdb->db_server_info());
            }
        } catch (\Throwable $ignored) {
            // Never include raw exception or connection details.
        }
        $floor = $database['family'] === 'MariaDB' ? '10.11' : '8.0';
        self::check($checks, 'database_version', $database['version'] !== null &&
            version_compare($database['version'], $floor, '>=') ? 'ready' : 'warning', $database);
        $prefix = $wpdb->prefix ?? null;
        self::flag($checks, 'table_prefix_candidate', is_string($prefix) &&
            preg_match('/^[A-Za-z0-9_]+$/D', $prefix) === 1 &&
            strlen($prefix . 'ytb_message_template_versions') <= 64, 'warning');
        self::flag($checks, 'connection_charset', isset($wpdb->charset) && $wpdb->charset === 'utf8mb4', 'warning');
        self::flag($checks, 'https_current_request', is_ssl(), 'warning');
        $env = wp_get_environment_type();
        self::check($checks, 'wp_environment', 'ready', in_array($env, ['local', 'development', 'staging', 'production'], true) ? $env : 'unknown');
        self::check($checks, 'multisite', is_multisite() ? 'warning' : 'ready', is_multisite());
        self::flag($checks, 'wp_cron_enabled', !defined('DISABLE_WP_CRON') || !DISABLE_WP_CRON, 'warning');
        self::flag($checks, 'wp_mail_available', function_exists('wp_mail'), 'warning');
        $checks['yootheme'] = self::yootheme();
        foreach (['database_writer', 'innodb_transactions', 'database_permissions', 'locking_and_migrations',
            'crypto_roundtrip', 'https_public_and_proxy', 'cron_execution', 'mail_delivery',
            'yootheme_integration', 'payment_providers', 'calendar_transport'] as $id) {
            self::check($checks, $id, 'not_checked');
        }
        $statuses = array_column($checks, 'status');
        $preflight = in_array('blocked', $statuses, true) ? 'blocked' :
            (in_array('warning', $statuses, true) ? 'warning' : 'metadata_checks_passed');
        return [
            'format' => self::FORMAT, 'build' => self::VERSION, 'round' => 'M01-A',
            'generated_utc' => gmdate('Y-m-d\TH:i:s\Z'),
            'preflight' => $preflight, 'qualification' => 'not_checked', 'booking_enabled' => false,
            'checks' => $checks,
        ];
    }

    public static function screen(): void
    {
        self::guard();
        $report = self::report();
        $labels = [
            'wordpress' => __('WordPress version', 'yt-booking'),
            'php' => __('PHP version', 'yt-booking'),
            'php_64bit' => __('64-bit PHP', 'yt-booking'),
            'mysqli' => __('MySQLi extension', 'yt-booking'),
            'runtime_functions' => __('Required runtime functions', 'yt-booking'),
            'crypto_candidate' => __('Crypto algorithm availability', 'yt-booking'),
            'database_version' => __('Database server version (metadata only)', 'yt-booking'),
            'table_prefix_candidate' => __('Table prefix length and character candidate', 'yt-booking'),
            'connection_charset' => __('Configured WordPress connection charset is utf8mb4', 'yt-booking'),
            'https_current_request' => __('HTTPS on this admin request', 'yt-booking'),
            'wp_environment' => __('WordPress environment setting', 'yt-booking'),
            'multisite' => __('Multisite enabled (not qualified)', 'yt-booking'),
            'wp_cron_enabled' => __('WP-Cron setting (not execution)', 'yt-booking'),
            'wp_mail_available' => __('WordPress mail function (not delivery)', 'yt-booking'),
            'yootheme' => __('YOOtheme version (optional)', 'yt-booking'),
            'database_writer' => __('Database writer identity', 'yt-booking'),
            'innodb_transactions' => __('InnoDB transactions', 'yt-booking'),
            'database_permissions' => __('Database permissions', 'yt-booking'),
            'locking_and_migrations' => __('Locking and migrations', 'yt-booking'),
            'crypto_roundtrip' => __('Crypto round-trip', 'yt-booking'),
            'https_public_and_proxy' => __('Public HTTPS and proxy behavior', 'yt-booking'),
            'cron_execution' => __('WP-Cron execution', 'yt-booking'),
            'mail_delivery' => __('Mail delivery', 'yt-booking'),
            'yootheme_integration' => __('Native YOOtheme integration', 'yt-booking'),
            'payment_providers' => __('Payment provider integration', 'yt-booking'),
            'calendar_transport' => __('Calendar transport', 'yt-booking'),
        ];
        $statusLabels = [
            'ready' => __('Metadata check passed', 'yt-booking'),
            'warning' => __('Review needed', 'yt-booking'),
            'blocked' => __('Blocked', 'yt-booking'),
            'not_configured' => __('Optional / not active', 'yt-booking'),
            'not_checked' => __('Not checked', 'yt-booking'),
            'metadata_checks_passed' => __('Metadata checks passed', 'yt-booking'),
        ];
        echo '<div class="wrap"><h1>' . esc_html__('YT Booking diagnostics', 'yt-booking') . '</h1>';
        echo '<p>' . esc_html__('M01-A · 0.1.0-alpha.1 — development platform foundation. No reservations, scheduled jobs or external service requests.', 'yt-booking') . '</p>';
        echo '<p><strong>' . esc_html__('Preflight:', 'yt-booking') . '</strong> ' .
            esc_html($statusLabels[$report['preflight']]) . ' — ' .
            esc_html__('Platform qualification is not yet complete.', 'yt-booking') . '</p>';
        echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__('Check', 'yt-booking') .
            '</th><th scope="col">' . esc_html__('Status', 'yt-booking') . '</th><th scope="col">' .
            esc_html__('Value', 'yt-booking') . '</th></tr></thead><tbody>';
        foreach ($report['checks'] as $id => $item) {
            $value = $item['value'] === null ? '—' : wp_json_encode($item['value'], JSON_UNESCAPED_SLASHES);
            echo '<tr><th scope="row">' . esc_html($labels[$id]) . '</th><td>' .
                esc_html($statusLabels[$item['status']]) . '</td><td><code>' . esc_html($value) . '</code></td></tr>';
        }
        echo '</tbody></table><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="' . esc_attr(self::EXPORT) . '">';
        wp_nonce_field(self::EXPORT);
        submit_button(__('Download redacted JSON', 'yt-booking'));
        echo '</form>';
        \YTBooking\Platform\FoundationAdmin::controls();
        \YTBooking\POC02B\SourceProbe::controls();
        \YTBooking\POC02C\PresetProbe::controls();
        \YTBooking\POC02A\IntegrationProbe::controls();
        \YTBooking\POC01C\CoreProbe::controls();
        \YTBooking\POC01B\TransportDiagnostics::controls();
        \YTBooking\POC01B\DatabaseProbe::controls();
        echo '</div>';
    }
}
