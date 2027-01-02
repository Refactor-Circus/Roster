<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\User\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Roster\Domains\User\Concerns\ChangesStatus;
use RefactorCircus\Roster\Domains\User\Events\UserApprovedActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserApprovingActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserApprovingFailedActionEvent;
use RefactorCircus\Roster\Domains\User\Services\Approvals;
use RefactorCircus\Roster\Support\Statuses;
use Throwable;

final class ApproveUserAction
{
    use ChangesStatus;

    /**
     * Accept an account that is waiting for approval: it becomes active.
     */
    public function execute(Model $user, ?Model $actor = null): Model
    {
        $this->guardPending($user, $actor);

        $announced = [$user];

        UserApprovingActionEvent::dispatch(...$announced);

        try {
            DB::transaction(fn () => $this->changeStatus($user, Statuses::users()::active(), null));

            $user = $user->load('rosterProfile');
        } catch (Throwable $exception) {
            UserApprovingFailedActionEvent::dispatch($exception, ...$announced);

            throw $exception;
        }

        UserApprovedActionEvent::dispatch($user);

        app(Approvals::class)->approved($user);

        return $user;
    }
}
