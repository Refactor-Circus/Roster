<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Transfers\Flows\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Roster\Domains\Transfer\Enums\TransferStatus;
use RefactorCircus\Roster\Domains\Transfer\Events\TransferFinishedActionEvent;
use RefactorCircus\Roster\Domains\Transfer\Events\TransferFinishingActionEvent;
use RefactorCircus\Roster\Domains\Transfer\Events\TransferFinishingFailedActionEvent;
use RefactorCircus\Roster\Domains\Transfer\Models\TransferModel;
use Throwable;

final class FinishExport
{
    /**
     * @return array<string, mixed>
     */
    public function execute(string $transfer, int $rows): array
    {
        $model = TransferModel::query()->findOrFail($transfer);
        TransferFinishingActionEvent::dispatch($model);

        try {
            DB::transaction(fn (): bool => $model->update(['status' => TransferStatus::Completed, 'row_count' => $rows, 'finished_at' => now()]));
        } catch (Throwable $exception) {
            TransferFinishingFailedActionEvent::dispatch($exception, $model);

            throw $exception;
        }

        TransferFinishedActionEvent::dispatch($model->refresh());

        return ['status' => 'completed', 'rows' => $rows];
    }
}
