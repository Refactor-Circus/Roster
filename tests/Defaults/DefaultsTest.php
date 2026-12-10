<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Server\Registrar;
use RefactorCircus\Impex\Domains\Flow\Services\FlowRegistry;
use RefactorCircus\Keystone\Testing\ConfigShape;
use RefactorCircus\Roster\Domains\Transfer\Services\Transfers;
use RefactorCircus\Roster\Support\Authorization\Authorizer;

it('follows the suite config pattern', function (): void {
    ConfigShape::assertFollowsSuitePattern('roster', dirname(__DIR__, 2).'/config/roster.php');
});

it('mounts the HTTP API by default, behind auth:api', function (): void {
    expect(config('roster.routes.enabled'))->toBeTrue()
        ->and(Route::has('roster.users.index'))->toBeTrue()
        ->and(Route::getRoutes()->getByName('roster.users.index')?->gatherMiddleware())->toContain('auth:api');
});

it('mounts the invitation lookup with the API, public and rate-limited', function (): void {
    $middleware = Route::getRoutes()->getByName('roster.invitations.lookup')?->gatherMiddleware();

    expect($middleware)->toBe(['api', 'throttle:roster-invitation-lookup'])
        ->and($middleware)->not->toContain('auth:api');
});

it('serves the web MCP endpoint by default, behind auth:api', function (): void {
    expect(config('roster.mcp.web.enabled'))->toBeTrue()
        ->and(app(Registrar::class)->getWebServer('mcp/roster'))->not->toBeNull()
        ->and(config('roster.mcp.web.middleware'))->toContain('auth:api');
});

it('turns CSV import and export on by default, with Roster\'s flows registered', function (): void {
    expect(config('roster.transfers.enabled'))->toBeTrue()
        ->and(app(Transfers::class)->available())->toBeTrue()
        ->and(app(FlowRegistry::class)->has(Transfers::IMPORT_FLOW))->toBeTrue()
        ->and(app(FlowRegistry::class)->has(Transfers::EXPORT_FLOW))->toBeTrue();
});

it('reads ROSTER_TRANSFERS_ENABLED as a boolean', function (string $env, bool $enabled): void {
    /** @var array{transfers: array{enabled: bool}} $config */
    $config = withEnvironmentVariable('ROSTER_TRANSFERS_ENABLED', $env, fn (): array => require dirname(__DIR__, 2).'/config/roster.php');

    expect($config['transfers']['enabled'])->toBe($enabled);
})->with([
    'false' => ['false', false],
    '0' => ['0', false],
    'true' => ['true', true],
]);

it('lists transfers.enabled first in the transfers section', function (): void {
    /** @var array{transfers: array<string, mixed>} $config */
    $config = require dirname(__DIR__, 2).'/config/roster.php';

    expect(array_key_first($config['transfers']))->toBe('enabled');
});

it('says in the transfers banner that Impex is required and the switch is on by default', function (): void {
    $source = (string) file_get_contents(dirname(__DIR__, 2).'/config/roster.php');
    $banner = preg_match("/\| CSV Import and Export\n(.*?)\*\/\s*'transfers' =>/s", $source, $match) === 1 ? $match[1] : '';

    expect($banner)->toContain('refactor-circus/impex')
        ->toContain('installed with Roster')
        ->toContain('ROSTER_TRANSFERS_ENABLED')
        ->toContain('On by default')
        ->not->toContain('optional');
});

it('turns the local MCP server on only when APP_ENV is local', function (string $env, bool $local): void {
    /** @var array{mcp: array{local: array{enabled: bool}}} $config */
    $config = withEnvironmentVariable('APP_ENV', $env, fn (): array => require dirname(__DIR__, 2).'/config/roster.php');

    expect($config['mcp']['local']['enabled'])->toBe($local);
})->with([
    'local' => ['local', true],
    'production' => ['production', false],
    'testing' => ['testing', false],
]);

it('starts the local MCP server only while roster.mcp.local.enabled is on', function (string $enabled, bool $local): void {
    withEnvironmentVariable('ROSTER_MCP_LOCAL_ENABLED', $enabled, function () use ($local): void {
        $this->refreshApplication();

        expect(config('roster.mcp.local.enabled'))->toBe($local)
            ->and(app(Registrar::class)->getLocalServer('roster') !== null)->toBe($local);
    });
})->with([
    'on' => ['true', true],
    'off' => ['false', false],
]);

it('checks permissions by default', function (): void {
    expect(config('roster.authorization'))->toBe(['enabled' => true])
        ->and(app(Authorizer::class)->enabled())->toBeTrue();
});

it('still reads a plain authorization bool from a config published before v2.1', function (bool $published): void {
    config()->set('roster.authorization', $published);

    expect(app(Authorizer::class)->enabled())->toBe($published);
})->with([true, false]);

it('registers the roster.active middleware alias', function (): void {
    expect(app('router')->getMiddleware())->toHaveKey('roster.active');
});

it('signs the API and the MCP endpoint in with Passport\'s auth:api guard', function (): void {
    expect(config('roster.routes.middleware'))->toBe(['api', 'auth:api', 'throttle:roster'])
        ->and(config('roster.mcp.web.middleware'))->toBe(['api', 'auth:api', 'throttle:roster']);
});

it('keeps the invitation lookup public and the invitation page on the session', function (): void {
    expect(config('roster.invitations.lookup_middleware'))->toBe(['api', 'throttle:roster-invitation-lookup'])
        ->and(config('roster.invitations.middleware'))->toBe(['web', 'auth']);
});
