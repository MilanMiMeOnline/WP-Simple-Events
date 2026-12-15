# 1.2.0-beta.1 — local AI/MCP qualification

Date: 20 November 2026. Base: released 1.1.3 / `0f9229d`.
Branch: `codex/mcp-1.2-pilot`. No commit, push, tag, release or deployment.
This is a test candidate, not approval for a public release.

## Scope and reviews

The updated functional/technical analysis and ADR-114 preceded implementation.
Five private abilities expose context, bounded event/term reads and single
one-off draft creation through the separately installed official MCP Adapter
0.7.2. AI is disabled by default and blocked on multisite. Existing persistence,
calendar, templates, unknown-end semantics and optional builders remain intact.

Developer review checked hook timing and absent dependency behavior; strict
schemas and bounded serialization; native REST validation/persistence; atomic
claim/slot/cache behavior; verification after save; retry and partial-failure
semantics; cron/uninstall retention; and removal cost of the external adapter.
The client receives a fresh request key from context for a new operation;
retries must retain the previous key and exact normalized input.

QA/security review separately checked permission failure paths, anonymous and
subscriber access, other-user/private/password-protected events (including a
privileged caller), thrown capability checks, default MCP server and generic
ability REST bypasses, invalid fields/dates/DST/timezones/terms/media, account
and option revocation, and absence of executable description content. Native
REST remains accessible under the limited account's own permissions; MiMe's
switch is not credential revocation. This is not an independent penetration test.

### Findings corrected during qualification

- WordPress abilities reject underscores: use API-valid `wpse-events/...`
  names while retaining `wpse_` for PHP-global identifiers.
- Protocol 2025-11-25 requires a session header after initialization; tests
  exercise the actual HTTP lifecycle and initialized notification.
- Playground's automatic administrator login invalidates authentication tests;
  the disposable fixture disables it and authenticates normally.
- WordPress normalizes numeric HTML entities during KSES; preflight now applies
  the same safe normalization before exact persisted-content verification.
- `add_option()` is an upsert, not an atomic insert-only claim. ADR-114 permits
  one prepared INSERT IGNORE boundary with cache invalidation. Its two narrowly
  justified PHPCS database annotations document that operation only. A temporary
  mutated package using add_option produced different event IDs (10 and 11)
  for concurrent HTTP creates; the unchanged regression detected the defect.
  The final implementation must pass both HTTP concurrency and deterministic
  SQL-boundary interleaving. No production source was replaced by that mutant.
- Playground 3.1.44's default six SQLite workers lost concurrent ordinary core
  post writes outside MiMe hooks: both returned HTTP 201 / ID 13, but only the
  second title survived. Evidence: `playground-native-concurrency.json` in the
  local log directory. Previous successful Playground parallel runs therefore
  do not qualify database concurrency. ADR-114 requires Docker/MariaDB for that
  proof and one Playground worker for the owner demo. No assertion was removed.

## Evidence

Local environment: Node 24.21.0, PHP 8.3.36 for static/unit tooling; PHP 8.2 for
real WordPress/MCP and browser checks. Docker 29.8.2 with `mariadb:lts`, image
digest `sha256:4aaf88b3106382c8c18e49f0cec60267be618fc22f858c4503afb2a2555afed3`,
qualifies concurrent database writes. Logs are local under
`/private/tmp/mime-mcp-120`; credentials are excluded from logs and this report.

- `composer validate --strict`: passed.
- `composer qa`: passed, 798 unit tests / 3312 assertions; PHPCS and PHPStan clean;
  Composer advisory audit clean.
- `npm run qa`: passed, 116 tooling tests; build, JavaScript/CSS lint and full
  npm audit clean (zero known advisories).
- After the final runner/CI adjustments: JavaScript lint, all 116 tooling tests,
  fixture PHPCS and `git diff --check` passed; archive checksum unchanged. The
  restricted tooling rerun could not bind a loopback test port (EPERM); the
  authorized rerun passed. No failed restricted run was counted as a pass.
- Translation regeneration/check: passed.
- Official adapter package: SHA-256
  `baab734f26bd347a87947d141bb0728a8594ab7f17af03d2ae2e95e31d828b5b`;
  audit of its installed non-dev packages found no advisories/abandoned packages.
  This does not imply an audit of all adapter source or future versions.
- Browser: all 42 existing regressions passed; the added AI settings journey
  passed separately after making native form submission/keyboard navigation
  explicit and verifying the stored disabled state after reload. No timeout or
  retry budget was increased and no assertion was removed.
- Final archive verification/reproducibility: passed, 394 entries, SHA-256
  `2dba3dfc413bd0529429a5db2e3784485e11c354d51c74d880c56bdb69693fed`.
  No adapter, fixture, credential or development dependency is bundled.
- Final WordPress 6.9 and 7.1.5 MCP runs on Docker/MariaDB both passed real HTTP
  initialization, five tools, public/own-draft search/get, terms, actual parallel
  create/replay, denied protected reads, generic exposure tests and the full PHP
  integration suite, including credential revocation and retained-content
  uninstall. Evidence: `mcp-mariadb69.log` and `mcp-mariadb715.log`.
- Final WordPress 7.1.5 owner keep-run passed on single-worker Playground,
  including deterministic SQL-boundary interleaving. Its HTTP requests are
  serialized; it is not the parallel-database proof. This mode intentionally
  skips destructive credential revocation/uninstall to leave the demo usable.
