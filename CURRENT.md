# YT Booking — Project status

Date: 2026-12-27

YT Booking is a GPLv3 standalone WordPress accommodation booking and rental plugin with optional native YOOtheme Pro elements, dynamic sources and editable original layout/element presets. Full booking/rental workflow works without YOOtheme by design.

## Baselines
- [REQ-01 v0.3](docs/REQ-01.md): agreed product direction; 133 requirements.
- [AR-01 v1.1](docs/AR-01.md): approved architecture and clarification.
- [HLD-01 v1.1](docs/HLD-01.md): approved high-level design.
- [DD-01 v1.0](docs/DD-01.md): approved platform/persistence design.
- [DD-02 v1.0](docs/DD-02.md): approved catalog, configuration, content and onboarding.
- [DD-03 v1.0](docs/DD-03.md): approved availability, date semantics, allocation schema, locks, holds and search by user continuation.
- [DD-04 v0.1](docs/DD-04.md): proposed reservation/rental/application workflow, state transitions, terms, notice and amendments; awaiting approval.
- DD-05–DD-10, implementation plan, POC and implementation: not started.

## Compatibility direction
- WordPress 7.2 minimum; PHP 8.3 proposed floor; optional YOOtheme Pro 5.0.60 minimum for native adapter. Full standalone workflow.
- Supported combinations and scale evidence require qualification.

## Next gate
Review DD-04 (non-allocating request/application, atomic confirmation, immutable quote/terms evidence, separate rent/payment/occupancy lifecycle, long-term notices/termination). On approval proceed to DD-05 (pricing, period arithmetic, quote and currency). No code before approved designs and implementation plan. Platform, transaction, provider/calendar and performance qualification outstanding.
