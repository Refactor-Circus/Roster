<?php

declare(strict_types=1);

use RefactorCircus\Roster\Roster;

it('registers no history route while roster.keen.history.routes is off', function (): void {
    expect(app('router')->getRoutes()->getByName('roster.history.index'))->toBeNull()
        ->and(app('router')->getRoutes()->getByName('roster.users.index'))->not->toBeNull();
});

it('offers no history tool while roster.keen.history.mcp is off', function (): void {
    expect(app(Roster::class)->auditing())->toBeTrue()
        ->and(rosterCatalogToolNames('history'))->not->toContain('list-roster-history-tool');
});
