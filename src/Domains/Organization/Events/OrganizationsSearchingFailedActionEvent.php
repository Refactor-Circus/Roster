<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Organization\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\Organization\Data\SearchOrganizationsData;
use Throwable;

/**
 * `SearchOrganizationsAction` threw after it announced
 * `OrganizationsSearchingActionEvent`. Carries what that event does, plus
 * the exception, which still reaches the caller.
 */
final class OrganizationsSearchingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public SearchOrganizationsData $data,
    ) {}
}
