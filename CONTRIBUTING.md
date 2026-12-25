# Contributing to MiMe Simple Events and Calendar

The project is developed in small, reviewable increments. The complete product contract is in `docs/PRODUCT-SPECIFICATION.md`; repository-wide engineering rules are in `AGENTS.md`.

## Local prerequisites

- PHP 8.2 or newer
- Composer 2
- Node.js 24 LTS and npm 11 or newer (`.nvmrc` selects the tested Node release)
- `zip`, `zipinfo` and `unzip` for verified release packages
- WP-CLI 2.12.0 when regenerating the translation catalogue
- Docker for the MCP concurrency qualification; ordinary compatibility smoke journeys use WordPress Playground

## Initial setup

```sh
composer install
npm ci
```

The install step applies a version- and checksum-checked compatibility patch to
the development-only `@wordpress/env` Git imports. This allows the patched
`simple-git` 4 API while upstream still requests version 3; security guards stay
enabled. Do not use `--ignore-scripts` for the final installation. See ADR-099 in
`docs/DECISIONS.md`; an upstream version change requires reviewing this patch.

The install step also checks and patches both Playground 3.1.68 tree parsers
with the reserved-path protection from isomorphic-git 1.44.19 (ADR-115). Its
embedded parser is independent of the installed Git package. Unknown versions
or source checksums fail closed; review the patch before upgrading Playground.

Development file matching uses an exact, reviewed braces depth-guard fork until
the upstream dependency has an equivalent fix. Keep its security regression
tests and review its source and maintenance before changing the pin (ADR-100).

Start a quick WordPress environment without Docker:

```sh
npm run env:start
```

Run the automated Playground smoke test, which starts WordPress and verifies activation, the editor, REST validation, public visibility, archive filtering and custom routing, page-conflict diagnosis, shortcodes, the calendar feed and fallback, native single/archive templates, password protection and the complete dynamic Gutenberg block palette before stopping WordPress again:

```sh
npm run test:smoke
```

The smoke runner recreates its own temporary `WP_ENV_HOME`; it does not reset or destroy the normal project development database. `WPSE_SMOKE_CORE` selects a WordPress core source, `WPSE_SMOKE_PHP` selects the Playground PHP runtime and `WPSE_SMOKE_PLUGIN_PATH` can point the journey at the generated package staging directory. The release matrix commands are documented in `docs/RELEASE-PROCESS.md`.

Start the full Docker-backed WordPress environment when Docker is available:

```sh
npm run env:start:docker
```

## Quality commands

```sh
composer lint
composer analyse
composer test:unit
composer test:integration
composer security:audit
npm run lint:js
npm run lint:css
npm run build
npm run audit:production
npm run test:e2e:install
npm run test:e2e
npm run test:performance
npm run i18n:check
npm run test:release
```

`composer test:integration` delegates to the real WordPress Playground smoke journey described above; it is deliberately not an empty or WordPress-stubbed PHPUnit suite. `npm run test:e2e:install` installs the pinned Chromium build once, and `npm run test:e2e` first builds the exact staging package and then runs isolated browser regressions against that package in another disposable Playground site. `WPSE_E2E_CORE` and `WPSE_E2E_PLUGIN_PATH` are optional overrides for compatibility work. `npm run test:performance` builds the release package and enforces the bounded dataset and budgets in `docs/PERFORMANCE-BUDGETS.md`; its fixture site is always destroyed. `composer qa` and `npm run qa` are the normal pre-handoff gates. `npm run test:release` additionally proves archive contents, shipped PHP syntax, the production autoloader, checksum integrity and byte-for-byte reproducibility. The official Plugin Check result is produced in CI against the same staging directory.

CI runs the complete browser matrix in two native Playwright shards on separate
machines (`npm run test:e2e -- --shard=1/2` and `--shard=2/2`; ADR-111).
Both must pass. Each retains the same timeouts, one worker and zero retries.
The ordinary local command still runs every test. Do not run shards concurrently
on one computer: each disposable WordPress site uses port 8888.

