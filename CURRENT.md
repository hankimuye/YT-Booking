# YT Booking — Project status

Date: 2026-12-27

YT Booking is a GPLv3 standalone WordPress accommodation booking and rental plugin with optional native YOOtheme Pro elements, dynamic sources and editable original layout/element presets. The full booking and rental workflow remains usable without YOOtheme.

## Baselines
- [REQ-01 v0.3](docs/REQ-01.md): agreed product direction; 133 requirements.
- [AR-01 v1.1](docs/AR-01.md): approved architecture and clarification.
- [HLD-01 v1.1](docs/HLD-01.md): approved high-level design with clarification.
- [DD-01 v1.0](docs/DD-01.md): platform, persistence, installation, upgrade and capabilities design approved to proceed by user continuation.
- [DD-02 v0.1](docs/DD-02.md): proposed catalog, configuration, content/localization mapping and onboarding; awaiting approval.
- DD-03–DD-10, implementation plan, POC and implementation: not started.

## Compatibility direction
- WordPress 7.2 minimum; PHP 8.3 proposed floor; optional YOOtheme Pro 5.0.60 minimum for native adapter.
- Complete standalone WordPress functionality, no required YOOtheme.
- Supported combinations and scale evidence still require qualification.

## Next gate
Review DD-02, including real physical units and grouped offerings, stable translation mapping, typed setting inheritance and explicit location context, publication/lifecycle and onboarding. Once approved, proceed to DD-03 (availability, dates, concurrency and search). No code before approved design and implementation plan; transaction proof, platform, payment/calendar and performance qualification remain outstanding.
