<?php
// Standalone PHP harness. No WP or DB; actual PHP runtime required.
define('ABSPATH', __DIR__);
$wp_version = '7.2';
$admin=false; $nonce=false; $ssl=true;
function current_user_can($cap) { return $GLOBALS['admin'] && $cap==='manage_options'; }
function __($text,$domain='') { return $text; }
function esc_html($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
function wp_die($message,$title='',$args=[]) { throw new RuntimeException($message,$args['response']??500); }
function check_admin_referer($action) { if (!$GLOBALS['nonce']) { throw new RuntimeException('bad nonce',403); } }
function is_ssl() { return $GLOBALS['ssl']; }
require __DIR__ . '/../../yt-booking/src/Diagnostics.php';
foreach (['ExactMoney','CalendarMath','CanonicalCrypto','CoreProbe'] as $module) {
    require __DIR__ . '/../../yt-booking/src/POC01C/' . $module . '.php';
}
use YTBooking\POC01C\CoreProbe;
function denied(int $status): void {
    try { CoreProbe::download(); } catch (RuntimeException $e) {
        if ($e->getCode()===$status) { return; } throw $e;
    }
    throw new RuntimeException('Unauthorized request unexpectedly accepted');
}
denied(403);
$admin=true; $_SERVER['REQUEST_METHOD']='GET'; denied(405);
$_SERVER['REQUEST_METHOD']='POST'; denied(403);
$nonce=true; $ssl=false; denied(400);
$report=(new CoreProbe())->report();
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),"\n";
if ($report['outcome']!=='probe_passed' || $report['ready_checks']!==37 || $report['total_checks']!==37 ||
    $report['booking_enabled']!==false || $report['qualification']!=='not_checked') {
    exit(1);
}
echo "4 negative request guards and 37 core proof groups passed\n";
