<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Feature;
use RefactorCircus\Impex\Domains\Flow\Services\FlowRegistry;
use RefactorCircus\Keystone\Features\Features;
use RefactorCircus\Roster\Domains\Transfer\Actions\StartExportAction;
use RefactorCircus\Roster\Domains\Transfer\Data\StartExportData;
use RefactorCircus\Roster\Domains\Transfer\Enums\TransferType;
use RefactorCircus\Roster\Domains\Transfer\Exceptions\TransfersUnavailableException;
use RefactorCircus\Roster\Domains\Transfer\Services\Transfers;

it('defines a flag for each of its features', function (): void {
    expect(Feature::defined())->toContain('roster.api', 'roster.mcp', 'roster.history.api', 'roster.history.mcp', 'roster.cortex', 'roster.transfers');
});

it('offers the flows and starts transfers only while the flag is on', function (): void {
    Feature::for(null)->deactivate('roster.transfers');

    expect(app(FlowRegistry::class)->has(Transfers::IMPORT_FLOW))->toBeFalse()
        ->and(fn () => app(StartExportAction::class)->execute(new StartExportData(type: TransferType::ExportUsers), user()))
        ->toThrow(TransfersUnavailableException::class);

    Feature::for(null)->activate('roster.transfers');

    expect(app(FlowRegistry::class)->has(Transfers::IMPORT_FLOW))->toBeTrue()
        ->and(app(Transfers::class)->available())->toBeTrue();
});

it('offers transfers to the one user whose flag is on', function (): void {
    $user = user();
    Feature::for(null)->deactivate('roster.transfers');
    Feature::for($user)->activate('roster.transfers');

    expect(app(Transfers::class)->available())->toBeFalse();

    $this->actingAs($user);

    expect(app(Transfers::class)->available())->toBeTrue();
});

it('closes the public invitation lookup with the api', function (): void {
    $route = Route::getRoutes()->getByName('roster.invitations.lookup') ?? throw new RuntimeException('No lookup route.');

    expect($route->gatherMiddleware())->toContain(...app(Features::class)->middleware('roster.api'));
});
