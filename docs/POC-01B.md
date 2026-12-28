# POC-01B — Isolated database qualification

Date: 2026-12-28 | Build: 0.0.2 | Status: 0.0.4 scoped runtime probe passed; awaiting acceptance
Branch: development | POC-01A explicitly accepted, test installation confirmed, POC-01B explicitly authorized
ZIP: `YT_Booking_POC_01B_0.0.2.zip`
SHA-256: `3a25e67dc64f362402b03109ceec5dca9f26352357db387a3ee3b344bb9a9f88`

## Scope

Retain the initial read-only WordPress metadata diagnostic. A new explicit
administrator POST performs the isolated synthetic database experiment and
downloads a separate redacted JSON report. No automatic probe on activation,
load, update, deactivation, deletion, frontend or WP-Cron. No customer data,
permanent booking schema, production migration, mail, external provider,
calendar request or YOOtheme adapter. No changes to WordPress or other plugins'
tables, except normal WordPress plugin activation bookkeeping from WordPress.
Do not run on customer production data. The user designated the test
installation; WP environment flag alone does not rule out staging.

## Conservative connection adapter

Standard single-site wpdb only; no DB drop-in, persistent or custom client-flag
connection, non-mysqlnd client, or automatic reconnect configuration. Require
existing WP transport to be a local UNIX socket or loopback TCP without custom
TLS; use the same parsed DB_HOST, credentials and named database from WP
configuration for two nonpersistent dedicated mysqli connections. Do not
log, export or modify those configuration values. If the host instead uses
remote DB, TLS, proxy, drop-in, alternate reader/writer routing or unrecognized
configuration, block before DDL rather than circumvent it; this is a
conservative POC adapter, not a product limitation decision. Exact qualified
secure transport adapters remain later work. Compare private DB/server
metadata (DB name, host, port, server ID, version, read-only flag, server UUID
where available) and three different connection IDs. This is a candidate
same-writer proof for ordinary local configuration, not proof of arbitrary
cluster routing; test-created data visibility across A/B adds direct evidence.
Only numeric sanitized versions, client family and transport category exported.

Both isolated sessions set and verify READ COMMITTED, UTC, utf8mb4, autocommit
and 1-second InnoDB row and 3-second metadata lock waits; connection timeout
3s and client read timeout 8s. Identity checked before and after each operation;
no ping, retry, reconnect, WP hooks, external calls or DDL within synthetic
business transactions. Test data statements use bound parameters. Only
validated, compiled names or internal random hex markers/hashes enter SQL
structure. No PHP/WordPress configuration changes made.

## Probe sequence (19 report checks)

1. Writer configuration, writer identity, independent physical sessions and session settings.
2. Exclusive named lock: A acquires a site-specific hashed lock and B must
   receive 0 when trying the same lock with zero wait. No DDL if lock fails.
3. All three exact reserved names must be absent. Create only site prefix +
   ytb_p1b_gate, ytb_p1b_data and ytb_p1b_journal, each InnoDB/utf8mb4_unicode_ci
   and with a generated per-run ownership comment. Verify metadata on A and B.
4. Exact binary unique key: distinct Case/case values, exact duplicate error
   1062, quote/backslash-bearing bound input round-trip.
5. A inserts/updates together and B must not see uncommitted values. Roll back
   and verify both effects absent; separate transaction commits both effects
   and B verifies them.
6. A locks the existing gate row FOR UPDATE. B waits only one second and must
   receive SQL error 1205; explicitly roll back B and A. Shared gate lock
   similarly blocks maintenance update, then after A commits B can set the
   gate to maintenance. New synthetic admission checks state under a shared
   lock and makes no write when the gate is closed.
7. With no business transaction open and exclusive named lock owned by A,
   apply one synthetic additive DDL step, check actual schema, and intentionally
   stop before journal. Confirm B sees the column and empty journal. Begin a
   new A transaction and insert a synthetic row, explicitly close A without
   commit or rollback; B verifies the insert rolled back and the former session
   refuses queries. B takes the named lock. Replay the same migration routine:
   verify actual column definition, record exactly one canonical-template
   checksum only after verification, then call again and verify a no-op,
   retained amounts/rows, and default column values. This demonstrates a
   deliberate boundary interruption; not an actual web-process kill test,
   production migration or uncertain-commit recovery.
