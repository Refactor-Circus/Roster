<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Impersonation\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Roster\Domains\Impersonation\Data\EnterImpersonationData;
use RefactorCircus\Roster\Domains\Impersonation\Events\ImpersonationEnteredActionEvent;
use RefactorCircus\Roster\Domains\Impersonation\Events\ImpersonationEnteringActionEvent;
use RefactorCircus\Roster\Domains\Impersonation\Events\ImpersonationEnteringFailedActionEvent;
use RefactorCircus\Roster\Domains\Impersonation\Models\ImpersonationModel;
use RefactorCircus\Roster\Support\Users;
use Throwable;

final class EnterImpersonationAction
{
    public function __construct(private readonly Users $users) {}

    /**
     * Use a one-time link: only once, before it expires, by the impersonator
     * who asked for it, while the user is still active. Starts the clock.
     */
    public function execute(EnterImpersonationData $data, Model $actor): ImpersonationModel
    {
        $impersonation = ImpersonationModel::query()->where('token_hash', hash('sha256', $data->token))->first();

        if ($impersonation === null || $impersonation->started_at !== null || $impersonation->ended_at !== null || $impersonation->link_expires_at->isPast()) {
            throw ValidationException::withMessages(['token' => __('roster::roster.impersonation_link_invalid')]);
        }

        if ((string) $impersonation->impersonator_id !== (string) $actor->getKey()) {
            throw ValidationException::withMessages(['token' => __('roster::roster.impersonation_link_wrong_user')]);
        }

        $user = $impersonation->user;

        if (! $user instanceof Model || ! $this->users->status($user)->allowsAccess()) {
            throw ValidationException::withMessages(['token' => __('roster::roster.impersonate_inactive')]);
        }

        ImpersonationEnteringActionEvent::dispatch($impersonation);

        try {
            DB::transaction(fn () => $impersonation->update([
                'token_hash' => null,
                'started_at' => now(),
                'expires_at' => now()->addMinutes((int) config('roster.impersonation.ttl_minutes', 30)),
            ]));
        } catch (Throwable $exception) {
            ImpersonationEnteringFailedActionEvent::dispatch($exception, $impersonation);

            throw $exception;
        }

        ImpersonationEnteredActionEvent::dispatch($impersonation);

        return $impersonation;
    }
}
