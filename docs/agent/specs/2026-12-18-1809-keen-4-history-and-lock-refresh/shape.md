# Keen 4 history and lock refresh — Shaping Notes

## Scope

Adopt Keen 4.0 in Roster and refresh the local lock. Keen 4 stops adding a history route and MCP tool to other packages and removes `AuditHooks::redact()`, so Roster serves its own history (`Keen::historyRoutes('roster')` in its API group, `Keen::historyTools('roster')` inside the ToolSearch group in `RosterServer::createContext()`), behind strict `roster.keen.history.routes` / `.mcp` flags, and redacts the user model's password with `redactFor()`. Fix tests that expected injected history or guest reads, and guard the suite against stray HTTP calls. The refreshed lock moves `laravel/framework` from 13.39 to 13.48.

## Decisions

Decided during build, pending owner review:

- **No backwards compatibility** (owner instruction): require `refactor-circus/keen` `^4.0` only.
- **Both flags default on**: Roster's API and MCP are behind `auth:api`.
- **Route registered from `RosterServiceProvider::boot()`** through `loadApiRoutesFrom(closure)`, since history spans every domain.
- **History tool joins the ToolSearch group**, so MCP clients find it by search like every other Roster tool.
- **Password redaction scoped to the configured user model** (`redactFor($userModel, $passwordColumn)`); skipped while `roster.users.model` is not set up, as the old hook was registered at boot too.
- **Guests are refused** by Keen 4 even with authorization off; tests that read history as a guest now sign in.
- **Cortex no longer offers the history tool**: Cortex pulls `RosterServer::TOOLS` only. The Cortex test asserts it is absent.
- **`rosterCatalogToolNames()` moved to tests/Pest.php** so the new HistoryOff mode can use it.
- **Local linking mirrors (not symlinks) the Keen 4 and Keystone worktrees**: with Keystone symlinked, Scramble cannot infer `JsonResource::collection()` items and `openapi.json` drifts; mirrored copies reproduce the committed document exactly. Keen 4 is inline-aliased `as 3.1.99` in the gitignored `composer.local.json` so Cortex 3.2 / Impex 3.0.2 (`keen ^3.0`) resolve.
- **No McpHooks use** in Roster.
- **Branch alias unchanged**; the major release number is the owner's call.

## Context

- Keen 4 README / UPGRADE.md "Upgrading to 4.0" (worktree `Keen--2026-12-18-1750-history-is-opt-in-per-package`).
- Sibling adoption in Polycart (`Polycart--2026-12-18-1805-keen-4-history-and-lock-refresh`) for the same pattern.

- No UI surface; no visuals.

## Standards

- architecture/configuration — New `keen.history.*` config keys
- architecture/dependencies — `refactor-circus/keen` `^4.0`
- http/routes — History route in the package API group
- testing/test-layers — Feature, mode and Cortex tests
