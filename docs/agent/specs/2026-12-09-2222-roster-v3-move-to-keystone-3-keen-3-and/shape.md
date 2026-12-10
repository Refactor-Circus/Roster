# Shape: Roster v3: move to Keystone 3, Keen 3 and Cortex 3

Ticket: [Refactor-Circus/Roster#19](https://github.com/Refactor-Circus/Roster/issues/19)

## Scope

Move Roster onto the v3 suite so it can be released as v3.0.0 with the rest of the suite:

- Keystone 3.0 keeps only generic helpers: audit seams, history (route, tool, rule) and the Cortex integration are gone from it.
- Keen 3.0 owns audit and history: `AuditHooks`, `History`, `UnauditedActionEvent`, `Keen::audits()`, `Keen::authorizeHistory()`, and it serves `GET {prefix}/history` and `list-{key}-history-tool` for every package.
- Cortex 3.0 registers every package's MCP server and tools from Keystone's registry; packages no longer call it.

In scope: composer constraints and branch alias; `RosterServiceProvider` (drop `registerCortex()`, `loadHistoryRoutes()`, the `authorizeHistory()` in `definition()`; register the rule with Keen; Keen namespaces for `AuditHooks`/`History`); `Support\Audit`; `Roster::auditing()`; the two import-row events; delete `ListRosterHistoryTool`; tests (base TestCase, Keen and Cortex modes, history, MCP, Composer, Docs, Arch); `testbench.yaml`; `openapi.json` and `client/`; CHANGELOG, new UPGRADE.md, README, config banners, `RosterServer` instructions, Boost skill, CLAUDE.md and the local `roster/testbench-environment` standard.

Not in scope: Impex's own v3 (Roster requires it, D-001), any behaviour change to Roster's audit hooks, Keen's `keen:import-roster` (unchanged in Keen 3; it reads the old `roster_audit_entries` table and names no Roster class), the Atrium module.

## Decisions

- **Keen moves into `require` (`^3.0`).** Roster registers audit hooks (`Support\Audit` on `AuditHooks`), its import-row events implement `UnauditedActionEvent`, and it keeps a custom history rule (`roster.audit.view`). All three are Keen's API in v3 (brief rule 3; Keystone UPGRADE step 6, Keen UPGRADE "Steps for packages" 1). Keen leaves `require-dev` and `suggest`. The off switch is `roster.audit.enabled`, as before.
- **Cortex stays in `require-dev` only** (`^3.0`), for `tests/Cortex`; it stays in `suggest` (Cortex UPGRADE, "Suite packages").
- **Impex moves into `require` (`^3.0`)** (D-001): out of `require-dev` and `suggest`; the `class_exists(Impex::class)` guard and the `TransfersUnavailable` mode go; `roster.transfers.enabled` (on by default, `Package::flag()`) switches transfers off.
- **History rule** (D-003: every package has its own history permission) moves from `Package::authorizeHistory()` in `definition()` to `Keen::authorizeHistory('roster', $rule)` in `boot()`, same closure (global `roster.audit.view` through `Authorizer::check()`).
- **`Roster::auditing()`** keeps its name and signature (public API, used in docs for audit context); it answers `Keen::audits('roster')`.
- **`ListRosterHistoryTool` is deleted** (public class removal, breaking). The tool name `list-roster-history-tool`, the route `roster.history.index` and its rule are unchanged for callers: Keen serves them.
- **Tests boot Keen everywhere** (D-002, now the suite rule). Keen is a hard dependency and is auto-discovered in every host, and `Keen::audits()` needs Keen's bindings, so the base `TestCase` registers `KeenServiceProvider` (after Impex, before Roster) and sets `roster.audit.enabled` false so the rest of the suite keeps "Roster not auditing" as today; `KeenTestCase` turns it back on for `tests/Modes/Keen`. `CortexTestCase` inherits Keen (Cortex 3 requires it). The local `roster/testbench-environment` standard is updated to match.
- `roster.routes.middleware` / `roster.mcp.web.middleware` are already lists of strings; the `audit` and `cortex` config sections stay (Keen and Cortex read them).

## Context

- Upgrade guides: Keystone (`../Keystone--2026-12-09-1718-keystone-v3-keep-only-generic-helpers/UPGRADE.md`, CHANGELOG Unreleased), Keen (`../Keen--2026-12-09-1728-keen-v3-own-audit-and-serve-every-packag/UPGRADE.md`), Cortex (`../Cortex--2026-12-09-1729-cortex-v3-pull-suite-packages-audit-thro/UPGRADE.md`). PRs: Keystone #21, Keen #15, Cortex #24, Standards #4.
- Guardian requires Roster in `require-dev` (`^2.1`) and names none of the removed Roster classes (`grep ListRosterHistoryTool|auditing\(|RosterServer::TOOLS` in Guardian: no hits).
- The build cannot be installed until Impex has a v3 build: Impex `^2.1` requires Keystone `^2.1`, which conflicts with Keystone `^3.0`.

## Standards

architecture/dependencies, architecture/service-providers, architecture/configuration, architecture/public-api, architecture/container-bindings, testing/test-layers, testing/arch-tests, roster/testbench-environment, roster/optional-surfaces, roster/mcp-tools, roster/mcp-http-parity.
