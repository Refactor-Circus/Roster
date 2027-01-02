<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Transfer\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\Transfer\Models\TransferModel;
use Throwable;

/**
 * `ConfirmImportAction` threw after it announced
 * `TransferConfirmingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class TransferConfirmingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public TransferModel $transfer,
    ) {}
}
