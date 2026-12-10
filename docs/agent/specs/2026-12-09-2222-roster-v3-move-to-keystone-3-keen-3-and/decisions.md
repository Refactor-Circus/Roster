# Decisions

## D-001: Should Roster `require` Impex in v3?
- Choice: Yes, in this migration (option b). `refactor-circus/impex` `^3.0` moves into `require` and out of `require-dev` and `suggest`. The `class_exists(Impex::class)` guard and the `TransfersUnavailable` test mode go. A new `roster.transfers.enabled` flag (`ROSTER_TRANSFERS_ENABLED`, on by default, read with `Package::flag()`) switches CSV import and export off the suite way; it is documented in the config banner and UPGRADE.md.
- Rationale: Roster integrates with Impex (its flows and transfer actions use Impex's classes); the rewritten `architecture/dependencies` (Standards #4) says to require what you integrate with and switch it off in config, with no `class_exists()` guards. A major release is the cheapest time to break it.
- Date: 2026-12-09
- Raised by: spec-review (open question in the spec's report); answered by the user through the coordinator

## D-002: How do tests load Keen now that it is required?
- Choice: The base `TestCase` registers Keen's provider, with Roster's auditing (`roster.audit.enabled`) off wherever entries or query counts would get in the way; `KeenTestCase` turns it on. This is now the suite rule, not a Roster-only choice.
- Rationale: Keen is a hard dependency that every host auto-discovers, and `Keen::audits()` needs Keen's bindings; tests should run as hosts do, never with a guard in `src/`.
- Date: 2026-12-09
- Raised by: shape (decision taken in the spec, confirmed by the user as the suite rule)

## D-003: Does each package keep its own history permission?
- Choice: Yes. Every package has its own history permission; Roster keeps global `roster.audit.view`, registered with `Keen::authorizeHistory('roster', ...)` in `boot()`.
- Rationale: Keen's default without a rule is deny (whole history needs `keen.entries.view` or `viewAuditLog`); the package's own ability keeps Roster's 2.x behaviour for its readers.
- Date: 2026-12-09
- Raised by: shape (decision taken in the spec, confirmed by the user as the suite rule)

## D-004: Tests that pick the package's routes by name prefix count Keen's `{key}.history.index`; how do they tell them apart?
- Choice: A route belongs to the package when its controller class is under the package's namespace, not when its name starts with `{key}.`. No hard-coded exclusion of Keen's route. Test files that need this change may be edited even when outside the group's file list.
- Rationale: user asked for the root fix across the suite (Atrium D-004, PennantPlus D-010): Keen registers routes in each package's group, so name prefixes no longer mean ownership.
- Date: 2026-12-09
- Raised by: build (Atrium, applied suite-wide)

## D-005: Tests that assert a fixed count of the server's declared tools break when the history tool class goes; how to fix them?
- Choice: Drop fixed counts of `TOOLS` where the count only guards against an empty selection (use `->not->toBeEmpty()` or assert the real property); where the count is the point, update it and say the history tool is now Keen's.
- Rationale: user asked for the root fix (Impex D-003): the history tool is still served, by Keen through McpHooks; only the declared list shrinks.
- Date: 2026-12-09
- Raised by: build (Impex, applied suite-wide)

## D-006: The regenerated openapi.json lost every list endpoint's item type; how to fix it?
- Choice: Fix the environment, not the code: the job worktree installs the v3 siblings as copies (`symlink: false` path repositories), as CI installs them from vendor/, and the document is regenerated from that. No workbench change.
- Rationale: user chose the root fix: Scramble reads only /vendor/ paths by reflection; symlinked sibling checkouts made it AST-analyse Keystone's JsonResource::collection().
- Date: 2026-12-09
- Raised by: build (group 1)

## D-007: Cortex 3 now namespaces pulled package tools as `{key}__{tool}` (Cortex D-014); what changes here?
- Choice: Cortex tests and docs use the namespaced names; the package's own tool names are unchanged.
- Rationale: user chose namespacing in Cortex to end 8 cross-package name collisions
- Date: 2026-12-09
- Raised by: Cortex rework (D-014)
