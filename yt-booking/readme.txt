=== YT Booking ===
Contributors: hankimuye
Requires at least: 7.2
Requires PHP: 8.3
Stable tag: 0.0.2
License: GPL-3.0-only
License URI: https://www.gnu.org/licenses/gpl-3.0.html

A standalone accommodation and rental booking plugin under development.
Optional YOOtheme Pro 5.0.60+ integration is planned.

== POC-01B ==
For an isolated, authorized test WordPress installation only. No booking
functionality or permanent business tables, no scheduled jobs or provider calls.
Network and multisite database probes are unsupported.
Upgrade from 0.0.1 through Plugins > Add New > Upload Plugin, replace current,
then open YT Booking in admin. Metadata diagnostics remain available.
Tick the test confirmation and click Run database probe and download JSON.
The probe uses two dedicated nonpersistent sessions, three reserved synthetic
InnoDB tables, bounded transactions and locking, a reversible migration proof,
and automatic cleanup. Requires standard WordPress wpdb with local socket or
loopback transport, no custom client flags/drop-ins/TLS adapter. If the existing
configuration cannot safely be reproduced, the report blocks without probing.
If the run is interrupted or cleanup is incomplete, use the separate confirmed
recovery operation. It removes only verified POC-owned tables. Do not delete
the plugin before recovery if the report says cleanup is required.
No raw database identity, names, prefix, credentials or errors in reports.
Passed checks are scoped probe results, not complete platform qualification.

== Changelog ==
= 0.0.2 =
* Explicit protected database probe and recovery, with isolated synthetic data.
* Dedicated session identity and transactional, lock, migration and cleanup checks.
= 0.0.1 =
* POC-01A initial read-only diagnostic and protected JSON export.
