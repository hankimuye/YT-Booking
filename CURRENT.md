# YT Booking — Project status

Date: 2026-12-28

YT Booking is a GPLv3 standalone WordPress accommodation booking and rental plugin with optional native YOOtheme Pro elements, dynamic sources and editable original layout/element presets. Full booking/rental workflow works without YOOtheme by design.

## Baselines
- [REQ-01 v0.3](docs/REQ-01.md): agreed product direction; 133 requirements.
- [AR-01 v1.1](docs/AR-01.md): approved architecture and clarification.
- [HLD-01 v1.1](docs/HLD-01.md): approved high-level design.
- [DD-01 v1.0](docs/DD-01.md): approved platform/persistence.
- [DD-02 v1.0](docs/DD-02.md): approved catalog/configuration/onboarding.
- [DD-03 v1.0](docs/DD-03.md): approved availability, dates, allocation and holds.
- [DD-04 v1.0](docs/DD-04.md): approved booking/rental lifecycle, terms, notice and amendments.
- [DD-05 v1.0](docs/DD-05.md): approved pricing, period arithmetic, currency and immutable quotes by user continuation.
- [DD-06 v1.0](docs/DD-06.md): approved financial obligations, rent schedules, deposit and payments, optional provider/webhook/refund/reconciliation design by user continuation.
- [DD-07 v1.0](docs/DD-07.md): approved administration/reporting, location-scoped capabilities, secure guest access, audit, exports and privacy/retention by user continuation.
- [DD-08 v1.0](docs/DD-08.md): approved standalone WordPress frontend, protected visitor journey, native YOOtheme elements/sources and original editable element/layout presets by user continuation.
- [DD-09 v1.0](docs/DD-09.md): approved durable outbox/jobs, multilingual transactional mail, reminders, secure delivery, optional YT News consent bridge and unit-scoped iCalendar synchronization/diagnostics by user continuation.
- [DD-10 v1.0](docs/DD-10.md): explicitly approved by user; integrated review, 20 reconciliations and qualification gates; design baseline frozen.
- [TRACE-01 v1.0](docs/TRACE-01.md): approved with DD-10, 133/133 requirement IDs mapped, none executed.
- [IP-01 v1.0](docs/IP-01.md): explicitly approved implementation/qualification plan, 43 small rounds.
- [SCHEMA-01](docs/SCHEMA-01.md), [CONTRACT-01](docs/CONTRACT-01.md), [TEST-01](docs/TEST-01.md): approved planning registers, 73 logical table field candidates/10 migration groups and 186 planned proof cases; no SQL or tests executed.
- POC-01A (0.0.1): explicitly accepted by user on 2026-12-28; 10 static checks passed, user actual WordPress report 15 metadata ready, 11 not_checked. Read-only scope accepted; remaining negative/standalone/cleanup evidence tracked in [POC-01A](docs/POC-01A.md).
- POC-01B (0.0.2): user-submitted runtime report blocked by conservative transport guard before any DDL, 18 checks not_checked, cleanup_required false. See [POC-01B](docs/POC-01B.md).
- POC-01B follow-up (0.0.3): read-only transport discovery; 20 static/packaging checks passed. No new connection or write, original guard unchanged. User transport report received: standard wpdb, hostname-based TCP/IP without negotiated database TLS; selected DB matches, server read-only false. TransIP shared-hosting candidate identified by user and provider documentation. See [transport evidence](docs/POC-01B-transport.md). No booking enabled.
- POC-01B follow-up (0.0.4): explicit TransIP shared-hosting test-only adapter for the documented hostname pattern; 24 static/packaging checks passed; actual user-supplied probe_passed, all 19 checks ready and cleanup_required false. Recommend acceptance of POC-01B scoped runtime proof; awaiting user approval. No general remote mode or production transport approval. See [TransIP POC evidence](docs/POC-01B-transip.md).

## Compatibility
- WordPress 7.2 minimum; PHP 8.3 proposed floor; optional YOOtheme Pro 5.0.60 minimum; full standalone core.
- Stripe and Mollie hosted adapters optional; official documents reviewed, API/account/method/currency/sandbox and all platform/scale proof outstanding.

## Next gate
POC-01A accepted; test environment confirmed. POC-01B 0.0.4 actual user runtime report received: probe_passed, 19/19 checks ready, cleanup_required false, booking_enabled false. All intended test scope proved on this observed TransIP shared-hosting candidate, not all platform combinations or full production security qualification. The report's qualification is not_checked, database TLS not_encrypted and network_isolation_verified false. Record outstanding cross-engine, secure transport and production proof; recommend acceptance of the narrow POC-01B slice. POC-01C (crypto, dates, money) not started; await explicit approval and continuation. 0.0.4 source 11f6b37c53086fb4ea98215b8815ca9dcea23472; archive SHA in TransIP evidence.
