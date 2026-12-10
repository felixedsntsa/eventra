<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Valid = 'valid';
    case CheckedIn = 'checked_in';
    case Revoked = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::Valid => 'Valid',
            self::CheckedIn => 'Checked in',
            self::Revoked => 'Revoked',
        };
    }
}
