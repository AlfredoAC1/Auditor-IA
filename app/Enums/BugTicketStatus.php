<?php

declare(strict_types=1);

namespace App\Enums;

enum BugTicketStatus: string
{
    case New = 'new';
    case Resolved = 'resolved';

    /**
     * Get human-readable label in Spanish.
     */
    public function label(): string
    {
        return match ($this) {
            self::New => 'Nuevo',
            self::Resolved => 'Resuelto',
        };
    }

    /**
     * Get styling badge classes for the editorial legal theme.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::New => 'bg-risk-soft text-risk border border-risk/25',
            self::Resolved => 'bg-compliance-soft text-compliance border border-compliance/20',
        };
    }
}
