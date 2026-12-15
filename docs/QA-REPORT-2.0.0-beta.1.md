# MiMe Simple Events and Calendar 2.0.0-beta.1

15 December 2026. Local candidate based on 1.1.3 at `0f9229d`.
No release, tag, deployment or external publication. See [ADR-116](DECISIONS.md)
and the [owner test guide](AI-MCP-TESTING.md).

## Scope

The original pilot created a draft through MCP. The owner previously tested a
manual change and publication in WordPress. This beta adds real update-event
and publish-event tools. Both require explicit opt-in. The draft assistant
keeps its existing WordPress capabilities. The separate publisher role must
be assigned deliberately. No event schema or template migration.

The WordPress listing, plugin description, GitHub introduction, FAQ, settings,
privacy guidance, release notes and test guide explain the workflow and which
changes are immediate. The optional official MCP Adapter 0.7.3 is not bundled.

## Developer review

- Reviewed the dedicated server, private ability registration, exact field
  schemas, pre-sanitization type checks, nonce-protected settings and native
  object permissions. The event author, password, post type, status and
  recurrence checks apply independently of broad WordPress permissions.
- Partial edits use the stored timezone and the existing validator and native
  REST save. Confirmed publication takes no content fields. A separate
  verifier checks saved values and ownership. An unknown end remains empty.
- Reviewed the signed version, editor lock, insert-only reservation, late
  guard before the native update, retries, expiry and uninstall. A native
  writer outside the MCP mutex can still race after the final check. No atomic
  guarantee is made across third-party hooks. Inspect uncertain results.
- The client supplies confirmation. It is not proof of a human review. Keep
  publishing disabled and use the draft role for independent review. An
  Application Password also works with native WordPress endpoints under the
  account's normal permissions. Revoke it separately.

## QA review

- `composer validate --strict` and `composer qa` passed. PHP 8.2, 8.3 and
  8.5 each passed 801 unit tests and 3,343 assertions. No Composer advisories.
- `npm run qa` passed 117 tool tests, asset builds, JavaScript/CSS lint and
  npm audit, including a separate production audit. The translation catalogue passed `npm run i18n:check`.
- Both native browser shards passed on WordPress 7.2, 33 and 10 tests.
  The original checkbox test timed out while switching input methods. The
  revised test uses keyboard navigation and checks the saved state. No timeout,
  accessibility check or assertion threshold was relaxed.
- WordPress 6.9 and 7.2 with PHP 8.2, Apache, MariaDB and the checksummed
  official adapter passed authenticated MCP discovery and execution, limited
  permissions, privacy, invalid inputs, date boundaries, locked events,
  same-second metadata changes, late writes, formatted descriptions, publication,
  public edits, retry protection, revocation and retained uninstall. Two writers
  with the same version produced exactly one accepted update. An invalid
  synthetic recurrence was rejected by the metadata sanitizer during test
  development. The final fixture persists a validated daily series first.
- A temporary Codex client discovered the seven tools and created, reread,
  edited, published and updated an event on a separate loopback demo.
  A repeated create and repeated publish returned the same event. Chromium
  verified the admin list, the three enabled switches, and the anonymous page
  at 390 and 1280 pixels with both local dates in Event JSON-LD.
- The historical runner passed all 14 pinned upgrade paths from 0.2.3 through
  1.1.3, clean activation, missing-index repair and both retention choices.
  The upgrade from 1.1.3 and lifecycle checks passed again on the final ZIP.
  Temporary runner copies changed local ports to keep test sites separate.
- Packaged single-site smoke journeys passed on WordPress 6.9 and 7.2 with
  PHP 8.2, including native persistence, templates, recurrence and calendar
  downloads. The full historical run and these smoke journeys used the first
  beta build. Subsequent changes were copy, AI permission exception handling
  and extraction of the AI save verifier. The pre-copy-review archive was used for both
  browser shards, MCP on both versions, performance, Plugin Check, Codex and
  the repeat upgrade from 1.1.3.
- WordPress 7.2 passed all 17 coverage cases and performance budgets on the
  500-series, 5,000-occurrence dataset. Median list generation was 269 ms
  and calendar feed generation 191 ms on the local test machine.
- WordPress Plugin Check 2.2.0, verified by WP-CLI against WordPress.org
  checksums, reported no errors on the extracted ZIP on WordPress 7.2.
- `npm run test:release` verified contents, PHP syntax, autoloading, checksum
  and byte-for-byte identical builds. Before the copy review the ZIP had SHA-256
  `1f469539df88c14be48fc1f4455e0207698f4850e6e077991691f8221af11a96`.

## Copy review and updated local ZIP

The WordPress listing now leads with a change of concert time, names the
three editors and demonstrates the optional MCP workflow. The FAQ separates
client confirmation from manual approval, and website updates from copies
saved in visitors’ calendars. The plugin description, settings help, GitHub
introduction, release notes, changelog and separate upgrade notice were
reviewed together. The beta version number is unchanged.

- The new archive has the same file list as the previous build. The only
  differences are the two readmes, changelog, plugin header, settings copy and
  translation catalogue. Permissions, storage and event behavior are unchanged.
- The directory summary has 138 characters and the upgrade notice has 213.
  A new test checks both lengths and aligns the release headings with the
  package version. See the [WordPress readme example](https://wordpress.org/plugins/readme.txt).
- Strict Composer validation, PHP QA on PHP 8.3 (801 tests), npm QA (118 tool
  tests), both dependency audits and the translation catalogue check passed.
- Six Chromium accessibility journeys passed on WordPress 7.2, including
  keyboard operation and the accessible descriptions of all three AI settings.
  Plugin Check 2.2.0 reported no errors on the extracted updated ZIP.
- Two builds matched byte for byte. The current local beta ZIP has SHA-256
  `db65945c841beebc0c53373973bdcf3619578477eaedac2b437772cd8a94910f`.
  Earlier MCP, upgrade and performance results refer to the prior builds.
  The full hosted release matrix remains outstanding.

## Before public release

Owner testing of natural-language editing and publication plus explicit
approval are outstanding. Run the hosted matrix including PHP 8.4 and strict
Plugin Check against WordPress trunk. Real optional builder installations
and WooCommerce were not tested afresh. Prepare final 2.0.0 metadata and
repeat artifact qualification before public distribution.
