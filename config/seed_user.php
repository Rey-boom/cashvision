<?php
function cv_ensure_user_schema(mysqli $conn): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $tables = ['categories', 'transactions', 'budgets'];
    foreach ($tables as $tbl) {
        $cek_tbl = @mysqli_query($conn, "SHOW TABLES LIKE '{$tbl}'");
        if (!$cek_tbl || mysqli_num_rows($cek_tbl) === 0) {
            continue;
        }

        $cek_col = @mysqli_query($conn, "SHOW COLUMNS FROM `{$tbl}` LIKE 'user_id'");
        if (!$cek_col || mysqli_num_rows($cek_col) === 0) {
            @mysqli_query($conn, "ALTER TABLE `{$tbl}` ADD COLUMN `user_id` INT NULL AFTER `id`");
            @mysqli_query($conn, "ALTER TABLE `{$tbl}` ADD INDEX `idx_{$tbl}_user` (`user_id`)");
        }
    }
}

function cv_seed_kategori_user(mysqli $conn, int $user_id, bool $force = false): int
{
    if ($user_id <= 0) {
        return 0;
    }

    cv_ensure_user_schema($conn);

    $cek_col = @mysqli_query($conn, "SHOW COLUMNS FROM `categories` LIKE 'user_id'");
    if (!$cek_col || mysqli_num_rows($cek_col) === 0) {
        return 0;
    }

    if (!$force) {
        $stmt_cek = mysqli_prepare($conn, "SELECT COUNT(*) AS jml FROM categories WHERE user_id = ?");
        if (!$stmt_cek) {
            return 0;
        }
        mysqli_stmt_bind_param($stmt_cek, "i", $user_id);
        mysqli_stmt_execute($stmt_cek);
        $res_cek = mysqli_stmt_get_result($stmt_cek);
        $row_cek = $res_cek ? mysqli_fetch_assoc($res_cek) : null;
        mysqli_stmt_close($stmt_cek);

        if ((int) ($row_cek['jml'] ?? 0) > 0) {
            return 0;
        }
    }

    $templates = [
        ['Gaji / Uang Saku', 'pemasukan'],
        ['Freelance / Side Job', 'pemasukan'],
        ['Bonus / THR', 'pemasukan'],
        ['Makan & Minum', 'pengeluaran'],
        ['Transportasi', 'pengeluaran'],
        ['Tagihan & Kuota', 'pengeluaran'],
        ['Kebutuhan Rumah / Kos', 'pengeluaran'],
        ['Hiburan & Nongkrong', 'pengeluaran'],
        ['Tabungan & Dana Darurat', 'pengeluaran'],
    ];

    $stmt_ins = mysqli_prepare(
        $conn,
        "INSERT INTO categories (user_id, name, type) VALUES (?, ?, ?)"
    );
    if (!$stmt_ins) {
        return 0;
    }

    $inserted = 0;
    foreach ($templates as [$nama, $tipe]) {
        if ($force) {
            $stmt_dup = mysqli_prepare($conn, "SELECT id FROM categories WHERE user_id = ? AND name = ? AND type = ? LIMIT 1");
            if ($stmt_dup) {
                mysqli_stmt_bind_param($stmt_dup, "iss", $user_id, $nama, $tipe);
                mysqli_stmt_execute($stmt_dup);
                $res_dup = mysqli_stmt_get_result($stmt_dup);
                $ada = $res_dup && mysqli_fetch_assoc($res_dup);
                mysqli_stmt_close($stmt_dup);
                if ($ada) {
                    continue;
                }
            }
        }

        mysqli_stmt_bind_param($stmt_ins, "iss", $user_id, $nama, $tipe);
        if (mysqli_stmt_execute($stmt_ins)) {
            $inserted++;
        }
    }

    mysqli_stmt_close($stmt_ins);
    return $inserted;
}
