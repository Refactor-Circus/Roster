<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;
use RefactorCircus\Roster\Domains\Team\Actions\DeleteTeamAction;
use RefactorCircus\Roster\Domains\Team\Events\TeamDeletingFailedActionEvent;
use RefactorCircus\Roster\Domains\Team\Models\TeamModel;

it('fires a failed event when an action throws, and lets the exception through', function (): void {
    $subject = (new TeamModel)->forceFill(['id' => 1]);
    $subject->exists = true;
    $gone = new RuntimeException('The database is gone.');
    $failed = [];
    $finished = [];
    $down = false;

    Event::listen(TeamDeletingFailedActionEvent::class, function (TeamDeletingFailedActionEvent $event) use (&$failed): void {
        $failed[] = $event;
    });
    Event::listen(ActionFinishedEvent::class, function (ActionFinishedEvent $event) use (&$finished): void {
        $finished[] = $event::class;
    });
    // Last in line, so listeners of the starting event still reach the database.
    Event::listen(ActionStartingEvent::class, function () use (&$down): void {
        $down = true;
    });
    DB::connection()->beforeExecuting(function () use (&$down, $gone): void {
        if ($down) {
            throw $gone;
        }
    });

    expect(fn (): mixed => app(DeleteTeamAction::class)->execute($subject))->toThrow($gone);
    $down = false;

    expect($failed)->toHaveCount(1)
        ->and($failed[0]->exception)->toBe($gone)
        ->and($failed[0]->team)->toBe($subject)
        ->and($finished)->toBe([]);
});
