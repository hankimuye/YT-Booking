<?php
// Standalone PHP >=8.3 synthetic test, not actual WordPress integration.
define('ABSPATH', __DIR__);
$wp_version = '7.2';
$admin = true;
$nonce_ok = false;
$active_template = 'other';
$themes = [];
function wp_get_environment_type() { return 'staging'; }
function is_ssl() { return true; }
function is_multisite() { return false; }
function current_user_can($cap) { return $GLOBALS['admin'] && $cap === 'manage_options'; }
function __($s, $domain = '') { return $s; }
function esc_html($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function esc_url($s) { return $s; }
function esc_attr($s) { return esc_html($s); }
function wp_die($message, $title = '', $args = []) { throw new RuntimeException($message, $args['response'] ?? 500); }
function check_admin_referer($action) {
    if (!$GLOBALS['nonce_ok']) { throw new RuntimeException('bad nonce', 403); }
}
function wp_mail() {}
function wp_get_theme($slug = null) {
    $slug ??= $GLOBALS['active_template'];
    return $GLOBALS['themes'][$slug] ?? new FakeTheme($slug, false, '', '');
}
class FakeTheme {
    public function __construct(private string $slug, private bool $exists, private string $name,
        private string $version, private ?string $parent = null) {}
    public function get_template() { return $this->parent ?? $this->slug; }
    public function exists() { return $this->exists; }
    public function get($key) { return $key === 'Name' ? $this->name : $this->version; }
}
class FakeDb {
    public string $charset = 'utf8mb4';
    public string $prefix = 'private_canary_';
    public string $server = '8.0.46-37-private_canary';
    public bool $throws = false;
    public function db_server_info() {
        if ($this->throws) { throw new RuntimeException('private_canary'); }
        return $this->server;
    }
}
$wpdb = new FakeDb();
require __DIR__ . '/../../yt-booking/src/Diagnostics.php';
use YTBooking\POC01A\Diagnostics as D;
$count = 0;
function verify($condition, $label) {
    if (!$condition) { throw new RuntimeException("Failed: $label"); }
    $GLOBALS['count']++;
}
function denial($callback, $code, $label) {
    try { $callback(); } catch (RuntimeException $e) { verify($e->getCode() === $code, $label); return; }
    throw new RuntimeException("Failed: $label accepted");
}
verify(D::numericVersion('8.0.46-37-private') === '8.0.46', 'numeric redaction');
verify(D::numericVersion('private_canary') === null, 'malformed version');
verify(D::databaseVersion('5.5.5-10.11.6-MariaDB-private') === ['family'=>'MariaDB','version'=>'10.11.6'], 'MariaDB compatibility prefix');
verify(D::databaseVersion('8.0.46-37-Percona') === ['family'=>'Percona','version'=>'8.0.46'], 'Percona metadata');
$report = D::report();
verify($report['qualification'] === 'not_checked' && !$report['booking_enabled'], 'no qualification or bookings');
verify($report['checks']['yootheme']['status'] === 'not_configured', 'theme optional');
verify(!str_contains(json_encode($report), 'private_canary'), 'report redaction');
verify($report['checks']['table_prefix_candidate']['value'] === true, 'prefix candidate');
verify($report['checks']['database_version']['value']['version'] === '8.0.46', 'database metadata');
$wpdb->prefix = str_repeat('x', 64);
verify(D::report()['checks']['table_prefix_candidate']['status'] === 'warning', 'overlong prefix');
$wpdb->throws = true;
verify(D::report()['checks']['database_version']['status'] === 'warning', 'DB inspection failure');
verify(!str_contains(json_encode(D::report()), 'private_canary'), 'exception redaction');
$themes['yootheme'] = new FakeTheme('yootheme', true, 'YOOtheme', '5.0.59');
verify(D::report()['checks']['yootheme']['value']['state'] === 'installed_inactive', 'inactive theme');
$active_template = 'yootheme';
verify(D::report()['checks']['yootheme']['status'] === 'warning', 'old theme version');
$themes['yootheme'] = new FakeTheme('yootheme', true, 'YOOtheme', '5.0.60');
verify(D::report()['checks']['yootheme']['status'] === 'ready', 'minimum theme metadata');
$active_template = 'custom-child';
$themes['custom-child'] = new FakeTheme('custom-child', true, 'Private child', '1.0', 'yootheme');
verify(D::report()['checks']['yootheme']['value']['state'] === 'active', 'child theme parent');
$admin = false;
denial([D::class, 'screen'], 403, 'screen permission');
denial([D::class, 'export'], 403, 'export permission');
$admin = true;
$_SERVER['REQUEST_METHOD'] = 'GET';
denial([D::class, 'export'], 405, 'export GET rejection');
$_SERVER['REQUEST_METHOD'] = 'POST';
denial([D::class, 'export'], 403, 'nonce rejection');
echo "$count synthetic assertions passed\n";
