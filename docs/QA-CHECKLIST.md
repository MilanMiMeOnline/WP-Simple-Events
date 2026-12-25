# Senior QA checklist

Use the applicable items before every handoff. Record anything not tested and why.

## Requirement and regression

- [ ] Behaviour matches the written requirement and agreed non-goals.
- [ ] Acceptance paths and failure paths are covered.
- [ ] Existing blog, WooCommerce and theme behaviour remains unaffected.
- [ ] Tests would fail if the new behaviour broke.

## Security and privacy

- [ ] Every custom REST route has an explicit reviewed permission callback.
- [ ] Public routes are listed in the current security permission matrix and fail closed for protected content.
- [ ] Capabilities are checked server-side.
- [ ] State-changing browser requests use and verify a nonce.
- [ ] Input is validated, normalized and sanitized at the boundary.
- [ ] Output is escaped for its exact context.
- [ ] Public queries expose only intended event statuses and fields.
- [ ] Queries are bounded; no secret or personal data is logged.
- [ ] Direct database access remains confined to the reviewed occurrence adapters and ADR-114 insert-only AI reservation adapter.
- [ ] Authored runtime code adds no telemetry, remote request, visitor cookie or browser storage.
- [ ] Dependency audit has no unreviewed high/critical finding.

## Event correctness

- [ ] Site time zone and DST boundaries are correct.
- [ ] All-day, timed, same-day and multi-day cases are correct.
- [ ] Upcoming, ongoing and past classification and ordering are correct.
- [ ] Invalid start/end combinations produce a useful error.

## Experience and compatibility

- [ ] Keyboard use, focus, labels and semantic structure are sound.
- [ ] Empty, loading and error states are understandable.
- [ ] Narrow and wide layouts work with theme-inherited styling.
- [ ] User-facing strings are translatable and contain no hard-coded locale.
- [ ] Behaviour without Elementor and WooCommerce is correct.
- [ ] Single and archive pages preserve exactly one header, main region and footer in classic, hybrid classic and full block themes.
- [ ] PHP and block theme overrides win at their documented positions in the template hierarchy.
- [ ] Elementor widgets register and render on the supported 3.x and current tested 4.x versions.
- [ ] Divi modules register and render only on the supported Divi 5 host; Divi absence remains inert.
- [ ] Multiple shortcode, Elementor and Divi instances do not duplicate DOM IDs or request namespaces.

## Optional MCP workflow

- [ ] Compare supported versions with the official releases, test manifest and CI matrix.
- [ ] Verify every WordPress and adapter pair. Upgrade MiMe first, then the adapter, retaining an existing draft and its permissions.
- [ ] Check the active version in Settings and confirm no endpoint is shown for a missing or unqualified adapter.

- [ ] Verify all three switches default off and the original draft role cannot publish.
- [ ] Create, edit, publish, reopen anonymously and confirm a live edit.
- [ ] Reject stale versions, locked events, other authors, protected and recurring events.
- [ ] Verify duplicate retries, partial failures, role revocation and uninstall cleanup.

## Delivery evidence

- [ ] Relevant PHP, JS and CSS gates pass.
- [ ] Relevant unit, integration and end-to-end tests pass.
- [ ] Clean install and every supported historical upgrade/lifecycle path pass.
- [ ] Public versions match and the translation catalogue is current.
- [ ] The release archive passes content, checksum, PHP, autoloader and reproducibility verification.
- [ ] The packaged plugin passes the supported WordPress smoke matrix.
- [ ] Official WordPress Plugin Check passes against the package staging directory.
- [ ] Documentation and changelog are current.
- [ ] Remaining risks and untested cases are stated in the handoff.
