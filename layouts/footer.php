<?php
include_once __DIR__ . '/../config/motivasi.php';

$role_footer = $_SESSION['role'] ?? 'user';
$is_owner_f  = ($role_footer === 'owner');
$uid_footer  = (int) ($_SESSION['user_id'] ?? 0);

$masuk_f  = 0.0;
$keluar_f = 0.0;

if (isset($conn) && $conn instanceof mysqli) {
    $has_uid_trx = false;
    $q_col_t = @mysqli_query($conn, "SHOW COLUMNS FROM `transactions` LIKE 'user_id'");
    if ($q_col_t && mysqli_num_rows($q_col_t) > 0) {
        $has_uid_trx = true;
    }

    if ($is_owner_f) {
        $sql_f = "
            SELECT
              COALESCE(SUM(CASE WHEN c.type = 'pemasukan' THEN t.amount ELSE 0 END), 0) AS masuk,
              COALESCE(SUM(CASE WHEN c.type = 'pengeluaran' THEN t.amount ELSE 0 END), 0) AS keluar
            FROM transactions t
            LEFT JOIN categories c ON t.category_id = c.id
        ";
        $q_cek_saldo = @mysqli_query($conn, $sql_f);
        if ($q_cek_saldo && $row_saldo = mysqli_fetch_assoc($q_cek_saldo)) {
            $masuk_f  = (float) ($row_saldo['masuk'] ?? 0);
            $keluar_f = (float) ($row_saldo['keluar'] ?? 0);
        }
    } elseif ($has_uid_trx && $uid_footer > 0) {
        $stmt_f = @mysqli_prepare($conn, "
            SELECT
              COALESCE(SUM(CASE WHEN c.type = 'pemasukan' THEN t.amount ELSE 0 END), 0) AS masuk,
              COALESCE(SUM(CASE WHEN c.type = 'pengeluaran' THEN t.amount ELSE 0 END), 0) AS keluar
            FROM transactions t
            LEFT JOIN categories c ON t.category_id = c.id
            WHERE t.user_id = ?
        ");
        if ($stmt_f) {
            mysqli_stmt_bind_param($stmt_f, "i", $uid_footer);
            mysqli_stmt_execute($stmt_f);
            $res_f = mysqli_stmt_get_result($stmt_f);
            if ($res_f && $row_saldo = mysqli_fetch_assoc($res_f)) {
                $masuk_f  = (float) ($row_saldo['masuk'] ?? 0);
                $keluar_f = (float) ($row_saldo['keluar'] ?? 0);
            }
            mysqli_stmt_close($stmt_f);
        }
    }
}

if ($is_owner_f && function_exists('cv_build_motivasi_owner')) {
    $cnt_u = 1;
    if (isset($conn) && $conn instanceof mysqli) {
        $q_cu = @mysqli_query($conn, "SELECT COUNT(*) AS jml FROM users");
        if ($q_cu && $rcu = mysqli_fetch_assoc($q_cu)) {
            $cnt_u = max(1, (int) ($rcu['jml'] ?? 1));
        }
    }
    $logout_insight = cv_build_motivasi_owner($masuk_f, $keluar_f, $cnt_u, 'logout');
} else {
    $logout_insight = cv_build_motivasi($masuk_f, $keluar_f, 'logout_' . $uid_footer);
}
?>
      <!-- Footer -->
      <footer class="app-footer">
        <div class="float-end d-none d-sm-inline">
          <?= $is_owner_f ? 'CashVision Owner Console' : 'CashVision Local Edition'; ?>
        </div>
        <strong>Copyright &copy; <?= date('Y'); ?> CashVision.</strong> All rights reserved.
      </footer>
    </div>

    <!-- Modal Konfirmasi Logout -->
    <div class="modal fade" id="modalLogout" tabindex="-1" aria-labelledby="modalLogoutLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
          <div class="modal-header border-0 pb-0">
            <h5 class="modal-title fw-bold" id="modalLogoutLabel">
              <i class="bi bi-box-arrow-right text-danger me-1"></i> Konfirmasi Keluar
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body small">
            <div class="p-2 rounded-3 mb-2 text-primary-emphasis" style="background: rgba(13, 110, 253, 0.08); border-left: 3px solid <?= $is_owner_f ? '#4338ca' : '#0d6efd'; ?>;">
              <span class="badge text-bg-secondary mb-1"><?= htmlspecialchars($logout_insight['badge']); ?></span>
              <div class="fw-semibold"><i class="bi bi-sparkles me-1"></i><?= htmlspecialchars($logout_insight['judul']); ?></div>
              <div class="mt-1"><em>"<?= htmlspecialchars($logout_insight['teks']); ?>"</em></div>
            </div>
            <p class="text-muted mb-0">
              Yakin ingin keluar dari akun <strong>CashVision</strong>? Kamu perlu login kembali untuk mengakses dashboard.
            </p>
          </div>
          <div class="modal-footer border-0 pt-0">
            <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
            <a href="logout.php" id="btnConfirmLogout" class="btn btn-danger btn-sm">Ya, Keluar</a>
          </div>
        </div>
      </div>
    </div>

    <script src="assets/dist/js/adminlte.min.js"></script>
    <script>
      (function () {
        const triggers = document.querySelectorAll('[data-bs-target="#modalLogout"]');
        const modalEl  = document.getElementById('modalLogout');
        const pesan    = <?= json_encode($logout_insight['judul'] . ' - ' . $logout_insight['teks']); ?>;

        function ensureBootstrapModal(cb) {
          if (window.bootstrap && window.bootstrap.Modal) {
            cb(window.bootstrap.Modal);
            return;
          }
          const s = document.createElement('script');
          s.src = 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js';
          s.onload = function () {
            cb(window.bootstrap && window.bootstrap.Modal ? window.bootstrap.Modal : null);
          };
          s.onerror = function () { cb(null); };
          document.body.appendChild(s);
        }

        triggers.forEach(function (btn) {
          btn.addEventListener('click', function (e) {
            e.preventDefault();
            ensureBootstrapModal(function (ModalClass) {
              if (ModalClass && modalEl) {
                ModalClass.getOrCreateInstance(modalEl).show();
              } else if (confirm(pesan + '\n\nYakin ingin keluar dari CashVision?')) {
                window.location.href = 'logout.php';
              }
            });
          });
        });
      })();
    </script>
  </body>
</html>
