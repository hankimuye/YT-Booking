<?php
// PHP-only synthetic tests. No database connection, no WordPress runtime.
define('ABSPATH', __DIR__);
$admin = false; $ssl = true; $nonce = false;
function current_user_can($cap) { return $GLOBALS['admin'] && $cap === 'manage_options'; }
function __($s, $domain = '') { return $s; }
function esc_html($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function wp_die($message, $title = '', $args = []) { throw new RuntimeException($message, $args['response'] ?? 500); }
function check_admin_referer($action) {
    if (!$GLOBALS['nonce']) { throw new RuntimeException('bad nonce', 403); }
}
function is_ssl() { return $GLOBALS['ssl']; }
require __DIR__ . '/../../yt-booking/src/DatabaseProbe.php';
use YTBooking\POC01B\DatabaseProbe as P;
use YTBooking\POC01B\ProbeFailure;
$count = 0;
function verify($condition, $label) {
    if (!$condition) { throw new RuntimeException("Failed: $label"); }
    $GLOBALS['count']++;
}
function deny($callback, $code, $label) {
    try { $callback(); } catch (RuntimeException $e) { verify($e->getCode() === $code, $label); return; }
    throw new RuntimeException("Failed: $label accepted");
}
verify(P::tableNames('custom_') === ['gate'=>'custom_ytb_p1b_gate','data'=>'custom_ytb_p1b_data','journal'=>'custom_ytb_p1b_journal'], 'reserved prefix');
foreach (['', 'a`x', 'a;DROP TABLE', str_repeat('x', 64), 'a-b', 'prefix ' ] as $prefix) {
    try { P::tableNames($prefix); throw new RuntimeException('invalid prefix accepted'); }
    catch (ProbeFailure $e) { verify(true, 'invalid prefix rejected'); }
}
verify(P::validMarker('yt-booking-poc01b-v1:' . str_repeat('a',32)), 'marker accepted');
foreach (['', 'unrelated', 'yt-booking-poc01b-v1:' . str_repeat('g',32),
          'yt-booking-poc01b-v1:' . str_repeat('a',31), 'yt-booking-poc01b-v1:' . str_repeat('a',32) . 'x'] as $marker) {
    verify(!P::validMarker($marker), 'invalid marker rejected');
}
foreach ([[P::class,'runAction'],[P::class,'cleanupAction']] as $callback) {
    $admin=false; $nonce=false; $ssl=true;
    deny($callback,403,'nonadmin');
    $admin=true; $_SERVER['REQUEST_METHOD']='GET';
    deny($callback,405,'GET');
    $_SERVER['REQUEST_METHOD']='POST';
    deny($callback,403,'nonce');
    $nonce=true; $_POST=[];
    deny($callback,400,'confirmation absent');
    $_POST['ytb_confirm']=['yes'];
    deny($callback,400,'confirmation array');
    $_POST['ytb_confirm']='yes'; $ssl=false;
    deny($callback,400,'HTTPS required');
}
echo "$count synthetic assertions passed\n";
