# Architecture decision log

## ADR-001: Native WordPress event model

**Status:** Accepted

Events use the `wpse_event` custom post type, registered metadata and native category/tag taxonomies. Version 1 does not use a custom event/occurrence table because recurrence is out of scope and native queries are sufficient for the intended scale.

## ADR-002: Optional integrations

**Status:** Accepted

The core has no runtime dependency on Elementor or WooCommerce. Elementor integration is a later phase and consumes stable core query/rendering services rather than owning event logic.

## ADR-003: Theme-inheriting presentation

**Status:** Accepted

Native templates are required as a reliable baseline. Front-end styles stay component-scoped and inherit the active theme. Elementor Theme Builder support may override presentation later without changing event data.

## ADR-004: Supported platform floor

**Status:** Accepted

The first release requires WordPress 6.9 and PHP 8.3. This matches the selected ecosystem baseline and permits strict modern PHP while retaining current security support.

## ADR-005: Excluded complexity in version 1

**Status:** Accepted

Recurrence, interactive maps, geocoding and ticketing are explicit non-goals. Adding recurrence later would require a separate occurrence model and migration design; it must not be approximated with ad-hoc duplicated posts.

## ADR-006: Canonical local values with derived UTC indexes

**Status:** Accepted

Timed values use local ISO `Y-m-d\TH:i:s`; all-day values use inclusive `Y-m-d` dates. A stored timezone makes the intended wall time stable while derived UTC timestamps support chronological sorting, active/past queries and machine-instant output. Calendar wall-time overlap is refined in ADR-024. Invalid, nonexistent and ambiguous local times are rejected rather than silently normalized.

## ADR-007: WordPress fixed-offset timezone compatibility

**Status:** Accepted

IANA identifiers remain preferred, but fixed offsets from `-14:00` to `+14:00` are accepted because WordPress permits sites to use a numeric UTC offset instead of a named timezone. Fixed offsets intentionally have no daylight-saving behaviour.

## ADR-008: Internal UTC metadata is not exposed by core REST

**Status:** Accepted

Local editor fields, status and location fields are registered in core REST. Derived `_wpse_start_utc` and `_wpse_end_utc` indexes are registered but hidden from core REST so a client cannot create inconsistent local and UTC values. Custom read-only representations can be added through the later event-feed controller.

## ADR-009: Explicit single-site activation

**Status:** Accepted

This version blocks network-wide multisite activation and supports per-site activation. That is safer than reporting success while granting roles and flushing rewrites on only one site. Full network lifecycle handling requires a dedicated, bounded migration design.

## ADR-010: One validator and persistence gateway for every write interface

**Status:** Accepted

The native editor and core REST API adapt their input into one event input model and use the same validation service. Only validated data reaches the persistence gateway, which owns canonical and derived metadata together. Native invalid publication is downgraded before insertion; REST rejects it before insertion. This avoids divergent rules and partially updated event records as later import or Elementor interfaces are added.

## ADR-011: One bounded repository contract for every public event collection

**Status:** Accepted

Standalone shortcodes query through `EventRepository`; the native main archive reuses the same `EventQueryArguments` builder. The repository always fixes post type, public status, password visibility, ordering, period boundary and query bounds. Shortcodes, later templates, REST feeds and Elementor adapters may choose only typed criteria instead of passing arbitrary `WP_Query` arguments.

## ADR-012: Native fallbacks participate in both WordPress template systems

**Status:** Accepted

Classic themes receive thin plugin PHP templates with fixed child-theme override paths. Block themes receive plugin-registered block templates that can be overridden in the theme or Site Editor. Both delegate to the same native renderers, and the archive block consumes the existing bounded main query. The fallback candidate is installed early and checks Elementor's public theme locations at render time, preserving Theme Builder precedence without coupling core event logic to Elementor classes.

## ADR-013: Locally bundle only the required FullCalendar 6 modules

**Status:** Accepted

The calendar uses exact version 6.1.21 of the MIT-licensed `@fullcalendar/core`, `@fullcalendar/daygrid` and `@fullcalendar/list` packages. They are build-time dependencies and are bundled into a local production asset; the visitor never contacts a CDN. Interaction, drag-and-drop, time-grid, multi-month, resource and premium packages are excluded.

FullCalendar 7.0.0 was released immediately before this implementation and its standard browser bundle includes functionality outside this plugin's scope. The maintained modular 6.1 package line therefore has the smaller and lower-risk integration surface for version 1. This choice must be reassessed before the first stable release and during normal dependency reviews. Removal would require replacing the calendar adapter and generated bundle, but does not affect stored events, queries, REST response shapes or the no-JavaScript event-list fallback.

## ADR-014: Elementor remains a thin, version-gated adapter

**Status:** Accepted

The optional integration requires Elementor 3.35 or newer and is tested initially against Elementor 3.35.9 and 4.1.5. It registers classic `Widget_Base` widgets through the current `elementor/widgets/register` hook only after `elementor/loaded` has fired. Sites without Elementor, or with an older version, keep the complete native plugin without loading any Elementor class.

The original list, calendar and composite details widgets translate allowlisted controls into the existing shortcode render contracts. The atomic field widgets added after the shared WP4 presentation contract resolve either one explicitly selected published, password-free event or the current event context and then request one named field from `EventFieldRenderer`. No Elementor widget queries posts directly, reads raw event metadata or reproduces event markup. One request-scoped service set is shared across atomic widget objects so repeated fields for the same event reuse the normalized presentation snapshot.

An explicit event selection is the real source on an ordinary Elementor Free page and a safe preview/source override in a template. With no selection, the widget consumes the current queried event. The field semantics and saved control identifiers do not change between those contexts. Missing or inaccessible fields emit only an editor placeholder; public rendering emits no plugin wrapper. Elementor Pro Theme Builder remains host-owned and optional rather than a plugin dependency.

Because Elementor reconstructs each placed widget as a separate PHP object, all native renderers use one request-wide, component-specific ID sequence; shortcode and widget instances therefore cannot emit duplicate DOM IDs. Widget assets use `get_style_depends()` and `get_script_depends()`, and style selectors target MiMe Simple Events and Calendar markup through Elementor's `{{WRAPPER}}` token instead of relying on Elementor's removable inner wrapper.

Elementor Pro dynamic tags remain an optional, separate increment. Field widgets work without dynamic tags in both Elementor Free static layouts and host-provided dynamic templates, so deferring dynamic tags does not reduce the supported component palette or make Elementor Pro a dependency.

## ADR-015: Structured data is derived at render time from public event data

**Status:** Accepted

JSON-LD is emitted only for a published, password-free individual event and is built from the same validated UTC boundaries, captured timezone and public metadata used by native rendering. All-day boundaries remain ISO dates; timed boundaries include their local UTC offset. Empty optional values are omitted, event statuses map to Schema.org URLs, and the plugin does not invent offers, pricing or venue details.

The JSON document is encoded with all HTML-significant characters escaped so stored content cannot terminate the script element. Output can be disabled globally and filtered per event to avoid duplication with an SEO plugin. A user-facing toggle belongs on the minimal settings page in this hardening phase; the filter remains the stable programmatic override.

No structured-data cache is introduced. A single event schema is small and generated only on its canonical singular request, while request-time derivation avoids stale SEO data and a second invalidation path.

## ADR-016: Admin event discovery and duplication use explicit WordPress boundaries

**Status:** Accepted

The Events list table uses post-type-specific column hooks, one allowlisted view filter, the native event-category query variable and a main-admin-query adapter. Upcoming and past filters use the existing derived UTC metadata; cancelled and postponed remain event-status filters rather than WordPress publication statuses. Start and end are sortable only through allowlisted numeric metadata keys. The adapter never alters secondary, front-end or non-event queries.

Duplication is a deliberate replacement workflow for recurrence, not a generic post-meta clone. A nonce-protected `admin_action` requires permission to edit the source, create events and assign event terms. It creates a new draft, copies title/content/excerpt, featured image, event categories/tags and an explicit event-data allowlist. It does not copy the external event/registration URL or its label, passwords, revisions or arbitrary third-party metadata.

Copied date fields receive an internal review flag and a prominent editor message. The flag is removed only after the shared validator and persistence gateway accept an editor save. This keeps copied dates usable while making the required human review explicit.

## ADR-017: Uninstall preserves data unless each site explicitly opts in

**Status:** Accepted

Deactivation never removes persistent data. Deleting the plugin also preserves event posts, terms, options and capabilities by default. The administrator-only Settings API exposes one explicit destructive opt-in with an irreversible-action warning; unchecked, missing and malformed values all resolve to retention.

When enabled, cleanup uses only WordPress APIs and explicit plugin-owned allowlists. Event posts and event taxonomy terms are permanently removed in batches, plugin-granted capabilities are revoked, and options are removed last. Featured media is retained because attachments may be shared with pages, products or ordinary posts. A failed content or term deletion leaves the options in place instead of falsely representing complete cleanup.

Network activation remains unsupported, but individually activated multisite sites may carry different retention choices. Uninstall therefore enumerates sites in bounded batches, switches context safely and evaluates the opt-in separately for every site.

## ADR-018: Maintenance repairs derived state without rewriting canonical events

**Status:** Accepted

Capability repair is an explicit administrator action that reruns the existing idempotent role grant. UTC reindexing is a separate administrator action and must never use the full event persistence gateway: doing so could normalize unrelated fields or clear copied-date review guidance.

The UTC repairer reads stored canonical local dates, the captured timezone, all-day state and WordPress publication status as untrusted input. It reuses the central date validator and publication policy, then writes only `_wpse_start_utc` and `_wpse_end_utc`. Valid incomplete drafts may lose stale indexes; invalid or incomplete public records remain unchanged for manual review. The copy-review flag, canonical date strings, location and event status are outside the mutation boundary.

Catalogue work is split into stable ID-ordered pages of 50. The browser performs one authenticated, nonce-protected `admin-post` request per batch and receives privacy-safe aggregate counts. A visible Continue action replaces automatic redirect chains, avoiding an unbounded request or browser redirect loop. Concurrent catalogue edits can shift offset pages, but the operation is idempotent and safe to rerun; no invalid record is silently rewritten.

## ADR-019: Archive configuration is bounded and rewrite regeneration is change-driven

**Status:** Accepted

The native archive exposes only three administrator settings: one sanitized root path segment, 1 through 50 events per page, and an `upcoming` or `all` default period. The visitor's allowlisted period filter still wins for that request. Shortcodes, calendar feeds and Elementor widgets retain their own explicit bounded contracts and do not inherit archive presentation defaults.

The archive slug is also the single-event permalink base. Changing it therefore changes both archive and individual event URLs; version 1 does not invent redirects or keep an unbounded slug history. An administrator warning names this impact. A non-trashed WordPress page at the same root slug triggers a persistent warning on Events admin screens, offering the explicit choice to keep the native archive at that address or change its base.

Saving an equivalent normalized slug performs no rewrite work. A real successful option add/update stores the target slug as one-shot internal state. A late `init` callback validates that state against the current registered post type, performs one soft rewrite flush and removes the marker. Deactivation unregisters the event post type and both event taxonomies before its soft flush so stale plugin routes are not regenerated. Other plugins can create arbitrary rewrite collisions that cannot be diagnosed generically; WordPress page conflicts are the version 1 detection boundary required by the product specification.

## ADR-020: Releases are built from an explicit production allowlist

**Status:** Accepted

The installable plugin is never an archive of the working tree. A release builder copies an explicit set of runtime files into `.release/mime-simple-events-calendar`, generates a class-authoritative Composer autoloader without development dependencies or network access, normalizes file permissions and timestamps, and creates `dist/mime-simple-events-calendar-{version}.zip` plus a SHA-256 file. The plugin header, runtime constant, WordPress stable tag and npm package version must match before the build starts.

The archive contract rejects wrong roots, traversal, hidden files, development paths, unexpected file types, symlinks and missing runtime files. Verification reopens the archive, validates the complete checksum record, lints every shipped PHP file and loads the main plugin class through the shipped autoloader. The production package retains `composer.json` beside the generated Composer autoloader and ships third-party licence notices as a WordPress.org-compatible text file; the development lockfile and dependencies remain excluded. Two consecutive builds must be byte-for-byte identical. Adding a production dependency or a new shipped file type therefore requires an intentional contract and test change rather than silently expanding the package.

The generated translation template is a required runtime artifact under `/languages`. WP-CLI 2.12.0 generates it with a blank creation timestamp, and CI regenerates and compares it byte-for-byte. WordPress Plugin Check runs against the staging directory, not the development repository, so its result describes the package users receive.

## ADR-021: Gutenberg owns one atomic event save request

**Status:** Accepted

The Event details interface remains a native metabox so it also works in the classic editor and does not introduce a custom React editor dependency. Gutenberg, however, saves the post through REST while legacy metaboxes use a separate request whose ordering is not atomic. Every editable Event detail is therefore mirrored into the block editor's registered, typed post-meta state through WordPress' `core/editor` data store. Gutenberg then submits the post status and event record together; the shared REST validator remains the authoritative security and correctness boundary.

The mirror preserves registered metadata owned by other plugins and never exposes or writes the internal UTC indexes. Classic-editor POST handling retains its existing nonce, capability and validation path. If the Gutenberg data store is unavailable, the editor script degrades to the classic time-field behaviour without attempting a separate custom request.

## ADR-022: Browser regressions use pinned Playwright against WordPress Playground

**Status:** Accepted

Layout and interaction failures cannot be proved by PHP stubs or HTTP-only smoke tests. The development toolchain therefore pins `@playwright/test` 1.61.1 under its Apache-2.0 licence and installs only its Chromium browser for the initial critical calendar journeys. Tests run against an isolated WordPress Playground site with bounded fixtures and assert component semantics, visibility, interaction and stable geometry rather than full-theme pixel snapshots.

Playwright remains development-only, loads no visitor asset and is excluded from production releases with all other `node_modules`. CI installs the matching browser explicitly. Removal requires replacing its browser-level calendar, responsive and accessibility evidence; HTTP smoke and manual screenshots alone are not equivalent coverage.

## ADR-023: Calendar constraints are independent from visitor-control visibility

**Status:** Accepted

The calendar's `category` and `tag` values are initial query constraints, while `filters` controls whether visitors receive selectors that can alter those values. The existing enabled default and stable shortcode/Elementor identifiers remain unchanged for backward compatibility. Elementor labels and descriptions must make this distinction explicit.

Visitor controls list only non-empty public event terms and the entire filter form is omitted when neither taxonomy offers a usable choice. This avoids a submit action with no possible effect. Server-rendered GET forms remain the no-JavaScript baseline, use instance-specific request names and preserve only allowlisted state belonging to other calendar instances.

Initial constraints are also embedded as bounded sanitized arrays in the calendar's JavaScript configuration. The feed uses them whenever the matching visitor selector is absent, including calendars with filters disabled and calendars whose only usable selector belongs to the other taxonomy. Hiding presentation controls therefore cannot silently broaden the public event query.

## ADR-024: Calendars preserve captured event wall time

**Status:** Accepted

Public calendars place every event on its canonical saved local date and clock time. They do not convert an event to the visitor browser's timezone. This matches the native event details, keeps mixed captured timezones meaningful and prevents a browser offset from moving a same-day event across midnight. A future visitor-local-time mode would require a separate explicit product contract.

The FullCalendar-facing `start` and `end` values are therefore floating local ISO values. Timed feed records also retain the captured timezone and offset-bearing machine instants as explicit presentation metadata; all-day records remain date-only with an exclusive end. Storage and structured-data machine values are unchanged.

Calendar requests are day-aligned wall-time windows with an explicit client offset for unambiguous transport. Their bounded overlap query uses canonical `_wpse_start_local` and `_wpse_end_local` values rather than one browser-relative UTC window. This keeps events at the supported `-14:00` and `+14:00` extremes in the correct visible month, preserves truthful WordPress pagination and avoids an unbounded post-filtering pass. UTC indexes remain authoritative for chronological lists, active/past classification and machine-instant output.

## ADR-025: Calendar time notation inherits WordPress

**Status:** Accepted

Public event details, cards and calendars inherit the site's WordPress `time_format`. MiMe Simple Events and Calendar does not introduce a duplicate global setting in this package. A future atomic date/time component may offer an explicit presentation-only override, but inheritance remains the default.

Server-rendered output continues through localized `wp_date()`. A bounded adapter maps only the relevant unescaped PHP tokens (`H`, `G`, `h`, `g`, `i`, `a` and `A`) to FullCalendar options. Explicit `h23` and `h12` hour cycles prevent the visitor locale from silently changing WordPress' 12/24-hour choice; uppercase meridiems remain browser-localized rather than being hard-coded in English. Invalid formats fall back to zero-padded `H:i` presentation.

This is presentation only. Canonical local values, derived UTC indexes, captured timezones, feed boundaries and structured-data machine values do not change. Native HTML time controls may look platform-specific, but their submitted value remains canonical 24-hour input; the editor explains that distinction.

## ADR-026: The external event action has one optional plain-text label

**Status:** Accepted

The existing external event URL keeps one optional, revisioned label rather than becoming a repeatable resource-link model. The label is at most 120 characters, accepts scalar input only, is sanitized as plain text at the shared write boundary and is escaped when rendered. Existing events and whitespace-only labels retain the translated `More event information` fallback.

