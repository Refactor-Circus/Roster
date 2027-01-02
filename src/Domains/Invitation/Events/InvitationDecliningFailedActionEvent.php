<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Invitation\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\Invitation\Models\InvitationModel;
use Throwable;

/**
 * `DeclineInvitationAction` threw after it announced
 * `InvitationDecliningActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class InvitationDecliningFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public InvitationModel $invitation,
        public Model $user,
    ) {}
}
