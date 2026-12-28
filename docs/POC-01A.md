# POC-01A — Read-only platform diagnostic

Date: 2026-12-28 | Build: 0.0.1 | Status: accepted by user (read-only slice); remaining negative qualification checks pending
Branch: development | IP-01 v1.0 approved
ZIP: `YT_Booking_POC_01A_0.0.1.zip`
SHA-256: `bf85bf6034cc292fd476e6dde7ed1e49bd505e3383eaa57ae6cefd7ba7bff607`

## Scope and decisions

The first numeric version 0.0.1 is the POC versioning choice under IP-01; every
subsequent archive must change version. It is a staging-only WordPress plugin,
not a production skeleton or booking release. The admin page uses native
WordPress UI and is available independently of YOOtheme. No YOOtheme module
registration, business schema, plugin-owned options, customer records, jobs,
provider/calendar calls, live mail, public REST endpoints or shortcodes.
Deletion needs no uninstall routine because the POC creates no plugin-owned
persistent data; WordPress itself manages its plugin activation bookkeeping.
Do not apply this deletion behavior to later versions with stored business data.

Version floors checked by conservative bootstrap and plugin header. If WordPress
allows loading a forced-active incompatible plugin, the entry point avoids
loading the PHP 8.3-only class and notifies an appropriate admin. Network
activation blocked; individual multisite use not qualified. Admin screen and
export restricted to manage_options, export additionally requires POST + nonce.
The report is a fixed allowlist of numerical versions and machine status values;
no raw exception strings, credentials, database identifier/hostname, actual
prefix, locale-derived personal information, URL, IP or theme path.

Database family is inferred from connection server version metadata, not proved.
MySQL-compatible 8.0 is a candidate, MySQL 8.4+ the recommended target and
MariaDB 10.11+ the alternative design candidate. Database version checks are
not support/engine checks. Prefix check uses the longest proposed table suffix
(message_template_versions) as a preliminary length/character candidate; not
actual identifier, collision, permission, DDL or migration proof. Crypto
algorithm availability, current admin HTTPS, configured WP charset, cron flag,
and mail function readiness do not prove their real operation. Optional
YOOtheme detection is limited to the usual yootheme directory or active parent
name; the version header is not proof of Pro licensing or integration. Inactive
or absent adapter does not block standalone. Public HTTPS/proxy, DB writer,
permissions, transactions, encryption round-trip, migration/locking, actual
mail/scheduler and adapter/provider/calendar functionality remain not_checked.
No compatibility is claimed, no schema version is assigned.

## Verification

- Local execution environment: Python 3, shell, ZIP tooling; no PHP executable,
  WordPress runtime, DB server, Docker, Composer or WP-CLI available.
- Ran `python3 tests/poc01a/test_package.py /mnt/data/YT_Booking_POC_01A_0.0.1.zip`:
  10/10 static and packaging checks passed. Checks exact ZIP contents/CRC,
  byte-identical source, minimum metadata, GPL text, gate/guard order, lack of
  public mutation/outbound call patterns, redaction patterns and explicit
  unqualified status. These are source/packaging checks only, not proof of
  executable PHP behavior or authorization security.
- `unzip -t`: all five archive entries passed; archive 18,373 bytes.
- Prepared synthetic PHP harness `tests/poc01a/diagnostics-test.php`; not run.
  On PHP 8.3+, lint both runtime PHP files and the test harness, then execute
  `php tests/poc01a/diagnostics-test.php`. This harness is not a substitute
  for WordPress integration.
- PLAT-01 (install), PLAT-03 (older platform refusal), PLAT-12 (permissions,
  redaction, network activation) only partial source/packaging evidence;
  positive runtime installation/export evidence now received (see below); incompatibility and negative cases remain pending.
- No site was accessed or changed by the assistant. The user supplied a redacted diagnostic from their installation.

## Manual staging acceptance

1. On a disposable/staging WordPress site, confirm intended WP/PHP versions.
   Install the ZIP via Plugins > Add New > Upload Plugin. Activate.
2. Open YT Booking in the WordPress admin menu. Confirm dashboard loads; review
   version/extension/DB/HTTPS checks and optional YOOtheme status. Verify no
   claim that the environment is qualified.
3. Download redacted JSON. Review before sharing; confirm no host, URL,
   credentials, paths, identifiers, user details or raw database error string.
   Return that report for review. A missing/inactive YOOtheme should not prevent
   this standalone screen.
4. On disposable test users, verify a non-administrator cannot access the
   page or export; an export GET or invalid nonce must not yield a report.
   Separate disposable negative environments needed for older versions and
   network-wide activation; do not downgrade or alter live infrastructure.
5. Deactivate/delete POC on staging if desired. Confirm site remains usable;
   no YT Booking business tables or plugin-owned options should exist.
   Actual independent database snapshot/diff is outstanding unless tester
   supplies it; do not scan or modify unrelated tables.

## User-supplied runtime evidence (reviewed 2026-12-28)

Build 0.0.1, format yt-booking-poc01a-diagnostics-v1; generated 2026-12-28T01:22:41Z. The user returned a valid report from the plugin. The raw report is not committed; only its findings relevant to platform qualification are recorded here.

- 15 metadata checks ready; no blocked or warning checks. 11 deliberately not_checked. Preflight metadata_checks_passed; qualification not_checked; booking_enabled false.
- WordPress/PHP and active optional YOOtheme meet the specified floors. The database is the separately planned MySQL-compatible 8.0 candidate, not a qualified production engine/version. 64-bit PHP, MySQLi, required functions, crypto candidates, configured utf8mb4, candidate prefix, HTTPS on the admin request, cron setting and mail function are present. Single site.
- The report demonstrates positive PHP/WordPress diagnostic execution and export. The supplied data contains no visible raw DB host/name/prefix, credential, URL, path, token, or personal data. It does not demonstrate unauthorized-request rejection, deactivation/delete, below-floor or network activation refusal, standalone operation without YOOtheme, independent absence of schema/data changes, or synthetic PHP harness execution. No claim that those checks passed.
- WordPress environment flag is production; that setting alone does not establish whether this is a live installation (it can be left at the default on staging). Confirm target isolation before any POC-01B DDL/transaction probes. Never run a probe against a customer's production data.

## Acceptance and next gate

On 2026-12-28 the user confirmed this website is suitable for testing and building, explicitly approved POC-01A, and authorized POC-01B. The positive metadata and export evidence is accepted for this slice only; standalone/no-YOOtheme, unsupported versions, authorization/CSRF negative tests, deactivation and independent storage-diff evidence remain outstanding qualification checks. The environment setting says production, but the user has designated the installation as a development/test environment. No production use is authorized. POC-01B remains explicit opt-in, uses a separate disposable synthetic probe, and is tracked in [POC-01B](POC-01B.md).
