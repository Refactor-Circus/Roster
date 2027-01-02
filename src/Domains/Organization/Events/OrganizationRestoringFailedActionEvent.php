<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Organization\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\Organization\Models\OrganizationModel;
use Throwable;

/**
 * `RestoreOrganizationAction` threw after it announced
 * `OrganizationRestoringActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class OrganizationRestoringFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public OrganizationModel $organization,
    ) {}
}
