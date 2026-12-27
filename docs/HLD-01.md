# HLD-01 — High-level design

Version: 1.1 | Date: 2026-12-27 | Status: approved high-level direction; standalone/preset/version clarification
Project: YT Booking | Baselines: REQ-01 v0.3, AR-01 v1.1
Scope: logical components, ownership, top-level contracts, workflows and verification strategy. Detailed schema, exact PHP classes/API paths, migrations, UI specifications and code are deliberately deferred.

## H01 — Product boundary and deployment

One independently installable GPLv3 WordPress plugin, one WordPress site as business/installation boundary; supports one owner with one property or many worldwide locations. WordPress supplies authentication, content/media, mail and extension hosting; YT Booking supplies transactional inventory, rental and payment logic. No WooCommerce or other YT plugin dependency; YOOtheme supplies optional native visual integration (elements, dynamic sources and original editable presets) with a full functional WordPress fallback. Native YOOtheme components never replace the theme's existing elements. WordPress 7.2 is the minimum target; PHP 8.3 is the proposed minimum runtime. The optional adapter requires YOOtheme Pro 5.0.60 or later, subject to tested compatibility.

Use a modular PHP monolith with transaction-capable database persistence and background jobs triggered by WordPress scheduling or opportunistically; optional real host cron improves timing but is not required for inventory correctness. Do not require distributed services, separately hosted workers, a CLI, or paid infrastructure. Exact supported release matrix and representative capacity targets remain D04 qualification work. No artificial capacity/license limits.

HLD is not a legal/accounting product. Store configured rental policies and financial records, not legal determinations or a complete accounting ledger. Do not implement channel-manager APIs, marketplace, customer accounts, loyalty, housekeeping, automated demand pricing or automated recurring debit mandates in v1.

## H02 — Component responsibilities and interfaces

Applications coordinate domain services. Inbound WordPress REST/action/shortcode/builder/admin adapters call application contracts; outbound database, email, payment and calendar adapters implement ports. No UI or other plugin may directly read or write private records or bypass use cases. Domain services do not depend on YOOtheme, provider implementations, or WordPress UI. Dependencies point inward; synchronous reads/commands within one installation and durable events for external side effects.

| Module | Owns / responsibilities | Logical contracts (names illustrative) |
| --- | --- | --- |
| Bootstrap & Platform | Activation, schema version, feature availability, dependency detection, transaction/job infrastructure | Preflight, SchemaUpgrade, Diagnostics, Transaction, JobRunner |
| Catalog & Configuration | Locations, offerings, physical units, settings, amenities, policy version, content mapping | GetCatalog, ListLocations, SaveLocation, SaveOffering, SaveUnit, ResolveSettings |
| Availability | Authoritative intervals, expiring holds, inventory blocks, external busy constraints, eligible stock/quantity | FindAvailability, CheckAvailability, HoldUnits, AllocateUnits, AmendAllocation, ReleaseAllocation, BlockUnit, ImportBusyInterval |
| Pricing & Policies | Applicable rate/rental/fee rules, validation, pure quote and accepted snapshot | CalculateQuote, ValidateQuote, SnapshotQuote, ResolveBookingPolicy |
| Reservations & Rentals | Guest contact, requests/applications, reservations, status transitions, terms acceptance, extension, notice, stay | SubmitInquiry, SubmitApplication, BeginBooking, ApproveRequest, ConfirmReservation, AmendReservation, RecordNotice, MoveIn, MoveOut, Cancel |
| Payments | Obligations/schedules, deposits, refunds, manual settlement, provider event and reconciliation | CreateObligations, RecordSettlement, StartCheckout, IngestProviderEvent, Reconcile, RecordRefund |
| Communication & Jobs | Durable outbox, localized templates, reminders, job health and retries | PublishEvent, Enqueue, DeliverNotification, ScheduleReminder, RetryJob |
| Reporting & Admin | Location-scoped query/read models, occupancy, revenue/collections, exports, dashboard | QueryReservations, QueryCalendar, QueryOccupancy, QueryMoney, ExportRecords |
| Security & Privacy | Capability and location scopes, guest access grants, abuse protection, audit, retention, export/erasure | AuthorizeAction, VerifyGuestGrant, RateLimit, RecordAudit, ExportPersonalData, ApplyRetention |
| Integration Adapters | Native YOOtheme, WP fallback, optional YT Forms/News, mail, payment and iCal | CatalogRead, SearchRead, BookingAction, ExtendGuestFields, NewsletterConsent, PaymentProvider, CalendarProvider |

