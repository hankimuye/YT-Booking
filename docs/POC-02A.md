# POC-02A — Early native visual integration

Date: 2026-12-28. Build 0.0.6. POC-01C explicitly accepted; POC-02A authorized. Implementation candidate complete for this thin slice. User-supplied native server-side runtime evidence passed; manual Builder success subsequently user-confirmed; separate standalone runtime evidence pending. No POC-02B dynamic sources, POC-02C presets or business feature implementation.

## Reference and integration design

Approved IP-01 POC-02A, PUB-09/PUB-13 thin slice and DD-08. Previous actual POC-01A report showed active YOOtheme 5.0.60. Read-only inspection of the user's exact licensed reference ZIP yootheme_wp_5.0.60.zip (SHA-256 f47a8f7e62d781f14e35027d9ab981f3b1cfaef6f360f760c0565bab8cc1b110; header version verified). Reference used solely to verify module/service and view API signatures; no vendor source, layout, asset or ZIP copied into plugin/repository. Official developer docs confirm builder service extension and element definitions:
- https://yootheme.com/docs/wordpress/developers-modules
- https://yootheme.com/docs/wordpress/developers-elements
- https://yootheme.com/docs/wordpress/developers-starter-plugin

WordPress after_setup_theme priority 20 (after active parent/child setup); require supported active parent theme metadata (5.0.60 or higher stable numerical version), already loaded YOOtheme Application and available Builder. Application::getInstance()->load loads only original module; module extends Builder service. Unique type ytb_booking_preview registered through addType after getType collision check; no mutation of native types or theme files. Lazy service registration and already-resolved service supported by reference service extender. Missing/inactive, older, unknown version/API or collision prevents native registration without disabling shortcode. Later versions allowed as candidates but report distinguishes them from exact target. No direct YOOtheme autoload on non-YOOtheme theme. Actual live behavior not claimed until user evidence.

## Feature slice

One **YT Booking Preview** element in Custom. Original fictional Garden Studio (Portugal, EUR 75.00/night), Harbour Suite (USA, USD 140.00/night), Hill Cottage (Spain, EUR 900.00/month). Fixed allowlisted fixture, plain-text heading override (160-byte bound), sample rate visibility, native theme card/plain presentation and semantic heading H2/H3/H4. Native element retains normal Builder wrapper attributes and uses active theme UIkit card/typography classes, no hard-coded colors or bundled third-party CSS/JS; unique original icon. Shared renderer generates semantic article content; standalone shortcode `[yt_booking_preview fixture="cottage" show_rate="1"]` with optional heading, heading_tag and same fixture/rate settings. Standalone intentionally does not emulate YOOtheme card styling or depend on Builder; ordinary WordPress theme typography. No custom block needed for this round (WordPress core Shortcode block is sufficient).

All fixtures are marked demo-only. Unknown fixture falls back to demo studio; invalid heading/level falls back safely, rate is fixed fixture value not an override. All displayed strings translated/escaped, no arbitrary HTML, nested shortcode execution, customer data, availability, pricing engine, forms or real booking. No plugin-owned storage, schema, new scheduled task, network or provider request. Existing six database/core primitive sources unchanged (byte comparisons to 0.0.5).

Explicit capability/POST/nonce/HTTPS-guarded admin action checks own shortcode registration, standalone render/settings/escaping and actual native service type/serialized metadata/fixed element renders/settings. Does not execute a colliding shortcode. Redacted states only; no rendered markup, secrets, page identity or exception details in report. Server-side tests cannot prove that browser editor UI works or that non-YOOtheme site was tested. Not_checked manual fields retained.

## Verification

- 16 static/package checks passed: `python3 tests/poc02a/test_package.py /mnt/data/YT_Booking_POC_02A_0.0.6.zip /mnt/data/YT_Booking_POC_01C_0.0.5.zip`.
- 7 read-only reference API checks passed: `python3 tests/poc02a/test_theme_contract.py <authorized 5.0.60 zip>`. Confirms version header, module/service API, theme setup, registration, serialization, wrapper signature; no theme execution.
- PHP not available locally: no local PHP lint or mock harness execution claimed; actual server-side WordPress/YOOtheme user report passed (see below). PHP mock harness `tests/poc02a/adapter-test.php` prepared for exact, inactive, older, future, collision, shortcode_collision, missing_app and negative access guard cases; not executed. Separate live qualification of unsupported/absent theme and editor lifecycle outstanding.
- ZIP exact manifest, CRC and byte comparisons passed, 18 files, 56,030 bytes, SHA-256 `20959ee01fc5b159cda7c2cd8be2eb7de368771801ed20b7b069ac4546900f6f`. No licensed vendor content in archive.

