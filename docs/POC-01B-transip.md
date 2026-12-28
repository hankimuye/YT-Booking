# POC-01B — TransIP shared-hosting test transport candidate

Date: 2026-12-28 | Build 0.0.4 | Status: actual scoped runtime probe passed / awaiting acceptance
Branch: development | POC-01B still in qualification
Archive: `YT_Booking_POC_01B_0.0.4.zip`
SHA-256: `ff5bbb42122ae314eb771f02df1567c35827bb00f5371bd1a08416d77bc6a6d5`

## Basis and scope

User confirmed TransIP as the provider after 0.0.3's read-only runtime
report showed standard wpdb, no drop-in, default client flags, no persistent
prefix, parsed hostname/default port/no socket, existing TCP connection with
no negotiated database TLS, selected DB matches, server read-only false.
Actual host/IP and credentials remain undisclosed. TransIP's official
shared-webhosting documentation says applications reach their database through
the hosted website or phpMyAdmin, and external servers cannot connect. It
also documents the database hostname shape `<label>.db.transip.me`. This
supports a provider-specific restricted-access candidate for the
designated test installation, not independent proof of network privacy,
encryption, certificate verification, or arbitrary third-party host security.
The user designated this test site and approved POC-01B; the new per-action
confirmation explicitly authorizes the synthetic probe on that particular
existing connection mode.

Sources (reviewed 2026-12-28):
- https://www.transip.eu/knowledgebase/5906-creating-and-managing-a-database/
- https://transip.eu/knowledgebase/website-general/installing-joomla-on-your-web-hosting-package
- https://transip.eu/knowledgebase/transferring-your-website-to-a-web-hosting-package-at-transip/

The production transport decision and provider-specific secure routing
qualification are not approved by this experiment. No generic unencrypted
remote support, no new production settings, no bypass of TLS or hosting
restrictions, no customer data, business-schema version or booking engine.
Only standard shared-hosting test qualification fits the narrow scope.

## Adapter constraints

- Default local-only path as before. The TransIP path is a separate unchecked
  checkbox on the administrator POST/nonce/HTTPS/authorized-test form, for
  both normal probe and recovery. It is scoped to a single action, not stored.
- Allow only exact parsed/configured existing DB_HOST in documented
  one-label .db.transip.me shape; no explicit port/socket, no persistent
  prefix, no arbitrary remote hosts/IPs, aliases, multiple labels, suffix
  lookalikes or custom routing. Reject missing confirmation. No DNS probes,
  new endpoint selection or user-provided host/credentials accepted.
- Standard single-site wpdb, no DB drop-in, default client flags, mysqlnd,
  no reconnect as prior; existing handle must report exact configured hostname
  via TCP/IP and an observed empty Ssl_cipher. A TLS session, custom
  flags, unknown transport or host_info mismatch blocks instead of attempting
  downgrade. Recheck the same constraints before allocating a new session.
- Only use the current WP configuration for both nonpersistent connections.
  Their host_info and TLS indicators must match the same candidate and private
  DB/server identity must exactly match the existing WP connection, and all
  three connection IDs must be distinct. Recheck actual connection IDs on
  every probe operation. Identity mismatch, changed transport/configuration
  or any SQL failure blocks before DDL or falls into the existing bounded
  cleanup logic. Direct DB connection cannot be proven secure solely by host
  suffix and provider documentation; the test button acknowledges reuse of
  the current provider-managed non-TLS TCP mode.
- Redacted transport discovery includes a boolean documented_transip_endpoint_shape
  without revealing the host; main database report includes transip_test_opt_in,
  transip_shared_tcp_candidate (if permitted), database_tls not_encrypted
  and network_isolation_verified false. Qualification stays not_checked;
  booking_enabled false. If hostname pattern or observed transport differs,
  share JSON rather than adjusting credentials, hostname, TLS or firewall.

## Verification and remaining work

