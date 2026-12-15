# MiMe Simple Events and Calendar 2.0.0

15 December 2026. Release authorized by the owner after review of the
[beta](QA-REPORT-2.0.0-beta.1.md) and updated public copy. Base version 1.1.3.
See ADR-116 and ADR-117 for scope and publication decisions.

## Scope

The release preserves the existing event schema and templates. AI assistance
remains optional and disabled by default. Editing and publishing require
separate opt-ins. The publisher role has native WordPress rights outside
the MCP server. Confirmation comes from the client. A workflow requiring
independent human approval should retain the draft role.

Developer review covered the release diff, runtime equivalence, package
allowlist, credentials boundary and production dependencies. QA covered
authenticated MCP, access restrictions, retries, concurrent changes,
WordPress upgrades, performance, both browser shards and compatibility
on WordPress 6.9 and 7.2.

## Release build

- Two reproducible archives. SHA-256
  `2c69fc30f59cd55c5346bb6790a750a318bf236583be1ee7631ee7700deece65`.
- The same 398 files as the approved beta. Only the version header and
  constant, text catalogue, readme, changelog and security policy differ.
- Composer validation, PHP QA (801 tests, 3,343 assertions), npm QA
  (118 tests), production audit, translation and archive checks passed.
- The lockfile resolves cross-spawn 7.1.2, minimatch 3.1.5 and 11.0.13,
  glob 14.0.9 and isomorphic-git 1.44.19. These are outside the affected
  ranges of Dependabot alerts 26, 27, 28, 30, 32, 33 and 34 on the base.
  GitHub marked all seven as fixed after the merge.

## Final qualification

- The extracted release passed smoke tests on WordPress 6.9 and 7.2 with
  PHP 8.2. The isolated local runners used separate ports and local core
  copies. All 43 browser journeys passed across both shards (33 and 10).
- The authenticated Docker suites passed on both WordPress versions with
  MCP Adapter 0.7.3. Tests covered drafting, editing, confirmed publication,
  competing writes, replay, permissions, credential revocation and uninstall.
- All 14 historical upgrades from 0.2.3 through 1.1.3 passed, including
  lifecycle, repair and retention checks. All performance budgets and
  17 coverage predicate cases passed.
- [GitHub Quality](https://github.com/MilanMiMeOnline/WP-Simple-Events/actions/runs/49572329914)
  passed all 15 jobs on `0b4d39c2def0b7c0c243f4936b212fe182f02057`,
  including PHP 8.2–8.5 and strict Plugin Check. The CI archive matched
  the local archive byte for byte.

## Publication

- [PR #34](https://github.com/MilanMiMeOnline/WP-Simple-Events/pull/34)
  merged as `71e88ecb4ab0f065bd4d64cc8dd54a7dfad987d8` with the
  same Git tree as the qualified branch.
- [GitHub v2.0.0](https://github.com/MilanMiMeOnline/WP-Simple-Events/releases/tag/v2.0.0)
  was published at 15:18:34 UTC. The tag points to the merge commit and
  the public ZIP matches the local and CI archives byte for byte.
- WordPress.org trunk and tag 2.0.0 were committed together in SVN revision
  `3870714`. The [directory listing](https://wordpress.org/plugins/mime-simple-events-calendar/)
  and plugin API both advertised 2.0.0. All 398 paths and decompressed
  file contents in the public download matched the verified GitHub package.

## Boundaries

Publication did not update any customer site or enable an AI connection.
The owner tested the original draft workflow. The extended edit and publish
flows were verified through automated MCP tests. No separate owner test of
those commands is asserted. Live Divi, Elementor and WooCommerce installations
were outside this qualification round.
