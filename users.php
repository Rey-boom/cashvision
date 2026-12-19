<?php
include 'config/auth.php';
include 'config/koneksi.php';

// Blokir akses jika bukan owner
if (($_SESSION['role'] ?? 'user') !== 'owner') {
    header("Location: index.php?error=akses_ditolak");
    exit;
}

// Ubah role user (kecuali diri sendiri)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_role'])) {
    $target_id = (int) $_POST['user_id'];
    $new_role  = $_POST['role'] === 'owner' ? 'owner' : 'user';

    if ($target_id > 0 && $target_id !== (int) $_SESSION['user_id']) {
        $stmt = mysqli_prepare($conn, "UPDATE users SET role = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $new_role, $target_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    header("Location: users.php?status=role_updated");
    exit;
}

// Hapus user (kecuali diri sendiri)
if (isset($_GET['hapus'])) {
    $target_id = (int) $_GET['hapus'];
    if ($target_id > 0 && $target_id !== (int) $_SESSION['user_id']) {
        $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $target_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    header("Location: users.php?status=deleted");
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

$result = mysqli_query($conn, "SELECT id, username, full_name, role, created_at FROM users ORDER BY id ASC");
$users  = [];
while ($row = mysqli_fetch_assoc($result)) {
    $users[] = $row;
}
?>

<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <h3 class="mb-0">Kelola User (Khusus Owner)</h3>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php if (isset($_GET['status']) && $_GET['status'] === 'role_updated'): ?>
        <div class="alert alert-info">Role pengguna berhasil diperbarui.</div>
      <?php elseif (isset($_GET['status']) && $_GET['status'] === 'deleted'): ?>
        <div class="alert alert-warning">Pengguna berhasil dihapus.</div>
      <?php endif; ?>

      <div class="card">
        <div class="card-header">
          <h3 class="card-title">Daftar Akun Terdaftar</h3>
        </div>
        <div class="card-body table-responsive">
          <table class="table table-bordered table-striped align-middle">
            <thead>
              <tr>
                <th style="width: 60px;">ID</th>
                <th>Nama Lengkap</th>
                <th>Username</th>
                <th>Role</th>
                <th>Terdaftar</th>
                <th style="width: 240px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($users as $u): ?>
                <tr>
                  <td><?= (int) $u['id']; ?></td>
                  <td><?= htmlspecialchars($u['full_name']); ?></td>
                  <td><?= htmlspecialchars($u['username']); ?></td>
                  <td>
                    <?php if ($u['role'] === 'owner'): ?>
                      <span class="badge text-bg-warning">Owner</span>
                    <?php else: ?>
                      <span class="badge text-bg-info">User</span>
                    <?php endif; ?>
                  </td>
                  <td><?= htmlspecialchars($u['created_at']); ?></td>
                  <td>
                    <?php if ((int) $u['id'] === (int) $_SESSION['user_id']): ?>
                      <span class="text-muted small">Akun aktif kamu</span>
                    <?php else: ?>
                      <form method="POST" class="d-inline-flex gap-1">
                        <input type="hidden" name="user_id" value="<?= (int) $u['id']; ?>">
                        <select name="role" class="form-select form-select-sm" style="width: 105px;">
                          <option value="user" <?= $u['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                          <option value="owner" <?= $u['role'] === 'owner' ? 'selected' : ''; ?>>Owner</option>
                        </select>
                        <button type="submit" name="ubah_role" class="btn btn-sm btn-primary">Simpan</button>
                      </form>
                      <a href="users.php?hapus=<?= (int) $u['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus user ini?')">Hapus</a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</main>

<?php include 'layouts/footer.php'; ?>
