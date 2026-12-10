<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Domains\Transfer\Exceptions;

use RuntimeException;

final class TransfersUnavailableException extends RuntimeException
{
    public static function make(): self
    {
        return new self('CSV import and export are switched off: set roster.transfers.enabled (ROSTER_TRANSFERS_ENABLED) to true to start, confirm or cancel transfers.');
    }
}
