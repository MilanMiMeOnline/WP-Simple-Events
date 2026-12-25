# Release process

This process produces and verifies the installable MiMe Simple Events and Calendar package. `docs/DECISIONS.md` ADR-020 is the architectural contract.

## Prerequisites

- PHP 8.2 or newer and Composer 2.
- Node.js 24.x and npm 11 or newer.
- The system `zip`, `zipinfo` and `unzip` commands.
- WP-CLI 2.12.0 for translation-catalogue generation.

Use the verified WP-CLI installation guidance from the official WP-CLI project. The generator version is pinned because its output metadata and extraction behaviour are part of the reviewed catalogue.

## Candidate preparation

1. Make the version identical in `mime-simple-events-calendar.php`, `WPSE_VERSION`, `readme.txt` and `package.json`.
   Match the newest Changelog and Upgrade Notice headings in `readme.txt` to that version. Check the public summary and the upgrade message before packaging.
2. Confirm `LICENSE` is present and the public metadata still declares `GPL-2.0-or-later`.
3. Regenerate translations with `npm run i18n:pot` and verify them with `npm run i18n:check`.
4. Run `composer validate --strict`, `composer qa` and `npm run qa`.
5. Run `npm run test:release`. This builds and verifies the candidate twice and fails when the two SHA-256 values differ.
6. Run `npm run test:upgrade`. This rebuilds the candidate and qualifies clean
   activation, every checksummed public release from 0.2.3 onward, derived-table
   repair, deactivation/reactivation and both uninstall-retention modes against
   the pinned WordPress 6.9 baseline.
7. Run `npm run test:performance` to qualify the bounded 500-series,
   5,000-occurrence release dataset against the normative query, payload,
   cardinality and Playground-time budgets.
8. Run the packaged smoke journey on both supported WordPress versions:

   ```sh
   WPSE_SMOKE_CORE='WordPress/WordPress#6.9' WPSE_SMOKE_PHP='8.2' WPSE_SMOKE_PLUGIN_PATH='.release/mime-simple-events-calendar' npm run test:smoke
   WPSE_SMOKE_CORE='WordPress/WordPress#7.2' WPSE_SMOKE_PHP='8.2' WPSE_SMOKE_PLUGIN_PATH='.release/mime-simple-events-calendar' npm run test:smoke
   ```

9. Run the authenticated MCP suite against WordPress 6.9 and 7.2 with
   `WPSE_MCP_RUNTIME=docker` and the matching `WPSE_MCP_CORE`. Require both
   the limited and publisher scenarios, competing writes, replay and revocation.
   Keep the adapter, credentials and disposable test fixtures out of the archive.
10. Require the GitHub Actions `Bounded performance budgets`, `Release archive
   and Plugin Check` and `Historical install and lifecycle matrix` jobs to pass.
   Plugin Check runs in
   strict mode against `.release/mime-simple-events-calendar`; the matrix uses
   the immutable package and core checksums in `tools/upgrade-releases.json`.
   The release job uploads the verified zip and checksum as one CI artifact.
   Both `Browser regressions` shards must also pass; their combined test set is
   the complete browser matrix (ADR-111), with unchanged assertions and limits.

## Outputs

- `.release/mime-simple-events-calendar/` is the exact uncompressed staging tree used by Plugin Check and smoke tests.
- `dist/mime-simple-events-calendar-{version}.zip` is the installable WordPress package.
- `dist/mime-simple-events-calendar-{version}.zip.sha256` binds the archive hash to its exact filename.

Both output directories are generated and ignored by Git. Do not edit their contents manually. Rebuild from reviewed source instead.

## Release acceptance

Do not publish a candidate unless all local gates, bounded performance budgets,
every historical upgrade, both WordPress smoke targets and the official CI
Plugin Check job are green.
Record dependency findings, compatibility exceptions and any intentionally
deferred issue in the QA report before distribution.

The owner must receive the tested candidate and change summary, complete their
own testing, and explicitly approve publication before release work is merged or
anything is published to GitHub or WordPress.org (ADR-104). Preparing a local beta
ZIP is not publication approval.

## Public release notes

1. Copy `docs/RELEASE-NOTES-TEMPLATE.md` and replace every placeholder with verified release information.
2. Describe user-visible outcomes in plain language and keep the established `Highlights` and `Safety and compatibility` sections.
3. Keep test counts, CI job lists, commit hashes, checksums and other qualification evidence in the matching QA report, not in the public GitHub release description.
4. Link to the tagged `CHANGELOG.md` for the complete technical record.
5. Re-read the rendered GitHub release before publishing and confirm that no template instruction or placeholder remains.

## Adapter review

The weekly maintenance check compares the [official releases](https://github.com/WordPress/mcp-adapter/releases),
advisories and protocol changes with the published and development versions.
Record the qualified WordPress and adapter pairs in the QA report. A newly
published adapter is a review trigger, never an automatic runtime opt-in.

1. Check WordPress Abilities API, authentication, callback errors and protocol
   negotiation. Verify the official adapter ZIP digest independently.
2. Update the exact versions in AiAbilities, tools/mcp-adapter.json and the
   CI matrix together. Retain the previous safe version for upgrades.
3. Exercise both supported WordPress versions with every adapter in Docker.
   Verify the settings and an upgrade from the previous adapter. Confirm that
   missing and unknown versions disable only the connection.
4. Recheck tool discovery, draft and live roles, privacy, edit conflicts,
   replay, revocation and uninstall. Update setup guidance and release notes.
   If a version is unsafe, document the decision before withdrawing it.
