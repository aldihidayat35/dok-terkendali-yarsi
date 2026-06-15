<?php
include "config.php";

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($usernameInput === '' || $password === '') {
        $error = "Username dan password wajib diisi!";
    } else {
        $username = mysqli_real_escape_string($conn, $usernameInput);
        $query = "SELECT * FROM users WHERE username = '$username'";
        $result = mysqli_query($conn, $query);

        if (mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);

            // CEK PASSWORD - support hash dan plaintext
            if (password_verify($password, $user['password']) || $password == $user['password']) {

                // SET SESSION - FORMAT YANG SAMA DENGAN PREVIEW.PHP
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'nama' => $user['nama'],
                    'username' => $user['username'],
                    'role' => $user['role']
                ];

                // Redirect ke dashboard
                header("Location: index.php");
                exit;
            } else {
                $error = "Password salah!";
            }
        } else {
            $error = "Username tidak ditemukan!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Dokumen Terkendali</title>
    <link rel="icon" type="image/png" sizes="32x32" href="assets/logo.png">
    <link rel="shortcut icon" type="image/png" href="assets/logo.png">
    <link rel="apple-touch-icon" href="assets/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Sora:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-start: #0a2a47;
            --bg-mid: #0f3f67;
            --bg-end: #19678a;
            --panel-light: #ffffff;
            --ink: #10283d;
            --muted: #5d7387;
            --line: #d4e3ee;
            --accent-main: #0f6f9e;
            --accent-soft: #22a8bf;
            --danger-soft: #ffe8ea;
            --success-soft: #e6f8ef;
            --input-bg: #f6fbff;
            --shadow-main: 0 30px 80px rgba(5, 26, 44, 0.45);
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Manrope', sans-serif;
            color: var(--ink);
            background: var(--bg-start);
        }

        .login-shell {
            position: relative;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: clamp(18px, 3vw, 40px);
            background: linear-gradient(132deg, var(--bg-start) 0%, var(--bg-mid) 44%, var(--bg-end) 100%);
            overflow: hidden;
        }

        .login-shell::before {
            content: "";
            position: absolute;
            inset: 0;
            background: repeating-linear-gradient(145deg, rgba(255, 255, 255, 0.05) 0 1px, transparent 1px 16px);
            opacity: 0.26;
            pointer-events: none;
        }

        .wave-layer {
            position: absolute;
            left: -12%;
            width: 124%;
            pointer-events: none;
            z-index: 1;
            overflow: hidden;
        }

        .wave-layer::before,
        .wave-layer::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: 58% 42% 0 0 / 55% 45% 0 0;
        }

        .wave-top {
            top: -170px;
            height: 300px;
            transform: rotate(-2deg);
            animation: wave-top-sway 17s ease-in-out infinite;
            opacity: 0.72;
        }

        .wave-top::before {
            background: linear-gradient(180deg, rgba(193, 232, 255, 0.35), rgba(193, 232, 255, 0.05));
        }

        .wave-top::after {
            inset: 38px -3% 0;
            border-radius: 52% 48% 0 0 / 46% 54% 0 0;
            background: linear-gradient(180deg, rgba(124, 193, 236, 0.35), rgba(124, 193, 236, 0));
            filter: blur(1px);
        }

        .wave-mid {
            top: 31%;
            height: 160px;
            transform: rotate(-4deg);
            animation: wave-mid-sway 21s ease-in-out infinite;
            opacity: 0.33;
        }

        .wave-mid::before {
            background: linear-gradient(180deg, rgba(197, 233, 255, 0.24), rgba(197, 233, 255, 0));
        }

        .wave-mid::after {
            inset: 26px 1% 0;
            border-radius: 60% 40% 0 0 / 52% 48% 0 0;
            background: linear-gradient(180deg, rgba(116, 190, 236, 0.24), rgba(116, 190, 236, 0));
        }

        .wave-bottom {
            bottom: -210px;
            height: 360px;
            transform: rotate(1.8deg);
            animation: wave-bottom-sway 19s ease-in-out infinite;
            opacity: 0.84;
        }

        .wave-bottom::before {
            background: linear-gradient(180deg, rgba(5, 38, 64, 0.5), rgba(5, 38, 64, 0));
        }

        .wave-bottom::after {
            inset: 62px 4% 0;
            border-radius: 56% 44% 0 0 / 60% 40% 0 0;
            background: linear-gradient(180deg, rgba(32, 125, 171, 0.36), rgba(32, 125, 171, 0));
        }

        .login-grid {
            position: relative;
            z-index: 2;
            width: min(1140px, 100%);
            margin: 0 auto;
            border-radius: 30px;
            overflow: hidden;
            display: grid;
            grid-template-columns: minmax(330px, 1.08fr) minmax(350px, 0.92fr);
            border: 1px solid rgba(255, 255, 255, 0.26);
            box-shadow: var(--shadow-main);
            backdrop-filter: blur(5px);
        }

        .brand-panel {
            position: relative;
            padding: clamp(28px, 4.8vw, 56px);
            background: linear-gradient(165deg, rgba(255, 255, 255, 0.1) 0%, rgba(6, 31, 52, 0.56) 100%);
            color: #ecf8ff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 28px;
            animation: rise-in 0.7s cubic-bezier(0.2, 0.65, 0.2, 1) both;
        }

        .brand-panel::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(2, 15, 26, 0) 0%, rgba(2, 15, 26, 0.35) 100%);
            pointer-events: none;
        }

        .brand-content,
        .brand-foot {
            position: relative;
            z-index: 1;
        }

        .brand-badge {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.1);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        .brand-title {
            font-family: 'Sora', sans-serif;
            font-size: clamp(28px, 3.2vw, 42px);
            font-weight: 700;
            line-height: 1.14;
            margin: 0 0 14px;
            max-width: 520px;
            color: #f1f9ff;
            letter-spacing: -0.015em;
        }

        .brand-subtitle {
            font-size: 15px;
            line-height: 1.75;
            color: rgba(230, 245, 255, 0.88);
            max-width: 540px;
            margin: 0;
        }

        .metric-list {
            display: grid;
            gap: 12px;
            margin-top: 30px;
        }

        .metric-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            background: rgba(7, 34, 56, 0.36);
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 15px;
            padding: 12px 14px;
            animation: rise-in 0.6s cubic-bezier(0.2, 0.65, 0.2, 1) both;
        }

        .metric-item:nth-child(2) {
            animation-delay: 0.08s;
        }

        .metric-item:nth-child(3) {
            animation-delay: 0.16s;
        }

        .metric-index {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 800;
            color: #ecf8ff;
            background: linear-gradient(145deg, rgba(34, 168, 191, 0.7), rgba(15, 111, 158, 0.7));
            flex-shrink: 0;
        }

        .metric-title {
            margin: 1px 0 2px;
            font-size: 13px;
            font-weight: 700;
            color: #f3f9ff;
        }

        .metric-text {
            margin: 0;
            font-size: 12px;
            line-height: 1.55;
            color: rgba(230, 244, 255, 0.84);
        }

        .brand-foot {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .brand-chip {
            padding: 7px 11px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.02em;
            color: rgba(230, 244, 255, 0.92);
        }

        .form-panel {
            background: var(--panel-light);
            padding: clamp(24px, 4vw, 48px);
            display: flex;
            flex-direction: column;
            justify-content: center;
            animation: rise-in 0.7s cubic-bezier(0.2, 0.65, 0.2, 1) 0.08s both;
            position: relative;
        }

        .form-panel::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--accent-main), var(--accent-soft));
        }

        .identity-wrap {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 26px;
        }

        .logo-box {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            background: linear-gradient(140deg, #eaf5ff, #daeaf7);
            border: 1px solid #c5d9e8;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
            color: var(--accent-main);
            font-size: 24px;
        }

        .identity-kicker {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            font-weight: 700;
            color: #71879d;
            margin-bottom: 4px;
        }

        .identity-title {
            font-family: 'Sora', sans-serif;
            font-size: clamp(22px, 2.2vw, 28px);
            margin: 0;
            color: var(--ink);
            letter-spacing: -0.015em;
        }

        .identity-subtitle {
            margin: 4px 0 0;
            font-size: 13px;
            color: var(--muted);
        }

        .alert-inline {
            border-radius: 14px;
            padding: 13px 14px;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 14px;
            border: 1px solid transparent;
        }

        .alert-inline.success {
            background: var(--success-soft);
            border-color: #b8e8d3;
            color: #0f6d4c;
        }

        .alert-inline.error {
            background: var(--danger-soft);
            border-color: #ffc6cd;
            color: #a32639;
        }

        .alert-mark {
            width: 20px;
            height: 20px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 800;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .alert-inline.success .alert-mark {
            background: #15a671;
            color: #fff;
        }

        .alert-inline.error .alert-mark {
            background: #cb304a;
            color: #fff;
        }

        .alert-lines span {
            display: block;
            line-height: 1.6;
        }

        .form-label {
            font-size: 12px;
            font-weight: 700;
            color: #3e5871;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-bottom: 9px;
        }

        .input-shell {
            position: relative;
            display: flex;
            align-items: center;
            min-height: 54px;
            border-radius: 14px;
            border: 1px solid var(--line);
            background: var(--input-bg);
            transition: border-color 0.25s ease, box-shadow 0.25s ease, background-color 0.25s ease;
        }

        .input-shell i {
            margin-left: 14px;
            color: #648198;
        }

        .input-shell input {
            flex: 1;
            border: none;
            background: transparent;
            padding: 0 14px;
            color: var(--ink);
            font-size: 15px;
            font-weight: 600;
            outline: none;
            box-shadow: none !important;
        }

        .input-shell input:focus,
        .input-shell input:focus-visible,
        .input-shell input:active {
            outline: none !important;
            box-shadow: none !important;
            border: none;
        }

        .input-shell input::placeholder {
            color: #95aabd;
            font-weight: 500;
        }

        .input-shell:focus-within {
            border-color: rgba(15, 111, 158, 0.56);
            box-shadow: 0 0 0 4px rgba(15, 111, 158, 0.12);
            background: #ffffff;
        }

        .password-toggle {
            border: none;
            background: transparent;
            height: 54px;
            padding: 0 14px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #6c8598;
            transition: color 0.25s ease;
        }

        .password-toggle:focus,
        .password-toggle:focus-visible {
            outline: none;
            box-shadow: none;
        }

        .password-toggle:hover,
        .password-toggle.active {
            color: var(--accent-main);
        }

        .option-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 16px 0 20px;
        }

        .remember-control .form-check-input {
            border-color: #90a8bc;
            cursor: pointer;
        }

        .remember-control .form-check-input:checked {
            background-color: var(--accent-main);
            border-color: var(--accent-main);
        }

        .remember-control .form-check-label {
            font-size: 13px;
            font-weight: 600;
            color: #526a80;
            cursor: pointer;
        }

        .option-hint {
            font-size: 11px;
            font-weight: 600;
            color: #889bab;
            text-align: right;
        }

        .btn-login {
            height: 54px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(110deg, var(--accent-main) 0%, #1386b4 42%, var(--accent-soft) 100%);
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.01em;
            box-shadow: 0 16px 25px rgba(12, 90, 136, 0.3);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .btn-login:hover,
        .btn-login:focus {
            transform: translateY(-1px);
            box-shadow: 0 18px 28px rgba(12, 90, 136, 0.35);
            color: #fff;
        }

        .btn-login .indicator-progress {
            display: none;
        }

        .btn-login.loading .indicator-label {
            display: none;
        }

        .btn-login.loading .indicator-progress {
            display: inline-flex;
            align-items: center;
        }

        .secure-note {
            margin-top: 16px;
            text-align: center;
            font-size: 12px;
            font-weight: 600;
            color: #5b7388;
        }

        .secure-note i {
            color: #0e7e95;
            margin-right: 5px;
        }

        .login-footer {
            position: relative;
            z-index: 2;
            width: min(1140px, 100%);
            margin: 16px auto 0;
            text-align: center;
            color: rgba(232, 245, 255, 0.84);
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.02em;
        }

        @keyframes rise-in {
            from {
                opacity: 0;
                transform: translateY(22px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes wave-top-sway {
            0%,
            100% {
                transform: translateX(0) rotate(-2deg);
            }

            50% {
                transform: translateX(24px) rotate(-3deg);
            }
        }

        @keyframes wave-mid-sway {
            0%,
            100% {
                transform: translateX(0) rotate(-4deg);
            }

            50% {
                transform: translateX(-28px) rotate(-2deg);
            }
        }

        @keyframes wave-bottom-sway {
            0%,
            100% {
                transform: translateX(0) rotate(1.8deg);
            }

            50% {
                transform: translateX(-20px) rotate(3deg);
            }
        }

        @media (max-width: 991.98px) {
            .login-grid {
                grid-template-columns: 1fr;
            }

            .brand-panel {
                padding-bottom: 24px;
            }
        }

        @media (max-width: 575.98px) {
            .login-shell {
                padding: 12px;
            }

            .brand-panel,
            .form-panel {
                padding: 20px;
            }

            .identity-wrap {
                align-items: flex-start;
            }

            .option-row {
                flex-direction: column;
                align-items: flex-start;
            }

            .option-hint {
                text-align: left;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation: none !important;
                transition: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="login-shell">
        <div class="wave-layer wave-top"></div>
        <div class="wave-layer wave-mid"></div>
        <div class="wave-layer wave-bottom"></div>

        <div class="login-grid">
            <section class="brand-panel">
                <div class="brand-content">
                    <span class="brand-badge">Dokumen Terkendali</span>
                    <h1 class="brand-title">SOP, pedoman, dan dokumen mutu lebih tertata dalam satu portal.</h1>
                    <p class="brand-subtitle">
                        Kelola arsip dokumen rumah sakit dengan alur revisi yang jelas, pencarian cepat, dan akses terkontrol untuk tiap unit kerja.
                    </p>

                    <div class="metric-list">
                        <div class="metric-item">
                            <span class="metric-index">01</span>
                            <div>
                                <div class="metric-title">Versioning Terstruktur</div>
                                <p class="metric-text">Riwayat revisi dokumen tersimpan rapi agar setiap perubahan mudah ditelusuri.</p>
                            </div>
                        </div>
                        <div class="metric-item">
                            <span class="metric-index">02</span>
                            <div>
                                <div class="metric-title">Akses Berdasarkan Peran</div>
                                <p class="metric-text">Hak akses admin dan user dipisahkan untuk menjaga keamanan dokumen internal.</p>
                            </div>
                        </div>
                        <div class="metric-item">
                            <span class="metric-index">03</span>
                            <div>
                                <div class="metric-title">Pencarian Cepat</div>
                                <p class="metric-text">Dokumen pelayanan, SOP, dan program kerja dapat ditemukan dalam hitungan detik.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="brand-foot">
                    <span class="brand-chip">Quality Control</span>
                    <span class="brand-chip">Revision Tracking</span>
                    <span class="brand-chip">Secure Access</span>
                </div>
            </section>

            <section class="form-panel">
                <div class="identity-wrap">
                    <div class="logo-box">
                        <i class="fas fa-file-signature"></i>
                    </div>
                    <div>
                        <div class="identity-kicker">Admin Sign In</div>
                        <h2 class="identity-title">Login Administrator</h2>
                        <p class="identity-subtitle">Masuk ke sistem Dokumen Terkendali untuk mengelola arsip digital.</p>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert-inline error">
                        <span class="alert-mark">!</span>
                        <div class="alert-lines">
                            <span><?php echo htmlspecialchars($error); ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="post" autocomplete="off" id="loginForm">
                    <div class="fv-row mb-3">
                        <label class="form-label">Username</label>
                        <div class="input-shell">
                            <i class="fas fa-user"></i>
                            <input
                                type="text"
                                name="username"
                                placeholder="Masukkan username"
                                value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                                autocomplete="off"
                                required
                            >
                        </div>
                    </div>

                    <div class="fv-row mb-2">
                        <label class="form-label">Password</label>
                        <div class="input-shell">
                            <i class="fas fa-lock"></i>
                            <input
                                type="password"
                                name="password"
                                id="passwordInput"
                                placeholder="Masukkan password"
                                autocomplete="new-password"
                                required
                            >
                            <button class="password-toggle" type="button" id="togglePassword">Lihat</button>
                        </div>
                    </div>

                    <div class="option-row">
                        <div class="form-check form-check-custom form-check-solid remember-control mb-0">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember">
                            <label class="form-check-label" for="remember">Ingat username saya</label>
                        </div>
                        <span class="option-hint">Butuh bantuan? Hubungi IT Support</span>
                    </div>

                    <div class="d-grid">
                        <button type="submit" name="login" class="btn btn-login" id="submitBtn">
                            <span class="indicator-label">
                                <i class="fas fa-right-to-bracket me-2"></i>
                                Masuk ke Dashboard
                            </span>
                            <span class="indicator-progress">
                                Memproses...
                                <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                            </span>
                        </button>
                    </div>

                    <div class="secure-note">
                        <i class="fas fa-shield-halved"></i>
                        Akses hanya untuk petugas berwenang.
                    </div>
                </form>
            </section>
        </div>

        <div class="login-footer">
            <span>&copy; <?php echo date('Y'); ?></span>
            <span class="mx-2">|</span>
            <span>Rumah Sakit Ibnu Sina Bukittinggi</span>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function() {
            var passwordInput = document.getElementById('passwordInput');
            var togglePassword = document.getElementById('togglePassword');
            var loginForm = document.getElementById('loginForm');
            var submitBtn = document.getElementById('submitBtn');

            if (togglePassword && passwordInput) {
                togglePassword.addEventListener('click', function() {
                    var hidden = passwordInput.type === 'password';
                    passwordInput.type = hidden ? 'text' : 'password';
                    togglePassword.textContent = hidden ? 'Sembunyikan' : 'Lihat';
                    togglePassword.classList.toggle('active', hidden);
                });
            }

            if (loginForm && submitBtn) {
                loginForm.addEventListener('submit', function() {
                    submitBtn.classList.add('loading');
                    submitBtn.disabled = true;
                });
            }
        })();
    </script>
</body>
</html>