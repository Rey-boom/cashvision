<?php
include 'config/auth.php';
include 'config/koneksi.php';
include_once 'config/seed_user.php';

$uid      = (int) $_SESSION['user_id'];
$role     = $_SESSION['role'] ?? 'user';
$is_owner = ($role === 'owner');
$view_all = ($is_owner && (($_GET['view'] ?? '') === 'all'));

cv_ensure_user_schema($conn);

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['muat_template'])) {
    $jml_baru = cv_seed_kategori_user($conn, $uid, true);
    if ($jml_baru > 0) {
        $msg = "Berhasil menambahkan {$jml_baru} template kategori umum ke akunmu.";
    } else {
        $msg = "Semua template kategori umum sudah ada di akunmu.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_kategori'])) {
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'pengeluaran';
    if (!in_array($type, ['pemasukan', 'pengeluaran'], true)) {
        $type = 'pengeluaran';
    }

    if ($name === '') {
        $err = 'Nama kategori wajib diisi.';
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO categories (user_id, name, type) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iss", $uid, $name, $type);
        if (mysqli_stmt_execute($stmt)) {
            $msg = 'Kategori baru berhasil ditambahkan.';
        } else {
            $err = 'Gagal menambahkan kategori.';
        }
        mysqli_stmt_close($stmt);
    }
}

if (isset($_GET['hapus'])) {
    $kat_id = (int) $_GET['hapus'];
    if ($kat_id > 0) {
        if ($is_owner && $view_all) {
            $stmt = mysqli_prepare($conn, "DELETE FROM categories WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $kat_id);
        } else {
            $stmt = mysqli_prepare($conn, "DELETE FROM categories WHERE id = ? AND user_id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $kat_id, $uid);
        }
        if ($stmt && mysqli_stmt_execute($stmt)) {
            $msg = 'Kategori berhasil dihapus.';
        } else {
            $err = 'Gagal menghapus kategori.';
        }
        if ($stmt) {
            mysqli_stmt_close($stmt);
        }
    }
}

if ($view_all) {
    $q_kat = mysqli_query($conn, "
        SELECT c.*, u.username
        FROM categories c
        LEFT JOIN users u ON c.user_id = u.id
        ORDER BY c.type ASC, c.name ASC
    ");
} else {
    $stmt_l = mysqli_prepare($conn, "SELECT * FROM categories WHERE user_id = ? ORDER BY type ASC, name ASC");
    mysqli_stmt_bind_param($stmt_l, "i", $uid);
    mysqli_stmt_execute($stmt_l);
    $q_kat = mysqli_stmt_get_result($stmt_l);
}

$page_title = 'Kategori';
include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap gap-2">
      <div>
        <h3 class="mb-0 fw-bold">Kategori Transaksi</h3>
        <small class="text-muted">Bebas tambah, hapus, atau muat ulang template kategori umum</small>
      </div>
      <div class="d-flex gap-2 flex-wrap cv-action-bar">
        <?php if ($is_owner): ?>
          <div class="btn-group btn-group-sm">
            <a href="kategori.php" class="btn <?= !$view_all ? 'btn-dark' : 'btn-outline-dark'; ?>">Kategori Saya</a>
            <a href="kategori.php?view=all" class="btn <?= $view_all ? 'btn-dark' : 'btn-outline-dark'; ?>">Semua User</a>
          </div>
        <?php endif; ?>
        <form method="POST" class="d-inline">
          <button type="submit" name="muat_template" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-magic me-1"></i> Muat Template Kategori
          </button>
        </form>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg); ?></div><?php endif; ?>
      <?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err); ?></div><?php endif; ?>

      <div class="row g-3">
        <div class="col-lg-4">
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
              <h5 class="card-title mb-0 fw-semibold">Tambah Kategori</h5>
            </div>
            <form method="POST">
              <div class="card-body">
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Nama Kategori</label>
                  <input type="text" name="name" class="form-control" placeholder="Contoh: Beasiswa / Kopi" required>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Jenis</label>
                  <select name="type" class="form-select">
                    <option value="pemasukan">Pemasukan</option>
                    <option value="pengeluaran">Pengeluaran</option>
                  </select>
                </div>
                <button type="submit" name="tambah_kategori" class="btn btn-primary w-100">
                  <i class="bi bi-plus-circle me-1"></i> Simpan Kategori
                </button>
              </div>
            </form>
          </div>
        </div>

        <div class="col-lg-8">
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
              <h5 class="card-title mb-0 fw-semibold">Daftar Kategori</h5>
            </div>
            <div class="card-body table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Nama</th>
                    <th>Jenis</th>
                    <?php if ($view_all): ?><th>Pemilik</th><?php endif; ?>
                    <th class="text-end">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if ($q_kat && mysqli_num_rows($q_kat) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($q_kat)): ?>
                      <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($row['name']); ?></td>
                        <td>
                          <span class="badge <?= $row['type'] === 'pemasukan' ? 'text-bg-success' : 'text-bg-danger'; ?>">
                            <?= ucfirst(htmlspecialchars($row['type'])); ?>
                          </span>
                        </td>
                        <?php if ($view_all): ?>
                          <td class="small text-muted">@<?= htmlspecialchars($row['username'] ?? '-'); ?></td>
                        <?php endif; ?>
                        <td class="text-end">
                          <a href="kategori.php?hapus=<?= (int) $row['id']; ?><?= $view_all ? '&view=all' : ''; ?>"
                             class="btn btn-outline-danger btn-sm"
                             onclick="return confirm('Hapus kategori ini?');">
                            <i class="bi bi-trash"></i>
                          </a>
                        </td>
                      </tr>
                    <?php endwhile; ?>
                  <?php else: ?>
                    <tr>
                      <td colspan="<?= $view_all ? 4 : 3; ?>" class="text-center text-muted py-4">
                        Belum ada kategori. Klik <strong>Muat Template Kategori</strong> atau tambah sendiri.
                      </td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<?php include 'layouts/footer.php'; ?>
