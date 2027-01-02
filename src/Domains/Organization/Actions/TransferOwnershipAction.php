<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Organization\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Keystone\Authorization\Contracts\Permissions;
use RefactorCircus\Roster\Domains\Organization\Data\TransferOwnershipData;
use RefactorCircus\Roster\Domains\Organization\Events\OwnershipTransferredActionEvent;
use RefactorCircus\Roster\Domains\Organization\Events\OwnershipTransferringActionEvent;
use RefactorCircus\Roster\Domains\Organization\Events\OwnershipTransferringFailedActionEvent;
use RefactorCircus\Roster\Domains\Organization\Models\OrganizationModel;
use RefactorCircus\Roster\Support\Users;
use Throwable;

final class TransferOwnershipAction
{
    public function __construct(private readonly Users $users) {}

    /**
     * Hand an organization to another of its members.
     */
    public function execute(OrganizationModel $organization, TransferOwnershipData $data): OrganizationModel
    {
        $user = $this->users->findOrFail($data->user);

        $this->guard($organization, $user);

        $previous = $organization->owner;

        $announced = [$organization, $user];

        OwnershipTransferringActionEvent::dispatch(...$announced);

        try {
            DB::transaction(fn () => $organization->update(['owner_id' => $user->getKey()]));

            // The owner rule moved with the organization: both users' access changed.
            foreach ([$previous, $user] as $changed) {
                if ($changed instanceof Authenticatable) {
                    app(Permissions::class)->forget($changed);
                }
            }

            $organization = $organization->refresh()->load(['domains', 'links'])->loadCount(['memberships', 'teams']);
        } catch (Throwable $exception) {
            OwnershipTransferringFailedActionEvent::dispatch($exception, ...$announced);

            throw $exception;
        }

        OwnershipTransferredActionEvent::dispatch($organization, $user);

        return $organization;
    }

    private function guard(OrganizationModel $organization, Model $user): void
    {
        if ($organization->personal) {
            throw ValidationException::withMessages(['organization' => __('roster::roster.cannot_transfer_personal')]);
        }

        if ($organization->isOwnedBy($user)) {
            throw ValidationException::withMessages(['user' => __('roster::roster.already_owner')]);
        }

        if ($organization->membershipFor($user) === null) {
            throw ValidationException::withMessages(['user' => __('roster::roster.not_a_member')]);
        }
    }
}
