---
description: "Roster's pinned Testbench environment: FK constraints on, provider order (MCP, Impex, Keen, Roster), Keen booted everywhere with roster.audit.enabled off, migration paths, API mounted, mode TestCases per tests/ folder, KeenTestCase turns auditing on, no Impex-less mode (roster.transfers.enabled per test), per-test config"
tags: [roster, testing, testbench, pest]
kind: convention
---

# Testbench Environment

Complements [[test-layers]] with what Roster's `tests/TestCase.php` pins. Don't undo these.

## Pinned

- `database.default` is `testing` with `foreign_key_constraints` on, so FK violations fail in tests.
- Providers, in order: `McpServiceProvider`, `ImpexServiceProvider`, `KeenServiceProvider`, then `RosterServiceProvider`. Impex and Keen are required, so they boot as a host auto-discovers them. No other package's provider is registered (Cortex only in `CortexTestCase`), and `TestCase` keeps the siblings' own screen registration off (their `enabled` flags under `impex.*` and `cortex.*`).
- Keen is booted in every test with `roster.audit.enabled` off, so Roster's entries and their queries stay out of the tests that are not about them. Keen still serves `roster.history.index` (404 while auditing is off) and its hooks are bound; never guard Keen in `src/` to make a test pass.
- Migrations: Testbench's defaults, `workbench/database/migrations`, the package's `database/migrations`, and the required packages' migrations (`refactor-circus/impex`, `refactor-circus/keen`). `testbench.yaml` lists Keen's and Impex's (and Cortex's, for the workbench demo) too.
- `roster.routes.enabled` is on by default, so the JSON API and the public invitation lookup are mounted; `tests/Defaults` covers the shipped defaults and the suite config pattern.
- Surface tests run with `roster.authorization.enabled` off; `tests/Authorization` turns it back on through `AuthorizationTestCase` ([[authorization]]).

## Modes

- Each mode is a `TestCase` subclass bound to its own folder in `tests/Pest.php` (`uses(KeenTestCase::class)->in('Modes/Keen')`): `Authorization`, `Cortex`, `Defaults`, `Modes/Keen`, `Modes/Owned`, `Modes/RenamedTables`, `Modes/Traitless` and `Modes/Ulid`.
- There is no mode without Impex: Roster requires it, so CSV transfers switched off is `roster.transfers.enabled` false, covered per test in `tests/Feature/Transfers/TransfersSwitchTest.php`. A test that needs the switch off at boot (flows and the failed-run listener unregistered) boots the application again with `withEnvironmentVariable('ROSTER_TRANSFERS_ENABLED', 'false', ...)` from `tests/Pest.php`.
- `KeenTestCase` (`tests/Modes/Keen`) turns `roster.audit.enabled` back on, so Roster's audit hooks are registered at boot; it covers what Roster teaches the audit log. A test elsewhere that needs Roster's history (the route or Keen's `list-roster-history-tool`) sets `roster.audit.enabled` itself.
- There is no browser suite: what a frontend sees is the HTTP payload, covered by feature tests under `tests/Feature/Http`, and the API description by `tests/Feature/OpenApiTest.php`.

## Per-test config

- Call `config()->set(...)` at the start of the test, or add a mode `TestCase` subclass. Never change the shared `TestCase` for one feature.
