<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Login | Sistem Operasional PT KAI</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+Pro:wght@300;400;600;700&display=swap" rel="stylesheet">

    <style>
        body.login-page {
            background: #eef2f7;
            font-family: 'Source Sans Pro', sans-serif;
        }

        .login-wrapper {
            max-width: 900px;
            width: 100%;
            overflow: hidden;
        }

        .left-side {
            flex: 1;
            background: linear-gradient(145deg, #001f3f 0%, #00152b 65%, #f37021 150%);
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 36px;
        }

        .left-side .badge-gapeka {
            display: inline-block;
            background: rgba(243, 112, 33, 0.92);
            color: #fff;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            padding: 4px 10px;
            margin-bottom: 14px;
            width: fit-content;
        }

        .left-side h2 {
            font-weight: 700;
            font-size: 1.55rem;
            margin-bottom: 10px;
        }

        .left-side p {
            color: #d6e1f3;
            font-size: 0.95rem;
            line-height: 1.5;
            margin-bottom: 0;
        }

        .btn-kai-login {
            background-color: #001f3f;
            border-color: #001f3f;
            color: #fff;
            border-radius: 0;
            font-weight: 600;
        }

        .btn-kai-login:hover {
            background-color: #00152b;
            border-color: #00152b;
            color: #fff;
        }

        .kai-accent-bar {
            height: 4px;
            background: linear-gradient(90deg, #001f3f 0%, #f37021 100%);
        }

        .footer-transparan {
            position: fixed;
            right: 12px;
            bottom: 12px;
            background: rgba(0, 31, 63, 0.85);
            color: #fff;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 12px;
        }

        @media (max-width: 768px) {
            .left-side {
                display: none;
            }
        }
    </style>
</head>

<body class="hold-transition login-page">

    <div class="login-wrapper shadow-lg bg-white rounded">
        <div class="kai-accent-bar"></div>
        <div class="d-flex">
            <div class="left-side">
                <span class="badge-gapeka">GAPEKA 2026 • KP-DJKA 116</span>
                <h2>Sistem Monitoring &amp; Tracking Perjalanan Kereta Api</h2>
                <p>
                    Departemen Operasi PT Kereta Api Indonesia (Persero).<br>
                    Pantau pergerakan KA Jawa (Daop 1–9), realisasi stasiun, keterlambatan, dan kinerja OTP secara terintegrasi.
                </p>
            </div>

            <div class="col-md-6 p-4 p-md-5">
                <div class="text-center mb-3">
                    <div class="d-inline-flex align-items-center justify-content-center px-3 py-2 rounded text-left"
                        style="background: #001f3f; gap: 10px;">
                        <img src="{{ asset('images/logo_second.png') }}" alt="Logo PT KAI" style="height: 36px; width: auto;">
                        <div style="line-height: 1.15;">
                            <div style="font-size: 0.9rem; font-weight: 700; color: #fff; letter-spacing: 0.03em;">SISTEM OPERASIONAL PT. KAI</div>
                            <div style="font-size: 0.65rem; font-weight: 600; color: #ffd3b6; letter-spacing: 0.07em;">PUSAT SISTEM INFORMASI OPERASI</div>
                        </div>
                    </div>
                </div>

                <p class="login-box-msg text-center text-muted">Silakan login menggunakan Username atau Email</p>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">
                        <strong>{{ $errors->first() }}</strong>
                    </div>
                @endif

                <form action="{{ route('login.attempt') }}" method="POST">
                    @csrf

                    <div class="input-group mb-3">
                        <input type="text" name="login" class="form-control" placeholder="Username atau Email"
                            value="{{ old('login') }}" required autofocus>
                        <div class="input-group-append">
                            <div class="input-group-text"><span class="fas fa-user"></span></div>
                        </div>
                    </div>

                    <div class="input-group mb-3">
                        <input type="password" name="password" class="form-control" placeholder="Password" required>
                        <div class="input-group-append">
                            <div class="input-group-text"><span class="fas fa-lock"></span></div>
                        </div>
                    </div>

                    <div class="row align-items-center">
                        <div class="col-7">
                            <div class="icheck-primary">
                                <input type="checkbox" id="remember" name="remember">
                                <label for="remember" class="mb-0 text-sm text-muted">Ingat saya</label>
                            </div>
                        </div>
                        <div class="col-5">
                            <button type="submit" class="btn btn-kai-login btn-block">Login</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="footer-transparan">
        &copy; {{ date('Y') }} Departemen Operasi PT KAI
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

    @include('services.ToastModal')
</body>

</html>
