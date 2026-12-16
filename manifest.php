<?php if (!defined('FW')) die('Forbidden');

$manifest = array();

$manifest['name']        = __( 'Page Builder', 'fw' );
$manifest['slug']        = 'unysonplus-pagebuilder';
$manifest['description'] = __(
    'Lets you easily build countless pages with the drag and drop visual page builder, '
  . 'which comes with many ready-made shortcodes.',
    'fw'
);

$manifest['version']     = '1.7.31';
$manifest['display']     = true;
$manifest['standalone']  = true;

// Repository Info
$manifest['github_update'] = 'UnysonPlus/UnysonPlus-PageBuilder-Extension';
$manifest['github_repo']   = 'https://github.com/UnysonPlus/UnysonPlus-PageBuilder-Extension';
$manifest['github_branch'] = 'master';

// Author Info
$manifest['author']     = 'UnysonPlus';
$manifest['author_uri'] = 'https://www.lastimosa.com.ph/unysonplus';

// Meta
$manifest['license']      = 'GPL-2.0-or-later';
$manifest['text_domain']  = 'fw';
$manifest['requires_php'] = '7.4';
$manifest['requires_wp']  = '5.8';

// Requirements
$manifest['requirements'] = array(
    'framework' => array(
        'min_version' => '2.1.19', // Fix for children extension requirements
    ),
    'extensions' => array(
        'builder' => array(),
        'forms'   => array(),
        'shortcodes' => array(
            'min_version' => '1.3.21', // Added get_builder_data() method
        ),
    ),
);

