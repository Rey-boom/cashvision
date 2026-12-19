<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$page_title = $page_title ?? 'CashVision';
$nama_hdr   = $_SESSION['full_name'] ?? 'Pengguna';
$role_hdr   = $_SESSION['role'] ?? 'user';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($page_title); ?> - CashVision</title>
  <link rel="stylesheet" href="assets/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/cashvision-responsive.css">
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
  <div class="app-wrapper">
    <!-- Header Atas -->
    <nav class="app-header navbar navbar-expand bg-body border-bottom sticky-top">
      <div class="container-fluid">
        <ul class="navbar-nav align-items-center">
          <li class="nav-item">
            <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Buka Menu">
              <i class="bi bi-list fs-4"></i>
            </a>
          </li>
          <li class="nav-item d-none d-sm-block">
            <a href="index.php" class="nav-link fw-semibold">CashVision</a>
          </li>
        </ul>

        <ul class="navbar-nav ms-auto align-items-center gap-2">
          <li class="nav-item">
            <a href="profil.php" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1">
              <i class="bi bi-person-circle"></i>
              <span class="d-none d-md-inline text-truncate" style="max-width: 150px;"><?= htmlspecialchars($nama_hdr); ?></span>
              <span class="badge <?= $role_hdr === 'owner' ? 'text-bg-warning' : 'text-bg-info'; ?>">
                <?= $role_hdr === 'owner' ? 'Owner' : 'User'; ?>
              </span>
            </a>
          </li>
        </ul>
      </div>
    </nav>
