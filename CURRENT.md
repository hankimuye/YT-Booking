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
- POC-01B follow-up (0.0.4): explicit TransIP shared-hosting test-only adapter for the documented hostname pattern; 24 static/packaging checks passed; actual user-supplied probe_passed, all 19 checks ready and cleanup_required false. Explicitly accepted by user on 2026-12-28 for scoped runtime proof. No general remote mode or production transport approval. See [TransIP POC evidence](docs/POC-01B-transip.md).

- POC-01C (0.0.5): implemented in-memory synthetic core proof (user-supplied actual WordPress/PHP runtime: 37/37 ready, 202 assertions), 14 static/package checks and 11 independent reference checks passed. Local PHP unavailable. Explicitly accepted by user on 2026-12-28 for scoped runtime proof. No DB/booking operations, actual site secrets, or production key lifecycle. See [POC-01C](docs/POC-01C.md).

- POC-02A (0.0.6): original read-only YT Booking Preview element and standalone shortcode; exact YOOtheme 5.0.60 reference package source inspection; 16 static/package and 7 API-contract checks passed. Actual user-supplied native server-side runtime passed: 8/8 ready on WordPress 7.2 / PHP 8.5.14 / YOOtheme 5.0.60. User subsequently confirmed the Builder test worked; actual standalone theme and negative/older runtime pending. Scoped native proof accepted by user continuation on 2026-12-28 with standalone deferred. See [POC-02A](docs/POC-02A.md).

- POC-02B (0.0.7): original synthetic location/offer native dynamic sources with bounded scoped public field projection, selected-location nested offers, fixed local image/anchor and 15 runtime checks. 16 static/package and 9 exact 5.0.60 API-contract checks passed. Actual user report: source_probe_passed, 15/15 ready, WordPress 7.2 / PHP 8.5.14 / YOOtheme 5.0.60; user confirms expected manual behavior and explicitly approves POC-02B on 2026-12-28. Scoped native acceptance; no production qualification. See [POC-02B](docs/POC-02B.md).

- POC-02C (0.0.8): two original local native library examples using exact 5.0.60 customizer element/layout tab events; 14 static/package, 9 exact reference API and 12 mock JavaScript checks passed. Actual PHP/WordPress/YOOtheme and manual library editor qualification pending. See [POC-02C](docs/POC-02C.md).

## Compatibility
- WordPress 7.2 minimum; PHP 8.3 proposed floor; optional YOOtheme Pro 5.0.60 minimum; full standalone core.
- Stripe and Mollie hosted adapters optional; official documents reviewed, API/account/method/currency/sandbox and all platform/scale proof outstanding.

## Next gate
POC-01B explicitly accepted on 2026-12-28 based on user-supplied 0.0.4 report: 19/19 ready, cleanup_required false, booking_enabled false. This is limited to the observed TransIP test configuration; database TLS not_encrypted, network_isolation_verified false, qualification not_checked. Cross-engine, secure transport and full production qualification remain open.

POC-01C explicitly accepted on 2026-12-28; 37/37 checks, 202 assertions on the observed WordPress 7.2 / PHP 8.5.14 environment. Scoped synthetic proof only; live keys, version matrix and business integration remain unqualified.

POC-02A accepted by user continuation on 2026-12-28 after 8/8 actual native checks and user-reported Builder success. Actual no-YOOtheme and older-theme behavior deferred to compatibility qualification; shortcode render/settings passed in YOOtheme context only. No preset-library qualification implied.

POC-02B explicitly accepted on 2026-12-28: user-supplied actual native 15/15 ready report and user confirms behavior. True standalone/older-theme runtime remains deferred. POC-02C authorized.

POC-02C 0.0.8 candidate implemented. Replace plugin on designated site, open YT Booking → Native preset qualification (POC-02C) → Run preset checks and download JSON. Expect preset_probe_passed, exact_target true, 11/11 ready, booking_enabled false, real_data_used false. Manual on a disposable draft page: add element → YT Booking → Long-stay accommodation (demo); edit heading/style/rate; open Layout Library → YT Booking → choose Insert at the bottom, select Accommodation directory (demo); confirm previously added content remains, loaded Grid maps four sample offers, style and save/reopen/preview; test native saving to My Presets/My Layouts if desired. Neither test fixture is live booking. Browser proof of tab hooks and preservation is separate from all server checks. Request scoped acceptance before any next implementation gate. Full collection remains later M07-C.
