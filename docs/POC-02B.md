# POC-02B — Synthetic native dynamic content

Date: 2026-12-28. Build 0.0.7. Scoped native POC-02A accepted by user continuation, true no-YOOtheme runtime deferred. POC-02B authorized. Implementation complete; actual user-supplied runtime passed and user explicitly accepted POC-02B on 2026-12-28, authorizing POC-02C.

## Scope

IP-01 POC-02B, DD-08 PUB-10/11 thin slice. Use an explicitly labelled fictional catalog of three locations and four accommodation offers:
- Portugal demo Garden House: Garden Studio EUR 75.00 per night and Garden Room EUR 55.00 per night.
- United States demo Harbour House: Harbour Suite USD 140.00 per night.
- Spain demo Hill House: Hill Cottage EUR 900.00 per month.

Three prior example rates/names reused from POC-02A fixtures. One extra room verifies one-to-many location scope. All titles and sample rate labels identify fictional/demo content; a demo notice field is available. Single shared original raster placeholder labelled DEMO IMAGE, not a real property photo. It is a root-relative URL to packaged asset; no remote image request in source/probe. Offer/location links are fixed demo fragment anchors, not booking/detail routes; a designer may add matching IDs to draft layout sections. No generated detail page, real listing, pricing engine, availability, search, reservation or customer access.

## Native adapter

Read-only inspection of user-provided exact licensed YOOtheme 5.0.60 ZIP SHA-256 f47a8f7e62d781f14e35027d9ab981f3b1cfaef6f360f760c0565bab8cc1b110. Official developer reference https://yootheme.com/docs/wordpress/developers-sources ; specifically the source.init event, Source::objectType/queryType, metadata, listOf and static extensions.call resolver. No vendor implementation or asset copied into plugin/repository.

POC-02A active/stable 5.0.60+ parent theme/version gate and module loader unchanged; original module adds source.init listener. No registration on absent/inactive/old/unsupported theme. One registry per Source instance (WeakMap), hasType collision refusal for the two uniquely prefixed types, uniquely prefixed query fields; Query and schema not prematurely materialized during source.init (other listeners may still extend them). Static resolver names suitable for theme schema lifecycle. Exact 5.0.60 reference Source::getSchema memoizes its schema object within the service; diagnostics test identity and repeated differently scoped queries. No plugin persistent data cache, no write/delete of theme cache files, no cross-request reuse claim. Actual customizer reload/preview test required, including after closing and reopening Builder.

Types: YtbDemoLocation, YtbDemoOffer. Root queries ytb_demo_location / ytb_demo_locations / ytb_demo_offer / ytb_demo_offers. Group YT Booking (Demo). Four sources with explicit select arguments; typed limit, maximum 4 (larger capped, invalid/zero empty); invalid/mismatched scope gives empty/null, never global fallback. Current selected parent location exposes bounded offers only at that location; no global current-location state or request/page/customer-derived scope. Provider does not access database/posts/private metadata or expose WP CPT schema, user data, raw payment or booking fields. Field names exact allowlists; selected fields use safe fixed scalar values, escaped text, known local file/fragment, no visitor-controlled content. All resolvers ignore arbitrary context/root except nested relation's public parent ID. No new REST/GraphQL endpoint, mutation, plugin-owned data, remote services, mail, jobs or DB operations.

Native source diagnostic is explicit admin capability/POST/nonce/HTTPS protected. Fixed queries only; raw GraphQL results, errors, images/URLs/page identity never exported. Checks include source config/schema metadata, selected scopes, parent relation, invalid inputs, rejecting undeclared private field, cached schema reuse and isolation, actual Text render, Grid repetition and Image/Button mapping via normal Builder load/transform (not Grid/media visual rendering or image resize). Manual editor remains distinct.

## Verification

