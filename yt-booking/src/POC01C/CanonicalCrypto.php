<?php
declare(strict_types=1);
namespace YTBooking\POC01C;

if (!defined('ABSPATH')) { exit; }

/** POC typed canonical structure: object fields sorted, sequence order preserved. */
final class Canonical
{
    private static function normalized(mixed $value, int $depth, int &$nodes): mixed
    {
        if (++$nodes > 200 || $depth > 12) { throw new ProofFailure('canonical_bound'); }
        if ($value === null || is_bool($value)) { return $value; }
        if (is_string($value)) {
            if (strlen($value) > 1024 || preg_match('//u', $value) !== 1) { throw new ProofFailure('invalid_canonical_string'); }
            return $value; // No implicit Unicode normalization.
        }
        // All numeric values in this fixture schema are explicit validated strings.
        if (!is_array($value)) { throw new ProofFailure('invalid_canonical_type'); }
        if (array_is_list($value)) {
            $out = [];
            foreach ($value as $item) { $out[] = self::normalized($item, $depth + 1, $nodes); }
            return $out;
        }
        foreach (array_keys($value) as $key) {
            if (!is_string($key) || preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $key) !== 1) { throw new ProofFailure('invalid_canonical_key'); }
        }
        ksort($value, SORT_STRING);
        $out = [];
        foreach ($value as $key => $item) { $out[$key] = self::normalized($item, $depth + 1, $nodes); }
        return $out;
    }

    public static function json(mixed $value): string
    {
        $nodes = 0;
        return json_encode(self::normalized($value, 0, $nodes),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public static function digest(mixed $value): string { return hash('sha256', self::json($value)); }
}

/** POC-only in-memory AEAD with synthetic root keys and binding fields. */
final class Crypto
{
    private const VERSION = 'poc01c-envelope-v1';
    private const PURPOSES = ['delivery_envelope', 'grant_digest', 'provider_test', 'provider_live', 'feed_secret'];
    private const CONTEXT_KEYS = ['effect', 'expires_utc', 'key_epoch', 'purpose', 'site', 'subject'];

    private static function require(bool $ok, string $reason): void
    {
        if (!$ok) { throw new ProofFailure($reason); }
    }

    public static function available(): bool
    {
        return function_exists('random_bytes') && function_exists('hash_hkdf') && function_exists('hash_hmac') &&
            function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_encrypt') &&
            function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_decrypt');
    }

    private static function identifier(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[a-z0-9][a-z0-9_-]{0,63}$/D', $value) === 1;
    }

    private static function epoch(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[1-9][0-9]{0,5}$/D', $value) === 1;
    }

    /** Domain-separated HKDF; real site's key loading/config lifecycle is not implemented. */
    public static function key(#[\SensitiveParameter] string $root, string $site, string $purpose, string $epoch): string
    {
        self::require(strlen($root) === 32 && $root !== str_repeat("\0", 32) && self::identifier($site) &&
            in_array($purpose, self::PURPOSES, true) && self::epoch($epoch), 'invalid_key_context');
        $salt = hash('sha256', 'yt-booking:poc01c:site:' . $site, true);
        $info = Canonical::json(['version' => self::VERSION, 'site' => $site, 'purpose' => $purpose, 'epoch' => $epoch]);
        $key = hash_hkdf('sha256', $root, 32, $info, $salt);
        self::require(strlen($key) === 32, 'key_derivation_failed');
        return $key;
    }

    private static function aad(array $ctx): string
    {
        $keys = array_keys($ctx); sort($keys, SORT_STRING);
        self::require($keys === self::CONTEXT_KEYS && self::identifier($ctx['site']) &&
            self::identifier($ctx['subject']) && self::identifier($ctx['effect']) &&
            in_array($ctx['purpose'], self::PURPOSES, true) && $ctx['purpose'] !== 'grant_digest' &&
            self::epoch($ctx['key_epoch']) && is_string($ctx['expires_utc']), 'invalid_envelope_context');
        CalendarMath::utcInstant($ctx['expires_utc']);
        return Canonical::json(['algorithm' => 'xchacha20-poly1305-ietf', 'version' => self::VERSION, 'context' => $ctx]);
    }

    private static function clear(#[\SensitiveParameter] string &$key): void
    {
        // Best effort only; no claim all PHP copies can be erased.
        if (function_exists('sodium_memzero')) { sodium_memzero($key); }
    }

    public static function seal(#[\SensitiveParameter] string $root, array $ctx, #[\SensitiveParameter] string $message): array
    {
        self::require(self::available(), 'sodium_unavailable');
        self::require(strlen($message) >= 1 && strlen($message) <= 512, 'invalid_envelope_length');
        $aad = self::aad($ctx);
        $key = self::key($root, $ctx['site'], $ctx['purpose'], $ctx['key_epoch']);
        try {
            $nonce = random_bytes(24);
            $ciphertext = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($message, $aad, $nonce, $key);
            self::require(strlen($nonce) === 24 && strlen($ciphertext) === strlen($message) + 16, 'aead_length_mismatch');
            return ['version' => self::VERSION, 'key_epoch' => $ctx['key_epoch'], 'nonce' => $nonce, 'ciphertext' => $ciphertext];
        } finally { self::clear($key); }
    }

    public static function open(#[\SensitiveParameter] string $root, array $ctx, #[\SensitiveParameter] array $envelope, string $now): string
    {
        self::require(self::available(), 'sodium_unavailable');
        $aad = self::aad($ctx);
        CalendarMath::utcInstant($now);
        self::require(strcmp($now, $ctx['expires_utc']) < 0, 'envelope_expired');
        self::require(count($envelope) === 4 && ($envelope['version'] ?? null) === self::VERSION &&
            ($envelope['key_epoch'] ?? null) === $ctx['key_epoch'] &&
            is_string($envelope['nonce'] ?? null) && strlen($envelope['nonce']) === 24 &&
            is_string($envelope['ciphertext'] ?? null) && strlen($envelope['ciphertext']) >= 17 &&
            strlen($envelope['ciphertext']) <= 528, 'invalid_envelope');
        $key = self::key($root, $ctx['site'], $ctx['purpose'], $ctx['key_epoch']);
        try {
            $message = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($envelope['ciphertext'], $aad, $envelope['nonce'], $key);
            self::require(is_string($message), 'authentication_failed');
            return $message;
        } finally { self::clear($key); }
    }

    public static function tokenDigest(#[\SensitiveParameter] string $root, string $site, string $epoch,
        #[\SensitiveParameter] string $token): string
    {
        self::require(strlen($token) === 32, 'invalid_token_length');
        $key = self::key($root, $site, 'grant_digest', $epoch);
        try { return hash_hmac('sha256', $token, $key, true); }
        finally { self::clear($key); }
    }
}