Public and administrative queries return minimal role-appropriate projections. Commands accept validated inputs, actor/source context, scoped resource IDs, and an idempotency key for retriable mutations (with version/expected state for conflicting edits). Expected business outcomes are explicit: invalid input, unauthorized/not found, stale quote/state, unavailable, expired hold, payment unresolved, success; unexpected errors fail safely with redacted references. No claim that actual HTTP routes, class names or final signatures are frozen by HLD.

## H03 — Domain and data ownership

| Record | Relationships and identity | Ownership / visibility |
| --- | --- | --- |
| Location | Stable ID; optional localized WordPress content; timezone, currency, policy defaults | Catalog, public safe description only |
| Offering | Stable ID; belongs to one location; accommodation type, capacity, rental rules, mode, rates and presentation | Catalog; safe public projection |
| Unit | Stable physical bookable resource, belongs to one offering; active/sellable status | Catalog; internal identity unless explicitly published |
| Content mapping | Stable business ID to localized WP content/media IDs; multiple languages map to same unit/stock | Catalog + WordPress; publication controlled by WordPress |
| Availability interval | Unit ID, [arrival, departure) or explicitly open end, origin and allocation/hold state | Availability; private; public availability only |
| Inquiry/application | ID, relevant offering/location, contact, requested period, requirements, review state | Rentals; private, no allocation by default |
| Reservation | Reference + internal ID, one location/currency, guest, source/language, status, accepted policy/quote; one or more unit lines | Rentals; private; customer sees scoped reference |
| Allocation line | Reservation/hold/block import reference, real unit, local date interval, exclusivity | Availability; linked to reservation; no manual bypass |
| Rate/policy | Effective rule/version attached to global, location or offering scope | Pricing/catalog; price snapshot immutable at commitment |
| Quote snapshot | Currency, line entries, discounts, fees/taxes, due schedule, accepted terms and effective parameters | Pricing; private after commitment |
| Charges/obligations | Due date/period, amount, kind (rent/extra/deposit etc.), currency, status | Payments; private |
| Payment/refund event | Provider/event identity or manual operation ID, settlement linked to obligations, amount/currency, reconciliation state | Payments; private |
| Audit/outbox/job | Actor/source/resource, state change or effect reference, timestamps, attempts; no unnecessary PII | Security/Jobs; restricted |
| Calendar connection/event | Unit-bound feed identity/UID mapping, last success, busy intervals, stale/conflict states | Calendar adapter + Availability; minimal personal data |

One location has one or more offerings; one offering has one or many physical units. A simple setup generates location + offering + unit together. A pooled booking is sold by offering and assigned real compatible units internally; one physical unit must be available throughout its line's stay unless an explicitly authorized future relocation feature is added (out of scope). Publishing new translated content must not duplicate inventory. Historical reservations remain linked after catalog deactivation. No private customer, payment or application records as public posts, and no sensitive data in public dynamic sources or search cache.

Data ownership: native WP content is presentation authority; catalog IDs/settings are business authority; availability is allocation authority; accepted quote and terms are commitment authority; payment obligations and settled events are financial tracking authority. Derived query/reporting data is never authority. Multi-unit checkout D01: one location/currency and one transaction; all-locations browsing remains allowed.

## H04 — Configuration and user experience

Global defaults → location override → offering override (only relevant fields). Explicit override and inherit are distinct; empty values are not silently treated as override or inheritance. Real-unit attributes and blocks are unit-specific; a group of units marketed as identical must meet its offering capacity/amenity commitments. Validate changes; do not retroactively alter agreed terms, currency or date semantics. Changing property timezone or currency with existing commitments requires a controlled migration or restriction, not reinterpretation.

Quick setup: single-property or multiple-location path; essential fields only (property name/type, locale/currency/timezone confirmation, capacity, rental period and base rate, booking mode, contact/payment instructions, basic policy). Generate default unit and usable booking pages. Proposed safe default: request to book and offline payment; administrator may enable instant confirmation and other modes explicitly. No compulsory room size, bed type, hotel tax, multiple currencies or providers. Default choices must be visible and editable.

