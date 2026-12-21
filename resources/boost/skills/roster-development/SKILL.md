---
name: roster-development
description: >
  Configure and apply the Roster package in Laravel applications: user CRUD,
  profiles, suspend/deactivate/reactivate, organizations, teams, invitations,
  domain auto-join, current org/team context, authorization through
  Keystone's contract and Laravel's Gate, audit history (through refactor-circus/keen), impersonation, CSV import/export,
  the roster.active and roster.organization middleware, Roster's HTTP
  API (with its OpenAPI document and TypeScript client) and MCP server, and
  extending Roster from another package (resources, abilities, membership
  sources, sign-in requirements).
license: MIT
metadata:
  author: Jay Fletcher
---

# Roster

Use this skill when a Laravel application manages users, profiles, account status, organizations/teams (tenancy), memberships or invitations with the `refactor-circus/roster` package.

## Primary Goal

- Use the `refactor-circus/roster` package's public API in the smallest correct way. Every operation is an Action in its domain (`RefactorCircus\Roster\Domains\{Domain}\Actions`, e.g. `Domains\Organization\Actions\CreateOrganizationAction`); call the Action instead of writing the queries yourself.

## Workflow

### 1. Inspect the Laravel app context

- Confirm `refactor-circus/roster` is in `composer.json` and find the user model (`config('roster.users.model')`, default `App\Models\User`).
- Check the user model's primary key type and column names.

### 2. Install and configure

```bash
php artisan vendor:publish --tag="roster-config"
php artisan vendor:publish --tag="roster-migrations"
php artisan vendor:publish --tag="impex-migrations"
php artisan migrate
```

