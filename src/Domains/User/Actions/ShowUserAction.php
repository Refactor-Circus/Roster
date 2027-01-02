<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\User\Actions;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Roster\Domains\User\Events\UserShowingActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserShowingFailedActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserShownActionEvent;
use Throwable;

final class ShowUserAction
{
    public function execute(Model $user): Model
    {
        UserShowingActionEvent::dispatch($user);

        try {
            $user->loadMissing('rosterProfile');
        } catch (Throwable $exception) {
            UserShowingFailedActionEvent::dispatch($exception, $user);

            throw $exception;
        }

        UserShownActionEvent::dispatch($user);

        return $user;
    }
}