- 16 static and package checks passed: `python3 tests/poc02b/test_package.py /mnt/data/YT_Booking_POC_02B_0.0.7.zip /mnt/data/YT_Booking_POC_02A_0.0.6.zip`. 13 byte-identical entries from 0.0.6; including all earlier proof classes, preview element/template/icon and license.
- 9 read-only API checks against exact reference ZIP passed: `python3 tests/poc02b/test_theme_contract.py <authorized YOOtheme 5.0.60 zip>`. Verified source.init, GraphQL schema service, memoized schema, resolver directives, query/transform, standard element field contracts, list and limit.
- PHP unavailable locally; no PHP lint, PHP mock harness (`php tests/poc02b/catalog-test.php`) or actual WP/YOOtheme/GQL runtime executed locally. All 15 runtime check groups passed in the actual user-supplied report (see below); actual visual editor subsequently confirmed by user. No claims based on mock execution.
- Curated installable ZIP 22 entries, 70,790 bytes, CRC and byte comparisons passed; SHA-256 `aa35509d9ae658b06740deb710b129420b3b5e7eeea10732c24139f5e11cb878`. Only original plugin code and placeholder. No vendor ZIP or proprietary assets.

## User test on exact YOOtheme 5.0.60

1. Replace plugin with build 0.0.7. Admin YT Booking → Dynamic content qualification (POC-02B) → Run dynamic content checks and download JSON. Supply YT_Booking_POC_02B_sources.json. Expected source_probe_passed, 15/15 ready, exact_target true, source_state registered, booking_enabled false, real_data_used false; qualification and manual fields not_checked.
2. New draft test page. Add standard Grid, open one Grid item. Enable Dynamic Content and choose YT Booking (Demo) → YT Booking: Demo accommodations. Select Portugal and limit 4. Map Title→Title, Meta→Example rate (not bookable), Content→Description, Image→Demo image, Image Alt→Image alt text, Link→Demo anchor link. Verify two demo offers (Studio and Room). Switch to Spain: only Cottage and EUR 900.00 per month. Choose all: four offers. Select max 1: one result. Note the anchor is intentionally not a real detail page; optional target section ID ytb-demo-offer-cottage for testing.
3. Try single source YT Booking: Demo accommodation in ordinary Text, Image and Button item, map their content/image/alt/link respectively. Select Harbour Suite or Cottage. Add separate source instances with different scopes and verify they remain independent. Try Demo location + nested Offers at this location if available in parent-source UI. Change settings, save the draft, close/reopen Builder, and preview (do not publish real listing). Check sample image and anchor only. No need to independently rerun POC-01/02A.
4. If the source list does not appear or report blocks, share JSON and UI observation. Do not change active theme or manually remove theme cache. Actual absent/older compatibility remains deferred. Seek acceptance after actual runtime and manual mapping/preview confirmation before POC-02C.

No production readiness, actual context route, search coordination, real inventory, financial totals, API access, full schema privacy qualification or presets implied.

## Actual user runtime report — 2026-12-28

Build 0.0.7, source commit 9495ae0f7e39629d0012e993739f88dc52a75f53, report YT_Booking_POC_02B_sources.json generated 2026-12-28T03:46:52Z. Observed WordPress 7.2 / PHP 8.5.14 / active YOOtheme 5.0.60 exact target. Adapter registered, source registered, source_probe_passed. Verified all 15 fixed expected check IDs and safety flags against candidate.

| Area | Ready |
|---|---:|
| Public projection, bounds, local media and anchors | 3/3 |
| Native registration, schema/public fields, editor metadata | 3/3 |
| GraphQL locations, filters, parent scope, invalid scope, private field rejection, schema reuse and isolation | 6/6 |
| Native Text, Grid, Image/Button mapping | 3/3 |
| Total | 15/15 |

User-provided server-side evidence, not independent browser or agent-run qualification. Raw report not committed. Booking_enabled and real_data_used false; qualification, manual_builder_source_selection_mapping_preview_save, manual_standalone_theme not_checked. User subsequently confirms that everything works as expected and explicitly accepts the scoped proof. No real-world inventory, availability/search coordination, privacy/security or production qualification implied. Scoped manual behavior confirmed by user, POC-02C authorized. Deferred standalone and older-theme runtime remain open.

## Acceptance — 2026-12-28

User-supplied 0.0.7 JSON: source_probe_passed, 15/15 ready; WordPress 7.2,
PHP 8.5.14, YOOtheme 5.0.60, exact_target true, native and source state
registered, booking_enabled false, real_data_used false. Generated
2026-12-28T03:46:52Z. The report's manual fields and production qualification
remain not_checked (as designed). User explicitly confirmed: “Yes, everything
works as expected. I approve POC-02B. Continue with POC-02C.” Scoped server-side
and user-reported visual Builder mapping/preview accepted. No claim about
standalone/older themes, every future YOOtheme version, production data or
booking workflow. POC-02C now authorized.

