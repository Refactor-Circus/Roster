<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Organization\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\Organization\Data\SwitchContextData;
use Throwable;

/**
 * `SwitchContextAction` threw after it announced
 * `ContextSwitchingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ContextSwitchingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public Model $user,
        public SwitchContextData $data,
    ) {}
}