Expanded settings: equivalent-unit quantities, amenities, multiple locations, period/rate rules, deposits, extras, restriction policies, staff roles/location scopes, notification templates, payment adapters, calendar subscriptions, long-term schedules and notice periods. Relevant options appear only when enabled. Location currency and timezone are explicit; do not guess from language. Use accommodation-neutral terminology; localized labels such as pitches, suites, move-in/move-out where selected. UI design and accessibility interaction details in DD.

## H05 — Availability, search and concurrent commitment

Inventory uses real unit-local half-open dates [start, end), with end = explicitly open when approved. UTC instants apply to hold expiry, events and audit. Every conflict checks the same unit and overlapping date intervals; check-in/out same date turnover permitted if policies allow. Open-ended occupancy prevents a future conflicting allocation until a valid effective end is committed. No per-night dense records or infinite date materialization. Search is date-windowed, indexed, paginated, returns eligible quantity and advisory prices. For open-ended requests, clearly indicate whether future confirmed/blocked allocation prevents open-ended eligibility. Guests choose offering quantity and guest distribution subject to capacity; allocate distinct units for full periods.

Mutation protocol:
1. Authorize actor/source, validate dates, guest capacity, restrictions, settings, price/terms and requested units.
2. Start transaction and acquire affected inventory scope locks in stable order. Use current locking reads, including all related constraints and hold deadlines.
3. Choose/revalidate compatible units for each line; existing reservations, active holds, maintenance, imported busy intervals count according to explicit policies. Expired holds never block, even if the cleanup job has not executed.
4. If any line conflicts or terms are stale, roll back; return relevant failure and re-search/requote. Else persist all allocation changes, reservation/quote snapshot and outbox events within boundary.
5. Commit; only then initiate side effects. Retry transient concurrency failures finitely with idempotency protection, never compensate an unknown commit by issuing blind duplicate reservations.

Staff changes, approval, extension, release, cancellation, manual blocks and imported calendars obey same checks. Amendments lock original and target scopes, exclude only allocation being replaced, and retain it untouched on rejection. Unit deactivation prevents new allocations but cannot erase existing commitments. Search caches are invalidated after successful relevant mutation; stale cache cannot authorize a commitment. Define practical lock granularity and transaction isolation in DD; test independent concurrent sessions including multi-unit partial failures, expiry race, extension, approval and sync collisions before accepting the POC.

## H06 — Booking and rental lifecycle

Four offering-specific entry modes share H05 availability rules but differ in when stock is allocated:

| Mode | Initial outcome | Inventory effect | Completion |
| --- | --- | --- | --- |
| Inquiry only | Inquiry submitted | None | Respond/close; create booking separately through authorized command |
| Request to book | Await review | None by default or explicit bounded hold | Staff approves after fresh checks; rejects/expires otherwise |
| Rental application | Application awaiting decision | None by default | Review, communicate terms, accept agreement, recheck/commit |
| Instant booking | Validated checkout or immediate booking | Bounded hold only when needed for payment/checkout; else allocate directly | Confirm when prerequisites met; expired/failed checkout releases hold |

Request and application states: submitted → under review → approved/converted or rejected/withdrawn/expired. Approval alone does not allocate stock; the conversion command validates and commits a reservation atomically, with guest acceptance if configured. Application and inquiry data collection must be minimized.

Reservation states: pending (e.g. bounded hold/review not yet committed), confirmed (allocation committed), checked in/moved in, completed, cancelled, expired, no-show. State transitions validated server-side; allocation effects explicit. An unexpired checkout hold is temporary; expiry/cancel releases only affected temporary allocations. Confirmed cancellation or no-show releases dates only under authorized explicit policy/command. Checked-in occupancy cannot be released by a generic cancel or expired payment callback; use authorized departure/termination/amendment with effective date. Completed/cancelled states do not delete historical records. Pending payment status is separate from confirmed/occupied status and does not directly erase a valid long-term allocation.

Long-term: fixed or open-ended agreement, local start/end, rate period (weekly/monthly/annual fixed term), monthly anchor, due schedule, terms version, refundable deposit, notice period and effective end. For a finite lease establish due schedule through agreed end; for open-ended lease generate finite due horizon and extend idempotently as time progresses. Record renewal/extension, notice and end on same booking/inventory model; no automatic termination merely because a bill is overdue. No more leases are allocated after confirmed end if conflict exists. Payment processing and locale-specific rental language remain separate.

