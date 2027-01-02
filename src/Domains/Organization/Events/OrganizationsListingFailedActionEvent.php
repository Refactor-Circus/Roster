<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Organization\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\Organization\Data\ListOrganizationsData;
use Throwable;

/**
 * `ListOrganizationsAction` threw after it announced
 * `OrganizationsListingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class OrganizationsListingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ListOrganizationsData $filters,
    ) {}
}
