# MiMe Simple Events and Calendar — product specification

**Status:** normative product and technical contract
**Last reviewed:** 25 December 2026 (2.0.1)
**Current stability phase:** 2.0.0 with the existing 1.x data contract
**Current release:** 2.0.0, published on 15 December 2026. See the [release report](QA-REPORT-2.0.0.md).
**Maintainer:** MiMe

This document defines what MiMe Simple Events and Calendar must do and the boundaries it
must preserve. Detailed implementation contracts, decisions and QA evidence are
linked from [the documentation index](README.md).

## 1. Product purpose

MiMe Simple Events and Calendar is a focused WordPress event-publishing plugin. It gives
editors a native Events area, adds event-specific dates and location fields, and
provides lists, grids, a calendar, Gutenberg blocks and optional Elementor or
Divi 5 widgets/modules.

The plugin must remain useful without WooCommerce, Elementor or another service.
It should feel like publishing a WordPress post, not operating a separate event
platform.

### Product principles

- Native WordPress content and APIs are the default.
- The editor experience is familiar, lightweight and reversible.
- Themes own typography and broad visual styling by default.
- Public queries are bounded and never disclose unpublished or locked content.
- Accessibility, translation, privacy and security are release requirements.
- Optional integrations enhance presentation; they never become core
  dependencies.

## 2. Scope

### Included

- A public `wpse_event` custom post type with its own Events admin menu.
- Title, content, excerpt, featured image, author and revisions.
- Timed, all-day, same-day and multi-day one-off events.
- Venue, postal address, location link and external action link.
- A customizable external action label per event.
- Scheduled, postponed and cancelled event states.
- Separate event categories and event tags.
- Native single-event and archive presentation.
- Public list, grid and month/list calendar views.
- Category and tag filters.
- Shortcodes, dynamic Gutenberg blocks and an event block pattern.
- Optional Elementor composite and atomic widgets.
- Optional native Divi 5 composite and atomic modules.
- Event JSON-LD on eligible public event pages.
- Safe duplication and explicit uninstall-data ownership controls.
- Recurring series with bounded daily, weekly, monthly, yearly and specific-date schedules.
- Manual occurrences, reversible cancellations and explicit occurrence edit scopes.

### Deliberately excluded from the current product plan

- Interactive maps, geocoding, coordinates or map providers.
- Ticketing, registration, payments or attendee management.
- External calendar synchronization.
- Multiple simultaneous recurrence rules or hourly/minutely recurrence.
- Patterned recurrence exclusions and a separate builder body per occurrence.

The recurrence implementation follows ADR-044 and
[RECURRENCE-CONTRACT.md](RECURRENCE-CONTRACT.md). Recurrence and its fail-closed
occurrence read path have been public since 0.4.0. The optional Divi adapter
follows ADR-078 and [DIVI-5-INTEGRATION.md](DIVI-5-INTEGRATION.md).

## 3. Platform and identity

| Item | Contract |
|---|---|
| Plugin name | MiMe Simple Events and Calendar |
| Author | MiMe |
| Directory, slug and text domain | `mime-simple-events-calendar` |
| Namespace | `MiMe\WPSimpleEvents` |
| WordPress-global prefix | `wpse_` |
| Event post type | `wpse_event` |
| Category taxonomy | `wpse_event_category` |
| Tag taxonomy | `wpse_event_tag` |
| Event meta prefix | `_wpse_` |
| REST namespace | `wpse/v1` |
| Occurrence REST namespace | `wpse/v2` |
| Minimum WordPress | 6.9 |
| Minimum PHP | 8.2 |
| Optional Elementor minimum | 3.35 |
| Optional Divi minimum | 5.11.1 |
| Licence | GPL-2.0-or-later |

WooCommerce, Elementor and Divi are optional. Their absence must not create an
admin notice, break activation or disable core event functionality.

## 4. Native WordPress content model

Events use WordPress posts as canonical series content. A rebuildable occurrence
table may index chronological dates but never owns title, body, taxonomy or
publication eligibility. Standard content maps as follows:

