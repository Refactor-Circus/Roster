# Keen 4 history and lock refresh

## Goal
Roster runs on Keen 4.0, serves its history on its own API and MCP server behind per-surface flags, and redacts passwords per model, with a refreshed local lock.

## Acceptance criteria
1. `composer.json` requires `refactor-circus/keen` `^4.0`; the refreshed lock installs Keen 4 and `laravel/framework` satisfying `^13.46`.
2. `config/roster.php` has `keen.history.routes` / `.mcp`, default `true`, coerced from `ROSTER_KEEN_HISTORY_ROUTES` / `ROSTER_KEEN_HISTORY_MCP`.
3. With the routes flag on, `roster.history.index` is at `roster/history` with the same middleware as Roster's other routes; a guest gets 401.
4. With the routes flag off at boot, no history route is registered.
5. The MCP server's tool search finds `list-roster-history-tool` once while the flag is the boolean `true` and Roster audits; never for other values or with the flag off at boot.
6. The user model's password column is redacted via `redactFor()`; no `redact()` call remains.
7. History authorization (`roster.audit.view`) and the 404 while auditing is off are unchanged for signed-in users.
8. Cortex no longer offers the history tool.
9. The test base refuses stray HTTP requests.
10. README, UPGRADE.md and CHANGELOG.md describe the change; `openapi.json` matches a fresh export.

## Design
- Config `keen.history.{routes,mcp}` under the Auditing banner.
- `RosterServiceProvider::boot()`: `loadApiRoutesFrom(fn () => Keen::historyRoutes('roster'))`.
- `RosterServer::createContext()`: `$this->tools = [ToolSearch::class => [...self::TOOLS, ...Keen::historyTools('roster')]]`.
- `Support\Audit::register()`: `redactFor($userModel, $password)`.
- Tests: `HistoryOffTestCase` mode; flag cases in KeystoneTest; guest reads now sign in.

## Out of scope
- Cortex picking up context-only tools.
- Release numbering.
- Pushing or publishing.

## Risks and open questions
- Cortex 3.2 and Impex 3.0.2 require `keen ^3.0`; the committed manifest resolves from VCS only once both release Keen-4-compatible versions.
