# REQ-01 — Product requirements

Version: 0.3 | Date: 2026-12-27 | Status: approved product direction plus user-specified standalone/YOOtheme integration and compatibility clarification; PHP minimum proposed at 8.3 pending qualification; architecture disposition recorded in AR-01 v1.1.
Project: YT Booking | Target: version 1.0

## Purpose and scope

A free, general-purpose WordPress accommodation booking and rental plugin, with native YOOtheme Pro integration. The initial reference customer owns several properties worldwide, predominantly for longer rentals and some holiday homes/apartments. The product must not assume that customer, a hotel, or a particular country. The same installation must serve a single holiday home, B&B, campsite with pitches or cabins, hotel, holiday park, and multi-location rental business.

Progressive disclosure is mandatory: a basic configuration is sufficient for a small business; advanced controls appear where relevant. No premium edition, artificial capacity limits, or mandatory service subscriptions. Practical performance is bounded by the host and measured in qualification.

Normative requirements use stable IDs. All previous draft IDs and the agreed rental additions are retained. The architecture review may propose ways to realize them, but must not silently change the scope. Specific provider, calendar, and delivery decisions are tracked separately.

## 1. General
- GEN-01: Standalone WordPress plugin.
- GEN-02: Native YOOtheme Pro integration.
- GEN-03: Free, open source under GPLv3.
- GEN-04: No programming knowledge required for routine administration or configuration.
- GEN-05: Responsive, accessible, mobile-friendly interface.
- GEN-06: Multilingual by design.
- GEN-07: No mandatory paid services, subscriptions or external booking platforms.
- GEN-08: No WooCommerce dependency.
- GEN-09: One edition, no feature paywalls or arbitrary limits on locations, units or reservations.
- GEN-10: Progressive disclosure and a simple setup path for one property; advanced features disabled or hidden unless relevant.
- GEN-11: General-purpose, accommodation-neutral vocabulary; support rooms, apartments, suites, homes, cabins, villas, camping pitches and additional administrator-defined types.

## 2. Locations and accommodation
- LOC-01: Multiple locations; a single-location site works without needless manual setup.
- LOC-02: Location-specific address, description, photographs, facilities, time zone and contact details.
- LOC-03: Configurable accommodation types without artificial type limits.
- LOC-04: Individually bookable units and groups of equivalent units of a type; maintain real inventory.
- LOC-05: Configurable guest capacity including adults and children.
- LOC-06: Configurable amenities, bed types and accommodation dimensions, optional where irrelevant.
- LOC-07: Galleries through WordPress Media Library.
- LOC-08: Temporarily deactivate locations or individual units without deleting reservation history.
- LOC-09: Global defaults with relevant location and accommodation overrides.
- LOC-10: A location may contain one or more accommodations; a standalone home may be one location and one unit.

## 3. Visitor experience
- VIS-01: Search by location, arrival, departure and guests; appropriate period input for long rentals.
- VIS-02: Search all locations simultaneously.
- VIS-03: Return eligible available accommodation; open-ended requests need suitable availability semantics.
- VIS-04: Filter by accommodation type, price, capacity and facilities.
- VIS-05: Sort by price where comparable and other relevant criteria.
- VIS-06: Accommodation descriptions and photographs.
- VIS-07: Availability calendars.
- VIS-08: Show complete quoted price, fees, payment schedule and relevant terms before commitment; open-ended rentals display recurring amount and initial amounts instead of a fictional total.
- VIS-09: Guest reservations without mandatory account creation.
- VIS-10: Secure guest links to review or cancel reservations, subject to applicable policy.
- VIS-11: Support selection of multiple units in one reservation where enabled.
- VIS-12: Present only relevant booking actions, fields and terminology for the chosen mode.

## 4. Availability and reservations
- RES-01: Current authoritative availability calculation.
- RES-02: Prevent overlapping confirmed allocations and conflicting unexpired holds, including concurrent submissions.
- RES-03: Configurable minimum and maximum stays.
- RES-04: Configurable arrival and departure restrictions.
- RES-05: Manual inventory blocks for maintenance/private use.
- RES-06: Administrators can create, modify and cancel reservations; updates must revalidate availability.
- RES-07: Unique reservation references.
- RES-08: Temporary reservation holds with automatic expiry.
- RES-09: Configurable instant confirmation or approval workflow.
- RES-10: Manual reservations for telephone, walk-in and offline bookings.
- RES-11: Support four accommodation-specific modes: instant booking, request to book, rental application, inquiry only.
- RES-12: Distinguish inquiry/application from inventory allocation; no hidden double booking on approval.
- RES-13: Lifecycle supports pending, confirmed, checked in, completed, cancelled, expired and no-show; long-term move-in/move-out terminology as appropriate.
- RES-14: Multi-unit reservation must be allocated consistently or fail without partially confirming units.

