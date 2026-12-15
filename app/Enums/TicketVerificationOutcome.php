<?php

namespace App\Enums;

enum TicketVerificationOutcome: string
{
    case Valid = 'valid';
    case AlreadyCheckedIn = 'already_checked_in';
    case Invalid = 'invalid';
    case Revoked = 'revoked';
    case WrongEvent = 'wrong_event';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Valid => 'Valid ticket',
            self::AlreadyCheckedIn => 'Already checked in',
            self::Invalid => 'Invalid ticket',
            self::Revoked => 'Ticket revoked',
            self::WrongEvent => 'Ticket belongs to a different event',
            self::Cancelled => 'Registration cancelled',
        };
    }
}
