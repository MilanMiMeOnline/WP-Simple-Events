# MiMe Simple Events and Calendar 2.0.0

15 December 2026. Release authorized by the owner after review of the
[beta](QA-REPORT-2.0.0-beta.1.md) and updated public copy. Base version 1.1.3.
See ADR-116 and ADR-117 for scope and publication decisions.

## Candidate

The release preserves the existing event schema and templates. AI assistance
remains optional and disabled by default. Editing and publishing require
separate opt-ins. The publisher role has native WordPress rights outside
the MCP server. Confirmation comes from the client. A workflow requiring
independent human approval should retain the draft role.

Developer review covers the release diff, runtime equivalence, package
allowlist, credentials boundary and production dependencies. QA includes
authenticated MCP, access restrictions, retries, concurrent changes,
WordPress upgrades, performance, both browser shards and compatibility
on WordPress 6.9 and 7.2. The release requires green CI before distribution.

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

## Publication status

Qualification in progress. No customer site deployment is part of this release.
