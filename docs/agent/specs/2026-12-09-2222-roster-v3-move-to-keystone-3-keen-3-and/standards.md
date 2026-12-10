# Standards

- **architecture/dependencies** (Standards #4 rewrite): require the sibling packages you integrate with (Keen: hooks, contract, history rule), keep test-only ones in `require-dev` (Cortex), no `class_exists()` guards or null seams for Keen; switch integrations off in config (`roster.audit.enabled`, `roster.cortex.enabled`).
- **architecture/service-providers**: register hooks and rules from `boot()`; no per-request registration; `booted()` for decisions that need every provider.
- **architecture/configuration**: keep the `audit`/`cortex` sections with self-documenting banners; strict boolean flags; middleware as lists.
- **architecture/public-api**: removing `ListRosterHistoryTool` is breaking and goes in CHANGELOG and UPGRADE.md; `Roster::auditing()` keeps its signature.
- **architecture/container-bindings**: resolve `Keen` and `AuditHooks` from the container; no new bindings.
- **testing/test-layers**, **testing/arch-tests**: observable behaviour through routes, MCP tools and Cortex registries; arch check for removed names.
- **roster/testbench-environment**: provider order and mode TestCases change (Keen booted everywhere, auditing off outside `Modes/Keen`); update the standard in this job.
- **roster/optional-surfaces**, **roster/mcp-tools**, **roster/mcp-http-parity**: the history route and tool stay surfaces of Roster's API, served by Keen; parity unchanged.
