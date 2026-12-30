<nav class="main-header navbar navbar-expand-xl navbar-dark navbar-navy border-bottom-0 shadow-sm kai-navbar" aria-label="Navigasi utama KAI Operasional">
    <div class="container-fluid kai-nav-container">
        <a class="navbar-brand kai-brand" href="{{ route('dashboard') }}">
            <img src="{{ asset('images/logo_second.png') }}" alt="Logo PT KAI">
            <span class="kai-brand-text">
                <span class="kai-brand-title">SISTEM OPERASIONAL PT. KAI</span>
                <span class="kai-brand-subtitle">PUSAT SISTEM INFORMASI OPERASI</span>
            </span>
        </a>

        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#kaiMainMenu"
            aria-controls="kaiMainMenu" aria-expanded="false" aria-label="Buka menu navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="kaiMainMenu">
            @include('include.adminNavigation')
        </div>

        <ul class="navbar-nav ml-auto align-items-center kai-account">
            <li class="nav-item dropdown">
                <button class="nav-link btn btn-link kai-account-toggle" type="button" id="userDropdown"
                    aria-label="Buka menu akun {{ auth()->user()->name }}" data-toggle="dropdown"
                    aria-haspopup="true" aria-expanded="false">
                    <span class="kai-avatar kai-avatar-placeholder">
                        <i class="fas fa-user" aria-hidden="true"></i>
                    </span>
                    <span class="kai-account-name">
                        {{ auth()->user()->name }}
                        <small>{{ auth()->user()->role->display_name ?? 'User' }} @if(auth()->user()->daop_code) • {{ auth()->user()->daop_code }} @endif</small>
                    </span>
                    <i class="fas fa-angle-down ml-1" aria-hidden="true"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="userDropdown">
                    <span class="dropdown-header">{{ auth()->user()->name }}</span>
                    <span class="dropdown-item-text text-muted small px-3 py-1">
                        {{ auth()->user()->email }}
                    </span>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item text-danger" href="#" onclick="confirmLogout(event)">
                        <i class="fas fa-sign-out-alt mr-2" aria-hidden="true"></i> Logout
                    </a>
                </div>
            </li>
        </ul>
    </div>
</nav>
