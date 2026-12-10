# Build

## Group 1 (salvaged)

**Found.** No index lock, merge or rebase. The previous build agent had left 1.1 to 1.4 done but uncommitted: `ListRosterHistoryTool` deleted (staged) and every listed source, config, test and standard file edited (Keen 3 imports, `Keen::authorizeHistory('roster', ...)` in `boot()`, `registerAudit()` on `Keen::audits()`, `Roster::auditing()` on Keen, no `registerCortex()`/`loadHistoryRoutes()`, `TOOLS` without the history tool, Keen booted in the base `TestCase` with `roster.audit.enabled` false, `KeenTestCase` turning it on, composer constraints/suggest/alias, `testbench.yaml`, the standard, and the tests of 1.1). `openapi.json` and `client/` had not been regenerated. Two files outside the group's list also had changes: `tests/Pest.php` (`mcpTool()` takes a `Tool` instance, needed to call Keen's `ListHistoryTool`) and `tests/Feature/Mcp/OutputSchemaTest.php` (fixed count dropped, D-005).

**Did.** Reviewed the diff against the criteria. Reworded the Cortex config banner so it names the `server` key (`roster`) and doesn't read as if the server is registered as `server`. Ran `composer client:generate` (task 1.5).

**Committed.** Every listed path plus `tests/Pest.php` and `tests/Feature/Mcp/OutputSchemaTest.php`. Both are group 1's own work: group 2 depends on group 1 and hasn't started, and D-004/D-005 allow test edits outside the list.

**Open.** `openapi.json` now shows the expected history 404 message (`No audit log is available.`), but every list endpoint lost its resource type (`Array of items`, `items: {type: string}`) and `UserSummaryResource` left the components, with matching changes in `client/src/schema.d.ts`. Cause: `vendor/refactor-circus/keystone` is a symlink to a sibling checkout. Scramble's `InferConfig::shouldAnalyzeAst()` treats only paths containing `/vendor/` as vendor, so it AST-analyzes Keystone's `JsonResource::collection()` and loses the collected type. Impex's v3 salvage committed the same regression. The committed file matches this environment's export, which `OpenApiTest` compares against. Fixing it needs `workbench/app/Providers/WorkbenchServiceProvider.php`, outside this group, and is returned as a decision.

**Left.** 1.6: the suite was not run here (the gate runs it). `tests/Feature/PerformanceTest.php` is unchanged. If booting Keen in every test changes query counts, fix it there.

## Group 2

**Files.** `src/Domains/Transfer/Services/Transfers.php`, `src/Domains/Transfer/TransferServiceProvider.php`, `src/Domains/Transfer/Exceptions/TransfersUnavailableException.php`, `config/roster.php`, `tests/Feature/Transfers/TransfersSwitchTest.php` (new), `tests/Defaults/DefaultsTest.php`, `tests/ArchTest.php`, `tests/Pest.php`, `docs/agent/standards/roster/testbench-environment.md`; deleted `tests/Modes/TransfersUnavailable/TransfersUnavailableTest.php` and `tests/TransfersUnavailableTestCase.php`.

**Did.**
- `Transfers::available()` reads `PackageRegistry::get('roster')->flag('transfers.enabled', true)`; the `class_exists(Impex::class)` guard and the `Impex` import are gone. `progress()` and `preloadProgress()` no longer ask `available()`: Impex's batch table is always there now, so earlier transfers keep showing their progress while the switch is off.
- `TransferServiceProvider` keeps its boot-time `available()` check, so the flows and the `RunFailed` listener are registered only while the switch is on (docblock updated).
- `TransfersUnavailableException::make()` names `roster.transfers.enabled` (`ROSTER_TRANSFERS_ENABLED`) instead of a package to install.
- `config/roster.php`: `transfers.enabled` (`filter_var(env('ROSTER_TRANSFERS_ENABLED', true), FILTER_VALIDATE_BOOLEAN)`) first in `transfers`. The banner says Impex is required and installed with Roster (migrations, queue worker, scheduler), what the switch does and that it is on by default.
- `withEnvironmentVariable()` moved from `tests/Defaults/DefaultsTest.php` to `tests/Pest.php`, because the switch test needs it too. `tests/Pest.php` no longer binds `TransfersUnavailableTestCase`.
- `roster/testbench-environment`: removed the `Modes/TransfersUnavailable` mode and added that the switch is covered per test.

