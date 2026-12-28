<?php
/**
 * Plugin Name: YT Booking
 * Description: M01-A development foundation; gated schema and transaction infrastructure. No booking functionality yet.
 * Version: 0.1.0-alpha.1
 * Requires at least: 7.2
 * Requires PHP: 8.3
 * License: GPL-3.0-only
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: yt-booking
 */
if (!defined('ABSPATH')) {
    exit;
}

// Keep this entry point parseable on older PHP installations.
function ytb_poc01a_platform_block($network_wide = false) {
    global $wp_version;
    if (version_compare(PHP_VERSION, '8.3.0', '<')) {
        return __('YT Booking requires PHP 8.3 or later.', 'yt-booking');
    }
    if (!isset($wp_version) || version_compare($wp_version, '7.2', '<')) {
        return __('YT Booking requires WordPress 7.2 or later.', 'yt-booking');
    }
    if ($network_wide) {
        return __('Network activation is not supported in this development build.', 'yt-booking');
    }
    return '';
}

function ytb_poc01a_activate($network_wide = false) {
    $reason = ytb_poc01a_platform_block($network_wide);
    if ($reason !== '') {
        wp_die(esc_html($reason), '', array('response' => 400, 'back_link' => true));
    }
    // No automatic DDL on this alpha: an authorized administrator explicitly initiates staging foundation installation.
}
register_activation_hook(__FILE__, 'ytb_poc01a_activate');

$ytb_network_plugins = is_multisite() ? get_site_option('active_sitewide_plugins', array()) : array();
$ytb_network_active = is_array($ytb_network_plugins) && isset($ytb_network_plugins[plugin_basename(__FILE__)]);
$ytb_block = ytb_poc01a_platform_block($ytb_network_active);
unset($ytb_network_plugins, $ytb_network_active);
if ($ytb_block !== '') {
    $ytb_notice = function () use ($ytb_block) {
        if (current_user_can('activate_plugins') || current_user_can('manage_network_plugins')) {
            echo '<div class="notice notice-error"><p>' . esc_html($ytb_block) . '</p></div>';
        }
    };
    add_action('admin_notices', $ytb_notice);
    add_action('network_admin_notices', $ytb_notice);
    unset($ytb_notice, $ytb_block);
    return;
}
unset($ytb_block);

// Standalone shortcode and optional native hook work in front end and editor requests.
require_once __DIR__ . '/src/POC02A/Preview.php';
require_once __DIR__ . '/src/POC02A/NativeAdapter.php';
require_once __DIR__ . '/src/POC02B/DemoCatalog.php';
require_once __DIR__ . '/src/POC02B/SourceAdapter.php';
require_once __DIR__ . '/src/POC02C/PresetCatalog.php';
require_once __DIR__ . '/src/POC02C/PresetAdapter.php';
\YTBooking\POC02A\Preview::register();
\YTBooking\POC02A\NativeAdapter::register();

if (is_admin()) {
    require_once __DIR__ . '/src/Platform/Writer.php';
    require_once __DIR__ . '/src/Platform/Schema.php';
    require_once __DIR__ . '/src/Platform/Migrator.php';
    require_once __DIR__ . '/src/Platform/Gateway.php';
    require_once __DIR__ . '/src/Platform/FoundationAdmin.php';
    \YTBooking\Platform\FoundationAdmin::register();
    require_once __DIR__ . '/src/Diagnostics.php';
    require_once __DIR__ . '/src/DatabaseProbe.php';
    require_once __DIR__ . '/src/TransportDiagnostics.php';
    require_once __DIR__ . '/src/POC01C/ExactMoney.php';
    require_once __DIR__ . '/src/POC01C/CalendarMath.php';
    require_once __DIR__ . '/src/POC01C/CanonicalCrypto.php';
    require_once __DIR__ . '/src/POC01C/CoreProbe.php';
    \YTBooking\POC01A\Diagnostics::register();
    \YTBooking\POC01B\DatabaseProbe::register();
    \YTBooking\POC01B\TransportDiagnostics::register();
    \YTBooking\POC01C\CoreProbe::register();
    require_once __DIR__ . '/src/POC02A/IntegrationProbe.php';
    \YTBooking\POC02A\IntegrationProbe::register();
    require_once __DIR__ . '/src/POC02B/SourceProbe.php';
    \YTBooking\POC02B\SourceProbe::register();
    require_once __DIR__ . '/src/POC02C/PresetProbe.php';
    \YTBooking\POC02C\PresetProbe::register();
}
