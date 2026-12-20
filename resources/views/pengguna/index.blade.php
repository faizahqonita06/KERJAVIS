@extends('layouts.app')

@section('title', 'Kelola Pengguna — ' . config('app.name'))

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;" x-data="{
    modalTambah: false,
    modalEdit: false,
    editUser: null,
    openEdit(u) {
        this.editUser = u;
        this.modalEdit = true;
    }
}">

    <!-- Banner Data Contoh -->
    @if($hasSampleData)
    <div class="sample-data-banner" role="alert">
        <svg class="nav-icon" style="stroke: var(--wn); width: 1.25rem; height: 1.25rem;" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="12" r="10" />
            <line x1="12" y1="8" x2="12" y2="12" />
            <line x1="12" y1="16" x2="12.01" y2="16" />
        </svg>
        <span>
            <strong>Data contoh:</strong> akun administrator dan pegawai dibuat untuk pengujian peran dan perizinan menu.
        </span>
    </div>
    @endif

    <!-- Flash Messages -->
    @if(session('success'))
    <div style="background-color: var(--okb); border: 1px solid var(--ok); color: var(--ok); padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.875rem;">
        {{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div style="background-color: #fef2f2; border: 1px solid #f87171; color: #991b1b; padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.875rem;">
        {{ session('error') }}
    </div>
    @endif

    @if($errors->any())
    <div style="background-color: #fef2f2; border: 1px solid #f87171; color: #991b1b; padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.875rem;">
        {{ $errors->first() }}
    </div>
    @endif

    <!-- Page Header & Action -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.6rem; font-weight: 700; margin: 0 0 0.25rem 0; color: var(--ink);">
                Kelola Pengguna
            </h1>
            <p style="margin: 0; color: var(--mut); font-size: 0.9rem;">
                Manajemen akun Pegawai BPS dan Administrator SiKerja Palembang
            </p>
        </div>

        <button type="button" @click="modalTambah = true" class="btn btn-primary">
            <svg class="nav-icon" style="width: 1rem; height: 1rem;" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <span>Tambah Pengguna</span>
        </button>
    </div>

    <!-- Filter & Pencarian -->
    <div class="filter-card">
        <form method="GET" action="{{ route('pengguna') }}">
            <div style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
                <div class="filter-group" style="flex: 1; min-width: 220px;">
                    <label for="search-user" class="filter-label">Cari Pengguna</label>
                    <input type="text" name="q" id="search-user" value="{{ request('q') }}" class="filter-select" placeholder="Cari nama, email, atau username...">
                </div>

                <div class="filter-group" style="min-width: 160px;">
                    <label for="filter-peran" class="filter-label">Peran</label>
                    <select name="peran" id="filter-peran" class="filter-select">
                        <option value="">Semua Peran</option>
                        <option value="admin" {{ request('peran') === 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="pegawai" {{ request('peran') === 'pegawai' ? 'selected' : '' }}>Pegawai BPS</option>
                    </select>
                </div>

                <div style="display: flex; gap: 0.5rem;">
                    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                    <a href="{{ route('pengguna') }}" class="btn btn-secondary btn-sm">Reset</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Tabel Daftar Pengguna -->
    <div class="card">
        <div class="stat-table-wrapper">
            <table class="stat-table">
                <thead>
                    <tr>
                        <th>Nama Pengguna</th>
                        <th>Email / Username</th>
                        <th style="width: 130px;">Peran</th>
                        <th style="width: 110px;">Status</th>
                        <th style="width: 160px;">Login Terakhir</th>
                        <th style="width: 170px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                    <tr>
                        <td style="font-weight: 600; color: var(--ink);">
                            {{ $u->name }}
                            @if($u->id === auth()->id())
                                <span style="font-size: 0.7rem; color: var(--pri); font-weight: 500;">(Anda)</span>
                            @endif
                        </td>
                        <td style="color: var(--mut); font-size: 0.85rem;">
                            <div>{{ $u->email }}</div>
                            <div style="font-family: monospace; font-size: 0.78rem;">@<span>{{ $u->username }}</span></div>
                        </td>
                        <td>
                            <span class="badge-status {{ $u->peran === 'admin' ? 'selisih' : 'lolos' }}" style="font-size: 0.72rem;">
                                {{ $u->peran === 'admin' ? 'Admin' : 'Pegawai BPS' }}
                            </span>
                        </td>
                        <td>
                            <span class="badge-status {{ $u->status_aktif ? 'lolos' : 'selisih' }}" style="font-size: 0.72rem;">
                                {{ $u->status_aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td style="font-size: 0.8rem; color: var(--mut);">
                            {{ $u->last_login_at ? $u->last_login_at->format('d/m/Y H:i') : 'Belum pernah' }}
                        </td>
                        <td style="text-align: center;">
                            <div style="display: inline-flex; gap: 0.35rem;">
                                <button type="button" @click="openEdit({{ json_encode($u) }})" class="btn btn-outline btn-sm">
                                    <span>Edit</span>
                                </button>

                                @if($u->id !== auth()->id())
                                <form method="POST" action="{{ route('pengguna.toggle-status', $u) }}" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-secondary btn-sm" title="{{ $u->status_aktif ? 'Nonaktifkan akun' : 'Aktifkan akun' }}">
                                        <span>{{ $u->status_aktif ? 'Nonaktif' : 'Aktifkan' }}</span>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 2rem; color: var(--mut);">
                            Tidak ada data pengguna ditemukan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
        <div style="margin-top: 1rem;">
            {{ $users->links() }}
        </div>
        @endif
    </div>

    <!-- Modal Tambah Pengguna -->
    <div x-show="modalTambah" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 100; display: flex; align-items: center; justify-content: center; padding: 1rem;" role="dialog" aria-modal="true">
        <div class="card" style="max-width: 480px; width: 100%; box-shadow: 0 10px 25px rgba(0,0,0,0.2);" @click.away="modalTambah = false">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--line);">
                <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: var(--ink);">
                    Tambah Pengguna Baru
                </h3>
                <button type="button" @click="modalTambah = false" style="background: transparent; border: none; font-size: 1.25rem; cursor: pointer; color: var(--mut);">&times;</button>
            </div>

            <form method="POST" action="{{ route('pengguna.store') }}">
                @csrf
                <div style="display: flex; flex-direction: column; gap: 0.85rem; margin-bottom: 1.25rem;">
                    <div class="filter-group">
                        <label class="filter-label" for="add-name">Nama Lengkap</label>
                        <input type="text" name="name" id="add-name" class="filter-select" placeholder="misal: Siti Nurhaliza" required>
                    </div>

                    <div class="filter-group">
                        <label class="filter-label" for="add-email">Alamat Email</label>
                        <input type="email" name="email" id="add-email" class="filter-select" placeholder="siti@sikerja.palembang.go.id" required>
                    </div>

                    <div class="filter-group">
                        <label class="filter-label" for="add-username">Username</label>
                        <input type="text" name="username" id="add-username" class="filter-select" placeholder="siti_bps" required>
                    </div>

                    <div class="filter-group">
                        <label class="filter-label" for="add-peran">Peran Pengguna</label>
                        <select name="peran" id="add-peran" class="filter-select" required>
                            <option value="pegawai">Pegawai BPS (Edit Sorotan & Impor Data)</option>
                            <option value="admin">Administrator (Akses Penuh)</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label class="filter-label" for="add-password">Kata Sandi Awal</label>
                        <input type="password" name="password" id="add-password" class="filter-select" placeholder="Minimal 6 karakter" required>
                    </div>

                    <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: var(--ink);">
                        <input type="checkbox" name="status_aktif" id="add-status" value="1" checked style="accent-color: var(--pri);">
                        <label for="add-status">Status Akun Langsung Aktif</label>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                    <button type="button" @click="modalTambah = false" class="btn btn-secondary btn-sm">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Pengguna</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Pengguna -->
    <div x-show="modalEdit" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 100; display: flex; align-items: center; justify-content: center; padding: 1rem;" role="dialog" aria-modal="true">
        <div class="card" style="max-width: 480px; width: 100%; box-shadow: 0 10px 25px rgba(0,0,0,0.2);" @click.away="modalEdit = false">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--line);">
                <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: var(--ink);">
                    Perbarui Data Pengguna
                </h3>
                <button type="button" @click="modalEdit = false" style="background: transparent; border: none; font-size: 1.25rem; cursor: pointer; color: var(--mut);">&times;</button>
            </div>

            <template x-if="editUser">
                <form :action="'/pengguna/' + editUser.id" method="POST">
                    @csrf
                    @method('PUT')
                    <div style="display: flex; flex-direction: column; gap: 0.85rem; margin-bottom: 1.25rem;">
                        <div class="filter-group">
                            <label class="filter-label" for="edit-name">Nama Lengkap</label>
                            <input type="text" name="name" id="edit-name" class="filter-select" x-model="editUser.name" required>
                        </div>

                        <div class="filter-group">
                            <label class="filter-label" for="edit-email">Alamat Email</label>
                            <input type="email" name="email" id="edit-email" class="filter-select" x-model="editUser.email" required>
                        </div>

                        <div class="filter-group">
                            <label class="filter-label" for="edit-username">Username</label>
                            <input type="text" name="username" id="edit-username" class="filter-select" x-model="editUser.username" required>
                        </div>

                        <div class="filter-group">
                            <label class="filter-label" for="edit-peran">Peran</label>
                            <select name="peran" id="edit-peran" class="filter-select" x-model="editUser.peran" required>
                                <option value="pegawai">Pegawai BPS</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label class="filter-label" for="edit-password">Ganti Kata Sandi (Kosongkan bila tidak diubah)</label>
                            <input type="password" name="password" id="edit-password" class="filter-select" placeholder="••••••••">
                        </div>

                        <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: var(--ink);">
                            <input type="checkbox" name="status_aktif" id="edit-status" value="1" :checked="editUser.status_aktif" style="accent-color: var(--pri);">
                            <label for="edit-status">Status Akun Aktif</label>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                        <button type="button" @click="modalEdit = false" class="btn btn-secondary btn-sm">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
                    </div>
                </form>
            </template>
        </div>
    </div>

</div>
@endsection
