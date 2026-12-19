<?php
include 'config/auth.php';
include 'config/koneksi.php';

$tgl_awal  = $_GET['tgl_awal']  ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_awal)) {
    $tgl_awal = date('Y-m-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_akhir)) {
    $tgl_akhir = date('Y-m-d');
}

$filename = "laporan_cashvision_{$tgl_awal}_sd_{$tgl_akhir}.csv";

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// BOM UTF-8 agar karakter & angka rapi saat dibuka di Excel
echo "\xEF\xBB\xBF";

$output = fopen('php://output', 'w');
fputcsv($output, ['No', 'Tanggal', 'Kategori', 'Jenis', 'Keterangan', 'Nominal']);

$stmt = mysqli_prepare($conn, "
    SELECT t.transaction_date, c.name AS category_name, c.type AS category_type, t.description, t.amount
    FROM transactions t
    LEFT JOIN categories c ON t.category_id = c.id
    WHERE t.transaction_date BETWEEN ? AND ?
    ORDER BY t.transaction_date ASC, t.id ASC
");
mysqli_stmt_bind_param($stmt, "ss", $tgl_awal, $tgl_akhir);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$no = 1;
while ($row = mysqli_fetch_assoc($res)) {
    fputcsv($output, [
        $no++,
        $row['transaction_date'],
        $row['category_name'] ?? 'Tanpa Kategori',
        $row['category_type'] ?? '-',
        $row['description'],
        $row['amount']
    ]);
}

mysqli_stmt_close($stmt);
fclose($output);
exit;
