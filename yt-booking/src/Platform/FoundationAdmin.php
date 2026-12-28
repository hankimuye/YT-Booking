<?php
declare(strict_types=1);
namespace YTBooking\Platform;
if (!defined('ABSPATH')) { exit; }

final class FoundationAdmin
{
    public const BUILD='0.1.0-alpha.1';
    private const ACTION='ytb_m01a_install';
    public static function register(): void
    {
        add_action('admin_post_'.self::ACTION,[self::class,'download']);
    }
    /** WordPress read-only advisory status. Never used to admit a domain write. */
    private static function advisory(): array
    {
        global $wpdb;
        try {
            $schema=new Schema($wpdb->prefix);
            $prior=$wpdb->suppress_errors(true);
            try {
                $meta=$wpdb->get_results($wpdb->prepare('SELECT TABLE_COMMENT marker FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s',$schema->name('runtime_gate')),ARRAY_A);
                if (!$meta) { return ['state'=>'not_installed','version'=>null]; }
                if (count($meta)!==1 || $meta[0]['marker']!==$schema->marker('runtime_gate')) { return ['state'=>'review_required','version'=>null]; }
                $rows=$wpdb->get_results('SELECT schema_version,state FROM '.$schema->table('runtime_gate').' WHERE singleton_id=1',ARRAY_A);
                if (!is_array($rows) || count($rows)!==1) { return ['state'=>'review_required','version'=>null]; }
                $state=$rows[0]['state']; $version=(int)$rows[0]['schema_version'];
                return ['state'=>in_array($state,['provisioning','migrating','blocked','ready'],true)?$state:'review_required','version'=>$version];
            } finally { $wpdb->suppress_errors($prior); }
        } catch (\Throwable $ignored) { return ['state'=>'review_required','version'=>null]; }
    }
    public static function controls(): void
    {
        $status=self::advisory();
        echo '<h2>'.esc_html__('Platform foundation (M01-A)','yt-booking').'</h2>';
        echo '<p>'.esc_html__('This development build installs and verifies nine empty platform tables on an authorized test site. Booking, guest access, payments and background jobs remain disabled. No sample accommodation or guest data is created. Existing demo presets remain available for development.','yt-booking').'</p>';
        echo '<p><strong>'.esc_html__('Schema status (advisory):','yt-booking').'</strong> '.esc_html($status['state']).' — '.esc_html(__('Schema version:','yt-booking')).' '.esc_html((string)($status['version']??'—')).'</p>';
        echo '<p>'.esc_html__('Installation is explicitly initiated here, including after a plugin update. It retains the empty foundation tables on deactivation and deletion. Do not run it on a production site. Take a database backup first.','yt-booking').'</p>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
        echo '<input type="hidden" name="action" value="'.esc_attr(self::ACTION).'">';
        wp_nonce_field(self::ACTION);
        echo '<p><label><input type="checkbox" name="test_confirmed" value="1" required> '.esc_html__('This is my authorized isolated test database, backed up; create or resume the empty YT Booking foundation tables.','yt-booking').'</label></p>';
        echo '<p><label><input type="checkbox" name="transip_confirmed" value="1"> '.esc_html__('This is the previously approved TransIP shared-hosting test endpoint. Allow the narrowly scoped non-TLS staging connection for this action only, not for production bookings.','yt-booking').'</label></p>';
        submit_button(__('Install / verify foundation and download JSON','yt-booking'));
        echo '</form>';
    }
    public static function download(): void
    {
        if (!current_user_can('manage_options')) { wp_die(esc_html__('Access denied.','yt-booking'),'', ['response'=>403]); }
        if (($_SERVER['REQUEST_METHOD']??'')!=='POST') { wp_die(esc_html__('POST required.','yt-booking'),'', ['response'=>405]); }
        check_admin_referer(self::ACTION);
        if (!is_ssl() || ($_POST['test_confirmed']??null)!=='1') { wp_die(esc_html__('HTTPS and test-site confirmation required.','yt-booking'),'', ['response'=>400]); }
        $transip=($_POST['transip_confirmed']??null)==='1';
        global $wpdb;
        $report=['format'=>'yt-booking-m01a-foundation-v1','round'=>'M01-A','build'=>self::BUILD,
            'generated_utc'=>gmdate('Y-m-d\TH:i:s\Z'),'test_only'=>true,'transip_test_opt_in'=>$transip,
            'production_transport_qualified'=>false,'booking_enabled'=>false,'qualification'=>'not_checked','total_checks'=>20];
        try {
            $schema=new Schema($wpdb->prefix);
            // This route is the only opt-in TransIP setup caller. No persistent trust setting.
            $s=Writer::open($transip);
            $r=(new Migrator($s,$schema))->run();
            $report+=$r;
            if ($r['outcome']==='foundation_schema_verified') {
                try { $report['checks']+=Gateway::qualifyCommandKeys($schema,$transip); }
                catch (\Throwable $e) {
                    $report['outcome']='blocked';
                    $report['failure_code']=$e instanceof PlatformFailure?$e->reason:'command_probe_failed';
                }
            }
        } catch (\Throwable $e) {
            $report+=['outcome'=>'blocked','failure_code'=>$e instanceof PlatformFailure?$e->reason:'foundation_internal_error','checks'=>[]];
        }
        $report['ready_checks']=count(array_filter($report['checks'],static fn($s)=>$s==='ready'));
        if ($report['outcome']==='foundation_schema_verified' && $report['ready_checks']!==$report['total_checks']) {
            $report['outcome']='blocked'; $report['failure_code']='incomplete_foundation_checks';
        }
        $json=wp_json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) { wp_die(esc_html__('Could not encode report.','yt-booking'),'', ['response'=>500]); }
        nocache_headers(); header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="YT_Booking_M01A_foundation.json"');
        echo $json."\n"; exit;
    }
}