/**
 * Changelog
 * -----------------------------------------------------------------------------
 * 1.7.31 - The Library window. The builder toolbar had one link per library; now a single "Library"
 *         link opens one window with a tab for each: Layouts (the former Insert Section window),
 *         Templates, Effects and Shortcodes, sharing one search box. It reopens on the last tab
 *         used. "Insert Section" stays as a shortcut to Layouts. Extensions add their own tab with
 *         window.upwLibrary.add( data, tab ), see static/js/library.js. Also new: an element whose
 *         page_builder config sets 'first_in_tab' leads its tab in the element list.
 *
 * 1.7.16 - Element menu: a second hide, "Hide completely", alongside "Hide on <device>". The two
 *         differ in kind, not just in degree. "Hide on <device>" puts a class on the wrapper, so
 *         the element still ships to the browser and is hidden with CSS at that breakpoint --
 *         which means a theme that overrides the element's view can drop it (see the Theme
 *         overrides tab). "Hide completely" writes the `fw-visibility` att the renderer has
 *         always honoured in storage_load_recursive(): the item is emptied BEFORE any view runs,
 *         so it never reaches the page at all. No view can break it, and the markup is not sent
 *         to the browser -- so on a site whose theme overrides that element, it is the one hide
 *         that still works. It lives in the ... menu and the right-click menu (both build from
 *         the same rows), not as another toolbar icon. The two states are drawn differently in
 *         the builder -- a soft dim for the previewed breakpoint, a stronger dim plus hatching
 *         for hidden-everywhere -- because otherwise there is no way to tell which hide is in
 *         force. The row label flips to "Show element" when hidden, so there is always a way back.
 *
 * 1.7.5 - Blog Posts are now activated for the Page Builder by DEFAULT (alongside Pages), so a
 *         post carries the "Unyson+ Builder" toggle out of the box. Posts still open in the
 *         Classic editor by default (1.7.4 excludes `post` from builder-active) — activating a
 *         type only surfaces the toggle, it doesn't change the editor, because the Page Editor
 *         already forces Classic globally. Default "Activate for" value is now page + post.
 *
 * 1.7.4 - Unyson+ Builder is now the DEFAULT editor for new Pages and custom post types.
 *         A brand-new page/CPT opens straight into the builder instead of the Classic
 *         editor; blog posts are unchanged (Classic by default, with the "Unyson+ Builder"
 *         button still available to switch on). Only the DEFAULT changes — existing content
 *         keeps its saved editor mode, and both toggle buttons stay, so any post can still be
 *         switched either way. Implemented by flipping the page-builder option's default
 *         builder_active value via the fw_post_options filter for every builder-supported type
 *         except `post`; the per-type rule is filterable through the new
 *         `fw_page_builder_default_active_for_post_type` hook (e.g. to opt a specific CPT out).
 *
 * 1.6.98 - Insert Grid picker moves to TABS and gains the full combination set. The Grid tile's
 *          picker now mirrors Insert Section — one tab per column count (Equal / Two / Three / Four /
 *          Five columns) instead of one long scroll — and grows to ~47 layouts: every twelfths split
 *          and its mirror (incl. 1/12·11/12), symmetric + sidebar three-column layouts, feature/edge
 *          four- and five-column rows, and the fifths splits (1/5·4/5, 2/5·3/5, 1/5·3/5·1/5, …). Also
 *          fixed the tile thumbnails for 2/5 · 3/5 · 4/5 (the proportion map only had 1/5, so the
 *          others drew as a full bar).
 *
 * 1.6.95 - Insert Grid picker expanded, and both pickers now caption every tile. The Grid tile's
 *          picker grows from 7 to ~22 layouts, grouped Equal / Two columns / Three columns / Four
 *          columns — adding uneven 2-, 3- and 4-column splits in both twelfths (1/4·3/4, 1/6·5/6,
 *          5/12·7/12, 1/4·1/2·1/4, 1/2·1/6·1/6·1/6, …) and fifths (2/5·3/5, 1/5·3/5·1/5). A fifths
 *          split can't reduce to a clean twelfths grid span, so those insert as a Flex row with exact
 *          %% widths (visually identical, correct on canvas and front end) instead of a spanning grid.
 *          Every tile in BOTH the Insert Grid and Insert Section pickers now shows a fraction-sum
 *          caption (e.g. "1/3 + 2/3", "1/6 × 6") so near-identical thumbnails are easy to tell apart.
 *
 * 1.6.60 - New "Insert Section" toolbar feature: a prebuilt column-layout inserter.
 *          An "Insert Section" link is injected into the builder header toolbar
 *          (before Templates) and opens a modal whose TABS are the layout categories
 *          — Equal Columns (1–6 plus a 12× 1/12 row), Offset & Sidebar (asymmetric
 *          splits plus two- and three-row sidebar layouts), Multi-Row, Multi-Column,
 *          and Masonry — holding 70+ predefined layouts. Multi-Column uses column-in-
 *          column nesting (an outer column holding its own sub-rows, one level deep);
 *          Masonry inserts mixed-width columns into a masonry_section; its preview
 *          renders those columns with the same sequential 12-col wrap the section
 *          uses, so the thumbnail matches the inserted result exactly. Picking one
 *          appends a new section (or masonry_section)
 *          pre-filled with those columns to the end of the page. Insertion reuses the
 *          Templates "Add From Library" primitive (builder.rootItems.add of a
 *          {type:'section',_items:[…columns]} tree, recursed by createItemsFromJSON),
 *          so the catalog is just data and trivial to extend. The modal + thumbnails
 *          use the page builder's OWN canvas palette (light-blue section card,
 *          dashed teal-blue column boxes, #01729c accent) so it reads as a miniature
 *          of the real canvas. New editor-only assets static/js/insert-section.js +
 *          static/css/insert-section.css, injected via the fw:option-type:builder:init
 *          event like section-sorter.js; a category is shown only when its section
 *          type is registered (so Masonry is hidden if that shortcode is disabled).
 *
 * 1.6.47 - Items-corrector supports the new Container layout element. When a section
 *          contains one or more `container` items, the corrector lifts the section's
 *          OWN columns into a default `.fw-container` item and keeps the Container
 *          elements as siblings, so they render as sibling `.fw-container[-fluid]`
 *          bands (never nested). The section is flagged (`has_inner_containers`) so
 *          its view skips its own wrapper. Sections with NO container are untouched —
 *          same path, identical output. A Container's own columns are grouped into
 *          rows just like a section's.
 *
 * 1.6.44 - Removed the Page Builder Settings "Bootstrap 5 Stylesheet"
 *          ("Dequeue Bootstrap 5 CSS", `disable_bootstrap`) option. The plugin
 *          no longer bundles or enqueues Bootstrap at all — the shortcodes are
 *          now self-sufficient (see the framework changelog) — so the opt-out
 *          has nothing left to control. The separate "Bootstrap 3 Legacy Mode"
 *          (`load_bootstrap_3_legacy_css`, the .fw- prefixed legacy grid) is
 *          unaffected and remains available for migrations.
 *
 * 1.6.26 - Page Builder Settings: both styling-layer fields are now OPT-OUT
 *          (unchecked by default, feature still on by default). `enqueue_bootstrap`
 *          → `disable_bootstrap` ("Dequeue Bootstrap 5 CSS"); the new
 *          `disable_styling_presets` ("Disable Styling Presets") replaces the
 *          earlier opt-in `styling_presets`. Reads inverted accordingly in
 *          framework/includes/bootstrap.php (unysonplus_enqueue_bootstrap) and
 *          unysonplus_styling_presets_enabled() (css-tokens.php), both defaulting
 *          to false = enabled. Pre-launch, so no migration.
 *
 * 1.6.25 - Follow-up to 1.6.24: keep dropped elements top-aligned. The column's
 *          content container is itself a flex row (.fw-row), so full-width leaf
 *          items wrap onto separate flex lines; once the container was grown to
 *          fill the column (1.6.24), the default align-content spread those lines
 *          apart vertically. Set align-content:flex-start so they pack at the top
 *          (empty space stays below as the drop zone). Editor-only.
 *
 * 1.6.24 - Fixed: empty flex columns are now fully droppable. With equal-height
 *          columns (align-items:stretch) an empty column stretches to match a
 *          taller sibling, but its inner content/drop container stayed ~83px tall
 *          at the top — leaving a dead zone where dropping an element did nothing
 *          unless you aimed at the very top. The column card is now a flex column
 *          and its content container grows (flex:1 1 auto) to fill it, so the
 *          whole empty column accepts drops. The container itself stays block (not
 *          flex), so jQuery-UI sortable cross-container moves keep working.
 *          (Versions 1.6.21–1.6.23 were experimental visual-refresh / grid-parity
 *          work that was reverted; this continues from 1.6.20.)
 *
 * 1.6.19 - Device preview toggle (Desktop / Tablet / Phone) in the builder toolbar.
 *          The canvas previewed only the Desktop breakpoint, so the responsive
 *          column width/offset and masonry column-count settings were invisible
 *          while editing. New static/js/device-preview.js adds a 3-button toggle
 *          (mirrors section-sorter's toolbar injection) that puts an
 *          `fw-device-{lg|md|sm}` class on the builder root + a `window.fwPbDevice`
 *          global, fires `fw:builder:device-preview`, and dispatches a synthetic
 *          resize. device-preview.css constrains the canvas to a device-width frame
 *          (768/375px) so percentage widths render at realistic sizes; the column
 *          item view re-resolves width/offset for the active breakpoint and the
 *          masonry editor CSS switches to --mc-md / --mc-sm. Choice persists in
 *          localStorage; default Desktop = unchanged behavior. Editor-only.
 *
 * 1.6.18 - Section-like factory now tags each item's template root with a
 *          per-type class (`pb-section-like-{type}`) and mirrors its `cols_*`
 *          atts onto the child `.builder-items` as `--mc-*` custom properties.
 *          This lets type-specific editor CSS target a section-like variant —
 *          used by the new Masonry Section (shortcodes 1.5.29) to preview its
 *          child columns as a grid in the canvas. Harmless for Section / Hero
 *          Section (they define no such atts).
 *
 * 1.6.14 - Modernized canvas: flexbox column rows. The editor canvas laid columns
 *          out with display:inline-block (whitespace gaps, no equal heights,
 *          imperfect wrapping), so it didn't match the flexbox frontend. A new
 *          static/css/flex-canvas.css now flips canvas column rows to real flexbox
 *          (flex-wrap + align-items:stretch for equal-height columns), scoped via
 *          :has(> .builder-item[data-builder-item-type="column"]) so section/root/
 *          leaf containers keep stacking. It's enqueued ONLY when Bootstrap-3 Legacy
 *          Mode is OFF — gated by the same setting the frontend grid uses, so no new
 *          toggle is added (Legacy ON keeps the classic inline-block canvas). Editor-
 *          only: saved shortcode output is unchanged. First step of the page-builder
 *          modernization.
 *
 * 1.6.10 - Drag-helper drift hunt round 2 (see framework 2.8.26). The 1.6.9
 *          diagnostic that disabled the three new page-builder admin assets
 *          (section-like-factory.js, section-sorter.js, section-sorter.css)
 *          did NOT eliminate the cursor-vs-helper drift, so those files are
 *          not the cause — restored their enqueues in
 *          `includes/page-builder/class-fw-option-type-page-builder.php`.
 *          The Sort Sections UI is back in the header.
 *
 *          New diagnostic: in `includes/page-builder/static/css/styles.css`
 *          the two CURRENT-vs-OLD additions on `.fw-option-type-builder
 *          .fw-option-type-page-builder .builder-item-type` —
 *          `border-radius: .25rem;` and `margin: .25rem;` — are commented
 *          out behind a TEMP marker tagged with this version. The margin
 *          is the prime suspect because `.builder-item-type` is the
 *          element jQuery UI clones as the drag helper, and the cloned
 *          helper picks up the same margin via this selector. A non-zero
 *          margin on the source shifts the cursor-vs-helper offset every
 *          time the helper crosses into a connected sortable (each column's
 *          `.builder-items` is its own sortable), which matches exactly the
 *          cumulative drift the user is seeing. Paired with builder 1.2.32
 *          which disables a related new rule in `builder.css`. If drift
 *          disappears, the cosmetic margin gets restored in a scoped form
 *          (e.g. `.thumbnails .builder-item-type` only, so the cloned
 *          helper does NOT pick it up).
 *
 * 1.6.9 - TEMPORARY DIAGNOSTIC for the residual page-builder drag-helper
 *         drift (see framework 2.8.25, shortcodes 1.4.78). The three admin
 *         enqueues this option type added earlier this session
 *         (section-like-factory.js + its localized `_fw_section_like_types`,
 *         section-sorter.js + its localized `_fw_page_builder_section_sorter`,
 *         and section-sorter.css) are wrapped in a `TEMP — diagnostic …`
 *         comment block in
 *         `includes/page-builder/class-fw-option-type-page-builder.php`.
 *         The user's report on whether the cursor-vs-helper drift disappears
 *         tells us whether the regression sits in one of these new files or
 *         somewhere else entirely. Sort Sections UI is hidden from the
 *         page-builder header while this is active; the PHP registry and
 *         `Page_Builder_Section_Like_Item` base class are untouched so
 *         saved `[hero_section]` storage continues to load. Restore (or
 *         replace with a real fix) in the next patch.
 *
 * 1.6.8 - The "Bootstrap 3 Legacy Stylesheet" checkbox in Page Builder
 *         Settings is now a broader "Bootstrap 3 Legacy Mode" toggle that
 *         couples two Bootstrap-3-era behaviours that always belonged
 *         together: (a) loading `bootstrap-3-legacy.css` (existing
 *         behaviour, unchanged) and (b) the page-builder's auto-split of
 *         columns into separate `[row]` shortcodes when their combined
 *         width exceeds one row (NEW — previously only controllable via
 *         the developer-only `disable_columns_auto_wrap` static config
 *         flag). `Page_Builder_Items_Corrector_Row_Container::column_fits()`
 *         in `includes/items-corrector/class-page-builder-items-corrector-row-container.php`
 *         gained a second short-circuit that reads
 *         `fw_get_db_ext_settings_option('page-builder',
 *         'load_bootstrap_3_legacy_css', false)` before falling through
 *         to the fraction-based split. Unchecked (default) = Bootstrap 5
 *         flex-wrap behaviour, all columns share one `.fw-row` and the
 *         user's Default Gap Y applies between wrapped sub-rows. Setting
 *         field key (`load_bootstrap_3_legacy_css`) is unchanged — only
 *         the user-visible label/text/desc updated, so any existing saved
 *         value flows straight through without migration. Pair with
 *         plugin 2.7.124.
 *
 * 1.6.7 - Page Builder Settings gained an "Enqueue Bootstrap 5 CSS" checkbox
 *         (default checked) alongside the existing "Bootstrap 3 Legacy
 *         Stylesheet" field in `settings-options.php`. Pairs with plugin
 *         2.7.122 which moved Bootstrap into the plugin (
 *         `framework/static/css/bootstrap.min.css` enqueued by
 *         `framework/includes/bootstrap.php` at `wp_enqueue_scripts`
 *         priority 5). Unchecking the new checkbox tells
 *         `unysonplus_enqueue_bootstrap()` to skip its enqueue —
 *         intended for power users running Tailwind or a custom CSS
 *         layer who want only the plugin's `frontend-grid.css` baseline.
 *         Setting key: `enqueue_bootstrap`, read via
 *         `fw_get_db_ext_settings_option( 'page-builder', 'enqueue_bootstrap', true )`.
 *
 * 1.6.6 - Hotfix to v1.6.5: `Page_Builder_Section_Like_Item` defined a
 *         `__construct()` that called the registry / corrector filters, but
 *         `FW_Option_Type_Builder_Item::__construct()` in the builder extension
 *         is declared `final`. PHP raised "Cannot override final method"
 *         the moment any subclass was loaded — the bundled `[hero_section]`
 *         alone was enough to fatal the site on plugin activation. Moved
 *         the registration to `_init()`, the framework's documented
 *         extension point that `_call_init()` runs right after the item is
 *         registered. No behavior change.
 *
 * 1.6.5 - Section-like type framework. Multiple `[section]`-equivalent
 *         shortcodes can now be registered as separate item types and they all
 *         behave correctly with the page-builder's hierarchy / corrector /
 *         drag-and-drop / sort dropdown. New classes
 *         `FW_Section_Like_Registry` and `Page_Builder_Section_Like_Item` live
 *         under `includes/page-builder/includes/item-types/`; JS
 *         `section-like-factory.js` exposes the matching `window.fwSectionLikeTypes`
 *         and `createSectionLikeItem()` factory. The items-corrector's two
 *         hardcoded `$item['type'] === 'section'` checks (lines 70 + 172) now
 *         call `FW_Section_Like_Registry::is_section_like()`; auto-generated
 *         wrappers still use the literal `'section'` type — only user-placed
 *         items can be section-like variants. `section-sorter.js`'s filter
 *         now lists every section-like item, not only literal sections. The
 *         option-type-page-builder enqueue pipeline got `fw-section-like-factory`
 *         as a new script handle (loaded before any per-variant scripts.js) and
 *         a `_fw_section_like_types` localized initial-type list.
 *
 * 1.6.4 - New "Sort Sections" dropdown in the page-builder header (left of the
 *         Templates button). Lists every root section in a tooltip dropdown with
 *         a drag handle, collapse toggle, and click-to-scroll-to-section.
 *         Drag-reorder inside the dropdown calls the same Backbone collection
 *         remove/add (silent) + `builder:change` trigger that canvas drag uses,
 *         so undo/redo and JSON serialization stay consistent. Added two static
 *         assets (`static/js/section-sorter.js`, `static/css/section-sorter.css`)
 *         and the matching `wp_enqueue_*` calls in the page-builder option type.
 */