**Tests.**
- `TransfersSwitchTest`. Default on: flows in `FlowRegistry` and a `RunFailed` listener. `available()` follows the flag, including `"false"`/`"0"` strings and the default when the key is unset. With the flag `false` and with `"false"`, start import, start export, confirm and cancel throw `TransfersUnavailableException` naming `roster.transfers.enabled`. The message names the env variable and no `composer require`. Listing still works, both through `ListTransfersAction` and `GET roster.transfers.index`. Booted with `ROSTER_TRANSFERS_ENABLED` `false`/`0` (through `refreshApplication()`, as in `DefaultsTest`), no flows and no `RunFailed` listener are registered.
- `DefaultsTest`: `roster.transfers.enabled` is true, `available()` is true and the flows are registered. The env variable is read as a boolean. `enabled` is the first `transfers` key. The banner names `refactor-circus/impex`, "installed with Roster", `ROSTER_TRANSFERS_ENABLED` and "On by default", and no longer says "optional".
- `ArchTest`: no `class_exists(` naming Impex in any `src/` file, with a check that the pattern catches the forms it targets.
- I didn't run the suite (the gate runs it). `composer analyse` passes, and `pint --test` passes over the whole repository after the fixes below.

**Outside the list.** Pint `ordered_imports` fixes only, left by group 1 (Keen imports placed after Keystone): `src/Domains/Transfer/Events/ImportRowApplyingActionEvent.php`, `src/Domains/Transfer/Events/ImportRowAppliedActionEvent.php` and `tests/Modes/Keen/KeenAuditTest.php`. Without them `composer test` fails its format check (criterion 14).

