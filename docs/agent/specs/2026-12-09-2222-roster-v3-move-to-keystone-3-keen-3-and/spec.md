# Spec: Roster v3: move to Keystone 3, Keen 3 and Cortex 3

Ticket: [Refactor-Circus/Roster#19](https://github.com/Refactor-Circus/Roster/issues/19). Release: v3.0.0.

## Goal

Roster runs on Keystone 3.0, Keen 3.0 and Cortex 3.0 with the same behaviour for its callers: Keen records Roster's changes with Roster's labels, subjects, scopes, context and redaction; `GET {prefix}/history` and `list-roster-history-tool` still serve Roster's history to holders of the global `roster.audit.view` (now served by Keen); Cortex agents still get Roster's tools (now pulled by Cortex).

## Acceptance criteria

1. `composer.json`: `require` has `refactor-circus/keystone`, `refactor-circus/keen` and `refactor-circus/impex`, each `^3.0`, and no other suite package (D-001); `require-dev` has `refactor-circus/cortex` `^3.0` and neither Keen nor Impex; `suggest` lists only `refactor-circus/cortex`; `extra.branch-alias.dev-main` is `3.0.x-dev`. `tests/Feature/ComposerTest.php` asserts all of it.
2. `RosterServiceProvider` calls neither `registerCortex()` nor `loadHistoryRoutes()`, and `definition()` sets no history rule; `boot()` registers the rule with `Keen::authorizeHistory('roster', ...)` (global `roster.audit.view` through `Authorizer::check()`).
3. `src/Mcp/Tools/ListRosterHistoryTool.php` is deleted and `RosterServer::TOOLS` lists no history tool. While Roster audits, `RosterServer` offers Keen's `list-roster-history-tool`; with `roster.audit.enabled` false it does not.
4. `GET {prefix}/history` (`roster.history.index`), served by Keen while Roster audits: a guest gets 401, a signed-in user without `roster.audit.view` 403, a holder of global `roster.audit.view` granted nothing else (no `keen.entries.view`, no app-defined `viewAuditLog`) 200 with Roster's entries; with `roster.audit.enabled` false it answers 404. The history tool answers the same holder and refuses the user without the ability.
5. `Support\Audit` registers on `RefactorCircus\Keen\Audit\AuditHooks`, and `viewAuditLog` (`RefactorCircus\Keen\Audit\History::ABILITY`) is defined as global `roster.audit.view` unless the app defines it; every assertion of `tests/Modes/Keen/KeenAuditTest.php` (subject, scope, impersonator and transfer context, profile diff, redaction, other packages' context) passes with only its imports and history-tool references changed.
6. `ImportRowApplyingActionEvent` and `ImportRowAppliedActionEvent` implement `RefactorCircus\Keen\Contracts\UnauditedActionEvent`; `TransferFinishedActionEvent` does not.
7. `Roster::auditing()` (and the facade) keeps its signature and answers `Keen::audits('roster')`: true with Keen booted and `roster.audit.enabled` on, false with it off.
8. With Cortex 3 booted (`tests/Cortex`): the server is registered as `roster`; every tool in `RosterServer::TOOLS` is in Cortex's `ToolRegistry` tagged `roster`; Keen's `list-roster-history-tool` is offered while Roster audits; `roster.cortex.tools` limits the tools; published instructions and tool descriptions are served; `roster.cortex.enabled` false keeps Roster out. No file names `CortexIntegration` or `withoutHistory`.
9. No file under `src/`, `tests/`, `config/`, `workbench/`, `resources/`, `README.md` or `CLAUDE.md` names `RefactorCircus\Keystone\Audit\`, `RefactorCircus\Keystone\Cortex\`, `RefactorCircus\Keystone\Contracts\UnauditedActionEvent`, `ListRosterHistoryTool`, `RefactorCircus\Keystone\Mcp\Tools\ListHistoryTool`, `RefactorCircus\Keystone\Http\Controllers\HistoryController`, `withoutHistory`, `loadHistoryRoutes`, `registerCortex` or `->audits()`; `tests/ArchTest.php` checks `src/` and `config/` for these names (the spec folders under `docs/agent/specs/` and CHANGELOG/UPGRADE.md, which describe the move, are exempt).
10. `config/roster.php` keeps its `audit` and `cortex` sections, with banners that describe Keen and Cortex 3 (Keen always installed, `roster.audit.enabled` the switch; Cortex pulls Roster when installed); `roster.routes.middleware` and `roster.mcp.web.middleware` default to lists of strings; `tests/Defaults` (`ConfigShape::assertFollowsSuitePattern()` from Keystone 3) passes.
11. The test environment boots Keen everywhere: `tests/TestCase.php` registers `KeenServiceProvider` between Impex and Roster and sets `roster.audit.enabled` false; `KeenTestCase` sets it true; `testbench.yaml` lists Keen's migrations; `docs/agent/standards/roster/testbench-environment.md` says so.
12. `openapi.json` and `client/` are regenerated (`composer client:generate`) and `tests/Feature/OpenApiTest.php` passes with `roster.history.index` still documented.
13. CHANGELOG "Unreleased" says "To be released as v3.0.0" with Breaking entries (Keystone/Keen `^3.0`, Keen required, `ListRosterHistoryTool` removed, history served by Keen, imports moved to Keen) and Changed entries (Cortex pulls Roster, branch alias); a new `UPGRADE.md` "Upgrading to 3.0 from 2.x" tells hosts and extending packages what moved (Keen installed with Roster and its migrations, `AuditHooks` import, history and tool now Keen's, `keen.entries.view` not needed for `roster.audit.view` holders, Cortex automatic, `roster.audit.enabled`/`roster.cortex.enabled` switches); README, `RosterServer` instructions, the Boost skill and CLAUDE.md describe the v3 wiring and drop "when Keen is installed" and Keystone-namespaced audit code; `tests/Feature/DocsTest.php` checks the new wording.
14. `composer test` (PHPStan, Pint, type coverage, Pest) passes.

## Design

- **Composer.** As criterion 1. Keen in `require` because Roster uses Keen's API (hooks, `UnauditedActionEvent`, history rule); Impex in `require` because Roster's flows and transfer actions use Impex's classes (D-001). Cortex stays dev-only.
- **Transfers switch (D-001).** `Transfers::available()` reads `$package->flag('transfers.enabled', true)` instead of `class_exists(Impex::class)`; `TransferServiceProvider` registers the flows and the `RunFailed` listener only while it is on; the four write actions keep `ensureAvailable()`, and `TransfersUnavailableException::make()` names the flag (`roster.transfers.enabled` / `ROSTER_TRANSFERS_ENABLED`) instead of a package to install. Listing, showing and downloading earlier transfers still work while it is off.
- **Provider.** Delete `registerCortex()`, `loadHistoryRoutes()` and the `authorizeHistory()` chain in `definition()`. In `boot()`: `$this->app->make(Keen::class)->authorizeHistory('roster', fn (?Authenticatable $user): bool => ...check($user instanceof Model ? $user : null, 'roster.audit.view'))`. `registerAudit()` keeps its `booted()` callback and asks `Keen::audits($this->package())`; `AuditHooks` and `History` come from `RefactorCircus\Keen\Audit`.
- **`Roster::auditing()`** → `app(Keen::class)->audits('roster')`; facade docblock updated.
- **MCP.** Delete `ListRosterHistoryTool` and its `TOOLS` entry; keep the instructions sentence naming `list-roster-history-tool` (Keen adds it under that name). Tests reach it as `new \RefactorCircus\Keen\Domains\Audit\Mcp\Tools\ListHistoryTool($package)` through `mcpTool()` (Keystone's `McpTools::call()` takes an instance).
- **Tests.** Base `TestCase` boots Keen with `roster.audit.enabled` false; `KeenTestCase` turns it on. `KeystoneTest`'s history assertions become "404 and no tool while `roster.audit.enabled` is false". `HttpAuthorizationTest`/`McpAuthorizationTest` history cases run with auditing on. `CortexTest` per Cortex UPGRADE ("Suite packages"): `RosterServer::TOOLS` without `withoutHistory()`, `Cortex::packages()->for($package)` where `CortexIntegration::for()` was used, assert Keen's history tool name. `ArchTest` gains the removed-names check (criterion 9).
- **Docs.** CHANGELOG, UPGRADE.md, README "Auditing", "Audit context", route and tool tables, Boost skill, CLAUDE.md architecture bullets, config banners. Mention `keen:import-roster` unchanged.

## Out of scope

- Impex v3 itself (Roster only requires it); Roster's Impex flows beyond the switch in D-001.
- Changing what Roster teaches the audit log, its abilities, routes, or the Atrium module.
- Keen's `keen:import-roster`: unchanged in Keen 3, names no Roster class.

## Risks and open questions

- **Build waits for Impex v3.** Impex `^2.1` requires Keystone `^2.1`; the worktree cannot be installed until Impex has a v3 build.
- **Keen in every test.** Booting Keen in the base `TestCase` may change query counts (`PerformanceTest`) or add listeners; `roster.audit.enabled` false keeps Roster's events out of Keen. Fix in tests, never by guarding Keen in `src/`.
- **OpenAPI drift.** Keen's history controller documents a different 404 message ("No audit log is available."), so `openapi.json` and the client change.
- **Public API for dependents (Guardian):** `ListRosterHistoryTool` removed; `RosterServer::TOOLS` shorter by one; installing Roster installs Keen. Guardian references none of these.
- Impex required (D-001): installing Roster installs Impex, and hosts must run Impex's migrations; Impex v3 must be built before this job can install (`../Impex--2026-12-09-2222-impex-v3-move-to-keystone-3-keen-3-and-c`).

## Addendum 2026-12-09: user decisions D-001 to D-003

The user decided (2026-12-09) that Roster requires Impex in this migration with a `roster.transfers.enabled` switch (D-001), that loading Keen in the base `TestCase` with auditing off where it gets in the way is the suite rule (D-002), and that every package keeps its own history permission, Roster's being `roster.audit.view` through `Keen::authorizeHistory()` (D-003, criteria 2 and 4 unchanged). Criterion 1 is revised above.

### Acceptance criteria

15. `src/` has no `class_exists(` naming Impex; `Transfers::available()` answers `roster.transfers.enabled` read with `Package::flag()` (default true, env strings such as `"false"` turn it off).
16. `config/roster.php` has `transfers.enabled` (`ROSTER_TRANSFERS_ENABLED`, default true) first in the `transfers` section, and the section banner says Impex is required, what the flag does and that it is on by default; `tests/Defaults` asserts the default.
17. With `roster.transfers.enabled` false: starting an import or export, confirming an import and cancelling a transfer throw `TransfersUnavailableException` whose message names `roster.transfers.enabled`; Roster's flows are not registered with Impex's `FlowRegistry`; listing transfers still works. With it on (default) the flows are registered. These run as a feature test with per-test config; `tests/Modes/TransfersUnavailable/` and `tests/TransfersUnavailableTestCase.php` are deleted and `tests/Pest.php` no longer binds them.
18. UPGRADE.md says Impex is now installed with Roster (run its migrations) and that `roster.transfers.enabled` replaces "leave Impex out"; CHANGELOG has the Breaking entry; README's CSV section, the Boost skill, CLAUDE.md and the `roster/testbench-environment` standard (no TransfersUnavailable mode) say the same.
