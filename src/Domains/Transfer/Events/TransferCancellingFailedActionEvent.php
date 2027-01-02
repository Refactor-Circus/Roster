<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Transfer\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\Transfer\Models\TransferModel;
use Throwable;

/**
 * `CancelTransferAction` threw after it announced
 * `TransferCancellingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class TransferCancellingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public TransferModel $transfer,
    ) {}
}
