<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\User\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Roster\Domains\User\Concerns\ChangesStatus;
use RefactorCircus\Roster\Domains\User\Data\SuspendUserData;
use RefactorCircus\Roster\Domains\User\Events\UserSuspendedActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserSuspendingActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserSuspendingFailedActionEvent;
use RefactorCircus\Roster\Support\Statuses;
use Throwable;

final class SuspendUserAction
{
    use ChangesStatus;

    /**
     * Suspend a user: a temporary block, lifted by reactivating.
     */
    public function execute(Model $user, SuspendUserData $data = new SuspendUserData, ?Model $actor = null): Model
    {
        $this->guardTransition($user, Statuses::users()::suspended(), $actor);

        $reason = $data->reason;

        $announced = [$user, $reason];

        UserSuspendingActionEvent::dispatch(...$announced);

        try {
            DB::transaction(fn () => $this->changeStatus($user, Statuses::users()::suspended(), $reason));

            $user = $user->load('rosterProfile');
        } catch (Throwable $exception) {
            UserSuspendingFailedActionEvent::dispatch($exception, ...$announced);

            throw $exception;
        }

        UserSuspendedActionEvent::dispatch($user, $reason);

        return $user;
    }
}
