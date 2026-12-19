<?php
include 'config/auth.php';
include 'config/koneksi.php';
include_once 'config/motivasi.php';

$user_id    = (int) $_SESSION['user_id'];
$role_sess  = $_SESSION['role'] ?? 'user';
$is_owner   = ($role_sess === 'owner');
$msg_profil = '';
$err_profil = '';
$msg_pass   = '';
$err_pass   = '';

$stmt_u = mysqli_prepare($conn, "SELECT id, username, full_name, role, created_at, password_hash FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_u, "i", $user_id);
mysqli_stmt_execute($stmt_u);
$res_u = mysqli_stmt_get_result($stmt_u);
$user  = mysqli_fetch_assoc($res_u);
mysqli_stmt_close($stmt_u);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_profil'])) {
    $new_name = trim($_POST['full_name'] ?? '');
    if ($new_name === '') {
        $err_profil = 'Nama lengkap tidak boleh kosong.';
    } else {
        $stmt_up = mysqli_prepare($conn, "UPDATE users SET full_name = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt_up, "si", $new_name, $user_id);
        if (mysqli_stmt_execute($stmt_up)) {
            $_SESSION['full_name'] = $new_name;
            $user['full_name']     = $new_name;
            $msg_profil            = 'Profil berhasil diperbarui.';
        } else {
            $err_profil = 'Gagal memperbarui profil.';
        }
        mysqli_stmt_close($stmt_up);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_sandi'])) {
    $old_pass = $_POST['old_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';
    $cnf_pass = $_POST['confirm_password'] ?? '';

    if ($old_pass === '' || $new_pass === '' || $cnf_pass === '') {
        $err_pass = 'Semua kolom sandi wajib diisi.';
    } elseif (!password_verify($old_pass, $user['password_hash'])) {
        $err_pass = 'Kata sandi lama tidak sesuai.';
    } elseif (strlen($new_pass) < 6) {
        $err_pass = 'Kata sandi baru minimal 6 karakter.';
    } elseif ($new_pass !== $cnf_pass) {
        $err_pass = 'Konfirmasi kata sandi baru tidak sama.';
    } else {
        $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
        $stmt_pw  = mysqli_prepare($conn, "UPDATE users SET password_hash = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt_pw, "si", $new_hash, $user_id);
        if (mysqli_stmt_execute($stmt_pw)) {
            $msg_pass = 'Kata sandi berhasil diubah!';
        } else {
            $err_pass = 'Gagal mengubah kata sandi.';
        }
        mysqli_stmt_close($stmt_pw);
    }
}

$q_sum = mysqli_query($conn, "
    SELECT
      COALESCE(SUM(CASE WHEN c.type = 'pemasukan' THEN t.amount ELSE 0 END), 0) AS total_masuk,
      COALESCE(SUM(CASE WHEN c.type = 'pengeluaran' THEN t.amount ELSE 0 END), 0) AS total_keluar,
      COUNT(t.id) AS total_trx
    FROM transactions t
    LEFT JOIN categories c ON t.category_id = c.id
");
$sum = mysqli_fetch_assoc($q_sum);
$total_masuk  = (float) ($sum['total_masuk'] ?? 0);
$total_keluar = (float) ($sum['total_keluar'] ?? 0);
$saldo_bersih = $total_masuk - $total_keluar;
$total_trx    = (int) ($sum['total_trx'] ?? 0);

$total_users_owner = 0;
if ($is_owner) {
    $q_cnt_u = @mysqli_query($conn, "SELECT COUNT(*) AS jml FROM users");
    if ($q_cnt_u && $rc = mysqli_fetch_assoc($q_cnt_u)) {
        $total_users_owner = (int) ($rc['jml'] ?? 0);
    }
    $motivasi_profil = cv_build_motivasi_owner($total_masuk, $total_keluar, max(1, $total_users_owner), 'profil_' . $user_id);
} else {
    $motivasi_profil = cv_build_motivasi($total_masuk, $total_keluar, 'profil_' . $user_id);
}

$q_top = mysqli_query($conn, "
    SELECT c.name, SUM(t.amount) AS total
    FROM transactions t
    JOIN categories c ON t.category_id = c.id
    WHERE c.type = 'pengeluaran'
    GROUP BY c.id, c.name
    ORDER BY total DESC
    LIMIT 1
");
$top_cat = mysqli_fetch_assoc($q_top);

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap gap-2">
      <div>
        <h3 class="mb-0 fw-bold">Akun &amp; Pengaturan</h3>
        <small class="text-muted">Kelola profil, kata sandi, dan lihat ringkasan catatan keuanganmu</small>
      </div>
      <div class="d-flex gap-2">
        <?php if ($is_owner): ?>
          <a href="users.php" class="btn btn-warning btn-sm text-dark fw-semibold">
            <i class="bi bi-people"></i> Kelola User (<?= $total_users_owner; ?>)
          </a>
        <?php endif; ?>
        <a href="index.php" class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
        </a>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <div class="card border-0 shadow-sm mb-4" style="background: <?= $is_owner
        ? 'linear-gradient(135deg, #1e1b4b 0%, #312e81 55%, #0f766e 100%)'
        : 'linear-gradient(135deg, #0f172a 0%, #1e3a5f 60%, #0f766e 100%)'; ?>; color: #fff;">
        <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3 p-4">
          <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold"
                 style="width: 64px; height: 64px; font-size: 1.6rem; background: rgba(255,255,255,0.16); border: 2px solid rgba(255,255,255,0.35);">
              <?= strtoupper(substr($user['full_name'] ?? 'U', 0, 1)); ?>
            </div>
            <div>
              <h4 class="mb-0 fw-bold"><?= htmlspecialchars($user['full_name']); ?></h4>
              <div class="small text-white-50">@<?= htmlspecialchars($user['username']); ?> &bull; Bergabung <?= htmlspecialchars(date('d M Y', strtotime($user['created_at']))); ?></div>
            </div>
          </div>
          <span class="badge rounded-pill <?= $is_owner ? 'text-bg-warning' : 'text-bg-info'; ?> px-3 py-2">
            <?= $is_owner ? 'Super User / Owner CashVision' : 'User CashVision'; ?>
          </span>
        </div>
      </div>

      <div class="alert border-0 shadow-sm text-white mb-4" style="background: <?= $motivasi_profil['warna']; ?>;">
        <span class="badge bg-white bg-opacity-25 text-white mb-1"><?= htmlspecialchars($motivasi_profil['badge']); ?></span>
        <div class="fw-bold"><?= htmlspecialchars($motivasi_profil['judul']); ?></div>
        <div class="small" style="opacity: 0.95;"><?= htmlspecialchars($motivasi_profil['teks']); ?></div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
              <div class="text-muted small">Total Pemasukan</div>
              <div class="fs-5 fw-bold text-success mt-1">Rp <?= number_format($total_masuk, 0, ',', '.'); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-6">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
              <div class="text-muted small">Total Pengeluaran</div>
              <div class="fs-5 fw-bold text-danger mt-1">Rp <?= number_format($total_keluar, 0, ',', '.'); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-6">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
              <div class="text-muted small">Saldo Bersih</div>
              <div class="fs-5 fw-bold text-primary mt-1">Rp <?= number_format($saldo_bersih, 0, ',', '.'); ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-6">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
              <div class="text-muted small">Total Transaksi</div>
              <div class="fs-5 fw-bold text-dark mt-1"><?= $total_trx; ?> catatan</div>
              <small class="text-muted">Terbesar: <?= htmlspecialchars($top_cat['name'] ?? '-'); ?></small>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-3">
        <div class="col-lg-5">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white">
              <h5 class="card-title mb-0 fw-semibold"><i class="bi bi-person-badge me-1 text-primary"></i> Edit Profil</h5>
            </div>
            <form method="POST">
              <div class="card-body">
                <?php if ($msg_profil): ?><div class="alert alert-success py-2 small"><?= htmlspecialchars($msg_profil); ?></div><?php endif; ?>
                <?php if ($err_profil): ?><div class="alert alert-danger py-2 small"><?= htmlspecialchars($err_profil); ?></div><?php endif; ?>

                <div class="mb-3">
                  <label class="form-label small fw-semibold">Username (Tetap)</label>
                  <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($user['username']); ?>" readonly>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Nama Lengkap</label>
                  <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']); ?>" required>
                </div>
              </div>
              <div class="card-footer bg-white border-0">
                <button type="submit" name="simpan_profil" class="btn btn-primary w-100">
                  <i class="bi bi-check-circle me-1"></i> Simpan Perubahan Profil
                </button>
              </div>
            </form>
          </div>
        </div>

        <div class="col-lg-7">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white">
              <h5 class="card-title mb-0 fw-semibold"><i class="bi bi-shield-lock me-1 text-success"></i> Ubah Kata Sandi</h5>
            </div>
            <form method="POST">
              <div class="card-body">
                <?php if ($msg_pass): ?><div class="alert alert-success py-2 small"><?= htmlspecialchars($msg_pass); ?></div><?php endif; ?>
                <?php if ($err_pass): ?><div class="alert alert-danger py-2 small"><?= htmlspecialchars($err_pass); ?></div><?php endif; ?>

                <div class="mb-3">
                  <label class="form-label small fw-semibold">Kata Sandi Lama</label>
                  <input type="password" name="old_password" class="form-control" placeholder="Masukkan sandi saat ini" required>
                </div>
                <div class="row g-3">
                  <div class="col-md-6">
                    <label class="form-label small fw-semibold">Kata Sandi Baru</label>
                    <input type="password" name="new_password" class="form-control" placeholder="Minimal 6 karakter" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label small fw-semibold">Ulangi Kata Sandi Baru</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Ketik ulang sandi baru" required>
                  </div>
                </div>
              </div>
              <div class="card-footer bg-white border-0">
                <button type="submit" name="ubah_sandi" class="btn btn-success w-100">
                  <i class="bi bi-key me-1"></i> Perbarui Kata Sandi
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<?php include 'layouts/footer.php'; ?>
