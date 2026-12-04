<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

it('keeps the HTTP API off until enabled', function (): void {
    expect(config('roster.routes.enabled'))->toBeFalse()
        ->and(Route::has('roster.users.index'))->toBeFalse();
});

it('keeps both MCP transports off until enabled', function (): void {
    expect(config('roster.mcp.web.enabled'))->toBeFalse()
        ->and(config('roster.mcp.local.enabled'))->toBeFalse();
});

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
