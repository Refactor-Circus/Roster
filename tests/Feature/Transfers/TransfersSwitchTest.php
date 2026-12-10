<?php

declare(strict_types=1);

use Illuminate\Events\Dispatcher;
use RefactorCircus\Impex\Domains\Flow\Services\FlowRegistry;
use RefactorCircus\Impex\Domains\Run\Events\RunFailed;
use RefactorCircus\Roster\Domains\Transfer\Actions\CancelTransferAction;
use RefactorCircus\Roster\Domains\Transfer\Actions\ConfirmImportAction;
use RefactorCircus\Roster\Domains\Transfer\Actions\ListTransfersAction;
use RefactorCircus\Roster\Domains\Transfer\Actions\StartExportAction;
use RefactorCircus\Roster\Domains\Transfer\Actions\StartImportAction;
use RefactorCircus\Roster\Domains\Transfer\Data\StartExportData;
use RefactorCircus\Roster\Domains\Transfer\Data\StartImportData;
use RefactorCircus\Roster\Domains\Transfer\Enums\TransferStatus;
use RefactorCircus\Roster\Domains\Transfer\Enums\TransferType;
use RefactorCircus\Roster\Domains\Transfer\Exceptions\TransfersUnavailableException;
use RefactorCircus\Roster\Domains\Transfer\Models\TransferModel;
use RefactorCircus\Roster\Domains\Transfer\Services\Transfers;
use RefactorCircus\Roster\Transfers\Flows\ExportFlow;
use RefactorCircus\Roster\Transfers\Flows\ImportFlow;

/**
 * An import of one user, started while CSV transfers are on, left awaiting
 * confirmation.
 */
function pendingUsersImport(): TransferModel
{
    return app(StartImportAction::class)->execute(new StartImportData(type: TransferType::ImportUsers, content: "email\nada@example.com"), user());
}

/**
 * The listeners registered for Impex's failed-run event, wildcards aside.
 *
 * @return array<int, mixed>
 */
function runFailedListeners(): array
{
    return app(Dispatcher::class)->getRawListeners()[RunFailed::class] ?? [];
}

it('is on by default, with the flows and the failed-run listener registered', function (): void {
    expect(app(Transfers::class)->available())->toBeTrue()
        ->and(app(FlowRegistry::class)->registered())->toMatchArray([
            Transfers::IMPORT_FLOW => ImportFlow::class,
            Transfers::EXPORT_FLOW => ExportFlow::class,
        ])
        ->and(runFailedListeners())->not->toBeEmpty();
});

it('answers roster.transfers.enabled, env strings included', function (mixed $value, bool $available): void {
    config()->set('roster.transfers.enabled', $value);

    expect(app(Transfers::class)->available())->toBe($available);
})->with([
    'false' => [false, false],
    '"false"' => ['false', false],
    '"0"' => ['0', false],
    'true' => [true, true],
    '"true"' => ['true', true],
    'unset' => [null, true],
]);

it('refuses to start an import while switched off, naming the flag', function (mixed $off): void {
    config()->set('roster.transfers.enabled', $off);

    app(StartImportAction::class)->execute(new StartImportData(type: TransferType::ImportUsers, content: "email\nada@example.com"), user());
})->with([false, 'false'])->throws(TransfersUnavailableException::class, 'roster.transfers.enabled');

it('refuses to start an export while switched off, naming the flag', function (mixed $off): void {
    config()->set('roster.transfers.enabled', $off);

    app(StartExportAction::class)->execute(new StartExportData(type: TransferType::ExportUsers), user());
})->with([false, 'false'])->throws(TransfersUnavailableException::class, 'roster.transfers.enabled');

it('refuses to confirm an import while switched off, naming the flag', function (mixed $off): void {
    $transfer = pendingUsersImport();

    config()->set('roster.transfers.enabled', $off);

    app(ConfirmImportAction::class)->execute($transfer, user());
})->with([false, 'false'])->throws(TransfersUnavailableException::class, 'roster.transfers.enabled');

it('refuses to cancel a transfer while switched off, naming the flag', function (mixed $off): void {
    $transfer = pendingUsersImport();

    config()->set('roster.transfers.enabled', $off);

    app(CancelTransferAction::class)->execute($transfer);
})->with([false, 'false'])->throws(TransfersUnavailableException::class, 'roster.transfers.enabled');

it('names the env variable and nothing to install', function (): void {
    expect(TransfersUnavailableException::make()->getMessage())
        ->toContain('roster.transfers.enabled')
        ->toContain('ROSTER_TRANSFERS_ENABLED')
        ->not->toContain('composer require');
});

it('still lists earlier transfers while switched off', function (mixed $off): void {
    $transfer = pendingUsersImport();

    config()->set('roster.transfers.enabled', $off);

    $listed = app(ListTransfersAction::class)->execute()->items();

    expect($listed)->toHaveCount(1)
        ->and($listed[0]->getKey())->toBe($transfer->getKey())
        ->and($listed[0]->status)->toBe(TransferStatus::AwaitingConfirmation);

    $this->actingAs(user())
        ->getJson(route('roster.transfers.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $transfer->getKey());
})->with([false, 'false']);

it('registers neither the flows nor the failed-run listener while switched off at boot', function (string $off): void {
    // Boot the application again as a host with the switch off in its .env.
    withEnvironmentVariable('ROSTER_TRANSFERS_ENABLED', $off, function (): void {
        $this->refreshApplication();
    });

    $flows = app(FlowRegistry::class);

    expect(config('roster.transfers.enabled'))->toBeFalse()
        ->and($flows->has(Transfers::IMPORT_FLOW))->toBeFalse()
        ->and($flows->has(Transfers::EXPORT_FLOW))->toBeFalse()
        ->and(runFailedListeners())->toBeEmpty();
})->with(['false', '0']);
