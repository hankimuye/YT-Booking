# TRACE-01 — Requirements-to-design-and-proof register

Version: 1.0 | Date: 2026-12-28 | Status: approved with DD-10; design traceability only
Source: [REQ-01 v0.3](REQ-01.md); DD-01..10 v1.0 including approved DD-10 integrated resolutions. One row per requirement ID; 133 unique IDs, no missing or extra IDs verified mechanically against REQ-01. Design mapping only, NOT test results or implementation coverage. All proof obligations unexecuted. DD-07 case numbers refer to its numbered section 9; DD-09 COM-xx labelled “test” to distinguish from requirement IDs. INTG-xx defined in DD-10 I07. IP-01 and TEST-01 assign unique machine proof IDs, fixtures and planned automated/manual evidence; actual version/host and disposition recorded at execution. Do not interpret row count as runtime support or release approval.

| Requirement | Requirement text (from REQ-01) | Owning design(s) | Planned proof |
| --- | --- | --- | --- |
| GEN-01 | Standalone WordPress plugin. | DD-01 P02/P03; DD-08 §§1–4 | PLAT-01/02; PUB-01, PUB-13 |
| GEN-02 | Native YOOtheme Pro integration. | DD-08 §5 | PUB-09/10/12/13 |
| GEN-03 | Free, open source under GPLv3. | DD-01 P02; DD-10 I08 | INTG-01 license/package inspection |
| GEN-04 | No programming knowledge required for routine administration or configuration. | DD-02 C07; DD-07 §1; DD-08 §§2–4 | CAT-01/12; DD-07 case 1; PUB-01 |
| GEN-05 | Responsive, accessible, mobile-friendly interface. | DD-07 §1; DD-08 §6 | PUB-08/16; DD-07 case 2 |
| GEN-06 | Multilingual by design. | DD-02 C03; DD-08 §6; DD-09 §4 | CAT-07; PUB-16; COM-02 |
| GEN-07 | No mandatory paid services, subscriptions or external booking platforms. | DD-01 P02/P03; DD-08 §§1–4 | PLAT-01/02; PUB-01, PUB-13 |
| GEN-08 | No WooCommerce dependency. | DD-01 P02/P03; DD-08 §§1–4 | PLAT-01/02; PUB-01, PUB-13 |
| GEN-09 | One edition, no feature paywalls or arbitrary limits on locations, units or reservations. | DD-01 P02/P04; DD-03 A09/A10; DD-09 §3 | AVL-16; PUB-18; OPS-03; INTG-12 |
| GEN-10 | Progressive disclosure and a simple setup path for one property; advanced features disabled or hidden unless relevant. | DD-02 C07; DD-07 §1; DD-08 §§2–4 | CAT-01/12; DD-07 case 1; PUB-01 |
| GEN-11 | General-purpose, accommodation-neutral vocabulary; support rooms, apartments, suites, homes, cabins, villas, camping pitches and additional administrator-defined types. | DD-02 C02/C04/C07; DD-08 §2 | CAT-01/02/04/05; PUB-02/04 |
| LOC-01 | Multiple locations; a single-location site works without needless manual setup. | DD-02 C02/C07 | CAT-01/02/03/12 |
| LOC-02 | Location-specific address, description, photographs, facilities, time zone and contact details. | DD-02 C03/C04; DD-08 §2 | CAT-03/07; PUB-17; INTG-02 media/contact/visibility |
| LOC-03 | Configurable accommodation types without artificial type limits. | DD-02 C04/C06; DD-08 §2 | CAT-04/05; INTG-02 type/amenity/dimensions |
| LOC-04 | Individually bookable units and groups of equivalent units of a type; maintain real inventory. | DD-03 A04–A06 | CAT-02; AVL-04/05/06 |
| LOC-05 | Configurable guest capacity including adults and children. | DD-02 C04; DD-03 A06 | CAT-04; AVL-04; PRI-T05 |
| LOC-06 | Configurable amenities, bed types and accommodation dimensions, optional where irrelevant. | DD-02 C04/C06; DD-08 §2 | CAT-04/05; INTG-02 type/amenity/dimensions |
| LOC-07 | Galleries through WordPress Media Library. | DD-02 C03/C04; DD-08 §2 | CAT-03/07; PUB-17; INTG-02 media/contact/visibility |
| LOC-08 | Temporarily deactivate locations or individual units without deleting reservation history. | DD-02 C06; DD-03 A05 | CAT-09/14; AVL-11 |
| LOC-09 | Global defaults with relevant location and accommodation overrides. | DD-02 C05; DD-05 F03 | CAT-06/10; PRI-T02/14 |
| LOC-10 | A location may contain one or more accommodations; a standalone home may be one location and one unit. | DD-02 C02/C07 | CAT-01/02/03/12 |
| VIS-01 | Search by location, arrival, departure and guests; appropriate period input for long rentals. | DD-03 A02/A09; DD-08 §2.1 | AVL-03/15; PUB-03 |
| VIS-02 | Search all locations simultaneously. | DD-03 A02/A09; DD-08 §2.1 | AVL-03/15; PUB-03 |
| VIS-03 | Return eligible available accommodation; open-ended requests need suitable availability semantics. | DD-03 A03/A06/A09 | AVL-02/04/15; PUB-05 |
| VIS-04 | Filter by accommodation type, price, capacity and facilities. | DD-03 A09; DD-05 F07; DD-08 §2.1 | AVL-15; PRI-T10; PUB-03; INTG-03 filter/sort |
| VIS-05 | Sort by price where comparable and other relevant criteria. | DD-03 A09; DD-05 F07; DD-08 §2.1 | AVL-15; PRI-T10; PUB-03; INTG-03 filter/sort |
| VIS-06 | Accommodation descriptions and photographs. | DD-02 C03; DD-08 §2.2 | CAT-07; PUB-17; INTG-02 image/details |
| VIS-07 | Availability calendars. | DD-03 A09; DD-08 §2.2 | AVL-15; PUB-08/09 |
| VIS-08 | Show complete quoted price, fees, payment schedule and relevant terms before commitment; open-ended rentals display recurring amount and initial amounts instead of a fictional total. | DD-05 F04–F07; DD-06 M03; DD-08 §2.4 | PRI-T11/12/13; PAY-T02/04; PUB-06 |
| VIS-09 | Guest reservations without mandatory account creation. | DD-04 B08; DD-07 §3; DD-08 §§2.6/3.3; DD-09 §4.3 | RSV-10/16; DD-07 cases 7/8; PUB-07; COM-04 |
| VIS-10 | Secure guest links to review or cancel reservations, subject to applicable policy. | DD-04 B08; DD-07 §3; DD-08 §§2.6/3.3; DD-09 §4.3 | RSV-10/16; DD-07 cases 7/8; PUB-07; COM-04 |
| VIS-11 | Support selection of multiple units in one reservation where enabled. | DD-03 A06; DD-04 B02; DD-08 §2.3 | AVL-06; RSV-08; PUB-02 |
| VIS-12 | Present only relevant booking actions, fields and terminology for the chosen mode. | DD-04 B02/B09; DD-08 §2.3 | RSV-01; PUB-04 |
| RES-01 | Current authoritative availability calculation. | DD-03 A03–A06 | AVL-01/04/05/06/07/11/14/15; PAY-T16 |
| RES-02 | Prevent overlapping confirmed allocations and conflicting unexpired holds, including concurrent submissions. | DD-03 A03–A06 | AVL-01/04/05/06/07/11/14/15; PAY-T16 |
| RES-03 | Configurable minimum and maximum stays. | DD-02 C05; DD-03 A02/A06 | AVL-03; RSV-12; INTG-03 restrictions |
| RES-04 | Configurable arrival and departure restrictions. | DD-02 C05; DD-03 A02/A06 | AVL-03; RSV-12; INTG-03 restrictions |
| RES-05 | Manual inventory blocks for maintenance/private use. | DD-03 A08 | AVL-13; DD-07 case 2 |
| RES-06 | Administrators can create, modify and cancel reservations; updates must revalidate availability. | DD-04 B04/B08; DD-03 A06 | RSV-09/10/11; AVL-10; DD-07 case 2 |
| RES-07 | Unique reservation references. | DD-04 B04/B07 | RSV-16/17; INTG-04 unique reference/replay |
| RES-08 | Temporary reservation holds with automatic expiry. | DD-03 A07; DD-04 B04 | AVL-08/09; RSV-06; JOB-03 |
| RES-09 | Configurable instant confirmation or approval workflow. | DD-02 C05; DD-04 B02–B05 | RSV-01/03/05/06; PUB-04 |
| RES-10 | Manual reservations for telephone, walk-in and offline bookings. | DD-04 B02; DD-07 §1 | RSV-05; DD-07 case 1; PAY-T01 |
| RES-11 | Support four accommodation-specific modes: instant booking, request to book, rental application, inquiry only. | DD-02 C05; DD-04 B02–B05 | RSV-01/03/05/06; PUB-04 |
| RES-12 | Distinguish inquiry/application from inventory allocation; no hidden double booking on approval. | DD-04 B03 | RSV-02/03/04; PUB-04 |
| RES-13 | Lifecycle supports pending, confirmed, checked in, completed, cancelled, expired and no-show; long-term move-in/move-out terminology as appropriate. | DD-04 B04/B06 | RSV-06/10/11/15; PUB-04 |
| RES-14 | Multi-unit reservation must be allocated consistently or fail without partially confirming units. | DD-03 A06; DD-04 B08 | AVL-06/14; RSV-08/17; PAY-T16 |
| RNT-01 | Rental periods measured in nights, weeks or months. | DD-03 A02; DD-05 F04 | AVL-03; PRI-T03/04; RSV-12 |
| RNT-02 | Accommodation-specific minimum and maximum rental periods; short-, medium- and long-term configurations. | DD-03 A02; DD-05 F04 | AVL-03; PRI-T03/04; RSV-12 |
| RNT-03 | Weekly and monthly rental rates. | DD-05 F03/F04; DD-06 M03 | PRI-T03/04; PAY-T03 |
| RNT-04 | Configurable refundable security deposits, separately identified from advance rent. | DD-05 F06; DD-06 M03 | PRI-T11/17; PAY-T02/06 |
| RNT-05 | Recurring payment schedules and due amounts; distinguish schedule tracking from authorization to automatically charge. | DD-06 M02/M03; DD-09 §5 | PAY-T03/04; COM-05 |
| RNT-06 | Extensions and renewals subject to availability, terms and authorized approval. | DD-04 B06; DD-03 A06; DD-05 F07 | RSV-09/13; PRI-T16; PAY-T19 |
| RNT-07 | Fixed-term and open-ended rentals, including annual terms where configured. | DD-03 A02/A03; DD-04 B06; DD-05 F04 | AVL-02; RSV-12/13; PRI-T12; PAY-T04 |
| RNT-08 | Configurable notice periods; record notice and effective end dates. | DD-04 B06; DD-06 M03 | RSV-14/15; PAY-T19; COM-05 |
| RNT-09 | Reservation inquiries and rental applications. | DD-04 B02/B03; DD-08 §2 | RSV-01/02/03; PUB-04 |
| RNT-10 | Configurable rental terms and conditions with accepted version retained. | DD-04 B05/B07; DD-05 F07 | RSV-04/19; PRI-T13/15 |
| RNT-11 | Explicit period calculation, calendar-month boundaries, partial periods and rounding; no assumption that every month is 30 days. | DD-05 F02/F04/F05 | PRI-T03/04/10; PAY-T03 |
| RNT-12 | No automatic legal determinations; tenancy rules and local policy are configured by the operator. | DD-04 B06; DD-05 F06; DD-06 M03; DD-09 §5 | RSV-14/15; PAY-T06; COM-05; INTG-05 no automated legal action |
| PRI-01 | Standard nightly rates. | DD-05 F03–F05 | PRI-T01 |
| PRI-02 | Seasonal rates. | DD-05 F03 | PRI-T02; INTG-03 date specificity |
| PRI-03 | Weekday and weekend rates. | DD-05 F03 | PRI-T02; INTG-03 date specificity |
| PRI-04 | Specific-date and holiday rates. | DD-05 F03 | PRI-T02; INTG-03 date specificity |
| PRI-05 | Occupancy-based pricing. | DD-05 F05 | PRI-T05 |
| PRI-06 | Configurable discounts, including longer stays. | DD-05 F05 | PRI-T06 |
| PRI-07 | Optional additional services (breakfast, parking, transfers, etc.). | DD-05 F05/F06 | PRI-T07 |
| PRI-08 | Configurable taxes, tourist taxes and fees; clear breakdown. | DD-05 F05/F06 | PRI-T07/08/09; PUB-06 |
| PRI-09 | Configurable currency, including per-location currencies. | DD-02 C05; DD-05 F02; DD-06 M02 | CAT-03/10; PRI-T10; PAY-T22 |
| PRI-10 | Preserve agreed reservation price, currency, fees and terms when rates change. | DD-04 B05; DD-05 F07; DD-06 M02 | PRI-T13/14/15/16; PAY-T19; RSV-19 |
| PAY-01 | Pay on arrival or other agreed offline payment. | DD-06 M03/M04 | PAY-T01; PUB-01; INTG-06 bank instructions |
| PAY-02 | Bank transfer with configurable location-specific instructions. | DD-06 M03/M04 | PAY-T01; PUB-01; INTG-06 bank instructions |
| PAY-03 | Extensible online provider integration, optional. | DD-06 M05–M09 | PAY-T10/11/12/21; INTG-10 provider portability |
| PAY-04 | Configurable advance deposits or full advance payments. | DD-05 F06; DD-06 M03/M04 | PRI-T11; PAY-T02/07 |
| PAY-05 | Payment status independent of reservation status. | DD-06 M02/M07; DD-04 B04 | PAY-T01/05/08/22; PUB-06 |
| PAY-06 | Record manual payments and refunds. | DD-06 M04/M07; DD-07 §2 | PAY-T05/06/14/17 |
| PAY-07 | Never store customer card details. | DD-06 M05/M09; DD-08 §2.5 | PAY-T17; PUB-07 |
| PAY-08 | Record rent installments, refundable security-deposit balances and refunds distinctly; no claim to a full accounting ledger. | DD-06 M02/M03; DD-07 §5 | PAY-T02/03/04/06/14/22 |
| PAY-09 | Confirmation and payment attempts must tolerate retries and duplicate notifications; an uncertain payment is not treated as paid. | DD-06 M07; DD-01 P05; DD-09 §3 | PAY-T08/09/12/16/18/20; JOB-02 |
| ADM-01 | Central dashboard. | DD-02 C07; DD-07 §1 | CAT-01/12; DD-07 case 1 |
| ADM-02 | Daily, weekly and monthly calendar views. | DD-07 §§1/5 | DD-07 cases 2/3; INTG-07 list/calendar views |
| ADM-03 | Searchable/filterable reservation list. | DD-07 §§1/5 | DD-07 cases 2/3; INTG-07 list/calendar views |
| ADM-04 | Arrivals and departures overview. | DD-07 §5; DD-04 B04 | DD-07 cases 2/11 |
| ADM-05 | Occupancy statistics, appropriate to unit and period. | DD-07 §5; DD-03 A09 | DD-07 case 10; INTG-08 occupancy coverage |
| ADM-06 | Revenue reports with currencies separated unless explicit conversion is implemented. | DD-07 §5; DD-06 M02 | DD-07 case 12; PAY-T22 |
| ADM-07 | CSV export of reservations. | DD-07 §6 | DD-07 case 13 |
| ADM-08 | WordPress roles/capabilities and location-specific access. | DD-07 §2 | DD-07 cases 3–5/17; INTG-09 cross-scope |
| ADM-09 | Internal reservation notes. | DD-07 §§1/6; DD-04 B07 | DD-07 case 6; RSV-19 |
| ADM-10 | Reservation change history. | DD-07 §§1/6; DD-04 B07 | DD-07 case 6; RSV-19 |
| ADM-11 | Manage inquiries/applications, long-term rent schedules, notice periods and outstanding balances. | DD-04 B03/B06; DD-06 M03; DD-07 §§1/5 | DD-07 case 11; RSV-14; PAY-T04 |
| ADM-12 | Single-property quick setup; no compulsory hotel-only fields. | DD-02 C07; DD-07 §1 | CAT-01/12; DD-07 case 1 |
| COM-01 | Automatic booking confirmation email. | DD-09 §§2/4; DD-04 B09; DD-06 M07 | COM-01/03/04 tests; RSV-18; JOB-01 |
| COM-02 | Accommodation-manager notifications. | DD-09 §§2/4; DD-04 B09; DD-06 M07 | COM-01/03/04 tests; RSV-18; JOB-01 |
| COM-03 | Cancellation and modification confirmation emails. | DD-09 §§2/4; DD-04 B09; DD-06 M07 | COM-01/03/04 tests; RSV-18; JOB-01 |
| COM-04 | Payment confirmation emails. | DD-09 §§2/4; DD-04 B09; DD-06 M07 | COM-01/03/04 tests; RSV-18; JOB-01 |
| COM-05 | Configurable pre-arrival reminders. | DD-09 §5 | COM-05 test; JOB-03 |
| COM-06 | Editable multilingual email templates. | DD-09 §4.2 | COM-02 test; PUB-16 |
| COM-07 | WordPress email delivery, SMTP compatible. | DD-09 §4.4 | COM-03 test; INTG-11 SMTP |
| COM-08 | Optional YT News integration with separate newsletter consent. | DD-08 §7; DD-09 §6 | COM-06 test; PUB-15 |
| COM-09 | Suitable request/application, approval, rejection, renewal and payment-due notifications. | DD-09 §§4/5; DD-04 B03/B06 | COM-01/05 tests; RSV-18 |
| YOO-01 | Dedicated YT Booking builder element collection. | DD-08 §5.1/5.2 | PUB-09 |
| YOO-02 | Native dynamic content sources for locations and accommodation. | DD-08 §5.3 | PUB-10/11; DD-07 case 19 |
| YOO-03 | Customizable location and accommodation detail pages with the visual builder. | DD-08 §§3.1/5.3 | PUB-10/17 |
| YOO-04 | Inherit theme colors, fonts, buttons and forms by default. | DD-08 §5.1/5.2/5.5 | PUB-09/14/16 |
| YOO-05 | Explicit styling overrides through YOOtheme controls. | DD-08 §5.1/5.2/5.5 | PUB-09/14/16 |
| YOO-06 | YOOtheme templates compatible. | DD-08 §§3.1/5.3 | PUB-10/17 |
| YOO-07 | Optional YT Forms integration for additional guest/application data; booking validation remains authoritative in YT Booking. | DD-08 §7 | PUB-15 |
| YOO-08 | No modifications to YOOtheme core files. | DD-08 §5.1 | PUB-09; INTG-01 vendor diff/package |
| YOO-09 | Intended elements include search, result/accommodation grid, availability calendar, booking form, price, location grid, filters and confirmation; detailed contracts to be designed. | DD-08 §5.2 | PUB-09/11; PRI-T20 |
| YOO-10 | The full core booking and rental workflow (public search/results/details, availability, booking/inquiry/application, supported payment, confirmation and secure reservation management, plus administration) must work without YOOtheme or other optional plugins through native WordPress rendering. Visual-builder-specific conveniences are not required in fallback mode. | DD-08 §§2–4/5.5; DD-01 P02 | PLAT-02; PUB-01/04/06/07/08/13; RSV-20 |
| YOO-11 | Provide a dedicated native YOOtheme extension collection including original editable layout and element presets for common booking-site workflows (search, location/accommodation listing and detail, availability, booking/inquiry/application and confirmation). | DD-08 §5.4 | PUB-12; INTG-13 native library proof |
| YOO-12 | Provide presets as optional, theme-inheriting starting points that administrators may edit with normal builder controls; support custom layouts and native dynamic sources without changing booking rules. Do not copy another extension's artwork/layouts or overwrite existing pages. | DD-08 §5.4 | PUB-12; INTG-13 native library proof |
| YOO-13 | Minimum supported YOOtheme Pro version for native integration is 5.0.60; absence or an older/incompatible version disables only the YOOtheme adapter, exposes a useful diagnostic and leaves core and WordPress fallback operational. | DD-01 P02/P03; DD-08 §5.1 | PLAT-02/13; PUB-09/13; INTG-13 |
| INT-01 | Global defaults with location/accounting-appropriate currencies, time zones and optional per-location payment methods/instructions. | DD-02 C05; DD-06 M03/M04 | CAT-03/10; PAY-T01/21 |
| INT-02 | Location-specific policies, taxes and applicable fee configuration. | DD-02 C05; DD-05 F03/F06 | CAT-06; PRI-T02/08/09 |
| INT-03 | Translatable accommodation and location descriptions, booking fields, email templates and administrative UI; preserve stable non-language inventory identity. | DD-02 C03; DD-08 §6; DD-09 §4.2 | CAT-07; DD-07 case 18; PUB-16; COM-02 test |
| INT-04 | International address, phone, date, number and currency formats; no country-specific required fields by default. | DD-02 C04; DD-05 F02; DD-08 §6 | CAT-03/04; PRI-T10; DD-07 case 18; INTG-02 |
| INT-05 | Explicit currency labelling; no silent conversion or cross-currency totals. | DD-05 F02/F07; DD-06 M02; DD-07 §5 | PRI-T10; PAY-T22; PUB-03 |
| INT-06 | User-visible and stored date/time semantics must account for property-local calendar days and time zones. | DD-03 A02; DD-05 F04; DD-09 §§3/5 | AVL-03; PRI-T03/04; DD-07 case 11; COM-05 test |
| INT-07 | Initial UI translations: English, Dutch, German, French, Spanish and Portuguese. | DD-08 §6; DD-09 §4.2; DD-10 I08 | PUB-16; COM-02 test; DD-07 case 18; INTG-14 translation inventory |
| TEC-01 | Authoritative server-side validation of availability, quote, policy and booking inputs. | DD-03 A05/A06; DD-04 B08; DD-05 F07 | AVL-05/06/11/14; PRI-T13/14; PUB-05 |
| TEC-02 | Authorization and automated abuse protection; no exposure of private reservation or application information in public content. | DD-07 §§2–4; DD-08 §3; DD-09 §§4/7 | DD-07 cases 3–9/17/19; PUB-07; CAL-02/06; INTG-09 |
| TEC-03 | Personal-data export and erasure facilities. | DD-07 §7; DD-09 §§2/9 | DD-07 cases 14–16; OPS-02 |
| TEC-04 | Configurable retention, with records requiring preservation handled according to configured policy. | DD-07 §7; DD-09 §§2/9 | DD-07 cases 14–16; OPS-02 |
| TEC-05 | Data integrity during installation and upgrades; intentional data removal only. | DD-01 P06–P08 | PLAT-07/08/09/10/11; AVL-17 |
| TEC-06 | Compatibility with typical WordPress hosting; no mandatory worker, command line or premium infrastructure. | DD-01 P02/P03; DD-09 §3 | PLAT-01/02/03/13; JOB-03; OPS-03 |
| TEC-07 | Indexed availability queries, bounded search/reporting and appropriate cache invalidation; no artificial licensing caps. | DD-03 A09/A10; DD-07 §5; DD-08 §6; DD-09 §§3/7 | AVL-16; PUB-18; OPS-03; INTG-12 |
| TEC-08 | Documented extension contracts. | DD-01 P02/P05; DD-06 M05; DD-08 §§3/5/7; DD-10 I03/I08 | INTG-10/13/15 versioned contracts; PUB-15 |
| TEC-09 | Diagnostics and troubleshooting, without revealing sensitive data. | DD-01 P09; DD-07 §§4/6; DD-09 §9 | PLAT-12; DD-07 case 17; OPS-01 |
| TEC-10 | Initial translation coverage as INT-07. | DD-08 §6; DD-09 §4.2; DD-10 I08 | PUB-16; COM-02 test; DD-07 case 18; INTG-14 translation inventory |
| TEC-11 | Test concurrency, calendar boundaries, lifecycle/availability, payment idempotency, privacy, authorization and integration compatibility. | DD-01 P10; DD-03 A10; DD-04 B10; DD-05 F10; DD-06 M10; DD-07 §9; DD-08 §8; DD-09 §9; DD-10 I07 | PLAT-05/06/09; AVL-05/06/08/10; PAY-T16; PUB-07/09; INTG-16 |
| TEC-12 | Support backup/restore and migration of all plugin data and associated WordPress content. | DD-01 P07/P08; DD-02 C03; DD-09 §9 | PLAT-14; CAT-15; RSV-19; PAY-T18/20; INTG-17 |
| TEC-13 | Minimum target WordPress version is 7.2; unsupported earlier versions must fail safely without disrupting WordPress. Support newer versions only as qualified. | DD-01 P02/P03; DD-10 I07 | PLAT-03/13; INTG-18 compatibility matrix |
| TEC-14 | Proposed minimum PHP version is 8.3 (user's preferred floor); validate before release. No claim of compatibility until actual WordPress/PHP/database/YOOtheme combinations have passed qualification. | DD-01 P02/P03; DD-10 I07 | PLAT-03/13; INTG-18 compatibility matrix |

## Release decisions requiring separate qualification
- D01 same-location/currency common-date multiunit, atomic: AVL-06/RSV-08/PUB-02/INTG-16.
- D02 optional Stripe and Mollie: PAY-T10/11/12/21/INTG-10; offline required PAY-T01.
- D03 optional unit iCal: CAL-01..07, AVL-12, OPS-03, external synchronization qualification; no direct OTA API guarantee.
- D04 exact minimum target versions, optional native adapter and scale: PLAT-03/13, PUB-09/12/13, INTG-12/13/18. Native preset qualification explicit user requirement YOO-11, not merely optional workaround.
 
All final scope exceptions require explicit user-approved change, not an unexecuted test marked pass. See DD-10 I07/I08.
