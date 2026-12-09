<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Laravel\Passport\Passport;

it('puts the API behind Passport\'s auth:api guard', function (): void {
    expect(Route::getRoutes()->getByName('roster.users.index')?->gatherMiddleware())
        ->toBe(['api', 'auth:api', 'throttle:roster']);
});

it('answers a guest 401', function (): void {
    $this->getJson(route('roster.stats.users'))->assertUnauthorized();
});

it('answers a user signed in only to the session 401', function (): void {
    $admin = user();
    grant($admin, 'super-admin');

    $this->actingAs($admin, 'web')->getJson(route('roster.stats.users'))->assertUnauthorized();
});

it('lets a user signed in with a Passport token through', function (): void {
    $admin = user();
    grant($admin, 'super-admin');

    Passport::actingAs($admin);

    $this->getJson(route('roster.stats.users'))->assertOk()->assertJsonPath('data.total', 1);
});

it('lets a user signed in to the api guard through', function (): void {
    $admin = user();
    grant($admin, 'super-admin');

    $this->actingAs($admin, 'api')->getJson(route('roster.stats.users'))->assertOk();
});

it('keeps the invitation lookup public', function (): void {
    expect(Route::getRoutes()->getByName('roster.invitations.lookup')?->gatherMiddleware())
        ->toBe(['api', 'throttle:roster-invitation-lookup']);
});
