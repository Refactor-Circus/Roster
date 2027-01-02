<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Impersonation\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\Impersonation\Data\StopImpersonationData;
use RefactorCircus\Roster\Domains\Impersonation\Models\ImpersonationModel;
use Throwable;

/**
 * `StopImpersonationAction` threw after it announced
 * `ImpersonationStoppingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ImpersonationStoppingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ImpersonationModel $impersonation,
        public StopImpersonationData $data,
    ) {}
}
