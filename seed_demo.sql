USE db_cashvision;

-- Contoh kategori (aman jika nama belum ada; sesuaikan bila tabel categories sudah terisi)
INSERT INTO categories (name, type) VALUES
('Gaji Bulanan', 'pemasukan'),
('Freelance / Proyek', 'pemasukan'),
('Makan & Minum', 'pengeluaran'),
('Transportasi', 'pengeluaran'),
('Listrik & Internet', 'pengeluaran'),
('Kebutuhan Rumah', 'pengeluaran');

-- Contoh anggaran bulan aktif (sesuaikan YYYY-MM jika perlu)
INSERT INTO budgets (category_id, month_year, limit_amount)
SELECT id, DATE_FORMAT(CURDATE(), '%Y-%m'),
  CASE name
    WHEN 'Makan & Minum' THEN 900000
    WHEN 'Transportasi' THEN 450000
    WHEN 'Listrik & Internet' THEN 350000
    WHEN 'Kebutuhan Rumah' THEN 600000
    ELSE 500000
  END
FROM categories
WHERE type = 'pengeluaran'
ON DUPLICATE KEY UPDATE limit_amount = VALUES(limit_amount);

-- Contoh transaksi (campuran bulan ini & bulan lalu agar grafik/laporan terasa)
INSERT INTO transactions (category_id, amount, description, transaction_date)
SELECT id, 4500000, 'Gaji utama', DATE_FORMAT(CURDATE(), '%Y-%m-01')
FROM categories WHERE name = 'Gaji Bulanan' LIMIT 1;

INSERT INTO transactions (category_id, amount, description, transaction_date)
SELECT id, 1250000, 'Fee desain landing page', DATE_SUB(CURDATE(), INTERVAL 6 DAY)
FROM categories WHERE name = 'Freelance / Proyek' LIMIT 1;

INSERT INTO transactions (category_id, amount, description, transaction_date)
SELECT id, 320000, 'Belanja makan siang & kopi', DATE_SUB(CURDATE(), INTERVAL 4 DAY)
FROM categories WHERE name = 'Makan & Minum' LIMIT 1;

INSERT INTO transactions (category_id, amount, description, transaction_date)
SELECT id, 180000, 'BBM motor', DATE_SUB(CURDATE(), INTERVAL 3 DAY)
FROM categories WHERE name = 'Transportasi' LIMIT 1;

INSERT INTO transactions (category_id, amount, description, transaction_date)
SELECT id, 375000, 'Token listrik & paket data', DATE_SUB(CURDATE(), INTERVAL 2 DAY)
FROM categories WHERE name = 'Listrik & Internet' LIMIT 1;

INSERT INTO transactions (category_id, amount, description, transaction_date)
SELECT id, 650000, 'Stok bulanan (memicu tes over-budget)', CURDATE()
FROM categories WHERE name = 'Kebutuhan Rumah' LIMIT 1;
