<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Transfer\Actions;

use RefactorCircus\Roster\Domains\Transfer\Events\TransferShowingActionEvent;
use RefactorCircus\Roster\Domains\Transfer\Events\TransferShowingFailedActionEvent;
use RefactorCircus\Roster\Domains\Transfer\Events\TransferShownActionEvent;
use RefactorCircus\Roster\Domains\Transfer\Models\TransferModel;
use Throwable;

final class ShowTransferAction
{
    public function execute(TransferModel $transfer): TransferModel
    {
        TransferShowingActionEvent::dispatch($transfer);

        try {
            $transfer->loadMissing(['organization', 'requester']);
        } catch (Throwable $exception) {
            TransferShowingFailedActionEvent::dispatch($exception, $transfer);

            throw $exception;
        }

        TransferShownActionEvent::dispatch($transfer);

        return $transfer;
    }
}
