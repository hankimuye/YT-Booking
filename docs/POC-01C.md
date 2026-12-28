# POC-01C — Core technical primitives

Date: 2026-12-28. Candidate build 0.0.5. POC-01B accepted and POC-01C authorized by the user. Status: implementation complete for this proof slice; actual PHP/WordPress runtime evidence received, passed and explicitly accepted by user. POC-02A authorized.

## Scope and design

Implements the approved IP-01 slice for DD-03/04/05/06, DD-07/09 crypto and calendar foundations and DD-10 proof gating. All requests are fixed synthetic in-memory fixtures. Existing 0.0.4 database and transport source blobs are unchanged. No business schema, database probe, customer data, actual WordPress secret values, emails, booking, external API requests or production configuration changes.

- **Crypto and canonical digest:** bounded typed canonical JSON (strings for financial/numeric data, sorted ASCII object keys, preserved list order, rejection of floating-point and unapproved input types); SHA-256; PHP Sodium XChaCha20-Poly1305 only, synthetic 32-byte root and HKDF-SHA256 version/site/purpose/epoch key separation; randomized 24-byte nonce; authenticated expiry, subject, effect, site, purpose and epoch; HMAC token digest; deterministic known-vector and rejection fixtures, simulated rotation and wrong-root restore. WordPress key-constant presence only, never secret values. No OpenSSL fallback, no production envelope/key storage/rotation implementation. Entropy samples are smoke checks, not statistical or cryptographic certification.
- **Calendar:** strict supported civil DATE range 1000–9999; positive finite stays and nullable open-ended end; end-exclusive nights independent of DST; original-start month/year clamp, weekly units; calendar cycle ratio and partial-period permission; IANA canonical regional timezone/UTC and strict UTC timestamps; skipped local time resolves first valid instant and overlap resolves first occurrence, including half-hour changes.
- **Money:** validated signed BIGINT-compatible minor strings, no float/BCMath/GMP dependency; bounded exact decimal/rational intermediate operations; DD-05 rate/percentage precision, single half-away final rounding, stable largest-remainder distribution, currency-bound sums and overflow rejection. Five exponent fixtures (VND/JPY 0, EUR/USD 2, KWD 3) only. Full authoritative ISO currency registry, real pricing, taxation, financial ledger, exchange conversion and payment workflow not implemented.

Admin-only endpoint registered only after supported bootstrap; explicit POST, capability, nonce and HTTPS gates. Redacted fixed-category diagnostic; unknown errors report runtime_error without exception text. The probe reports 37 check groups independently, including negative vectors. Booking functionality remains off. Source tests and the standalone PHP harness are outside the ZIP.

## Verification

- 14 static/package tests: passed (`python3 tests/poc01c/test_package.py /mnt/data/YT_Booking_POC_01C_0.0.5.zip`).
- 11 independent reference tests: passed (`python3 tests/poc01c/test_oracle.py`); Python exact fractions, date/zoneinfo and canonical/HKDF reference vectors plus actual native libsodium known vector via ctypes. These are independent expectations, not execution of the PHP implementation.
- PHP not installed locally: PHP compilation/lint and runtime, including four negative request guard cases and 37 core groups in `php tests/poc01c/core-test.php`, are not checked locally. Actual WordPress user-supplied runtime evidence received (37/37 check groups; see below); standalone four negative request guard cases remain unexecuted.
- Existing DatabaseProbe.php and TransportDiagnostics.php source hashes match previous accepted branch; no DB probe rerun required. ZIP CRC and curated source byte checks passed.
- Installable ZIP: YT_Booking_POC_01C_0.0.5.zip; 46,921 bytes, 11 entries; SHA-256 `3127199521afa08088482e14d4a3b5aa52b04190bbcdba37ddf641f5f42a112a`.

## User qualification

1. On the same designated WordPress test site, replace 0.0.4 through Plugins → Add New → Upload Plugin. Open YT Booking.
2. Under **Core technical qualification (POC-01C)** click **Run core technical checks and download JSON**. No database confirmation or separate DB probe is required.
3. Supply YT_Booking_POC_01C_core.json. Expected format yt-booking-poc01c-core-v1, build 0.0.5, outcome probe_passed, ready_checks/total_checks 37/37, booking_enabled false, database_probe_run false, real_data_used false, actual_site_keys_used false. Qualification and live_key_qualification remain not_checked.
4. If blocked, share JSON rather than changing website secrets or database configuration. Review evidence and seek explicit acceptance before next proof.

Full PRI/COM/PLAT requirement case register remains subject to subsequent staged evidence, production key lifecycle and restore/rotation, cross-platform PHP/WordPress matrix, DB transport/security and business integration qualification. No claim of production readiness.

## Implementation references

- RFC 5869: https://www.rfc-editor.org/rfc/rfc5869
- PHP Sodium AEAD: https://www.php.net/manual/en/function.sodium-crypto-aead-xchacha20poly1305-ietf-encrypt.php and https://www.php.net/manual/en/function.sodium-crypto-aead-xchacha20poly1305-ietf-decrypt.php
- PHP timezone transitions: https://www.php.net/manual/en/datetimezone.gettransitions.php
- ISO currency maintenance context: https://www.six-group.com/en/products-services/financial-information/market-reference-data/data-standards.html (no full data registry redistributed).

## Actual user runtime result — 2026-12-28

Build 0.0.5, source commit f7ba3ee3bfc07e2252094e0208737eb94881ccfe; user-provided YT_Booking_POC_01C_core.json generated 2026-12-28T02:25:31Z on the designated site. Report format yt-booking-poc01c-core-v1. All 37 expected check IDs match candidate source; every status ready; sum of group assertions equals 202. Outcome probe_passed.

| Area | Ready groups | Passed assertions |
|---|---:|---:|
| Runtime, entropy, canonical digest and crypto | 12/12 | 76 |
| Calendar and timezone | 11/11 | 47 |
| Exact money | 14/14 | 79 |
| Total | 37/37 | 202 |

Observed WordPress 7.2, PHP 8.5.14 (64-bit), timezone data 2026.6, Sodium available. WP key constants defined (presence only). Report flags booking_enabled, database_probe_run, real_data_used and actual_site_keys_used all false; qualification and live_key_qualification not_checked. No actual key lifecycle or production readiness established. This is a report supplied by the user, not an agent-run server test. Raw report not committed. No DB rerun required.

Scoped acceptance recommended and subsequently approved (see below). Remaining evidence includes four standalone negative access guards, version/engine matrix, production secret handling/rotation/restore, full currency dataset and all later integration/security and business tests. Next authorized round after acceptance: POC-02A, early native YOOtheme adapter with synthetic read-only element and standalone fallback on the exact supported theme version. No POC-02 implementation yet.

## Acceptance — 2026-12-28

The user explicitly approved POC-01C and authorized POC-02A (`I approve POC-01C. Continue with POC-02A.`). Accepted scope is the user-supplied 37/37 ready, 202 assertions synthetic proof. Evidence-only commit 2092ebc033e4c43c9d6e480c2176be1391a14f9b. No production key/security, full currency or full compatibility qualification. No need to repeat the 0.0.5 probe.