| Content | WordPress field |
|---|---|
| Name | `post_title` |
| Main description | `post_content` |
| Summary | `post_excerpt` |
| Image | featured image |
| Publication state | `post_status` |
| URL | `post_name` and the configured archive slug |
| Owner | `post_author` |
| History | revisions |

The WordPress publication date is not the event date.

### Event metadata

The plugin stores independent, registered metadata values for:

- canonical local start and end;
- comparable UTC start and end indices;
- the captured event timezone;
- all-day state;
- venue and address;
- location URL;
- external event URL and its optional label;
- event status.

Metadata must not be stored as one opaque serialized event object. Registered
metadata has an explicit type, sanitization callback and authorization callback.

### Taxonomies

Event categories are hierarchical. Event tags are non-hierarchical. They remain
separate from blog categories and tags so archives, counts and filters do not mix
unrelated content.

## 5. Date, time and timezone contract

1. Editors enter local wall time.
2. New events capture the current WordPress site timezone.
3. Existing events keep their captured timezone if the site setting changes.
4. UTC values support chronological comparison and query indices.
5. Canonical local values keep calendar placement stable across visitor browser
   timezones.
6. Public formatting follows WordPress date and time formats.
7. Calendar presentation derives a safe 12- or 24-hour configuration without
   changing stored values.

### Validation

- A valid start is required before publication.
- Drafts may remain incomplete.
- A missing timed end stays empty in canonical storage, editor controls and public
  output. All-day events without an end date still cover their start date.
- An end may not precede its start.
- All-day events do not expose a time.
- Multi-day all-day input is inclusive in the editor and converted to the
  calendar library's exclusive end where required.
- Invalid or ambiguous input never silently becomes another date.

An event is current or upcoming while its end query index is greater than or equal
to now. For timed events with an unknown end, this index is the end of the local
start day (normally 23:59:59), never a published end time. Known ends retain their actual
boundary. Legacy equal-start/end metadata is not rewritten; its ambiguous timed
end is omitted from structured data (ADR-108).

## 6. Editorial experience

The Events admin area contains:

- All Events;
- Add New Event;
- Event Categories;
- Event Tags;
- Settings.

The WordPress editor contains an Event details panel with:

- all-day toggle;
- start date and time;
- optional end date and time;
- captured timezone information;
- venue;
- address;
- HTTP(S) location URL;
- scheduled, postponed or cancelled state;
- HTTP(S) external event URL;
- optional external action label.

Publication errors must identify the exact invalid fields. Saving, autosaving,
REST updates, Quick Edit and other WordPress paths must enforce the same invariant
instead of relying only on browser validation.

The Events list provides useful recurrence, start, end, all-day, location,
category, event state and publication information, with practical date,
category and state filters. Recurrence is summarized as one-off, selected dates
or a concise rule and end condition; the list never expands a series into rows.
Duplicate Event creates a draft and marks date values for editorial review.

## 7. Permissions and mutations

Events use dedicated capabilities mapped through WordPress roles. Installation
grants the intended administrator and editor permissions without changing visitor
access.

Every privileged mutation must:

1. verify the relevant capability;
2. verify a nonce for browser-originated state changes;
3. validate the expected shape;
4. sanitize at the input boundary;
5. fail closed on ambiguity.

Hidden fields and client-side controls are never authorization mechanisms.

## 8. Public visibility and queries

Public plugin collections include only published, password-free events. Draft,
pending, private, trashed and password-protected event details must not appear in:

- archives;
- lists or grids;
- calendar feeds;
- public block or widget selection lists;
- JSON-LD;
- public plugin REST output.

Core REST metadata for a published password-protected event must remain absent
until WordPress considers the password requirement satisfied. Authorized editors
using edit context retain normal access.

Queries are bounded, use WordPress APIs and apply deterministic ordering. Public
filter values are allowlisted and normalized. The complete rules are in
[PUBLIC-QUERY-CONTRACT.md](PUBLIC-QUERY-CONTRACT.md).

## 9. Native front end

### Single event

The fallback single template can display:

- title and featured image;
- status when postponed or cancelled;
- localized date and time;
- optional timezone label;
- venue, address and location action;
- main content;
- external event action;
- categories and tags.

