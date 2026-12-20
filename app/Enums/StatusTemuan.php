<?php

namespace App\Enums;

enum StatusTemuan: string
{
    case SELISIH = 'selisih';
    case PERLU_CEK = 'perlu_cek';
    case LOLOS = 'lolos';

    public function label(): string
    {
        return match ($this) {
            self::SELISIH => 'Selisih',
            self::PERLU_CEK => 'Perlu Cek',
            self::LOLOS => 'Lolos',
        };
    }
}