The label may be saved before its URL so an editor does not lose prepared text, but it never renders without a valid external event URL. Event duplication omits both the URL and its label because the destination may be registration- or event-specific. Uninstall needs no separate metadata deletion path because WordPress removes post metadata with the event; UTC-index maintenance deliberately leaves both fields untouched.

## ADR-027: Public timezone context is global, optional and presentation-only

**Status:** Accepted

WordPress remains the sole authority for the site timezone. Event Settings reports that value and links authorized administrators to WordPress General Settings; it does not introduce a competing timezone selector. New events capture the current site zone, while existing events retain the zone saved with them. Fixed numeric offsets remain valid but are explicitly described as having no daylight-saving behaviour.

One strictly validated global option controls visible timezone context and is disabled by default for backward compatibility. When enabled, timed native details and the shared composite Elementor details widget show an IANA identifier with the offset at the event boundary. A range crossing an offset transition shows both boundary offsets; fixed-offset zones use a concise `UTC±HH:MM` label. All-day events omit timezone context. Long identifiers may wrap within the component instead of overflowing it.

The option changes presentation only. Canonical dates, derived UTC indexes, cards, calendar placement and feeds, REST values and structured-data machine values remain unchanged. Per-event timezone editing and atomic component-level overrides are deferred product choices for the shared presentation work rather than hidden extensions of this setting.

## ADR-028: Atomic hosts share one named, access-aware presentation layer

**Status:** Accepted

Current template context and explicit event selection have different authorization contracts. The shared resolver permits published events and authorized non-public previews in current context, while explicit selection accepts only published, password-free events and never falls back to another post. Positive and negative presentation snapshots are reused only within one resolver/request; cross-request caching is deliberately absent.

Stored metadata and taxonomy objects remain inside the presentation factory. The host-facing renderer exposes named title, image, date/time/timezone, status, venue, address, location action, content, excerpt, external action, category and tag methods rather than arbitrary metadata access. Stored values are normalized again as untrusted input and escaped at the final HTML context. Empty or corrupt optional values produce no wrapper.

Atomic protected fields return nothing, while the established composite details output returns WordPress' complete password form. Request-wide recursion guards cover both content fields and complete details across separate renderer instances. The existing composite renderer is rebuilt from the named fragments without changing its grouping classes, field order or public access behaviour. Future Elementor and Gutenberg adapters must share these services; host-specific copies of field logic are not accepted.

## ADR-029: Gutenberg atomic fields are metadata-registered dynamic blocks

**Status:** Accepted

The Gutenberg palette consists of twelve dedicated public blocks matching the frozen WP4 field set. Every block is registered from its own `block.json`, but all callbacks delegate to one allowlisted block adapter and the shared event-context and field-rendering services. Blocks never read arbitrary metadata, accept a metadata key or duplicate field markup. Their saved comment contains attributes only; public HTML is generated on the server so event edits, access decisions and WordPress formatting remain current without block migrations.

An empty `eventId` consumes `postId` and `postType` block context and may fall back only to an event queried object when context is unavailable. A non-empty identifier is an actual static-page source, not a preview-only hint: it must resolve to a published, password-free event and never falls back. Draft/private template previews remain available only through authorized current-event context. Missing, protected and corrupt values return no public wrapper; the editor's shared ServerSideRender adapter owns the explanatory empty-state placeholder.

One editor-only script registers the twelve client block interfaces and receives at most fifty published, password-free event choices from the existing bounded repository. It is registered with WordPress dependencies during block registration but the choices are queried and localized only on block-editor screens. Field-specific Inspector controls mirror the Elementor allowlists; typography, color, link color, margin and alignment use native block supports. A thin host wrapper carries those supports only when the named field produces output.

The plugin also registers one opt-in single-event block pattern composed from the atomic blocks. Existing `wpse/native-single` and `wpse/native-archive` fallback bridges and customized templates are not replaced. The Event Content block remains protected by the request-wide shared recursion guard, including when it appears inside the event content it renders.

## ADR-030: Official Plugin Check receives a command-scoped disposable fixture exception

**Status:** Accepted

Official Plugin Check 2.0 runtime performance checks publish one generic fixture for every viewable post type and provide no extension point for required custom metadata. MiMe Simple Events and Calendar normally and intentionally downgrades such an incomplete event to draft, which prevents Plugin Check from retrieving the temporary URL and aborts the checker before it can report on the package.

The native publication guard therefore yields only while the Plugin Check plugin is loaded inside the exact contiguous WP-CLI `plugin check` command. The exception does not apply to the WordPress editor, REST, cron, frontend requests or any other WP-CLI command. Plugin Check deletes its fixture in the same preparation lifecycle, and the exception changes no stored user event or public product behaviour. CI continues to run every stable Plugin Check category in strict mode; no check, warning or error is excluded.

## ADR-031: Event discovery remains on bounded WordPress metadata queries

**Status:** Accepted

Version 1 deliberately stores events as a custom post type with registered metadata and taxonomies. Its public lists, calendar windows and Events admin views therefore require `meta_key`, `meta_query` and optional `tax_query` arguments to order and select events by date, status, category and tag. Replacing these queries with a custom table would violate the accepted version-1 product and migration contract.

Every public query is bounded and paginated, exposes published password-free events only, and uses allowlisted criteria. Admin queries run only inside WordPress' paginated Events list. Narrow inline Plugin Check acknowledgements document these intentional query keys; no database or performance check is disabled globally. The decision must be reassessed if production scale requirements demonstrate that WordPress metadata storage is no longer adequate.

## ADR-032: The first public identity is Simple Events by MiMe

**Status:** Superseded by ADR-034

Before the first public release, the product name becomes **Simple Events by MiMe** and the canonical WordPress.org slug and text domain become `simple-events-by-mime`. The production directory, main plugin filename, translation catalogue and release archive use that slug. This avoids reserving a first-release identity that fails WordPress.org trademark validation and is the final public identity chosen by the product owner.

The rename is presentation and distribution metadata only. The `MiMe\WPSimpleEvents` PHP namespace, `WPSE_` constants, `wpse_` global identifiers, event post type, taxonomies, metadata, shortcodes, REST namespace, block names and Elementor widget identifiers remain unchanged so tester data and composed content stay compatible. Because the previous slug was never publicly released, no automatic-update migration is provided. Test installations must deactivate and remove the old plugin directory before installing the renamed package; retained event data will be recognized by the unchanged storage identifiers.

## ADR-033: Password protection also covers registered event metadata in core REST

**Status:** Accepted

WordPress core protects post content in its REST response but still adds registered `show_in_rest` post metadata to a published password-protected event. Those fields can contain an address, venue, schedule and external URLs and therefore belong to the protected event-detail boundary.

The `rest_prepare_wpse_event` adapter removes the complete `meta` member while WordPress still requires the event password. An authorized user requesting edit context retains metadata access so Gutenberg and other authenticated editors continue to work. Password-free published events keep their existing public core REST contract, while the plugin's calendar feed and public collections continue to exclude password-protected events entirely.

This response-time protection complements rather than replaces the central metadata authorization callback: that callback controls writes, while this decision controls disclosure. A real WordPress regression test covers both anonymous denial and authorized edit-context access.

## ADR-034: The pre-approval identity is MiMe Simple Events and Calendar

**Status:** Accepted

WordPress.org prereview identified the submitted `Simple Events by MiMe` name and
`simple-events-by-mime` slug as insufficiently distinctive because the generic
product terms preceded the owner's identifier. Before directory approval, the
public product name therefore becomes **MiMe Simple Events and Calendar** and the
canonical slug and text domain become `mime-simple-events-calendar`. The
production directory, main plugin filename, translation catalogue and release
archive use that slug. This owner-selected name places the established MiMe
identity first and describes both event publishing and calendar presentation.

The migration is limited to public identity, internationalization and
distribution metadata. The `MiMe\WPSimpleEvents` PHP namespace, `WPSE_`
constants, `wpse_` global identifiers, event post type, taxonomies, metadata,
options, capabilities, shortcodes, REST namespace, block names and Elementor
widget identifiers remain stable. Existing events and composed content are
therefore recognized after installing the renamed package.

The earlier slug was never approved or distributed through WordPress.org, so
there is no public automatic-update channel to migrate. Private test sites must
deactivate and remove the earlier plugin directory before installing version
0.2.3 under the new slug; the default data-retention policy preserves their
events and settings. The WordPress.org review reply must explicitly request the
new `mime-simple-events-calendar` permalink before approval.

## ADR-035: Development tooling pins the patched brace-expansion implementation

**Status:** Superseded by ADR-038

The current WordPress environment and linting packages retain transitive
`minimatch`, `glob` and `rimraf` branches whose declared ranges resolve to
`brace-expansion` releases affected by GHSA-mh99-v99m-4gvg. Their upstream
dependency ranges do not yet select the only patched release, while a forced
audit fix proposes unrelated breaking package downgrades.

The root development manifest therefore overrides this one transitive package
to `brace-expansion` 5.0.8. That release supports the repository's Node 20 floor
and exposes both CommonJS and ESM entry points. The override is acceptable only
while the full lint, build, test, WordPress smoke and browser journeys pass; it
must be removed when the direct WordPress tooling resolves to patched ranges.
Node dependencies remain development-only and are excluded from the production
plugin archive.

## ADR-036: Full block templates require a full block theme

**Status:** Accepted

WordPress enables the `block-templates` theme feature for both full block themes
and classic themes that contain `theme.json`. Feature support alone therefore
does not prove that the active theme owns block `header` and `footer` template
parts. Selecting the plugin block template in a hybrid classic theme can replace
its PHP `header.php` and `footer.php` with unresolved block template parts and
remove the complete site shell.

MiMe Simple Events and Calendar uses plugin block templates only when
`wp_is_block_theme()` identifies a full block theme. Classic and hybrid classic
themes use the bundled PHP templates, which call `get_header()` and
`get_footer()` and consequently preserve theme and Elementor Pro locations.
Internal native render blocks remain registered on every site, while the two
plugin template definitions are registered only for a full block theme.

An explicit PHP override under
`mime-simple-events-calendar/single-wpse_event.php` or
`mime-simple-events-calendar/archive-wpse_event.php` always wins before plugin
block-template discovery. A full block theme or Site Editor may instead override
the matching `single-wpse_event` or `archive-wpse_event` block template. The
release matrix must cover a classic theme, a hybrid classic theme with
`theme.json`, a PHP override, a full block theme and a block-template override,
and must assert the complete header/content/footer shell rather than event
content alone.

## ADR-037: PHP 8.2 is the public runtime floor from version 0.2.5

**Status:** Accepted

The minimum supported PHP version is lowered from 8.3 to 8.2 while the minimum
WordPress version remains 6.9. PHP 8.2 is still receiving upstream security
fixes at the time of this decision and represents a substantial share of active
WordPress installations that cannot use the plugin under the earlier metadata
floor. PHP 8.3 or newer remains recommended for site operators when their
hosting platform supports it.

The compatibility claim applies to the shipped plugin and to the complete
quality suite. Composer resolves development tooling against a PHP 8.2 platform,
and CI executes the PHP gates on 8.2 as well as the newer supported runtimes.
The WordPress compatibility smoke matrix runs its minimum WordPress target on
PHP 8.2. A metadata-only change without executable 8.2 evidence is not an
acceptable release.

This decision does not permit compatibility shims, conditional feature loss or
weaker security controls. PHP 8.1 and 8.0 remain unsupported because reaching
them would require broad production refactors of readonly classes, readonly
properties, enums and constructor defaults with disproportionately high
maintenance and regression cost. Historical release evidence continues to
describe the PHP version on which it was produced.

## ADR-038: The transitive brace-expansion override tracks patched releases

**Status:** Accepted

After ADR-035, a second high-severity denial-of-service advisory also affected
the previously pinned 5.0.8 release. The narrow root override therefore advances
to 5.0.9, the first release outside the new affected range. The architectural
boundary remains unchanged: this dependency belongs only to linting and local
WordPress tooling, is excluded from the production archive and may be overridden
only while all frontend, release, browser and WordPress compatibility gates pass.

The override is intentionally patch-specific instead of accepting npm's proposed
forced major upgrade of ESLint. It must continue to move to a patched compatible
release when a relevant advisory appears, and it must be removed once the direct
WordPress tooling dependency tree resolves safely without it. High or critical
audit findings are never ignored or allowlisted to preserve a green build.

## ADR-039: Post-release work starts with builder and presentation stabilization

**Status:** Accepted

Real-world use and exploratory testing after version 0.2.5 identified unfinished
presentation controls, an Elementor editor lifecycle gap, event-taxonomy archive
semantics, narrow-container behaviour and missing composite Gutenberg components.
The next feature release is therefore 0.3.0 and resolves those existing-product
gaps before recurrence, another page-builder adapter or a lower platform floor is
introduced.

The active ordered plan lives in `docs/ROADMAP.md`; completed historical backlogs
remain immutable evidence. Version 0.3.0 must preserve current event storage,
shortcodes, block names, widget identifiers and saved Elementor control IDs. It
may add bounded controls and dynamic blocks, but it may not duplicate event
queries, access decisions or presentation logic inside a host adapter.

Recurrence follows as a separate discovery and specification phase. No recurring
event implementation begins until an ADR defines series ownership, occurrences,
exceptions, edit scope, timezones, deletion and migrations. Divi 5 follows through
the shared renderer/query boundaries and remains optional. WordPress 6.9 and PHP
8.2 remain the supported floor; broader compatibility requires separate evidence
and must not weaken security or create conditional feature loss.

## ADR-040: Event taxonomy archives are complete, fixed-scope event collections

**Status:** Accepted

The public `wpse_event_category` and `wpse_event_tag` routes are known event-only
collections, but WordPress' default theme loop orders and labels them by post
publication date. They now reuse the public event visibility and start-date
ordering rules while preserving the term constraint already resolved by
WordPress. These archives intentionally use the `all` period in ascending order:
a taxonomy URL represents the complete public history of that term, independent
of the configurable upcoming-only landing-page preference.

The shared event archive renderer is used inside classic, hybrid and block-theme
shells. The general archive filters are omitted because a second category or tag
selection could replace or contradict the fixed route term. Taxonomy-specific
theme overrides take priority. Classic themes may then reuse the existing generic
PHP event-archive override; full block themes receive registered taxonomy-specific
fallbacks because WordPress does not reliably fall through from a plugin taxonomy
template to a theme's custom post-type archive template. Draft, private and
password-protected events remain excluded.

No global post-date, loop or search filter is introduced. Blog categories, post
tags, products and mixed WordPress search keep their native relevance, ordering
and publication-date semantics. Event-specific search presentation may be
reconsidered only behind a separately scoped contract that cannot alter non-event
results.

## ADR-041: Builder styling extends shared components through opt-in variables

**Status:** Accepted

Elementor presentation controls target the existing semantic event components and
shared CSS custom properties. New visual controls do not receive saved defaults;
Elementor emits a scoped value only after an editor selects one. Optional colors
that were not part of the existing native stylesheet remain undefined until then,
so themes keep ownership of typography and backgrounds on update. Existing widget
names, saved control IDs and shortcode/render output remain unchanged.

Cards, filters, controls, pagination, composite details and calendar interaction
states each have a stable target instead of sharing one broad button rule. Atomic
Featured Image and External Action widgets extend the shared field-widget style
section rather than introducing alternate markup or metadata access. The composite
Details widget uses the same image, summary and action targets.

Grid columns respond to the inline width available to `.wpse-events`, which is the
relevant constraint inside builder columns and theme containers. Browsers without
container-query support retain the established viewport breakpoints through an
explicit feature-detected fallback. No JavaScript layout observer or builder
dependency is introduced.

## ADR-042: Composite Gutenberg blocks are dynamic adapters over native renderers

**Status:** Accepted

The Event List / Grid, Event Calendar and Event Details components become
metadata-registered dynamic Gutenberg blocks. Their saved form contains only a
block comment and bounded attributes; public HTML is produced on every request by
the existing shortcode, query, context and presentation services. The blocks do
not copy an event query, calendar configuration, access rule or details template.

Block attributes use Gutenberg-native camelCase names and are translated through
one strict server-side adapter to the established shortcode contract. Collection
limits, layouts, periods, views, taxonomy slugs and booleans retain the existing
allowlists and bounds. An explicit Details source must be a published,
password-free event. A zero source may use an event supplied by block context;
editorial preview access then follows the current-event resolver rather than
silently falling back to another event.

All three blocks share the existing editor script, inserter category and bounded
public event/term choices. `ServerSideRender` owns loading, error and empty editor
states; no placeholder is serialized or emitted publicly. Frontend styles and the
calendar enhancement remain on-demand through their existing handles. Existing
atomic block names, serialized attributes and pattern content remain unchanged.

## ADR-043: Interaction controls remain bounded presentation state

**Status:** Accepted

The 0.3.0 interaction polish extends the existing list, calendar and complete
details contracts instead of introducing a second builder-only presentation
path. Event cards may hide title or date, bound excerpts to 1–100 words and use
an allowlisted H2–H6 title. Calendars may open on one validated Gregorian date,
hide individual toolbar groups and choose an H2–H6 fallback heading. Complete
details may hide established field groups, use an H1–H6 title and override six
short plain-text labels. Defaults reproduce the previous public output.