Location and external actions open in a new tab with `noopener noreferrer` and no
referrer. Empty values produce no empty wrapper.

### Archive

The native archive supports upcoming, past and all-event periods, pagination and
the configured event archive slug. It remains functional without JavaScript.

Event category and tag archives retain the active theme shell while using the
shared event cards, event start-date labels and ascending event chronology. They
remain complete term archives containing public past, active and future events;
draft, private and password-protected events are excluded. Their fixed term scope
cannot be replaced by the general event-archive filters. Blog, product and mixed
search queries keep normal WordPress ordering and date semantics.

The plugin owns the visible event-taxonomy heading as plain text. Categories use
`Events in “Name”` and tags use `Events tagged “Name”`. Decorative markup from
WordPress' generic archive-title helper is never escaped into visible source or
trusted as plugin markup. This heading rule does not replace the document title
owned by WordPress, the active theme or an SEO plugin.

### Template ownership

The plugin supplies safe native fallbacks for classic, hybrid classic and full
block themes. Hybrid classic themes with `theme.json` retain their PHP header and
footer. A theme may override event presentation through the documented PHP or
block-template rules. Elementor Free widgets work on ordinary pages. Elementor
Pro users may build dynamic event templates with Theme Builder, but Pro is not
required by this plugin.

## 10. Lists, grids and shortcodes

`[wpse_events]` provides bounded event collections with:

- list or grid layout;
- upcoming, past or all periods;
- ascending or descending chronological order;
- category and tag constraints;
- optional visitor filters;
- bounded items per page and pagination;
- optional card image, title, date, excerpt and location sections;
- a 1–100 word excerpt limit and an allowlisted H2–H6 card-title heading;
- deliberate empty-state copy.

`[wpse_event_details]` displays the normalized detail group for the current or an
explicit eligible event.

Multiple instances on one page must use unique IDs and must not share accidental
state. A submitted empty term selection is distinct from untouched initial
constraints. Reset restores the current instance's configured values without
removing another instance's bounded request state.

The accepted 0.6 filter interaction preserves these GET and namespace rules while
replacing modifier-key multiple selects with labelled checkbox disclosures.
Selected values appear as individually removable chips. A group clear affects
only that taxonomy, **Clear all** removes all visitor term selections while
restoring the configured period, and **Restore defaults** appears separately
when the component's initial term constraints differ from an empty selection.
Applying remains an explicit valid form submission without JavaScript. Mobile
may collapse the form behind one labelled disclosure with an active count; focus,
result announcements and back/forward history remain deterministic. The compact
layout is based on the component's own width at 599 CSS pixels or less rather
than the browser viewport. Category or tag groups with more than 10 options gain
a client-side search field; checked options stay visible while searching and the
complete option list remains available without JavaScript.

Filter hosts expose bounded choices for category/tag group visibility,
automatic/horizontal/stacked field layout, automatic/open/closed initial
disclosure, active chips, visual result status and short plain-text labels.
Hidden taxonomy groups remain fixed initial query constraints and cannot be
overridden through visitor URL state. Existing components use the pre-existing
presentation until one of these new options is deliberately changed.

## 11. Calendar

`[wpse_calendar]` provides responsive month and list views. Desktop and mobile
defaults are configurable per instance. Category and tag filters are optional and
hidden when there are no meaningful choices.

Calendar requirements:

- same-origin public REST requests only;
- bounded date windows and result counts;
- canonical local dates to prevent browser-timezone day shifts;
- accessible buttons, labels, focus states and keyboard operation;
- an optional real `YYYY-MM-DD` initial date, independently optional navigation,
  Today and month/list controls, and an H2–H6 fallback heading;
- theme-compatible controls with scoped CSS;
- a useful server-rendered upcoming-event fallback;
- clear loading, empty and error states;
- localized start, continuation and end language for timed multi-day segments in
  list view, without relabelling genuine all-day events;
- optional deterministic event colors that never become the sole carrier of
  title, time, status or category meaning;
- no remote JavaScript, stylesheet, font or map dependency.

