<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Organization\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `SyncOrganizationsAction` threw after it announced
 * `OrganizationsSyncingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class OrganizationsSyncingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public int $count,
    ) {}
}
