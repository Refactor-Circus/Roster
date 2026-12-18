<?php

declare(strict_types=1);

use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Transport\FakeTransporter;
use RefactorCircus\Keen\Keen;
use RefactorCircus\Keystone\Packages\PackageRegistry;
use RefactorCircus\Roster\Facades\Roster as RosterFacade;
use RefactorCircus\Roster\Mcp\RosterServer;
use RefactorCircus\Roster\Roster;
use RefactorCircus\Roster\RosterServiceProvider;

/*
 * Roster on Keystone 3 and Keen 3. Keen is always booted here, with
 * `roster.audit.enabled` off (tests/TestCase.php): Keen serves Roster's
 * history route and adds `list-roster-history-tool` to RosterServer, and
 * Roster only decides who may read it.
 */

it('registers Roster with refactor-circus/keystone', function (): void {
    $package = app(PackageRegistry::class)->get('roster');

    expect($package->label)->toBe('Roster')
        ->and($package->server)->toBe(RosterServer::class)
        ->and($package->authorization)->toBeTrue()
        ->and(app(PackageRegistry::class)->for(RosterServiceProvider::class))->toBe($package);
});

it('decides who reads its history through Keen, from the provider\'s boot', function (): void {
    $source = (string) file_get_contents((string) (new ReflectionClass(RosterServiceProvider::class))->getFileName());

    expect(app(Keen::class)->decidesHistory('roster'))->toBeTrue()
        ->and($source)->toContain("authorizeHistory('roster'")
        ->and($source)->not->toMatch('/\)\s*->\s*authorizeHistory\(fn/');
});

it('answers the history route with 404 while roster.audit.enabled is false', function (): void {
    // Keen 4 refuses a guest before it looks at auditing.
    $this->actingAs(user())->getJson(route('roster.history.index'))
        ->assertNotFound()
        ->assertJsonPath('message', 'Auditing is turned off for this package.');
});

it('declares no history tool; Keen offers list-roster-history-tool only while Roster audits', function (): void {
    $declared = array_map(fn (string $class): string => app($class)->name(), RosterServer::TOOLS);

    expect(array_filter($declared, fn (string $name): bool => str_contains($name, 'history')))->toBe([])
        ->and(is_dir(dirname(__DIR__, 2).'/src/Mcp/Tools'))->toBeFalse()
        ->and(rosterCatalogToolNames('history'))->not->toContain('list-roster-history-tool');

    config()->set('roster.audit.enabled', true);

    expect(rosterCatalogToolNames('history'))->toContain('list-roster-history-tool');
});

it('offers the history tool only while roster.keen.history.mcp is the boolean true', function (mixed $flag): void {
    config()->set('roster.audit.enabled', true);
    config()->set('roster.keen.history.mcp', $flag);

    expect(rosterCatalogToolNames('history'))->not->toContain('list-roster-history-tool');
})->with([false, 'true', 1, null]);

it('adds the history tool once however often the context is built', function (): void {
    config()->set('roster.audit.enabled', true);
    $server = new RosterServer(new FakeTransporter);
    $server->createContext();
    $server->createContext();

    expect(rosterCatalogToolNames('history'))->toBe(['list-roster-history-tool']);
});

it('registers its history route inside its own API group', function (): void {
    $route = app('router')->getRoutes()->getByName('roster.history.index');

    expect($route?->uri())->toBe('roster/history')
        ->and($route?->gatherMiddleware())->toBe(app('router')->getRoutes()->getByName('roster.users.index')?->gatherMiddleware());
});

it('answers auditing() from Keen, through the class and the facade', function (): void {
    expect(app(Roster::class)->auditing())->toBeFalse()
        ->and(RosterFacade::auditing())->toBeFalse()
        ->and(app(Keen::class)->audits('roster'))->toBeFalse();

    config()->set('roster.audit.enabled', true);

    expect(app(Roster::class)->auditing())->toBeTrue()
        ->and(RosterFacade::auditing())->toBeTrue()
        ->and(app(Keen::class)->audits('roster'))->toBeTrue();
});
