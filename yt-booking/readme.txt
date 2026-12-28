=== YT Booking ===
Contributors: hankimuye
Requires at least: 7.2
Requires PHP: 8.3
Stable tag: 0.1.0-alpha.1
License: GPL-3.0-only
License URI: https://www.gnu.org/licenses/gpl-3.0.html

A standalone accommodation and rental booking plugin under development.
Optional YOOtheme Pro 5.0.60+ integration is in scoped proof of concept.

== M01-A development alpha ==
On an isolated test installation only. Under YT Booking > Platform foundation,
explicitly confirm a test database and backup, then install/verify nine empty
platform tables. This may leave owned partial tables for safe continuation.
No automatic DDL on activation/update, no destructive repair, no booking writes,
no external services, no automatic sample content. Gate remains provisioning
until authorization/audit/outbox and qualification. Local writer candidate or
explicit one-action TransIP staging opt-in only; production transport remains
unqualified. Earlier demo elements and probes are development-only.

== POC-02C ==
Two original, locally packaged examples in YT Booking tabs of the native element
and layout libraries: a long-stay Preview card and a dynamic demo directory.
Layout import is available for root page layouts; use Insert at the bottom to
keep existing content. Edit/save through the normal Builder controls. No
automatic import, changes to theme files or My Presets/My Layouts storage,
real data, booking links or external library requests from the plugin.
Run preset checks and download JSON; actual editor import/edit/save/style
and existing layout preservation require user verification.

== POC-02B ==
Native YOOtheme Dynamic Content sources (YT Booking (Demo)) on supported
active YOOtheme Pro: three fictional locations and four fictional offers.
Single/list sources, optional location filter, maximum four items and nested
offers scoped to the selected location. Map public demo fields in standard
Builder Text, Grid, Image and Button; the bundled illustration is labelled
demo, anchor links have no booking or generated detail page. No new storage,
real data, GraphQL endpoint, availability or booking implementation.
On the designated test site run the dynamic content checks and download JSON.
Manual editor source selection, mapping, image/button preview, save/reopen
still require qualification. Earlier accepted probes do not need repeating.

== POC-02A ==
Original read-only YT Booking Preview element for active YOOtheme Pro 5.0.60+
(parent version checked, including child theme) and independent WordPress
shortcode [yt_booking_preview fixture="cottage" show_rate="1"].
Use draft test pages only. Native settings: fixed fixture, heading override,
rate visibility, theme card/plain and heading level. Standalone inherits
normal WordPress theme typography; no YOOtheme CSS or JavaScript dependency.
The demo content is explicitly fictional; no availability or booking action.
No vendor files, live data or schema changes. Under YT Booking, click Run
visual integration checks and download JSON; manual editor and actual
non-YOOtheme test still required. No need to repeat accepted earlier probes.

== POC-01C ==
Upgrade from 0.0.4; open YT Booking > Core technical qualification.
Run core technical checks and download JSON. The in-memory synthetic proof
uses PHP Sodium XChaCha20-Poly1305, HKDF separation and envelope rejection,
typed canonical digest, civil calendar dates/DST, and bounded exact decimal
string arithmetic with half-away rounding. Five currency exponent fixtures only,
not a full currency registry or a pricing/booking engine.
No real WordPress secret values, customer data, database probe, storage,
mail, payment, provider or external requests. Scope is the test environment;
actual production key and transport qualification remains outstanding.
The prior accepted POC-01B database test remains available; no rerun required.

== POC-01B ==
For an isolated, authorized test WordPress installation only. No booking
functionality or permanent business tables, no scheduled jobs or provider calls.
Network-wide activation and multisite database probes are unsupported.
Upgrade from a prior POC through Plugins > Add New > Upload Plugin, replace current,
then open YT Booking in admin. Metadata diagnostics remain available.
If the existing writer configuration was blocked, first click Download database
transport JSON (read-only). This inspects only the current WordPress connection
and never opens a new connection or creates tables.
For a supported configuration, tick the test confirmation. On TransIP shared
webhosting only, also tick the separate TransIP test confirmation, then click
Run database probe and download JSON.
The probe uses two dedicated nonpersistent sessions, three reserved synthetic
InnoDB tables, bounded transactions and locking, a reversible migration proof,
and automatic cleanup. Requires standard WordPress wpdb with local socket/loopback or an explicitly
confirmed TransIP shared-webhosting test endpoint matching the documented
*.db.transip.me pattern, same existing non-TLS TCP session and default flags.
The TransIP checkbox is per action, not a persistent production security
setting. No arbitrary remote host, custom client flags/drop-ins/TLS adapter.
If the existing configuration cannot be matched, the report blocks without
probing. Never enable this test for public or unknown network paths.
If the run is interrupted or cleanup is incomplete, use the separate confirmed
recovery operation. It removes only verified POC-owned tables. Do not delete
the plugin before recovery if the report says cleanup is required.
No raw database identity, names, prefix, credentials or errors in reports.
Passed checks are scoped probe results, not complete platform qualification.

== Changelog ==
= 0.0.8 =
* Original local native element and layout collection feasibility candidate.
* Native metadata and Builder transformation proof; real editor test pending.
= 0.0.7 =
* Scoped native dynamic content sources and fixed proof.
= 0.0.6 =
* Optional YOOtheme Preview element and standalone shortcode.
= 0.0.5 =
* Explicit in-memory core technical proof: crypto, dates/DST, exact money and canonical digest.
* No actual site key use or booking/storage operations.
= 0.0.4 =
* Narrow, explicit TransIP shared-webhosting test transport candidate.
* No production transport qualification or broadened arbitrary remote mode.
= 0.0.3 =
* Read-only transport discovery after a conservative pre-DDL adapter refusal.
* No changes to database writer permission, transport security or probe logic.
= 0.0.2 =
* Explicit protected database probe and recovery, with isolated synthetic data.
* Dedicated session identity and transactional, lock, migration and cleanup checks.
= 0.0.1 =
* POC-01A initial read-only diagnostic and protected JSON export.
