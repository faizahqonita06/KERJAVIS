<?php

namespace App\Enums;

enum JenisStruktur: string
{
    case STATUS = 'status';
    case JAM = 'jam';
    case LAPANGAN = 'lapangan';

    public function label(): string
    {
        return match ($this) {
            self::STATUS => 'Status Pekerjaan',
            self::JAM => 'Jam Kerja',
            self::LAPANGAN => 'Lapangan Usaha',
        };
    }
}
