<?php

namespace App\Enums;

enum Peran: string
{
    case PUBLIK = 'publik';
    case PEGAWAI = 'pegawai';
    case ADMIN = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::PUBLIK => 'Publik',
            self::PEGAWAI => 'Pegawai BPS',
            self::ADMIN => 'Admin',
        };
    }
}
