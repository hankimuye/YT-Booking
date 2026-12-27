# YT Booking — Project status

Date: 2026-12-27

YT Booking is a GPLv3 standalone WordPress accommodation booking and rental plugin with optional native YOOtheme Pro elements, dynamic sources and editable original layout/element presets. Full booking/rental workflow works without YOOtheme by design.

## Baselines
- [REQ-01 v0.3](docs/REQ-01.md): agreed product direction; 133 requirements.
- [AR-01 v1.1](docs/AR-01.md): approved architecture and clarification.
- [HLD-01 v1.1](docs/HLD-01.md): approved high-level design.
- [DD-01 v1.0](docs/DD-01.md): approved platform/persistence design.
- [DD-02 v1.0](docs/DD-02.md): catalog, configuration, content and onboarding approved by user continuation.
- [DD-03 v0.1](docs/DD-03.md): availability, date semantics, allocation schema, locks, holds and search proposed; awaiting approval.
- DD-04–DD-10, implementation plan, POC and implementation: not started.

## Compatibility direction
- WordPress 7.2 minimum; PHP 8.3 proposed floor; optional YOOtheme Pro 5.0.60 minimum for native adapter. Full standalone workflow.
- Supported combinations and scale evidence require qualification.

## Next gate
Review DD-03, including proposed 15-minute checkout hold, 0-day default turnover, common reservation date interval, parent scope transaction locks, external conflict handling and open-ended date semantics. On approval proceed to DD-04 (booking/rental/application states, terms, notice/extension). No code before approved designs and implementation plan. Actual concurrency/transaction, platform, payment/calendar and performance qualification outstanding.
