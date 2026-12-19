<?php
include 'config/auth.php';
include 'config/koneksi.php';
include_once 'config/motivasi.php';

$nama_user = $_SESSION['full_name'] ?? 'Pengguna';
$role      = $_SESSION['role'] ?? 'user';
$is_owner  = ($role === 'owner');
$user_id   = (int) $_SESSION['user_id'];

// Cek apakah tabel transactions punya kolom user_id
$has_user_id = false;
$q_col = @mysqli_query($conn, "SHOW COLUMNS FROM transactions LIKE 'user_id'");
if ($q_col && mysqli_num_rows($q_col) > 0) {
    $has_user_id = true;
}

// Scope data: User selalu 'mine'; Owner default 'ecosystem' (pengawasan), bisa pindah ke 'mine'
$scope = 'mine';
if ($is_owner) {
    $scope = (($_GET['scope'] ?? 'ecosystem') === 'mine') ? 'mine' : 'ecosystem';
}

$where_trx = '';
if (!$is_owner) {
    if ($has_user_id) {
        $where_trx = " WHERE t.user_id = {$user_id} ";
    }
} elseif ($scope === 'mine' && $has_user_id) {
    $where_trx = " WHERE t.user_id = {$user_id} ";
}

// Total sesuai scope aktif
$q_total = mysqli_query($conn, "
    SELECT
      COALESCE(SUM(CASE WHEN c.type = 'pemasukan' THEN t.amount ELSE 0 END), 0) AS total_masuk,
      COALESCE(SUM(CASE WHEN c.type = 'pengeluaran' THEN t.amount ELSE 0 END), 0) AS total_keluar,
      COUNT(t.id) AS total_trx
    FROM transactions t
    LEFT JOIN categories c ON t.category_id = c.id
    {$where_trx}
");
$d_total      = mysqli_fetch_assoc($q_total);
$total_masuk  = (float) ($d_total['total_masuk'] ?? 0);
$total_keluar = (float) ($d_total['total_keluar'] ?? 0);
$saldo        = $total_masuk - $total_keluar;
$total_trx    = (int) ($d_total['total_trx'] ?? 0);

// Statistik ekosistem & interaksi khusus Owner
$total_users      = 1;
$user_aktif_trx   = 0;
$user_belum_isi   = 0;
$user_defisit     = 0;
$owner_users_rows = null;

if ($is_owner) {
    $q_u = @mysqli_query($conn, "SELECT COUNT(*) AS jml FROM users");
    if ($q_u && $ru = mysqli_fetch_assoc($q_u)) {
        $total_users = (int) ($ru['jml'] ?? 1);
    }

    if ($has_user_id) {
        $owner_users_rows = @mysqli_query($conn, "
            SELECT
              u.id,
              u.username,
              u.full_name,
              u.role,
              COUNT(t.id) AS jml_trx,
              COALESCE(SUM(CASE WHEN c.type = 'pemasukan' THEN t.amount ELSE 0 END), 0) AS masuk_u,
              COALESCE(SUM(CASE WHEN c.type = 'pengeluaran' THEN t.amount ELSE 0 END), 0) AS keluar_u
            FROM users u
            LEFT JOIN transactions t ON t.user_id = u.id
            LEFT JOIN categories c ON t.category_id = c.id
            WHERE u.role != 'owner'
            GROUP BY u.id, u.username, u.full_name, u.role
            ORDER BY u.id DESC
            LIMIT 6
        ");

        $q_rekap_u = @mysqli_query($conn, "
            SELECT
              SUM(CASE WHEN sub.jml_trx > 0 THEN 1 ELSE 0 END) AS aktif,
              SUM(CASE WHEN sub.jml_trx = 0 THEN 1 ELSE 0 END) AS kosong,
              SUM(CASE WHEN (sub.masuk_u - sub.keluar_u) < 0 THEN 1 ELSE 0 END) AS defisit
            FROM (
              SELECT
                u.id,
                COUNT(t.id) AS jml_trx,
                COALESCE(SUM(CASE WHEN c.type = 'pemasukan' THEN t.amount ELSE 0 END), 0) AS masuk_u,
                COALESCE(SUM(CASE WHEN c.type = 'pengeluaran' THEN t.amount ELSE 0 END), 0) AS keluar_u
              FROM users u
              LEFT JOIN transactions t ON t.user_id = u.id
              LEFT JOIN categories c ON t.category_id = c.id
              WHERE u.role != 'owner'
              GROUP BY u.id
            ) AS sub
        ");
        if ($q_rekap_u && $rr = mysqli_fetch_assoc($q_rekap_u)) {
            $user_aktif_trx = (int) ($rr['aktif'] ?? 0);
            $user_belum_isi = (int) ($rr['kosong'] ?? 0);
            $user_defisit   = (int) ($rr['defisit'] ?? 0);
        }
    }
}

// Motivasi dinamis (dibedakan antara Owner dan User)
if ($is_owner) {
    $motivasi = cv_build_motivasi_owner(
        $total_masuk,
        $total_keluar,
        $total_users,
        $scope === 'mine' ? 'mine' : 'all'
    );
} else {
    $motivasi = cv_build_motivasi($total_masuk, $total_keluar, 'dashboard_' . $user_id);
}

// Data doughnut pengeluaran per kategori
$where_kat = $where_trx === ''
    ? " WHERE c.type = 'pengeluaran' "
    : $where_trx . " AND c.type = 'pengeluaran' ";

$q_kat = mysqli_query($conn, "
    SELECT c.name, SUM(t.amount) AS total
    FROM transactions t
    JOIN categories c ON t.category_id = c.id
    {$where_kat}
    GROUP BY c.id, c.name
    ORDER BY total DESC
");
$kat_labels = [];
$kat_values = [];
while ($k = mysqli_fetch_assoc($q_kat)) {
    $kat_labels[] = $k['name'];
    $kat_values[] = (float) $k['total'];
}

// 5 transaksi terakhir
$join_user = $has_user_id ? " LEFT JOIN users u ON t.user_id = u.id " : " ";
$sel_user  = $has_user_id ? " , u.username AS owner_username " : " ";

$q_last = mysqli_query($conn, "
    SELECT t.transaction_date, t.description, t.amount, c.name AS category_name, c.type AS category_type {$sel_user}
    FROM transactions t
    LEFT JOIN categories c ON t.category_id = c.id
    {$join_user}
    {$where_trx}
    ORDER BY t.transaction_date DESC, t.id DESC
    LIMIT 5
");

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap gap-2">
      <div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <h3 class="mb-0 fw-bold">Halo, <?= htmlspecialchars($nama_user); ?>!</h3>
          <?php if ($is_owner): ?>
            <span class="badge text-bg-warning">Super User / Pengawas</span>
          <?php else: ?>
            <span class="badge text-bg-info">User</span>
          <?php endif; ?>
        </div>
        <small class="text-muted">
          <?= $is_owner
            ? ($scope === 'mine'
                ? 'Mode Pribadi: menampilkan catatan akun Owner saja'
                : 'Mode Monitoring: menjaga interaksi, status akun user, dan kesehatan sistem CashVision')
            : 'Ringkasan arus kas & performa keuangan CashVision kamu'; ?>
        </small>
      </div>
      <div class="d-flex gap-2 flex-wrap cv-action-bar">
        <?php if ($is_owner): ?>
          <a href="users.php" class="btn btn-warning btn-sm shadow-sm text-dark fw-semibold">
            <i class="bi bi-people me-1"></i> Kelola User
          </a>
          <a href="laporan.php" class="btn btn-dark btn-sm shadow-sm">
            <i class="bi bi-file-earmark-bar-graph me-1"></i> Audit Laporan
          </a>
          <?php if ($has_user_id): ?>
            <div class="btn-group btn-group-sm" role="group">
              <a href="index.php?scope=ecosystem" class="btn <?= $scope === 'ecosystem' ? 'btn-primary' : 'btn-outline-primary'; ?>">Monitoring</a>
              <a href="index.php?scope=mine" class="btn <?= $scope === 'mine' ? 'btn-primary' : 'btn-outline-primary'; ?>">Catatan Owner</a>
            </div>
          <?php endif; ?>
        <?php else: ?>
          <a href="transaksi.php" class="btn btn-primary btn-sm shadow-sm">
            <i class="bi bi-plus-circle me-1"></i> Tambah Transaksi
          </a>
          <a href="anggaran.php" class="btn btn-outline-warning btn-sm text-dark">
            <i class="bi bi-pie-chart me-1"></i> Cek Anggaran
          </a>
          <a href="laporan.php" class="btn btn-success btn-sm shadow-sm">
            <i class="bi bi-file-earmark-arrow-down me-1"></i> Laporan
          </a>
          <a href="profil.php" class="btn btn-outline-dark btn-sm">
            <i class="bi bi-person-gear me-1"></i> Akun
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php if (isset($_GET['error']) && $_GET['error'] === 'akses_ditolak'): ?>
        <div class="alert alert-danger alert-dismissible fade show">
          Akses ditolak: halaman Kelola User hanya bisa dibuka oleh <strong>Owner</strong>.
        </div>
      <?php endif; ?>

      <!-- Banner Motivasi / Radar Dinamis -->
      <div class="card border-0 shadow-sm mb-4 text-white" style="background: <?= $motivasi['warna']; ?>;">
        <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
          <div>
            <span class="badge bg-white bg-opacity-25 text-white mb-2"><?= htmlspecialchars($motivasi['badge']); ?></span>
            <h4 class="fw-bold mb-1"><?= htmlspecialchars($motivasi['judul']); ?></h4>
            <p class="mb-0" style="max-width: 720px; opacity: 0.95;"><?= htmlspecialchars($motivasi['teks']); ?></p>
          </div>
          <a href="<?= $is_owner ? 'users.php' : 'profil.php'; ?>" class="btn btn-light btn-sm fw-semibold">
            <?= $is_owner ? 'Audit Akun User' : 'Lihat Ringkasan Akun'; ?>
          </a>
        </div>
      </div>

      <!-- Kartu Ringkasan -->
      <?php if ($is_owner && $scope === 'ecosystem'): ?>
        <div class="row g-3 mb-4">
          <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm border-start border-4 border-warning h-100">
              <div class="card-body">
                <div class="text-muted small">Akun Terdaftar</div>
                <h3 class="fw-bold text-dark mb-0 mt-1 cv-kpi-value"><?= $total_users; ?> user</h3>
                <small class="text-muted">Akses pengawasan penuh</small>
              </div>
            </div>
          </div>
          <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm border-start border-4 border-success h-100">
              <div class="card-body">
                <div class="text-muted small">User Aktif Mencatat</div>
                <h3 class="fw-bold text-success mb-0 mt-1 cv-kpi-value"><?= $user_aktif_trx; ?> user</h3>
                <small class="text-muted"><?= $total_trx; ?> log transaksi</small>
              </div>
            </div>
          </div>
          <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm border-start border-4 border-secondary h-100">
              <div class="card-body">
                <div class="text-muted small">Akun Baru / Kosong</div>
                <h3 class="fw-bold text-secondary mb-0 mt-1 cv-kpi-value"><?= $user_belum_isi; ?> user</h3>
                <small class="text-muted">Siap diisi user</small>
              </div>
            </div>
          </div>
          <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm border-start border-4 border-danger h-100">
              <div class="card-body">
                <div class="text-muted small">Perlu Perhatian</div>
                <h3 class="fw-bold text-danger mb-0 mt-1 cv-kpi-value"><?= $user_defisit; ?> user</h3>
                <small class="text-muted">Defisit arus kas</small>
              </div>
            </div>
          </div>
        </div>
      <?php else: ?>
        <div class="row g-3 mb-4">
          <div class="<?= $is_owner ? 'col-md-3 col-6' : 'col-md-4'; ?>">
            <div class="card border-0 shadow-sm border-start border-4 border-success h-100">
              <div class="card-body">
                <div class="text-muted small">Total Pemasukan</div>
                <h3 class="fw-bold text-success mb-0 mt-1 cv-kpi-value">Rp <?= number_format($total_masuk, 0, ',', '.'); ?></h3>
              </div>
            </div>
          </div>
          <div class="<?= $is_owner ? 'col-md-3 col-6' : 'col-md-4'; ?>">
            <div class="card border-0 shadow-sm border-start border-4 border-danger h-100">
              <div class="card-body">
                <div class="text-muted small">Total Pengeluaran</div>
                <h3 class="fw-bold text-danger mb-0 mt-1 cv-kpi-value">Rp <?= number_format($total_keluar, 0, ',', '.'); ?></h3>
              </div>
            </div>
          </div>
          <div class="<?= $is_owner ? 'col-md-3 col-6' : 'col-md-4'; ?>">
            <div class="card border-0 shadow-sm border-start border-4 border-primary h-100">
              <div class="card-body">
                <div class="text-muted small">Saldo Bersih</div>
                <h3 class="fw-bold text-primary mb-0 mt-1 cv-kpi-value">Rp <?= number_format($saldo, 0, ',', '.'); ?></h3>
              </div>
            </div>
          </div>
          <?php if ($is_owner): ?>
            <div class="col-md-3 col-6">
              <div class="card border-0 shadow-sm border-start border-4 border-warning h-100">
                <div class="card-body">
                  <div class="text-muted small">Akun Terdaftar</div>
                  <h3 class="fw-bold text-dark mb-0 mt-1 cv-kpi-value"><?= $total_users; ?> user</h3>
                  <small class="text-muted">Akses penuh sistem</small>
                </div>
              </div>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <!-- Grafik Ganda -->
      <div class="row g-3 mb-4">
        <div class="col-lg-7">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white">
              <h5 class="card-title mb-0 fw-semibold">
                <?= ($is_owner && $scope === 'ecosystem') ? 'Audit Arus Kas Ekosistem' : 'Pemasukan vs Pengeluaran'; ?>
              </h5>
            </div>
            <div class="card-body">
              <div class="cv-chart-box">
                <canvas id="barChart"></canvas>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white">
              <h5 class="card-title mb-0 fw-semibold">Komposisi Pengeluaran</h5>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
              <?php if (count($kat_labels) > 0): ?>
                <div class="cv-chart-box cv-chart-box--donut">
                  <canvas id="doughnutChart"></canvas>
                </div>
              <?php else: ?>
                <p class="text-muted mb-0">Belum ada data pengeluaran untuk ditampilkan.</p>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Tabel Interaksi User (Khusus Owner di Mode Monitoring) -->
      <?php if ($is_owner && $scope === 'ecosystem' && $owner_users_rows): ?>
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0 fw-semibold">Status Interaksi Akun User</h5>
            <a href="users.php" class="btn btn-outline-dark btn-sm">Kelola User</a>
          </div>
          <div class="card-body table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>User</th>
                  <th>Jumlah Log</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (mysqli_num_rows($owner_users_rows) > 0): ?>
                  <?php while ($u = mysqli_fetch_assoc($owner_users_rows)): ?>
                    <?php
                      $jml_u   = (int) ($u['jml_trx'] ?? 0);
                      $saldo_u = (float) ($u['masuk_u'] ?? 0) - (float) ($u['keluar_u'] ?? 0);
                    ?>
                    <tr>
                      <td>
                        <div class="fw-semibold"><?= htmlspecialchars($u['full_name']); ?></div>
                        <small class="text-muted">@<?= htmlspecialchars($u['username']); ?></small>
                      </td>
                      <td><?= $jml_u; ?> transaksi</td>
                      <td>
                        <?php if ($jml_u === 0): ?>
                          <span class="badge text-bg-secondary">Belum Diisi</span>
                        <?php elseif ($saldo_u < 0): ?>
                          <span class="badge text-bg-danger">Defisit</span>
                        <?php else: ?>
                          <span class="badge text-bg-success">Sehat</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="3" class="text-center text-muted py-3">Belum ada akun user terdaftar.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>

      <!-- 5 Transaksi Terakhir -->
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
          <h5 class="card-title mb-0 fw-semibold">5 Transaksi Terakhir</h5>
          <a href="transaksi.php" class="btn btn-outline-primary btn-sm">Lihat Semua</a>
        </div>
        <div class="card-body table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Tanggal</th>
                <?php if ($is_owner && $has_user_id && $scope === 'ecosystem'): ?><th>Akun</th><?php endif; ?>
                <th>Kategori</th>
                <th>Keterangan</th>
                <th class="text-end">Nominal</th>
              </tr>
            </thead>
            <tbody>
              <?php if (mysqli_num_rows($q_last) > 0): ?>
                <?php while ($r = mysqli_fetch_assoc($q_last)): ?>
                  <tr>
                    <td><?= htmlspecialchars($r['transaction_date']); ?></td>
                    <?php if ($is_owner && $has_user_id && $scope === 'ecosystem'): ?>
                      <td class="small text-muted">@<?= htmlspecialchars($r['owner_username'] ?? '-'); ?></td>
                    <?php endif; ?>
                    <td>
                      <span class="badge <?= ($r['category_type'] ?? '') === 'pemasukan' ? 'text-bg-success' : 'text-bg-danger'; ?>">
                        <?= htmlspecialchars($r['category_name'] ?? 'Tanpa Kategori'); ?>
                      </span>
                    </td>
                    <td><?= htmlspecialchars($r['description']); ?></td>
                    <td class="text-end fw-semibold <?= ($r['category_type'] ?? '') === 'pemasukan' ? 'text-success' : 'text-danger'; ?>">
                      <?= ($r['category_type'] ?? '') === 'pemasukan' ? '+' : '-'; ?>
                      Rp <?= number_format($r['amount'], 0, ',', '.'); ?>
                    </td>
                  </tr>
                <?php endwhile; ?>
              <?php else: ?>
                <tr>
                  <td colspan="<?= ($is_owner && $has_user_id && $scope === 'ecosystem') ? 5 : 4; ?>" class="text-center text-muted py-4">
                    Belum ada transaksi tercatat.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  const ctxBar = document.getElementById('barChart');
  if (ctxBar) {
    new Chart(ctxBar, {
      type: 'bar',
      data: {
        labels: ['Pemasukan', 'Pengeluaran', 'Saldo Bersih'],
        datasets: [{
          label: 'Nominal (Rp)',
          data: [<?= $total_masuk; ?>, <?= $total_keluar; ?>, <?= max(0, $saldo); ?>],
          backgroundColor: ['#10b981', '#ef4444', '#0ea5e9'],
          borderRadius: 8
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
      }
    });
  }

  const ctxDoughnut = document.getElementById('doughnutChart');
  if (ctxDoughnut) {
    new Chart(ctxDoughnut, {
      type: 'doughnut',
      data: {
        labels: <?= json_encode($kat_labels); ?>,
        datasets: [{
          data: <?= json_encode($kat_values); ?>,
          backgroundColor: ['#ef4444', '#f59e0b', '#0ea5e9', '#8b5cf6', '#10b981', '#ec4899', '#64748b'],
          borderWidth: 2
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '62%',
        plugins: { legend: { position: 'bottom' } }
      }
    });
  }

  // Jadikan Dashboard sebagai lapisan terakhir riwayat navigasi (tanpa keluar lewat tombol Back)
  (function () {
    if (window.history && window.history.pushState) {
      window.history.pushState({ cashvisionDashboard: true }, "", window.location.href);

      window.addEventListener("popstate", function () {
        window.history.pushState({ cashvisionDashboard: true }, "", window.location.href);
      });
    }
  })();
</script>

<?php include 'layouts/footer.php'; ?>
