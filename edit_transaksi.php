<?php
include 'config/auth.php';
include 'config/koneksi.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header("Location: transaksi.php");
    exit;
}

// Proses update transaksi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $category_id      = (int) $_POST['category_id'];
    $amount           = (float) $_POST['amount'];
    $transaction_date = mysqli_real_escape_string($conn, $_POST['transaction_date']);
    $description      = mysqli_real_escape_string($conn, $_POST['description']);

    if ($category_id > 0 && $amount > 0 && !empty($transaction_date)) {
        mysqli_query($conn, "
            UPDATE transactions
            SET category_id = $category_id,
                amount = $amount,
                transaction_date = '$transaction_date',
                description = '$description'
            WHERE id = $id
        ");
        header("Location: transaksi.php?status=update");
        exit;
    }
}

// Ambil data transaksi yang mau diedit
$q_trx = mysqli_query($conn, "SELECT * FROM transactions WHERE id = $id");
$trx = mysqli_fetch_assoc($q_trx);
if (!$trx) {
    header("Location: transaksi.php");
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY type ASC, name ASC");
?>

<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <h3 class="mb-0">Edit Transaksi</h3>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-md-6">
          <div class="card card-warning">
            <div class="card-header">
              <h3 class="card-title">Ubah Data Transaksi</h3>
            </div>
            <form method="POST">
              <div class="card-body">
                <div class="mb-3">
                  <label class="form-label">Tanggal</label>
                  <input type="date" name="transaction_date" class="form-control" value="<?= htmlspecialchars($trx['transaction_date']); ?>" required>
                </div>

                <div class="mb-3">
                  <label class="form-label">Kategori</label>
                  <select name="category_id" class="form-select" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                      <option value="<?= $cat['id']; ?>" <?= ((int)$cat['id'] === (int)$trx['category_id']) ? 'selected' : ''; ?>>
                        [<?= ucfirst($cat['type']); ?>] <?= htmlspecialchars($cat['name']); ?>
                      </option>
                    <?php endwhile; ?>
                  </select>
                </div>

                <div class="mb-3">
                  <label class="form-label">Nominal (Rp)</label>
                  <input type="number" name="amount" class="form-control" min="1" step="any" value="<?= htmlspecialchars($trx['amount']); ?>" required>
                </div>

                <div class="mb-3">
                  <label class="form-label">Keterangan</label>
                  <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($trx['description']); ?></textarea>
                </div>
              </div>
              <div class="card-footer d-flex gap-2">
                <button type="submit" name="update" class="btn btn-warning">Simpan Perubahan</button>
                <a href="transaksi.php" class="btn btn-secondary">Batal</a>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<?php include 'layouts/footer.php'; ?>
