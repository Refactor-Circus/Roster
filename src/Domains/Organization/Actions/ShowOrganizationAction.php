<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Organization\Actions;

use RefactorCircus\Roster\Domains\Organization\Events\OrganizationShowingActionEvent;
use RefactorCircus\Roster\Domains\Organization\Events\OrganizationShowingFailedActionEvent;
use RefactorCircus\Roster\Domains\Organization\Events\OrganizationShownActionEvent;
use RefactorCircus\Roster\Domains\Organization\Models\OrganizationModel;
use Throwable;

final class ShowOrganizationAction
{
    public function execute(OrganizationModel $organization): OrganizationModel
    {
        OrganizationShowingActionEvent::dispatch($organization);

        try {
            $organization->load(['domains', 'links', 'owner'])->loadCount(['memberships', 'teams']);
        } catch (Throwable $exception) {
            OrganizationShowingFailedActionEvent::dispatch($exception, $organization);

            throw $exception;
        }

        OrganizationShownActionEvent::dispatch($organization);

        return $organization;
    }
}