- Roster 3 requires `refactor-circus/keystone`, `refactor-circus/keen` (the audit log) and `refactor-circus/impex` (CSV import and export), all `^3.0`, installed with Roster. Keen's migrations load on their own; Impex's are published. Upgrading from 2.x: follow the package's `UPGRADE.md`.
- Roster has no admin screens. Its optional UI is Atrium v2 (2.1 or later: Roster's module is built for its shared API `2.0`), which calls Roster's HTTP API through the committed `openapi.json` and `@refactor-circus/roster-client`; enable the API (section 11) for it, or for any frontend of the app's own.
- Set `roster.users.key_type` (`int` | `ulid` | `uuid`) **before** migrating; it decides the type of the `roster_profiles.user_id` column.
- If the users table uses other column names, set `roster.users.columns` (`name`, `email`, `password`; set `name` to `null` if there is none).
- Rename any table under `roster.tables` (`organizations`, `memberships`, `team_members`, `invitations`, ...) **before** migrating; migrations, models, rules and queries read the same keys. Never hard-code `roster_*` names: use the models, or `RefactorCircus\Roster\Support\Tables::name('memberships')`.
- Pick a user mode:
  - Add `use RefactorCircus\Roster\Domains\User\Concerns\HasRoster;` to the user model (recommended). It provides `roster()`, `rosterStatus()`, `isRosterActive()` and the `rosterProfile` relation.
  - Or leave the model untouched. Roster registers `rosterProfile` dynamically; use `app(RefactorCircus\Roster\Support\Users::class)->profile($user)` / `->status($user)`.
  - Or, with no users table, use `RefactorCircus\Roster\Domains\User\Models\UserModel` and `php artisan vendor:publish --tag="roster-users-migration"`.

### 3. Apply the Actions

- Resolve with `app(Action::class)->execute(...)`. Input is never an array: each Action takes its Data object, `{Action}Data` in the domain's `Data` namespace (`SuspendUserAction` → `Domains\User\Data\SuspendUserData`). Build it with `new XData(named: args)` from your own values, or `XData::from($request->all())` from untrusted input, which validates against `XData::rules()` and throws `ValidationException`. Some rules take context: `UpdateUserData::from($input, $user)` lets the user keep their own email.
- Enum-valued fields take the enum (`TransferType::ImportMembers`, `UserStatus::Pending`). Update Data defaults fields to `RefactorCircus\Keystone\Data\Missing`: leave a field out to keep it, pass `null` to clear it; check with `$data->has('field')`.
- Pass the acting user as `actor`. Status changes and deletes then refuse to act on yourself.
- Business-rule failures throw `ValidationException`; let Laravel render them.

### 4. Organizations, teams and invitations

- Create organizations with `CreateOrganizationAction` (`owner` is a user route key, or pass `owner:` a model). The owner becomes a member; only `TransferOwnershipAction` changes the owner.
- Add members with `AddMemberAction`, then seat them on teams with `AddTeamMemberAction`; non-members are rejected.
- List members a page at a time with `ListMembersAction($organization, new ListMembersData(team: 'ops'))` for one team's; `ShowTeamAction` carries only a team's first 100 members (`members_count` is the full count).
- Invite with `CreateInvitationAction($organization, new CreateInvitationData(email: ..., teams: [slugs]), actor: $user)`. The email links to Roster's signed page (behind `roster.invitations.middleware`); only a signed-in user with the invited email can accept. Use `roster.invitations.accept_url` for a custom page that calls `AcceptInvitationAction`.
- Domain auto-join: set an organization's `domains` and `auto_join`. It fires only for verified emails on models implementing `MustVerifyEmail`.
- Read context with `$user->currentOrganization()` / `currentTeam()` (or `app(RefactorCircus\Roster\Roster::class)`); change it with `SwitchContextAction`.

### 5. Roles and permissions

- Roster stores no roles. It checks named `roster.*` abilities through refactor-circus/keystone's authorization contract (`RefactorCircus\Keystone\Authorization\Contracts\Permissions` and `Roles`) and declares them in Keystone's `Abilities` registry during boot.
- Without a role store, Keystone's `GatePermissions` and `NullRoles` are bound: the app's Gate decides. Grant abilities with `Gate::define('roster.users.view', fn ($user) => ...)` (an ability asked in an organization or team gets it as the argument), and name super-admins with `Gate::define('super-admin', ...)`: only a super-admin may impersonate then, and super-admins skip external sign-in requirements. Joining assigns no role, approvers are nobody, and an import `role` is an unknown role.
- With a role store such as refactor-circus/guardian, roles (global, organization, team) are assigned and managed through it; Roster assigns `roster.roles.default_member` (`member`) to new members and revokes roles when members leave or users are deleted for good.
- An organization's owner holds every ability in it and its teams, except `OrganizationModel::GLOBAL_ONLY_ABILITIES` (`roster.users.*`, `roster.organizations.create`), whichever implementation is bound.
- Check with Laravel's Gate: `$user->can('roster.teams.manage', $organization)`, `@can`, `Gate::allows()`, or `$user->hasRosterPermission($ability, $scope)`. Without an organization or team argument, the user's current context is used.
- Roster's own API routes and MCP tools require the `roster.*` abilities (`roster.authorization.enabled`, on by default; off lets every signed-in caller do everything, and a pre-v2.1 plain `roster.authorization` bool is still read). Roster defines no UI gate; Atrium v2 owns its own.
- Roster asks the bound `Permissions` on every check and calls `Permissions::forget($user)` after changing a user's memberships or ownership; the implementation decides what it remembers. Eager-load `organization` / `team` on records you check one by one with `$user->can($ability, $record)`.
- With `refactor-circus/cortex` `^4.0` in the app, Cortex picks Roster's server and every tool up by itself (`list-roster-history-tool` too, while Roster audits and `roster.keen.history.mcp` is on); register nothing. Agents see them as `roster__{tool}` (`roster__list-users-tool`); `roster.cortex.tools` and Roster's own MCP server use the bare names. Agents act as the signed-in user; limit them with `roster.cortex.tools`, or keep Roster out of Cortex by setting `roster.cortex.enabled` (`ROSTER_CORTEX_ENABLED`) to false.
- The API and MCP are throttled by `throttle:roster` (`roster.rate_limit.per_minute`). Keep it in custom `middleware` lists.

### 6. Auditing

- Roster has no audit log of its own. It requires refactor-circus/keen, installed with Roster (its migrations run with `php artisan migrate`), and Keen records every Roster change, labelled, diffed (profile fields, organization domains), scoped to its organization, and with the impersonator or import in its context, from what Roster registers on Keen's `AuditHooks`.
- Turn it off with `roster.audit.enabled => false` (`ROSTER_AUDIT_ENABLED`; Keen then records nothing of Roster's and serves no Roster history). `Roster::auditing()` says whether Roster audits now (`Keen::audits('roster')`).
- While it does, read history in Keen (Roster renders none itself), or through `GET /roster/history` (`roster.history.index`) and `list-roster-history-tool`, both served by Keen, never declared by Roster. Readers need the global `roster.audit.view` (Roster's rule, set with `Keen::authorizeHistory('roster', ...)`), not Keen's `keen.entries.view`. Roster defines the `viewAuditLog` Gate ability as global `roster.audit.view` unless the app defines it.
- Record the app's own events with Keen: `Keen::record('invoice.paid')->on($model)->in($organization)->with([...])->save();`. Add app secrets to `keen.redact`.

### 7. Organizations from external systems

- Sync an ERP or CRM record with `SyncOrganizationAction(new SyncOrganizationData(source: 'erp', externalId: $id, accountNumber: ..., name: ..., domains: [...]))`. It creates or updates by `source` + `external_id`, writes only the fields given, and returns `->outcome` (created/updated/unchanged) and `->organization`.
- Use `SyncOrganizationsAction(new SyncOrganizationsData(records: [...]))` for scheduled batches (each record an array, validated on its own); it returns per-record results and never fails the whole batch. Use the `import_organizations` CSV type for files; `export_organizations` writes the same columns (`filters.external_source` for one system), so exports re-import unchanged.
- Find organizations with `ListOrganizationsAction(new ListOrganizationsData(source: 'erp', accountNumber: 'A-42'))`. Each organization's `links` holds `source`, `external_id`, `account_number` and `synced_at`.
- Synced organizations may have no owner; assign one with `TransferOwnershipAction`. Give the integration user `roster.organizations.sync`.

### 8. Single sign-on and provisioning

- Roster ships neither: install refactor-circus/guardian (`composer require refactor-circus/guardian`), which adds OpenID Connect, SAML 2.0 and Entra ID sign-in, its enforcement and provisioning to Roster's organizations through Roster's seams.
- **Without Guardian, organizations that enforce single sign-on accept password sign-in.** Roster adds no guard of its own, so install Guardian in the same deploy as the Roster upgrade that dropped them.
- Upgrading from a Roster that still had them: before any migrate command, delete the app's published copies of Roster's old sign-on and provisioning table migrations (never roll them back: their `down()` drops the tables) and strip those keys from published copies of the two index migrations; then publish and run Guardian's migrations. If Guardian was installed before that Roster upgrade, run `php artisan guardian:upgrade-from-roster` after it to finish moving the tables and role grants. Roster's CHANGELOG has every step.
- Add `new \RefactorCircus\Roster\Support\Rules\NoExternalSignIn` to the app's password login validation: it fails for any email a registered sign-in requirement claims (Guardian's, or your own registered with `Roster::requireSignIn()`).

### 9. Impersonation

- Grant `roster.users.impersonate` explicitly. Start with `StartImpersonationAction($user, new StartImpersonationData(reason: ...), actor: $admin)` and redirect the impersonator's browser to `$started->url`.
- Schedule `roster:end-expired-impersonations` (every five minutes) so sessions the impersonator abandons, and unused links, are ended as `expired` on the record.
- Add `@include('roster::impersonation-banner')` to the app layout (plain HTML, styled inline). "Return to my account" lands on `roster.impersonation.return_to` (`/` when unset). List app abilities that must never run while impersonating in `roster.impersonation.blocked` (wildcards allowed).
- Use `app(RefactorCircus\Roster\Domains\Impersonation\Services\ImpersonationContext::class)->active()` to detect an impersonated request.

### 10. CSV import and export

- Runs on refactor-circus/impex, installed with Roster: `php artisan vendor:publish --tag="impex-migrations"`, migrate, and run a queue worker and the scheduler. Schedule `roster:prune-transfers`. On by default; `roster.transfers.enabled => false` (`ROSTER_TRANSFERS_ENABLED`) switches CSV import and export off.
- Start with `StartImportAction(new StartImportData(type: TransferType::ImportMembers /* ImportUsers, ImportTeams, ImportOrganizations */, organization: slug, file: $upload /* or content: $csv */), $user)`. It only previews: read `$transfer->rows()` (`action` is create/link/invite/update/skip/error).
- Apply with `ConfirmImportAction($transfer, $user)`. Rows run as that user, with their abilities checked again. A `role` needs a role store, and while authorization is on only a super-admin, the owner or a holder of that role may hand it out. Cancel with `CancelTransferAction`.
- Export with `StartExportAction(new StartExportData(type: TransferType::ExportMembers /* ExportUsers, ExportOrganizations */, organization: slug, filters: new ExportFiltersData(externalSource: 'erp')), $user)`, then serve the file through `route('roster.transfers.download', $transfer->id)`.
- Get a starting file with `ShowImportTemplateAction(TransferType::ImportMembers)` (or `GET /roster/imports/templates/{type}`); rows starting with `#` are ignored. Customize with `php artisan vendor:publish --tag="roster-import-templates"`.
- Columns: members `email,name,display_name,teams,role`; users `email,name,display_name`; teams `name,slug,members`; organizations `source,external_id,name,account_number,slug,domains,owner`.
- While `roster.transfers.enabled` is false, starting an import or export, confirming and cancelling throw `RefactorCircus\Roster\Domains\Transfer\Exceptions\TransfersUnavailableException` (naming the flag); listing, showing and downloading earlier transfers still work.

### 11. Guard routes and surfaces

- Add `roster.active` middleware to routes only active users may use, and `roster.organization` to routes that need a tenant.
- The HTTP API (`roster.routes.enabled`, `ROSTER_ROUTES_ENABLED`) and the web MCP endpoint (`roster.mcp.web.enabled`, `ROSTER_MCP_WEB_ENABLED`) are on by default; the local MCP server (`roster.mcp.local.enabled`, `php artisan mcp:start roster`) is on only when `APP_ENV=local`. The config follows the suite pattern (`routes`, `mcp`, `authorization`, `policies`, `audit`, `cortex`, checked by Keystone's `ConfigShape`). Their default middleware is `['api', 'auth:api', 'throttle:roster']`: Laravel Passport (required by Roster) signs callers in, so run `php artisan passport:install`, give the `api` guard the `passport` driver in `config/auth.php` and add `HasApiTokens` (and `OAuthenticatable`) to the user model. Atrium v2's page (from 2.1) signs its users in to the API with Passport's `laravel_token` cookie. To keep another guard, override `roster.routes.middleware` / `roster.mcp.web.middleware` (e.g. `['api', 'auth:sanctum', 'throttle:roster']`); each route and tool checks the caller's Roster abilities, which needs a signed-in user, so never drop authentication. The public invitation lookup keeps its own `roster.invitations.lookup_middleware` (no auth: the token is the credential).
- In tests, sign in to the `api` guard: `Passport::actingAs($user)` or `$this->actingAs($user, 'api')`.

### 12. The HTTP API for a UI, OpenAPI and the client

- Besides one route per Action, the API (prefix `roster.routes.prefix`, default `roster`) has the read-only routes a UI needs:
  - `GET stats/users` (`roster.stats.users`): `total` and `by_status` (every configured status), cached a minute; global `roster.users.view`. MCP: `show-user-stats-tool`.
  - `GET stats/organizations` (`roster.stats.organizations`): `organizations`, `teams`, `pending_invitations`; global `roster.organizations.view`. MCP: `show-organization-stats-tool`.
  - `GET search/users?q=&limit=` (`roster.search.users`) and `GET search/organizations?q=&limit=` (`roster.search.organizations`): prefix typeahead on name/email or name/slug, `q` 1-100 characters matched literally, `limit` 1-25 (default 5). Users need global `roster.users.view`; organizations are limited to those where the caller holds `roster.organizations.view`. No MCP tools: agents use the list tools' `search`.
  - `GET invitations/{token}` (`roster.invitations.lookup`): public, for an invitation page a guest opens from the email. Registered only while `roster.routes.enabled` is true, with `roster.invitations.lookup_middleware` (default `['api', 'throttle:roster-invitation-lookup']`, 10 per minute per IP from `roster.rate_limit.invitation_lookups_per_minute`), never `roster.routes.middleware`. It answers only `email`, `organization.name`, sorted team names and `expires_at`, with `Cache-Control: no-store`, and the same 404 for any unknown, expired, revoked, accepted, declined or deleted-organization token. Never add authentication to it or drop its limiter.
- A user's status has no endpoint of its own: `active` is `roster.users.reactivate`, `suspended` is `roster.users.suspend`, `deactivated` is `roster.users.deactivate` (all global `roster.users.manage-status`); a `pending` user is approved or rejected instead.
- The committed `openapi.json` (OpenAPI 3.1, one operation per `roster.*` API route, `operationId` = route name) and the TypeScript client in `client/` (`@refactor-circus/roster-client`, `createRosterClient({ baseUrl, fetch?, headers?, credentials? })` on `openapi-fetch`, re-exporting `paths` and `components`) are what Atrium v2 and other frontends call the API through. With pnpm: `github:Refactor-Circus/Roster#v2.1.0&path:/client`.
- After changing a Roster route, request or resource, run `composer client:generate` (Scramble export from the workbench, then `npm --prefix client run generate`) and commit `openapi.json` and `client/` together; `tests/Feature/OpenApiTest.php` fails while either is stale.

### 13. Extending Roster

- Packages and apps add to Roster through registration points, always from a service provider's `boot()` (each registry is a process-wide singleton, and registering the same thing twice throws).
- `roster.*` is reserved for Roster's own domains: `resource()` throws `InvalidArgumentException` for any `roster.*` prefix; keep ability names out of it too. Use your package's prefix (`acme.widgets`).
- Resources and abilities:

```php
use Illuminate\Support\Facades\Gate;
use RefactorCircus\Keystone\Authorization\Abilities;
use RefactorCircus\Roster\Support\Authorization\Resources;

app(Resources::class)->resource('acme.widgets', WidgetModel::class);
Gate::policy(WidgetModel::class, WidgetPolicy::class); // WidgetPolicy::approve() answers acme.widgets.approve

app(Abilities::class)
    ->define('acme.widgets.view', 'See widgets.', ['admin', 'member'])
    ->define('acme.widgets.approve', 'Approve widgets.', ['admin']);
```

- `{prefix}.{verb}` asks the registered model's policy by the camel-cased verb, in `Authorizer::check()` and API/MCP requests. Extend `RefactorCircus\Roster\Support\Policies\Policy` and answer with `$this->permits(...)`. A prefix is two lower-case segments (`^[a-z0-9-]+\.[a-z0-9-]+$`); an unregistered prefix is refused; a registered model with no policy throws `InvalidArgumentException` naming the resource on first use. Records find their organization/team through `organization_id`/`team_id` or `organization()`/`team()`.
- Defined abilities are what a role store lists and grants; `grantTo` names the default roles (`admin`, `member`) it may seed them into. Without a role store the Gate decides, and the grants are unused.
- The impersonation-blocked list stays core-only: defined abilities are never added to `roster.impersonation.blocked`; add your own patterns there if they must not run while impersonating.
- Membership sources:

```php
use RefactorCircus\Roster\Domains\Organization\Services\MembershipSources;

app(MembershipSources::class)->register('hris', 'HR system');
```

- `$membership->source` is a string; `$membership->sourceEnum()` gives the built-in `MembershipSource` case or null (never compare `->source` with an enum case). Members show the registered label; an unregistered stored source shows raw.
- Sign-in requirements and provisioning status:

```php
use RefactorCircus\Roster\Contracts\SignInRequirement;
use RefactorCircus\Roster\Data\ExternalSignIn;
use RefactorCircus\Roster\Facades\Roster;

final class PartnerSignIn implements SignInRequirement
{
    public function for(string $email): ?ExternalSignIn
    {
        return str_ends_with(strtolower($email), '@partner.example')
            ? new ExternalSignIn(key: 'partner', label: 'Partner Inc.', url: route('partner.sign-in'))
            : null;
    }
}

Roster::requireSignIn(PartnerSignIn::class);          // in boot()
Roster::externalSignInFor($email)?->url;              // first answer, in registration order; null for super-admins
Roster::provisionedStatus($organization);             // the AccountStatus externally provisioned accounts start with
```

- Requirements must not overlap. A throwing requirement fails closed: the login or registration (`NoExternalSignIn`) fails and Laravel reports it. Ask whether an email must sign in elsewhere with `externalSignInFor()` (its `record` is whatever a registered sign-in requirement keeps for it). With no requirement registered, every email passes `NoExternalSignIn`.
- Audit context is not a Roster API: register on Keen's `AuditHooks` (`RefactorCircus\Keen\Audit\AuditHooks`; the package requires `refactor-circus/keen`), filter to Roster's entries and never throw (`AuditHooks` runs every closure for every package and spreads each result, so return `[]`, never null):

```php
use RefactorCircus\Keen\Audit\AuditHooks;
use RefactorCircus\Keystone\Packages\PackageRegistry;

$this->app->booted(function (): void {
    if (! \RefactorCircus\Roster\Facades\Roster::auditing()) {
        return;
    }

    app(AuditHooks::class)->context(function (object $event): array {
        try {
            if (app(PackageRegistry::class)->for($event)?->key !== 'roster') {
                return [];
            }

            return ['acme_device' => app(DeviceContext::class)->summary()];
        } catch (Throwable $e) {
            report($e);

            return [];
        }
    });
});
```

## Rules, References, and Templates

- Config: `config/roster.php` (users, authorization, roles, impersonation, transfers, organizations, statuses, invitations, routes, mcp).
- Statuses: `roster.statuses` names a string-backed enum per record. Users default to `RefactorCircus\Roster\Domains\User\Enums\UserStatus` (`Active`, `Pending`, `Suspended`, `Deactivated`), implementing `Contracts\AccountStatus` (`active()`, `pending()`, `suspended()`, `deactivated()`, `allowsAccess()`); a user with no profile row has the `active()` status. Organizations and teams default to `OrganizationStatus` / `TeamStatus` (`Active`, `Inactive`), implementing `Contracts\Status`; set them with `status` / `status_reason` on the create, update and sync Data, filter lists by `status`. They are data only: Roster refuses nothing by them. Read the configured enum with `RefactorCircus\Roster\Support\Statuses` (`Statuses::users()::pending()`).
- Deletes are soft:
  - Add `SoftDeletes` (and a `deleted_at` column) to the user model so deleted users can be restored; without it, users are deleted permanently.
  - Restore with `RestoreUserAction` / `RestoreOrganizationAction`.
  - Delete for good with `PurgeUserAction` / `PurgeOrganizationAction` (organizations from the API and MCP are purged by a queued `PurgeOrganizationJob`: the API answers 202; `PurgeOrganizationAction::queue()` does the same), or schedule `roster:purge-deleted` (`roster.deletes.retention_days`, null keeps them forever).
- Manual acceptance:
  - Set `roster.users.registration_status` to `pending` for self-registration.
  - Pass `status: UserStatus::Pending` in `CreateUserData`.
  - Set an organization's `provisioned_status` for its externally provisioned accounts.
  - Accept with `ApproveUserAction`, or turn down with `RejectUserAction` (which deactivates).
- Events: every Action fires `RefactorCircus\Roster\Domains\{Domain}\Events\*ActionEvent` before (`...ingActionEvent`) and after (`...edActionEvent`); listen to `RefactorCircus\Keystone\Contracts\ActionStartingEvent` / `ActionFinishedEvent` (shared by every Refactor Circus package; Roster's events are under `RefactorCircus\Roster\`) to see every action. Each Action makes its writes in one transaction; finished events fire after it commits, so a write that rolls back (or an outer transaction that does) fires none. CSV steps fire `ImportValidating`/`Validated`, `ImportRowApplying`/`Applied`, `ExportBuilding`/`Built` and `TransferFinishing`/`Finished` action events too.
- Model events: every model fires `{Entity}{Hook}Event` per Eloquent hook (`TeamCreatingEvent`, `OrganizationTrashedEvent`), implementing `RefactorCircus\Keystone\Contracts\ModelLifecycleEvent`; return `false` from a `creating`/`updating`/`saving`/`deleting` listener to stop the write.
- Policies: every core model's policy is set in `roster.policies` (package resources register theirs with the Gate themselves; a `roster.policies` entry for one of their models still wins); swap one by pointing the model at your class (extend the bundled `Domains\{Domain}\Policies\*Policy`). Roster's API and MCP checks ask the policy of the ability's resource (`roster.organizations.update` → `OrganizationModel` policy `update(?Model $user, ?Model $subject, ?Model $self)`, `roster.users.manage-status` → `UserModel` policy `manageStatus()`), so app `Gate::before` callbacks apply. Impersonation-blocked abilities are refused first.
- HTTP routes are named `roster.users.*`, `roster.organizations.*`, `roster.invitations.*`, `roster.stats.*`, `roster.search.*`; `{user}` is the user model's route key, organizations and teams use slugs.
- Lists of organizations, impersonations and transfers, and the organizations search, asked without an `organization`, open to users holding the ability in any organization and hold only what falls within those (`Authorizer::organizationsWith()`).
- Approvals email: the approvers' email button opens `roster.users.approvals.review_url` (`{user}` replaced by the route key), a page of the app's UI; `null` (the default) sends no button.

## Examples

```php
use RefactorCircus\Roster\Domains\User\Actions\{CreateUserAction, SuspendUserAction, UpdateProfileAction};
use RefactorCircus\Roster\Domains\User\Data\{CreateUserData, SuspendUserData, UpdateProfileData};

$user = app(CreateUserAction::class)->execute(new CreateUserData(
    email: 'ada@example.com',
    name: 'Ada Lovelace',
    timezone: 'Europe/London', // profile fields are accepted on create
));

app(UpdateProfileAction::class)->execute($user, new UpdateProfileData(displayName: 'Ada'));

app(SuspendUserAction::class)->execute($user, SuspendUserData::from($request->all()), actor: $request->user());

$user->isRosterActive(); // false
```

```php
use RefactorCircus\Roster\Domains\Invitation\Actions\CreateInvitationAction;
use RefactorCircus\Roster\Domains\Invitation\Data\CreateInvitationData;
use RefactorCircus\Roster\Domains\Organization\Actions\CreateOrganizationAction;
use RefactorCircus\Roster\Domains\Organization\Data\CreateOrganizationData;

$acme = app(CreateOrganizationAction::class)->execute(new CreateOrganizationData(name: 'Acme', domains: ['acme.com']), owner: $request->user());

app(CreateInvitationAction::class)->execute($acme, new CreateInvitationData(email: 'ada@example.com'), actor: $request->user());

$request->user()->currentOrganization()?->slug; // 'acme'
```

```php
Route::middleware(['auth', 'roster.active', 'roster.organization'])->group(function () {
    // only active users who belong to an organization
});
```

In app tests, assert with `expect($user->rosterStatus())->toBe(UserStatus::Suspended)`, `Event::fake([UserSuspendedActionEvent::class])`, or `Notification::fake()` + `Notification::assertSentOnDemand(RefactorCircus\Roster\Domains\Invitation\Notifications\InvitationNotification::class)`.

## Anti-patterns

- Adding profile or status columns to the users table: Roster keeps them in `roster_profiles`.
- Writing `roster_profiles` rows or status fields directly instead of calling the Actions, which skips the guards and events.
- Removing authentication middleware from `roster.routes.middleware` or `roster.mcp.web.middleware`; ability checks need a signed-in user.
- Setting `roster.authorization.enabled` to false in production.
- Running Cortex agents with no signed-in user and expecting Roster tools to work; they are refused.
- Expecting an audit trail with `roster.audit.enabled` off; Keen then records nothing of Roster's, and Roster records nothing on its own.
- Declaring a Roster history route or tool, or registering Roster with Cortex: Keen serves `roster.history.index` and `list-roster-history-tool`, and Cortex picks Roster up by itself.
- Putting secrets in `Keen::record()->with()` without listing their keys in `keen.redact`.
- Building an admin UI by querying Roster's tables or rendering Blade views in Roster; call the HTTP API through `@refactor-circus/roster-client` (as Atrium v2 does), or the Actions from PHP.
- Editing `openapi.json` or `client/src/schema.d.ts` by hand; regenerate them with `composer client:generate`.
- Adding authentication to `roster.invitations.lookup_middleware`, or removing its `throttle:roster-invitation-lookup` limiter.
- Logging users in as someone else with `Auth::login()` for support. Use impersonation, which is time-limited, blocked from sensitive abilities, and audited.
- Emailing or posting impersonation links. They only work in the impersonator's own browser.
- Checking roles by slug in app code (`hasRole('admin')`-style). Check abilities with `$user->can()` instead.
- Expecting Roster to store roles or ship role and permission endpoints: install a role store (refactor-circus/guardian) for those.
- Changing `roster.users.key_type` after `roster_profiles` has been migrated.
- Putting a `password` column in an import CSV (it is refused), or serving `roster.transfers.disk` files publicly instead of through Roster's download route.
- Calling a user model's `profile()` relation for Roster data: the relation is `rosterProfile` (and `rosterMemberships` / `rosterOrganizations`).
- Storing ERP/CRM ids in your own columns or writing `roster_organization_links` directly; use the sync and link Actions, which enforce one record per source and audit every change.
- Writing `roster_memberships` or `roster_team_members` rows directly; seats must go through an organization membership.
- Removing `auth` from `roster.invitations.middleware`: accepting acts as the signed-in user.
- Enabling domain auto-join and expecting unverified users to join; that is deliberately blocked.
- Upgrading Roster past the sign-on and provisioning removal without installing refactor-circus/guardian in the same deploy, or rolling back the old published table migrations Guardian takes over.