### Representative guest journeys
- Holiday home: dates/guests → availability → quote/terms → guest details → offline payment or checkout hold → confirmation → secure reference/email.
- Campsite: dates + group → quantity/party distribution → available pitches/cabins → atomic multi-unit quote → commitment or all fail.
- Rental apartment: browse available or future opening → requested start/period → application → staff review/terms → acceptance → allocation + deposit/periodic schedule → move-in → renewal/notice/move-out.
- Manager offline: choose location/unit/dates → quote or authorized manual agreed rate → allocate + record source/payment instruction → notification and audit; same conflict checks.

## H07 — Pricing, policies and money

Quote contract accepts location, offering and candidate lines, interval/period, occupancy/distribution, eligible extras, rate/policy versions and date of quote. Returns currency, per-line/rate breakdown, discounts, services, taxes and fees, booking amount, required upfront payment, refundable security-deposit amount, payment schedule and accepted terms identifier/expiry. An open-ended rental has recurring amount, initial charges and schedule rather than a fictional full-term total.

Use deterministic rate applicability, precedence, rounding, eligibility and quote validation at commitment; DD specifies the precedence for nightly/weekend/season/date rules, weekly/monthly, end-of-month anniversaries, partial months, taxes, extras and discount composition. Unchanged accepted snapshot remains valid after rate edits; if an uncommitted quote changes, request reacceptance before creating commitment. Store exact decimal-safe currency amounts; no binary-float money. Keep deposit/security liability and advance rent distinct. Tax and fee setup configurable with inclusive/exclusive display rules; no automatic universal legal/tax claims. Single-location cart currency fixed. Multi-currency overview/report grouped by each currency; price filters/sort only within a comparable currency, or explicitly indicate grouping rather than false comparisons. No FX conversion in v1.

## H08 — Payments and external provider boundaries

Core pays on arrival, offline bank transfer and manual records independently of adapters. Payments module tracks obligations (rent, extras, fees, refundable security deposit), payments/refunds and their allocation against obligations with immutable history, partial payments and outstanding amounts. Distinguish amount due, received, refunded, and reservation status; manager must not equate an inquiry or pending reservation to revenue. Refund and cancellation policies captured; no automatic promise of payment provider execution until verified.

Optional provider-neutral interface: capabilities/configuration for location/currency, start hosted checkout with stable intent/request ID, verify inbound event authenticity, query/reconcile transaction outcome, request/refund and report provider event. No card details stored. Do not call provider within inventory locks. Payment flow: create bounded hold + payment intent/obligations and commit → request checkout → verify signed callback and deduplicate event → revalidate intent, amount/currency and current hold/booking → conditional confirmation or explicit reconciliation case. If payment arrives after expiry/conflict, record verified financial event, preserve conflict freedom, alert authorized staff and support refund/reconciliation. Do not silently confirm, or claim a refund succeeded because requested. Duplicate/reordered callbacks safe. Pending external operations recover without duplicate collection; provider-specific side effects use idempotency when supported and reconciliation otherwise.

D02: Stripe and Mollie optional target adapters, supplied only after official-contract qualification and sandbox testing, no compulsory account. Payment schedules/reminders for long rentals in scope; automated recurring charge mandates and accounting integrations deferred. Credentials restricted, never exposed in frontend, source repository, logs or exported personal data.

## H09 — WordPress and native YOOtheme integration

Catalog publication/location and offering content use WP records and media with stable mapped IDs, SEO-friendly pages, localization. Admin menu/dashboard, calendar, reservations, applications, locations/offerings, rate/policy settings and diagnostics call application contracts. Layout visual freedom through theme and builder. Proposed native elements:
| Element | Purpose / application boundary |
| --- | --- |
| Booking Search | Select location/date/period/guest count; create search context |
| Accommodation Grid | Read eligible catalog/search projection; listings/cards |
| Availability Calendar | Read windowed availability; no private guest details |
| Booking Form | Collect mode-specific inputs, validate quote, issue booking command |
| Accommodation Price | Read eligible quote/rate display in explicit currency |
| Location Grid | Read public locations and descriptions |
| Booking Filters | Refine shared search context; compare prices only when currency comparable |
| Booking Confirmation | Scoped verified confirmation/ref; not a public repository of bookings |

