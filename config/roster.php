<?php

declare(strict_types=1);

use RefactorCircus\Roster\Domains\Impersonation\Events\ImpersonationStartedActionEvent;
use RefactorCircus\Roster\Domains\Impersonation\Events\ImpersonationStoppedActionEvent;
use RefactorCircus\Roster\Domains\Impersonation\Models\ImpersonationModel;
use RefactorCircus\Roster\Domains\Impersonation\Policies\ImpersonationPolicy;
use RefactorCircus\Roster\Domains\Invitation\Events\InvitationAcceptedActionEvent;
use RefactorCircus\Roster\Domains\Invitation\Events\InvitationCreatedActionEvent;
use RefactorCircus\Roster\Domains\Invitation\Events\InvitationDeclinedActionEvent;
use RefactorCircus\Roster\Domains\Invitation\Events\InvitationRevokedActionEvent;
use RefactorCircus\Roster\Domains\Invitation\Models\InvitationModel;
use RefactorCircus\Roster\Domains\Invitation\Policies\InvitationPolicy;
use RefactorCircus\Roster\Domains\Organization\Enums\OrganizationStatus;
use RefactorCircus\Roster\Domains\Organization\Events\ContextSwitchedActionEvent;
use RefactorCircus\Roster\Domains\Organization\Events\DomainJoinedActionEvent;
use RefactorCircus\Roster\Domains\Organization\Events\MemberAddedActionEvent;
use RefactorCircus\Roster\Domains\Organization\Events\MemberRemovedActionEvent;
use RefactorCircus\Roster\Domains\Organization\Events\OrganizationCreatedActionEvent;
use RefactorCircus\Roster\Domains\Organization\Events\OrganizationDeletedActionEvent;
use RefactorCircus\Roster\Domains\Organization\Events\OrganizationLinkedActionEvent;
use RefactorCircus\Roster\Domains\Organization\Events\OrganizationPurgedActionEvent;
use RefactorCircus\Roster\Domains\Organization\Events\OrganizationRestoredActionEvent;
use RefactorCircus\Roster\Domains\Organization\Events\OrganizationUnlinkedActionEvent;
use RefactorCircus\Roster\Domains\Organization\Events\OrganizationUpdatedActionEvent;
use RefactorCircus\Roster\Domains\Organization\Events\OwnershipTransferredActionEvent;
use RefactorCircus\Roster\Domains\Organization\Models\MembershipModel;
use RefactorCircus\Roster\Domains\Organization\Models\OrganizationDomainModel;
use RefactorCircus\Roster\Domains\Organization\Models\OrganizationLinkModel;
use RefactorCircus\Roster\Domains\Organization\Models\OrganizationModel;
use RefactorCircus\Roster\Domains\Organization\Policies\MembershipPolicy;
use RefactorCircus\Roster\Domains\Organization\Policies\OrganizationDomainPolicy;
use RefactorCircus\Roster\Domains\Organization\Policies\OrganizationLinkPolicy;
use RefactorCircus\Roster\Domains\Organization\Policies\OrganizationPolicy;
use RefactorCircus\Roster\Domains\Team\Enums\TeamStatus;
use RefactorCircus\Roster\Domains\Team\Events\TeamCreatedActionEvent;
use RefactorCircus\Roster\Domains\Team\Events\TeamDeletedActionEvent;
use RefactorCircus\Roster\Domains\Team\Events\TeamMemberAddedActionEvent;
use RefactorCircus\Roster\Domains\Team\Events\TeamMemberRemovedActionEvent;
use RefactorCircus\Roster\Domains\Team\Events\TeamUpdatedActionEvent;
use RefactorCircus\Roster\Domains\Team\Models\TeamMemberModel;
use RefactorCircus\Roster\Domains\Team\Models\TeamModel;
use RefactorCircus\Roster\Domains\Team\Policies\TeamMemberPolicy;
use RefactorCircus\Roster\Domains\Team\Policies\TeamPolicy;
use RefactorCircus\Roster\Domains\Transfer\Events\TransferCancelledActionEvent;
use RefactorCircus\Roster\Domains\Transfer\Events\TransferConfirmedActionEvent;
use RefactorCircus\Roster\Domains\Transfer\Events\TransferStartedActionEvent;
use RefactorCircus\Roster\Domains\Transfer\Models\TransferModel;
use RefactorCircus\Roster\Domains\Transfer\Models\TransferRowModel;
use RefactorCircus\Roster\Domains\Transfer\Policies\TransferPolicy;
use RefactorCircus\Roster\Domains\Transfer\Policies\TransferRowPolicy;
use RefactorCircus\Roster\Domains\User\Enums\UserStatus;
use RefactorCircus\Roster\Domains\User\Events\ProfileUpdatedActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserApprovedActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserCreatedActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserDeactivatedActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserDeletedActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserPurgedActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserReactivatedActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserRejectedActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserRestoredActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserSuspendedActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserUpdatedActionEvent;
use RefactorCircus\Roster\Domains\User\Models\ProfileModel;
use RefactorCircus\Roster\Domains\User\Models\UserModel;
use RefactorCircus\Roster\Domains\User\Policies\ProfilePolicy;
use RefactorCircus\Roster\Domains\User\Policies\UserPolicy;

