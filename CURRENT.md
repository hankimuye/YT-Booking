# YT Booking — Project status

Date: 2026-12-27

YT Booking is a GPLv3 standalone WordPress accommodation booking and rental plugin with optional native YOOtheme Pro elements, dynamic sources and editable original layout/element presets. The complete booking and rental workflow remains usable without YOOtheme.

## Baselines
- [REQ-01 v0.3](docs/REQ-01.md): agreed product direction; 133 numbered requirements, including native presets and version floors.
- [AR-01 v1.1](docs/AR-01.md): approved architecture; clarification incorporated.
- [HLD-01 v1.1](docs/HLD-01.md): approved high-level design direction; clarification incorporated.
- [DD-01 v0.2](docs/DD-01.md): proposed platform, persistence, installation, upgrade and capabilities design updated; awaiting approval.
- DD-02–DD-10, implementation plan, POC and implementation: not started.

## Compatibility direction
- Minimum WordPress: 7.2 (user-specified).
- Minimum PHP: 8.3 (user's proposed floor).
- Optional native YOOtheme Pro adapter: 5.0.60 minimum (user-specified); missing or older theme does not block core.
- Actual compatibility and supported newer versions still require qualification.

## Next gate
Review DD-01 v0.2; on approval proceed to DD-02 (catalog, inheritance, content/translation mapping and onboarding). DD-08 will detail native original YOOtheme layout and element presets, dynamic sources and full WordPress fallback. No implementation started. D04 platform qualification, transaction proof, provider/calendar qualification and performance evidence outstanding.
