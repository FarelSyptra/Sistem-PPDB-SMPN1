<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['Calon Siswa']);

$pdo = get_pdo();
$user = current_user();

$stmt = $pdo->prepare('
    SELECT cs.*, p.tgl_pendaftaran, p.jalur_pendaftaran, p.pilihan_sekolah,
           p.prestasi, p.kebutuhan_khusus, p.status_berkas, p.status_pendaftaran,
           sa.nama_sekolah_asal, sa.alamat_sekolah_asal
    FROM calon_siswa cs
    JOIN pendaftaran p ON p.no_pendaftaran = cs.no_pendaftaran
    JOIN sekolah_asal sa ON sa.kode_sekolah_asal = cs.kode_sekolah_asal
    WHERE cs.id_pengguna = ?
    LIMIT 1
');
$stmt->execute([$user['id_pengguna']]);
$data = $stmt->fetch();

$page_title = 'Formulir Pendaftaran';
require __DIR__ . '/includes/header.php';
?>

<div class="no-print" style="margin-bottom:12px;">
    <a href="pendaftaran.php" class="btn btn-secondary">Kembali</a>
    <?php if ($data): ?>
        <button type="button" class="btn" onclick="window.print()">Cetak Formulir</button>
    <?php endif; ?>
</div>

<?php if (!$data): ?>
    <div class="alert alert-info">Formulir pendaftaran belum tersedia karena Anda belum mengisi data pendaftaran.</div>
<?php else: ?>
    <div class="card">
        <div class="print-header">
            <h2 style="margin:0;">FORMULIR PENDAFTARAN PESERTA DIDIK BARU (PPDB)</h2>
            <div>Nomor Pendaftaran: <strong><?= e($data['no_pendaftaran']) ?></strong></div>
        </div>

        <table>
            <tr><th style="width:230px;">Tanggal Pendaftaran</th><td><?= e($data['tgl_pendaftaran']) ?></td></tr>
            <tr><th>Jalur Pendaftaran</th><td><?= e($data['jalur_pendaftaran']) ?></td></tr>
            <tr><th>Pilihan Sekolah</th><td><?= e($data['pilihan_sekolah']) ?></td></tr>
            <tr><th>Nama Lengkap</th><td><?= e($data['nama_siswa']) ?></td></tr>
            <tr><th>NIK</th><td><?= e($data['nik']) ?></td></tr>
            <tr><th>Jenis Kelamin</th><td><?= e($data['jenis_kelamin']) ?></td></tr>
            <tr><th>Tempat, Tanggal Lahir</th><td><?= e($data['tempat_lahir']) ?>, <?= e($data['tgl_lahir']) ?></td></tr>
            <tr><th>Agama</th><td><?= e($data['agama']) ?></td></tr>
            <tr><th>Alamat</th><td><?= e($data['alamat_siswa']) ?></td></tr>
            <tr><th>No. Telepon / Email</th><td><?= e($data['no_telp_siswa'] ?? '-') ?> / <?= e($data['email_siswa'] ?? '-') ?></td></tr>
            <tr><th>Sekolah Asal</th><td><?= e($data['nama_sekolah_asal']) ?> (Lulus <?= e((string)$data['tahun_lulus']) ?>)</td></tr>
            <tr><th>Prestasi</th><td><?= e($data['prestasi'] ?? '-') ?></td></tr>
            <tr><th>Kebutuhan Khusus</th><td><?= e($data['kebutuhan_khusus'] ?? '-') ?></td></tr>
            <tr><th>Nama / Pekerjaan / Pend. Ayah</th><td><?= e(($data['nama_ayah'] ?? '-') . ' / ' . ($data['pekerjaan_ayah'] ?? '-') . ' / ' . ($data['pendidikan_ayah'] ?? '-')) ?></td></tr>
            <tr><th>Nama / Pekerjaan / Pend. Ibu</th><td><?= e(($data['nama_ibu'] ?? '-') . ' / ' . ($data['pekerjaan_ibu'] ?? '-') . ' / ' . ($data['pendidikan_ibu'] ?? '-')) ?></td></tr>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