Visitor filtering remains a read-only GET interaction. A namespaced apply marker
distinguishes an intentionally empty visitor selection from an untouched initial
constraint. Reset removes only the current component's state and restores its
configured initial terms while preserving bounded, allowlisted state belonging
to other list or calendar instances. JavaScript enhancement mirrors that
behaviour without becoming required for filtering or fallback content.

All host adapters normalize into the same shortcode and renderer services.
External location destinations consistently open in an isolated new tab;
internal event links remain same-tab. Hiding every complete-details field emits
no empty public wrapper. These controls affect presentation only: event storage,
dates, timezones, eligibility, queries, feeds and structured data are unchanged.

## ADR-044: Recurrence uses one series post and a rebuildable occurrence projection

**Status:** Accepted

This decision supersedes the recurrence and custom-table exclusions in ADR-001,
ADR-005 and ADR-031 for development from 0.4.0 onward. Those earlier decisions
remain accurate historical contracts for released versions through 0.3.0.

The recurrence phase keeps one `wpse_event` post as the canonical series. Shared
WordPress content, taxonomies and event metadata remain on that post. A versioned,
revision-enabled recurrence definition owns the normalized rule, timezone,
segments, manual additions, exclusions and sparse occurrence overrides. Raw
RRULE input, duplicate occurrence posts and an externally hosted recurrence
service are not accepted storage models.

One plugin-owned occurrence table is introduced as a rebuildable read projection
for both recurring and one-off events. A one-off event has exactly one projected
occurrence. Public chronological collections, pagination, calendar windows and
occurrence routing will migrate to this common projection only after one-off
parity is proven. Search remains series-oriented. The event post and registered
metadata remain the source of truth; deleting or rebuilding projection rows may
never delete canonical event content.

Projection replacement is generation-based. New rows are built and validated
under a new generation before one event-level active-generation marker is
switched. Interrupted generation therefore leaves the previous complete
projection active. Queries are bounded, join only eligible event posts and their
active generation, and use prepared SQL at the custom-table boundary. Infinite
rules always receive both a time horizon and a hard occurrence cap.

Regular rules cover daily, weekly, monthly and yearly intervals with inclusive
end-date or occurrence-count bounds. A specific-dates mode, manual additions and
individual cancellations are included. Multiple simultaneous rule patterns,
hourly/minutely recurrence, patterned exclusions, tickets, external sync and a
separate page-builder body per occurrence remain excluded from this increment.

An occurrence has an immutable identity based on the series UID and its original
local recurrence slot. Moving it does not change that identity or public URL.
Sparse overrides may change its title, short note, featured image, dates, status,
venue, address and external actions; body content and taxonomies continue to
inherit from the series. Broad schedule edits preserve past occurrences and never
silently discard a modified future occurrence.

Editors choose **only this occurrence**, **this and following occurrences**, or
**the complete series** before editing. The selected scope remains visible and a
broad change previews added, removed, moved and exception-affected dates before
commit. Cancellation is reversible and distinct from permanent deletion.

Recurring public events receive a series overview plus stable leaf URLs for
individual occurrences. Canonical URLs, document titles, structured data,
sitemaps, cache context, Elementor, Gutenberg and REST must resolve the same
occurrence. Lists default to the next occurrence per series while calendars show
all eligible occurrences in their bounded window. The complete normative contract
is in `docs/RECURRENCE-CONTRACT.md`.

## ADR-045: The recurrence aggregate uses bounded canonical JSON metadata

**Status:** Accepted

The complete recurrence aggregate is stored under one protected, single-value,
revision-enabled post-meta key as a canonical JSON string. JSON is only the
WordPress persistence envelope: the versioned plugin-owned aggregate and its
strict codec remain the domain and schema authority. The key is not writable or
readable through core REST. Editor mutations must pass through a dedicated
capability-checked application service and replace the aggregate atomically.

An accepted value is decoded with exceptions enabled, bounded by a 2 MiB encoded
size and validated as the complete exact aggregate before use. Re-encoding fixes
root, nested and sparse-field ordering so semantically equal aggregates have one
stored representation. Invalid JSON, unsupported versions, unknown fields,
excessive collections and weak scalar coercion fail closed. PHP serialization,
raw RRULE strings and partial nested metadata are never accepted.

WordPress supports revision-enabled string metadata natively. A string envelope
also avoids the single-object metadata ambiguity in WordPress' revision-preview
filter while retaining one atomic value. Restoring a revision must mark the
derived occurrence projection dirty before any occurrence-aware public read can
resume. The current 0.3.0 public paths remain unchanged until aggregate writes,
revision restoration and projection rebuilding pass their complete integration
matrix.

## ADR-046: Recurrence saves are canonical-first and projection-complete

**Status:** Accepted

A recurrence mutation is one application operation with two ordered durability
stages. The capability-, post-, identity- and timezone-checked aggregate service
first replaces the complete canonical JSON value after setting the occurrence
index dirty. A separate coordinator then derives and activates one complete
bounded occurrence generation using the event status read from canonical metadata.
It never accepts request-supplied status as projection authority.

An unchanged clean aggregate is a no-op. An unchanged dirty aggregate deliberately
retries projection, making interrupted or previously failed builds repairable
without changing the rule again. If projection fails after canonical storage has
changed, the canonical value is not rolled back: the dirty marker remains and the
result reports both the projection failure and the fact that canonical storage
changed. Occurrence-aware reads therefore fail closed while the authoritative
editor state remains recoverable.

Projection accepts a complete empty window and activates its generation marker.
Every schedule segment must generate its effective seed, and each non-root anchor
must be generated by the preceding schedule. A seed moved earlier may move the
selected occurrence but later slots on or before its original anchor date are not
regenerated, preventing duplicate identities across the segment boundary.

Sparse exceptions are reconciled against bounded engine output. A date override
whose immutable original identity lies outside the requested window but whose
effective date moves into it receives an additional membership check and remains
visible. This path is capped at 25 inbound moves per complete build to prevent a
large aggregate from multiplying catch-up work. Missing membership, duplicate
identity, unsafe expansion or an excessive inbound set rejects the complete
generation; no exception is silently dropped or partially projected.

## ADR-047: Recurrence impact is identity-based and scope-validated server-side

**Status:** Accepted

The recurrence editor must select **only this occurrence**, **this and
following**, or **complete series** before it submits a proposed complete
aggregate. Scope is not a client-side hint. A pure application service validates
the structural mutation against that scope, builds current and proposed bounded
occurrence sets through the exact same projection builder used during saves, and
compares them by immutable recurrence identity.

The preview reports additions, removals, moves, status changes, source changes and
manual/exclusion/override impact in chronological order. Only-this edits cannot
change segments or another exception. This-and-following requires a generated
target and rejects any changed prior segment, prior exception or generated impact
before the target. Changed exception state without a row inside the explicit
bounded preview window fails closed rather than disappearing from the summary.

Broad schedule reconciliation retains modified slots by converting them to the
manual collection when their new rule membership disappears. Such a detached
slot deliberately keeps its original generated recurrence identity; only a new
manual addition receives `manual:{UUID}`. Because the public key derives from the
series UID and recurrence identity, the detached event keeps its established URL
while its projection source changes from rule to manual.

## ADR-048: Recurrence editor writes use canonical compare-and-replace

**Status:** Accepted

Every editable recurrence snapshot receives a deterministic SHA-256 revision
token derived from a plugin-specific context and its exact canonical JSON. The
absence of recurrence has its own one-off token. Tokens reveal no secret and are
used only to prove that preview and save began from the same canonical state.

The authorized persistence service validates the expected token before marking
the derived projection dirty. The WordPress aggregate adapter then performs the
actual race-safe write with the previous raw metadata value as
`update_post_meta()`'s compare argument. First-time recurrence uses unique
`add_post_meta()`. A changed value between preview and write returns a stable
stale-revision result and never overwrites the newer aggregate. Because derived
health is invalidated before canonical mutation, a race discovered at the final
compare may conservatively leave the event dirty; repair is preferable to a
window in which stale projection is falsely healthy.

## ADR-049: Recurrence edits require an authorized preview-confirm-save cycle

**Status:** Accepted

The recurrence editor uses dedicated authenticated `wpse/v1` routes for context,
impact preview and confirmed save. The canonical aggregate remains absent from
core REST and is exposed only to a user who can edit the selected event. Every
mutation accepts a complete exact aggregate, explicit edit scope and target,
bounded generation window and the revision loaded by that editor. WordPress REST
cookie authentication supplies its normal nonce protection; route permission
callbacks additionally recheck the event post type and mapped `edit_post`
capability.

Preview is server-owned. It runs the proposed aggregate through the exact codec,
scope validator and occurrence builder used by persistence, then returns a
bounded impact summary. The confirmation is an HMAC over the event, current user,
canonical revision, proposed aggregate, scope, target and complete preview
window. Save re-runs the preview, verifies that exact confirmation and finally
uses canonical compare-and-replace. A changed event, different user, altered
proposal, broader window or replay after a successful save therefore fails
without overwriting current state.

Because the custom recurrence route does not perform a normal post update, a
changed canonical aggregate explicitly requests a WordPress post revision after
the compare-and-replace attempt. This also happens when canonical storage changed
but derived projection failed, because that new canonical state remains
authoritative and repairable. Unchanged saves do not add a revision.

The first Gutenberg adapter deliberately exposes only **complete series**
schedule changes. It follows the site's configured week start, preserves the
difference between an ordinal weekday and the last weekday of a month, blocks
preview while ordinary post fields are dirty, and requires an exact impact
preview before apply. Localized numeric settings are normalized before date
arithmetic or strict REST submission. Series containing future segments or
individual exceptions remain locked until their occurrence-scoped editor is
available.

The context route may bootstrap a valid one-off event as a one-date comparison
aggregate, but does not store recurrence merely by being opened. Returning a
series to **does not repeat** remains a separate future operation because it must
select the surviving occurrence, update canonical one-off dates and remove the
aggregate under one explicit preview and concurrency contract.

## ADR-050: Disabling recurrence retains one explicitly selected occurrence

**Status:** Accepted

Disabling recurrence is a distinct destructive operation, never an empty or
degenerate recurrence rule. The editor must select one effective occurrence that
will survive as the canonical one-off event. Preview identifies that occurrence,
counts the other occurrences removed inside its explicit bounded window and
states unambiguously that every occurrence outside the preview window is also
removed. The existing aggregate revision, selected immutable recurrence identity,
window and authenticated user are bound into a dedicated confirmation signature.

Survivor discovery remains bounded but may not assume that the first schedule
anchor is recent. The editor starts near the site's current date for an active
or open-ended series, near the final bounded period for an already-ended series,
and falls back to the anchor period when the initial window is empty. It also
offers an explicit ISO-date search start so an editor can move the bounded window
to an old or distant occurrence. The loaded window, not an unsubmitted date-field
value, is bound into preview and save. Changing the search date clears the prior
selection and confirmation instead of silently retargeting either one.

Save rebuilds and revalidates that exact preview before changing state. It marks
the occurrence projection dirty first, prepares the ordinary event date, time,
timezone and status metadata from the selected effective occurrence, and then
removes the complete aggregate with an exact compare-and-delete against the
previewed revision. A stale aggregate or failed delete rolls back only metadata
that still equals the values prepared by this operation, so a concurrent change
is never overwritten. The small multi-key WordPress metadata transition is
therefore guarded by post locking, optimistic comparison and a dirty derived
index rather than represented as an unsafe healthy intermediate state.

After the aggregate has been removed, the normal one-off projector becomes the
only derived representation. Projection failure leaves the authoritative
one-off metadata intact and the index dirty for deterministic repair; it does not
recreate the old series. A successful canonical conversion explicitly creates a
WordPress post revision. No-op, rejected and stale requests do not create one.

## ADR-051: Occurrence override input is canonical before scope editing

**Status:** Accepted

The recurrence aggregate's strict domain codec is necessary but not sufficient
as a WordPress input boundary. Before an authenticated editor context exposes a
stored aggregate, and before any proposed complete aggregate reaches impact
preview, every plain-text, multiline-text and URL occurrence override must equal
its value after the corresponding WordPress sanitizer. The editor rejects rather
than silently rewrites a proposal so the exact aggregate signed during preview is
also the exact aggregate considered for persistence.

Date ranges, statuses and non-negative image identifiers retain their strict
typed domain validation. Rendering must still escape every override for its
eventual output context. This guard prevents stored HTML or normalization drift
from entering the future occurrence editor while keeping the recurrence domain
independent of WordPress globals.

## ADR-052: Occurrence editing starts from server-resolved effective and inherited state

**Status:** Accepted

An occurrence-scoped editor may not reconstruct inheritance from the visible date,
the first schedule segment or client-side aggregate inspection. After an editor
selects one occurrence from a bounded occurrence window, a dedicated authorized
read route resolves the immutable target against that exact window and returns the
current canonical revision, current effective occurrence, inherited occurrence,
existing sparse override and existing cancellation action.

Inherited state is derived by removing only the selected identity's override and
exclusion from an otherwise unchanged aggregate. A moved occurrence may have its
current effective date inside the selected window while its original inherited
slot lies outside it. The application therefore retries inheritance through one
identity-local one-day window. Manual and detached occurrences resolve that
fallback from their stored manual range before a generated-looking identity is
interpreted as a rule slot. Every expansion remains bounded.

This route is read-only and does not create an alternative persistence path. The
client preserves unedited sparse fields, constructs one complete aggregate and
continues through the existing scope-validated preview, signed confirmation and
compare-and-replace save contract. Removing an override field restores inheritance;
an empty sparse override is removed. Cancellation remains a separate reversible
exclusion. The selected window and revision returned by the server are the values
that must be carried into preview, preventing a changed search period or stale
editor from silently retargeting an edit.

## ADR-053: Only-this editing exposes reversible exceptions before content overrides

**Status:** Accepted

The first occurrence-scoped Gutenberg workflow exposes date/time, all-day state,
event status and reversible cancellation. Editors enter **only this occurrence**
explicitly, search one bounded period, select an immutable occurrence identity and
load its server-resolved current/inherited context before any field is editable.
The panel repeats the scope, captured timezone and selected occurrence. It never
infers a target from a visible date or silently widens the loaded window.

Date/time and status each have a named “use series” action. That action removes
the corresponding sparse override key instead of copying today's inherited value
into a new exception. Cancellation remains a separate reversible exclusion, not
a destructive deletion or an implicit status rewrite. Existing supported content,
location and image override fields remain byte-for-byte represented in the complete
proposal even though this first UI slice does not expose controls for them.

Every change must pass native-control validation, the ordinary-post dirty guard and
the existing impact preview before the signed save button is enabled. The save uses
the same complete aggregate, scope validator, confirmation and compare-and-replace
path as complete-series editing. A successful save reloads the same immutable target
from the exact selected window before another edit is allowed. If that refresh fails,
the UI reports that the save succeeded and requires an explicit reload rather than
misreporting a committed change as failed.

## ADR-054: This-and-following replaces the future schedule at one immutable boundary

**Status:** Accepted

An editor who chooses **this and following** selects one generated occurrence
identity after the root occurrence. The selected immutable identity becomes the
anchor of one replacement schedule segment. Every earlier segment remains
byte-for-byte canonical; the segment at that anchor, when present, is replaced,
and all later schedule segments are removed. This makes “following” mean the
complete future from the selected occurrence instead of silently stopping at a
previously scheduled future change.

Choosing the root occurrence is presented as a complete-series edit because both
actions would affect the same set. Manual occurrences, exclusions and sparse
overrides remain unchanged by the structural split. Before a proposal can be
saved, server-owned reconciliation must prove that each retained exception still
belongs to the proposed future schedule or detach the modified occurrence under
its existing identity. No exception may disappear because a future segment was
replaced.

New segment IDs are monotonic within the aggregate and never reuse a removed
segment ID. Replacing a segment already anchored at the target retains that
segment ID. The editor repeats the selected boundary, states that later scheduled
changes will be replaced, and requires the normal bounded impact preview before
save.

## ADR-055: The server constructs every this-and-following proposal

**Status:** Accepted

The **this and following** browser request contains only one selected generated
boundary, current canonical revision, exact bounded occurrence window and one
strict replacement schedule. It does not submit earlier segments, exception
collections, a series identity or a timezone. The server reuses the canonical
series timezone, proves that the selected boundary is an effective non-root
generated occurrence, applies ADR-054 and reconciles every retained exception.
Unknown keys, weak scalar values, manual identities, skipped identities, the root
identity and stale revisions fail before an impact confirmation can be issued.

The authenticated preview response returns the exact complete aggregate proposal
alongside its bounded impact and server signature. The established generic
recurrence save route remains the only persistence boundary: it decodes that
complete proposal again, rebuilds the impact, verifies the exact editor, event,
revision, scope, target and window signature, and performs compare-and-replace.
This avoids trusting a browser-side aggregate rewrite while retaining one audited
atomic save path and one replay/stale-state contract for every editing scope.

## ADR-056: This-and-following editing starts from generated inheritance

**Status:** Accepted

The Gutenberg boundary picker offers only effective `rule` occurrences after the
root identity. The root remains a complete-series edit; manual and detached
occurrences remain only-this edits. This prevents a visually date-shaped manual
identity from being presented as a valid generated split and mirrors the server's
authoritative membership checks.