## 5. Rental periods and lifecycle
- RNT-01: Rental periods measured in nights, weeks or months.
- RNT-02: Accommodation-specific minimum and maximum rental periods; short-, medium- and long-term configurations.
- RNT-03: Weekly and monthly rental rates.
- RNT-04: Configurable refundable security deposits, separately identified from advance rent.
- RNT-05: Recurring payment schedules and due amounts; distinguish schedule tracking from authorization to automatically charge.
- RNT-06: Extensions and renewals subject to availability, terms and authorized approval.
- RNT-07: Fixed-term and open-ended rentals, including annual terms where configured.
- RNT-08: Configurable notice periods; record notice and effective end dates.
- RNT-09: Reservation inquiries and rental applications.
- RNT-10: Configurable rental terms and conditions with accepted version retained.
- RNT-11: Explicit period calculation, calendar-month boundaries, partial periods and rounding; no assumption that every month is 30 days.
- RNT-12: No automatic legal determinations; tenancy rules and local policy are configured by the operator.

## 6. Pricing
- PRI-01: Standard nightly rates.
- PRI-02: Seasonal rates.
- PRI-03: Weekday and weekend rates.
- PRI-04: Specific-date and holiday rates.
- PRI-05: Occupancy-based pricing.
- PRI-06: Configurable discounts, including longer stays.
- PRI-07: Optional additional services (breakfast, parking, transfers, etc.).
- PRI-08: Configurable taxes, tourist taxes and fees; clear breakdown.
- PRI-09: Configurable currency, including per-location currencies.
- PRI-10: Preserve agreed reservation price, currency, fees and terms when rates change.

## 7. Payments
- PAY-01: Pay on arrival or other agreed offline payment.
- PAY-02: Bank transfer with configurable location-specific instructions.
- PAY-03: Extensible online provider integration, optional.
- PAY-04: Configurable advance deposits or full advance payments.
- PAY-05: Payment status independent of reservation status.
- PAY-06: Record manual payments and refunds.
- PAY-07: Never store customer card details.
- PAY-08: Record rent installments, refundable security-deposit balances and refunds distinctly; no claim to a full accounting ledger.
- PAY-09: Confirmation and payment attempts must tolerate retries and duplicate notifications; an uncertain payment is not treated as paid.

## 8. Administration
- ADM-01: Central dashboard.
- ADM-02: Daily, weekly and monthly calendar views.
- ADM-03: Searchable/filterable reservation list.
- ADM-04: Arrivals and departures overview.
- ADM-05: Occupancy statistics, appropriate to unit and period.
- ADM-06: Revenue reports with currencies separated unless explicit conversion is implemented.
- ADM-07: CSV export of reservations.
- ADM-08: WordPress roles/capabilities and location-specific access.
- ADM-09: Internal reservation notes.
- ADM-10: Reservation change history.
- ADM-11: Manage inquiries/applications, long-term rent schedules, notice periods and outstanding balances.
- ADM-12: Single-property quick setup; no compulsory hotel-only fields.

## 9. Communication
- COM-01: Automatic booking confirmation email.
- COM-02: Accommodation-manager notifications.
- COM-03: Cancellation and modification confirmation emails.
- COM-04: Payment confirmation emails.
- COM-05: Configurable pre-arrival reminders.
- COM-06: Editable multilingual email templates.
- COM-07: WordPress email delivery, SMTP compatible.
- COM-08: Optional YT News integration with separate newsletter consent.
- COM-09: Suitable request/application, approval, rejection, renewal and payment-due notifications.

## 10. YOOtheme Pro and ecosystem
- YOO-01: Dedicated YT Booking builder element collection.
- YOO-02: Native dynamic content sources for locations and accommodation.
- YOO-03: Customizable location and accommodation detail pages with the visual builder.
- YOO-04: Inherit theme colors, fonts, buttons and forms by default.
- YOO-05: Explicit styling overrides through YOOtheme controls.
- YOO-06: YOOtheme templates compatible.
- YOO-07: Optional YT Forms integration for additional guest/application data; booking validation remains authoritative in YT Booking.
- YOO-08: No modifications to YOOtheme core files.
- YOO-09: Intended elements include search, result/accommodation grid, availability calendar, booking form, price, location grid, filters and confirmation; detailed contracts to be designed.
- YOO-10: The full core booking and rental workflow (public search/results/details, availability, booking/inquiry/application, supported payment, confirmation and secure reservation management, plus administration) must work without YOOtheme or other optional plugins through native WordPress rendering. Visual-builder-specific conveniences are not required in fallback mode.
- YOO-11: Provide a dedicated native YOOtheme extension collection including original editable layout and element presets for common booking-site workflows (search, location/accommodation listing and detail, availability, booking/inquiry/application and confirmation).
- YOO-12: Provide presets as optional, theme-inheriting starting points that administrators may edit with normal builder controls; support custom layouts and native dynamic sources without changing booking rules. Do not copy another extension's artwork/layouts or overwrite existing pages.
- YOO-13: Minimum supported YOOtheme Pro version for native integration is 5.0.60; absence or an older/incompatible version disables only the YOOtheme adapter, exposes a useful diagnostic and leaves core and WordPress fallback operational.

