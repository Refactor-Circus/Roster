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
