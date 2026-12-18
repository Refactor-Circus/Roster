# Tasks: Keen 4 history and lock refresh

## Group 1: Keen 4 adoption
depends on: none
files: composer.json, config/roster.php, src/RosterServiceProvider.php, src/Mcp/RosterServer.php, src/Support/Audit.php, tests/TestCase.php, tests/Pest.php, tests/HistoryOffTestCase.php, tests/Modes/HistoryOff/HistoryOffTest.php, tests/Feature/KeystoneTest.php, tests/Feature/ComposerTest.php, tests/Modes/Keen/KeenAuditTest.php, tests/Cortex/CortexTest.php
criteria: 1, 2, 3, 4, 5, 6, 7, 8, 9

- [x] 1.1 Write tests for the flags, the history-off mode, signed-in history reads, Cortex's tool list, the Keen requirement and the HTTP guard
- [x] 1.2 Require Keen ^4.0, refresh the local lock, add the flags, register the route and tool, replace redact()
- [x] 1.3 Run composer test:unit; all green

## Group 2: Docs
depends on: 1
files: README.md, UPGRADE.md, CHANGELOG.md, tests/Feature/DocsTest.php
criteria: 10

- [ ] 2.1 Update DocsTest for the new wording
- [ ] 2.2 Update README, UPGRADE.md and CHANGELOG.md
- [ ] 2.3 Run composer test:unit; all green
