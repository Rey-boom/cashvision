<?php
function cv_build_motivasi(float $masuk, float $keluar, string $seed_key = ''): array
{
    $saldo = $masuk - $keluar;
    $rasio = $masuk > 0 ? ($keluar / $masuk) * 100 : 0;

    if ($masuk <= 0 && $keluar <= 0) {
        $tier  = 'kosong';
        $badge = 'Mulai Dari Sini';
        $warna = 'linear-gradient(135deg, #1d4ed8 0%, #0ea5e9 100%)';
        $items = [
            [
                'judul' => 'Kanvas Keuangan Masih Kosong!',
                'teks'  => 'Satu catatan kecil hari ini lebih baik daripada rencana besar yang ditunda. Yuk, input transaksi pertamamu.',
            ],
            [
                'judul' => 'Waktunya Bangun Kebiasaan Baru',
                'teks'  => 'Keuangan yang rapi selalu dimulai dari kejujuran mencatat. Mulai dari pemasukan atau kopi pagi ini.',
            ],
            [
                'judul' => 'Target Besar Dimulai Hari Ini',
                'teks'  => 'CashVision siap memetakan arah uangmu—tinggal isi data awalnya biar grafik dan insight langsung jalan.',
            ],
        ];
    } elseif ($saldo < 0 || ($masuk > 0 && $rasio >= 100)) {
        $tier  = 'jelek';
        $badge = 'Mode Bangkit';
        $warna = 'linear-gradient(135deg, #991b1b 0%, #dc2626 100%)';
        $items = [
            [
                'judul' => 'Lagi Defisit, Jangan Minder!',
                'teks'  => 'Angka merah hari ini bukan vonis gagal—itu alarm dini. Pangkas 1–2 pos yang bisa ditunda dan susun ulang ritmenya.',
            ],
            [
                'judul' => 'Badai Kecil Bisa Diatur Ulang',
                'teks'  => 'Pengeluaran sudah menyentuh ' . number_format($rasio, 0) . '% dari pemasukan. Tarik napas, amankan kebutuhan pokok, lalu evaluasi besok.',
            ],
            [
                'judul' => 'Saatnya Reset Pelan-Pelan',
                'teks'  => 'Semua orang pernah kebablasan. Yang bikin beda adalah seberapa cepat kamu balik memegang kendali di CashVision.',
            ],
        ];
    } elseif ($rasio <= 30) {
        $tier  = 'sangat_bagus';
        $badge = 'Performa Top';
        $warna = 'linear-gradient(135deg, #065f46 0%, #10b981 100%)';
        $items = [
            [
                'judul' => 'Kelas Kakap! Disiplinmu Kelihatan',
                'teks'  => 'Baru ' . number_format($rasio, 0) . '% pemasukan yang terpakai. Ini momen emas buat ngebut tabungan atau dana darurat.',
            ],
            [
                'judul' => 'Surplus Tebal, Napas Lega',
                'teks'  => 'Arus kasmu lagi super sehat. Kunci sebagian saldo berlebih sebelum tergoda belanja impulsif.',
            ],
            [
                'judul' => 'Standar Juara Finansial',
                'teks'  => 'Jarang-jarang rasio pengeluaran setenang ini. Pertahankan pola pikir "catat dulu, belanjakan sisanya".',
            ],
        ];
    } elseif ($rasio <= 50) {
        $tier  = 'bagus';
        $badge = 'On Track';
        $warna = 'linear-gradient(135deg, #047857 0%, #0d9488 100%)';
        $items = [
            [
                'judul' => 'Mantap, Keseimbanganmu Terjaga!',
                'teks'  => 'Pengeluaran di kisaran ' . number_format($rasio, 0) . '% dari pemasukan. Ritme ini pas banget buat jaga target bulanan.',
            ],
            [
                'judul' => 'Rapi & Terukur',
                'teks'  => 'Kamu masih punya ruang gerak yang sehat. Cek kategori terbesar biar makin efisien minggu depan.',
            ],
            [
                'judul' => 'Konsistensi yang Membayar',
                'teks'  => 'Tidak perlu ekstrem—yang penting saldo tetap positif dan anggaran bulanan terkendali.',
            ],
        ];
    } else {
        $tier  = 'waspada';
        $badge = 'Perlu Rem Halus';
        $warna = 'linear-gradient(135deg, #b45309 0%, #f59e0b 100%)';
        $items = [
            [
                'judul' => 'Saldo Aman, Tapi Mulai Menipis',
                'teks'  => 'Sudah ' . number_format($rasio, 0) . '% pemasukan terpakai. Rem tipis-tipis di pos hiburan biar akhir bulan tetap senyum.',
            ],
            [
                'judul' => 'Fase Kritis Menuju Aman',
                'teks'  => 'Masih positif, cuma margin-nya makin sempit. Bandingkan rencana belanja dengan sisa anggaran di CashVision.',
            ],
            [
                'judul' => 'Waktunya Selektif',
                'teks'  => 'Tanya diri sendiri sebelum checkout: ini kebutuhan atau cuma keinginan sesaat?',
            ],
        ];
    }

    $hash = crc32($tier . '|' . date('Y-m-d') . '|' . $seed_key);
    $idx  = abs($hash) % count($items);

    return [
        'tier'  => $tier,
        'badge' => $badge,
        'warna' => $warna,
        'judul' => $items[$idx]['judul'],
        'teks'  => $items[$idx]['teks'],
        'rasio' => $rasio,
        'saldo' => $saldo,
    ];
}