For 0.6, color resolves as explicit event color, explicitly selected assigned
colored category, one unambiguous assigned category color, then component
fallback. Several assigned categories with different colors never use incidental
term order. Category colors are optional normalized hexadecimal values; public
text is derived as black or white for contrast. Event color selection belongs to
the canonical series, not an individual occurrence. Existing events retain the
current component fallback until an editor deliberately assigns color data.

The public feed retains its `backgroundColor`, `borderColor` and `textColor`
fields only when a valid event/category color was explicitly resolved. The
FullCalendar 7 browser adapter maps these stable fields to its semantic color
inputs without changing the public response. Missing or invalid colors omit the
semantic properties entirely; explicit undefined values must not override defaults. Component
fallback colors remain component-owned and are not baked into feed records.
Every occurrence inherits its canonical series color, including sparse content
overrides and exact occurrence routes. Month view uses the resolved solid
background for block events and a compact decorative dot for ordinary timed
rows; list and no-JavaScript cards use the same value as an accent. Compact row
text continues to inherit the surrounding calendar/theme color.

Visible category filters include decorative swatches beside their category text.
The optional category-color legend is allowlisted as Auto, Show or Hide. Auto
omits a duplicate legend when visible category filters already explain colors;
otherwise it lists only bounded public categories with valid colors. Show forces
that text-backed legend and Hide suppresses it. Every host exposes the same
setting without making color the only carrier of event or category meaning.

The calendar library is bundled locally. Its licence, version and removal cost are
recorded in the third-party notices and decision log.

## 12. Gutenberg

Server-rendered Gutenberg blocks provide the three primary components:

- Event List / Grid;
- Event Calendar;
- Event Details.

They also provide the atomic event-field palette:

- event title;
- featured image;
- date and time;
- status;
- venue;
- address;
- location link;
- content;
- excerpt;
- external action;
- categories;
- tags.

On a static page, an editor may select a published event. In an event template or
query context, a block may use the current event. The plugin also provides a
single-event pattern composed from these blocks.

Editor previews and front-end rendering must share the same eligibility,
sanitization and presentation services. List/Grid exposes the bounded card
choices, Calendar exposes its bounded initial-date and toolbar choices, and
complete Details can hide established field groups or override short plain-text
labels without exposing arbitrary metadata.

## 13. Elementor

Elementor 3.35 or newer conditionally adds:

- Event List / Grid;
- Event Calendar;
- Event Details;
- the same twelve atomic event fields available in Gutenberg.

Widgets work on normal Elementor Free pages and may explicitly select a published
event. Dynamic event context is available to templates where Elementor provides
it. Controls must expose only bounded settings and must not duplicate query,
formatting or security logic. Irrelevant controls are conditionally hidden, and
the three primary widgets expose the same bounded content choices as their
Gutenberg counterparts.

The integration is registered only through supported Elementor hooks. It must not
modify the user's Elementor settings automatically.

## 14. Styling and accessibility

Plugin CSS is component-scoped. Font families, broad color choices and general
spacing inherit the active theme unless a component needs a minimal accessible
default.

Required accessibility behaviour includes:

- semantic headings, lists, time elements and links;
- keyboard-reachable controls;
- visible focus styles;
- sufficient default contrast;
- accessible names and state announcements;
- no color-only status communication;
- responsive layouts without horizontal page overflow;
- reduced-motion respect where motion exists.

Elementor style controls may override plugin variables within the widget scope.
They must not create global button or typography rules.

The shared filter presentation exposes separately scoped states for its panel,
disclosure trigger, option groups, checkboxes, active chips, apply/clear/restore
actions and result status. Gutenberg, Elementor and Divi map their bounded design
controls to this same semantic markup and CSS-variable layer. Event and category
colors override only resolved calendar event presentation; builder calendar
colors remain the component fallback.

The filter variable layer covers the outer container, field panel, disclosure
trigger, option groups, checkbox accent/size, chips, apply/reset actions and
result status. Gutenberg and Divi convert only strict hexadecimal colors and
bounded integer pixel values to these variables; invalid or arbitrary CSS is
discarded. Elementor uses the same variables inside its widget scope. Shortcodes
remain theme-inheriting and expose no arbitrary style attribute.

