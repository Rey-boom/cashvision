<?php
session_start();

// Cegah browser menyimpan cache halaman autentikasi
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

include 'config/koneksi.php';
include_once __DIR__ . '/config/seed_user.php';

// Jika sudah login, langsung ke dashboard
if (!empty($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

if (isset($conn) && $conn instanceof mysqli && function_exists('cv_ensure_user_schema')) {
    cv_ensure_user_schema($conn);
}

// Default: selalu tampilkan form daftar terlebih dahulu saat buka web
$mode = $_GET['mode'] ?? 'register';
if (!in_array($mode, ['login', 'register'], true)) {
    $mode = 'register';
}

$error          = '';
$success        = '';
$prefill_login  = $_GET['registered_user'] ?? '';

// Proses daftar akun baru (tidak langsung masuk; arahkan ke form login)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $mode      = 'register';
    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if ($full_name === '' || $username === '' || $password === '') {
        $error = 'Nama lengkap, username, dan sandi wajib diisi.';
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username)) {
        $error = 'Username 3-30 karakter (huruf, angka, titik, garis bawah, atau strip).';
    } elseif (strlen($password) < 6) {
        $error = 'Sandi minimal 6 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi sandi tidak sama.';
    } else {
        $stmt_cek = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt_cek, "s", $username);
        mysqli_stmt_execute($stmt_cek);
        $res_cek = mysqli_stmt_get_result($stmt_cek);
        $exists  = mysqli_fetch_assoc($res_cek);
        mysqli_stmt_close($stmt_cek);

        if ($exists) {
            $error = 'Username sudah dipakai. Silakan pilih username lain atau masuk.';
        } else {
            $role = 'user';
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt_ins = mysqli_prepare($conn, "INSERT INTO users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_ins, "ssss", $username, $hash, $full_name, $role);

            if (mysqli_stmt_execute($stmt_ins)) {
                $new_user_id = (int) mysqli_insert_id($conn);
                if ($new_user_id > 0 && function_exists('cv_seed_kategori_user')) {
                    cv_seed_kategori_user($conn, $new_user_id);
                }
                mysqli_stmt_close($stmt_ins);
                header("Location: login.php?mode=login&registered=1&registered_user=" . urlencode($username));
                exit;
            } else {
                $error = 'Gagal mendaftarkan akun. Coba lagi.';
                mysqli_stmt_close($stmt_ins);
            }
        }
    }
}

// Proses masuk akun
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $mode          = 'login';
    $username      = trim($_POST['username'] ?? '');
    $password      = $_POST['password'] ?? '';
    $prefill_login = $username;

    if ($username === '' || $password === '') {
        $error = 'Username dan sandi wajib diisi.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, username, password_hash, full_name, role FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $res  = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = (int) $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'] ?? 'user';
            header("Location: index.php");
            exit;
        } else {
            $error = 'Username atau sandi salah.';
        }
    }
}

