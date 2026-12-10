<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['Panitia PPDB']);

$pdo = get_pdo();
$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

$sql = '
    SELECT cs.no_pendaftaran, cs.nama_siswa, cs.nik, p.tgl_pendaftaran,
           p.jalur_pendaftaran, p.status_berkas, p.status_pendaftaran
    FROM calon_siswa cs
    JOIN pendaftaran p ON p.no_pendaftaran = cs.no_pendaftaran
    WHERE 1=1
';
$params = [];

if ($q !== '') {
    $sql .= ' AND (cs.no_pendaftaran LIKE ? OR cs.nama_siswa LIKE ? OR cs.nik LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if (in_array($status, ['Menunggu', 'Terverifikasi', 'Ditolak'], true)) {
    $sql .= ' AND p.status_pendaftaran = ?';
    $params[] = $status;
}

$sql .= ' ORDER BY p.tgl_pendaftaran DESC, cs.no_pendaftaran DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$page_title = 'Verifikasi Pendaftaran';
require __DIR__ . '/includes/header.php';
?>

<h2>Verifikasi Pendaftaran</h2>

<div class="card">
    <form method="get" action="verifikasi.php" class="form-inline">
        <div class="form-group" style="margin-bottom:0;flex:1;min-width:220px;">
            <label>Cari (No. Pendaftaran / Nama / NIK)</label>
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Kata kunci...">
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <label>Status</label>
            <select name="status">
                <option value="">Semua Status</option>
                <?php foreach (['Menunggu', 'Terverifikasi', 'Ditolak'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn">Filter</button>
        <a href="verifikasi.php" class="btn btn-secondary">Reset</a>
    </form>

    <?php if (empty($rows)): ?>
        <p>Data pendaftar tidak ditemukan.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>No. Pendaftaran</th>
                    <th>Nama Siswa</th>
                    <th>NIK</th>
                    <th>Tanggal</th>
                    <th>Jalur</th>
                    <th>Berkas</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                    <?php
                    $cls = $r['status_pendaftaran'] === 'Terverifikasi' ? 'badge-ok' : ($r['status_pendaftaran'] === 'Ditolak' ? 'badge-no' : 'badge-wait');
                    ?>
                    <tr>
                        <td><?= e($r['no_pendaftaran']) ?></td>
                        <td><?= e($r['nama_siswa']) ?></td>
                        <td><?= e($r['nik']) ?></td>
                        <td><?= e($r['tgl_pendaftaran']) ?></td>
                        <td><?= e($r['jalur_pendaftaran']) ?></td>
                        <td><?= e($r['status_berkas']) ?></td>
                        <td><span class="badge <?= $cls ?>"><?= e($r['status_pendaftaran']) ?></span></td>
                        <td>
                            <a href="verifikasi_detail.php?no=<?= urlencode($r['no_pendaftaran']) ?>" class="btn btn-sm">Periksa</a>
                            <?php if ($r['status_pendaftaran'] === 'Terverifikasi'): ?>
                                <a href="bukti_cetak.php?no=<?= urlencode($r['no_pendaftaran']) ?>" class="btn btn-sm btn-success">Bukti</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