After selection, the editor loads the authorized occurrence context and initializes
the replacement template from the inherited generated range, not from a sparse
date override on that one occurrence. It initializes the recurrence controls from
the schedule segment active at the selected identity. Existing overrides and
cancellations remain explicit exceptions and are reconciled by the server. The UI
therefore cannot accidentally turn one exceptional occurrence into the pattern
for every future occurrence.

The panel repeats the selected scope, captured timezone and immutable boundary,
warns that every later schedule segment is replaced, clears previews when any
boundary or field changes and blocks ordinary unsaved post state. It submits only
ADR-055's narrow request and applies only the exact server-returned proposal
through the generic confirmed save route.

## ADR-057: Occurrence content controls keep inheritance explicit

**Status:** Accepted

The only-this editor exposes every sparse presentation field already accepted by
the recurrence aggregate: title, bounded note, featured image, venue, address,
location URL, external event URL and external action label. The authorized
occurrence context returns a separate normalized `inherited_fields` snapshot from
the canonical series post. It never exposes metadata keys and never treats a
browser copy of series content as authoritative persistence input.

Each control carries explicit ownership state. Editing a field creates or updates
that occurrence's sparse key; **Use series value** removes the key. Empty venue,
address and URL values deliberately hide inheritance, while an empty title, note
or action label remains invalid. Featured-image ID zero deliberately hides the
series image. Browser limits come from the same PHP domain constants, but the
complete aggregate codec, WordPress canonical-content guard, capability check,
signed preview and compare-and-replace save remain authoritative.

The media picker uses WordPress' own editor and permission UI and is loaded only
for event block editors. All controls remain in the existing document panel;
there is no second post save, raw metadata endpoint or occurrence body. A content-
only change appears in the impact preview as an individual-field change even when
its date and status do not move.

Stopping recurrence retains the ordinary series post and, by the accepted
conversion contract, copies only the selected occurrence's effective date,
timezone and status. Individual occurrence title, note, image, location and
external-action values are removed with the aggregate. The destructive preview
states this explicitly instead of implying that those values are promoted to the
one-off event.

## ADR-058: Public occurrence presentation resolves through one exact identity

**Status:** Accepted

Before any public consumer switches to the occurrence projection, the shared
presentation boundary must resolve exactly one published, password-free
occurrence by its canonical event ID and stable public key. The lookup rechecks
the parent event, active projection generation and exact public key in one bounded
query. Zero rows mean no public context; duplicate, corrupt or inconsistent rows
fail closed.

The resolver loads the protected canonical recurrence aggregate, proves that the
projected recurrence identity and stored series UID derive the requested public
key, and applies only that identity's sparse override. Effective date and status
always come from the validated active projection row. Title, note, featured image,
venue, address, location URL, external URL and action label use the aggregate
override when present and otherwise inherit from one normalized series
presentation snapshot. Body, excerpt and taxonomies remain series-owned.

This increment exposes a request-local named presentation context only. Positive
and negative exact identities are cached for that request so multiple atomic
widgets reuse the same snapshot without repeated or divergent storage reads. It does
not register a rewrite, alter canonical URLs, switch list/calendar queries or make
recurrence publicly discoverable. Native templates, Gutenberg, Elementor, REST,
schema and sitemap adapters may migrate only after occurrence routing and their
complete parity tests use this same resolver instead of reimplementing override
logic.

## ADR-059: Occurrence leaf routing is an explicit development feature

**Status:** Superseded for activation by ADR-073

The virtual leaf route uses the configured event archive segment followed by the
canonical series slug, the fixed `occurrence` segment and one lowercase 32-byte
hexadecimal public key. Its dedicated query variable is registered only when the
strict boolean `WPSE_ENABLE_OCCURRENCE_ROUTES` constant is explicitly enabled.
Ordinary releases therefore cannot expose a recurring leaf accidentally while
template, builder, schema and SEO parity remain unfinished.

An enabled request must still resolve as the queried public event post and pass
the shared exact presentation provider. Malformed keys, missing or ambiguous
projection rows, nonrecurring events, private/draft/password-protected parents and
canonical-aggregate inconsistencies all become non-cacheable 404 responses. Core
canonical redirection is suppressed for any recognized occurrence request so an
invalid private leaf cannot reveal or redirect to its series URL.

The route controller retains one request-local resolved context for future native,
Gutenberg and builder adapters. Pretty permalinks use the documented leaf path;
plain permalinks retain the canonical series URL and add only the allowlisted
occurrence query variable. This increment does not yet change templates, document
titles, schema, sitemaps, REST output or the public collection read switch.

## ADR-060: Ordinary recurring-event saves cannot create a one-off projection

**Status:** Accepted

Once a non-empty canonical recurrence aggregate exists, its schedule owns the
event date range, all-day state and captured timezone. A normal WordPress post or
REST save may continue to update series-owned venue, address, external actions,
title, content, excerpt, featured image and taxonomies, but it cannot overwrite
those schedule fields or invoke the one-off projector. This prevents an ordinary
editor save from leaving one canonical recurrence aggregate beside a falsely
healthy one-row projection.

The ordinary event-status field remains the inherited series status. When that
value changes, persistence stores the validated status and marks the derived
occurrence index dirty; the next confirmed recurrence save repairs the same
bounded projection through the canonical recurrence coordinator. A status-neutral
series-content save does not dirty the index because those fields are resolved
live from the series context and are not duplicated in the occurrence table.

Every occurrence-level public query excludes a parent whenever the dirty marker
exists, even if an older active generation remains. That is intentional fail-safe
behaviour: temporary unavailability is preferable to stale dates or statuses.
The editor must make schedule ownership visible before public recurrence is
enabled; this server rule remains authoritative regardless of browser state.

## ADR-061: Native occurrence output derives from one shared presentation

**Status:** Accepted

An exact route context is converted once into the existing named event-
presentation shape. Effective title, date, status, note, featured image, venue,
address, location action and external action come from that context. The series
post continues to own body, excerpt and taxonomies. Invalid canonical URLs or
unformattable date values fail closed before native output is assembled.

The development-gated occurrence leaf uses this presentation for the bundled PHP
and block-theme fallback, the core document-title part, WordPress' core canonical
filter and the plugin-owned Event JSON-LD graph. Featured-image overrides render
only through WordPress attachment APIs; an unavailable attachment creates no
image markup or raw identifier. The occurrence note is escaped as bounded plain
text and never enters the post-content filter pipeline.

Elementor Theme Builder was initially bypassed until its event widgets consumed
the same current occurrence context. Once that adapter parity is present, an
applicable Elementor single location may own the leaf again; without a matching
location the exact native fallback remains authoritative. Core one-off routes and
explicit series selections remain unchanged. Third-party SEO canonical adapters,
sitemaps and REST remain separate gated work at this boundary; ADR-063 and
ADR-064 subsequently complete the REST leaf and supported SEO canonical filters.

## ADR-062: Host adapters distinguish current occurrence context from explicit series selection

**Status:** Accepted

Gutenberg and page-builder fields use one shared current-presentation resolver.
When a validated occurrence leaf is active and a component consumes the current
event context, that resolver returns the exact occurrence presentation already
used by native output and schema. If no occurrence leaf is active, it preserves
the established authorized current-event preview rules.

The existing explicit event identifier remains an explicit public series
selection. It never silently changes to the occurrence merely because the
component happens to render on an occurrence URL. A future additional context
selector may offer next or specific occurrences without changing that identifier's
meaning. This keeps static pages, query loops and editor previews deterministic
and preserves the saved 0.3.0 block and widget contract.
If an active occurrence cannot produce a valid canonical presentation, the
current component fails closed rather than falling back to potentially incorrect
series dates or occurrence-owned fields.

Elementor's reconstructed widget objects receive the same request-shared
resolver through its runtime service set. The existing twelve atomic widgets and
composite Event Details widget therefore follow the same current-versus-explicit
contract as Gutenberg. The Event Details shortcode shares that boundary because
the composite widget is intentionally a thin shortcode adapter. List and calendar
collection reads do not switch in this decision.

## ADR-063: Public occurrence REST leaves are versioned, exact and development-gated

**Status:** Accepted

The first public occurrence REST resource uses the new `wpse/v2` namespace and
one exact event-ID/public-key path. It is registered only while the same strict
development feature that owns occurrence routes is active. The existing
`wpse/v1/events` calendar feed and WordPress core event resource keep their 0.3.0
meaning; neither an event ID nor an existing response silently changes from a
series to an occurrence.

The controller delegates eligibility to the shared occurrence-presentation
provider and canonical URL builder already used by the native leaf. Missing,
private, password-protected, stale, ambiguous, dirty, corrupt or mismatched
identities all return one indistinguishable 404 response. The route is read-only,
has strict scalar argument schemas and performs no editor capability shortcut.

The version-one response is a bounded scalar presentation. It exposes the event
ID, stable public occurrence key, canonical URL, effective title, optional note,
effective date/status/image/location/action data and public category/tag names
and destinations. It deliberately omits recurrence identities, generation and
segment numbers, protected aggregate JSON, internal metadata keys, passwords,
editor confirmations and raw post content. Image URLs are resolved through the
WordPress attachment API; unavailable images become `null`. This contract is the
leaf reference for later collection, sitemap and cache adapters, but does not
enable occurrence discovery by itself.

## ADR-064: Supported SEO canonicals delegate to the exact occurrence route

**Status:** Accepted