- Several wp-env cold starts reported HTTP availability before blueprint setup
  completed; retained logs showed activation-time missing WordPress database
  tables. Failures were not counted as passes. The MCP harness now starts the
  same pinned Playground CLI directly and waits for its complete Ready message
  before the first HTTP request. Constants precede plugin activation. Setup or
  application failures are fatal; no write is automatically retried. This is a
  development-runner change, not a runtime plugin or dependency patch.
- Ordinary packaged WordPress 6.9 / PHP 8.2 smoke journey: passed, adapter absent
  and AI disabled.
- Ordinary packaged WordPress 7.1.5 / PHP 8.2 smoke journey: passed, adapter
  absent and AI disabled.
- Historical upgrades: all 14 checksummed releases (0.2.3 through 1.1.3) passed,
  plus clean activation, missing-table repair, deactivation/reactivation and
  retained/destructive uninstall paths on WordPress 6.9 / PHP 8.3.
- Performance: all existing budgets passed on WordPress 7.1.5 / PHP 8.2,
  including all 17 real-WordPress coverage cases and the full bounded dataset.
  Query, duration, response-size and cardinality limits were unchanged.
  An earlier fixture-start transport failure was not counted as a measurement.

## Remaining acceptance and release gates

The owner's natural-language Codex test is intentionally pending. Deterministic
HTTP tests verify the integration boundary, not model interpretation, wording
or approval UX. Global Codex configuration has not been changed. Setup guidance
and a private HTTP-header configuration are supplied for the owner test.
The installed Codex CLI 0.167.0-alpha.4.1 preserves http_headers but silently
drops the newer documented http_headers_helper; the profile uses the locally
verified option. Its temporary configuration contains a credential and is
mode 0600 outside the repository. The owner must keep personal configuration
private; no credential enters this report or the plugin archive.

No hosted CI or official Plugin Check has run for this unpublished branch.
The added MCP CI matrix and existing full PHP/WordPress/builders/release matrix
must pass after authorization to push. MariaDB concurrency was qualified locally;
MySQL-specific behavior and persistent-object-cache concurrency remain untested.
The exact deployed Codex/client authentication profile and published release
artifact also need qualification. Single-worker Playground is only the owner
demo and ordinary functional environment. Multisite remains explicitly blocked.

The exact adapter-version gate intentionally fails closed on an adapter update;
requalification is necessary. Application Passwords are account-scoped, not
MiMe-endpoint-scoped. The pilot role has no publish/delete/admin/upload/edit-others
rights but can edit its own drafts through native WordPress. Unknown write
outcomes require inspection; no automatic rollback or eternal exactly-once
promise is made. Event descriptions and tool output remain untrusted model input.

Adapter 0.7.2 emits tool errors as text and omits WP_Error data in its client
response. Known partial IDs remain permission-checked internally, but the
client may need own-draft search/manual inspection to locate the draft. The
error explicitly forbids automatic recreation; no structured recovery UI is
claimed in this beta. Null adapter handlers prevent error-data logging.

## Local maintenance on 15 December 2026

This entry supersedes the earlier adapter qualification for the local pilot.
The public release and installed customer sites are outside this run.

- WordPress 7.2 converted a textual all-day flag before the ability callback.
  The original integration assertion failed on that field. The new validation
  filter checks only MiMe actions before sanitization. Raw HTTP and direct
  ability tests reject the string and accept a boolean with the same request ID.
- Docker/MariaDB and PHP 8.2 passed the full MCP suite on WordPress 6.9 and 7.2
  with the verified 0.7.3 adapter. Tests covered all five tools, private content,
  simultaneous retries, revocation and uninstall with event retention.
- Composer validation, PHPCS, PHPStan, 800 unit tests and 3,323 assertions passed
  on each of PHP 8.2.36, 8.3.37 and 8.5.13. The isolated adapter test uses the
  vendor's actual WP_MCP_VERSION name with a line-local prefix exception.
- The initial npm audit reported 11 affected entries. Both embedded parser tests
  and the Git library regression now cover reserved NTFS aliases. The new
  minimatch version rejects excess expansion with a RangeError. Each consumer
  must reject the large case and still match within the configured budget.
  All 117 tooling tests, JS and CSS lint, full npm and Composer audits passed.
- A forced-colors test found 1.02:1 contrast on the active calendar tab.
  System button colors and an underline keep the selected view distinguishable.
  Browser setup isolates dashboard requests from external feeds. The initial
  trace showed two dashboard requests taking over 23 seconds together.
  Assertions and timeout budgets are unchanged.
- Translation check and two reproducible archive builds passed. Local ZIP SHA-256
  `43c6e645547b0e0be080d4ea34d156627afcd52acaece3c6eb558f945db1f79f`.
- The local Codex client discovered the five allowed actions with the newly
  configured loopback profile. In an ephemeral client session it created a
  synthetic draft, retried the same request and read back the same ID with
  a blank end time. The WordPress admin list contained exactly one matching
  draft. Neither the credentials nor the test fixtures are in the archive.
- Playground MCP qualification also passed with a single worker. The retained
  demo uses a separate copy of the package, an owner-only admin login file and
  loopback binding. A new demo requires its own credentials.
- Browser verification passed all 43 cases on clean WordPress 7.2 instances
  in the two CI partitions (33 and 10). The initial single run hit its global
  timeout and left a stale listener. One subsequent attempt targeting that old
  instance was discarded. Final passes used fresh exports of the 7.2 tag and
  the final staging package, including the forced-colors fix.
- Packaged smoke journeys passed on WordPress 6.9 and 7.2. The 7.2 run
  was repeated against the final ZIP staging contents. The 6.9 smoke and
  MariaDB runs preceded the CSS-only calendar fix. Hosted CI and Plugin Check
  remain release gates. No publication was requested or performed.