8. Roll back any open session work. With named lock still held (or reacquired
   by an already-established peer), prevalidate all present reserved tables,
   exact expected base table type/engine/collation/name and the current
   ownership comment before dropping. Recheck ownership and lock at each
   drop; verify all three absent. Close both connections. Do not drop any
   preexisting tables merely because the names match.

If an HTTP request/session is abruptly terminated, cleanup cannot be guaranteed.
Three fixed reserved names enable explicit recovery without SQL input or scanning
unrelated data: use the separate administrator confirmation and same writer/
named-lock checks. Recovery accepts only exact reserved names with matching
well-formed POC ownership comments, InnoDB and expected collation; mixed,
unknown or ambiguous tables block all drops. A preexisting collision is never
automatically deleted by an ordinary run. If cleanup_required or the request
was interrupted, keep the plugin installed and run recovery only when no other
probe is running. If recovery blocks, stop and share the redacted report; do
not manually delete an unfamiliar table. The probe does not intentionally modify
any other table or offer arbitrary SQL/downloaded code.

## Results and outstanding qualification

- Source/packaging checks: 15/15 passed using
  `python3 tests/poc01b/test_package.py /mnt/data/YT_Booking_POC_01B_0.0.2.zip`.
  These are static assertions over source and exact ZIP manifest, not runtime
  demonstrations of security, SQL syntax or transaction behavior.
- `unzip -t`: six entries passed, source byte-identical; 27,562 bytes.
- PHP executable, WP runtime, DB server, Docker and WP-CLI unavailable in agent
  environment. PHP lint and synthetic harness not executed. Prepared
  `tests/poc01b/guards-test.php`; on PHP >=8.3 lint all source and harnesses and
  run it and the retained `tests/poc01a/diagnostics-test.php` (metadata harness).
  Historical POC-01A package static test targets its original commit/ZIP only.
- PLAT-04/05/06/08/09: scoped intended runtime probe subset only. No actual
  DB/WordPress probe executed by agent; no case counts inflated or marked
  qualified. Unknown commit, actual unexpected network loss and secure remote
  topology, true multi-request and multi-business-key lock ordering, real
  availability/admission, changed-fingerprint command keys, full schema/DDL
  journal, backfill, upgrade and restoration, permissions-negative and
  mixed-collision recovery must be separately qualified. MySQL-compatible 8.0
  and MariaDB 10.11+ are design candidates; neither is claimed proven based
  on static checks. Other outstanding POC-01A negative checks retained.
- Code emits 19 machine statuses and explicit outcome, cleanup_required,
  qualification not_checked, booking_enabled false. All 19 must pass for
  probe_passed. Any SQL error is represented by numeric errno, with safe
  reason codes only; no raw query, host, actual DB or table names, credential,
  marker, thread ID, paths or exception strings exported. The metadata report
  continues to identify DB operations as not_checked because no runtime
  result is stored. Recovery success does not constitute a probe pass.

## Manual test

1. On the designated test site, upload ZIP through Plugins > Add New > Upload,
   replace the installed 0.0.1 version, then open YT Booking.
2. Verify metadata screen still loads. Under Database qualification (POC-01B),
   tick the test database confirmation; click Run database probe and download
   JSON once. Allow several seconds for bounded lock waits and cleanup. Do
   not refresh/run multiple times. Report any WordPress/PHP error.
3. Share YT_Booking_POC_01B_database.json. Ideal: outcome probe_passed,
   19 ready, cleanup_required false, booking_enabled false. The JSON records
   actual versions and transport without site identity.
4. If output reports cleanup_required or the connection/request stopped before
   a report, use the explicit recovery action on the same test installation
   (after original request completes) and share its separate JSON. If blocked
   before creating tables for unsupported DB transport, share that result and
   do not alter connection security or run against live DB.
