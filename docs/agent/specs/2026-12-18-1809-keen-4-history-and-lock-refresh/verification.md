# Verification: Keen 4 history and lock refresh

Date: 2026-12-18 · Result: PASS

| Check | Result | Detail |
| --- | --- | --- |
| Criterion 1: `composer | pass | tests/Feature/ComposerTest.php "it requires Impex 3, Keen 4 and Keystone 3 and no other suite package"; composer.local.lock: keen 4.0.0, keystone 3.0.4, laravel/framework v13.48.0 |
| Criterion 2: `config/roster | pass | config/roster.php `keen` section; tests/Feature/KeystoneTest.php "it registers its history route inside its own API group" |
| Criterion 3: With the routes flag on, `roster | pass | tests/Feature/KeystoneTest.php "it registers its history route inside its own API group"; tests/Modes/Keen/KeenAuditTest.php "it serves Roster's history once Keen is installed, behind roster.audit.view" |
| Criterion 4: With the routes flag off at boot, no history route is registered | pass | tests/Modes/HistoryOff/HistoryOffTest.php "it registers no history route while roster.keen.history.routes is off" |
| Criterion 5: The MCP server's tool search finds `list-roster-history-tool` once whi | pass | tests/Feature/KeystoneTest.php "it declares no history tool; Keen offers ...", "it offers the history tool only while roster.keen.history.mcp is the boolean true" (false, 'true', 1, null), "it adds the history tool once however often the context is built"; tests/Modes/HistoryOff "it offers no history tool ..." |
| Criterion 6: The user model's password column is redacted via `redactFor()`; no `re | pass | tests/Modes/Keen/KeenAuditTest.php "it redacts passwords"; src/Support/Audit.php |
| Criterion 7: History authorization (`roster | pass | tests/Authorization/HttpAuthorizationTest.php, McpAuthorizationTest.php history cases; tests/Feature/KeystoneTest.php "it answers the history route with 404 while roster.audit.enabled is false" |
| Criterion 8: Cortex no longer offers the history tool | pass | tests/Cortex/CortexTest.php "it leaves Keen's history tool on Roster's own server, out of Cortex" |
| Criterion 9: The test base refuses stray HTTP requests | pass | tests/TestCase.php setUp `Http::preventStrayRequests()` (every test case extends it) |
| Criterion 10: README, UPGRADE | pass | tests/Feature/DocsTest.php; tests/Feature/OpenApiTest.php "it matches a fresh export of the workbench" |
| Tasks | pass | all boxes ticked |
| Full gate | pass | `composer test` exit 0 (PHPStan, Pint, type coverage 100%, 1162 tests) |
| Standards drift | pass | `vendor/bin/ringside check` exit 0 |

## Notes
- Local install only: the committed manifest needs Cortex and Impex releases that accept `keen ^4`.
