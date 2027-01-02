<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Transfer\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keen\Contracts\UnauditedActionEvent;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\Transfer\Models\TransferModel;
use Throwable;

/**
 * `ApplyImportRow` threw after it announced `ImportRowApplyingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class ImportRowApplyingFailedActionEvent implements ActionFailedEvent, UnauditedActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public TransferModel $transfer,
        public int $line,
        /** @var array<string, string> */
        public array $values,
    ) {}
}
