# POC-01A — Read-only platform diagnostic

Date: 2026-12-28 | Build: 0.0.1 | Status: implemented / manual and PHP runtime pending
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
  real installation, incompatibility and negative cases remain pending.
- No production or staging site was accessed or changed; no live data used.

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

## Next gate

Await staging report and acceptance; resolve any implementation failures first.
POC-01B (isolated writer, transaction, locking and migration probe) is not
started and requires explicit continuation following the POC-01A evidence
review. No production use.
