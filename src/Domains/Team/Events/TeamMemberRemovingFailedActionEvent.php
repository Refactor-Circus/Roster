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
 * `RemoveTeamMemberAction` threw after it announced
 * `TeamMemberRemovingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class TeamMemberRemovingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public TeamModel $team,
        public Model $user,
    ) {}
}
