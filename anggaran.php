<?php
include 'config/auth.php';
include 'config/koneksi.php';

$bulan = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) {
    $bulan = date('Y-m');
}

// Simpan / update anggaran kategori pengeluaran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_budget'])) {
    $category_id  = (int) $_POST['category_id'];
    $month_year   = $_POST['month_year'];
    $limit_amount = (float) $_POST['limit_amount'];

    if ($category_id > 0 && preg_match('/^\d{4}-\d{2}$/', $month_year) && $limit_amount > 0) {
        $stmt = mysqli_prepare($conn, "
            INSERT INTO budgets (category_id, month_year, limit_amount)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE limit_amount = VALUES(limit_amount)
        ");
        mysqli_stmt_bind_param($stmt, "isd", $category_id, $month_year, $limit_amount);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        header("Location: anggaran.php?bulan=" . urlencode($month_year) . "&status=sukses");
        exit;
    }
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Ambil kategori pengeluaran saja
$stmt_cat = mysqli_prepare($conn, "SELECT id, name FROM categories WHERE type = 'pengeluaran' ORDER BY name ASC");
mysqli_stmt_execute($stmt_cat);
$res_cat = mysqli_stmt_get_result($stmt_cat);
$expense_categories = [];
while ($c = mysqli_fetch_assoc($res_cat)) {
    $expense_categories[] = $c;
}
mysqli_stmt_close($stmt_cat);

// Ambil anggaran + realisasi pengeluaran bulan terpilih
$like_date = $bulan . '%';
$stmt_b = mysqli_prepare($conn, "
    SELECT
        b.id,
        b.category_id,
        c.name AS category_name,
        b.limit_amount,
        COALESCE((
            SELECT SUM(t.amount)
            FROM transactions t
            WHERE t.category_id = b.category_id
              AND t.transaction_date LIKE ?
        ), 0) AS terpakai
    FROM budgets b
    JOIN categories c ON b.category_id = c.id
    WHERE b.month_year = ?
    ORDER BY c.name ASC
");
mysqli_stmt_bind_param($stmt_b, "ss", $like_date, $bulan);
mysqli_stmt_execute($stmt_b);
$res_b = mysqli_stmt_get_result($stmt_b);
$budgets = [];
while ($row = mysqli_fetch_assoc($res_b)) {
    $budgets[] = $row;
}
mysqli_stmt_close($stmt_b);
?>

<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center">
      <h3 class="mb-0">Anggaran Bulanan CashVision</h3>
      <form method="GET" class="d-flex gap-2">
        <input type="month" name="bulan" class="form-control" value="<?= htmlspecialchars($bulan); ?>">
        <button type="submit" class="btn btn-outline-primary">Lihat</button>
      </form>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php if (isset($_GET['status']) && $_GET['status'] === 'sukses'): ?>
        <div class="alert alert-success">Anggaran bulanan berhasil disimpan.</div>
      <?php endif; ?>

      <div class="row">
        <!-- Form Set Anggaran -->
        <div class="col-md-4">
          <div class="card card-primary">
            <div class="card-header">
              <h3 class="card-title">Atur Batas Anggaran</h3>
            </div>
            <form method="POST">
              <div class="card-body">
                <div class="mb-3">
                  <label class="form-label">Bulan</label>
                  <input type="month" name="month_year" class="form-control" value="<?= htmlspecialchars($bulan); ?>" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Kategori Pengeluaran</label>
                  <select name="category_id" class="form-select" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($expense_categories as $cat): ?>
                      <option value="<?= $cat['id']; ?>"><?= htmlspecialchars($cat['name']); ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label">Batas Anggaran (Rp)</label>
                  <input type="number" name="limit_amount" class="form-control" min="1" step="any" placeholder="Contoh: 1000000" required>
                </div>
              </div>
              <div class="card-footer">
                <button type="submit" name="simpan_budget" class="btn btn-primary w-100">Simpan Anggaran</button>
              </div>
            </form>
          </div>
        </div>

        <!-- Monitoring Anggaran -->
        <div class="col-md-8">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">Monitoring Anggaran (<?= htmlspecialchars($bulan); ?>)</h3>
            </div>
            <div class="card-body">
              <?php if (count($budgets) > 0): ?>
                <?php foreach ($budgets as $b): ?>
                  <?php
                    $limit   = (float) $b['limit_amount'];
                    $used    = (float) $b['terpakai'];
                    $pct     = $limit > 0 ? ($used / $limit) * 100 : 0;
                    $bar_pct = min(100, $pct);
                    $bar_cls = $pct >= 100 ? 'bg-danger' : ($pct >= 80 ? 'bg-warning' : 'bg-success');
                  ?>
                  <div class="mb-4">
                    <div class="d-flex justify-content-between mb-1">
                      <strong><?= htmlspecialchars($b['category_name']); ?></strong>
                      <span>
                        Rp <?= number_format($used, 0, ',', '.'); ?> / Rp <?= number_format($limit, 0, ',', '.'); ?>
                        (<?= number_format($pct, 1); ?>%)
                      </span>
                    </div>
                    <div class="progress" style="height: 20px;">
                      <div class="progress-bar <?= $bar_cls; ?>" style="width: <?= $bar_pct; ?>%;"></div>
                    </div>
                    <?php if ($pct >= 100): ?>
                      <small class="text-danger fw-semibold">Over budget! Pengeluaran sudah melewati batas.</small>
                    <?php elseif ($pct >= 80): ?>
                      <small class="text-warning fw-semibold">Hampir habis (di atas 80%).</small>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <p class="text-center text-muted mb-0">Belum ada anggaran yang diatur untuk bulan ini.</p>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<?php include 'layouts/footer.php'; ?>
