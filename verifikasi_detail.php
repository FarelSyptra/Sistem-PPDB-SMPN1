<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['Panitia PPDB']);

$pdo = get_pdo();
$no = trim($_GET['no'] ?? $_POST['no_pendaftaran'] ?? '');

$stmt = $pdo->prepare('
    SELECT cs.*, p.tgl_pendaftaran, p.jalur_pendaftaran, p.pilihan_sekolah,
           p.prestasi, p.kebutuhan_khusus, p.berkas_syarat, p.status_berkas, p.status_pendaftaran,
           sa.nama_sekolah_asal
    FROM calon_siswa cs
    JOIN pendaftaran p ON p.no_pendaftaran = cs.no_pendaftaran
    JOIN sekolah_asal sa ON sa.kode_sekolah_asal = cs.kode_sekolah_asal
    WHERE cs.no_pendaftaran = ?
    LIMIT 1
');
$stmt->execute([$no]);
$data = $stmt->fetch();

if (!$data) {
    set_flash('error', 'Data pendaftar tidak ditemukan.');
    header('Location: verifikasi.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status_berkas = $_POST['status_berkas'] ?? '';
    $status_pendaftaran = $_POST['status_pendaftaran'] ?? '';

    if (!in_array($status_berkas, ['Lengkap', 'Belum Lengkap'], true) ||
        !in_array($status_pendaftaran, ['Menunggu', 'Terverifikasi', 'Ditolak'], true)) {
        set_flash('error', 'Status verifikasi tidak valid.');
    } else {
        $upd = $pdo->prepare('UPDATE pendaftaran SET status_berkas = ?, status_pendaftaran = ? WHERE no_pendaftaran = ?');
        $upd->execute([$status_berkas, $status_pendaftaran, $no]);
        set_flash('success', 'Status verifikasi untuk ' . $no . ' berhasil diperbarui.');
        header('Location: verifikasi_detail.php?no=' . urlencode($no));
        exit;
    }
}

$page_title = 'Detail Verifikasi';
require __DIR__ . '/includes/header.php';
?>

<div style="margin-bottom:12px;">
    <a href="verifikasi.php" class="btn btn-secondary">Kembali ke Daftar</a>
    <?php if ($data['status_pendaftaran'] === 'Terverifikasi'): ?>
        <a href="bukti_cetak.php?no=<?= urlencode($data['no_pendaftaran']) ?>" class="btn btn-success">Cetak Bukti Pendaftaran</a>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Pemeriksaan Berkas &amp; Verifikasi</h2>
    <table>
        <tr><th style="width:230px;">Nomor Pendaftaran</th><td><strong><?= e($data['no_pendaftaran']) ?></strong></td></tr>
        <tr><th>Nama Siswa</th><td><?= e($data['nama_siswa']) ?></td></tr>
        <tr><th>NIK</th><td><?= e($data['nik']) ?></td></tr>
        <tr><th>Jenis Kelamin</th><td><?= e($data['jenis_kelamin']) ?></td></tr>
        <tr><th>Tempat, Tanggal Lahir</th><td><?= e($data['tempat_lahir']) ?>, <?= e($data['tgl_lahir']) ?></td></tr>
        <tr><th>Agama</th><td><?= e($data['agama']) ?></td></tr>
        <tr><th>Alamat</th><td><?= e($data['alamat_siswa']) ?></td></tr>
        <tr><th>No. Telepon / Email</th><td><?= e($data['no_telp_siswa'] ?? '-') ?> / <?= e($data['email_siswa'] ?? '-') ?></td></tr>
        <tr><th>Sekolah Asal</th><td><?= e($data['nama_sekolah_asal']) ?> (<?= e((string)$data['tahun_lulus']) ?>)</td></tr>
        <tr><th>Jalur / Pilihan Sekolah</th><td><?= e($data['jalur_pendaftaran']) ?> / <?= e($data['pilihan_sekolah']) ?></td></tr>
        <tr><th>Prestasi</th><td><?= e($data['prestasi'] ?? '-') ?></td></tr>
        <tr><th>Kebutuhan Khusus</th><td><?= e($data['kebutuhan_khusus'] ?? '-') ?></td></tr>
        <tr>
            <th>Berkas Syarat</th>
            <td>
                <?php if (!empty($data['berkas_syarat'])): ?>
                    <a href="download_berkas.php?no=<?= urlencode($data['no_pendaftaran']) ?>" target="_blank" class="btn btn-sm">Buka Berkas</a>
                    <small>(<?= e($data['berkas_syarat']) ?>)</small>
                <?php else: ?>
                    <em>Belum ada berkas diunggah</em>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <hr style="margin:16px 0;border:none;border-top:1px solid #eee;">
    <h3>Keputusan Verifikasi</h3>
    <form method="post" action="verifikasi_detail.php" class="form-inline">
        <input type="hidden" name="no_pendaftaran" value="<?= e($data['no_pendaftaran']) ?>">
        <div class="form-group" style="margin-bottom:0;">
            <label>Status Berkas</label>
            <select name="status_berkas" required>
                <option value="Belum Lengkap" <?= $data['status_berkas'] === 'Belum Lengkap' ? 'selected' : '' ?>>Belum Lengkap</option>
                <option value="Lengkap" <?= $data['status_berkas'] === 'Lengkap' ? 'selected' : '' ?>>Lengkap</option>
            </select>
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <label>Status Pendaftaran</label>
            <select name="status_pendaftaran" required>
                <option value="Menunggu" <?= $data['status_pendaftaran'] === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                <option value="Terverifikasi" <?= $data['status_pendaftaran'] === 'Terverifikasi' ? 'selected' : '' ?>>Terverifikasi</option>
                <option value="Ditolak" <?= $data['status_pendaftaran'] === 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
            </select>
        </div>
        <button type="submit" class="btn">Simpan Keputusan</button>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
