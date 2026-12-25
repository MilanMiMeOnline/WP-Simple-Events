# Security permission matrix

**Baseline:** 0.9.0 RC3

**Reviewed:** 15 December 2026 (2.0.0)

This matrix defines the authorization, integrity, visibility and bounding rules
for the frozen 1.x surface. A route described as public is intentionally readable
without a nonce; it must still resolve only published, password-free event data.
WordPress' normal REST cookie authentication supplies the REST nonce for signed-in
editor requests.

## Public read surfaces

| Surface | Method/input | Authorization and privacy boundary | Bounds and failure behaviour |
| --- | --- | --- | --- |
| Native single/archive/taxonomy/occurrence pages | `GET` route/query variables | WordPress publication rules plus plugin password-free occurrence eligibility | Invalid or stale exact occurrences return a generic 404; collections use configured pagination |
| Shortcodes, Gutenberg, Elementor and Divi public output | Saved allowlisted component attributes and optional explicit event ID | Explicit selections resolve only published, password-free events; current protected content follows the native password boundary | Query sizes, taxonomy IDs/slugs, labels and presentation values are normalized and bounded |
| Calendar feed `wpse/v1/events` | Public `GET` | Explicit `__return_true`; query layer forces published, password-free parent events and active occurrence generations | Maximum 400-day window, 20 category slugs, 20 tag slugs, page 1000 and 100 rows per page; invalid input is rejected |
| Exact occurrence REST `wpse/v1/occurrences/<identity>` | Public `GET` | Explicit `__return_true`; exact identity must resolve to a public, password-free active occurrence | No fallback to a series or nearby occurrence; invalid/private/stale identities return a generic 404 |
| Core event REST | Core REST methods | Registered metadata uses `edit_post`; public published metadata is removed completely while a post password is required | Core schema validation and WordPress capability handling apply |
| ICS download | Same-origin `GET`/`HEAD` query endpoint | Re-resolves one published, password-free, non-cancelled one-off or exact occurrence snapshot | No series fallback; generic failure, attachment plus `no-store`, `no-cache` and `nosniff` headers |
| Google/Outlook calendar actions | Visitor follows generated external link | Component author must opt in; the plugin makes no provider request itself | Only the same bounded public snapshot enters the provider URL; isolated tab without referrer |
| Event JSON-LD and sitemaps | Eligible public page/discovery request | Published, password-free and valid event or occurrence only | One normalized Event document per eligible context; no editor-only recurrence aggregate |

## Authenticated editor and administrator surfaces

| Surface | Integrity control | Required capability | Additional validation |
| --- | --- | --- | --- |
| Native/Core REST event save | WordPress post/REST nonce | Mapped `edit_post`, plus publish/delete capabilities when applicable | Registered typed metadata, strict dates/timezones, HTTP(S) URLs, allowlisted states and shared schedule validation |
| Recurrence context and occurrence reads | WordPress REST nonce | Exact event `edit_post` | Positive event ID, exact event post type, bounded occurrence window/identity |
| Recurrence preview/save, following preview/save and disable preview/save | WordPress REST nonce plus server-signed confirmation for broad writes | Exact event `edit_post`; service repeats authorization | Typed bounded aggregate, optimistic revision, exact impact token and stale-write rejection |
| Divi composite preview | WordPress REST nonce | Exact builder document `edit_post` | Allowlisted module, positive post ID, object payload no larger than 20 KB; output passes shared renderers |
| Duplicate event | Event-specific action nonce | Source `edit_post`, event creation and term-assignment capabilities | Exact event post type; only allowlisted event/recurrence/color metadata and permitted terms are copied |
| Event category color | Plugin taxonomy nonce | Event-category term edit capability | Optional strict six-digit hexadecimal value; other term metadata is untouched |
| Settings | WordPress Settings API nonce | `manage_options` | Per-setting allowlists, numeric bounds and explicit destructive-data warning |
| Occurrence maintenance/repair | Action-specific nonce | `manage_options` | Bounded cursors and batch sizes; derived rows only |
| Uninstall cleanup | Saved administrator opt-in plus WordPress uninstall context | WordPress plugin deletion authority | Allowlisted plugin data; shared media retained; executable scheduled jobs always removed |

## Storage and SQL boundary

Canonical events, recurrence aggregates and occurrence overrides remain protected
WordPress post metadata. Public lists never query the aggregate directly. The
custom occurrence table is a disposable, rebuildable chronological index that
stores dates, status, generation, stable identity and parent relationship—not
event bodies, passwords, visitor records, copied taxonomies or remote IDs.

`$wpdb` is permitted only in:

- `AiAtomicOptionClaim.php` for prepared insert-only option reservations (ADR-114);
- `OccurrenceTable.php` for schema lifecycle;
- `WordPressOccurrenceProjectionStore.php` for derived-row replacement/removal;
- `WordPressOccurrenceGenerationCleaner.php` for bounded stale-generation cleanup;
- `OccurrenceReadRepository.php` for typed query construction with public parent predicates;
- `WordPressOccurrenceReadGateway.php` for prepared bounded execution.

Any new direct database file, public route, remote request, visitor-storage
primitive or privileged surface requires a decision record, threat review and a
failing security-contract test before implementation.

## Optional authenticated AI connection (2.0.0)

The integration is single-site only and disabled by default. The separate official
MCP Adapter 0.7.3 (also 0.7.4 from MiMe 2.0.1) exposes `/wpse-mcp/v1/events` only after opt-in. The adapter
owns protocol sessions; MiMe has no payload logging or observability handler.
Transport and every ability execution require a signed-in account with
`wpse_use_ai` and `edit_wpse_events`. Create also requires
`wpse_create_ai_drafts`; term/media checks and native REST permissions still apply.
Browser settings retain the existing Settings API nonce and `manage_options`.

| Action | Object/operation boundary | Bounds |
| --- | --- | --- |
| get-context | Non-secret current-site/timezone/capability context | Fixed fields |
| search-events / get-event | Public password-free events OR editable own drafts; never private/password/other drafts | 20 items/page, 100 pages, bounded allowlisted plain text; no hidden totals or builder data |
| list-terms | Existing event category/tag IDs and names; term assignment capability | Same pagination limits; no relationship counts |
| update-event | Editing switch, create privilege, edit_post and own one-off event. Public edits also require all publishing checks. | Partial fields, no raw meta. Version, editor lock and per-event claim. Shared daily quota. |
| publish-event | Live switch, MiMe AI event publisher role, native publish and edit-published capabilities, own editable one-off draft. | Explicit confirm_live, version, no content fields. Shared daily quota. |
| create-draft | One new one-off draft owned by caller; native REST persistence, no status/author override | 32 KB payload; strict field schemas; 50 new requests/site/UTC-day; seven-day actor/site-bound replay records |

`meta.public`, `meta.show_in_rest` and `meta.mcp.public` are false. Generic ability
REST and default-server execution cannot bypass dedicated exposure. Read output
is untrusted content, not model instructions. MCP annotations are not permissions.
Uncertain writes are reserved and never automatically re-created. Replay checks
current rights and re-reads the event. Disabling immediately blocks MiMe actions;
Application Passwords and the account must be revoked separately. The account
can still use native WordPress interfaces within its role; no endpoint-scoped
credential guarantee is claimed. Confirmation is asserted by the client. A separate human review requires leaving publishing disabled. Operational records, settings and both AI roles are removed
on uninstall even when event content is retained. See ADR-114, ADR-116 and the test guide.