return [

    /*
    |--------------------------------------------------------------------------
    | Users
    |--------------------------------------------------------------------------
    |
    | Roster manages the host application's users rather than owning them.
    |
    | model:    The Eloquent user model. Three modes are supported:
    |           - your own model using the RefactorCircus\Roster\Domains\User\Concerns\HasRoster trait
    |           - your own model without the trait (Roster registers the
    |             `rosterProfile` relation on it dynamically)
    |           - RefactorCircus\Roster\Domains\User\Models\UserModel, for apps without a users table of
    |             their own; publish its migration with the
    |             `roster-users-migration` tag
    | key_type: The user model's primary key type - `int`, `ulid` or `uuid`.
    |           It decides the `user_id` column on roster_profiles, so set it
    |           before running the migrations.
    | columns:  Where the user's name, email and password live on the model,
    |           for schemas that use different column names. Set `name` to
    |           null if the users table has no name column.
    |
    | registration_status:
    |           `active`, or `pending` to make people who sign up through the
    |           app's own registration (Laravel's Registered event) wait for
    |           an approver. Admins choose per user when they create one, and
    |           each organization chooses for its externally provisioned
    |           accounts (its `provisioned_status`).
    | approvals.notify_approvers:
    |           Email everyone holding `roster.users.approve` when someone is
    |           waiting for approval.
    | approvals.notify_user:
    |           Email people when they're approved or rejected.
    | approvals.review_url:
    |           The button in the approvers' email, e.g. a user page in your
    |           admin UI. `{user}` is replaced with the waiting user's route
    |           key. Null sends the email without a button.
    |
    */

    'users' => [
        'model' => 'App\\Models\\User',
        'key_type' => 'int',
        'columns' => [
            'name' => 'name',
            'email' => 'email',
            'password' => 'password',
        ],
        'registration_status' => 'active',
        'approvals' => [
            'notify_approvers' => true,
            'notify_user' => true,
            'review_url' => null,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Roles
    |--------------------------------------------------------------------------
    |
    | Roster checks named permissions (`roster.users.view`, ...) through
    | Keystone's authorization contract. A role store, when one is installed,
    | decides who holds them; without one, your app's Gate abilities and
    | policies do. An organization's owner holds every organization
    | permission in it. Whether Roster checks them at all is
    | `authorization.enabled` (see Authorization below).
    |
    | default_member: Slug of the organization role every new member gets
    |                 from the role store. Null, or a role the store does not
    |                 have, gives new members no role.
    |
    */

    'roles' => [
        'default_member' => 'member',
    ],

    /*
    |--------------------------------------------------------------------------
    | Deleting
    |--------------------------------------------------------------------------
    |
    | Deleted organizations, and users when the user model uses Laravel's
    | SoftDeletes, can be restored until they're deleted permanently.
    |
    | retention_days: `php artisan roster:purge-deleted` permanently deletes
    |                 records deleted longer ago than this; schedule it. Null
    |                 keeps deleted records forever.
    |
    */

    'deletes' => [
        'retention_days' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Impersonation
    |--------------------------------------------------------------------------
    |
    | Holders of `roster.users.impersonate` can act as another user. Starting
    | issues a one-time link that only works in a browser already signed in
    | as the impersonator; it swaps the web session to the target user.
    |
    | ttl_minutes:      Impersonation ends on its own after this long.
    | link_minutes:     How long the one-time link stays valid.
    | blocked:          Permissions (and app abilities) refused while
    |                   impersonating, even to super-admins. `*` matches any
    |                   text, e.g. 'billing.*'; '*.roles.manage' and
    |                   '*.roles.assign' block role management in whichever
    |                   role store is installed. SECURITY: keep account- and
    |                   access-changing abilities here.
    | redirect:         Where entering impersonation lands.
    | return_to:        Where "return to my account" lands; null for `/`.
    | middleware_group: The route middleware group Roster adds its
    |                   `roster.impersonation` middleware to (which ends
    |                   expired or revoked sessions). Null to add it yourself.
    |
    */

    'impersonation' => [
        'ttl_minutes' => 30,
        'link_minutes' => 5,
        'blocked' => [
            'roster.users.impersonate',
            'roster.users.delete',
            '*.roles.manage',
            '*.roles.assign',
        ],
        'redirect' => '/',
        'return_to' => null,
        'middleware_group' => 'web',
    ],

    /*
    |--------------------------------------------------------------------------
    | CSV Import and Export
    |--------------------------------------------------------------------------
    |
    | Bulk imports (members, users, teams, organizations) and exports (members,
    | users, organizations), run as Impex flows. refactor-circus/impex is
    | required and installed with Roster: publish and run its migrations
    | (`php artisan vendor:publish --tag=impex-migrations`, then
    | `php artisan migrate`), and run a queue worker and the scheduler.
    |
    | enabled:              On by default (ROSTER_TRANSFERS_ENABLED). Set to
    |                       false to switch CSV import and export off: Roster's
    |                       flows are not registered with Impex, and starting
    |                       an import or export, confirming an import or
    |                       cancelling a transfer throws
    |                       TransfersUnavailableException. Earlier transfers
    |                       can still be listed, shown and downloaded.
    | disk:                 Where uploads and exports are kept. SECURITY: use
    |                       a private disk; files hold personal data and are
    |                       only ever served through Roster's authorized route.
    | max_bytes / max_rows: Limits on an uploaded CSV.
    | confirm_within_hours: An import not confirmed in time is cancelled.
    | retention_days:       `php artisan roster:prune-transfers` deletes files
    |                       older than this; schedule it.
    | chunk:                Rows applied per batch chunk.
    |
    */

    'transfers' => [
        'enabled' => filter_var(env('ROSTER_TRANSFERS_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'disk' => 'local',
        'max_bytes' => 5242880,
        'max_rows' => 10000,
        'confirm_within_hours' => 24,
        'retention_days' => 7,
        'chunk' => 200,
    ],

    /*
    |--------------------------------------------------------------------------
    | Organizations
    |--------------------------------------------------------------------------
    |
    | personal: When true, every user created through Roster gets a personal
    |           organization they own. It is deleted with them and cannot be
    |           deleted on its own.
    |
    | sync_batch: The most records one bulk sync call may carry
    |             (SyncOrganizationsAction / POST roster/organizations/sync).
    |
    | Domain auto-join is configured per organization (its `auto_join` flag
    | and domain list). It only ever fires for users with a verified email,
    | so registering an address on someone else's domain is not enough.
    |
    | Organizations synced from external systems (an ERP, a CRM, ...) keep
    | their id and account number there per source, and may have no owner
    | until ownership is transferred to a member.
    |
    */

    'organizations' => [
        'personal' => false,
        'sync_batch' => 500,
    ],

    /*
    |--------------------------------------------------------------------------
    | Statuses
    |--------------------------------------------------------------------------
    |
    | The string-backed enum each record's `status` column holds. Point a key
    | at an enum of your own to rename, relabel or add statuses.
    |
    | users:         Implements RefactorCircus\Roster\Contracts\AccountStatus,
    |                naming the cases Roster's flows use (`active()`,
    |                `pending()`, `suspended()`, `deactivated()`) and, through
    |                `allowsAccess()`, which statuses let a user in.
    | organizations: Implement RefactorCircus\Roster\Contracts\Status. Roster
    | teams:         stores and shows these statuses only; it grants and
    |                refuses nothing by them.
    |
    | Every enum's `default()` is the status new records start with. Removing
    | a case that stored rows still hold makes reading those rows fail:
    | move the rows to another status first.
    |
    */

    'statuses' => [
        'users' => UserStatus::class,
        'organizations' => OrganizationStatus::class,
        'teams' => TeamStatus::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Invitations
    |--------------------------------------------------------------------------
    |
    | expires_after_days: How long an invitation link stays valid.
    | redirect:           Where a user lands after accepting or declining.
    | accept_url:         Override the link in the invitation email, e.g. to a
    |                     page of your own. `{token}` is replaced with the
    |                     invitation token; your page should call
    |                     AcceptInvitationAction. Null uses Roster's own page.
    | middleware:         Wraps Roster's invitation page. It must authenticate
    |                     the user (only a signed-in user whose email matches
    |                     the invitation can accept it), so keep `auth` - or
    |                     your guard's equivalent - in the list.
    | lookup_middleware:  Wraps the public invitation lookup,
    |                     `GET {routes.prefix}/invitations/{token}`
    |                     (`roster.invitations.lookup`), which shows the
    |                     invited email, organization name, team names and
    |                     expiry to whoever holds the token - for a page of
    |                     your own that a guest opens from the email. It is
    |                     registered only while `routes.enabled` is true, and
    |                     never with `routes.middleware`.
    |                     SECURITY: it is public on purpose - the token is the
    |                     only credential - so do not add authentication. Keep
    |                     the `throttle:roster-invitation-lookup` limiter (see
    |                     Rate Limiting): it is what stops tokens being
    |                     guessed. Answers are never cached, and every unusable
    |                     token gets the same 404. The token sits in the URL,
    |                     so keep these paths out of your access logs.
    |
    */

    'invitations' => [
        'expires_after_days' => 7,
        'redirect' => '/',
        'accept_url' => null,
        'middleware' => ['web', 'auth'],
        'lookup_middleware' => ['api', 'throttle:roster-invitation-lookup'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | per_minute:      The `throttle:roster` limiter in the default API and
    |                  MCP middleware: requests per minute, per signed-in
    |                  user (or per IP for guests).
    | invitation_lookups_per_minute:
    |                  The `throttle:roster-invitation-lookup` limiter in the
    |                  default `invitations.lookup_middleware`: public
    |                  invitation lookups per minute, per IP, whether the
    |                  tokens are valid or not. SECURITY: it is what stops
    |                  invitation tokens being guessed; keep it low.
    |
    | Null turns a limiter off; you can also drop it from the middleware
    | lists.
    |
    */

    'rate_limit' => [
        'per_minute' => 120,
        'invitation_lookups_per_minute' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP API Routes
    |--------------------------------------------------------------------------
    |
    | The JSON API for every Roster Action, under `prefix`.
    |
    | enabled:    On by default (ROSTER_ROUTES_ENABLED); false registers no
    |             API route.
    | prefix:     The URL prefix and the start of every route name.
    | middleware: Wraps every API route. The default signs callers in with
    |             Laravel Passport's `auth:api` guard: run
    |             `php artisan passport:install`, give the `api` guard the
    |             `passport` driver in config/auth.php and add `HasApiTokens`
    |             to your user model. A browser page that runs Passport's
    |             `CreateFreshApiToken` middleware calls the API with its
    |             `laravel_token` cookie; scripts send a Passport access
    |             token. To keep another guard, replace `auth:api` here
    |             (e.g. `['api', 'auth:sanctum', 'throttle:roster']`).
    |
    | SECURITY: the routes run behind `auth:api` (Passport) by default, and
    | each one checks the caller's Roster permissions (see Authorization),
    | which needs an authenticated user: always keep an authentication
    | middleware in this list.
    |
    | The public invitation lookup follows `enabled` and `prefix`, but not
    | `middleware`: it has its own `invitations.lookup_middleware`, because
    | the guest opening an invitation link is not signed in yet.
    |
    */

    'routes' => [
        'enabled' => filter_var(env('ROSTER_ROUTES_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'prefix' => 'roster',
        'middleware' => ['api', 'auth:api', 'throttle:roster'],
    ],

    /*
    |--------------------------------------------------------------------------
    | MCP Server
    |--------------------------------------------------------------------------
    |
    | Exposes every Roster Action as an MCP tool.
    |
    | web:   An HTTP MCP endpoint at `route`, wrapped in `middleware`. On by
    |        default (ROSTER_MCP_WEB_ENABLED).
    |        SECURITY: it runs behind `auth:api` (Passport) by default (see
    |        HTTP API Routes; replace it to keep another guard), and tools
    |        check the caller's Roster permissions, which needs an
    |        authenticated user: always keep an authentication middleware.
    | local: A stdio server started with `php artisan mcp:start roster`
    |        (`handle`). On only when APP_ENV=local, for local development
    |        (ROSTER_MCP_LOCAL_ENABLED overrides it).
    |
    */

    'mcp' => [
        'web' => [
            'enabled' => filter_var(env('ROSTER_MCP_WEB_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
            'route' => 'mcp/roster',
            'middleware' => ['api', 'auth:api', 'throttle:roster'],
        ],
        'local' => [
            'enabled' => filter_var(env('ROSTER_MCP_LOCAL_ENABLED', env('APP_ENV') === 'local'), FILTER_VALIDATE_BOOLEAN),
            'handle' => 'roster',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    |
    | Whether Roster's API and MCP tools check its policies and
    | permissions (Keystone's `Permissions`; see Roles and Policies).
    |
    | enabled: On by default (ROSTER_AUTHORIZATION_ENABLED): every call needs
    |          a signed-in user holding the Action's permission.
    |          SECURITY: false lets every signed-in caller do everything -
    |          manage every user, organization and team. Authentication from
    |          the route middleware still applies. A plain
    |          `'authorization' => true|false` from a config published before
    |          v2.1 is still read.
    |
    */

    'authorization' => [
        'enabled' => filter_var(env('ROSTER_AUTHORIZATION_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    /*
    |--------------------------------------------------------------------------
    | Policies
    |--------------------------------------------------------------------------
    |
    | The policy the Gate uses for each Roster model. Point a model at a class
    | of your own (extending the bundled one, or not) to change who may do
    | what; the bundled policies answer with Roster's permissions.
    |
    | Every check on Roster's JSON API and MCP tools goes through these:
    | permission `roster.{resource}.{verb}` asks the policy of the resource's
    | model, by the camel-cased verb (`roster.users.manage-status` asks
    | UserPolicy::manageStatus()), with the model's class, the
    | organization or team the call is about, and the user it is about when
    | everyone may do it to themselves. Resources: users (UserModel),
    | organizations, members (MembershipModel), teams and invitations.
    | The other policies answer your own `$user->can('view', $record)` checks.
    |
    | Package resources register their own policies; add an entry here to
    | point one of their models at a class of your own, which wins over the
    | bundled one.
    |
    | Lists that show only what falls within the caller's organizations still
    | work those out from Roster's permissions. Permissions blocked while
    | impersonating are refused before any policy is asked. Remove an entry to
    | check that resource by Roster's permissions alone.
    |
    */

    'policies' => [
        UserModel::class => UserPolicy::class,
        ProfileModel::class => ProfilePolicy::class,
        OrganizationModel::class => OrganizationPolicy::class,
        OrganizationDomainModel::class => OrganizationDomainPolicy::class,
        OrganizationLinkModel::class => OrganizationLinkPolicy::class,
        MembershipModel::class => MembershipPolicy::class,
        TeamModel::class => TeamPolicy::class,
        TeamMemberModel::class => TeamMemberPolicy::class,
        InvitationModel::class => InvitationPolicy::class,
        ImpersonationModel::class => ImpersonationPolicy::class,
        TransferModel::class => TransferPolicy::class,
        TransferRowModel::class => TransferRowPolicy::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Auditing
    |--------------------------------------------------------------------------
    |
    | Roster keeps no audit log of its own: refactor-circus/keen, installed
    | with Roster, records every change Roster makes. Roster serves that
    | history itself, through Keen, on `GET /roster/history`
    | (`roster.history.index`, behind the HTTP API Routes middleware) and as
    | `list-roster-history-tool` on the MCP server. Run Keen's migrations
    | (`php artisan migrate`) for its tables.
    |
    | enabled:             On by default (ROSTER_AUDIT_ENABLED). Set to false
    |                      to keep Roster out of the audit log: Keen records
    |                      nothing of Roster's, the history route answers
    |                      404 and the tool is not offered.
    | keen.history.routes: Whether Roster registers its history route. On by
    |                      default (ROSTER_KEEN_HISTORY_ROUTES); only the
    |                      boolean true serves it. Re-run `route:cache`
    |                      after changing it.
    | keen.history.mcp:    Whether the MCP server offers the history tool. On
    |                      by default (ROSTER_KEEN_HISTORY_MCP); only the
    |                      boolean true offers it.
    |
    | SECURITY: the history shows who changed what across every user,
    | organization and team. Reading it needs the global `roster.audit.view`
    | ability; keep an authentication middleware in `routes.middleware`.
    |
    | With Laravel Pennant, `audit.enabled` is only the starting value of the
    | `roster.keen` flag, which then decides, for everyone.
    |
    */

    'audit' => [
        'enabled' => filter_var(env('ROSTER_AUDIT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'keen' => [
        'history' => [
            'routes' => filter_var(env('ROSTER_KEEN_HISTORY_ROUTES', true), FILTER_VALIDATE_BOOLEAN),
            'mcp' => filter_var(env('ROSTER_KEEN_HISTORY_MCP', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Spotlight
    |--------------------------------------------------------------------------
    |
    | refactor-circus/spotlight, the suite's analytics, tracks these events
    | for signed-in users when it is installed. Without it, nothing reads
    | this section.
    |
    | enabled: On by default (ROSTER_SPOTLIGHT_ENABLED). With Laravel Pennant
    |          this is only the starting value of `roster.spotlight`.
    | events:  The events to track, by class, and the name of each in your
    |          analytics. Each stores the keys of its models and its enums,
    |          numbers and booleans, never text. Remove a line to stop
    |          tracking it, or add any other event of Roster's, such as a
    |          failed one (`...FailedActionEvent`). `spotlight.events` in
    |          Spotlight's own config wins over this list.
    |
    */

    'spotlight' => [
        'enabled' => filter_var(env('ROSTER_SPOTLIGHT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'events' => [
            ContextSwitchedActionEvent::class => 'Context Switched',
            DomainJoinedActionEvent::class => 'Domain Joined',
            ImpersonationStartedActionEvent::class => 'Impersonation Started',
            ImpersonationStoppedActionEvent::class => 'Impersonation Stopped',
            InvitationCreatedActionEvent::class => 'Invitation Created',
            InvitationAcceptedActionEvent::class => 'Invitation Accepted',
            InvitationDeclinedActionEvent::class => 'Invitation Declined',
            InvitationRevokedActionEvent::class => 'Invitation Revoked',
            OrganizationCreatedActionEvent::class => 'Organization Created',
            OrganizationUpdatedActionEvent::class => 'Organization Updated',
            OrganizationDeletedActionEvent::class => 'Organization Deleted',
            OrganizationRestoredActionEvent::class => 'Organization Restored',
            OrganizationPurgedActionEvent::class => 'Organization Purged',
            OrganizationLinkedActionEvent::class => 'Organization Linked',
            OrganizationUnlinkedActionEvent::class => 'Organization Unlinked',
            MemberAddedActionEvent::class => 'Organization Member Added',
            MemberRemovedActionEvent::class => 'Organization Member Removed',
            OwnershipTransferredActionEvent::class => 'Ownership Transferred',
            TeamCreatedActionEvent::class => 'Team Created',
            TeamUpdatedActionEvent::class => 'Team Updated',
            TeamDeletedActionEvent::class => 'Team Deleted',
            TeamMemberAddedActionEvent::class => 'Team Member Added',
            TeamMemberRemovedActionEvent::class => 'Team Member Removed',
            TransferStartedActionEvent::class => 'Transfer Started',
            TransferConfirmedActionEvent::class => 'Transfer Confirmed',
            TransferCancelledActionEvent::class => 'Transfer Cancelled',
            ProfileUpdatedActionEvent::class => 'Profile Updated',
            UserCreatedActionEvent::class => 'User Created',
            UserUpdatedActionEvent::class => 'User Updated',
            UserApprovedActionEvent::class => 'User Approved',
            UserRejectedActionEvent::class => 'User Rejected',
            UserSuspendedActionEvent::class => 'User Suspended',
            UserReactivatedActionEvent::class => 'User Reactivated',
            UserDeactivatedActionEvent::class => 'User Deactivated',
            UserDeletedActionEvent::class => 'User Deleted',
            UserRestoredActionEvent::class => 'User Restored',
            UserPurgedActionEvent::class => 'User Purged',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cortex
    |--------------------------------------------------------------------------
    |
    | When refactor-circus/cortex (3.x) is installed, it picks Roster up on
    | its own: the MCP server is registered with it under the `server` name
    | (`roster`), so its instructions can be overridden, and the tools it
    | declares in `RosterServer::TOOLS` join its registry, so
    | Cortex agents can manage users, organizations and teams. Agents act as
    | the signed-in user: Roster's permission checks apply, and a run with no
    | signed-in user is refused. Set `tools` to a list of tool names, such as
    | ['list-users-tool', 'show-user-tool'], to offer only some of them.
    | Without Cortex these keys are not read.
    |
    | enabled: On by default (ROSTER_CORTEX_ENABLED); false keeps Roster out
    |          of Cortex even while it is installed.
    |
    */

    'cortex' => [
        'enabled' => filter_var(env('ROSTER_CORTEX_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'server' => 'roster',
        'tools' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Tables
    |--------------------------------------------------------------------------
    |
    | The table each of Roster's records is stored in. Set these before running
    | the migrations: the migrations, models, validation rules and queries all
    | read them. Keys left out keep their default.
    |
    | users:         Only used by RefactorCircus\Roster\Domains\User\Models\UserModel
    |                and its opt-in migration; your own user model keeps its table.
    |
    */

    'tables' => [
        'users' => 'users',
        'profiles' => 'roster_profiles',
        'organizations' => 'roster_organizations',
        'organization_domains' => 'roster_organization_domains',
        'organization_links' => 'roster_organization_links',
        'memberships' => 'roster_memberships',
        'teams' => 'roster_teams',
        'team_members' => 'roster_team_members',
        'invitations' => 'roster_invitations',
        'impersonations' => 'roster_impersonations',
        'transfers' => 'roster_transfers',
        'transfer_rows' => 'roster_transfer_rows',
    ],

    /*
    |--------------------------------------------------------------------------
    | Middleware
    |--------------------------------------------------------------------------
    |
    | Roster registers two middleware aliases:
    |
    | roster.active:       suspended and deactivated users get a 403.
    | roster.organization: users who belong to no organization get a 403.
    |
    */

];
