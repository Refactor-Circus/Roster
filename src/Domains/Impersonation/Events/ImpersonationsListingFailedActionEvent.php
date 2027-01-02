<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Impersonation\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\Impersonation\Data\ListImpersonationsData;
use Throwable;

/**
 * `ListImpersonationsAction` threw after it announced
 * `ImpersonationsListingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ImpersonationsListingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ListImpersonationsData $filters,
    ) {}
}
