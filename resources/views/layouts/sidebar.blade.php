<aside class="app-sidebar" aria-label="Navigasi Utama">

    <div>
        {{-- BRAND SIDEBAR --}}
        <div class="brand-section">
            <a href="{{ auth()->check() ? route('ringkasan') : route('beranda') }}"
               class="brand-title">

                <img src="{{ asset('images/logo-bps.png') }}"
                     alt="Logo BPS Kota Palembang"
                     class="sidebar-logo">

                <span>KerjaVis Palembang</span>
            </a>

            <div class="brand-badge">
                @if(auth()->check())
                    {{ auth()->user()->isAdmin() ? __('messages.roles.admin') : __('messages.roles.pegawai') }}
                @else
                    {{ __('messages.roles.publik') }}
                @endif
            </div>
        </div>

        {{-- NAVIGASI --}}
        <nav>
            <ul class="nav-menu">

                @guest
                <li class="nav-item">
                    <a href="{{ route('beranda') }}"
                       class="nav-link {{ request()->routeIs('beranda') ? 'active' : '' }}">
                        <svg class="nav-icon" viewBox="0 0 24 24">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            <polyline points="9 22 9 12 15 12 15 22"/>
                        </svg>
                        <span>Beranda</span>
                    </a>
                </li>
                @endguest

                <li class="nav-item">
                    <a href="{{ route('ringkasan') }}"
                       class="nav-link {{ request()->routeIs('ringkasan*') ? 'active' : '' }}">
                        <svg class="nav-icon" viewBox="0 0 24 24">
                            <rect x="3" y="3" width="7" height="9" rx="1"/>
                            <rect x="14" y="3" width="7" height="5" rx="1"/>
                            <rect x="14" y="12" width="7" height="9" rx="1"/>
                            <rect x="3" y="16" width="7" height="5" rx="1"/>
                        </svg>
                        <span>{{ __('messages.menu.ringkasan') }}</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('tabel-statistik') }}"
                       class="nav-link {{ request()->routeIs('tabel-statistik*') ? 'active' : '' }}">
                        <svg class="nav-icon" viewBox="0 0 24 24">
                            <rect x="3" y="4" width="18" height="16" rx="2"/>
                            <path d="M3 10h18"/>
                            <path d="M10 4v16"/>
                        </svg>
                        <span>{{ __('messages.menu.tabel_statistik') }}</span>
                    </a>
                </li>

                @if(auth()->check() && auth()->user()->canImport())
                <li class="nav-item">
                    <a href="{{ route('impor-data') }}"
                       class="nav-link {{ request()->routeIs('impor-data*') ? 'active' : '' }}">
                        <svg class="nav-icon" viewBox="0 0 24 24">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="17 8 12 3 7 8"/>
                            <line x1="12" y1="3" x2="12" y2="15"/>
                        </svg>
                        <span>{{ __('messages.menu.impor_data') }}</span>
                    </a>
                </li>
                @endif

                @if(auth()->check() && auth()->user()->isAdmin())
                <li class="nav-item">
                    <a href="{{ route('pengguna') }}"
                       class="nav-link {{ request()->routeIs('pengguna*') ? 'active' : '' }}">
                        <svg class="nav-icon" viewBox="0 0 24 24">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                        <span>{{ __('messages.menu.kelola_pengguna') }}</span>
                    </a>
                </li>
                @endif

            </ul>
        </nav>
    </div>

    {{-- FOOTER SIDEBAR --}}
    <div class="sidebar-footer">

        @if(auth()->check())

            <div class="sidebar-user-pill">
                <div style="font-weight:600;color:var(--ink);font-size:.8rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                    {{ auth()->user()->name }}
                </div>

                <div style="font-size:.72rem;color:var(--mut);display:flex;justify-content:space-between;">
                    <span>{{ ucfirst(auth()->user()->peran) }}</span>
                    <span style="color:var(--ok);">Aktif</span>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm"
                        style="width:100%;justify-content:center;">
                    <svg class="nav-icon" style="width:.95rem;height:.95rem;"
                         viewBox="0 0 24 24">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>

        @else

            <div class="sidebar-user-pill">
                <span style="font-weight:500;font-size:.75rem;">
                    BPS Kota Palembang
                </span>
                <span style="font-size:.7rem;color:var(--mut);">
                    Sakernas 2022–2024
                </span>
            </div>

            <a href="{{ route('login') }}" class="btn btn-outline btn-sm"
               style="width:100%;justify-content:center;">
                <svg class="nav-icon" style="width:.95rem;height:.95rem;"
                     viewBox="0 0 24 24">
                    <rect x="3" y="11" width="18" height="11" rx="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <span>Login Karyawan</span>
            </a>

        @endif

        <div style="text-align:center;font-size:.7rem;color:var(--mut);">
            &copy; {{ date('Y') }} BPS Kota Palembang
        </div>

    </div>
</aside>

<style>
/* LOGO SIDEBAR */
.brand-title {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
}

.sidebar-logo {
    width: 42px;
    height: 42px;
    object-fit: contain;
    flex-shrink: 0;
}

/* BRAND */
.brand-section {
    padding-bottom: 18px;
}

.brand-title span {
    font-size: 1.2rem;
    font-weight: 700;
}

/* ICON */
.nav-icon {
    width: 1.2rem;
    height: 1.2rem;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
    flex-shrink: 0;
}

/* RESPONSIVE */
@media(max-width: 640px) {
    .sidebar-logo {
        width: 36px;
        height: 36px;
    }
}
</style>
