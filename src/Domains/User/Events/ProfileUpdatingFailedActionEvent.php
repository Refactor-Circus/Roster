<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\User\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\User\Data\UpdateProfileData;
use Throwable;

/**
 * `UpdateProfileAction` threw after it announced
 * `ProfileUpdatingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ProfileUpdatingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public Model $user,
        public UpdateProfileData $data,
    ) {}
}
