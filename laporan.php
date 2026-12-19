<?php
include 'config/auth.php';
include 'config/koneksi.php';
include 'layouts/header.php';
include 'layouts/sidebar.php';

// Default filter: awal bulan ini sampai hari ini
$tgl_awal  = $_GET['tgl_awal']  ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_awal)) {
    $tgl_awal = date('Y-m-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_akhir)) {
    $tgl_akhir = date('Y-m-d');
}

// Ambil transaksi sesuai rentang tanggal (prepared statement)
$stmt = mysqli_prepare($conn, "
    SELECT t.*, c.name AS category_name, c.type AS category_type
    FROM transactions t
    LEFT JOIN categories c ON t.category_id = c.id
    WHERE t.transaction_date BETWEEN ? AND ?
    ORDER BY t.transaction_date ASC, t.id ASC
");
mysqli_stmt_bind_param($stmt, "ss", $tgl_awal, $tgl_akhir);
mysqli_stmt_execute($stmt);
$query = mysqli_stmt_get_result($stmt);

$total_masuk  = 0;
$total_keluar = 0;
$rows = [];

while ($r = mysqli_fetch_assoc($query)) {
    $rows[] = $r;
    if ($r['category_type'] === 'pemasukan') {
        $total_masuk += (float) $r['amount'];
    } elseif ($r['category_type'] === 'pengeluaran') {
        $total_keluar += (float) $r['amount'];
    }
}
mysqli_stmt_close($stmt);

$saldo_periode = $total_masuk - $total_keluar;
?>

<style>
@media print {
  .app-header,
  .app-sidebar,
  .app-footer,
  .no-print {
    display: none !important;
  }
  .app-main {
    margin-left: 0 !important;
  }
}
</style>

<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <h3 class="mb-0">Laporan Keuangan CashVision</h3>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <!-- Form Filter -->
      <div class="card mb-3 no-print">
        <div class="card-body">
          <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
              <label class="form-label">Dari Tanggal</label>
              <input type="date" name="tgl_awal" class="form-control" value="<?= htmlspecialchars($tgl_awal); ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Sampai Tanggal</label>
              <input type="date" name="tgl_akhir" class="form-control" value="<?= htmlspecialchars($tgl_akhir); ?>" required>
            </div>
            <div class="col-md-4 d-flex gap-2 flex-wrap">
              <button type="submit" class="btn btn-primary">Filter</button>
              <a href="export_csv.php?tgl_awal=<?= urlencode($tgl_awal); ?>&tgl_akhir=<?= urlencode($tgl_akhir); ?>" class="btn btn-success">Export CSV</a>
              <button type="button" onclick="window.print()" class="btn btn-secondary">Cetak</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Ringkasan Periode -->
      <div class="row mb-3">
        <div class="col-md-4">
          <div class="card text-bg-success">
            <div class="card-body">
              <small>Pemasukan Periode</small>
              <h4 class="mb-0">Rp <?= number_format($total_masuk, 0, ',', '.'); ?></h4>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card text-bg-danger">
            <div class="card-body">
              <small>Pengeluaran Periode</small>
              <h4 class="mb-0">Rp <?= number_format($total_keluar, 0, ',', '.'); ?></h4>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card text-bg-primary">
            <div class="card-body">
              <small>Selisih / Saldo Periode</small>
              <h4 class="mb-0">Rp <?= number_format($saldo_periode, 0, ',', '.'); ?></h4>
            </div>
          </div>
        </div>
      </div>

      <!-- Tabel Laporan -->
      <div class="card">
        <div class="card-header">
          <h3 class="card-title">
            Periode: <?= htmlspecialchars($tgl_awal); ?> s/d <?= htmlspecialchars($tgl_akhir); ?>
          </h3>
        </div>
        <div class="card-body table-responsive">
          <table class="table table-bordered table-striped">
            <thead>
              <tr>
                <th style="width: 60px;">No</th>
                <th>Tanggal</th>
                <th>Kategori</th>
                <th>Jenis</th>
                <th>Keterangan</th>
                <th class="text-end">Nominal</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($rows) > 0): ?>
                <?php $no = 1; foreach ($rows as $row): ?>
                  <tr>
                    <td><?= $no++; ?></td>
                    <td><?= htmlspecialchars($row['transaction_date']); ?></td>
                    <td><?= htmlspecialchars($row['category_name'] ?? 'Tanpa Kategori'); ?></td>
                    <td><?= ucfirst(htmlspecialchars($row['category_type'] ?? '-')); ?></td>
                    <td><?= htmlspecialchars($row['description']); ?></td>
                    <td class="text-end">Rp <?= number_format($row['amount'], 0, ',', '.'); ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="6" class="text-center">Tidak ada transaksi pada rentang tanggal ini.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</main>

<?php include 'layouts/footer.php'; ?>
