<?php
include 'config/auth.php';
include 'config/koneksi.php';

// Proses simpan transaksi baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    $category_id      = (int) $_POST['category_id'];
    $amount           = (float) $_POST['amount'];
    $transaction_date = mysqli_real_escape_string($conn, $_POST['transaction_date']);
    $description      = mysqli_real_escape_string($conn, $_POST['description']);

    if ($category_id > 0 && $amount > 0 && !empty($transaction_date)) {
        mysqli_query($conn, "
            INSERT INTO transactions (category_id, amount, description, transaction_date)
            VALUES ($category_id, $amount, '$description', '$transaction_date')
        ");
        header("Location: transaksi.php?status=sukses");
        exit;
    }
}

// Proses hapus transaksi
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM transactions WHERE id = $id");
    header("Location: transaksi.php?status=hapus");
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Ambil daftar kategori untuk dropdown
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY type ASC, name ASC");

// Ambil daftar transaksi
$transactions = mysqli_query($conn, "
    SELECT t.*, c.name AS category_name, c.type AS category_type
    FROM transactions t
    LEFT JOIN categories c ON t.category_id = c.id
    ORDER BY t.transaction_date DESC, t.id DESC
");
?>

<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <h3 class="mb-0">Transaksi CashVision</h3>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php if (isset($_GET['status']) && $_GET['status'] === 'sukses'): ?>
        <div class="alert alert-success">Transaksi berhasil disimpan.</div>
      <?php elseif (isset($_GET['status']) && $_GET['status'] === 'update'): ?>
        <div class="alert alert-info">Transaksi berhasil diperbarui.</div>
      <?php elseif (isset($_GET['status']) && $_GET['status'] === 'hapus'): ?>
        <div class="alert alert-warning">Transaksi berhasil dihapus.</div>
      <?php endif; ?>

      <div class="row">
        <!-- Form Tambah Transaksi -->
        <div class="col-md-4">
          <div class="card card-primary">
            <div class="card-header">
              <h3 class="card-title">Tambah Transaksi</h3>
            </div>
            <form method="POST">
              <div class="card-body">
                <div class="mb-3">
                  <label class="form-label">Tanggal</label>
                  <input type="date" name="transaction_date" class="form-control" value="<?= date('Y-m-d'); ?>" required>
                </div>

                <div class="mb-3">
                  <label class="form-label">Kategori</label>
                  <select name="category_id" class="form-select" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                      <option value="<?= $cat['id']; ?>">
                        [<?= ucfirst($cat['type']); ?>] <?= htmlspecialchars($cat['name']); ?>
                      </option>
                    <?php endwhile; ?>
                  </select>
                </div>

                <div class="mb-3">
                  <label class="form-label">Nominal (Rp)</label>
                  <input type="number" name="amount" class="form-control" min="1" step="any" placeholder="Contoh: 50000" required>
                </div>

                <div class="mb-3">
                  <label class="form-label">Keterangan</label>
                  <textarea name="description" class="form-control" rows="2" placeholder="Opsional"></textarea>
                </div>
              </div>
              <div class="card-footer">
                <button type="submit" name="simpan" class="btn btn-primary w-100">Simpan</button>
              </div>
            </form>
          </div>
        </div>

        <!-- Tabel Riwayat Transaksi -->
        <div class="col-md-8">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">Riwayat Transaksi</h3>
            </div>
            <div class="card-body table-responsive">
              <table class="table table-bordered table-striped">
                <thead>
                  <tr>
                    <th>Tanggal</th>
                    <th>Kategori</th>
                    <th>Keterangan</th>
                    <th>Nominal</th>
                    <th>Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (mysqli_num_rows($transactions) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($transactions)): ?>
                      <tr>
                        <td><?= htmlspecialchars($row['transaction_date']); ?></td>
                        <td>
                          <?php if ($row['category_type'] === 'pemasukan'): ?>
                            <span class="badge text-bg-success">Pemasukan</span>
                          <?php else: ?>
                            <span class="badge text-bg-danger">Pengeluaran</span>
                          <?php endif; ?>
                          <?= htmlspecialchars($row['category_name'] ?? 'Tanpa Kategori'); ?>
                        </td>
                        <td><?= htmlspecialchars($row['description']); ?></td>
                        <td>Rp <?= number_format($row['amount'], 0, ',', '.'); ?></td>
                        <td class="text-nowrap">
                          <a href="edit_transaksi.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                          <a href="transaksi.php?hapus=<?= $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus transaksi ini?')">Hapus</a>
                        </td>
                      </tr>
                    <?php endwhile; ?>
                  <?php else: ?>
                    <tr>
                      <td colspan="5" class="text-center">Belum ada transaksi.</td>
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
