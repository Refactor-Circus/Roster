Risk: high

## What changed
- Dependencies: `composer.json` now requires Keystone, Keen and Impex `^3.0`; Cortex 3 is dev-only and the only suggestion; branch alias is `3.0.x-dev`.
- Audit and history: `Support\Audit` and the import row events use Keen's `AuditHooks` and `UnauditedActionEvent`. `Roster::auditing()` answers `Keen::audits('roster')`. The provider drops `registerCortex()` and `loadHistoryRoutes()`. `boot()` registers the history rule with `Keen::authorizeHistory('roster', ...)`, which checks global `roster.audit.view`.
- MCP: `ListRosterHistoryTool` is deleted and `RosterServer::TOOLS` is one shorter. Keen offers `list-roster-history-tool` while Roster audits.
- Transfers: a new `roster.transfers.enabled` flag (default on) replaces the `class_exists(Impex)` guard. It gates flow registration and the four write actions.
- Config, docs and tests: `config/roster.php` has new banners, a `transfers.enabled` entry and list-of-string middleware defaults. CHANGELOG, UPGRADE.md, README, the Boost skill and AGENTS.md are updated. `openapi.json` and the client are regenerated. Tests boot Keen in the base `TestCase`, and `ArchTest` checks for the removed names.

## Why
Roster has to run on Keystone 3, Keen 3 and Cortex 3 with the same behaviour for callers. Keen now owns the audit history route and tool, and Cortex pulls Roster in itself. Decisions that shaped it:
- D-001: Roster requires Impex and gets a `roster.transfers.enabled` switch.
- D-002: tests boot Keen, with auditing off where it gets in the way.
- D-003: Roster keeps its own `roster.audit.view` permission.
- D-004: tests tell package routes from Keen's by controller namespace.
- D-005: fixed counts of `TOOLS` are dropped.
- D-006: the worktree installs sibling packages as copies so `openapi.json` is generated correctly.

## Look at
- `composer.json`: the dependency change. Roster now requires Keen and Impex, which is a breaking change for hosts.
- `src/RosterServiceProvider.php:104`: the history rule in `boot()` must keep the `roster.audit.view` semantics. No other ability should be needed.
- `src/Domains/Transfer/Services/Transfers.php`: `available()` reads the flag with `Package::flag()`. The Transfer provider registers flows only while it is on.
- `config/roster.php`: the new `transfers.enabled` entry, the banners and the middleware defaults.
- `src/Mcp/RosterServer.php`: the `TOOLS` list and the instructions that mention Keen's history tool.

## Tested
The round 2 gate passed: `composer test` (PHPStan, Pint, Pest) and `ringside check`.
- Criterion 1: `ComposerTest`.
- Criteria 2 to 4, 7: `KeystoneTest`, `HttpAuthorizationTest`, `McpAuthorizationTest`.
- Criterion 5: `KeenAuditTest`.
- Criterion 6: `TransferEventsTest`.
- Criterion 8: `CortexTest`.
- Criterion 9: `ArchTest`.
- Criteria 10 and 16: `DefaultsTest`.
- Criterion 11: `TestCase`, `KeenTestCase` and `testbench.yaml`.
- Criterion 12: `OpenApiTest`.
- Criterion 13: `DocsTest`.
- Criteria 15 and 17: `TransfersSwitchTest`.
- Criterion 18: `DocsTest`.

## Risks
- This is a major release with breaking dependency, MCP and config changes. Roster now installs Keen and Impex, so hosts must run both packages' migrations.
- `ListRosterHistoryTool` is removed. Guardian references none of the removed names, according to the spec.
- Holders of `roster.audit.view` no longer need `keen.entries.view`. The `roster.audit.view` check now runs through Keen's rule, so a mistake there would expose or hide history.
- `openapi.json` changed. The history 404 message is now Keen's.
- The job installs against Impex v3 and the other v3 siblings, which must be built first.
- `openapi.json` is generated with the sibling packages installed as copies (D-006). A symlinked install would produce a different document.
- Nits: 0. No findings are left.
