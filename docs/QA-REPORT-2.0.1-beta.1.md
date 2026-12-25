# MiMe Simple Events and Calendar 2.0.1-beta.1

25 December 2026. Local candidate based on 2.0.0, awaiting owner testing.
No push, release, WordPress.org update or customer deployment. See ADR-118
and the [manual test guide](AI-MCP-TESTING.md).

## Supported combinations tested locally

| WordPress | MCP Adapter 0.7.3 | MCP Adapter 0.7.4 |
| --- | --- | --- |
| 6.9 | Passed | Passed |
| 7.2 | Passed | Passed |

All four runs used the extracted ZIP with Docker, PHP 8.2, MariaDB and
authenticated HTTP. Each covered all seven tools, private and protected
events, limited roles, live confirmation, partial edits, concurrent writes,
stale versions, retry safety, revocation and retained-content uninstall.
The server retains the same endpoint, capabilities and protocol negotiation.

On a separate WordPress 7.2 database, an existing draft kept its ID, date,
venue and status through 2.0.0 with 0.7.3, the MiMe beta with 0.7.3, and then
the beta with 0.7.4. The connection address remained visible, editing stayed
enabled and the limited role could not publish. The adapter is installed
separately. Upgrade MiMe first.

## Review and regression

- Reproduced rejection of 0.7.4 before the fix. Tested the two qualified
  releases, class absence, unknown and older releases, prereleases and
  malformed version values. Incompatible versions show no connection URL.
  Invalid test versions and incorrect archive digests were also rejected.
- The production PHP changes are confined to adapter eligibility and settings
  copy. No changes to event storage, permission callbacks, calendar assets or
  bundled libraries. The same 398 archive paths as 2.0.0 were verified.
- Composer validation and QA passed. All 806 unit tests and 3,376 assertions
  passed on each of PHP 8.2.37, 8.3.38, 8.4.29 (isolated container) and 8.5.14.
- Node 24.24.0, npm QA with 118 tests, and a fresh npm ci build passed.
  Composer and npm audits returned no advisories. Development-only semver
  is now 6.3.2 and 7.8.6, and postcss-selector-parser is 7.2.1.
- Both WordPress smoke targets, 43 browser journeys across two shards, all
  15 checksummed historical upgrades, lifecycle and retention checks passed.
  Temporary runner copies used separate ports. Six performance budgets and
  17 coverage cases passed.
- WordPress Plugin Check 2.2.0 verified against WordPress.org checksums
  reported no errors on WordPress 7.2. Translation checks, archive verification
  and two reproducible builds passed. A clean install gave the same ZIP.
- SHA-256 for the installable beta ZIP
  `d8d8e6bc2d2a9477994238f03f0562c22765c6288d52bbf01c85a4d7ff10dc81`.

## Boundaries and next steps

The hosted matrix and strict Plugin Check on WordPress trunk remain release
gates after owner approval. Optional commercial builders and WooCommerce were
not requalified on live sites. Automated MCP testing verifies the HTTP server,
not the behavior of every AI client. Existing client tool allowlists and
WordPress account permissions remain independent of adapter compatibility.

Keep the guarded braces fork pinned. Track its unavailable source repository,
the ESLint 9 migration and the deprecated transitive Octokit webhook types
separately. No changes to those packages or to FullCalendar are part of this
compatibility patch. Review future adapters weekly as described in the
[release process](RELEASE-PROCESS.md#adapter-review).
