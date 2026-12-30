@php
    $isAdminPanel = auth()->user()?->role?->isAdminPanelRole() ?? false;
    $navigationGroups = [
        [
            'label' => 'Master GAPEKA',
            'icon' => 'fas fa-database',
            'visible' => true,
            'items' => [
                ['route' => 'master.daop-lintas', 'label' => 'Master Daop & Lintas', 'icon' => 'fas fa-route', 'active' => request()->routeIs('master.daop-lintas', 'master.daop.*', 'master.lintas.*')],
                ['route' => 'master.stasiun', 'label' => 'Master Stasiun', 'icon' => 'fas fa-building', 'active' => request()->routeIs('master.stasiun', 'master.stasiun.*')],
                ['route' => 'master.gapeka', 'label' => 'Master KA & Jadwal GAPEKA', 'icon' => 'fas fa-train', 'active' => request()->routeIs('master.gapeka', 'master.gapeka.show')],
                ['route' => 'master.gapeka-import', 'label' => 'Import GAPEKA DJKA', 'icon' => 'fas fa-file-import', 'active' => request()->routeIs('master.gapeka-import', 'master.gapeka-import.*')],
            ],
        ],
        [
            'label' => 'Monitoring KA',
            'icon' => 'fas fa-broadcast-tower',
            'visible' => true,
            'items' => [
                ['route' => 'monitoring.live-board', 'label' => 'Live Running Board', 'icon' => 'fas fa-tv', 'active' => request()->routeIs('monitoring.live-board')],
                ['route' => 'monitoring.peta-interaktif', 'label' => 'Peta Interaktif Jalur KA', 'icon' => 'fas fa-map-marked-alt', 'active' => request()->routeIs('monitoring.peta-interaktif')],
                ['route' => 'monitoring.grafik-gapeka', 'label' => 'Grafik GAPEKA (Plan vs Actual)', 'icon' => 'fas fa-chart-line', 'active' => request()->routeIs('monitoring.grafik-gapeka')],
                ['route' => 'monitoring.realisasi-ppka', 'label' => 'Input Realisasi PPKA', 'icon' => 'fas fa-edit', 'active' => request()->routeIs('monitoring.realisasi-ppka')],
            ],
        ],
        [
            'label' => 'Gangguan & Laporan',
            'icon' => 'fas fa-clipboard-check',
            'visible' => true,
            'items' => [
                ['route' => 'laporan.gangguan', 'label' => 'Andil Keterlambatan', 'icon' => 'fas fa-exclamation-triangle', 'active' => request()->routeIs('laporan.gangguan')],
                ['route' => 'laporan.otp', 'label' => 'Laporan OTP Operasi', 'icon' => 'fas fa-chart-bar', 'active' => request()->routeIs('laporan.otp')],
            ],
        ],
        [
            'label' => 'Administrasi',
            'icon' => 'fas fa-users-cog',
            'visible' => $isAdminPanel,
            'items' => [
                ['route' => 'admin.users.index', 'label' => 'Manajemen Pengguna', 'icon' => 'fas fa-users', 'active' => request()->routeIs('admin.users.*')],
                ['route' => 'admin.roles.index', 'label' => 'Manajemen Peran', 'icon' => 'fas fa-user-shield', 'active' => request()->routeIs('admin.roles.*')],
            ],
        ],
    ];
@endphp

<ul class="navbar-nav kai-menu">
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
            <i class="fas fa-home mr-1" aria-hidden="true"></i> Dashboard
        </a>
    </li>

    @foreach ($navigationGroups as $group)
        @if ($group['visible'])
            @php
                $hasActiveItem = collect($group['items'])->contains(fn ($item) => $item['active']);
            @endphp
            <li class="nav-item dropdown">
                <button class="nav-link btn btn-link dropdown-toggle {{ $hasActiveItem ? 'active' : '' }}"
                    type="button" id="kaiMenu{{ $loop->index }}" data-toggle="dropdown"
                    aria-haspopup="true" aria-expanded="false">
                    <i class="{{ $group['icon'] }} mr-1" aria-hidden="true"></i> {{ $group['label'] }}
                </button>
                <div class="dropdown-menu" aria-labelledby="kaiMenu{{ $loop->index }}">
                    @foreach ($group['items'] as $item)
                        <a class="dropdown-item {{ $item['active'] ? 'active' : '' }}"
                            href="{{ route($item['route']) }}"
                            @if ($item['active']) aria-current="page" @endif>
                            <i class="{{ $item['icon'] }} mr-2" aria-hidden="true"></i> {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>
            </li>
        @endif
    @endforeach
</ul>
