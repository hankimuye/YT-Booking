<?php
declare(strict_types=1);
namespace YTBooking\POC01C;

if (!defined('ABSPATH')) { exit; }

/** Explicit admin-triggered fixed synthetic proof: no persistence or external calls. */
final class CoreProbe
{
    private const ACTION = 'ytb_poc01c_core';
    private int $assertions = 0;

    public static function register(): void
    {
        add_action('admin_post_' . self::ACTION, [self::class, 'download']);
    }

    public static function controls(): void
    {
        echo '<h2>' . esc_html__('Core technical qualification (POC-01C)', 'yt-booking') . '</h2>';
        echo '<p>' . esc_html__('Run in-memory synthetic encryption, date, time zone and money checks. No database probe, booking, personal data, real site secret or external request.', 'yt-booking') . '</p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="' . esc_attr(self::ACTION) . '">';
        wp_nonce_field(self::ACTION);
        submit_button(__('Run core technical checks and download JSON', 'yt-booking'), 'primary');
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
        if (!is_ssl()) { wp_die(esc_html__('HTTPS required.', 'yt-booking'), '', ['response' => 400]); }
        $json = wp_json_encode((new self())->report(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) { wp_die(esc_html__('Could not encode core diagnostic.', 'yt-booking'), '', ['response' => 500]); }
        nocache_headers();
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="YT_Booking_POC_01C_core.json"');
        echo $json . "\n";
        exit;
    }

    private function ok(bool $condition): void
    {
        if (!$condition) { throw new ProofFailure('assertion_failed'); }
        $this->assertions++;
    }

    private function same(mixed $actual, mixed $expected): void { $this->ok($actual === $expected); }

    private function reject(callable $action, string $reason): void
    {
        try { $action(); }
        catch (ProofFailure $e) {
            if ($e->getMessage() !== $reason) { throw new ProofFailure('unexpected_rejection'); }
            $this->assertions++; return;
        }
        throw new ProofFailure('unexpected_acceptance');
    }

    private function cryptoRequired(): void
    {
        if (!Crypto::available()) { throw new ProofFailure('sodium_unavailable'); }
    }

    private static function context(): array
    {
        return ['site' => 'synthetic-site-a', 'purpose' => 'delivery_envelope', 'subject' => 'synthetic-subject',
            'effect' => 'synthetic-effect', 'expires_utc' => '2027-01-02T00:00:00Z', 'key_epoch' => '1'];
    }

    private static function configuredConstantsDefined(): bool
    {
        // Presence only. Never read, derive from, hash, or export actual WP secrets.
        foreach (['AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT',
            'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT'] as $name) {
            if (!defined($name)) { return false; }
        }
        return true;
    }

    private function cases(): array
    {
        return [
            'runtime_64bit' => function () {
                $this->ok(PHP_INT_SIZE === 8 && function_exists('json_encode') && class_exists(\DateTimeImmutable::class));
                $this->same((string) PHP_INT_MAX, '9223372036854775807');
            },
            'entropy_sample' => function () {
                $seen = [];
                for ($i = 0; $i < 8; $i++) {
                    $sample = random_bytes(32);
                    $this->same(strlen($sample), 32);
                    $this->ok(!in_array($sample, $seen, true));
                    $seen[] = $sample;
                }
            },
            'canonical_digest' => function () {
                $a = ['currency' => 'EUR', 'minor' => '9007199254740993',
                    'items' => [['id' => '2', 'enabled' => true], ['id' => '1', 'enabled' => false]], 'memo' => 'café', 'expires' => null];
                $b = ['expires' => null, 'memo' => 'café', 'items' => [['enabled' => true, 'id' => '2'], ['enabled' => false, 'id' => '1']],
                    'minor' => '9007199254740993', 'currency' => 'EUR'];
                $this->same(Canonical::digest($a), '41dde31ee2cb2253869036300cef8b73124f2a41f8df6c52aa6a4ff17277b608');
                $this->same(Canonical::digest($a), Canonical::digest($b));
                $b['items'] = array_reverse($b['items']);
                $this->ok(Canonical::digest($a) !== Canonical::digest($b));
            },
            'canonical_rejections' => function () {
                foreach ([1, 1.2, new \stdClass()] as $value) {
                    $this->reject(fn() => Canonical::json($value), 'invalid_canonical_type');
                }
                $this->reject(fn() => Canonical::json(['Bad-Key' => 'x']), 'invalid_canonical_key');
                $this->reject(fn() => Canonical::json("\xff"), 'invalid_canonical_string');
                $this->reject(fn() => Canonical::json(str_repeat('x', 1025)), 'invalid_canonical_string');
                $this->reject(fn() => Canonical::json(array_fill(0, 201, 'x')), 'canonical_bound');
            },
            'hkdf_rfc5869_vector' => function () {
                $key = hash_hkdf('sha256', str_repeat("\x0b", 22), 42,
                    hex2bin('f0f1f2f3f4f5f6f7f8f9'), hex2bin('000102030405060708090a0b0c'));
                $this->same(bin2hex($key), '3cb25f25faacd57a90434f64d0362f2a2d2d0a90cf1a5a4c5db02d56ecc4c5bf34007208d5b887185865');
            },
            'sodium_known_vector' => function () {
                $this->cryptoRequired();
                // Independent libsodium C oracle, fixed public synthetic vector (never reused outside this test).
                $key = pack('C*', ...range(0, 31)); $nonce = pack('C*', ...range(0, 23));
                $text = 'YT Booking POC-01C vector'; $aad = 'synthetic-context-v1';
                $expected = hex2bin('c7962f3dffbde6c75d23069e841185d87a0408d398b569840d8625122875959603704cdd38ba2ee3fa');
                $this->same(sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($text, $aad, $nonce, $key), $expected);
                $this->same(sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($expected, $aad, $nonce, $key), $text);
            },
            'key_domain_separation' => function () {
                $root = random_bytes(32); $out = [];
                foreach (['delivery_envelope', 'grant_digest', 'provider_test', 'provider_live', 'feed_secret'] as $purpose) {
                    $key = Crypto::key($root, 'site-a', $purpose, '1');
                    $this->same(strlen($key), 32);
                    $this->ok(!in_array($key, $out, true)); $out[] = $key;
                }
                $this->same(Crypto::key($root, 'site-a', 'delivery_envelope', '1'), $out[0]);
                $this->ok(Crypto::key($root, 'site-b', 'delivery_envelope', '1') !== $out[0]);
                $this->ok(Crypto::key($root, 'site-a', 'delivery_envelope', '2') !== $out[0]);
                $this->reject(fn() => Crypto::key('', 'site-a', 'delivery_envelope', '1'), 'invalid_key_context');
                $this->reject(fn() => Crypto::key($root, 'site-a', 'arbitrary', '1'), 'invalid_key_context');
            },
            'token_keyed_digest' => function () {
                $root = random_bytes(32); $token = random_bytes(32);
                $digest = Crypto::tokenDigest($root, 'site-a', '1', $token);
                $this->same(strlen($digest), 32);
                $this->same($digest, Crypto::tokenDigest($root, 'site-a', '1', $token));
                $other = $token; $other[0] = chr(ord($other[0]) ^ 1);
                $this->ok(!hash_equals($digest, Crypto::tokenDigest($root, 'site-a', '1', $other)));
                $this->ok(!hash_equals($digest, Crypto::tokenDigest($root, 'site-b', '1', $token)));
                $this->reject(fn() => Crypto::tokenDigest($root, 'site-a', '1', 'short'), 'invalid_token_length');
            },
            'aead_roundtrip' => function () {
                $this->cryptoRequired();
                $root = random_bytes(32); $ctx = self::context(); $message = 'synthetic message';
                $a = Crypto::seal($root, $ctx, $message); $b = Crypto::seal($root, $ctx, $message);
                $this->same(strlen($a['nonce']), 24);
                $this->same(strlen($a['ciphertext']), strlen($message) + 16);
                $this->ok($a['nonce'] !== $b['nonce'] && $a['ciphertext'] !== $b['ciphertext']);
                $this->same(Crypto::open($root, $ctx, $a, '2027-01-01T00:00:00Z'), $message);
                $this->same(Crypto::open($root, $ctx, $b, '2027-01-01T00:00:00Z'), $message);
            },
            'aead_tamper_rejection' => function () {
                $this->cryptoRequired();
                $root = random_bytes(32); $ctx = self::context(); $a = Crypto::seal($root, $ctx, 'synthetic message');
                foreach (['nonce', 'ciphertext'] as $field) {
                    $bad = $a; $bad[$field][0] = chr(ord($bad[$field][0]) ^ 1);
                    $this->reject(fn() => Crypto::open($root, $ctx, $bad, '2027-01-01T00:00:00Z'), 'authentication_failed');
                }
                foreach (['site' => 'other-site', 'purpose' => 'feed_secret', 'subject' => 'other-subject',
                    'effect' => 'other-effect', 'expires_utc' => '2027-01-03T00:00:00Z'] as $field => $value) {
                    $changed = $ctx; $changed[$field] = $value;
                    $this->reject(fn() => Crypto::open($root, $changed, $a, '2027-01-01T00:00:00Z'), 'authentication_failed');
                }
                $bad = $a; $bad['version'] = 'wrong';
                $this->reject(fn() => Crypto::open($root, $ctx, $bad, '2027-01-01T00:00:00Z'), 'invalid_envelope');
                $bad = $a; $bad['nonce'] = 'short';
                $this->reject(fn() => Crypto::open($root, $ctx, $bad, '2027-01-01T00:00:00Z'), 'invalid_envelope');
            },
            'aead_expiry' => function () {
                $this->cryptoRequired();
                $root = random_bytes(32); $ctx = self::context(); $a = Crypto::seal($root, $ctx, 'synthetic message');
                $this->same(Crypto::open($root, $ctx, $a, '2027-01-01T23:59:59Z'), 'synthetic message');
                foreach (['2027-01-02T00:00:00Z', '2027-01-02T00:00:01Z'] as $now) {
                    $this->reject(fn() => Crypto::open($root, $ctx, $a, $now), 'envelope_expired');
                }
                $this->reject(fn() => Crypto::open($root, $ctx, $a, '2027-01-01T24:00:00Z'), 'invalid_utc');
            },
            'key_rotation_restore' => function () {
                $this->cryptoRequired();
                $old = random_bytes(32); $new = random_bytes(32); $ctx = self::context(); $now = '2027-01-01T00:00:00Z';
                $saved = Crypto::seal($old, $ctx, 'synthetic restore secret');
                $this->same(Crypto::open($old, $ctx, $saved, $now), 'synthetic restore secret');
                $this->reject(fn() => Crypto::open($new, $ctx, $saved, $now), 'authentication_failed');
                $cloned = $ctx; $cloned['site'] = 'clone-site';
                $this->reject(fn() => Crypto::open($old, $cloned, $saved, $now), 'authentication_failed');
                $rotated = $ctx; $rotated['key_epoch'] = '2';
                $this->reject(fn() => Crypto::open($new, $rotated, $saved, $now), 'invalid_envelope');
                // Controlled re-encryption with old and new synthetic keys present; no persistent rekey action.
                $migrated = Crypto::seal($new, $rotated, Crypto::open($old, $ctx, $saved, $now));
                $this->same(Crypto::open($new, $rotated, $migrated, $now), 'synthetic restore secret');
                $this->reject(fn() => Crypto::open($old, $rotated, $migrated, $now), 'authentication_failed');
                $this->reject(fn() => Crypto::open($new, $ctx, $saved, $now), 'authentication_failed');
            },
            'strict_dates' => function () {
                $this->same(CalendarMath::date('2028-02-29')->format('Y-m-d'), '2028-02-29');
                foreach (['2027-02-29','2027-04-31','2027-2-03','0000-01-01','2027-01-01 ', '2027-13-01'] as $bad) {
                    $this->reject(fn() => CalendarMath::date($bad), 'invalid_date');
                }
            },
            'finite_stay' => function () {
                $this->same(CalendarMath::stay('2027-03-10', '2027-03-13', false),
                    ['start'=>'2027-03-10','end'=>'2027-03-13','nights'=>3,'open_ended'=>false]);
                $this->same(CalendarMath::nights('2027-03-13', '2027-03-14'), 1);
                $this->reject(fn() => CalendarMath::nights('2027-03-10', '2027-03-10'), 'invalid_interval');
                $this->reject(fn() => CalendarMath::nights('2027-03-11', '2027-03-10'), 'invalid_interval');
            },
            'open_ended_stay' => function () {
                $this->same(CalendarMath::stay('2027-05-01', null, true),
                    ['start'=>'2027-05-01','end'=>null,'nights'=>null,'open_ended'=>true]);
                $this->reject(fn() => CalendarMath::stay('2027-05-01', '2027-06-01', true), 'open_requires_null');
                $this->reject(fn() => CalendarMath::stay('2027-05-01', null, false), 'invalid_date');
            },
            'original_month_anchor' => function () {
                foreach ([1=>'2027-02-28',2=>'2027-03-31',3=>'2027-04-30',4=>'2027-05-31'] as $n=>$date) {
                    $this->same(CalendarMath::month('2027-01-31', $n), $date);
                }
                $this->same(CalendarMath::month('2028-01-31',1), '2028-02-29');
                $this->same(CalendarMath::month('2028-01-31',2), '2028-03-31');
            },
            'annual_week_anchor' => function () {
                $this->same(CalendarMath::month('2028-02-29',12), '2029-02-28');
                $this->same(CalendarMath::month('2028-02-29',48), '2032-02-29');
                $this->same(CalendarMath::week('2027-03-26',1), '2027-04-02');
                $this->same(CalendarMath::month('2027-01-31',0), '2027-01-31');
                $this->reject(fn() => CalendarMath::month('9999-12-31',1), 'date_overflow');
                $this->reject(fn() => CalendarMath::month('2027-01-31',-1), 'month_bound');
            },
            'dst_civil_nights' => function () {
                $this->same(CalendarMath::nights('2027-03-28','2027-03-30'), 2);
                $this->same(CalendarMath::nights('2027-10-31','2027-11-02'), 2);
                foreach ([['2027-03-28','2027-03-29',23],['2027-10-31','2027-11-01',25]] as [$a,$b,$hours]) {
                    $start = CalendarMath::utcInstant(CalendarMath::resolveLocal($a,'00:00:00','Europe/Amsterdam'));
                    $end = CalendarMath::utcInstant(CalendarMath::resolveLocal($b,'00:00:00','Europe/Amsterdam'));
                    $this->same($end->getTimestamp()-$start->getTimestamp(), $hours*3600);
                    $this->same(CalendarMath::nights($a,$b),1);
                }
            },
            'local_day_across_zones' => function () {
                $this->same(CalendarMath::localDate('2027-03-28T00:30:00Z','Asia/Ho_Chi_Minh'),'2027-03-28');
                $this->same(CalendarMath::localDate('2027-03-28T00:30:00Z','America/Los_Angeles'),'2027-03-27');
                $this->same(CalendarMath::localDate('2027-03-28T00:30:00Z','UTC'),'2027-03-28');
            },
            'dst_gap_first_valid' => function () {
                $this->same(CalendarMath::resolveLocal('2027-03-28','02:30:00','Europe/Amsterdam'),'2027-03-28T01:00:00Z');
                $this->same(CalendarMath::resolveLocal('2027-10-03','02:15:00','Australia/Lord_Howe'),'2027-10-02T15:30:00Z');
            },
            'dst_overlap_first_occurrence' => function () {
                $this->same(CalendarMath::resolveLocal('2027-10-31','02:30:00','Europe/Amsterdam'),'2027-10-31T00:30:00Z');
                $this->same(CalendarMath::resolveLocal('2027-01-01','09:00:00','Asia/Ho_Chi_Minh'),'2027-01-01T02:00:00Z');
            },
            'utc_zone_rejections' => function () {
                $this->reject(fn() => CalendarMath::utcInstant('2027-01-01T24:00:00Z'),'invalid_utc');
                $this->reject(fn() => CalendarMath::utcInstant('2027-01-01T00:00:00+01:00'),'invalid_utc');
                $this->reject(fn() => CalendarMath::localDate('2027-01-01T00:00:00Z','+01:00'),'invalid_zone');
                $this->reject(fn() => CalendarMath::resolveLocal('2027-01-01','24:00:00','UTC'),'invalid_local_time');
            },
            'partial_cycle_permission' => function () {
                $this->same(CalendarMath::cyclePortion('2027-03-31','2027-04-30','2027-04-15',true), ['used'=>'15','full'=>'30']);
                $this->same(CalendarMath::cyclePortion('2027-03-31','2027-04-30','2027-04-30',false), ['used'=>'30','full'=>'30']);
                $this->reject(fn() => CalendarMath::cyclePortion('2027-03-31','2027-04-30','2027-04-15',false),'partial_not_allowed');
                $this->reject(fn() => CalendarMath::cyclePortion('2027-03-31','2027-04-30','2027-05-01',true),'invalid_period_ratio');
            },
            'currency_exponents' => function () {
                foreach ([['VND','123456','123456','123456'],['JPY','1200','1200','1200'],
                    ['EUR','408.30','40830','408.30'],['USD','1.2','120','1.20'],['KWD','12.345','12345','12.345']] as [$c,$major,$minor,$display]) {
                    $this->same(ExactMoney::fromMajor($c,$major),$minor);
                    $this->same(ExactMoney::toMajor($c,$minor),$display);
                }
                $this->same(ExactMoney::toMajor('EUR','-1'),'-0.01');
            },
            'strict_money_inputs' => function () {
                foreach ([1,1.1,'01.00','1e3','+2','1,25',' 1.00','1.',''] as $bad) {
                    $this->reject(fn() => ExactMoney::fromMajor('EUR',$bad),'invalid_decimal');
                }
                $this->reject(fn() => ExactMoney::fromMajor('EUR','-0.00'),'negative_zero');
                $this->reject(fn() => ExactMoney::fromMajor('EUR','1.001'),'currency_precision');
                $this->reject(fn() => ExactMoney::fromMajor('VND','1.0'),'currency_precision');
                $this->reject(fn() => ExactMoney::fromMajor('XXX','1'),'unknown_currency_fixture');
            },
            'signed_bigint_limits' => function () {
                $this->same(ExactMoney::minor('9223372036854775807'),'9223372036854775807');
                $this->same(ExactMoney::minor('-9223372036854775808'),'-9223372036854775808');
                $this->reject(fn() => ExactMoney::minor('9223372036854775808'),'minor_overflow');
                $this->reject(fn() => ExactMoney::minor('-9223372036854775809'),'minor_overflow');
                $this->reject(fn() => ExactMoney::minor(5),'invalid_minor');
                $this->reject(fn() => ExactMoney::minor('-0'),'invalid_minor');
            },
            'signed_exact_addition' => function () {
                $this->same(ExactMoney::add('9223372036854775807','-9223372036854775808'),'-1');
                $this->same(ExactMoney::add('-9223372036854775808','1'),'-9223372036854775807');
                $this->same(ExactMoney::add('110','-30'),'80');
                $this->same(ExactMoney::add('-30','30'),'0');
                $this->reject(fn() => ExactMoney::add('9223372036854775807','1'),'minor_overflow');
                $this->reject(fn() => ExactMoney::add('-9223372036854775808','-1'),'minor_overflow');
            },
            'large_minor_string_transport' => function () {
                $a = ExactMoney::minor('9007199254740993');
                $this->same(Canonical::json(['minor'=>$a]),'{"minor":"9007199254740993"}');
                $this->same(json_decode(Canonical::json(['minor'=>$a]),true,512,JSON_THROW_ON_ERROR)['minor'],'9007199254740993');
            },
            'half_away_rounding' => function () {
                foreach ([['1','1','2','1'],['-1','1','2','-1'],['2','1','3','1'],
                    ['-2','1','3','-1'],['1','1','3','0'],['-1','1','3','0'],['5','1','2','3']] as [$a,$n,$d,$v]) {
                    $this->same(ExactMoney::mulDivRound($a,$n,$d),$v);
                }
            },
            'overflow_safe_intermediate' => function () {
                $max='9223372036854775807'; $min='-9223372036854775808';
                $this->same(ExactMoney::mulDivRound($max,$max,$max),$max);
                $this->same(ExactMoney::mulDivRound($min,$max,$max),$min);
                $this->reject(fn() => ExactMoney::mulDivRound($max,'2','1'),'minor_overflow');
                $this->reject(fn() => ExactMoney::mulDivRound('1','1','0'),'zero_input');
                $this->reject(fn() => ExactMoney::mulDivRound('1','-1','2'),'negative_input');
            },
            'grouped_decimal_rate' => function () {
                $this->same(ExactMoney::rateLine('EUR','0.005','2'),'1');
                $this->same(ExactMoney::rateLine('EUR','0.005','1'),'1');
                $this->same(ExactMoney::rateLine('EUR','1.234567','3','2','3'),'247');
                $this->same(ExactMoney::rateLine('KWD','0.0005','1'),'1');
                $this->same(ExactMoney::rateLine('VND','0.5','1'),'1');
            },
            'calendar_rate_proration' => function () {
                $days = CalendarMath::cyclePortion('2027-03-31','2027-04-30','2027-04-15',true);
                $this->same(ExactMoney::rateLine('EUR','900.00','1',$days['used'],$days['full']),'45000');
                $this->same(ExactMoney::rateLine('EUR','900.00','1','30','30'),'90000');
                $this->same(ExactMoney::rateLine('EUR','0.000000','2'),'0');
                $this->reject(fn() => ExactMoney::rateLine('EUR','900','1','31','30'),'invalid_period_ratio');
            },
            'rate_precision_and_bounds' => function () {
                $max='9223372036854775807';
                $this->same(ExactMoney::rateLine('EUR','9999999999999.999999',$max,'1',$max),'1000000000000000');
                $this->reject(fn() => ExactMoney::rateLine('EUR','9999999999999.999999',$max,$max,$max),'minor_overflow');
                $this->reject(fn() => ExactMoney::rateLine('EUR','1.0000001','1'),'rate_precision');
                $this->reject(fn() => ExactMoney::rateLine('EUR','-1','1'),'invalid_rate');
                $this->reject(fn() => ExactMoney::rateLine('EUR','1','0'),'zero_input');
            },
            'advance_and_security_arithmetic' => function () {
                $charges=ExactMoney::fromMajor('EUR','408.30');
                $advance=ExactMoney::percent($charges,'25');
                $this->same($advance,'10208');
                $this->same(ExactMoney::add($charges,'-'.$advance),'30622');
                $this->same(ExactMoney::add($advance,'15000'),'25208');
                $this->same(ExactMoney::percent('-2','25'),'-1');
                $this->same(ExactMoney::percent('1000000','12.3456'),'123456');
                $this->reject(fn() => ExactMoney::percent('100','12.34567'),'rate_precision');
            },
            'stable_residual_allocation' => function () {
                $this->same(ExactMoney::allocate('100',['1','1','1']),['34','33','33']);
                $this->same(ExactMoney::allocate('5',['0','2','1']),['0','3','2']);
                $this->same(ExactMoney::allocate('0',['1','2']),['0','0']);
                $this->reject(fn() => ExactMoney::allocate('100',['0','0']),'zero_weight_sum');
                $this->reject(fn() => ExactMoney::allocate('100',['-1','1']),'negative_input');
            },
            'large_residual_allocation' => function () {
                $max='9223372036854775807';
                $split=ExactMoney::allocate($max,[$max,$max,$max]);
                $this->same($split,['3074457345618258603','3074457345618258602','3074457345618258602']);
                $this->same(ExactMoney::add(ExactMoney::add($split[0],$split[1]),$split[2]),$max);
            },
            'currency_isolation' => function () {
                $this->same(ExactMoney::sumForCurrency('EUR', [['currency'=>'EUR','minor'=>'100'],['currency'=>'EUR','minor'=>'-25']]),'75');
                $this->reject(fn() => ExactMoney::sumForCurrency('EUR', [['currency'=>'EUR','minor'=>'100'],['currency'=>'VND','minor'=>'100']]),'mixed_currency');
            },
        ];
    }

    public function report(): array
    {
        global $wp_version;
        $checks = []; $passed = 0; $this->assertions = 0;
        foreach ($this->cases() as $id => $case) {
            $before = $this->assertions;
            try {
                $case();
                $checks[$id] = ['status' => 'ready', 'assertions_passed' => $this->assertions - $before];
                $passed++;
            } catch (\Throwable $e) {
                // Only fixed local POC error codes; never raw exception strings, inputs or secret material.
                $reason = $e instanceof ProofFailure && preg_match('/^[a-z0-9_]+$/D', $e->getMessage()) === 1 ?
                    $e->getMessage() : 'runtime_error';
                $checks[$id] = ['status' => 'blocked', 'reason' => $reason, 'assertions_passed' => $this->assertions - $before];
            }
        }
        $tzdb = function_exists('timezone_version_get') ? timezone_version_get() : null;
        return [
            'format' => 'yt-booking-poc01c-core-v1', 'build' => \YTBooking\POC01A\Diagnostics::VERSION,
            'round' => 'POC-01C', 'generated_utc' => gmdate('Y-m-d\\TH:i:s\\Z'),
            'platform' => [
                'wordpress' => \YTBooking\POC01A\Diagnostics::numericVersion($wp_version ?? null),
                'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION,
                'php_64bit' => PHP_INT_SIZE === 8,
                'tzdb_version' => is_string($tzdb) && preg_match('/^[0-9.a-z]{1,16}$/iD', $tzdb) === 1 ? $tzdb : null,
                'sodium_available' => Crypto::available(), 'wp_key_constants_defined' => self::configuredConstantsDefined(),
                'live_key_qualification' => 'not_checked',
            ],
            'algorithms' => ['envelope' => 'poc01c-xchacha20-poly1305-v1', 'kdf' => 'hkdf-sha256',
                'canonical' => 'poc01c-typed-json-v1', 'calendar' => 'civil-date-original-anchor-v1',
                'money' => 'bounded-decimal-string-half-away-v1', 'currency' => 'five-exponent-fixtures-v1'],
            'outcome' => $passed === count($checks) ? 'probe_passed' : 'blocked',
            'ready_checks' => $passed, 'total_checks' => count($checks), 'assertions_passed' => $this->assertions,
            'qualification' => 'not_checked', 'booking_enabled' => false,
            'database_probe_run' => false, 'real_data_used' => false, 'actual_site_keys_used' => false,
            'checks' => $checks,
        ];
    }
}
