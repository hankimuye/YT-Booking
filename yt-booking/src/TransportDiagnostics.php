<?php
namespace YTBooking\POC01B;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Transport discovery uses only the existing ordinary WordPress connection.
 * It never opens a connection, changes configuration or runs the DB probe.
 */
final class TransportDiagnostics
{
    private const ACTION = 'ytb_poc01b_transport';

    public static function register(): void
    {
        add_action('admin_post_' . self::ACTION, [self::class, 'download']);
    }

    public static function controls(): void
    {
        echo '<h2>' . esc_html__('Database connection diagnostics', 'yt-booking') . '</h2>';
        echo '<p>' . esc_html__('Read-only transport metadata helps diagnose an unsupported database connection. No new connection or test tables are created.', 'yt-booking') . '</p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="' . esc_attr(self::ACTION) . '">';
        wp_nonce_field(self::ACTION);
        submit_button(__('Download database transport JSON (read-only)', 'yt-booking'), 'secondary');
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
            wp_die(esc_html__('Could not encode transport diagnostic.', 'yt-booking'), '', ['response' => 500]);
        }
        nocache_headers();
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="YT_Booking_POC_01B_transport.json"');
        echo $json . "\n";
        exit;
    }

    /** Classification only, never return the configured host or perform DNS resolution. */
    public static function hostKind(mixed $host): string
    {
        if (!is_string($host) || $host === '') {
            return 'unknown';
        }
        if ($host === 'localhost') {
            return 'localhost';
        }
        if (in_array($host, ['127.0.0.1', '::1'], true)) {
            return 'canonical_loopback';
        }
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return 'other_ipv4_literal';
        }
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            return 'other_ipv6_literal';
        }
        if (preg_match('/^[a-zA-Z0-9_.-]+$/D', $host) === 1) {
            return 'hostname';
        }
        return 'other';
    }

    /** Return a fixed enum rather than the mysqli host_info string. */
    public static function transportKind(mixed $info): string
    {
        if (!is_string($info) || $info === '') {
            return 'unknown';
        }
        $info = strtolower($info);
        if (str_contains($info, 'via unix socket')) {
            return 'unix_socket';
        }
        if (str_contains($info, 'via tcp/ip')) {
            return 'tcp_ip';
        }
        if (str_contains($info, 'via named pipe')) {
            return 'named_pipe';
        }
        return 'other';
    }

    private static function value(\mysqli $db, string $sql, string $field): mixed
    {
        try {
            $rows = ProbeSession::rows($db, $sql);
            return count($rows) === 1 ? ($rows[0][$field] ?? null) : null;
        } catch (\Throwable $ignored) {
            // No raw error, SQL, connection identifiers, or configuration details exported.
            return null;
        }
    }

    private static function boolValue(mixed $value): ?bool
    {
        return match (strtolower((string) $value)) {
            '1', 'on', 'yes' => true,
            '0', 'off', 'no' => false,
            default => null,
        };
    }

    public static function report(): array
    {
        global $wpdb, $wp_version;
        $standard = is_object($wpdb) && get_class($wpdb) === 'wpdb';
        $dropin = defined('WP_CONTENT_DIR') && file_exists(WP_CONTENT_DIR . '/db.php');
        $config = [
            'standard_wpdb' => $standard,
            'database_dropin_present' => $dropin,
            'default_client_flags' => !defined('MYSQL_CLIENT_FLAGS') || MYSQL_CLIENT_FLAGS === 0,
            'persistent_prefix' => defined('DB_HOST') && is_string(DB_HOST) && str_starts_with(strtolower(DB_HOST), 'p:'),
            'host_parse' => 'not_checked',
            'configured_host_kind' => 'unknown',
            'explicit_port' => null,
            'explicit_socket' => null,
            'documented_transip_endpoint_shape' => null,
        ];
        $connection = [
            'existing_handle_available' => false,
            'observed_transport' => 'unknown',
            'tls' => 'unknown',
            'tls_protocol' => null,
            'tls_peer_verification' => 'not_checked',
            'server_requires_secure_transport' => null,
            'database_read_only' => null,
            'selected_database_matches_config' => null,
            'server_version' => null,
        ];
        if ($standard && !$dropin && defined('DB_HOST') && is_string(DB_HOST) && !$config['persistent_prefix']) {
            try {
                $host = $wpdb->parse_db_host(DB_HOST);
                if (is_array($host) && count($host) === 4 && is_string($host[0])) {
                    $config['host_parse'] = 'parsed';
                    $config['configured_host_kind'] = self::hostKind($host[0]);
                    $config['explicit_port'] = $host[1] !== null;
                    $config['explicit_socket'] = is_string($host[2]) && $host[2] !== '';
                    $config['documented_transip_endpoint_shape'] = DatabaseProbe::isTransipEndpoint(DB_HOST, $host);
                } else {
                    $config['host_parse'] = 'unparsed';
                }
            } catch (\Throwable $ignored) {
                $config['host_parse'] = 'unparsed';
            }
        }
        // Never inspect an alternate routing adapter or open a handle for discovery.
        if ($standard && !$dropin && extension_loaded('mysqli')) {
            try {
                $db = $wpdb->dbh;
                if ($db instanceof \mysqli) {
                    $connection['existing_handle_available'] = true;
                    $connection['observed_transport'] = self::transportKind($db->host_info);
                    $cipher = self::value($db, "SHOW SESSION STATUS LIKE 'Ssl_cipher'", 'Value');
                    if (is_string($cipher)) {
                        $connection['tls'] = $cipher === '' ? 'not_encrypted' : 'encrypted';
                    }
                    $protocol = self::value($db, "SHOW SESSION STATUS LIKE 'Ssl_version'", 'Value');
                    if ($connection['tls'] === 'encrypted' &&
                        in_array($protocol, ['TLSv1', 'TLSv1.1', 'TLSv1.2', 'TLSv1.3'], true)) {
                        $connection['tls_protocol'] = $protocol;
                    }
                    $connection['server_requires_secure_transport'] = self::boolValue(
                        self::value($db, "SHOW VARIABLES LIKE 'require_secure_transport'", 'Value')
                    );
                    $connection['database_read_only'] = self::boolValue(
                        self::value($db, 'SELECT @@read_only AS read_only_status', 'read_only_status')
                    );
                    $selected = self::value($db, 'SELECT DATABASE() AS selected_db', 'selected_db');
                    if (is_string($selected) && defined('DB_NAME') && is_string(DB_NAME)) {
                        $connection['selected_database_matches_config'] = $selected === DB_NAME;
                    }
                    $version = self::value($db, 'SELECT VERSION() AS server_version', 'server_version');
                    if (is_string($version)) {
                        $connection['server_version'] = \YTBooking\POC01A\Diagnostics::databaseVersion($version);
                    }
                }
            } catch (\Throwable $ignored) {
                // Leave unobserved fields unknown; never expose exceptions or raw properties.
            }
        }
        return [
            'format' => 'yt-booking-poc01b-transport-v1', 'build' => \YTBooking\POC01A\Diagnostics::VERSION,
            'round' => 'POC-01B', 'generated_utc' => gmdate('Y-m-d\TH:i:s\Z'),
            'wordpress' => \YTBooking\POC01A\Diagnostics::numericVersion($wp_version ?? null),
            'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION,
            'configuration' => $config, 'existing_connection' => $connection,
            'new_connection_opened' => false, 'probe_run' => false,
            'qualification' => 'not_checked', 'booking_enabled' => false,
        ];
    }
}
