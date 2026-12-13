<?php
$user = current_user();
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title ?? 'Sistem Informasi PPDB') ?> - PPDB</title>
    <link rel="icon" type="image/png" href="assets/Logo-Tut-Wuri-Handayani-PNG-Warna.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar no-print">
    <div class="container topbar-inner">
        <div class="brand">
            <a href="index.php"><img src="assets/Logo-Tut-Wuri-Handayani-PNG-Warna.png" alt="Logo Tut Wuri Handayani">Sistem Informasi PPDB</a>
        </div>
        <?php if ($user): ?>
            <nav class="nav">
                <a href="index.php" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">Beranda</a>

                <?php if ($user['level'] === 'Calon Siswa'): ?>
                    <a href="pendaftaran.php" class="<?= in_array($current_page, ['pendaftaran.php', 'formulir_cetak.php', 'bukti_cetak.php'], true) ? 'active' : '' ?>">Pendaftaran</a>
                    <a href="jadwal.php" class="<?= $current_page === 'jadwal.php' ? 'active' : '' ?>">Jadwal Ujian</a>
                    <a href="hasil_seleksi.php" class="<?= $current_page === 'hasil_seleksi.php' ? 'active' : '' ?>">Hasil Seleksi</a>
                <?php elseif ($user['level'] === 'Panitia PPDB'): ?>
                    <a href="verifikasi.php" class="<?= in_array($current_page, ['verifikasi.php', 'verifikasi_detail.php', 'bukti_cetak.php'], true) ? 'active' : '' ?>">Verifikasi</a>
                    <a href="jadwal.php" class="<?= $current_page === 'jadwal.php' ? 'active' : '' ?>">Jadwal Ujian</a>
                    <a href="nilai.php" class="<?= $current_page === 'nilai.php' ? 'active' : '' ?>">Nilai Ujian</a>
                    <a href="seleksi.php" class="<?= $current_page === 'seleksi.php' ? 'active' : '' ?>">Seleksi</a>
                    <a href="laporan.php" class="<?= in_array($current_page, ['laporan.php', 'laporan_cetak.php'], true) ? 'active' : '' ?>">Laporan</a>
                    <a href="sekolah.php" class="<?= $current_page === 'sekolah.php' ? 'active' : '' ?>">Sekolah Asal</a>
                    <a href="pengguna.php" class="<?= $current_page === 'pengguna.php' ? 'active' : '' ?>">Kelola Pengguna</a>
                <?php elseif ($user['level'] === 'Pimpinan'): ?>
                    <a href="hasil_seleksi.php" class="<?= $current_page === 'hasil_seleksi.php' ? 'active' : '' ?>">Hasil Seleksi</a>
                    <a href="laporan.php" class="<?= in_array($current_page, ['laporan.php', 'laporan_cetak.php'], true) ? 'active' : '' ?>">Laporan</a>
                <?php endif; ?>
                <div class="user-info">
                    <span><?= e($user['nama_lengkap']) ?> (<?= e($user['level']) ?>)</span>
                    <a href="logout.php" class="btn btn-sm btn-danger">Logout</a>
                </div>
            </nav>
        <?php endif; ?>
    </div>
</header>

<main class="container main-content">
    <?php foreach (get_flashes() as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> no-print">
            <?= e($flash['message']) ?>
        </div>
    <?php endforeach; ?>