**Open for the gate or group 3.** `tests/Feature/DocsTest.php:350` still expects the standard to read ``McpServiceProvider`, `ImpexServiceProvider`, then `RosterServiceProvider` ``. Group 1 rewrote that line to include Keen (criterion 11), so the expectation needs updating in DocsTest, which group 3 owns. `roster/optional-surfaces` doesn't list the new switch yet. README, CHANGELOG, UPGRADE.md and the Boost skill still describe Impex as optional (group 3, criterion 18).

## Group 3

**Files.** `CHANGELOG.md`, `UPGRADE.md` (new), `README.md`, `resources/boost/skills/roster-development/SKILL.md`, `CLAUDE.md` (a symlink to `AGENTS.md`, so the edit is in `AGENTS.md`), `src/Mcp/RosterServer.php`, `tests/Feature/DocsTest.php`.

**Did.**
- CHANGELOG "Unreleased": "To be released as v3.0.0", with a pointer to UPGRADE.md. Breaking: Keystone/Keen `^3.0` with Keen required, Impex `^3.0` required with `roster.transfers.enabled` replacing "leave Impex out", `ListRosterHistoryTool` removed, history served by Keen (same route, Keen's 404 message, `roster.audit.view` holders need no `keen.entries.view`), audit imports moved to Keen. Changed: Cortex pulls Roster, branch alias `3.0.x-dev`, and the test environment.
- `UPGRADE.md` "Upgrading to 3.0 from 2.x": a "What moved" table, "Steps for applications" (require, Keen's and Impex's migrations, the `roster.audit.enabled`/`roster.transfers.enabled`/`roster.cortex.enabled` switches, history with no new permission, `route:cache`, tests on Keen's tool), "Steps for packages" (the `AuditHooks`/`UnauditedActionEvent` imports, `Roster::auditing()`, `TOOLS` one shorter) and "Stored data" (`keen:import-roster` unchanged).
- README: the intro feature list (Keen installed with Roster, a CSV feature line on Impex), Installation (the suite dependencies, `impex-migrations`, link to UPGRADE.md), Auditing (Keen installed, `roster.audit.enabled` the switch, Keen's `AuditHooks`, Keen serving the route and tool, `Keen::authorizeHistory()`, no `keen.entries.view` needed), the three "with Keen installed" audit notes now say "while Roster audits", CSV import and export (Impex installed with Roster, the switch, the exception naming the flag), the history route and tool table rows, Cortex (Cortex 3 picks Roster up), and Audit context (`RefactorCircus\Keen\Audit\AuditHooks`).
- Boost skill: install (dependencies, `impex-migrations`, UPGRADE.md), Cortex bullet, Auditing, CSV import and export, Audit context import, and two anti-patterns.
- CLAUDE.md/AGENTS.md: the Keystone bullet (dependencies, `definition()` with no history rule, `Keen::authorizeHistory('roster', ...)` in `boot()`, Keen serving history, Cortex 3 pulling Roster), `RosterServer`'s `TOOLS`, the audit bullet (`Keen::audits('roster')`, Keen's `AuditHooks`, `History::ABILITY`, the import-row events on Keen's `UnauditedActionEvent`, the ArchTest names check), the cross-domain list without the history tool, plus new bullets for the transfers switch (D-001) and the Keen-everywhere test environment (D-002).
- `RosterServer` instructions: "Every change is recorded in the refactor-circus/keen audit log while Roster audits; then list-roster-history-tool (served by Keen) reads Roster's history, for holders of the global roster.audit.view ability." (no "when installed").

**Tests.** `tests/Feature/DocsTest.php`:
- Updated: `refactorCircusNames()` also finds `RefactorCircus\Keen\...` names (with its self-test). The Extending Roster examples must name `RefactorCircus\Keen\Audit\AuditHooks` (and exist), not Keystone's. The testbench standard must read `McpServiceProvider`, `ImpexServiceProvider`, `KeenServiceProvider`, then `RosterServiceProvider` (the item group 2 left open).
- New: `PRE_V3_TERMS` (Keen or Impex optional, Keystone's audit namespace and `AuditHooks`, `Package::audits()`, the removed history/Cortex names) absent from README, the Boost skill and CLAUDE.md. Keen's `AuditHooks` in README Audit context/Auditing and in the skill's Extending Roster/Auditing. README Auditing, the history route row and the tool row on Keen. README CSV on Impex installed with Roster and `roster.transfers.enabled`. README Cortex. Per-file v3 needles for the skill and CLAUDE.md. `RosterServer`'s `#[Instructions]` (read by reflection). UPGRADE.md's section and its steps. CHANGELOG Unreleased, with its Breaking and Changed entries.
- I ran only `tests/Feature/DocsTest.php` (66 passed), plus `pint --test` on the two PHP files. The gate runs the full suite and `composer test` (3.4).

**Outside the list.** `AGENTS.md`: `CLAUDE.md` is a symlink to it, so editing CLAUDE.md is editing AGENTS.md.

**Deviations.** None.

## Rework round 1

**Files.** `dist/atrium/build.json`.

**Fixed.**
- Stale `dist/atrium` (blocker, `FrontendModuleTest` "built for the shared API 2.0"). Group 1 regenerated `client/src/schema.d.ts`, one of the module's build inputs (`../client/src`), without rebuilding. I ran `pnpm install --frozen-lockfile` and `pnpm build` in `atrium/` (pnpm 10.18.0 through npx, since pnpm is not on this machine's PATH). The change is type-only, so the emitted JS and CSS are byte-identical and only the `hash` in `build.json` changes.
- Stale Ringside files (blocker, `ringside check`). I ran `composer exec ringside sync`, which wrote the two stale generated files. Both are gitignored copies in the worktree (`.agents/`); tracked `AGENTS.md` was already current, so no tracked file changed. `ringside check` now passes.

**Tests.** `composer test:unit`: 1154 passed (3901 assertions).

**Outside the list.** None.
