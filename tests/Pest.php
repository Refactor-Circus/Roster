<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Testing\TestResponse;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\SearchTools;
use Laravel\Mcp\Server\Transport\FakeTransporter;
use RefactorCircus\Keystone\Authorization\Contracts\Permissions as PermissionsContract;
use RefactorCircus\Keystone\Authorization\Contracts\Roles;
use RefactorCircus\Keystone\Testing\FakeRoles;
use RefactorCircus\Keystone\Testing\McpTools;
use RefactorCircus\Keystone\Testing\Parity;
use RefactorCircus\Roster\Domains\Invitation\Models\InvitationModel;
use RefactorCircus\Roster\Domains\Invitation\Services\InvitationTokens;
use RefactorCircus\Roster\Domains\Organization\Actions\CreateOrganizationAction;
use RefactorCircus\Roster\Domains\Organization\Data\CreateOrganizationData;
use RefactorCircus\Roster\Domains\Organization\Models\OrganizationModel;
use RefactorCircus\Roster\Domains\Team\Models\TeamModel;
use RefactorCircus\Roster\Mcp\RosterServer;
use RefactorCircus\Roster\Tests\AuthorizationTestCase;
use RefactorCircus\Roster\Tests\CortexTestCase;
use RefactorCircus\Roster\Tests\DefaultsTestCase;
use RefactorCircus\Roster\Tests\HistoryOffTestCase;
use RefactorCircus\Roster\Tests\KeenTestCase;
use RefactorCircus\Roster\Tests\PennantTestCase;
use RefactorCircus\Roster\Tests\RenamedTablesTestCase;
use RefactorCircus\Roster\Tests\TestCase;
use RefactorCircus\Roster\Tests\TraitlessTestCase;
use RefactorCircus\Roster\Tests\UlidTestCase;
use Workbench\App\Models\User;
use Workbench\Database\Factories\UserFactory;

uses(TestCase::class)->in('Feature');
uses(PennantTestCase::class)->in('Pennant');
uses(AuthorizationTestCase::class)->in('Authorization');
uses(CortexTestCase::class)->in('Cortex');
uses(DefaultsTestCase::class)->in('Defaults');
uses(TraitlessTestCase::class)->in('Modes/Traitless');
uses(UlidTestCase::class)->in('Modes/Ulid');
uses(TestCase::class)->in('Modes/Owned');
uses(KeenTestCase::class)->in('Modes/Keen');
uses(RenamedTablesTestCase::class)->in('Modes/RenamedTables');
uses(HistoryOffTestCase::class)->in('Modes/HistoryOff');

/**
 * Run `$callback` with an environment variable set in every place Laravel's
 * `env()` reads it, then put it back: for a test that reads the config file,
 * or boots the application again, as a host with that `.env` value does.
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function withEnvironmentVariable(string $name, string $value, Closure $callback): mixed
{
    $previous = [getenv($name), $_ENV[$name] ?? null, $_SERVER[$name] ?? null];

    putenv($name.'='.$value);
    $_ENV[$name] = $_SERVER[$name] = $value;

    try {
        return $callback();
    } finally {
        putenv($previous[0] === false ? $name : $name.'='.$previous[0]);

        if ($previous[1] === null) {
            unset($_ENV[$name]);
        } else {
            $_ENV[$name] = $previous[1];
        }

        if ($previous[2] === null) {
            unset($_SERVER[$name]);
        } else {
            $_SERVER[$name] = $previous[2];
        }
    }
}

/**
 * Call a Roster tool as an MCP client does, through tool search, with its
 * answer checked against the tool's output schema. An instance names a tool
 * another package adds to RosterServer, such as Keen's history tool.
 *
 * @param  class-string<Tool>|Tool  $tool
 * @param  array<string, mixed>  $arguments
 */
function mcpTool(string|Tool $tool, array $arguments = []): TestResponse
{
    // Through tool search, as a client calls it, with its output schema checked.
    return McpTools::call(RosterServer::class, $tool, $arguments);
}

function user(array $attributes = []): User
{
    return UserFactory::new()->create($attributes);
}

/**
 * Bind Keystone's fakes as the role store, with the default roles a role
 * store seeds from Roster's declared abilities, for a test that needs roles
 * outside tests/Authorization (which always has them). Roster itself runs on
 * Keystone's Gate fallback otherwise.
 */
function withRoleStore(): FakeRoles
{
    return AuthorizationTestCase::installRoleStore();
}

/**
 * The bound role store, which a test installs with `withRoleStore()`.
 */
