<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\User\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Roster\Domains\Organization\Models\OrganizationModel;
use RefactorCircus\Roster\Domains\User\Events\UserRestoredActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserRestoringActionEvent;
use RefactorCircus\Roster\Domains\User\Events\UserRestoringFailedActionEvent;
use RefactorCircus\Roster\Support\Users;
use Throwable;

final class RestoreUserAction
{
    public function __construct(private readonly Users $users) {}

    /**
     * Bring back a deleted user, with the profile, memberships and roles they
     * kept while deleted.
     */
    public function execute(Model $user): Model
    {
        if (! $this->users->trashed($user)) {
            throw ValidationException::withMessages(['user' => __('roster::roster.not_deleted')]);
        }

        $announced = [$user];

        UserRestoringActionEvent::dispatch(...$announced);

        try {
            DB::transaction(function () use ($user): void {
                if (method_exists($user, 'restore')) {
                    $user->restore();
                }

                // Their personal organization comes back with them.
                OrganizationModel::onlyTrashed()->where('owner_id', $user->getKey())->where('personal', true)->get()->each(fn (OrganizationModel $organization): bool => $organization->restore());
            });

            $user = $user->load('rosterProfile');
        } catch (Throwable $exception) {
            UserRestoringFailedActionEvent::dispatch($exception, ...$announced);

            throw $exception;
        }

        UserRestoredActionEvent::dispatch($user);

        return $user;
    }
}
