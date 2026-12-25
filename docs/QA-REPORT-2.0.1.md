# MiMe Simple Events and Calendar 2.0.1

The owner authorized publication on 25 December 2026 following the
[local beta](QA-REPORT-2.0.1-beta.1.md). See ADR-118 and ADR-119.

## Scope

MiMe supports the official WordPress MCP Adapter 0.7.4 while retaining support
for 0.7.3. Upgrade MiMe first. No data migration, permission changes,
bundled adapter or automatic updates to other plugins are involved.

The development lockfile now uses postcss-selector-parser 7.2.1 and
semver 6.3.2 and 7.8.6. ESLint 9 and the deprecated transitive Octokit
types require separate maintenance. Keep the reviewed braces fork pinned
and monitor source availability. No change to bundled calendar libraries.

## Release build

- SHA-256 `f5293a4048448a17372997fcf75696d146c3c590e1bdd03ac7cff1f24bcde390`.
- Two reproducible builds. The same 398 paths as the approved beta. Only
  the plugin version, translation metadata, readme, changelog and security
  policy differ. No runtime logic changed after approval.
- Composer validation, PHP QA (806 tests, 3,376 assertions), Composer audit,
  translation checks and archive verification passed.
- npm QA passed 118 tests with Node 24.24.0. Full and production npm
  audits found no advisories. GitHub marked Dependabot alert 36 fixed.
- The extracted ZIP passed authenticated MCP testing on WordPress 6.9 and
  7.2 with each of adapters 0.7.3 and 0.7.4. Docker tests covered both roles,
  publication, retries, concurrent edits, revocation and retained uninstall.
- Both PHP 8.2 WordPress smoke targets, 43 browser journeys, all 15 historical
  upgrades and lifecycle scenarios passed. All six performance budgets and
  17 coverage predicate cases passed. Temporary local runners used separate
  ports and the official WordPress versions from the local cache.
- [GitHub Quality](https://github.com/MilanMiMeOnline/WP-Simple-Events/actions/runs/51757032891)
  passed all 17 jobs on `a953f4bed7331c36a26ad12ffd4d58113128feca`,
  including PHP 8.2–8.5, all four MCP jobs and strict WordPress Plugin Check.
  The CI ZIP is byte-identical to the local release build.

## Publication

- [PR #35](https://github.com/MilanMiMeOnline/WP-Simple-Events/pull/35)
  merged as `9a745ee6617c3cfb8eccc2e114d551078e9494c1`. The resulting
  Git tree matched the qualified PR head.
- [GitHub v2.0.1](https://github.com/MilanMiMeOnline/WP-Simple-Events/releases/tag/v2.0.1)
  was published at 08:49:23 UTC. The tag resolves to the merge commit and
  the public ZIP matches the local and hosted builds byte for byte.
- WordPress.org trunk and tag 2.0.1 were published together in SVN revision
  `3891312`. The [directory listing](https://wordpress.org/plugins/mime-simple-events-calendar/)
  and plugin API offered 2.0.1. All 398 paths and decompressed file contents
  in the WordPress.org download matched the verified GitHub package.

## Boundaries

No customer sites or separate adapter installations were updated by publication.
Live commercial builders and WooCommerce were outside this release test round.
WordPress update discovery depends on the individual installation's cache.