Dynamic sources: safe translated location/offering fields, images/amenities, capacity, appropriate rate display and page links; exclude raw unit lock/guest records. Separate public query and command endpoints; CSRF/session or nonce where applicable, signed/expiring guest grants, versioned parameter and error contracts, accessibility. Implement a complete core WordPress fallback: search/results/details, availability, booking/inquiry/application, eligible payment, confirmation and secure reservation management; administration is independent of the builder. Do not require YOOtheme or an alternative form builder for core functionality. Inherit current theme colors, typography, buttons, inputs; explicit design overrides within builder. No YOOtheme core patches. Determine concrete documented supported APIs, routes, rendering and builder lifecycle in DD/platform qualification. YT Forms optional additional field schema/consented data mapping; final YT Booking validation authoritative. YT News optional separate positive subscription consent; no booking-dependent newsletter signup. Both integrations fail safely when absent.

Native YOOtheme preset collection (original editable starting layouts, not copies of other extensions), detailed in DD-08: search/landing section; accommodation and location listing grids; accommodation detail template with images, amenities, capacity, price and calendar; booking panel or full booking/rental application flow; and confirmation layout. Where supported by qualified YOOtheme extension points, include element configurations and page/layout presets with dynamic bindings. Admin chooses/imports presets intentionally and edits them in the normal visual builder; theme styling inherited, no hardcoded colors or forced layouts, no overwriting existing content. Presets must use the same authoritative booking commands and read sources as manually composed elements. Verify behavior at 5.0.60 and selected newer versions, including absence/older version. No current claim that a specific preset registration API is supported until checked in DD-08.

## H10 — Administration, reporting, localization and communication

Roles: installation administrator manages system/global settings and role mappings; authorized location manager operates assigned locations and configured capabilities; reservations/finance roles may be further restricted; guests can only access their own reference via secure grant. Every query, export and mutation applies scope server-side; do not rely on selected dashboard filter. Detailed capability matrix in DD.

Dashboard: reservation list, search/status/location filters, arrivals/departures/move-ins and outs, pending applications/holds, calendar by unit/offering/location with bounded date window, occupancy and due/paid/refunded grouped by currency. Occupancy means allocated available unit-days within selected finite report range; maintenance and other non-sellable units must have separately defined denominator policy. Revenue reporting distinguishes booked, due, collected and refunded; deposits separately. CSV filtered/restricted, no credential data, protect spreadsheet-formula injection and handle international encoding. Audit authorized sensitive changes; minimize personal data.

Localization: WP locale/gettext for UI (EN/NL/DE/FR/ES/PT initial); site and guest language independent of location timezone/currency. Stable business IDs map translated public copy, descriptions, terms/template variants; fallback language explicit; use location-local dates and configured currency with guest locale formatting. International addresses, contacts and optional facilities fields. Never use translation to determine stock or tax. Store communication language on reservation; retain accepted terms version and locale. Email templates editable, mode-specific, friendly, no confidential application details by email unless needed. Events create durable outbox entries after state change within transaction; send asynchronously via WordPress, retries/dedup and diagnostic health; failed delivery cannot undo valid booking. Reminders for arrival and rent due; optional consent integration separate.

## H11 — Security, privacy, interoperability and operational reliability

- Apply role/capability and location authorization to all staff operations, object-level checks, public input validation and output escaping, authenticated provider callbacks, rate limiting/abuse protection, scoped nonenumerable guest references with secure purpose-bound expiring/revocable tokens. Use hashes for guest access secrets; no personal data in URL/query or public search.
- Minimize guest/application data, configure retention with export and erasure (respect documented preservation requirements); design PII redaction and backup/erasure tradeoffs in DD. Application fields explicit and optional when not needed; logs avoid email/payment secrets.
- Protect transactions with required storage capabilities, schema preflight, versioned migrations, rollback/forward recovery notes, deactivation retains data, uninstall removal explicit. WordPress content and transactional store backup together; recovery verification and restore diagnostic. Detect optional integration compatibility without breaking core. Bounded background jobs, lease/claim/dedupe, retry strategy and visible failures; expiry correctness computed from timestamps, not reliant on jobs.
- D03 iCalendar: unit-scoped configurable inbound/outbound mapping, minimal busy date intervals, private revocable export URL, stable UIDs, safe bounded fetch/parse with SSRF protections and recurrence policy; import updates/event removals atomically revalidate; overlapping confirmed local allocation retained and conflict surfaced. Export intended confirmed occupancy/explicit blocks (not guest identity); precise export coverage, closure and hold semantics DD. Failed/stale feed visible; external eventual consistency and no instantaneous oversell guarantee across providers. No direct OTA APIs.
- D04 platform qualification: WordPress 7.2 minimum and proposed PHP 8.3 minimum; native YOOtheme adapter requires Pro 5.0.60 or later. Verify supported combinations, documented APIs and environment capability; target regular shared host. Scale by indexed intervals, actual unit rows, bounded/paged queries, short transactions, diagnostic duration/error measures, not fixed artificial inventory cap. Benchmark one-home, grouped campsite, and global property portfolio including multi-year/open-ended rentals. Measure query latency, lock contention, memory, data growth and job throughput; set acceptance targets on reference environment before implementation/qualification plan. No benchmarks or compatibility evidence yet.

