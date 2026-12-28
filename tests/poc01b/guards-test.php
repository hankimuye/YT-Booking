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
require __DIR__ . '/../../yt-booking/src/TransportDiagnostics.php';
use YTBooking\POC01B\TransportDiagnostics as T;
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
verify(T::hostKind('localhost') === 'localhost', 'localhost classification');
verify(T::hostKind('127.0.0.1') === 'canonical_loopback', 'loopback classification');
verify(T::hostKind('::1') === 'canonical_loopback', 'IPv6 loopback classification');
verify(T::hostKind('192.0.2.1') === 'other_ipv4_literal', 'IPv4 literal classification');
verify(T::hostKind('2001:db8::1') === 'other_ipv6_literal', 'IPv6 literal classification');
verify(T::hostKind('db.example.invalid') === 'hostname', 'hostname classification');
verify(T::hostKind(null) === 'unknown', 'unknown host classification');
verify(T::transportKind('private-host via TCP/IP') === 'tcp_ip', 'TCP classification');
verify(T::transportKind('private-host via UNIX socket') === 'unix_socket', 'socket classification');
verify(T::transportKind('private-host via Named Pipe') === 'named_pipe', 'pipe classification');
verify(T::transportKind('private-host') === 'other', 'unknown transport classification');
$admin = false; $nonce = false; $ssl = true;
deny([T::class,'download'],403,'transport nonadmin');
$admin = true; $_SERVER['REQUEST_METHOD']='GET';
deny([T::class,'download'],405,'transport GET');
$_SERVER['REQUEST_METHOD']='POST';
deny([T::class,'download'],403,'transport nonce');
$nonce=true; $ssl=false;
deny([T::class,'download'],400,'transport HTTPS required');
$host = 'test-site.db.transip.me';
verify(P::isTransipEndpoint($host, [$host,null,null,false]), 'documented provider endpoint');
verify(P::isTransipEndpoint('A.db.transip.me', ['A.db.transip.me',null,null,false]), 'case-insensitive DNS shape');
verify(!P::isTransipEndpoint($host, [$host,3306,null,false]), 'explicit port not allowed');
verify(!P::isTransipEndpoint($host, [$host,null,'/tmp/mysql.sock',false]), 'socket not allowed');
verify(!P::isTransipEndpoint($host, [$host,null,null,true]), 'IPv6 parse not allowed');
verify(!P::isTransipEndpoint($host, ['another.db.transip.me',null,null,false]), 'different parsed host refused');
verify(!P::isTransipEndpoint($host, ['host'=>$host,'port'=>null,'socket'=>null,'ipv6'=>false]), 'non-list refused');
foreach (['db.transip.me','db.example.invalid','abc.db.transip.me.evil.invalid',
          'abc.evil-db.transip.me','-abc.db.transip.me','abc-.db.transip.me','abc.db.transip.me.',
          'p:abc.db.transip.me','127.0.0.1','abc.xyz.db.transip.me'] as $bad) {
    verify(!P::isTransipEndpoint($bad, [$bad,null,null,false]), 'endpoint refused');
}
verify(P::matchesTransipTcpInfo($host, $host . ' via TCP/IP'), 'exact observed endpoint');
verify(!P::matchesTransipTcpInfo($host, 'another.db.transip.me via TCP/IP'), 'different endpoint refused');
verify(!P::matchesTransipTcpInfo($host, $host . ' via UNIX socket'), 'different transport refused');
verify(!P::matchesTransipTcpInfo($host, null), 'unknown transport refused');
echo "$count synthetic assertions passed\n";