## Manual user verification

1. Replace 0.0.5 with 0.0.6 on designated test site, leave supported YOOtheme 5.0.60 active.
2. WordPress admin → YT Booking → Visual integration qualification (POC-02A) → Run visual integration checks and download JSON. Share YT_Booking_POC_02A_integration.json. Expect native_probe_passed, 8/8 ready, exact_target true, booking_enabled false, real_data_used false. Other versions not full exact-target proof; if blocked send JSON.
3. On a new draft test page open YOOtheme Builder, add element → Custom → YT Booking Preview. Verify demo studio and styled card. Change fixture to Hill Cottage and inspect EUR 900.00 per month; change heading, toggle rate off/on, choose Plain/card, choose heading level. Save draft, reopen and confirm values persist and preview matches. Test second instance if desired; preserve pre-existing page/layouts. No real booking action. Provide screenshot or observations; no need to publish.
4. On an ordinary WP draft (not built with YOOtheme) add core Shortcode block with `[yt_booking_preview fixture="suite" show_rate="1"]`; preview and verify fictional display. This exercises standalone shortcode even with theme active, but cannot prove native-free runtime. On a separate disposable WP 7.2/PHP 8.3+ installation or an explicitly authorized safe temporary default-theme test, verify shortcode and run integration JSON again; expect standalone_probe_passed, 4/8 ready, 4 native not_checked, active false. Do not change production theme or intentionally downgrade to an insecure older theme for this proof. Older-theme safe gate covered by source inspection and unrun mock test; actual evidence can be obtained on appropriately isolated version matrix later.
5. Review actual reports/manual editor evidence and request scoped acceptance before POC-02B. No repeat of accepted technical probes.

No production readiness, real inventory, actual searches, financial calculations in UI, third-party payment integration, native dynamic source/preset registration, cross-version matrix, user access/privacy qualification or booking lifecycle implied.

## Actual user-supplied runtime evidence — 2026-12-28

Build 0.0.6, candidate source commit 26a9ad79d3325038506619a849e242c7b4f22538. User supplied YT_Booking_POC_02A_integration.json, generated 2026-12-28T03:05:32Z. Observed WordPress 7.2, PHP 8.5.14, active YOOtheme 5.0.60 (exact target), adapter registered. Outcome native_probe_passed, 8/8 checks ready. Verified IDs and safety flags against candidate.

| Channel | Ready checks |
|---|---:|
| Shortcode registration, standalone render/settings, escape and allowlist | 4/4 |
| Native registration, serialized editor metadata, native render, settings applied | 4/4 |

Report flags booking_enabled and real_data_used false. Qualification, manual_editor_insert_edit_save_preview and manual_standalone_theme each not_checked. Accordingly automated server-side exact-target proof passed; interactive Builder insertion/edit/save/reopen/preview and true absent-theme proof are not established. No raw report committed. Ask for the user's manual observations, and qualify actual standalone on a safe separate/disposable target; no unapproved theme transition. No full production, matrix, or POC-02A formal acceptance claim yet. Await user acceptance before POC-02B.

## Manual editor confirmation — 2026-12-28

Asked whether the inserted element worked when edited and saved in YOOtheme Builder, user replied: “Yes. Yootheme presets worked.” Record this as user-reported success of the POC-02A native Builder test; no independent UI inspection or extra test details claimed. The JSON remains the server-side snapshot with its original manual fields not_checked. This candidate registers an original read-only element, not the native preset library feature planned for POC-02C; do not infer preset library qualification. Actual separate non-YOOtheme and older-theme runtime tests remain outstanding. Recommend scoped native POC-02A acceptance with explicit deferral or completion of standalone runtime qualification; await acceptance and authorization of POC-02B.

## Acceptance — 2026-12-28

Following the recommendation to accept native POC-02A and defer the true standalone test to broader WordPress qualification, user replied `Good. Continue.` Record acceptance by continuation for the 0.0.6 native proof (8/8 and user-reported Builder success); POC-02B is authorized. Evidence commits 4a8624dbf8399ce3591223fc316130b740203cc6 and c883f0cba81115b84f36cf1ec64a558df9da6c9e. No formal qualification of preset library, absent or older theme, future version matrix or production integration. No repeat of accepted probe required.
