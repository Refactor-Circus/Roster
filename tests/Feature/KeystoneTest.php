<?php

declare(strict_types=1);

use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\SearchTools;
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
    $this->getJson(route('roster.history.index'))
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

it('answers auditing() from Keen, through the class and the facade', function (): void {
    expect(app(Roster::class)->auditing())->toBeFalse()
        ->and(RosterFacade::auditing())->toBeFalse()
        ->and(app(Keen::class)->audits('roster'))->toBeFalse();

    config()->set('roster.audit.enabled', true);

    expect(app(Roster::class)->auditing())->toBeTrue()
        ->and(RosterFacade::auditing())->toBeTrue()
        ->and(app(Keen::class)->audits('roster'))->toBeTrue();
});