When occurrence routing is enabled, one optional adapter filters the documented
canonical URL extension points for [Yoast SEO](https://developer.yoast.com/features/seo-tags/canonical-urls/api/),
[Rank Math](https://rankmath.com/docs/filters-and-hooks/frontend/meta-data/) and
[AIOSEO](https://aioseo.com/docs/aioseo_canonical_url/). WordPress accepts filter
registrations even when those plugins are absent, so this introduces no runtime
dependency, version check, class probe or activation notice.

The adapter reads only the occurrence route's already validated current context
and returns its strict HTTP(S) canonical. Ordinary pages, series roots, invalid
or unresolved leaves and unsafe canonical values preserve the SEO plugin's
original value exactly, including Yoast's supported `false` value. It does not
read query input, resolve an occurrence independently or add Open Graph, schema
or sitemap behaviour. Registration remains behind the same development gate as
the occurrence leaf so released 0.3.x output cannot change accidentally.

## ADR-065: Core occurrence sitemap discovery is bounded by the active projection

**Status:** Accepted

When occurrence routing is enabled, WordPress Core receives one dedicated
`occurrences` sitemap provider through its public sitemap registration API. The
provider lists only non-one-off rows from the active, clean projection generation
whose parent is published and password-free. A row is emitted only after the
shared public presentation resolver proves its exact event ID, public key and
canonical aggregate identity; corrupt or otherwise ineligible rows fail closed.

The provider uses the Core maximum-URL setting but enforces a plugin ceiling of
100 rows per database page. This preserves deterministic pagination and prevents
a filtered Core limit or a large projection from turning one public request into
an unbounded query or thousands of aggregate resolutions. Infinite schedules do
not expand during sitemap generation: only the finite coverage already present in
the disposable active projection can be discovered. One-off events remain in the
normal post-type sitemap and are deliberately excluded from this provider.

Entries contain only the strict HTTP(S) occurrence canonical. They omit
`lastmod`, because a recurrence aggregate and sparse occurrence overrides can
change without a reliable public modification timestamp; an inaccurate date is
worse than no optional date. Registration remains behind the occurrence route
development gate. SEO plugins that replace WordPress Core sitemaps need separate,
documented adapters and real-plugin qualification before public recurrence is
enabled; this Core provider does not pretend to cover those host-specific APIs.

## ADR-066: Occurrence leaves fail safe with a no-store cache policy

**Status:** Accepted

An occurrence public key remains stable when its date, status or sparse content
changes. Standard post-cache invalidation cleans the parent post object, but it
cannot guarantee that every full-page cache product discovers and purges all
virtual occurrence URLs. A validated occurrence browser leaf calls WordPress'
native `nocache_headers()` after exact route resolution and before template
output. It also defines the de facto `DONOTCACHEPAGE` constant used by WP Rocket
and comparable WordPress cache products, and invokes LiteSpeed Cache's documented
`litespeed_control_set_nocache` action. These exclusions remove the need to
discover and purge every virtual leaf after recurrence changes.

The policy applies only when the shared route has a valid current occurrence
context. Ordinary events, archives,
lists, calendars, sitemap resources and unrelated pages retain their existing
cache behaviour. Invalid occurrence identities already use the same Core no-cache
headers with their generic 404. The exact REST leaf retains WordPress REST's own
cache contract and is not changed by this browser-page policy.

This conservative boundary prioritizes correct event information over anonymous
full-page cache hits. It was qualified against WP Rocket's documented
`DONOTCACHEPAGE` handling and LiteSpeed Cache's public no-cache API on 25 August
2026. A host or CDN that deliberately overrides origin no-store directives is
outside the plugin's safe control. Re-enabling full-page caching would require
product-specific proof of purge coverage for moved, cancelled, edited, detached
and removed leaves; a stable URL or post-object cache flush alone is insufficient.

## ADR-067: Inactive occurrence generations are cleaned asynchronously and conservatively

**Status:** Accepted

Complete occurrence replacement intentionally leaves the previous generation in
the disposable projection table. Removing it inside the writer is unsafe because
another request may still be constructing a generation for the same event. The
projection therefore records an internal UTC creation timestamp on every row and
uses a separate bounded WordPress-Cron worker for later cleanup.

One cleanup batch may select and remove at most 100 rows. A row is eligible only
when its generation is no longer the event's active generation, its canonical
parent has no dirty projection marker and the row is at least 24 hours old. The
delete repeats those predicates after the bounded ID selection so an intervening
generation switch or repair cannot turn an active or dirty row into collateral
damage. Existing rows created before this schema field existed receive the safe
legacy value `0` and become eligible only when they are inactive and clean.

The worker uses single scheduled events rather than visitor-request cleanup. A
full batch schedules a continuation after five minutes; an incomplete batch
schedules the next maintenance pass after one day. Database or schema failure is
not reported as successful cleanup and uses the bounded retry delay. Deactivation
removes the scheduled hook but never removes occurrence data. Permanent event
deletion and explicit uninstall retain their existing, separate cleanup paths.

This is storage hygiene only. It may not repair canonical recurrence data, choose
an active generation, clear a dirty marker or make an unhealthy event publicly
readable.

## ADR-068: Occurrence health and repair share one canonical type-aware boundary

**Status:** Accepted

Administrators receive the same occurrence-index health summary on the event
settings screen and in WordPress Site Health. It distinguishes an unavailable
schema, an initial background build, public events that require repair and a
healthy index. The summary exposes only state and bounded aggregate counters; it
never lists event titles, recurrence definitions, internal identities or other
event content.

The initial migration and explicit administrator repair both delegate each event
to one type-aware repair service. That service loads the protected recurrence
aggregate first. A valid aggregate is rebuilt with the recurring projector and
the canonical inherited event status; the absence of an aggregate delegates to
the established one-off repairer. Corrupt aggregate data remains dirty and is
reported as invalid. It must never be mistaken for a one-off event or overwritten
with a one-row projection.

Recurring repair uses the same production horizon as the editor: the current
WordPress local date through 540 calendar days later, with the existing 1,000-row
cap. This is a derived read-model repair policy, not a canonical recurrence edit.
It does not change the aggregate, event dates, timezone, content, taxonomy or
publication state.

Manual repair selects only published, password-free events with a canonical start
and either no active generation or an explicit dirty marker. Each request handles
at most 25 events. Successfully repaired events disappear from the candidate set;
invalid or failed events remain fail-closed. Continuation therefore carries only
a bounded offset equal to the accumulated unresolved candidates, preventing one
bad event from trapping all later repairs without persisting event identifiers in
URLs or logs. A final health probe remains authoritative, so concurrent changes
can never turn an incomplete run into a falsely healthy state.

The action is available only through authenticated `admin-post.php`, requires
`manage_options` and an action nonce, and redirects with allowlisted bounded
counters. Background migration uses the same type-aware service but retains its
separate missing-generation selection contract.

## ADR-069: Recurring projection coverage is explicit and renewed with a safety buffer

**Status:** Accepted

An active generation token proves that one complete build was activated, but it
does not prove which local dates that build covers. Every successful recurring
projection therefore stores two protected canonical date metadata values: the
inclusive projection start and inclusive projection end, plus the generation
token that binds those dates to the active rows. One-off projections and
projection removal delete both values so stale recurrence coverage can never be
mistaken for current state. These values are derived state, are excluded from
REST and revisions, and never change the canonical recurrence aggregate.

Production builds cover the current WordPress-local date through 540 calendar
days later. A clean recurring projection is public-read ready only while its
stored start is on or before today and its stored end is at least 365 days after
today. Missing, malformed or shorter coverage is a repair gap and fails closed.
The 365-day minimum is not a new generation limit; it is the guaranteed forward
read window retained while maintenance catches up.

A dedicated WordPress-Cron worker checks at most 25 published, password-free
recurring events per pass. It renews a projection when its start is after today,
its end is missing, or fewer than 450 covered days remain. Successful rebuilds
disappear from the candidate set. Invalid or failed candidates remain dirty and
are skipped through the same bounded unresolved-offset strategy as manual repair,
so one event cannot trap later series. A full batch continues after five minutes;
an incomplete pass schedules the next check after one day.

The 450-day renewal threshold leaves an 85-day buffer before the 365-day public
minimum is crossed. This avoids rebuilding every series every day while allowing
substantial delay in low-traffic WP-Cron. Site Health reports only an actual
public-read gap, not routine buffered renewal work. Deactivation clears the
renewal hook and preserves all canonical and derived event data.

The projection store sets the dirty marker before changing any derived rows or
metadata. It writes recurring coverage before activating the generation, checks
the coverage-generation binding, clears dirty only after complete activation and
then checks the binding a second time. Projectors may add a failure marker but
never clear one after the store returns. Any partial write, concurrent mismatch,
activation failure or later concurrent mutation therefore remains dirty.
Recurring SQL reads also require the coverage-generation token to match their row
generation.

## ADR-070: Occurrence collections share one exact presentation bridge

**Status:** Accepted

Occurrence-aware lists, calendars, feeds and archives must paginate the derived
occurrence rows rather than WordPress posts. Repeated event IDs are valid and
must not be collapsed: each active row keeps its own date, status, stable public
key and canonical occurrence URL. Exact totals and page counts therefore remain
owned by `OccurrencePage`; no adapter may recalculate them from the number of
distinct parent posts it happened to render.

One shared collection presenter joins every already-authorized projection row to
its public series presentation. A one-off row inherits the normalized series
fields and retains the existing series URL. A recurring row resolves sparse
overrides from the canonical aggregate and receives the virtual occurrence URL.
The exact-route resolver and collection presenter share the same identity,
inheritance and URL builders, while the collection path consumes its already
validated row directly instead of issuing one additional projection query per
item.

The bridge fails closed for the complete requested page when any row cannot be
bound to a published, password-free parent, current canonical aggregate,
matching public identity or safe HTTP(S) URL. Silently dropping a corrupt row
would make totals, pagination and calendar counts dishonest; falling back to the
parent post date would reveal stale or semantically different data. The caller
may expose an empty or unavailable state, but may not mix legacy series dates
with an occurrence result page.

Existing public consumers remain on their one-off WordPress-query path while the
occurrence route feature is disabled. When the development gate is enabled, a
consumer may switch only after occurrence readiness is healthy and must use this
shared bridge. Archive routing requires a dedicated adapter because the native
main query cannot represent repeated parent post IDs; it may not emulate
occurrence pagination through a `post__in` query.
No visitor request expands recurrence or performs renewal.

## ADR-071: Native archives use an occurrence-backed WordPress templateshell

**Status:** Accepted

The native archive cannot paginate recurring output through `post__in`, because
WordPress collections represent posts and collapse or miscount repeated parent
IDs. When the occurrence feature and read-readiness gates are active, the archive
adapter therefore owns one exact occurrence query and stores its page in
request-local plugin state keyed by the main `WP_Query` object. Domain criteria
objects never enter WordPress query variables or cache-key serialization.

`posts_pre_query` short-circuits the redundant post SQL and returns one validated
published, password-free parent object for every occurrence row, including
repeated objects for one series. These posts are a routing and compatibility shell
only. The adapter assigns the occurrence total and total-page count directly and
sets `no_found_rows`, so Core does not overwrite those values with post counts.
The native renderer retrieves the stored occurrence page and uses the shared
collection presenter for effective fields, stable leaf URLs and cards.

If occurrence storage fails, a parent changes visibility between the projection
read and shell construction, or presentation cannot bind every row, the complete
page fails closed. No partial cards, parent-date fallback or dishonest pagination
is permitted. Empty page one remains a normal archive empty state; WordPress keeps
its standard paged-empty 404 decision. With either gate disabled, the established
one-off `WP_Query` archive remains byte-for-byte in control.

## ADR-072: Recurrence-owned schedule fields are replaced by an explicit editor boundary

**Status:** Accepted

Once an event has a non-empty protected recurrence aggregate, its ordinary
start, end, all-day and timezone metadata are bootstrap history rather than the
current series schedule. Showing those values as disabled reference controls is
misleading after a complete-series or future-segment change. The native Event
details metabox therefore replaces the ordinary schedule controls with a visible
notice that directs editors to the **Repeating event** document panel and its
three explicit scopes. The server-side recurrence ownership rule remains the
authoritative protection when JavaScript is absent or a request is forged.

The ordinary event-status control remains editable because it is the inherited
status of the complete series. Venue, address, external actions and other normal
post content also remain series-owned fields. Gutenberg mirrors only those
editable values into its REST save while recurrence owns the schedule. Enabling
recurrence updates the metabox state immediately through one namespaced editor
event; disabling recurrence reloads the editor and restores the ordinary schedule
controls. Existing classic-editor submissions retain canonical hidden schedule
values solely so an unrelated series-field save continues through the shared
validator without exposing a second schedule editor.

## ADR-073: Public occurrence reads are enabled by default for 0.4.0 qualification

**Status:** Accepted

The recurrence authoring, projection and read contracts now share one fail-closed
boundary from the editor through native archives, lists, calendars, REST,
Gutenberg, Elementor, schema and canonical output. Public recurrence therefore no
longer depends on the undocumented `WPSE_ENABLE_OCCURRENCE_ROUTES` development
constant. The 0.4.0 development branch registers occurrence routing and reads by
default. An explicit constructor decision remains only for deterministic tests of
the legacy one-off path.

Activation does not relax readiness or eligibility. Dirty, stale, incomplete,
ambiguous, unpublished, password-protected or corrupt occurrence state still
fails closed and never falls back to a parent date. Exact leaf pages remain
non-cacheable under ADR-066. WordPress Core supplies the bounded occurrence
sitemap. Replacement SEO products retain exact canonical parity, while dedicated
replacement-sitemap adapters remain optional follow-up compatibility work rather
than a security or data-correctness release gate.

Elementor Pro remains optional. Its single-template host continues to own the
document shell while atomic widgets resolve the same request-local occurrence
presentation. A real Elementor Pro release-candidate journey is required before
publishing 0.4.0, but does not justify keeping the implementation behind a secret
runtime constant.

## ADR-074: Schema upgrades schedule one late rewrite flush

**Status:** Accepted

Updating a plugin does not run its activation hook. The first release with public
occurrence leaves therefore cannot rely on activation to add the new pretty route
to WordPress' stored rewrite rules. A successful schema change records the current
validated event archive slug in the existing one-shot rewrite manager. Its late
`init` callback flushes softly only after the post type and occurrence rule have
registered, then deletes the marker.

A failed install does not schedule a flush. Re-running an unchanged schema does
not schedule one either. This makes the upgrade self-healing for default and
custom archive slugs without flushing on visitor requests indefinitely or asking
an administrator to resave Permalinks.

## ADR-075: Third-party canonical filters preserve nullable host values

**Status:** Accepted

SEO integrations do not share one strict canonical input type. Yoast SEO may pass
`null` while rendering an Elementor Theme Builder preview, even though ordinary
public requests commonly pass a string or `false`. The compatibility adapter
therefore accepts and preserves `string|false|null` when no exact occurrence is
active. A validated occurrence still replaces every supported host value with
its exact safe HTTP(S) leaf URL.

This is a compatibility boundary, not weak typing inside the occurrence domain.
Unknown structures remain rejected by PHP, and an unsafe generated URL still
preserves the original host value. Elementor previews must never fail merely
because an optional SEO plugin suppresses its canonical with `null`.

## ADR-076: Publishing an event repairs its occurrence projection synchronously

**Status:** Accepted

A transition from any non-public WordPress status to `publish` is the final point
at which a public event becomes eligible for occurrence reads. That transition
therefore repairs the event's bounded occurrence projection from canonical state
before the request completes, regardless of whether publication came from the
block editor, Classic Editor, WP-Cron or another WordPress-native workflow.

The hook is event-only and transition-only: unrelated posts and `publish` to
`publish` updates do no work. The shared type-aware repair service keeps corrupt
recurrence fail-closed, marks failed work dirty and uses the same bounded
production horizon as manual maintenance. Public requests may still use the safe
one-off fallback while a failed projection is repaired, but a successful ordinary
publication must not leave administrators with a manual **Repair occurrence
index** step.

## ADR-077: Occurrence-table queries use narrow documented Plugin Check suppressions

**Status:** Accepted

WordPress has no metadata or query API that can represent repeated event IDs with
exact occurrence pagination. The occurrence index is therefore a deliberately
small, rebuildable plugin-owned table behind dedicated read, projection,
maintenance and lifecycle adapters. Direct-database and no-cache warnings are
suppressed only on those exact calls: reads require current projection state,
mutations and destructive uninstall cannot return a cached result, and no other
production class may inherit those suppressions.

Dynamic read and cleanup SQL may originate only from `OccurrenceSqlQuery`. That
value object validates the complete internal template, accepts only `%d`, `%f`
and `%s`, proves one strictly typed value per placeholder and rejects every
unexpected percent sequence. The adapters then pass every value through a
literal `wpdb::prepare()` format before execution. Plugin Check cannot trace this
custom compiler and reports its final local SQL variable as unescaped, so the
corresponding warning is suppressed at the four execution calls with the exact
security invariant documented inline. Public eligibility, bounds and active
generation predicates remain mandatory in the query builders and their tests.

The legacy one-off calendar fallback intentionally sorts registered local date
metadata in a bounded WordPress query. Its slow-meta-value warning is likewise
suppressed only at the exact `orderby` value; recurring collections use the
indexed occurrence projection. These suppressions do not exempt the code from
strict official Plugin Check on every release candidate.

## ADR-078: Divi 5 is an optional native-module adapter over shared presentation

**Status:** Accepted

The 0.5.0 integration uses Divi 5's documented module metadata, PHP registration,
Visual Builder package and REST preview contracts. It does not render events from
raw post metadata, duplicate public queries or introduce Divi-owned event state.
Every module maps its allowlisted attributes to the existing context resolvers,
field renderers, shortcode renderers and component stylesheet.

The integration feature-detects Divi 5 APIs before registering modules or assets.
The dormant WordPress post-type allowlist filter is safe to register without Divi
because no absent host consumes it. The plugin never includes files from the Divi
theme, bundles licensed Divi code or makes Divi a Composer/npm production
dependency. Visual Builder assets load only in Divi's editor. Frontend assets
retain the component-scoped loading rules already used by Gutenberg, Elementor
and shortcodes.

`wpse_event` is registered through Divi's supported third-party-post-type filter.
That gives a site without an existing preference Divi's normal supported-plugin
default and exposes the native **Use The Divi Builder** workflow. Divi's saved
Post Type Integration option remains authoritative: an administrator who has
explicitly disabled Events stays opted out. Theme Builder event assignments do
not depend on enabling individual event content editing.

The Visual Builder must not infer access from its client state. Explicit event
selection remains public-only. Current draft previews require WordPress
capability checks and authenticated nonces through the preview boundary. Exact
recurring leaves resolve through `CurrentEventPresentationResolver`; a Divi
module may not fall back to the canonical series when an occurrence context is
invalid, stale, protected or ambiguous.

The editor bootstrap likewise localizes the current presentation and usable
document ID only after resolving the exact current post and checking `edit_post`
server-side. Divi's app state is never accepted as authorization. Public explicit
event choices remain bounded and password-free independently of that editorial
context.

The Event Title vertical slice proved the host boundary before the adapter grew to
all twelve atomic and three composite modules. Query-backed Visual Builder
previews use one capability-protected, bounded REST route; stale requests are
aborted and debounced. Dynamic calendar previews bundle the existing calendar
runtime only in the Divi editor and initialize it idempotently after insertion.
Because Divi fetches each module in a separate request, editor-only HTML IDs and
their local label/ARIA/fragment references are namespaced with Divi's stable
module identifier before insertion. Public server output remains unchanged.

Ordinary-page save/reload and editor/frontend parity are proven. A temporary All
Events Theme Builder body also proved current-context Event Title output for a
one-off event and an exact recurring leaf with an occurrence-only override; its
generic editor state remained non-sensitive and its public test content and
assignment were removed. Post-run inspection found unreachable derived rows for
the deleted series; ADR-079 hardens the lifecycle and the bounded worker repaired
that local state to zero orphans. Browser-flow confirmation therefore joins
protected-content denial, composite Theme Builder coverage, multi-instance
resilience, the supported Divi floor and the packaged compatibility matrix as a
mandatory release gate. D4 shortcodes and conversion support are not added: these
are new Divi 5 modules with no historical D4 representation.

## ADR-079: Event deletion uses two lifecycle guards and bounded orphan repair

**Status:** Accepted

Occurrence rows are derived state and must not outlive their canonical event.
The normal `before_delete_post` hook continues to mark the event dirty, remove all
of its generations and verify removal of projection metadata. A second
`deleted_post` guard repeats the table-only deletion after WordPress has removed
the post and its metadata. The second guard accepts only the deleted event object
provided by WordPress and refuses to purge an ID that currently resolves to a
post.

A concurrent projector verifies that the canonical event exists both before
mutation and after all rows have been inserted. If deletion wins that race, the
inactive generation is removed and never activated. The scheduled stale-generation
cleaner also treats an old row with no parent post, or with a parent of another
post type, as an orphan. Candidate selection and deletion remain age-gated,
ID-bounded to 100 rows and repeat the same mutable predicates at deletion time.
This gives existing installations a gradual repair path without an unbounded
activation query or visitor-request cleanup.

## ADR-080: Calendar view follows the configured responsive breakpoint after initialization

**Status:** Accepted

Calendar modules choose their configured desktop or mobile view at initial render
and continue following the same 599-pixel viewport breakpoint while they remain
mounted. A resize that crosses the breakpoint changes FullCalendar's active view;
ordinary size changes only repair its geometry. This distinction is required in
builder canvases, where one calendar instance can survive device-preview changes,
row resizing, duplicate/copy operations and undo/redo without being recreated.

The responsive observer is instance-local and is removed with the existing
calendar cleanup callback. It never infers a view from container width, because
the public component contract defines desktop/mobile modes against the browser
viewport. A packaged browser regression starts in month view, crosses into the
configured mobile list view and returns to a healthy month grid. Existing manual
Month/List choices may be replaced only when the viewport crosses that configured
breakpoint, matching the declared responsive settings.

## ADR-081: Confirmed recurrence saves project the production horizon

**Status:** Accepted

The recurrence editor's impact window and the public occurrence projection serve
different purposes. Preview and confirmation remain bound to the exact bounded
window the editor reviewed. After canonical persistence succeeds, however, the
derived generation is always rebuilt from the current WordPress-local date
through the shared 540-day production horizon defined by ADR-069. A future series
anchor therefore cannot become the stored coverage start.

Using the preview window for production made a valid future series fail the global
readiness check because its coverage started after today. Public lists, feeds and
archives then correctly fell back to the canonical parent and appeared to lose
repeated dates. A browser regression now applies a three-date future recurrence
and requires three unique occurrence URLs in both the calendar feed and native
archive. Projection-window failure keeps the canonical change, dirty guard and
specific projection error exactly as before.

## ADR-082: Divi modules preserve the current native wrapper and preset contract

**Status:** Accepted

All fifteen native Divi modules declare the wrapper settings exposed by Divi
5.11.1's own modules. The module metadata includes the current meta, advanced and
decoration keys, while retaining the legacy `htmlAttributes` advanced key already
used by the integration. This is an additive compatibility rule: saved module
names, event attributes, control paths and renderer inputs may not be renamed or
removed to follow a host metadata revision.

Style-capable module fields continue to use Divi's native font preset group and
style clipboard category. A repository contract compares every generated module
and the hand-authored Event Title slice against the same wrapper and preset shape.
This gives global presets, copy/paste and responsive host controls the metadata
they expect without duplicating Divi's styling engine or persisting plugin-owned
preset state.

The licensed Divi package remains an external qualification input and is never
copied into source or release artifacts. A real Visual Builder no-save pass must
still prove that the current package loads the module palette without JavaScript
errors. Device-button and global-preset interactions that browser automation
cannot activate reliably are recorded as manual host checks rather than inferred
from metadata alone.

## ADR-083: Native occurrence leaves expose bounded series context and neighbours

**Status:** Accepted

An exact occurrence leaf rendered by the plugin's native fallback includes a
small semantic navigation component after the event. It identifies the page as
part of a repeating event, links back to the canonical series page and links to
the immediately previous and next active public occurrence when those neighbours
exist. Neighbours are read from the active occurrence projection with two
permission-aware `LIMIT 1` queries; recurrence rules are never expanded during a
visitor request.

The current row's event ID, UTC start and stable public key define deterministic
chronological tie-breaking. Parent publication, password, active-generation,
coverage and dirty-state predicates are repeated for every neighbour read.
Malformed or unavailable derived state fails closed to the already-public series
link without exposing internal errors.

The component is native-fallback presentation, not forced page chrome. When
Elementor Pro or another supported Theme Builder owns the single location, that
builder keeps full ownership and the plugin does not append markup outside its
template. Atomic builder components for series navigation remain a separate
future product decision.

## ADR-084: The path to 1.0 closes discoverability before adding suite breadth

**Status:** Accepted

After the qualified recurrence and Divi 5 releases, the remaining pre-1.0 product
work prioritizes correctness, discoverability and consistent presentation over
copying the breadth of an event-management suite. The already-implemented post-
0.5 exploratory fixes are released first. The next minor release replaces raw
multiple-select visitor filters with a shared checkbox, active-chip, clear and
restore interaction that preserves the existing namespaced GET and no-JavaScript
contract across native, shortcode, Gutenberg, Elementor and Divi hosts.

Calendar color becomes optional editorial data rather than builder-owned CSS.
One strict category background color and one optional event override resolve
through explicit event, explicit assigned category, unambiguous assigned category
and component fallback precedence. Several different category colors never use
incidental term order. Public foreground color is derived for contrast; visible
title, time, status and legend/filter text prevent color-only communication.
Recurring occurrences inherit the series choice in this phase.

One-way Add to Calendar portability is the only competitor-gap candidate accepted
for a separate pre-1.0 phase under ADR-085. That phase does not accept recurring-
series export, subscriptions, inbound import or synchronization. Keyword search,
reusable venues/organizers, featured events, international timezone conversion,
community submission, maps, ticketing and attendee management are not 1.0
requirements. Version 0.9 freezes features and public contracts; version 1.0 may
follow only after upgrade, security, privacy, accessibility, performance,
documentation and supported-host qualification pass without an unresolved P1 or
P2 defect.

## ADR-085: Add to Calendar is an optional atomic one-event action

**Status:** Accepted

Add to Calendar is presentation chosen by the template author, not mandatory
event-page chrome. One shared renderer is exposed as a shortcode, dynamic
Gutenberg block, Elementor widget and native Divi 5 module. Each uses the existing
current/explicit event presentation resolver, supports exact occurrence context
and emits nothing for an unavailable or ineligible source. Builder and block
templates show the action only where their author places it. The plugin-owned
native fallback may show it only through one explicit global opt-in and never
appends it around a builder-owned body.

The bounded action offers a downloadable ICS snapshot and optional Google Calendar
and Outlook compose links for one public one-off event or one exact recurring
occurrence. Provider visibility, dropdown/button presentation and a short plain-
text label are allowlisted component settings; host design controls target shared
semantic CSS variables. Calendar destinations never receive unpublished content,
and external compose links use isolated new-tab behaviour.

Canonical recurring-series export, subscription feeds, inbound import and
external synchronization are excluded. Segments, manual dates, exclusions and
sparse overrides cannot always be represented truthfully by one RRULE. A stable
occurrence-aware UID, captured timezone, bounded escaped/folded text, safe content
headers, cache/privacy review and Apple/Google/Outlook interoperability tests are
release requirements for this phase.

## ADR-086: Filter modernization preserves transport and host identities

**Status:** Accepted

The 0.6 filter redesign changes semantic presentation, not public query meaning.
Existing shortcode attributes (`period`, `category`, `tag`, `filters`), native
archive request names, `wpse_N_*` and `wpse_calendar_N_*` namespaces and their
explicit apply markers remain compatible. The `wpse/event-list` and
`wpse/event-calendar` block names, `wpse-event-list` and `wpse-event-calendar`
Elementor widget names, corresponding Divi module identities, established
component classes and current `--wpse-filter-*` and `--wpse-calendar-*` fallback
variables are not renamed. New controls and variables may be added only through
the shared renderer and adapter layers.

Checkbox disclosures, active chips and clear/restore actions all serialize to
the same bounded GET state. An intentionally empty submitted selection remains
different from untouched initial constraints. Clear-all restores the configured
period while removing visitor term selections; restore-defaults re-applies the
component's initial term constraints and therefore appears separately when those
outcomes differ. Unknown, malformed and oversized request values remain ignored
or safely normalized at the established boundary.

Calendar colors are resolved presentation, not a filter and not eligibility
data. Builder-owned event colors remain the component fallback beneath explicit
event and deterministic category choices. No host may fork public filter markup,
choose the first category by incidental order or store arbitrary CSS in event or
term metadata.

## ADR-087: Progressive filter behaviour is component-responsive and optional

**Status:** Accepted

The shared server-rendered GET form remains complete and visible when JavaScript
is unavailable. When enhancement loads, a filter component whose own rendered
width is 599 CSS pixels or less uses one collapsed disclosure with a selected-
taxonomy count. Wider components keep the panel open. Escape closes an open
compact panel and restores focus to its trigger. This component boundary avoids
incorrect mobile behaviour when a narrow builder column sits in a wide viewport.

Category and tag groups receive client-side search only when they contain more
than 10 choices. Search changes presentation only, preserves checked choices in
view and uses server-supplied translated labels; it never adds query variables or
becomes required to reach an option. Each form owns independent enhancement state
and dynamic Elementor and Divi previews reinitialize through the same shared
module rather than duplicating host-specific filter logic.

Enhanced calendar submissions create normal browser-history entries. Back and
forward restore only the calendar's namespaced allowlisted values and refetch only
when that selection changed. No cookie, local storage, remote service or new
state-changing endpoint is introduced.

## ADR-088: Filter content and design choices share one bounded host contract

**Status:** Accepted

List and calendar filters expose the same optional category group, tag group,
automatic/horizontal/stacked layout, automatic/open/closed initial disclosure,
active-chip visibility, visual result-status visibility and bounded plain-text
labels in shortcodes, Gutenberg, Elementor and Divi. Existing saved components
retain their prior behaviour through explicit compatible defaults. Hiding a
taxonomy group makes its configured terms a fixed component constraint; a
forged matching query parameter cannot replace or clear that hidden constraint.

All builders style the existing shared filter markup through the same
`--wpse-filter-*` custom-property layer. Elementor assignments remain scoped by
its widget wrapper. Gutenberg and Divi accept only strict six-digit hexadecimal
colors and bounded integer pixel values, which one server-side value object maps
to allowlisted declarations. Invalid, oversized, unset or CSS-like strings emit
no declaration. Builder style data never enters event metadata, taxonomy
metadata, eligibility queries or the shortcode transport contract.

Shortcodes remain theme-inheriting and do not accept arbitrary CSS or style
attributes. Developers may target the documented stable semantic classes and
custom properties. The visual calendar result status may be hidden, but its
polite live region remains available to assistive technology so asynchronous
loading, empty and error states are never silent.

## ADR-089: Event color intent is explicit, revisioned series metadata

**Status:** Accepted

The optional 0.6 color choice is stored on the canonical event as one allowlisted
mode: `automatic`, `fallback`, `category` or `custom`. Automatic is represented by
the absence of color metadata so existing events remain migration-free. A custom
choice stores one strict normalized six-digit hexadecimal value. A category
choice stores one positive assigned event-category ID; inactive values are
removed when an editor switches mode. All three event metadata keys participate
in WordPress revisions and the existing allowlisted event-duplication workflow.
Occurrence rows and occurrence overrides never own color.

One optional strict six-digit hexadecimal background is stored as event-category
term metadata. Native category creation and editing validate the value before the
term write, then save or delete it only behind the event taxonomy capability and
a plugin nonce. Neither event nor term metadata accepts arbitrary CSS, alpha,
foreground colors or presentation markup.

Resolution treats the stored mode as authoritative. Custom and explicit-category
choices either resolve their valid value or use the component fallback. Automatic
uses a category color only when the set of valid assigned colors contains one
distinct value. An absent/removed assignment, invalid mode/value, or several
distinct automatic colors uses the component fallback and never term order. A
shared pure resolver normalizes every background and derives whichever of black
or white has the greater WCAG contrast ratio. Public adapters receive only that
bounded presentation value; FCR-6 owns calendar, occurrence, swatch and legend
integration.

## ADR-091: Compact month events use a decorative color dot

**Status:** Accepted

FullCalendar renders all-day and spanning month events as solid blocks, but
ordinary single-day timed events as compact rows. The plugin's custom text-backed
event content deliberately replaces FullCalendar's default content, so the
library's implicit dot is not a stable presentation boundary.

The plugin therefore renders one scoped decorative circular marker before every
compact month row. A valid resolved event color is copied to one fixed custom
property on that row; otherwise the marker uses the calendar component's existing
event-color fallback. The title remains ordinary inherited theme text, while
block events retain their contrast-derived solid presentation. Status and title
text remain visible, so the marker never becomes the sole carrier of meaning.

## ADR-090: Public color presentation is prepared once per bounded collection

**Status:** Accepted

Calendar feeds and server-rendered calendar fallbacks resolve color from the
canonical event, never from an occurrence or presentation override. One shared
WordPress adapter primes post metadata, object-term relationships and term
metadata for the complete bounded collection before invoking the pure resolver.
The resulting map is keyed by canonical event ID, so every occurrence in a
series receives the same deterministic presentation without query-per-item
behaviour. Component fallback colors are deliberately omitted from the public
feed: each calendar instance continues to own its theme or builder fallback.

Resolved colors use FullCalendar's bounded background, border and text fields.
Month view may use the solid presentation while list view and the no-JavaScript
fallback use an accent treatment. Title, time, status and category text remain
present, so color never becomes the only carrier of meaning.

Visible category choices receive a decorative swatch beside their existing text.
The optional calendar legend has three allowlisted states: `auto`, `show` and
`hide`. Auto suppresses the legend when visible category filters already explain
the same colors and otherwise shows the bounded set of colored public event
categories. Show forces that legend and Hide suppresses it. Shortcode,
Gutenberg, Elementor and Divi adapters expose the same setting and markup.

## ADR-092: Calendar portability resolves one public snapshot and defaults local

**Status:** Accepted

The 0.7.0 action resolves one immutable public one-off or exact-occurrence
snapshot before any provider formats it. A recurring series page, explicit
recurring-series selection, cancelled event, protected post or invalid projection
cannot fall back to another event or inferred next occurrence. This preserves the
established public presentation boundary and keeps recurrence expansion off
visitor requests.

The local standards-based ICS download is the only default provider. Google and
Outlook compose adapters are deliberate author opt-ins because clicking them
discloses the bounded public snapshot to that named external service. The plugin
does not contact either provider. Outlook's unauthenticated compose parameters do
not have a stable official contract comparable to RFC 5545 or Google's documented
one-off template link, so that adapter remains isolated, optional and explicitly
covered by release interoperability tests.

One event action uses a deterministic occurrence-derived UID, UTC timed values,
local all-day dates, inclusive-to-exclusive all-day conversion, RFC escaping and
UTF-8-safe 75-octet folding. Zero-duration events never receive an invented end.
Cancelled snapshots emit neither UI nor a downloadable cancellation object;
postponed snapshots remain truthful as tentative. The query endpoint accepts only
GET/HEAD, re-resolves public eligibility and returns no-store attachment responses
or a non-disclosing error.

One-provider output is a direct action. Multiple providers use either native
`details`/`summary` disclosure or a semantic action list without requiring
JavaScript. Shortcode, Gutenberg, Elementor, Divi and the off-by-default native
fallback reuse the same resolver, renderer, provider builders and scoped style
variables. The complete normative behaviour and test matrix are recorded in
`ADD-TO-CALENDAR-CONTRACT.md`.

## ADR-093: Version 1 freezes documented identities, not implementation classes

**Status:** Accepted

The 0.9 release-candidate cycle freezes the public WordPress content identities,
shortcodes, saved Gutenberg block names and attributes, saved Elementor widget
and control IDs, saved Divi module names and attributes, request variables,
custom REST resources, documented plugin hooks and documented semantic CSS
surface. Existing valid data and saved layouts keep their meaning throughout
1.x. Additive optional fields remain possible when their defaults preserve old
output; removal or repurposing is reserved for a later major version.

Internal PHP classes, derived occurrence-table storage, maintenance cursors,
editor-only transports, generated DOM IDs, third-party classes and undocumented
markup are not public extension APIs. Security and correctness fixes may reject
values that were already invalid under the normative contracts. The complete
inventory, deprecation policy and change procedure live in
`PUBLIC-COMPATIBILITY-CONTRACT.md` and are guarded against source drift.

## ADR-094: Release upgrades are qualified from immutable public packages

**Status:** Accepted

The 0.9 release-candidate matrix treats GitHub 0.2.3 and every later tagged
release as an automatic in-place upgrade source because those packages share the
canonical `mime-simple-events-calendar` directory and bootstrap identity. The
WordPress.org automatic-update history starts at 0.2.4. Releases 0.2.1 and 0.2.2
used the pre-approval `simple-events-by-mime` package identity and therefore keep
their documented manual handoff: deactivate and remove the old plugin while
retaining data, then install the current canonical package. They are not safe to
activate alongside the canonical package because both register the same storage
and WordPress identifiers.

Qualification downloads each historical GitHub release ZIP, verifies its pinned
published SHA-256 value and upgrades representative event, taxonomy, settings,
builder, recurrence, filter and color data inside an isolated WordPress site.
The current release package must create or retain the occurrence schema,
complete its bounded index migration, preserve canonical content and saved
layouts and schedule exactly its current maintenance hooks. Equivalent schema
releases remain separate cases so packaging or boot regressions cannot hide
behind a data-shape assumption. Downgrades and arbitrary development snapshots
are not supported upgrade paths.

Scheduled hooks are executable plugin state, not retained user data. Deactivation
and uninstall both clear every plugin-owned migration, generation-cleanup and
projection-renewal hook plus the disposable renewal cursor. Uninstall performs
that cleanup on every site even when the administrator retains events, terms,
settings, capabilities and the derived occurrence table. This prevents orphaned
callbacks when deletion is invoked outside the ordinary deactivate-then-delete
screen flow without weakening the default data-retention promise.

## ADR-095: RC3 turns security and privacy boundaries into executable contracts

**Status:** Accepted

The frozen 0.9 surface receives one current threat review and permission matrix
rather than extending the 0.2-era audit by assumption. Every custom REST route
must declare an explicit permission callback. Only the bounded calendar feed and
exact public-occurrence resolver may be anonymously readable; both must reapply
published, password-free event eligibility. Editor routes use the exact mapped
event or document capability, while browser mutations also retain their existing
WordPress nonce or REST nonce boundary.

Direct database access is not globally absent after recurrence. It is confined
to the five reviewed occurrence-table schema, projection, cleanup and read
adapters. They operate on a rebuildable derived index through validated table
identifiers, prepared typed values, bounded queries and parent-post visibility
predicates. A repository contract test fails if `$wpdb` appears in another
runtime file, if a REST route loses its permission callback, or if authored
runtime code gains visitor storage, telemetry, remote requests, unsafe execution
or deserialization primitives.

CI itself is part of the supply-chain boundary. Official GitHub Actions remain
pinned to immutable reviewed commits and move to their maintained Node 24
generations. Dependabot security updates may open reviewable remediation pull
requests but never merge automatically. Composer/npm audits, reproducible builds,
the complete source link and strict official Plugin Check remain release gates.

## ADR-096: FullCalendar 7 follows the stable 1.0 release

**Status:** Accepted; release numbering superseded by ADR-104

The feature-frozen 0.9/1.0 qualification retains the locally bundled and exact
FullCalendar 6.1.21 modules. A framework-major migration is not a release blocker
and must not be mixed into the accessibility, performance or publication release
candidates after the 1.x public surface has been frozen.

Version 1.1 is reserved for backwards-compatible fixes and small refinements
informed by real 1.0 installations. FullCalendar 7 is a provisional 1.2 work
package with a dedicated compatibility branch, bundle/licence review and complete
calendar, editor, accessibility and styling regression matrix. It may ship as
1.2 only when saved content, documented CSS targets and supported public behaviour
remain backwards compatible. If the upstream DOM, CSS or runtime migration makes
that impossible, the change moves to the next plugin major instead of weakening
the 1.x compatibility promise.

## ADR-097: Accessibility automation is scoped evidence, not conformance

**Status:** Accepted

The release-candidate browser suite uses exact development-only `axe-core`
4.12.1 under MPL-2.0 to detect WCAG A/AA regressions inside plugin-owned visitor
and editor controls. It is never loaded by WordPress at runtime and is excluded
from the release allowlist, so removing it later affects test tooling only.

Automation cannot establish full WCAG conformance. RC4 therefore retains
separate deterministic keyboard, focus restoration, reflow, enlarged text
spacing, forced-colors and reduced-motion journeys, plus manual screen-reader,
zoom, language, theme and supported-host inspection. Shared frontend renderers
are audited once at their production output boundary; Elementor, Gutenberg and
Divi remain responsible for their own editor shell while plugin-owned controls
and previews retain focused host regressions.

## ADR-098: Performance qualification uses bounded deterministic budgets

**Status:** Accepted

The 0.9 release candidate qualifies public read performance against an isolated
500-series, 5,000-occurrence fixture with deterministic taxonomy assignments.
The fixture plugin and its direct derived-row population are test infrastructure
only and are excluded from every release package. Production storage and write
contracts remain unchanged.

Hard gates protect query counts, result ceilings and serialized output size.
Median request execution time is also gated, but with deliberately broad ceilings
because shared CI hardware is variable and WordPress hosting is not controlled by
the plugin. The occurrence repository retains an exact two-query contract; shared
rendering paths receive higher fixed ceilings that still reject query-per-result
growth. Five measured requests follow one warm-up request so opcode and bootstrap
noise do not dominate the result.

No persistent public cache, transient or new index is introduced without an
observed failing budget and a separate invalidation, privacy and upgrade review.
Increasing a budget requires before/after evidence and a new decision; it may not
be used as a convenience response to a failing gate. The normative scenarios and
ceilings live in `PERFORMANCE-BUDGETS.md`.

## ADR-099: Development tooling uses maintained Node and patched Git imports

**Status:** Accepted

The October 2026 maintenance review moves local tooling to Node 24 LTS, matching
CI, and refreshes compatible dependencies. Production PHP requirements and
FullCalendar pins stay unchanged. The existing archive and brace-expansion
overrides move to patched 0.6.1 and 5.0.12 respectively.

The transitive Express query-string parser is pinned to patched qs 6.16.0 until
the parent dependency range selects it. The older WordPress stylistic lint
preset still selects selector-parser 6, so only that preset's parser is moved
to 7.1.6. Version 7 keeps the parser API and makes mutation during iteration
safe; the existing full CSS lint run verifies compatibility with our rules.
Remove these narrow overrides when upstream ranges select fixed releases.

`@wordpress/env` 11.11.0 still requests vulnerable simple-git 3 and imports its
default CommonJS function. A scoped override selects simple-git 4.0.2, including
argv-parser 2.0.1. The v4 release removes that default export. A small postinstall
patch changes only the two wp-env imports to the supported named export. Both
the upstream version and complete original file checksums are verified before
writing; unknown code fails installation instead of silently applying a patch.
No unsafe-operation option is enabled and no advisory is ignored. This patch
and its override must be removed when wp-env adopts the fixed API upstream.

The WordPress environment stays at 11.11.0 and its Playground CLI is retained
at the pre-maintenance 3.1.44 version with a scoped override. Newer environment
and CLI combinations produced authentication redirects, PHP request timeouts
and an inactive main plugin beside the browser fixtures on this Mac.
This is a compatibility hold, not an audit exclusion: its transitive security
updates, including proxy-addr 2.0.8 and qs 6.16.0, remain installed. Reassess the
pin with the full smoke and browser suites before adopting a newer CLI. No
timeout, assertion, security rule or release gate is relaxed for these updates.

The regression journey clones, fetches and checks out a disposable local Git
fixture through wp-env's actual source downloader. It fails with the unpatched
import and passes after patching. Normal lint, build, release, WordPress smoke
and browser checks remain required. All changed tools and the postinstall patch
are excluded from the production archive.

Upstream references: [simple-git v4 migration and fixes](https://github.com/steveukx/git-js/releases),
[selector-parser v7 migration](https://github.com/postcss/postcss-selector-parser/releases/tag/v7.0.0).

The remaining unpatched braces and sprintf-js advisories are not accepted risks
or audit exclusions. The high-severity braces finding continues to block release
until a supported fix or reviewed replacement is available; installation of
other security fixes must not be misreported as a clean full dependency audit.

Validation on 2026-10-13: clean `npm ci` and the complete dependency tree pass.
Composer validation and QA pass (777 tests), as do build, JS/CSS lint and all
82 tooling tests. All 35 browser journeys pass. The final clean installation
passes WordPress 7.1 and 6.9 smoke journeys on PHP 8.2, including the packaged
plugin on 6.9. Release verification and two byte-identical builds pass; every
archive entry still has the same content as the published 0.9.0 package.
The npm audit gate remains red: zero critical, twelve high and four moderate
dependency entries, all tracing to the two unpatched advisories above. The
full CI PHP matrix, Plugin Check and manual builder QA are not rerun for this
local tooling-only maintenance; this does not authorize a release.

### Follow-up: remove sprintf-js through the wp-env YAML dependency

Use a scoped `@wordpress/env` override for `js-yaml` 4.3.2. The installed
wp-env 11.11.0 uses this library only for `yaml.dump` in its Docker configuration
writer; it does not use the removed v3 safe-method aliases, JavaScript-specific
types or internal module paths. Version 4 uses argparse 2 and removes the
sprintf-js dependency rather than suppressing its advisory. Remove the override
once the upstream range selects a supported v4 release.

The compatibility risk is changed YAML serialization. A regression test calls
the real Docker configuration writer and reads its output back, checking service
ports, interpolated values, volume paths with spaces and generated Dockerfiles.
No Docker daemon or running environment is needed for this check. The high
braces advisory remains unresolved and the dependency audit must still report it.

Migration reference: [js-yaml v3 to v4](https://github.com/nodeca/js-yaml/blob/4.1.0/migrate_v3_to_v4.md).

Validation on 2026-10-14: clean installation and the complete dependency tree
pass, with sprintf-js absent. Composer validation and QA pass (777 tests).
Build, JS/CSS lint and all 83 tooling tests pass, including the Docker writer
test before and after the YAML migration. The npm audit still fails on twelve
high dependency entries, all from braces; critical and moderate counts are zero.
No security gate or lint rule was changed. Docker containers were not started;
the test exercises configuration generation only.

## ADR-100: Replace development-only braces with a reviewed depth-guard fork

**Status:** Accepted

The latest upstream braces 3.0.3 remains affected by GHSA-vfj7-8cjw-p6xm.
Even the current Stylelint release still depends on it through micromatch;
upgrading or removing lint rules is not a remedy. Replace only micromatch's
braces dependency with the exact npm alias
`npm:@dieub/braces-depth-guard@3.0.3-pn.3`. This preserves the existing matching
API while bounding brace/parenthesis parsing and recursive AST processing to
100 levels. Excessively nested input is deliberately rejected with an explicit
depth error rather than exhausting the JavaScript stack.

This is a recent third-party derivative, not an official upstream fix. The MIT
license and original attribution are retained. Its runtime, license and manifest
were compared byte-for-byte with tag `3.0.3-pn.3`, commit
`305a2e4bfe324bb53c336c1b03387ee1251c926f`. The published tarball has no install
scripts and retains the existing fill-range dependency. The reviewed runtime
diff adds bounded parsing/traversal, consistent option limits and parent-cycle
checks; it does not add network, filesystem or process operations. The package's
README still calls this version unpublished, but the npm artifact and matching
Git tag exist; the artifact, not that stale publication statement, was reviewed.

The fork has only a short maintenance history. Pinning the exact artifact and
its lockfile integrity prevents automatic adoption of future changes. Review
its maintenance and advisories during dependency checks. Remove the alias when
upstream ships a reviewed equivalent fix or micromatch removes the dependency;
rerun the regression suite and full quality gates before doing so. The removal
cost is one scoped override plus its lockfile resolution. Nothing is added to
the production plugin or its release archive.

The replacement must pass the published fork's compatibility suite, local
regressions that fail against original braces, and the real fast-glob file
selection path. Cover normal nested sets, ranges and escaping, excessive brace
and parenthesis nesting, direct deep/cyclic ASTs, and attempted depth-limit
bypasses. A clean audit alone is not proof of remediation: no advisory or gate
is ignored, and the depth regression must fail if the vulnerable implementation
returns. Expansion cardinality, very wide ASTs and arbitrary object getters are
outside this specific advisory fix; untrusted patterns remain unsupported as
application input. This dependency is used only by development tooling.

Sources: [upstream advisory](https://github.com/advisories/GHSA-vfj7-8cjw-p6xm),
[reviewed fork source](https://github.com/dieub/braces-depth-guard/tree/305a2e4bfe324bb53c336c1b03387ee1251c926f).

Validation on 2026-10-14: the fork's 799 tests pass. The local suite has eight
depth regressions that fail with original braces 3.0.3 and pass with the
replacement; ordinary matching and file selection pass with both. Clean
`npm ci`, `npm ls --all`, `composer validate --strict`, `composer qa` (777 tests)
and `npm run qa` (93 tooling tests, build, JS/CSS lint and audit) all pass. The
full npm audit reports zero vulnerabilities. `npm audit signatures` verifies
all 943 registry signatures and 249 available provenance attestations.

## ADR-101: Qualify FullCalendar 7 before implementing AI event management

**Status:** Accepted sequencing; AI implementation design remains proposed

**Date:** 14 October 2026

FullCalendar 7 takes priority over a future AI/MCP event-management extension.
ADR-096 still governs the feature-frozen 1.0 release, stabilization and the
backwards-compatibility gate for the calendar migration. This decision does not
renumber those releases or authorize a framework migration inside 1.0.

The [AI and MCP integration analysis](AI-MCP-INTEGRATION-ANALYSIS.md) defines the
functional options, current code boundaries, authentication constraints, safety
requirements and implementation gates. Research and planning may proceed now;
implementation follows FullCalendar qualification. No AI feature is part of the
current supported product, and no AI provider, MCP runtime or new public route
is added by this decision. A separate implementation decision must settle the
pilot transport, supported versions, persistence guarantees and enabled actions.

## ADR-102: Remove unnecessary migration waiting and clarify first-event setup

**Status:** Accepted

**Date:** 14 October 2026

The beginner-user rehearsal for 1.0 found that a fresh installation queues an
empty occurrence migration and keeps public recurrence unavailable until cron
runs. The scheduler may finish immediately when the existing bounded migration
candidate query finds no work. It must not process events during visitor requests
or bypass schema, table or public coverage checks. Existing candidates still use
the bounded background worker; failed projections remain guarded by readiness.

The same rehearsal justifies small editor guidance and wording improvements,
including readable recurrence-preview dates without converting their local wall
time. These are usability fixes within the frozen feature set, not an editor
redesign or additional integration. Release requires the existing quality gates.

## ADR-103: Bound the public coverage probe's query complexity

**Status:** Accepted

**Date:** 14 October 2026

The 1.0 profiling run measured the public coverage probe at 3,503–3,519 ms
within a 3,594 ms calendar-feed median on the 500-series reference dataset.
The combined WordPress metadata OR tree creates many joined aliases even when
there is no gap. It accounts for the previously failing hosted performance gate.

Split the public existence check into five bounded WordPress queries: missing
active generation, dirty state, invalid/missing coverage start, invalid/missing
coverage end, and invalid/missing coverage generation. Each retains the canonical
start restriction; coverage-window conditions remain recurring-only. Publication
and password restrictions apply to every query. Stop at the first match.
Background renewal keeps the combined predicate because it needs one ordered
candidate page. No direct SQL, persistent cache or privacy exception is added.

Keep all existing performance budgets and add an isolated coverage-probe gate.
Verify predicate equivalence against real WordPress metadata, including private,
draft, protected, one-off, dirty and malformed-coverage cases.

## ADR-104: Target FullCalendar 7 for 1.1 with owner testing before publication

**Status:** Accepted

**Date:** 15 October 2026

FullCalendar 7 is the planned 1.1 update, replacing the provisional 1.2 target
in ADR-096. Evidence-backed maintenance fixes may ship separately as 1.0.x;
a separate stabilization minor release is no longer planned. AI/MCP implementation
still follows FullCalendar qualification under ADR-101.

The compatibility, bundle/licence review and regression gates in ADR-096 remain
mandatory. A breaking migration requires a new plugin major instead of weakening
the stable 1.x contract. No release date is committed: allow time for the owner's
testing. For each update, provide a tested candidate and a concrete change summary,
then wait for the owner's explicit approval after testing before merging release
work or publishing to GitHub or WordPress.org. Automated qualification alone does
not authorize publication. This decision changes planning only.

## ADR-105: Adapt the existing calendar to locally bundled FullCalendar 7

**Status:** Accepted implementation; owner testing and publication approval pending

**Date:** 15 October 2026

The 1.1 candidate replaces the three FullCalendar 6.1.21 entry packages with
exact `fullcalendar` 7.1.2 and `temporal-polyfill` 1.0.6 pins. Both are MIT-licensed,
actively maintained upstream packages. Only the vanilla calendar, day-grid, list
and classic theme entrypoints are bundled. The Temporal implementation is required
by v7 and is bundled locally without installing a browser global. No premium
package, remote asset, new view or event-management feature is introduced.

The adapter translates the existing public feed's color fields to v7's semantic
colors and retains floating local dates. The public REST response, stored events,
block and builder settings, plugin-owned classes and documented CSS properties
remain unchanged. Upstream DOM classes are internal under the public compatibility
contract. Explicit local CSS replaces v6's injected styles and loads only with
the calendar. Theme and accessibility regressions are release blockers.

Removal cost is confined to the browser adapter, its bundled styles and build
tooling; event storage, recurrence and REST queries do not depend on Temporal or
FullCalendar. Follow the official JavaScript and CSS migration guides at
https://fullcalendar.io/docs/upgrading-from-v6-js and
https://fullcalendar.io/docs/upgrading-from-v6-css. Qualify navigation, filters,
multi-instance and builder lifecycle, color/typography controls, time zones, DST,
multi-day segments, mobile overflow, keyboard use and the no-JavaScript fallback.
Provide a local prerelease ZIP for owner testing; do not publish or merge it.

Divi's isolated app window receives a combined, locally generated stylesheet
containing the existing component styles and the v7 calendar styles. Its asset
hash includes that bundle. Preserve `.fc .fc-button` targets for already-generated
Elementor typography CSS. Replace removed `updateSize()` calls with v7's native
container observation while retaining the plugin's configured mobile-view switch.
Format visible list times from WordPress's existing bounded time-format options;
v7's condensed range output must not silently change those site preferences.

## ADR-106: Patch the development dependencies and retain reviewed brace guards

**Status:** Accepted, 26 October 2026

Update the existing transitive development resolutions from body-parser 1.20.8
to 1.20.9 and fast-uri 3.1.8 to 3.1.9 within their parents' compatible ranges.
These address GHSA-27r3-jxmh-p828 and the four October fast-uri advisories without
adding production dependencies, new overrides or changing the plugin's public
behavior. Regression checks must demonstrate safe compressed-request completion
and rejection of encoded schemes before and after the update. Both packages are
excluded from the release archive and browser dependency graph.

GHSA-vfj7-8cjw-p6xm was withdrawn on 23 October because the reported braces issue
was not considered practically exploitable. ADR-100's historical description of
an active advisory is therefore superseded by this status update. Upstream 3.0.3
still does not implement the existing depth-guard contract. Keep the exact
3.0.3-pn.3 alias and its regression tests; do not remove protections merely to
return to a clean audit under the upstream name.

The fork's GitHub repository and immutable source URL currently return HTTP 404,
so current maintenance cannot be confirmed. Its npm artifact remains available;
the integrity and all seven installed runtime files match the reviewed artifact.
This is a maintenance limitation, not evidence of compromise. Recheck source
availability during weekly monitoring. A replacement must preserve the guards
or undergo a separate documented contract review; no unreviewed fork upgrade or
downgrade is permitted.

Local Homebrew PHP installations are patched within their existing 8.2, 8.3 and
8.5 branches. This does not update Playground's separate WebAssembly runtime or
any hosted WordPress site. Re-run the normal PHP/npm gates and isolated WordPress
smoke/browser journeys. Owner testing and explicit publication approval remain
required for the unpublished 1.1 candidate.

The October maintenance smoke run exposed a pre-existing seasonal test bug:
the relative-date 09:30 Brussels fixture always expected UTC+02:00, even after
the autumn transition. Derive its exact date-specific offset with Node's Intl
timezone data, independently of the PHP renderer, and assert both the complete
visible label and exact JSON-LD timestamp. This repairs the test oracle without
loosening an assertion or changing production timezone behavior.

Sources: [body-parser advisory](https://github.com/advisories/GHSA-27r3-jxmh-p828),
[fast-uri advisory](https://github.com/advisories/GHSA-w74x-v6f9-j3xg),
[withdrawn braces advisory](https://github.com/advisories/GHSA-vfj7-8cjw-p6xm),
[PHP security notice](https://wordpress.org/news/2026/10/critical-php-security-release/).

## ADR-107: Qualify and publish the owner-tested FullCalendar 7 release as 1.1.0

**Status:** Accepted, 26 October 2026

The owner explicitly confirmed that FullCalendar 7 was tested and approved its
publication as 1.1.0, including the development-only maintenance in ADR-106.
This is the planned minor release, not a tooling-only 1.0.1 patch. Preserve the
tested FullCalendar 7.1.2 pin and public behavior; do not add untested upstream
updates during release preparation. Event data and settings require no migration.

Qualify an isolated checkout containing the exact approved work, stable version
metadata and regenerated translations. Add the published 1.0.0 ZIP to the existing
checksummed historical-upgrade matrix. All existing local and CI release gates,
including strict WordPress Plugin Check, remain mandatory. Publication approval
does not waive a failure. Publish the same verified package to GitHub and the
WordPress.org directory only after qualification completes.

## ADR-108: Preserve unknown timed ends without publishing a synthetic duration

**Status:** Accepted, 30 October 2026

A timed event with both end fields blank has an unknown end. Preserve an empty
canonical local end through editor saves, recurrence schedules, overrides and
occurrence projections. Keep normalized domain boundaries for existing internal
date arithmetic, but distinguish an explicitly supplied end from that fallback.
All-day events still have inclusive calendar dates, including a single-day event.

The owner confirmed that an unknown-end event stays upcoming through the last instant of
its local start day (normally 23:59:59). Use that boundary only in the disposable UTC query index;
never publish it as an actual end, calendar duration or structured-data value.
JSON-LD omits unknown ends and ambiguous legacy equal-start/end timed values.
ICS keeps DTSTART without DTEND and the existing provider-link restrictions.

Do not rewrite legacy equal-start/end metadata: the original editor intent cannot
be recovered reliably. Clearing both end fields and saving records the new
unknown-end semantics. No table schema change or bulk data migration is needed.
Tests must cover DST, persistence, recurrence round trips, period/window queries,
editor reloads and the absence of synthetic ends in public output.

## ADR-109: Bound development file matching and preserve the supported lint stack

**Status:** Accepted — 2 November 2026

Patch development-only qs from 6.16.0 to 6.16.1 for GHSA-6pq8-jhm2-2vcw.
For GHSA-3g3m-2fjr-6pw4, scope an exact glob 14.0.3 override to rimraf,
whose glob/globSync calls use the retained named-export API. For
GHSA-g3hv-75wg-m249, override only minimatch versions >=9 with exact 11.0.4;
these consumers already use the named-export API. Verify cancellation actually
stops directory reads, optimized pattern expansion respects its explicit bound,
normal matching remains correct and rimraf removes only selected fixture paths.
These overrides are temporary until the parent ranges accept repaired versions.

Do not substitute minimatch 11 globally: legacy minimatch 3 consumers require its
callable CommonJS export. The broad advisory range also flags 3.1.5, but its source
does not contain the reported optimizationLevel/firstPhasePreProcess algorithm.
Keep the audit findings visible, record this reachability assessment, and retain
normal/pathological matching regressions for that older API. This is not an audit
ignore or a claim that every minimatch version has been upgraded.

An isolated ESLint 10.14.0 / WordPress lint preset 28.0.0 resolution revealed
unsupported peer combinations: current import/react/jsx-a11y plugins still
exclude ESLint 10, and the selected Vitest lint plugin requires TypeScript >=6
while the existing TypeScript line is 5.9.3. Do not accept force/legacy-peer-deps,
remove rules or weaken the preset to complete that migration. ESLint 9's EOL
remains documented maintenance debt; continue the existing Dependabot PR #16
when the full preset has a supported peer graph. No plugin runtime, production
asset dependency, public version, host PHP or customer website changes belong to
this tooling maintenance. Keep ADR-099's wp-env patch and ADR-100's exact guarded
braces alias, including their regression coverage.

## ADR-110: Preserve calendar defaults and existing free-text event addresses

**Status:** Accepted — 5 November 2026

For the 1.1.2 patch, omit FullCalendar semantic color properties entirely when
the stable feed has no valid color. Explicit undefined is not absence: version 7
normalizes it into a CSS value that overrides component defaults. Preserve
resolved event/category colors, dates and the public feed contract.

Keep the single free-text address input and all existing metadata. Emit a
nonempty effective address as a PostalAddress with the complete address in
`name`, as illustrated by Google's Event documentation. Retain Place.name for
the venue, omit empty address objects, and never infer structured parts or a
country. Visible output and JSON-LD use the same resolved event/occurrence.
There is no migration, automatic parsing or new saved field. Separate address
inputs are deferred until a concrete need justifies their compatibility cost.

Reference: https://developers.google.com/search/docs/appearance/structured-data/event#structured-data-type-definitions
Prepare a local tested candidate for owner testing under ADR-104; this decision
does not authorize publication.

## ADR-111: Run the complete browser matrix in two isolated CI shards

**Status:** Accepted — 5 November 2026

The 1.1.2 matrix contains 42 browser journeys. Two GitHub runs reached the
unchanged six-minute aggregate limit after 41 and 40 successful tests, while
the complete local matrix passed in 4.9 minutes. No individual assertion failed.
An intervening attempt was cancelled during slow Ubuntu font downloads before
the tests started.

Use Playwright's native file-level sharding across two independent GitHub
machines. Each machine retains one worker, no retries, all existing per-test
timeouts and the six-minute process limit. Both shards must pass; together
they must contain every discovered test exactly once. Keep the unsharded local
command and all test assertions unchanged. Independent disposable WordPress
sites prevent concurrent mutation of shared editor fixtures. This adds CI setup
cost but does not change the installable plugin or its acceptance coverage.

Reference: https://playwright.dev/docs/test-sharding


## ADR-112: Qualify November dependency maintenance without publication

**Status:** Accepted for local implementation — 19 November 2026

The owner requested necessary updates and verification after dependency monitoring.
Scope this candidate to the reported development security fixes and compatible
calendar patches. Resolve Playground storage's isomorphic-git dependency to the
first patched 1.38.6 release for GHSA-9qw7-j9xw-fv9c, GHSA-cw2g-2vwq-88w6 and
GHSA-96wc-2m84-2cj7. The current upstream storage package still pins 1.37.6;
review its embedded internals separately, preserve ADR-099 and ADR-100, and do
not treat a clean lockfile audit as proof that embedded code is fixed. Remove
the scoped override once upstream supplies a reviewed compatible fixed version.
Use the existing Dependabot PR #29's fast-xml-parser 5.12.0 fix rather than
creating a duplicate proposal. Both packages remain development-only.

Update the existing MIT calendar dependencies to fullcalendar 7.1.5 and
temporal-polyfill 1.0.8. Preserve the public API, stored data, default and explicit
colors, timezone contract, bundled-only assets and supported month/list views.
Upstream changes affect layout, accessibility and date handling, so qualify
these with the existing full browser suite and targeted regressions. Refresh
the existing calendar proposal #17 when GitHub delivery is authorized.

This work prepares an unpublished candidate for owner testing under ADR-104.
It does not authorize a merge, push, release or customer-site updates. Local PHP
security patches may be installed when officially available, within the existing
supported branch; never substitute prerelease PHP or assume hosted sites match.

Review found that Playground 3.1.44's own GitTree parser accepts reserved path
components independently of its isomorphic-git dependency. Apply the upstream
1.38.6 reserved-name policy to that parser in ESM and CJS with version and exact
source checksums, atomically validating both inputs before any write. Unknown
source must fail installation. Regression tests exercise both real parsers and
normal filenames, plus checksum refusal and idempotence. The bundled isomorphic
Git entrypoints used here are indexPack and readObject with format: content in
an in-memory filesystem; checkout and symbolic-ref resolution are not bundled
entrypoints. The upstream npm override protects the separately installed API.
Retain all MIT attribution; remove the parser patch after reviewing an upstream
fix with equivalent behavior. No package code is copied into the plugin ZIP.

The XML lock update resolves 5.12.1, the current compatible patch after PR #29's
5.12.0. Refresh that existing proposal on delivery. The local package is explicitly
1.1.3-beta.1 to distinguish it from the public, unchanged 1.1.2 release.

Use the official WordPress 7.1.5 security release for the default local site
and current-line CI smoke/performance target. Keep the isolated 6.9 minimum
and checksummed historical-upgrade baseline to prove backward compatibility.
This changes future development/test environments only, not customer websites.
Source: https://wordpress.org/news/2026/11/wordpress-7-1-5-release/

Security sources: [checkout symlink guard](https://github.com/advisories/GHSA-9qw7-j9xw-fv9c),
[reserved Git tree names](https://github.com/advisories/GHSA-cw2g-2vwq-88w6),
[circular refs](https://github.com/advisories/GHSA-96wc-2m84-2cj7),
[XML stop-node parsing](https://github.com/advisories/GHSA-474x-hrwr-fgx4).


## ADR-113: Publish the owner-approved maintenance candidate as 1.1.3

**Status:** Approved for final qualification and publication — 19 November 2026

After delivery of the qualified 1.1.3-beta.1 candidate and change summary, the
owner explicitly instructed “laten we live gaan”. This authorizes GitHub and
WordPress.org publication under ADR-104 without another approval round. Promote
the exact candidate to 1.1.3; change only release metadata and qualification
documentation. Require the full hosted Quality workflow, strict Plugin Check,
package verification and public artifact verification before reporting success.
The combined release incorporates and supersedes the narrower existing XML
update proposal #29 and obsolete pre-v7 calendar proposal #17; do not open
duplicate dependency-only proposals. No additional runtime update is included.

## ADR-114: Optional draft-only MCP pilot for 1.2.0

**Status:** Accepted for local beta implementation — 20 November 2026

The owner requested an updated analysis and a testable 1.2.0 candidate, explicitly
without publication, and selected Codex on their computer as the first client.
Start from released 1.1.3. No push, merge, tag, release or deployment is authorized.

Register five private WordPress abilities (context, search, get, terms, create
draft) and expose them only on the dedicated `wpse-events` adapter server. Use
the separately installed official MCP Adapter 0.7.2, exact-version gated for
this beta; GPL-2.0-or-later, maintained by WordPress contributors, no production
Composer dependency. Removing the adapter removes the connection, not events.
`meta.public`, `meta.show_in_rest` and `meta.mcp.public` stay false. Every callback
rechecks site opt-in and capabilities, including retries. No arbitrary REST
route, meta dictionary, post type, author, status, publication or update action.

Opt-in is managed through Events > Settings. On explicit enablement, register
a new `wpse_ai_assistant` role with read, event-create/edit-own, term assignment
and `wpse_use_ai`/`wpse_create_ai_drafts`; never augment existing users or roles.
An administrator assigns a separate account. Private/password-protected events
and other users' drafts are excluded even for administrators. Reads return
public events or the caller's own drafts in separate bounded scopes.

Create uses the existing core REST route and MiMe validation/persistence hooks.
Require an explicit all-day choice and a dated request key; preserve missing
ends and site timezone, reject foreign timezone and invalid/DST wall times.
Descriptions are plain text converted to safe paragraphs, with shortcode
brackets encoded. Existing terms and readable image attachments are allowed;
no downloads, builder data or recurrence writes. Verify stored values afterward.

Use atomic insert-only reservations, never a transient or title match.
Keys are `YYYY-MM-DD:UUIDv4` in UTC, accepted for seven days; new reservations
require today's date. Bind request hashes to site, actor and normalized input.
An existing result is re-read with current permissions. Pending/uncertain writes
never retry automatically, even after a timeout. Different input conflicts.
Reserve one of 50 daily site-wide slots before claiming a request; losing
claimants release their slot. Persist only hashes, actor/ID/status and dates.
A cursor-driven daily cleanup processes expired days in bounded batches;
disabling preserves reservations until expiry, uninstall removes operational
records and the opt-in regardless of event retention, and deactivation stops cron.
No new table or universal exactly-once/rollback claim.

Qualify the official adapter with HTTP JSON-RPC, WordPress authentication and
a bounded Codex connection profile. HTTPS is required away from loopback; no
tunnel or customer site is configured. Model interpretation remains owner
acceptance work; deterministic protocol tests do not pretend to be an LLM test.
The core plugin remains usable with the adapter absent and integration disabled.

WordPress 6.9's actual registry rejects underscores in ability names. Therefore
the qualified names use `wpse-events/…`, not the preliminary `wpse_events/…`
proposal. This is required by the external API grammar; PHP globals, options,
capabilities and hooks retain the `wpse_` prefix.

### Reservation proof correction

Inspection of WordPress 6.9/7.1.5 `add_option()` found an INSERT with ON DUPLICATE
KEY UPDATE, so its preflight existence check is not a cross-process reservation.
The API-only prototype is insufficient. `AiAtomicOptionClaim` is a narrowly
approved additional database boundary: one prepared INSERT IGNORE into the
WordPress-owned options table, only for validated `wpse_ai_` reservation/slot/
cursor keys and internally constructed hashes/status records. The unique
option_name index arbitrates claims; cache entries are invalidated after insert.
All reads, updates and deletion continue through WordPress APIs. No raw input
is serialized and no new table is introduced. Tests must interleave at the
actual SQL execution boundary and prove the losing claimant cannot overwrite
the winning result or create a second event.

The beta intentionally supports single-site WordPress only. AI access fails
closed on multisite pending a separate network qualification; ordinary MiMe
events remain unaffected.

### Local test database qualification correction

Playground 3.1.44 defaults to six PHP/SQLite workers. A retained failing test
showed two distinct ordinary `/wp/v2/posts` writes (outside MiMe event hooks)
returning HTTP 201 and the same ID, with only the second title persisted. Thus
its parallel database behavior cannot qualify this feature. Use one worker
for the disposable owner demo and retain the deterministic SQL-boundary race
test. Require the identical full MCP suite in Docker-backed WordPress/MariaDB
for true HTTP concurrency; both CI baseline jobs use that mode. This is an
explicit development-environment correction, not a weakened concurrency
requirement or a production code workaround. The runtime archive is unchanged.

## ADR-115: Maintain the local pilot for WordPress 7.2

**Status:** Accepted for local testing, 15 December 2026.

Keep the unchanged 6.9 minimum and exercise 7.2 as the current baseline.
Require the separately installed official MCP Adapter 0.7.3 with a verified
archive digest. Requalify all five tools, private reads, draft replay,
revocation and uninstall on both baselines. Do not broaden AI permissions,
change stored events, ship the adapter or publish this beta.

Playground 3.1.68 supplies a fixed Git library, so remove the Git override.
Inspection found a separate GitTree class in each bundle that does not use
the library’s full reserved-name policy. Retain the ADR-112 checksum gate and
extend its guard to NTFS stream aliases. Exercise both real parsers and the
installed Git library. Update the vulnerable glob,
minimatch, ws and cross-spawn resolutions (Dependabot #32). Keep the scoped
braces depth guard. These are development tools only.

Restrict the retained Playground demo to loopback, replace its predictable
administrator password and keep all credentials outside the checkout.
Avoid disrupting ordinary WordPress or sharing credentials between test runs.
The local test database is disposable. Docker remains the concurrency gate.

### Preserve strict input before WordPress 7.2 sanitization

The new ability preparation step can coerce a JSON string to a boolean or
integer before the execute callback sees it. Reject noncanonical types in
the WordPress validation filter for the five MiMe abilities only, preserving
earlier failures. Retain the existing callback checks for WordPress 6.9 and
direct invocation. Native WordPress, other abilities and valid drafts must
be unaffected. Test the original wire types through HTTP as well as PHP.

### Preserve active calendar tabs in forced colors

The WordPress 7.2 browser fixture rendered the active month tab at 1.02:1
contrast with forced colors. Use the paired system button colors for the
calendar's active controls in this mode and underline the selected view.
Keep normal theme colors, focus outlines and the full accessibility check.

## ADR-116: Prepare optional editing and publication for 2.0.0

The owner tested draft creation followed by native editing and publication.
For 2.0.0-beta.1 extend the dedicated MCP server with update-event and
publish-event. Keep both switches off on upgrade. Limit edits to the
connection's own one-off drafts. A separate publisher role and live switch
allow publication of an existing draft and confirmed edits of its public
version. Publishing is a separate command with no content fields. Require
a fresh event version and an explicit live confirmation. A boolean conveys
client intent, not independent evidence of human consent. WordPress account
rights also apply outside MCP. Never promote existing accounts automatically.

Use native REST saves, existing date validation and the shared daily request
budget. Reuse ADR-114's insert-only claim for a short per-event mutex because
add_option can overwrite a concurrent claim. Release it on completion and
clean up abandoned claims with their request. Check the version and editor
lock again immediately before the post update. Other plugins and native
writers do not share this mutex, so this is not a database transaction.
Protect rich layouts, recurring events and other authors. No deletion,
bulk operations, uploads or scheduling. The public target is 2.0.0, subject
to beta testing, release gates and owner approval.

## ADR-117: Promote the reviewed 2.0.0 beta to the public release

On 15 December 2026 the owner authorized publication to GitHub and WordPress.org
after receiving the candidate, test results and revised listing. Promote the
reviewed beta with release metadata and documentation changes only. Keep the
default-off permissions and the same adapter version. Compare the runtime
against the reviewed ZIP and require the complete release gates before merge
and publication. See [the release report](QA-REPORT-2.0.0.md).

## ADR-118: Qualify two MCP Adapter releases for MiMe 2.0.1

25 December 2026. Preserve 0.7.3 and add official WordPress MCP Adapter
0.7.4, which masks callback exception details. Keep exact version checks and
require the adapter class. Refuse missing, malformed, prerelease and unknown
versions. Show a distinct settings message for an unsupported active version.
Keep the existing endpoint, protocol negotiation, roles, three opt-ins,
private event protection and confirmation rules unchanged. No data migration.

Pin both release ZIP digests in the development manifest. Test both against
WordPress 6.9 and 7.2, including authenticated Docker concurrency, first with
the old adapter and then the new one. Use 0.7.4 by default for local tests.
Review the adapter changelog, security notices, upstream checksums and Abilities
API compatibility weekly. New versions require explicit qualification. Do not
contact a registry or change another plugin at runtime.

Update local PHP and Node patch versions, refresh the development CSS parser
and semver resolutions, and retain ADR-100's reviewed fork. Keep bundled
calendar libraries unchanged. Include the verified 2.0.0 ZIP in upgrade tests.
Prepare a local beta only. No public release or deployment is authorized.

## ADR-119: Release MiMe 2.0.1

On 25 December 2026 the owner authorized publication of the reviewed
2.0.1-beta.1 to GitHub and WordPress.org. Promote the qualified adapter
allowlist and development dependency fixes without changing behavior or
permissions. Compare the final runtime with the beta and repeat release
qualification before distribution. See the [release report](QA-REPORT-2.0.1.md).
