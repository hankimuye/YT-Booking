# POC-02C — Native local preset collections

Date: 2026-12-28. Build 0.0.8. POC-02B explicitly accepted and POC-02C authorized.
Implementation accepted by user for scoped native feasibility; machine-generated PHP report remains outstanding.

## Scope and design

IP-01 POC-02C / DD-08: feasibility slice for native element and layout
collections (PUB-12, INTG-13 partially). Exactly two original examples:

- Element: Long-stay accommodation (demo). A native YT Booking Preview card
  using the previously approved Hill Cottage fixture (EUR 900.00/month).
  Editable properties remain the normal native custom element controls.
- Layout: Accommodation directory (demo). One original section, whole row and
  column, headline, explicit fictional-data notice, and standard responsive
  dynamic Grid (one column on small screens, two from medium). The Grid item
  uses the accepted synthetic source with all locations and limit four,
  publicly mapped Title, Example rate, Description, Demo image and Image alt
  text. No anchor/booking link in this starter; inherited theme styles, no
  external images, images already bundled. The page content is English demo
  text; library names, instructions and description translated using WP
  text domain when translations are provided. No new translations supplied.

The plugin packages its own strictly bounded JSON manifest and original
JS/PHP adapter. Root page layout only, not section or fragment library
contexts. Native controls are used for adding, replacing/appending/prepending,
editing, saving, previewing and user saving to My Presets/My Layouts. The
plugin does not automatically import, write existing page content, modify
saved preset storage, replace vendor collections, patch source/DOM, or contact
the cloud library. Existing native library behavior remains native, and can
include YOOtheme's own cloud requests. No entitlement bypass, no vendor assets,
no dependency on another plugin. The optional module is gated by active
supported theme, editor capability, native types/source registration and
metadata capability. Standalone shortcode remains unchanged. This is not a
real accommodation catalog, availability, pricing, request, rental or payment
workflow, nor the full future M07-C preset collection.

## Exact native extension points

Read-only reference inspection of user's supplied licensed YOOtheme 5.0.60
ZIP SHA-256 f47a8f7e62d781f14e35027d9ab981f3b1cfaef6f360f760c0565bab8cc1b110.
Official functional docs:
https://yootheme.com/docs/wordpress/element-library
and https://yootheme.com/docs/wordpress/layout-library .
The exact JS events below are observed in this specific version, not claimed
as publicly documented/stable compatibility guarantees.

- The theme's customizer controller emits customizer.init. Register original
  data and module asset through Metadata service, after LoadBuilderData
  listener (priority -10). No public-page enqueue; local root-relative asset,
  JSON-hex escaping and fixed manifest, editor capability. Reject metadata
  name collision; request-local rollback of our own two tags on failure.
- Native customizer exposes Vue.events. Use elementsModalTabs and
  layoutsModalTabs via events.on and events.off. Native element hook accepts
  tab descriptors with component and name, receives resolve from component;
  layout hook receives node, accepts tab descriptors and receives select,
  with the user's native replace/prepend/append choice carried by parent.
  Append to earlier extensions' result array with low-priority registration;
  do not alter original array or duplicate same-name collection.
- Bounded delayed capability check, fail closed for absent/unsupported bus.
  Emit a fresh deep clone of original node per explicit user click. Native
  Builder handles import/clone and save, independently of our manifest.
  No automatic insertion, native library API mutation, DOM patching, or
  extension of private storage. Unsupported later versions must be verified
  rather than silently falling back to prohibited mechanisms.

## Verification

- 14 static/package checks passed:
  python tests/poc02c/test_package.py <0.0.8 archive> <0.0.7 archive>.
  All 17 unchanged previous entries byte-identical.
- 9 read-only exact-reference API/signature/flow checks passed:
  python tests/poc02c/test_theme_contract.py <authorized 5.0.60 ZIP>.
  This confirms hook and expected event flow exist in that reference; does not
  confirm runtime registration or virtual DOM rendering.
- 12 Node.js mock event/render checks passed:
  node tests/poc02c/library-test.cjs (not actual browser): scoped tabs,
  cooperative results, deep fresh copies, user click payload, retries,
  idempotence, rollback on partial failure.
- PHP unavailable locally; no PHP lint or WP/PHP/YOOtheme runtime executed.
  Actual 11 in-memory PHP check groups pending. Metadata probe uses separate
  native MetadataManager; does not emit customizer.init or test actual browser
  script loading. Normal Builder load, save/load transformations, custom
  card render and edited model, and extracted directory Grid mapping via
  render transforms; no actual saved-page or media-render operation by probe.
  Manual browser test is necessary to accept integration.
- ZIP: 27 entries, 80,252 bytes, CRC and file comparison passed; SHA-256
  9afb9f58ad1ba0ac99b514e9c235bd5aefe621431b7064168888474d4388ab83.
  No vendor material included.

## User test on designated exact YOOtheme site

1. Replace currently installed YT Booking 0.0.7 with 0.0.8. Run only the new
   YT Booking → Native preset qualification (POC-02C) → Run preset checks
   and download JSON. Send YT_Booking_POC_02C_presets.json. Expected:
   preset_probe_passed, 11/11 ready, exact_target true, booking_enabled false,
   real_data_used false. Manual fields and qualification remain not_checked.
2. Open Builder for a disposable draft WordPress page (not a live layout).
   Create a clearly identifiable ordinary text element to preserve. Open
   add-element library, YT Booking tab → Long-stay accommodation (demo) →
   Insert element. Check monthly example; change heading, card/plain, rate
   visibility and native style settings. Verify existing native presets and
   My Presets tabs still available. Save the edited element into My Presets
   via YOOtheme's normal explicit user action if testing personal copy.
3. On the same draft, open root Layout Library. Open YT Booking tab →
   Accommodation directory (demo). Before selecting Use layout, set native
   choice Insert at the bottom (append; do NOT choose Replace layout for
   existing content). Verify previous text and preview element remain, new
   section has four fictional offers (including monthly Cottage), sample image
   and rates, no availability or real booking link. Try responsive preview,
   native Grid/style controls, optionally change fixture scope to Spain.
   Save draft, close/reopen Builder, verify existing content and changed
   settings remain. Save a personal copy in My Layouts if desired and
   confirm opening the original YT Booking tab still shows its intact example.
   Replace only on a separate expendable draft if testing destructive user
   choice, never on a live or important page. Test actual native library
   import, edit, save and preview separately from JSON checks.
4. If either tab is absent or not functional, send JSON and observations.
   Do not patch YOOtheme, clear theme data or alter existing page as a
   workaround. Review new feasibility issue if exact native hook fails.
   Do not repeat accepted POC-01/02A/02B; true standalone/older-theme negative
   runtime remains deferred. No further milestone without acceptance.

The candidate is not production-ready or a full preset library; no live data or
booking operations. All platform, deployment, compatibility and integration
qualification beyond scoped POC remains open.

## Acceptance — 2026-12-28

User explicitly states: “Everything works as expected. I approve POC-02C. Continue with the next step.” Record user-reported behavior as scoped native acceptance, not independent browser observation or evidence of 11/11 PHP checks: no new diagnostic JSON supplied. Deferred exact server-report, standalone/older-theme and production compatibility qualification remain open. IP-01 next round M01-A authorized. No full preset collection or business booking scope implied.