function roleStore(): FakeRoles
{
    $roles = app(Roles::class);

    if (! $roles instanceof FakeRoles) {
        throw new LogicException('No role store is bound: call withRoleStore() first.');
    }

    return $roles;
}

/**
 * Give a user a role by slug, from the bound role store: global, in an
 * organization, or on a team.
 */
function grant(User $user, string $slug, ?OrganizationModel $organization = null, ?TeamModel $team = null): void
{
    if (! roleStore()->assign($user, $slug, $team ?? $organization)) {
        throw new LogicException("The role [{$slug}] is not defined for that scope.");
    }

    app(PermissionsContract::class)->forget($user);
}

/**
 * A new role in the bound role store granting exactly the given abilities,
 * held globally, in an organization or on a team. Returns its slug, for
 * `grant()`.
 *
 * @param  list<string>  $abilities
 * @param  'global'|'organization'|'team'  $scope
 */
function roleGranting(array $abilities, string $scope = 'global'): string
{
    $slug = 'role-'.Str::lower(Str::random(8));

    roleStore()->define($slug, $abilities, match ($scope) {
        'organization' => OrganizationModel::class,
        'team' => TeamModel::class,
        default => null,
    });

    return $slug;
}

function organization(?User $owner = null, array $attributes = []): OrganizationModel
{
    return app(CreateOrganizationAction::class)->execute(CreateOrganizationData::from(['name' => $attributes['name'] ?? 'Acme'] + $attributes), $owner ?? user());
}

/**
 * A pending invitation into the organization, onto the given teams, stored
 * as CreateInvitationAction stores one: by its token's hash only. Returns the
 * plain token, which only the invitation email carries.
 *
 * @param  array<int, TeamModel>  $teams
 * @param  array<string, mixed>  $attributes
 */
function invitationToken(OrganizationModel $organization, array $teams = [], array $attributes = []): string
{
    $token = InvitationTokens::generate();

    InvitationModel::factory()->create($attributes + [
        'organization_id' => $organization->getKey(),
        'token_hash' => InvitationTokens::hash($token),
        'teams' => array_map(fn (TeamModel $team): mixed => $team->getKey(), $teams),
    ]);

    return $token;
}

/**
 * Actions missing from a surface, keyed by surface.
 *
 * Every use case must be reachable from the HTTP API and MCP. An Action
 * counts as reachable when its class name appears in that surface's
 * request classes.
 *
 * @return array<string, array<int, string>>
 */
const PARITY_EXCEPTIONS = [
    // Using the one-time link swaps a browser session; it has no API or
    // MCP meaning. Start, list and stop are on both surfaces.
    'EnterImpersonationAction' => ['http', 'mcp'],
    // The public invitation lookup is for the page a guest opens from the
    // email link, served over HTTP by token alone. An MCP tool acts as a
    // signed-in user, who has no use for it; offering it there would only
    // add another way to probe tokens.
    'LookUpInvitationAction' => ['mcp'],
    // A typeahead for UIs: answers a handful of names as a user types.
    // Agents find users with list-users-tool, whose `search` matches
    // anywhere in the name, email or display name and pages through all of
    // them.
    'SearchUsersAction' => ['mcp'],
    // A typeahead for UIs, as SearchUsersAction is. Agents find
    // organizations with list-organizations-tool, whose `search` matches
    // anywhere in the name or slug and pages through all of them.
    'SearchOrganizationsAction' => ['mcp'],
];

function parityGaps(): array
{
    $root = dirname(__DIR__).'/src';

    return Parity::gaps($root.'/Domains/*/Actions/*.php', [
        'http' => $root.'/Domains/*/Http/Requests/*.php',
        'mcp' => $root.'/Domains/*/Mcp/Requests/*.php',
    ], PARITY_EXCEPTIONS);
}

/**
 * The names RosterServer's tool search finds for a query, as an MCP client
 * searches its catalog.
 *
 * @return list<string>
 */
function rosterCatalogToolNames(string $query): array
{
    $search = (new RosterServer(new FakeTransporter))->createContext()->tools()
        ->first(fn (Tool $tool): bool => $tool instanceof SearchTools);

    if (! $search instanceof SearchTools) {
        throw new RuntimeException('RosterServer offers no search_tools entry point.');
    }

    /** @var array{tools: list<array{name: string}>} $found */
    $found = json_decode((string) $search->handle(new Request(['query' => $query, 'limit' => 50]))->content(), true, 512, JSON_THROW_ON_ERROR);

    return array_column($found['tools'], 'name');
}
