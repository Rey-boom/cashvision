<?php
$current_page = basename($_SERVER['PHP_SELF']);
$is_transaksi = in_array($current_page, ['transaksi.php', 'edit_transaksi.php']);
$role         = $_SESSION['role'] ?? 'user';
$nama_user    = $_SESSION['full_name'] ?? 'Pengguna';
?>
    <!-- Sidebar Kiri -->
    <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
      <div class="sidebar-brand">
        <a href="index.php" class="brand-link">
          <span class="brand-text fw-semibold">CashVision</span>
        </a>
      </div>

      <div class="px-3 py-2 border-bottom border-secondary-subtle">
        <div class="small text-light fw-semibold text-truncate"><?= htmlspecialchars($nama_user); ?></div>
        <?php if ($role === 'owner'): ?>
          <span class="badge text-bg-warning mt-1">Owner</span>
        <?php else: ?>
          <span class="badge text-bg-info mt-1">User</span>
        <?php endif; ?>
      </div>

      <div class="sidebar-wrapper">
        <nav class="mt-2">
          <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu">
            <li class="nav-item">
              <a href="index.php" class="nav-link <?= $current_page === 'index.php' ? 'active' : ''; ?>">
                <i class="nav-icon bi bi-speedometer2"></i>
                <p>Dashboard</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="transaksi.php" class="nav-link <?= $is_transaksi ? 'active' : ''; ?>">
                <i class="nav-icon bi bi-cash-stack"></i>
                <p>Transaksi</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="kategori.php" class="nav-link <?= $current_page === 'kategori.php' ? 'active' : ''; ?>">
                <i class="nav-icon bi bi-tags"></i>
                <p>Kategori</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="anggaran.php" class="nav-link <?= $current_page === 'anggaran.php' ? 'active' : ''; ?>">
                <i class="nav-icon bi bi-pie-chart"></i>
                <p>Anggaran</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="laporan.php" class="nav-link <?= $current_page === 'laporan.php' ? 'active' : ''; ?>">
                <i class="nav-icon bi bi-file-earmark-bar-graph"></i>
                <p>Laporan</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="profil.php" class="nav-link <?= $current_page === 'profil.php' ? 'active' : ''; ?>">
                <i class="nav-icon bi bi-person-gear"></i>
                <p>Profil &amp; Sandi</p>
              </a>
            </li>

            <?php if ($role === 'owner'): ?>
              <li class="nav-item">
                <a href="users.php" class="nav-link <?= $current_page === 'users.php' ? 'active' : ''; ?>">
                  <i class="nav-icon bi bi-people"></i>
                  <p>Kelola User</p>
                </a>
              </li>
            <?php endif; ?>

            <li class="nav-item mt-3">
              <button type="button"
                      class="nav-link text-danger w-100 text-start border-0 bg-transparent"
                      data-bs-toggle="modal"
                      data-bs-target="#modalLogout">
                <i class="nav-icon bi bi-box-arrow-right"></i>
                <p>Logout</p>
              </button>
            </li>
          </ul>
        </nav>
      </div>
    </aside>
