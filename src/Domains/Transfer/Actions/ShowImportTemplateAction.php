<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Transfer\Actions;

use RefactorCircus\Roster\Domains\Transfer\Enums\TransferType;
use RefactorCircus\Roster\Domains\Transfer\Events\ImportTemplateShowingActionEvent;
use RefactorCircus\Roster\Domains\Transfer\Events\ImportTemplateShowingFailedActionEvent;
use RefactorCircus\Roster\Domains\Transfer\Events\ImportTemplateShownActionEvent;
use RefactorCircus\Roster\Domains\Transfer\Services\Transfers;
use Throwable;

final class ShowImportTemplateAction
{
    public function __construct(private readonly Transfers $transfers) {}

    /**
     * The CSV template for an import type, as text. Works without refactor-circus/impex,
     * so files can be prepared before imports are set up.
     */
    public function execute(TransferType $type): string
    {
        ImportTemplateShowingActionEvent::dispatch($type->value);

        try {
            $template = $this->transfers->template($type);
        } catch (Throwable $exception) {
            ImportTemplateShowingFailedActionEvent::dispatch($exception, $type->value);

            throw $exception;
        }

        ImportTemplateShownActionEvent::dispatch($type->value);

        return $template;
    }
}
