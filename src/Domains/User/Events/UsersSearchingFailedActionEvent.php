<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\User\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\User\Data\SearchUsersData;
use Throwable;

/**
 * `SearchUsersAction` threw after it announced `UsersSearchingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class UsersSearchingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public SearchUsersData $data,
    ) {}
}
