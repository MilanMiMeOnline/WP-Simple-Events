# MiMe Simple Events and Calendar 2.0.1

The owner authorized publication on 25 December 2026 following the
[local beta](QA-REPORT-2.0.1-beta.1.md). See ADR-118 and ADR-119.

## Scope

Qualify the official WordPress MCP Adapter 0.7.4 while retaining support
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

## Publication status

Final qualification in progress. No customer site deployment is included.
