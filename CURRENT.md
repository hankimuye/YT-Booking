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
- [IP-01 v0.1](docs/IP-01.md): proposed implementation/qualification plan, 43 small rounds; awaiting approval.
- [SCHEMA-01](docs/SCHEMA-01.md), [CONTRACT-01](docs/CONTRACT-01.md), [TEST-01](docs/TEST-01.md): proposed implementation registers, 73 logical table field candidates/10 migration groups and 186 planned proof cases; no SQL or tests executed.
- POC and implementation: not started. Next round after IP-01 approval: POC-01A nonproduction platform diagnostic ZIP.

## Compatibility
- WordPress 7.2 minimum; PHP 8.3 proposed floor; optional YOOtheme Pro 5.0.60 minimum; full standalone core.
- Stripe and Mollie hosted adapters optional; official documents reviewed, API/account/method/currency/sandbox and all platform/scale proof outstanding.

## Next gate
Review IP-01, SCHEMA-01, CONTRACT-01 and TEST-01 (small work rounds, target qualification, test/physical schema/command inventory, proposed bounds and branch workflow). DD-10/TRACE-01 approved and baseline frozen. IP-01 approval authorizes POC-01A (safe installable diagnostic ZIP) only initially. No code, branch or runtime tests yet; no compatibility claims.