5. Negative tests (nonadmin, missing nonce, GET, confirmation missing,
   incompatible WP/PHP, unauthorized DDL or unrelated collision) on disposable
   fixtures only, not the user's regular website. Verify no reserved tables
   remain, if independent access available. No requirement to manually edit DB.

Next: review actual report and correct any failed probe, then seek explicit
acceptance/authorization before POC-01C. No production release.

## Implementation references

- WordPress wpdb connection and parse_db_host:
  https://developer.wordpress.org/reference/classes/wpdb/db_connect/
  https://developer.wordpress.org/reference/classes/wpdb/parse_db_host/
- mysqli real_connect: https://www.php.net/manual/en/mysqli.real-connect.php
- MySQL named locks and InnoDB lock wait behavior:
  https://dev.mysql.com/doc/refman/8.0/en/locking-functions.html
  https://dev.mysql.com/doc/refman/8.0/en/innodb-parameters.html

## User-supplied result and transport follow-up (2026-12-28)

Build 0.0.2 source 81072de42e76e99f666a57e306fe19ac7aeb618d. The user supplied its actual database report. Outcome blocked; writer_configuration blocked with reason remote_or_custom_transport_unsupported; all other 18 checks not_checked, cleanup_required false, booking_enabled false. WP/PHP floors and mysqlnd were observed. No DDL, new dedicated connection, transaction, or cleanup occurred according to the guard ordering and result. It is a successful protective refusal, not a failed InnoDB transaction or evidence that the DB itself is incapable. The original raw report is not committed.

The existing WP configured host did not match the initial local adapter whitelist (or was not parseable). It does not establish physical remote location, network privacy or encryption. Do not infer that the host is insecure, use another host, downgrade TLS, request credentials, or loosen the guard solely due to this result. Build 0.0.3 [read-only transport discovery](POC-01B-transport.md) adds fixed-category metadata on the existing standard WP connection. The main probe remains blocked on the same configuration until transport can be qualified. Await transport report before choosing adapter; POC-01B not accepted and POC-01C not started.

Transport evidence received: see [POC-01B-transport](POC-01B-transport.md). Existing standard WP hostname/TCP connection has no negotiated DB TLS; no new writer session or probe run. Provider network/protected transport review outstanding. No code or architecture guard changes made by this review.

## TransIP shared-hosting test candidate (0.0.4)

User confirmed TransIP and provider documentation describes database endpoints restricted from external servers and the .db.transip.me hostname pattern. See [scoped transport decision and new test instructions](POC-01B-transip.md). The 0.0.4 probe adds this single provider-specific, explicit test-only route (default remains local-only); existing WordPress session transport, exact configured endpoint and actual writer identity must agree. No TLS downgrade or arbitrary nonlocal mode; production transport qualification remains not_checked. The 19 SQL/session/migration/cleanup checks are unchanged; actual execution now reported successful in the scoped test below.

## Actual user runtime result — 0.0.4 (2026-12-28)

Source 11f6b37c53086fb4ea98215b8815ca9dcea23472; report generated 2026-12-28T02:04:58Z. User supplied the JSON from their designated test installation. Outcome probe_passed, all 19 checks ready, cleanup_required false, booking_enabled false. The exact report is not committed; see [POC-01B-transip](POC-01B-transip.md) for the scoped evidence and outstanding constraints. Earlier protective refusals remain valid historical evidence. Recommend POC-01B acceptance for this test target only. No production qualification, remote TLS adapter or other database engine claimed. PLC/PLAT full-case register stays planned until all required evidence is completed. POC-01C requires explicit authorization after acceptance.

## Acceptance — 2026-12-28

The user explicitly accepted POC-01B and authorized continuation (`Accept and proceed.`). Accepted scope is the successful 0.0.4 test report on the observed TransIP candidate only, not production security, cross-platform or full requirement qualification. Evidence-only commit c6dcf6e0317aa258a3b1ff63c5ea162767f142b8. POC-01C is now authorized. No need to repeat the database run; no extension of the transport allowance.
