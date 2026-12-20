<?php

namespace App\Policies;

use App\Models\User;

class CatatanSorotanPolicy
{
    /**
     * Tentukan apakah pengguna dapat mengedit/membuat catatan sorotan.
     */
    public function update(User $user): bool
    {
        return $user->status_aktif && ($user->peran === 'pegawai' || $user->peran === 'admin');
    }

    /**
     * Tentukan apakah pengguna dapat mereset catatan sorotan ke draf otomatis.
     */
    public function reset(User $user): bool
    {
        return $user->status_aktif && ($user->peran === 'pegawai' || $user->peran === 'admin');
    }
}
