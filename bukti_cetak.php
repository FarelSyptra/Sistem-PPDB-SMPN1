<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['Calon Siswa', 'Panitia PPDB']);

$pdo = get_pdo();
$user = current_user();

if ($user['level'] === 'Calon Siswa') {
    $stmt = $pdo->prepare('
        SELECT cs.*, p.tgl_pendaftaran, p.jalur_pendaftaran, p.pilihan_sekolah,
               p.status_berkas, p.status_pendaftaran, sa.nama_sekolah_asal
        FROM calon_siswa cs
        JOIN pendaftaran p ON p.no_pendaftaran = cs.no_pendaftaran
        JOIN sekolah_asal sa ON sa.kode_sekolah_asal = cs.kode_sekolah_asal
        WHERE cs.id_pengguna = ?
        LIMIT 1
    ');
    $stmt->execute([$user['id_pengguna']]);
} else {
    $no = trim($_GET['no'] ?? '');
    $stmt = $pdo->prepare('
        SELECT cs.*, p.tgl_pendaftaran, p.jalur_pendaftaran, p.pilihan_sekolah,
               p.status_berkas, p.status_pendaftaran, sa.nama_sekolah_asal
        FROM calon_siswa cs
        JOIN pendaftaran p ON p.no_pendaftaran = cs.no_pendaftaran
        JOIN sekolah_asal sa ON sa.kode_sekolah_asal = cs.kode_sekolah_asal
        WHERE cs.no_pendaftaran = ?
        LIMIT 1
    ');
    $stmt->execute([$no]);
}

$data = $stmt->fetch();
$backUrl = $user['level'] === 'Calon Siswa' ? 'pendaftaran.php' : 'verifikasi.php';

$page_title = 'Bukti Pendaftaran';
require __DIR__ . '/includes/header.php';
?>

<div class="no-print" style="margin-bottom:12px;">
    <a href="<?= e($backUrl) ?>" class="btn btn-secondary">Kembali</a>
    <?php if ($data && $data['status_pendaftaran'] === 'Terverifikasi'): ?>
        <button type="button" class="btn" onclick="window.print()">Cetak Bukti Pendaftaran</button>
    <?php endif; ?>
</div>

<?php if (!$data): ?>
    <div class="alert alert-info">Data pendaftaran belum tersedia.</div>
<?php elseif ($data['status_pendaftaran'] !== 'Terverifikasi'): ?>
    <div class="alert alert-error">
        Bukti pendaftaran belum tersedia karena status pendaftaran saat ini adalah
        <strong><?= e($data['status_pendaftaran']) ?></strong>. Bukti hanya diterbitkan bila status <strong>Terverifikasi</strong>.
    </div>
<?php else: ?>
    <div class="card">
        <div class="print-header">
            <h2 style="margin:0;">BUKTI PENDAFTARAN PESERTA DIDIK BARU (PPDB)</h2>
            <div>Panitia Penerimaan Peserta Didik Baru</div>
        </div>

        <table>
            <tr><th style="width:230px;">Nomor Pendaftaran</th><td><strong><?= e($data['no_pendaftaran']) ?></strong></td></tr>
            <tr><th>Nama Calon Siswa</th><td><?= e($data['nama_siswa']) ?></td></tr>
            <tr><th>NIK</th><td><?= e($data['nik']) ?></td></tr>
            <tr><th>Sekolah Asal</th><td><?= e($data['nama_sekolah_asal']) ?></td></tr>
            <tr><th>Tanggal Pendaftaran</th><td><?= e($data['tgl_pendaftaran']) ?></td></tr>
            <tr><th>Jalur Pendaftaran</th><td><?= e($data['jalur_pendaftaran']) ?></td></tr>
            <tr><th>Pilihan Sekolah</th><td><?= e($data['pilihan_sekolah']) ?></td></tr>
            <tr><th>Status Berkas</th><td><?= e($data['status_berkas']) ?></td></tr>
            <tr><th>Status Pendaftaran</th><td><strong><?= e($data['status_pendaftaran']) ?></strong></td></tr>
        </table>

        <p style="margin-top:16px;">
            Bukti ini sah sebagai tanda bahwa berkas pendaftaran telah diverifikasi oleh Panitia PPDB.
            Silakan simpan bukti ini untuk mengikuti tahapan ujian seleksi sesuai jadwal yang ditentukan.
        </p>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
