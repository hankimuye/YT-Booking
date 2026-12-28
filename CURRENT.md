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
- [DD-08 v0.1](docs/DD-08.md): proposed standalone WordPress frontend, protected visitor journey, native YOOtheme elements/sources and original editable element/layout presets; awaiting approval.
- DD-09–DD-10, implementation plan, POC and implementation: not started.

## Compatibility
- WordPress 7.2 minimum; PHP 8.3 proposed floor; optional YOOtheme Pro 5.0.60 minimum; full standalone core.
- Stripe and Mollie hosted adapters optional; official documents reviewed, API/account/method/currency/sandbox and all platform/scale proof outstanding.

## Next gate
Review DD-08 (full standalone flow, safe native YOOtheme elements/sources/preset collection, protected routes, theme inheritance and accessibility; exact preset registration/target-version qualification outstanding). Once approved proceed to DD-09 communication/jobs/iCal. No coding before approved designs and implementation plan.
