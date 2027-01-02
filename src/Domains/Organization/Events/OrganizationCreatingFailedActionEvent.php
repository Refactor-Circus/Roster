<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Organization\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\Organization\Data\CreateOrganizationData;
use Throwable;

/**
 * `CreateOrganizationAction` threw after it announced
 * `OrganizationCreatingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class OrganizationCreatingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public CreateOrganizationData $data,
    ) {}
}
