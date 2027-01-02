<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Impersonation\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\Impersonation\Data\StartImpersonationData;
use Throwable;

/**
 * `StartImpersonationAction` threw after it announced
 * `ImpersonationStartingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ImpersonationStartingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public Model $user,
        public StartImpersonationData $data,
    ) {}
}