- 24/24 static and package assertions passed with
  `python3 tests/poc01b/test_package.py /mnt/data/YT_Booking_POC_01B_0.0.4.zip`.
  Includes earlier 20 and four additional explicit confirmation, narrow
  provider pattern, pre-DDL transport/identity guards and no production
  security qualification tests. ZIP CRC and byte-identical source checks
  passed; 32,008 bytes, seven curated files.
- PHP and actual WordPress/database runtime unavailable locally. PHP
  guards-test harness extended with allowed/rejected provider endpoint shape,
  port/socket, lookalike suffix, parser shape and host_info negatives; not
  executed. No lint or actual authorization/server behavior claimed.
- Same 19 actual transaction/locking/DDL/cleanup checks still pending on
  designated site. No changes to the synthetic SQL/migration sequence. PLAT
  proof register unchanged. A successful test qualifies only observed
  session/transaction subset, not privacy of the provider network and not
  every TransIP installation/other shared provider. Do not generalize a
  successful result to production before architecture/security review.

## User test

1. Replace installed 0.0.3 with 0.0.4. Open YT Booking on the same designated
   test site.
2. Under **Database qualification (POC-01B)** tick BOTH: authorized test DB
   and TransIP shared webhosting existing non-TLS provider-managed endpoint
   (only if this is the correct setup).
3. Click **Run database probe and download JSON** once. Share
   YT_Booking_POC_01B_database.json. Aim for probe_passed, 19 ready,
   cleanup_required false, booking_enabled false.
4. If interrupted or cleanup_required, use confirmed recovery with both
   checkboxes after original request finishes. If blocked, share report and
   do not change hosting settings or run on production. Read-only transport
   report remains available without any additional connection.

No POC-01C until acceptance and explicit continuation.

## Actual result (user-supplied, 2026-12-28)

Source commit 11f6b37c53086fb4ea98215b8815ca9dcea23472, build 0.0.4, report format yt-booking-poc01b-database-v1, generated 2026-12-28T02:04:58Z. Mode probe; user explicitly opted into the TransIP test route. WP and PHP floors met; MySQL-compatible 8.0 candidate observed (version 8.0.46), mysqlnd, transip_shared_tcp_candidate. Original complete report remains with user; no credentials, host or raw server identity are committed.

All 19 reported checks ready: writer_configuration, writer_identity, independent_sessions, session_settings, exclusive_named_lock, probe_names_available, probe_schema, binary_unique_key, transaction_rollback, transaction_commit, row_lock_timeout, shared_gate_drain, maintenance_admission, ddl_before_journal, disconnect_rollback, named_lock_reentry, migration_resume, migration_replay, cleanup. Outcome probe_passed, cleanup_required false, booking_enabled false. Cleanup is verified by the probe's reserved-name metadata checks, not an independent database-wide diff. No recovery action required for this run.

This is actual runtime evidence (user-supplied, not an agent-run DB), on the selected candidate only; it supplements 24 local static/packaging checks. Scope: successful same configured writer/session checks, two-session synthetic InnoDB/binary uniqueness/rollback/commit/locking, maintenance gate, intentionally interrupted DDL before journaling, explicit disconnect rollback and journal/lock replay, owned table cleanup. No end-to-end booking or production schema, actual process kill, uncertain commit recovery, contention/scale, cross-engine MySQL 8.4/MariaDB 10.11+, negative/adversarial environment or PHP minimum matrix proof is claimed. The PHP harness remains unexecuted locally. Database TLS not_encrypted, network_isolation_verified false and qualification not_checked as designed; no general/provider-wide security or production transport certification. Recommend acceptance of POC-01B's narrow probe slice; await explicit user approval before POC-01C.

## Acceptance — 2026-12-28

User explicitly accepted the 19/19 successful scoped proof from build 0.0.4 and authorized continuation. The stated limitations remain outstanding; acceptance is not production transport/security approval. No database rerun is required for POC-01C.
