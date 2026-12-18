# Upgrade guide

## Upgrading to 4.0 from 3.x

Roster 4.0 runs on Keystone 4.0, Keen 4.0 and Impex 4.0. Keen 4 no longer adds a history route or tool to other packages: Roster serves its own.

1. **Upgrade the suite together.** `composer require refactor-circus/roster:^4.0` brings `refactor-circus/keystone`, `refactor-circus/keen` and `refactor-circus/impex` `^4.0` (with Cortex, require `refactor-circus/cortex:^4.0` too); follow Keen's upgrade guide for the host (drop `routes`, `mcp` and `except` from a published `config/keen.php`).
2. **History flags.** `GET /roster/history` (`roster.history.index`) and `list-roster-history-tool` keep their path, names and rule and are on by default. Turn either off with `roster.keen.history.routes` / `roster.keen.history.mcp` (`ROSTER_KEEN_HISTORY_ROUTES`, `ROSTER_KEEN_HISTORY_MCP`); only the boolean `true` serves. Add the `keen` section to a published `config/roster.php`, and re-run `php artisan route:cache`.
3. **Guests are refused.** Keen 4 answers 401 to a guest on the history route even with `roster.authorization.enabled` off.
4. **Cortex agents keep the history tool.** Cortex 4 reads the tools `RosterServer`'s context serves, so agents see `roster__list-roster-history-tool` while `roster.keen.history.mcp` is on.
5. **Password redaction is scoped.** Roster redacts the user model's password column for that model only (`redactFor()`), no longer for every model's field of the same name.

## Upgrading to 3.0 from 2.x

Roster 3.0 runs on Keystone 3.0, Keen 3.0 and Cortex 3.0. Keystone 3 keeps only generic helpers: the audit seams Roster used (audit hooks, the `UnauditedActionEvent` contract, the history rule) now live in Keen, Keen serves Roster's history route and MCP tool itself, and Cortex picks Roster up by itself. What Roster records, who may read its history and which tools agents get are unchanged.

Roster 3.0 needs `refactor-circus/keystone` `^3.0`, so an application upgrades in lockstep: every suite package it uses must have a release on Keystone 3 first.

### What moved

| Roster 2.x | Roster 3.0 |
| --- | --- |
| `refactor-circus/keen` optional: Roster audited only when the app installed it | Required: `refactor-circus/keen` `^3.0` is installed with Roster; `roster.audit.enabled` (`ROSTER_AUDIT_ENABLED`) keeps Roster out of it |
| `refactor-circus/impex` optional: without it, CSV transfers were off | Required: `refactor-circus/impex` `^3.0` is installed with Roster; `roster.transfers.enabled` (`ROSTER_TRANSFERS_ENABLED`) switches CSV transfers off |
| `RefactorCircus\Keystone\Audit\AuditHooks` | `RefactorCircus\Keen\Audit\AuditHooks` (same methods) |
| `RefactorCircus\Keystone\Contracts\UnauditedActionEvent` (on `ImportRowApplyingActionEvent` and `ImportRowAppliedActionEvent`) | `RefactorCircus\Keen\Contracts\UnauditedActionEvent` |
| `RefactorCircus\Keystone\Audit\History::ABILITY` (`viewAuditLog`) | `RefactorCircus\Keen\Audit\History::ABILITY` (still `viewAuditLog`) |
| `RefactorCircus\Roster\Mcp\Tools\ListRosterHistoryTool`, listed in `RosterServer::TOOLS` | Removed. Keen adds its own `list-roster-history-tool` to Roster's MCP server while Roster audits |
| `GET {prefix}/history` (`roster.history.index`) registered by Roster | Registered by Keen, with the same name, URL, middleware and answers; 404 while `roster.audit.enabled` is off |
| Roster registered itself with Cortex | Cortex 3 pulls Roster from Keystone's package registry |
| `Roster::auditing()` asked Keystone's `Package::audits()` | `Roster::auditing()` (same signature) asks `Keen::audits('roster')` |

### Steps for applications

