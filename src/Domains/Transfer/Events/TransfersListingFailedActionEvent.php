<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Transfer\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\Transfer\Data\ListTransfersData;
use Throwable;

/**
 * `ListTransfersAction` threw after it announced
 * `TransfersListingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class TransfersListingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ListTransfersData $filters,
    ) {}
}