## 15. SEO and structured data

Eligible individual public events may output one Event JSON-LD document. It uses
the canonical URL, localized dates with timezone offsets, location information,
image and event status when available.

A nonempty effective address is represented as `PostalAddress` with the complete
existing free-text address in `name`; the venue remains `Place.name`. Visible
location output and JSON-LD use the same normalized event/occurrence address.
Empty address objects are omitted. No structured parts or country are inferred,
and existing address metadata is not migrated or rewritten (ADR-110).

JSON-LD is disabled for unpublished, protected or invalid events. Administrators
can disable it when an SEO plugin already supplies equivalent Event data. Output
is encoded safely rather than assembled through HTML string concatenation.

## 16. Privacy and security

The runtime plugin:

- creates no visitor cookie or browser storage;
- collects no telemetry or analytics;
- contacts no MiMe or vendor service;
- loads no remote runtime asset;
- stores event data in the site's own WordPress database;
- performs no geocoding or map lookup;
- logs no secrets, nonces, personal data or full request bodies.

Editor-entered public event information may appear in front-end HTML, JSON-LD,
WordPress REST responses and the bounded calendar feed. Documentation must make
that disclosure boundary clear.

Every external value is untrusted. URLs are restricted to HTTP(S), input is
sanitized, and output is escaped for its exact context. Direct database access is
prohibited outside the narrow insert-only AI reservation adapter (ADR-114) and
the documented occurrence-table lifecycle, projection,
generation-cleanup and read adapters. Those adapters may use only typed internal
query objects, validated table identifiers, prepared values, bounded result sets
and the established public-event eligibility boundary. Dynamic includes, unsafe
deserialization, `eval`, shell execution and remote code are prohibited.

See [SECURITY-PRIVACY-AUDIT.md](SECURITY-PRIVACY-AUDIT.md) and
[SECURITY.md](../SECURITY.md).

## 17. Settings and data ownership

The settings page provides only product-level controls:

- archive slug;
- events per archive page;
- default archive period;
- captured site timezone information;
- optional public timezone display;
- Event JSON-LD toggle;
- explicit uninstall cleanup opt-in.

Deactivation never deletes content. Uninstall preserves events, terms and settings
unless an administrator enabled the clearly warned cleanup option. AI operational
reservations, opt-in and the dedicated AI role are always removed on uninstall
(ADR-114); resulting event drafts follow normal content retention. Shared Media
Library files remain untouched. Cleanup is capability-protected, fail-safe and
batched through WordPress APIs. The complete contract is in
[UNINSTALL-CONTRACT.md](UNINSTALL-CONTRACT.md).

## 18. Performance and maintainability

- One rebuildable occurrence table supports bounded chronological queries. The
  event post and registered metadata remain canonical.
- Permanent event deletion removes every derived occurrence generation. A
  post-delete verification guard and the age-gated 100-row maintenance worker
  repair missed or orphaned derived rows without visitor-request work.
- Date comparison uses normalized metadata indices.
- Public queries are bounded and avoid unbounded `posts_per_page=-1` behaviour.
- Assets load only where their component is rendered or administered.
- Production dependencies require a documented purpose, licence, maintenance
  status and removal cost.
- Storage identifiers remain backward compatible throughout the stable major
  version.
- Intentional product changes require an entry in
  [DECISIONS.md](DECISIONS.md).

## 19. Quality strategy

### Automated coverage

- Unit tests cover date ranges, timezones, DST boundaries, validation, status,
  formatting, query criteria and settings.
- WordPress integration smoke tests cover registration, persistence, permissions,
  REST behaviour, public visibility, templates, shortcodes, feeds and blocks.
- Browser tests cover critical editor and visitor journeys.
- Compatibility checks cover WordPress 6.9 and the current tested WordPress line,
  plus the declared Elementor range where applicable.
- Release tooling verifies archive contents, PHP syntax, autoloading, checksums,
  reproducibility and WordPress Plugin Check.
- Dependency audits block high or critical findings unless a documented risk
  acceptance exists.

