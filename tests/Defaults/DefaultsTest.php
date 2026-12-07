<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Server\Registrar;
use RefactorCircus\Keystone\Testing\ConfigShape;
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

/**
 * Run `$callback` with an environment variable set in every place Laravel's
 * `env()` reads it, then put it back.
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
