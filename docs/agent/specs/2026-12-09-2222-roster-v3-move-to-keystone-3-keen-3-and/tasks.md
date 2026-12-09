# Tasks: Roster v3: move to Keystone 3, Keen 3 and Cortex 3

Code and tests first (group 1), then docs (group 2). Each ends with the suite green.

## Group 1: Move the code and tests to Keystone 3, Keen 3 and Cortex 3
depends on: none
files: composer.json, testbench.yaml, src/RosterServiceProvider.php, src/Roster.php, src/Facades/Roster.php, src/Support/Audit.php, src/Mcp/RosterServer.php, src/Mcp/Tools/ListRosterHistoryTool.php, src/Domains/Transfer/Events/ImportRowApplyingActionEvent.php, src/Domains/Transfer/Events/ImportRowAppliedActionEvent.php, config/roster.php, tests/TestCase.php, tests/KeenTestCase.php, tests/CortexTestCase.php, tests/Cortex/CortexTest.php, tests/Modes/Keen/KeenAuditTest.php, tests/Feature/KeystoneTest.php, tests/Feature/ComposerTest.php, tests/Feature/Transfers/TransferEventsTest.php, tests/Feature/PerformanceTest.php, tests/Authorization/McpAuthorizationTest.php, tests/Authorization/HttpAuthorizationTest.php, tests/ArchTest.php, openapi.json, client/, docs/agent/standards/roster/testbench-environment.md
criteria: 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 14

- [ ] 1.1 Write tests: ComposerTest (require = keen + keystone `^3.0`, dev cortex/impex `^3.0`, suggest cortex + impex, alias `3.0.x-dev`); KeystoneTest (history 404 and no `list-roster-history-tool` while `roster.audit.enabled` is false, `Roster::auditing()` false/true); history route and Keen's tool for guest 401 / no ability 403 / `roster.audit.view` only 200 (Authorization, auditing on); TransferEventsTest on Keen's `UnauditedActionEvent`; CortexTest per Cortex UPGRADE (no `withoutHistory()`, `Cortex::packages()->for()`, Keen's history tool offered while auditing, `roster.cortex.enabled` false); ArchTest removed-names check over `src/` and `config/`; KeenAuditTest imports switched
- [ ] 1.2 `composer.json` constraints, suggest and branch alias; `testbench.yaml` Keen migrations; base `TestCase` boots `KeenServiceProvider` (after Impex, before Roster) with `roster.audit.enabled` false, `KeenTestCase` sets it true; update `roster/testbench-environment`
- [ ] 1.3 `RosterServiceProvider`: drop `registerCortex()`, `loadHistoryRoutes()`, `definition()`'s `authorizeHistory()`; `Keen::authorizeHistory('roster', ...)` in `boot()`; `registerAudit()` on `Keen::audits()` with Keen's `AuditHooks`/`History`; `Support\Audit`, the import-row events and `Roster::auditing()` (and facade docblock) on Keen
- [ ] 1.4 Delete `ListRosterHistoryTool` and its `RosterServer::TOOLS` entry; update config banners for `audit`/`cortex`
- [ ] 1.5 `composer client:generate`; commit `openapi.json` and `client/` together
- [ ] 1.6 Run vendor/bin/pest (and `composer test`); all green

## Group 2: Release docs: CHANGELOG, UPGRADE, README, Boost skill, CLAUDE.md
depends on: 1
files: CHANGELOG.md, UPGRADE.md, README.md, resources/boost/skills/roster-development/SKILL.md, CLAUDE.md, src/Mcp/RosterServer.php, tests/Feature/DocsTest.php
criteria: 13, 14

- [ ] 2.1 Write tests: DocsTest expects Keen-namespaced `AuditHooks` in README and the Boost skill, no "when Keen is installed"/Keystone audit wording, UPGRADE.md "Upgrading to 3.0 from 2.x" with the moved items, CHANGELOG "To be released as v3.0.0"
- [ ] 2.2 CHANGELOG Unreleased (Breaking/Changed) and new UPGRADE.md
- [ ] 2.3 README (features, Auditing, Audit context, route and tool tables, Cortex), Boost skill, CLAUDE.md architecture bullets, `RosterServer` instructions
- [ ] 2.4 Run vendor/bin/pest (and `composer test`); all green
