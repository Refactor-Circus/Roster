<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Team\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\Organization\Models\OrganizationModel;
use RefactorCircus\Roster\Domains\Team\Data\CreateTeamData;
use Throwable;

/**
 * `CreateTeamAction` threw after it announced `TeamCreatingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class TeamCreatingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public OrganizationModel $organization,
        public CreateTeamData $data,
    ) {}
}