function cv_build_motivasi_owner(float $masuk, float $keluar, int $total_users, string $seed_key = ''): array
{
    $base  = cv_build_motivasi($masuk, $keluar, 'owner_' . $seed_key);
    $saldo = $masuk - $keluar;
    $rasio = $masuk > 0 ? ($keluar / $masuk) * 100 : 0;

    $warna_owner = 'linear-gradient(135deg, #312e81 0%, #4338ca 55%, #0f766e 100%)';

    if ($masuk <= 0 && $keluar <= 0) {
        $judul = 'Ekosistem Siap Digerakkan';
        $teks  = "Terdapat {$total_users} akun terdaftar. Dorong simulasi transaksi awal agar metrik komando CashVision hidup.";
    } elseif ($saldo < 0 || ($masuk > 0 && $rasio >= 100)) {
        $warna_owner = 'linear-gradient(135deg, #7f1d1d 0%, #b91c1c 60%, #450a0a 100%)';
        $judul = 'Radar Owner: Defisit Terdeteksi';
        $teks  = "Arus kas gabungan melewati pemasukan (" . number_format($rasio, 0) . "%). Tinjau kategori terboros & ingatkan anggota di {$total_users} akun.";
    } elseif ($rasio <= 35) {
        $warna_owner = 'linear-gradient(135deg, #0f172a 0%, #047857 60%, #0d9488 100%)';
        $judul = 'Komando Prima: Surplus Solid';
        $teks  = "Rasio pengeluaran hanya " . number_format($rasio, 0) . "% di seluruh {$total_users} akun. Momentum terbaik untuk audit target & ekspansi.";
    } else {
        $warna_owner = 'linear-gradient(135deg, #1e293b 0%, #b45309 65%, #78350f 100%)';
        $judul = 'Pantauan Owner: Jaga Margin';
        $teks  = "Penggunaan dana di level " . number_format($rasio, 0) . "% dari {$total_users} akun. Pantau anggaran bulanan agar tetap efisien.";
    }

    return [
        'tier'  => $base['tier'],
        'badge' => 'Super User / Owner',
        'warna' => $warna_owner,
        'judul' => $judul,
        'teks'  => $teks,
        'rasio' => $rasio,
        'saldo' => $saldo,
    ];
}