### Required release gates

```text
composer validate --strict
composer qa
npm run qa
npm run test:release
supported WordPress smoke matrix
official WordPress Plugin Check in CI
```

Manual release QA follows [QA-CHECKLIST.md](QA-CHECKLIST.md).

## 20. Acceptance criteria

The version 1 product contract is satisfied when:

1. an authorized editor can create and publish a valid event using native
   WordPress;
2. invalid dates cannot be published through any supported save path;
3. timezones and wall-time calendar placement remain stable;
4. visitors can browse accessible single, archive, list, grid and calendar views;
5. optional filters work without exposing ineligible events;
6. Gutenberg and Elementor reuse the same public presentation rules;
7. the plugin remains functional without Elementor or WooCommerce;
8. protected, private and unpublished details remain private;
9. uninstall behaviour is explicit and safe by default;
10. all release gates and supported-version checks pass.
11. recurring occurrences preserve stable identity, bounded queries and explicit
    edit scope without changing one-off event behaviour.
12. one-way Add to Calendar remains optional, public-only and exact-occurrence
    aware in native, shortcode, Gutenberg, Elementor and Divi presentation.

## 21. Post-version-1 roadmap boundary

Future work is prioritized in [ROADMAP.md](ROADMAP.md). Bounded one-way Add to
Calendar components were released in 0.7.0. Version 1.0.0 is publicly released
with the stable public 1.x surface frozen during the 0.9 observation window under
[PUBLIC-COMPATIBILITY-CONTRACT.md](PUBLIC-COMPATIBILITY-CONTRACT.md).
Version 1.1.0 upgrades the calendar to FullCalendar 7 while retaining that public
surface; see the [1.1 qualification report](QA-REPORT-1.1.0.md).
The [1.0 qualification report](QA-REPORT-1.0.0.md) records the beginner-user
rehearsal, corrective changes and verified publication.

Recurrence already follows the accepted occurrence model, migration design and
explicit series/occurrence editing contract in ADR-044. Divi 5 compatibility
already reuses the shared presentation and query services under ADR-078. Broader
search, reusable venues/organizers, imports, synchronization, community
submissions, interactive maps, ticketing and attendee management remain outside
the 1.0 contract. No roadmap item changes the supported product until its
specification, tests and release are complete.


## 22. Optional AI event management (2.0.0)

ADR-116 extends the ADR-114 draft pilot. The dedicated WordPress MCP Adapter
server is single-site only and off by default. MiMe 2.0.0 supports 0.7.3.
MiMe 2.0.1 accepts exactly 0.7.3 and 0.7.4 (ADR-118). An unknown
adapter leaves the endpoint unavailable. The qualified server exposes get-context,
search-events, get-event, list-terms, create-draft, update-event and publish-event.
Private, protected and other authors' unpublished events stay hidden. The client
may send selected event data to its provider. MiMe makes no AI calls.

An administrator must opt in and assign a separate assistant account. It can
read public events and its own drafts and create one-off drafts. A second
switch enables partial edits to its own one-off drafts. A third switch and
the MiMe AI event publisher role enable separate, explicitly confirmed
publication of an existing draft. Editing a published event requires both
switches, that role and fresh confirmation. Never promote an existing user.
All actions require current capabilities. Native WordPress rights apply outside
the MCP server too. An MCP flag conveys the client's confirmation, with no
independent WordPress approval screen.

An update accepts title, plain description, local dates, all-day state, venue,
address, existing category/tag IDs and an accessible featured image ID. Keep
the stored timezone, omitted fields and unknown ends. Protect formatted
descriptions and builder content. Reuse native event validation and REST.
Never support arbitrary metadata, deletion, bulk edits, scheduled publication,
recurrence changes or template generation. A fresh event version, editor-lock
check and per-event reservation guard writes. See the permission matrix.

Share a 50-request UTC daily write budget per site and seven-day replay
protection across the three writes. Re-read authorized results on retries.
Check uncertain results in WordPress. Remove AI roles, settings, locks and
operational records on uninstall independently of event retention. Ordinary
event features work without an adapter.
