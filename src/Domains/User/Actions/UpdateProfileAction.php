<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\User\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Roster\Domains\User\Concerns\ProfileRules;
use RefactorCircus\Roster\Domains\User\Data\UpdateProfileData;
use RefactorCircus\Roster\Domains\User\Events\ProfileUpdatedActionEvent;
use RefactorCircus\Roster\Domains\User\Events\ProfileUpdatingActionEvent;
use RefactorCircus\Roster\Domains\User\Events\ProfileUpdatingFailedActionEvent;
use RefactorCircus\Roster\Support\Users;
use Throwable;

final class UpdateProfileAction
{
    use ProfileRules;

    public function __construct(private readonly Users $users) {}

    public function execute(Model $user, UpdateProfileData $data): Model
    {
        $announced = [$user, $data];

        ProfileUpdatingActionEvent::dispatch(...$announced);

        try {
            DB::transaction(function () use ($user, $data): void {
                $this->users->profile($user)->update(self::profileAttributes($data));
            });

            $user = $user->load('rosterProfile');
        } catch (Throwable $exception) {
            ProfileUpdatingFailedActionEvent::dispatch($exception, ...$announced);

            throw $exception;
        }

        ProfileUpdatedActionEvent::dispatch($user);

        return $user;
    }
}
