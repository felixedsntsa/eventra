<?php

namespace App\Enums;

enum CheckInMethod: string
{
    case Qr = 'qr';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Qr => 'QR scan',
            self::Manual => 'Manual entry',
        };
    }
}