The Gutenberg browser journey authenticates the disposable administrator, inspects all sixteen atomic and primary-component registrations, serializes dynamic blocks and requests their authenticated ServerSideRender previews. Public companion pages verify the complete explicit-source palette, the three primary components, the Add to Calendar action, a JavaScript-free fallback and the absence of editor JavaScript from visitor requests.

For an Elementor matrix run, activate MiMe Simple Events and Calendar plus the target official Elementor package in an isolated WordPress site. Run the inspector as that site's administrator (replace `1` with its user ID):

```sh
wp --user=1 eval 'require "wp-content/plugins/mime-simple-events-calendar/tests/Compatibility/elementor-inspector.php";'
```

Using a normal PHP include preserves the inspector's strict-types declaration on PHP 8.2; `wp eval-file` may inject statements ahead of it. The inspector verifies all widget names, categories, dependencies, individual field controls (including expanded border and typography groups), optimized DOM and strict explicit-source rendering. Run it against the documented minimum 3.x and current tested 4.x packages before release; it is development tooling and is not included in the release archive. With a packaged plugin, mount the repository's `tests/Compatibility` directory separately and adjust the include path.

## Change workflow

1. Confirm the requested behaviour and non-goals.
2. Identify security, compatibility, accessibility and performance risks.
3. Add or update tests.
4. Make a focused implementation.
5. Run automated gates.
6. Execute the applicable manual checks in `docs/QA-CHECKLIST.md`.
7. Update documentation and `CHANGELOG.md` when behaviour changes.

Commits should be cohesive and use an imperative summary. Do not commit generated dependency directories, secrets, local environment files, logs or test caches.

## Review expectations

A review must verify correctness against the specification, not only code style. It must also check permission boundaries, nonce handling, input validation, contextual escaping, query limits, time-zone behaviour, accessibility, translations, backward compatibility and test quality.

## Optional MCP qualification

`npm run test:mcp` builds the staging package and runs a disposable real
WordPress + official MCP Adapter test on port 8892 (override with `WPSE_MCP_PORT`), including authenticated
HTTP MCP initialization/discovery/tools, privacy, schema, native save, editing, explicit publication, retry
and interleaved atomic claims, interrupted saves, revocation, cleanup and
retained-content uninstall. The adapter version and checksum are pinned in
`tools/mcp-adapter.json`; it is not bundled. `WPSE_MCP_CORE` selects 6.9 or
7.2. Set `WPSE_MCP_ADAPTER_VERSION` to `0.7.3` or `0.7.4` (default).
`WPSE_MCP_ADAPTER_ZIP` can reuse an archive matching the selected digest.
Run all four combinations. Verify that unsupported versions leave the endpoint
unavailable. For a new release, follow the [adapter review](docs/RELEASE-PROCESS.md#adapter-review).
The fixture has a random private token and only runs in a local environment.
For the local owner demo, the runner uses the existing pinned Playground CLI
with one worker and waits for its completed blueprint Ready message before HTTP.
Multiple Playground SQLite workers were observed losing ordinary core-post
writes; they are not a valid database concurrency oracle. Set
`WPSE_MCP_RUNTIME=docker` to qualify the same suite against real MariaDB/Apache
concurrency. Both WordPress versions in CI require that Docker mode. The
deterministic lost-claim interleaving remains mandatory in both modes. No
assertion, budget or dependency patch is introduced to hide the SQLite failure.

`npm run test:mcp -- --keep` retains a disposable owner test site and writes
private connection details outside the repository; it skips destructive final
credential/uninstall checks, so run the ordinary command first. Follow
[AI-MCP-TESTING.md](docs/AI-MCP-TESTING.md). Never commit credentials or connect
an administrator account. Test natural-language interpretation separately;
a protocol pass is not an LLM acceptance result.
