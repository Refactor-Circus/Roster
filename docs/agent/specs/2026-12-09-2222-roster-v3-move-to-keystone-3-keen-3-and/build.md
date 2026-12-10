# Build

## Group 1 (salvaged)

**Found.** No index lock, merge or rebase. The previous build agent had left 1.1 to 1.4 done but uncommitted: `ListRosterHistoryTool` deleted (staged) and every listed source, config, test and standard file edited (Keen 3 imports, `Keen::authorizeHistory('roster', ...)` in `boot()`, `registerAudit()` on `Keen::audits()`, `Roster::auditing()` on Keen, no `registerCortex()`/`loadHistoryRoutes()`, `TOOLS` without the history tool, Keen booted in the base `TestCase` with `roster.audit.enabled` false, `KeenTestCase` turning it on, composer constraints/suggest/alias, `testbench.yaml`, the standard, and the tests of 1.1). `openapi.json` and `client/` had not been regenerated. Two files outside the group's list also had changes: `tests/Pest.php` (`mcpTool()` takes a `Tool` instance, needed to call Keen's `ListHistoryTool`) and `tests/Feature/Mcp/OutputSchemaTest.php` (fixed count dropped, D-005).

**Did.** Reviewed the diff against the criteria. Reworded the Cortex config banner so it names the `server` key (`roster`) and doesn't read as if the server is registered as `server`. Ran `composer client:generate` (task 1.5).

**Committed.** Every listed path plus `tests/Pest.php` and `tests/Feature/Mcp/OutputSchemaTest.php`. Both are group 1's own work: group 2 depends on group 1 and hasn't started, and D-004/D-005 allow test edits outside the list.

**Open.** `openapi.json` now shows the expected history 404 message (`No audit log is available.`), but every list endpoint lost its resource type (`Array of items`, `items: {type: string}`) and `UserSummaryResource` left the components, with matching changes in `client/src/schema.d.ts`. Cause: `vendor/refactor-circus/keystone` is a symlink to a sibling checkout. Scramble's `InferConfig::shouldAnalyzeAst()` treats only paths containing `/vendor/` as vendor, so it AST-analyzes Keystone's `JsonResource::collection()` and loses the collected type. Impex's v3 salvage committed the same regression. The committed file matches this environment's export, which `OpenApiTest` compares against. Fixing it needs `workbench/app/Providers/WorkbenchServiceProvider.php`, outside this group, and is returned as a decision.

**Left.** 1.6: the suite was not run here (the gate runs it). `tests/Feature/PerformanceTest.php` is unchanged. If booting Keen in every test changes query counts, fix it there.