## H12 — Verification, traceability and next gates

| Requirement range | High-level realization | Proof obligations for DD/qualification |
| --- | --- | --- |
| GEN-01..11 | H01–H04, H09–H11 | Single-home install, no paid dependency, accessibility, six locales, no cap |
| LOC-01..10 | H03–H05, H09 | Single/group stock, deactivation, mapping, inheritance, international location |
| VIS-01..12 | H04–H07, H09–H10 | search cross locations, filters, eligible stock, quote/guest access, multi-unit |
| RES-01..14 | H05–H06, H08, H11 | two-session race, atomic rollback, lifecycle, manual/import blocking, expiry |
| RNT-01..12 | H04–H07, H08, H10 | weekly/monthly/annual terms, open end, partial/month boundary, notice/extension, deposits |
| PRI-01..10 | H07–H08, H10 | precedence, fees, tax, discount, extras, money precision, rate edit |
| PAY-01..09 | H07–H08, H11 | offline flow, installments, duplicate/late callback, refund, no card storage |
| ADM-01..12 | H04, H06, H09–H11 | calendar, filtered role access, CSV, reports, change audit, one-home setup |
| COM-01..09 | H06, H08–H11 | template locale, outbox retries, reminders, optional consent, no duplicate notices |
| YOO-01..13 | H01, H02, H09–H10 | native elements/sources/presets, theme defaults, no core modification, full fallback, adapter version gate |
| INT-01..07 | H03–H04, H05, H07, H10–H11 | multiple currencies, timezone/DST, locales, translations, addresses |
| TEC-01..14 | H01–H03, H05–H12 | authorization, retry, migration/backup, jobs, privacy, transaction storage, scale, version target/qualification |

Test stages: design reviews and contract tests; small POC to prove install/schema, atomic booking and financial lifecycle; automated domain/integration/concurrency and targeted regression tests; YOOtheme/WordPress staging manual verification; qualified optional provider/iCal tests; release candidate acceptance and measured scale profile. Exact tests, thresholds, supported versions, fixtures and implementation schedule belong in IP/DD, not yet claimed complete.

Recommended detailed-design split (individually reviewable):
- DD-01 Platform, persistence model, migrations and capabilities.
- DD-02 Catalog, settings inheritance, content/translation mapping and onboarding.
- DD-03 Inventory, time semantics, concurrency, holds and search.
- DD-04 Booking/rental/application states, terms, notice and extensions.
- DD-05 Pricing rules, period calculations, quote and currency.
- DD-06 Payment records/schedules, offline methods and provider contract.
- DD-07 WP administration, reporting, roles, privacy and audit.
- DD-08 Public UI, native YOOtheme elements/dynamic sources/layout and element presets, full WordPress fallback and optional YT Forms/News.
- DD-09 Communication, jobs, iCal and diagnostics.
- DD-10 Integrated review, platform qualification requirements, interface/traceability checks.

The user's instruction to continue following the HLD-01 approval request is recorded as approval to progress to DD-01. H01–H12 and the DD-01..10 package split are accepted as design direction; specific details remain subject to the corresponding detailed-design review. Exact design of REST endpoints, names, table schemas, lock granularity, month proration, default/cancellation policies, provider configuration, supported matrix and design decisions above remain open until their specific DD approval. At this approval gate, no code has been written or compatibility/scale tests performed.
