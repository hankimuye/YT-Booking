# POC-01B — Transport discovery follow-up

Date: 2026-12-28 | Build 0.0.3 | Status: implemented / read-only runtime report pending
Branch: development | POC-01B still in qualification (not accepted)
Archive: `YT_Booking_POC_01B_0.0.3.zip`
SHA-256: `b53383e736bcae8ea0655ffc92572c8f01f104f5f5c77bafaaaa209ea4594e0b`

## Reason for follow-up

User report from 0.0.2: outcome blocked, writer_configuration reason
remote_or_custom_transport_unsupported, 18 not_checked, cleanup_required
false, booking_enabled false. The operation stopped before its dedicated
sessions, schema creation, transaction, locks and cleanup. This is the expected
protective refusal of the initial loopback/socket-only POC, not a transactional
database failure. The configured host failed the original parse/local whitelist;
the actual network transport and TLS state were not measured. Because the host
is not yet classified, no assumption about physical locality or private network
can be made. The existing database credentials and WordPress configuration
must remain as they are. Do not ask user to expose DB credentials/host.

## Changes

- Add distinct administrator-only, POST/nonce/HTTPS-protected
  "Download database transport JSON (read-only)" button. It does not require
  database-write confirmation because it does not open a connection, create
  tables, set session/server variables, resolve DNS, dispatch the database probe
  or send anything outbound. Queries use only the existing standard wpdb
  mysqli handle. Alternate database drop-ins/objects are not introspected.
- Export only host parse result and category (localhost, canonical loopback,
  other IPv4/IPv6 literal, hostname, other, unknown); explicit port/socket
  flags without their values; standard wpdb/drop-in, default client flags and
  persistence indicators; observed transport category socket/TCP/named pipe/
  other; negotiated TLS status and allowlisted protocol; optional server secure
  transport setting; server read-only setting, selected database matches config
  boolean and sanitized DB family/numeric version. Never actual configured
  hostname/IP, port, socket path, database name, user, password, server cipher
  string, raw exception, certificate location or identifiers.
- Existing connection TLS encryption evidence is not certificate or peer
  verification proof. Server read-only indicator is not CREATE/INSERT permission
  or writer topology proof. No alternate adapter or transport preference is
  inferred from a host kind alone. Absent or failed metadata is unknown/null.
- Original POC-01B database probe guard, transaction SQL, cleanup and recovery
  unchanged; only its build value now follows plugin version. No new production
  business features. Await discovery; choose compatible safe transport in a
  subsequent narrowly scoped correction rather than permitting any remote
  connection just to pass the test.

## Verification

- `python3 tests/poc01b/test_package.py /mnt/data/YT_Booking_POC_01B_0.0.3.zip`:
  20/20 static & packaging checks passed (15 existing plus five for protected,
  fixed read-only discovery, redaction, no new connection and unchanged guard).
- Seven archive entries CRC and byte-identical source checks passed;
  30,879 bytes. `unzip -t` passed.
- PHP runtime, WordPress and database server unavailable locally. Lint,
  synthetic guards-test PHP harness (extended with host/transport categories
  and negative access cases), and end-to-end transport discovery not executed.
  These are source/packaging checks, not security or runtime certification.
- Previous 0.0.2 build and actual protective refusal recorded in POC-01B.md;
  original ZIP/source at former commit remains immutable. No database proof
  case upgraded to qualified as a result of this refusal.

## User test

1. Upload version 0.0.3 to replace 0.0.2, open YT Booking admin menu.
2. Under Database connection diagnostics, click **Download database transport
   JSON (read-only)**, not the database probe.
3. Share the downloaded YT_Booking_POC_01B_transport.json file. No cleanup
   needed from the prior report. No changes to hosting config, no credential
   disclosure, no need to rerun the blocked probe yet.
4. Review actual categories, TLS status and provider-specific safe writer
   configuration. If further info required, request only nonsecret transport
   requirements or provider documentation. Do not lower security protections
   without a reviewed architecture decision and explicit user acceptance.
   Continue POC-01B only when the writer approach is understood.

## References

- WordPress host parsing: https://developer.wordpress.org/reference/classes/wpdb/parse_db_host/
- MySQL current session TLS status:
  https://dev.mysql.com/doc/refman/8.0/en/using-encrypted-connections.html
  https://dev.mysql.com/doc/refman/8.0/en/encrypted-connection-protocols-ciphers.html