1. Upgrade together, once every suite package you use has a release on Keystone 3: `composer require refactor-circus/roster:^3.0`. Composer installs `refactor-circus/keystone`, `refactor-circus/keen` and `refactor-circus/impex` `^3.0` with it; if your `composer.json` requires any of them directly, move them to `^3.0` in the same command. With Cortex, require `refactor-circus/cortex:^3.0` too.
2. Run the migrations of the packages that are now installed with Roster. Keen's load on their own; Impex's are published first:

   ```bash
   php artisan vendor:publish --tag="impex-migrations"
   php artisan migrate
   ```

   An app that already ran Keen or Impex 2.x keeps its tables; follow their own upgrade guides. Run a queue worker and Laravel's scheduler for Impex, as CSV import and export need.
3. **Keen is installed with Roster, so Roster audits by default.** An app that left Keen out to keep Roster out of an audit log sets `roster.audit.enabled` (`ROSTER_AUDIT_ENABLED`) to `false`: Keen then records nothing of Roster's, `roster.history.index` answers 404, and `list-roster-history-tool` is not offered.
4. **Impex is installed with Roster, so CSV import and export are on by default.** An app that left Impex out to keep them off sets `roster.transfers.enabled` (`ROSTER_TRANSFERS_ENABLED`) to `false`: Roster's flows are not registered with Impex, and starting an import or export, confirming an import or cancelling a transfer throws `TransfersUnavailableException` (its message now names the flag, not a package to install). Earlier transfers can still be listed, shown and downloaded. A published `config/roster.php` without `transfers.enabled` is read as on; add the key, or republish with `php artisan vendor:publish --tag="roster-config" --force`.
5. **Reading Roster's history needs nothing new.** `GET /roster/history` and `list-roster-history-tool` are Keen's now, but Roster keeps its own rule (`Keen::authorizeHistory('roster', ...)`): holders of the global `roster.audit.view` read Roster's history as before, without Keen's `keen.entries.view`. Roster still defines `viewAuditLog` as global `roster.audit.view` unless your app defines it. Keen's `keen.history` config (`enabled`, `routes`, `mcp`, `except`) can also stop Keen serving it. The 404 while auditing is off now has Keen's message ("No audit log is available."), which `openapi.json` and `@refactor-circus/roster-client` document. Re-run `php artisan route:cache` after upgrading if you cache routes.
6. **Cortex is automatic.** Cortex 3 picks up Roster's server (`roster`) and tools, with Keen's `list-roster-history-tool` while Roster audits. Cortex agents now see each tool as `roster__{tool}` (`roster__list-users-tool`); Roster's own MCP server and `roster.cortex.tools` keep the bare names. Keep `roster.cortex.enabled` (`ROSTER_CORTEX_ENABLED`), `roster.cortex.tools` and `roster.cortex.server` as they are: Cortex reads them, and `roster.cortex.enabled` false keeps Roster out of Cortex.
7. Tests that call `list-roster-history-tool` call Keen's tool (`RefactorCircus\Keen\Domains\Audit\Mcp\Tools\ListHistoryTool`), with `roster.audit.enabled` on.

### Steps for packages

For packages and apps that extend Roster:

1. Switch the imports: `RefactorCircus\Keystone\Audit\AuditHooks` becomes `RefactorCircus\Keen\Audit\AuditHooks`, and `RefactorCircus\Keystone\Contracts\UnauditedActionEvent` becomes `RefactorCircus\Keen\Contracts\UnauditedActionEvent`. There are no aliases for the old names. A package that registers audit hooks requires `refactor-circus/keen` `^3.0` itself.
2. Keep guarding audit context with `Roster::auditing()`, registered once every provider has booted: it keeps its signature and answers `Keen::audits('roster')`. A context closure still checks `PackageRegistry::for($event)?->key === 'roster'`, catches and `report()`s any throw, and returns `[]` when it has nothing to add.
3. Drop references to `ListRosterHistoryTool`. Code that counted or listed `RosterServer::TOOLS` gets one tool fewer; Keen's `list-roster-history-tool` is still offered while Roster audits.
4. Nothing else in Roster's public API changes: Actions, Data, events, routes (other than who registers `roster.history.index`), abilities and config keys are the same.

### Stored data

No data upgrade. Keen stores Roster's entries under the package key `roster` and Roster's morph names, never a class name of the moved seams, so entries written under Keen 2.x read unchanged. `keen:import-roster` is unchanged: it still reads Roster's old audit log from its default table names.
