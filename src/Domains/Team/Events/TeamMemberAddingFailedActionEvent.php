<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Team\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\Team\Models\TeamModel;
use Throwable;

/**
 * `AddTeamMemberAction` threw after it announced
 * `TeamMemberAddingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class TeamMemberAddingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public TeamModel $team,
        public Model $user,
    ) {}
}
