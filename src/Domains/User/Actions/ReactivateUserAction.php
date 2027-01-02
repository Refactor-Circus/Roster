<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\User\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Roster\Domains\User\Concerns\ChangesStatus;
use RefactorCircus\Roster\Domains\User\Events\UserReactivatedActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserReactivatingActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserReactivatingFailedActionEvent;
use RefactorCircus\Roster\Support\Statuses;
use Throwable;

final class ReactivateUserAction
{
    use ChangesStatus;

    /**
     * Return a suspended or deactivated user to active, clearing the reason.
     */
    public function execute(Model $user, ?Model $actor = null): Model
    {
        $this->guardTransition($user, Statuses::users()::active(), $actor);

        $announced = [$user];

        UserReactivatingActionEvent::dispatch(...$announced);

        try {
            DB::transaction(fn () => $this->changeStatus($user, Statuses::users()::active(), null));

            $user = $user->load('rosterProfile');
        } catch (Throwable $exception) {
            UserReactivatingFailedActionEvent::dispatch($exception, ...$announced);

            throw $exception;
        }

        UserReactivatedActionEvent::dispatch($user);

        return $user;
    }
}
