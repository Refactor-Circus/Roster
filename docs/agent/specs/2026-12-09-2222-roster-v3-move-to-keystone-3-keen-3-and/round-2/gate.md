VERDICT: PASS

# Gate, round 2

- `composer test`: PHPStan passed (0 errors), Pint passed, Pest passed.
- `composer lint:check`: Pint passed.
- `composer exec ringside check`: "ringside: check passed."

## Acceptance criteria

1. tests/Feature/ComposerTest.php: "requires Impex, Keen and Keystone 3 and no other suite package", "needs Cortex 3 only to test against it...", "aliases main as the 3.0 branch", "suggests only Cortex".
2. tests/Feature/KeystoneTest.php: "decides who reads its history through Keen, from the provider's boot"; src/RosterServiceProvider.php.
3. tests/Feature/KeystoneTest.php: "declares no history tool; Keen offers list-roster-history-tool only while Roster audits"; src/Mcp/Tools/ListRosterHistoryTool.php deleted.
4. tests/Authorization/HttpAuthorizationTest.php, tests/Authorization/McpAuthorizationTest.php (history cases with auditing on); KeystoneTest "answers the history route with 404 while roster.audit.enabled is false".
5. tests/Modes/Keen/KeenAuditTest.php; src/Support/Audit.php.
6. src/Domains/Transfer/Events/ImportRowApplying/AppliedActionEvent.php; tests/Feature/Transfers/TransferEventsTest.php.
7. KeystoneTest "answers auditing() from Keen, through the class and the facade".
8. tests/Cortex/CortexTest.php (registers server, tools tagged roster, Keen history tool while auditing, config limits, instructions, descriptions, turned off).
9. tests/ArchTest.php removed-names check.
10. tests/Defaults/DefaultsTest.php "follows the suite config pattern"; config/roster.php banners.
11. tests/TestCase.php, tests/KeenTestCase.php, testbench.yaml, docs/agent/standards/roster/testbench-environment.md.
12. openapi.json and client/src/schema.d.ts regenerated; tests/Feature/OpenApiTest.php passes.
13. tests/Feature/DocsTest.php: "writes the unreleased v3.0.0 notes in the CHANGELOG", "writes the 3.0 upgrade guide in UPGRADE.md", "describes the v3 wiring ..." tests.
14. composer test passed.
15. TestsFeature/Transfers/TransfersSwitchTest.php "answers roster.transfers.enabled, env strings included"; ArchTest "catches each class_exists() guard on Impex it looks for".
16. DefaultsTest "lists transfers.enabled first...", "says in the transfers banner that Impex is required...", "reads ROSTER_TRANSFERS_ENABLED as a boolean".
17. TransfersSwitchTest refusal, listing and registration tests; tests/Modes/TransfersUnavailable and TransfersUnavailableTestCase.php deleted.
18. DocsTest "says in the README that Impex is installed with Roster and roster.transfers.enabled switches CSV off", UPGRADE/CHANGELOG tests.