## 11. Internationalization
- INT-01: Global defaults with location/accounting-appropriate currencies, time zones and optional per-location payment methods/instructions.
- INT-02: Location-specific policies, taxes and applicable fee configuration.
- INT-03: Translatable accommodation and location descriptions, booking fields, email templates and administrative UI; preserve stable non-language inventory identity.
- INT-04: International address, phone, date, number and currency formats; no country-specific required fields by default.
- INT-05: Explicit currency labelling; no silent conversion or cross-currency totals.
- INT-06: User-visible and stored date/time semantics must account for property-local calendar days and time zones.
- INT-07: Initial UI translations: English, Dutch, German, French, Spanish and Portuguese.

## 12. Security, privacy, technical and operations
- TEC-01: Authoritative server-side validation of availability, quote, policy and booking inputs.
- TEC-02: Authorization and automated abuse protection; no exposure of private reservation or application information in public content.
- TEC-03: Personal-data export and erasure facilities.
- TEC-04: Configurable retention, with records requiring preservation handled according to configured policy.
- TEC-05: Data integrity during installation and upgrades; intentional data removal only.
- TEC-06: Compatibility with typical WordPress hosting; no mandatory worker, command line or premium infrastructure.
- TEC-07: Indexed availability queries, bounded search/reporting and appropriate cache invalidation; no artificial licensing caps.
- TEC-08: Documented extension contracts.
- TEC-09: Diagnostics and troubleshooting, without revealing sensitive data.
- TEC-10: Initial translation coverage as INT-07.
- TEC-11: Test concurrency, calendar boundaries, lifecycle/availability, payment idempotency, privacy, authorization and integration compatibility.
- TEC-12: Support backup/restore and migration of all plugin data and associated WordPress content.
- TEC-13: Minimum target WordPress version is 7.2; unsupported earlier versions must fail safely without disrupting WordPress. Support newer versions only as qualified.
- TEC-14: Proposed minimum PHP version is 8.3 (user's preferred floor); validate before release. No claim of compatibility until actual WordPress/PHP/database/YOOtheme combinations have passed qualification.

## 13. Release scope and architecture decisions

The product is not a marketplace, channel manager, full property management or accounting system. Exclude customer accounts, reviews, loyalty, housekeeping, dynamic demand pricing, commissions, dedicated mobile apps and direct booking-platform APIs from v1 unless separately approved. Extensibility does not mean building these now.

The agreed direction includes all four booking modes and both short- and long-term rental models. The following architecture/release choices were taken forward at the AR-01 approval gate. Provider/calendar implementation remains subject to qualification; scope changes require a recorded decision:
- D01: Support multi-unit reservations at one location in one currency; searches may span locations. Cross-location/mixed-currency checkout deferred.
- D02: Provider-neutral payment system, offline methods first, Stripe and Mollie as proposed optional v1 adapters subject to integration qualification and final provider approval. Recurring schedules required; automated recurring collection not required without a separate approved scope.
- D03: iCalendar unit-based import/export proposed for v1 if approved; eventual consistency only, not a guarantee against external platform conflicts. Direct channel APIs deferred.
- D04: Minimum targets are WordPress 7.2 and PHP 8.3 (proposed), with YOOtheme Pro 5.0.60 minimum for the optional adapter. Exact qualified combinations, upper test versions, database matrix and measured scale targets remain qualification outputs; no unbounded performance promise.

## 14. Reference acceptance scenarios

1. One holiday home, a simple nightly rate, pay on arrival, a date search and confirmed booking; no advanced setup.
2. Campsite, interchangeable pitches plus individual cabins, two-unit reservation and maintenance closure; concurrent competing bookings do not oversell.
3. International owner, multiple locations/time zones/currencies, holiday units and furnished apartments; one search can display options without misleading mixed-currency totals.
4. Monthly long-term rental application, manual approval, fixed or open-ended occupancy, deposit and installment schedule; extension/notice release dates cannot cause conflicting occupancy.
5. Native YOOtheme layout and optional integration absent/present, preserving booking rules and styling by default.
6. Existing reservations, rates and terms survive edits, upgrades, retries, cancellation and retention operations.

Architecture decisions in AR-01; detailed acceptance tests and traceability will follow in design and implementation plans.