if (isset($_GET['registered']) && $_GET['registered'] === '1') {
    $success = 'Akun berhasil dibuat! Template kategori umum sudah disiapkan, silakan masuk.';
} elseif (isset($_GET['logout']) && $_GET['logout'] === '1') {
    $success = 'Kamu berhasil keluar dari CashVision.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $mode === 'register' ? 'Daftar Akun' : 'Masuk'; ?> - CashVision</title>
  <link rel="stylesheet" href="assets/dist/css/adminlte.min.css">
  <style>
    :root {
      --cv-bg-1: #071324;
      --cv-bg-2: #0f2942;
      --cv-accent: #10b981;
      --cv-accent-2: #0ea5e9;
    }

    body.cv-auth-body {
      min-height: 100vh;
      margin: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      position: relative;
      overflow-x: hidden;
      background:
        radial-gradient(circle at 15% 20%, rgba(16, 185, 129, 0.22), transparent 40%),
        radial-gradient(circle at 85% 15%, rgba(14, 165, 233, 0.25), transparent 45%),
        radial-gradient(circle at 50% 95%, rgba(59, 130, 246, 0.18), transparent 50%),
        linear-gradient(135deg, var(--cv-bg-1) 0%, var(--cv-bg-2) 100%);
    }

    body.cv-auth-body::before {
      content: "";
      position: fixed;
      inset: 0;
      background-image:
        linear-gradient(rgba(255, 255, 255, 0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255, 255, 255, 0.04) 1px, transparent 1px);
      background-size: 36px 36px;
      pointer-events: none;
      z-index: 0;
    }

    .cv-auth-shell {
      position: relative;
      z-index: 1;
      width: 100%;
      max-width: 960px;
      display: grid;
      grid-template-columns: 1.05fr 0.95fr;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 25px 70px rgba(0, 0, 0, 0.45);
      border: 1px solid rgba(255, 255, 255, 0.12);
      background: rgba(255, 255, 255, 0.97);
    }

    .cv-brand-panel {
      background:
        linear-gradient(160deg, rgba(8, 22, 42, 0.95) 0%, rgba(13, 52, 78, 0.92) 60%, rgba(9, 102, 85, 0.88) 100%);
      color: #f8fafc;
      padding: 40px 36px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .cv-logo-wrap {
      display: flex;
      align-items: center;
      gap: 14px;
    }

    .cv-logo-title {
      font-size: 1.55rem;
      font-weight: 800;
      letter-spacing: -0.02em;
      line-height: 1.1;
    }

    .cv-logo-sub {
      font-size: 0.78rem;
      color: rgba(226, 232, 240, 0.8);
      letter-spacing: 0.06em;
      text-transform: uppercase;
    }

    .cv-feature-list {
      list-style: none;
      padding: 0;
      margin: 28px 0 0;
      display: grid;
      gap: 12px;
      font-size: 0.92rem;
      color: rgba(241, 245, 249, 0.9);
    }

    .cv-feature-list li {
      display: flex;
      align-items: center;
      gap: 10px;
      background: rgba(255, 255, 255, 0.06);
      border: 1px solid rgba(255, 255, 255, 0.09);
      padding: 10px 14px;
      border-radius: 12px;
    }

    .cv-dot {
      width: 9px;
      height: 9px;
      border-radius: 50%;
      background: var(--cv-accent);
      flex-shrink: 0;
      box-shadow: 0 0 10px rgba(16, 185, 129, 0.9);
    }

    .cv-form-panel {
      padding: 36px 34px;
      background: #ffffff;
    }

    .cv-tabs {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 6px;
      background: #f1f5f9;
      padding: 5px;
      border-radius: 12px;
      margin-bottom: 22px;
    }

    .cv-tab {
      text-align: center;
      padding: 9px 12px;
      border-radius: 9px;
      font-weight: 600;
      font-size: 0.9rem;
      text-decoration: none;
      color: #475569;
      transition: all 0.2s ease;
    }

    .cv-tab.active {
      background: #0f172a;
      color: #ffffff;
      box-shadow: 0 4px 12px rgba(15, 23, 42, 0.18);
    }

    .cv-strength-bar {
      height: 5px;
      border-radius: 999px;
      background: #e2e8f0;
      overflow: hidden;
      margin-top: 6px;
    }

    .cv-strength-fill {
      height: 100%;
      width: 0%;
      transition: width 0.25s ease, background-color 0.25s ease;
    }

    @media (max-width: 820px) {
      body.cv-auth-body {
        padding: 12px;
      }
      .cv-auth-shell {
        grid-template-columns: 1fr;
        max-width: 460px;
        border-radius: 16px;
      }
      .cv-brand-panel {
        padding: 24px 20px;
      }
      .cv-logo-title {
        font-size: 1.3rem;
      }
      .cv-feature-list {
        margin-top: 18px;
        gap: 8px;
        font-size: 0.85rem;
      }
      .cv-form-panel {
        padding: 24px 20px;
      }
    }
  </style>
</head>
<body class="cv-auth-body">
  <div class="cv-auth-shell">
    <!-- Panel Brand & Logo -->
    <div class="cv-brand-panel">
      <div>
        <div class="cv-logo-wrap">
          <svg width="48" height="48" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Logo CashVision">
            <defs>
              <linearGradient id="cvGrad" x1="0" y1="0" x2="48" y2="48" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#10B981"/>
                <stop offset="100%" stop-color="#0EA5E9"/>
              </linearGradient>
            </defs>
            <rect width="48" height="48" rx="14" fill="url(#cvGrad)"/>
            <path d="M13 31L21 23L26 28L35 17" stroke="#FFFFFF" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="35" cy="17" r="3.5" fill="#FFFFFF"/>
            <path d="M13 36H35" stroke="rgba(255,255,255,0.55)" stroke-width="2" stroke-linecap="round"/>
          </svg>
          <div>
            <div class="cv-logo-title">CashVision</div>
            <div class="cv-logo-sub">Smart Finance Suite</div>
          </div>
        </div>

        <h2 class="mt-4 fw-bold" style="font-size: 1.55rem; line-height: 1.25;">
          Kendalikan arus kas dengan presisi &amp; visual yang jelas.
        </h2>
        <p class="mt-2 mb-0" style="color: rgba(226,232,240,0.82); font-size: 0.94rem;">
          Pantau pemasukan, anggaran bulanan, deteksi <em>over-budget</em>, dan ekspor laporan dalam satu workspace.
        </p>

        <ul class="cv-feature-list">
          <li><span class="cv-dot"></span><span>Grafik arus kas real-time &amp; ringkasan saldo</span></li>
          <li><span class="cv-dot"></span><span>Peringatan otomatis saat anggaran mendekati batas</span></li>
          <li><span class="cv-dot"></span><span>Template kategori umum otomatis; transaksi mulai kosong</span></li>
        </ul>
      </div>

      <div class="mt-4 pt-3 border-top border-light border-opacity-10 small text-white-50">
        CashVision Local Edition &bull; Keamanan sandi terenkripsi
      </div>
    </div>

    <!-- Panel Form Daftar / Masuk -->
    <div class="cv-form-panel">
      <div class="cv-tabs">
        <a href="login.php?mode=register" class="cv-tab <?= $mode === 'register' ? 'active' : ''; ?>">Daftar Akun</a>
        <a href="login.php?mode=login" class="cv-tab <?= $mode === 'login' ? 'active' : ''; ?>">Masuk</a>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error); ?></div>
      <?php endif; ?>
      <?php if ($success !== ''): ?>
        <div class="alert alert-success py-2 small"><?= htmlspecialchars($success); ?></div>
      <?php endif; ?>

      <?php if ($mode === 'register'): ?>
        <h4 class="fw-bold mb-1">Buat Akun Baru</h4>
        <p class="text-muted small mb-3">
          Daftarkan akun terlebih dahulu. Setelah berhasil, kamu akan diarahkan ke halaman masuk.
        </p>

        <form method="POST" action="login.php?mode=register" autocomplete="off">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Nama Lengkap</label>
            <input type="text" name="full_name" class="form-control"
                   value="<?= htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                   placeholder="Contoh: Raihan Adji Pratama" required autofocus>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-semibold">Username</label>
            <input type="text" name="username" class="form-control"
                   value="<?= htmlspecialchars($_POST['username'] ?? ''); ?>"
                   placeholder="Minimal 3 karakter (tanpa spasi)" required>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-semibold">Sandi</label>
            <div class="input-group">
              <input type="password" id="regPassword" name="password" class="form-control"
                     placeholder="Minimal 6 karakter" required oninput="updateStrength(this.value)">
              <button type="button" class="btn btn-outline-secondary" onclick="togglePass('regPassword', this)">Lihat</button>
            </div>
            <div class="cv-strength-bar">
              <div id="strengthFill" class="cv-strength-fill"></div>
            </div>
            <small id="strengthText" class="text-muted">Kekuatan sandi: belum diisi</small>
          </div>

          <div class="mb-4">
            <label class="form-label small fw-semibold">Ulangi Sandi</label>
            <div class="input-group">
              <input type="password" id="regConfirm" name="confirm_password" class="form-control"
                     placeholder="Ketik ulang sandi" required>
              <button type="button" class="btn btn-outline-secondary" onclick="togglePass('regConfirm', this)">Lihat</button>
            </div>
          </div>

          <button type="submit" name="register" class="btn btn-success w-100 py-2 fw-semibold">
            Daftar Akun
          </button>
        </form>

      <?php else: ?>
        <h4 class="fw-bold mb-1">Masuk ke CashVision</h4>
        <p class="text-muted small mb-3">
          Masukkan username dan sandi yang sudah terdaftar.
        </p>

        <form method="POST" action="login.php?mode=login">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Username</label>
            <input type="text" name="username" class="form-control"
                   value="<?= htmlspecialchars($prefill_login); ?>"
                   placeholder="Masukkan username" required autofocus>
          </div>

          <div class="mb-4">
            <label class="form-label small fw-semibold">Sandi</label>
            <div class="input-group">
              <input type="password" id="loginPassword" name="password" class="form-control"
                     placeholder="Masukkan sandi" required>
              <button type="button" class="btn btn-outline-secondary" onclick="togglePass('loginPassword', this)">Lihat</button>
            </div>
          </div>

          <button type="submit" name="login" class="btn btn-primary w-100 py-2 fw-semibold">
            Masuk Sekarang
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <script>
    function togglePass(inputId, btn) {
      const el = document.getElementById(inputId);
      if (!el) return;
      if (el.type === 'password') {
        el.type = 'text';
        btn.textContent = 'Sembunyi';
      } else {
        el.type = 'password';
        btn.textContent = 'Lihat';
      }
    }

    function updateStrength(val) {
      const fill = document.getElementById('strengthFill');
      const text = document.getElementById('strengthText');
      if (!fill || !text) return;

      let score = 0;
      if (val.length >= 6) score++;
      if (val.length >= 10) score++;
      if (/[A-Z]/.test(val) && /[0-9]/.test(val)) score++;
      if (/[^A-Za-z0-9]/.test(val)) score++;

      const states = [
        { w: '0%',   c: '#e2e8f0', label: 'Kekuatan sandi: belum diisi' },
        { w: '25%',  c: '#ef4444', label: 'Kekuatan sandi: lemah' },
        { w: '50%',  c: '#f59e0b', label: 'Kekuatan sandi: cukup' },
        { w: '75%',  c: '#0ea5e9', label: 'Kekuatan sandi: kuat' },
        { w: '100%', c: '#10b981', label: 'Kekuatan sandi: sangat kuat' }
      ];

      const s = states[Math.min(score, 4)];
      fill.style.width = s.w;
      fill.style.backgroundColor = s.c;
      text.textContent = s.label;
    }
  </script>
</body>
</html>
