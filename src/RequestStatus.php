<?php

namespace Webrek\Arco;

/**
 * The lifecycle of an ARCO request: received → in progress → completed/rejected.
 */
enum RequestStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Rejected = 'rejected';

    public function isOpen(): bool
    {
        return $this === self::Pending || $this === self::InProgress;
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Recibida',
            self::InProgress => 'En trámite',
            self::Completed => 'Atendida',
            self::Rejected => 'Improcedente',
        };
    }
}
