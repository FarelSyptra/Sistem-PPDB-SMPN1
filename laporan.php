<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['Panitia PPDB', 'Pimpinan']);

$pdo = get_pdo();
$isPanitia = has_role(['Panitia PPDB']);
$errors = [];

if ($isPanitia && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode_laporan      = strtoupper(trim($_POST['kode_laporan'] ?? ''));
    $jenis_laporan     = trim($_POST['jenis_laporan'] ?? '');
    $nomor_laporan     = trim($_POST['nomor_laporan'] ?? '');
    $tanggal_laporan   = trim($_POST['tanggal_laporan'] ?? date('Y-m-d'));
    $dibuat_oleh       = trim($_POST['dibuat_oleh'] ?? 'Panitia PPDB');
    $diserahkan_kepada = trim($_POST['diserahkan_kepada'] ?? 'Pimpinan');

    if ($kode_laporan === '' || $jenis_laporan === '' || $nomor_laporan === '' || $tanggal_laporan === '' || $dibuat_oleh === '' || $diserahkan_kepada === '') {
        $errors[] = 'Semua kolom laporan wajib diisi.';
    }
    if (strlen($kode_laporan) > 10) {
        $errors[] = 'Kode laporan maksimal 10 karakter.';
    }

    if (empty($errors)) {
        if ($jenis_laporan === 'Laporan Jumlah Pendaftar') {
            $cnt = (int)$pdo->query('SELECT COUNT(*) FROM pendaftaran')->fetchColumn();
            if ($cnt === 0) {
                $errors[] = 'Data pendaftaran tidak ditemukan untuk dibuat laporan.';
            }
        } elseif ($jenis_laporan === 'Laporan Semua Hasil Seleksi') {
            $cnt = (int)$pdo->query('SELECT COUNT(*) FROM hasil_seleksi')->fetchColumn();
            if ($cnt === 0) {
                $errors[] = 'Data hasil seleksi tidak ditemukan untuk dibuat laporan.';
            }
        }
    }

    if (empty($errors)) {
        $cek = $pdo->prepare('SELECT 1 FROM laporan WHERE kode_laporan = ?');
        $cek->execute([$kode_laporan]);
        if ($cek->fetch()) {
            $errors[] = 'Kode laporan sudah digunakan.';
        } else {
            $ins = $pdo->prepare('INSERT INTO laporan (kode_laporan, jenis_laporan, nomor_laporan, tanggal_laporan, dibuat_oleh, diserahkan_kepada) VALUES (?, ?, ?, ?, ?, ?)');
            $ins->execute([$kode_laporan, $jenis_laporan, $nomor_laporan, $tanggal_laporan, $dibuat_oleh, $diserahkan_kepada]);
            set_flash('success', 'Laporan ' . $kode_laporan . ' berhasil diterbitkan.');
            header('Location: laporan.php');
            exit;
        }
    }
}

$laporanList = $pdo->query('SELECT * FROM laporan ORDER BY tanggal_laporan DESC, kode_laporan DESC')->fetchAll();

$page_title = 'Laporan PPDB';
require __DIR__ . '/includes/header.php';
?>

<h2>Laporan PPDB</h2>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul style="margin:0;padding-left:18px;">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($isPanitia): ?>
    <div class="card">
        <h3>Terbitkan Laporan Baru</h3>
        <form method="post" action="laporan.php">
            <div class="form-grid">
                <div class="form-group">
                    <label>Kode Laporan (maks 10 karakter)</label>
                    <input type="text" name="kode_laporan" maxlength="10" value="<?= e($_POST['kode_laporan'] ?? ('LAP' . str_pad((string)(count($laporanList) + 1), 2, '0', STR_PAD_LEFT))) ?>" required>
                </div>
                <div class="form-group">
                    <label>Jenis Laporan</label>
                    <select name="jenis_laporan" required>
                        <option value="Laporan Jumlah Pendaftar" <?= ($_POST['jenis_laporan'] ?? '') === 'Laporan Jumlah Pendaftar' ? 'selected' : '' ?>>Laporan Jumlah Pendaftar</option>
                        <option value="Laporan Semua Hasil Seleksi" <?= ($_POST['jenis_laporan'] ?? '') === 'Laporan Semua Hasil Seleksi' ? 'selected' : '' ?>>Laporan Semua Hasil Seleksi</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nomor Laporan</label>
                    <input type="text" name="nomor_laporan" maxlength="30" value="<?= e($_POST['nomor_laporan'] ?? (str_pad((string)(count($laporanList) + 1), 3, '0', STR_PAD_LEFT) . '/PPDB-SMPN1/' . date('Y'))) ?>" required>
                </div>
                <div class="form-group">
                    <label>Tanggal Laporan</label>
                    <input type="date" name="tanggal_laporan" value="<?= e($_POST['tanggal_laporan'] ?? date('Y-m-d')) ?>" required>
                </div>
                <div class="form-group">
                    <label>Dibuat Oleh</label>
                    <input type="text" name="dibuat_oleh" maxlength="50" value="<?= e($_POST['dibuat_oleh'] ?? 'Panitia PPDB') ?>" required>
                </div>
                <div class="form-group">
                    <label>Diserahkan Kepada</label>
                    <input type="text" name="diserahkan_kepada" maxlength="50" value="<?= e($_POST['diserahkan_kepada'] ?? 'Pimpinan') ?>" required>
                </div>
            </div>
            <button type="submit" class="btn">Simpan &amp; Terbitkan Laporan</button>
        </form>
    </div>
<?php endif; ?>

<div class="card">
    <h3>Daftar Laporan Tersedia</h3>
    <?php if (empty($laporanList)): ?>
        <p>Laporan belum tersedia.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Jenis Laporan</th>
                    <th>Nomor Laporan</th>
                    <th>Tanggal</th>
                    <th>Dibuat Oleh</th>
                    <th>Diserahkan Kepada</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($laporanList as $lap): ?>
                    <tr>
                        <td><?= e($lap['kode_laporan']) ?></td>
                        <td><?= e($lap['jenis_laporan']) ?></td>
                        <td><?= e($lap['nomor_laporan']) ?></td>
                        <td><?= e($lap['tanggal_laporan']) ?></td>
                        <td><?= e($lap['dibuat_oleh']) ?></td>
                        <td><?= e($lap['diserahkan_kepada']) ?></td>
                        <td>
                            <a href="laporan_cetak.php?kode=<?= urlencode($lap['kode_laporan']) ?>" class="btn btn-sm">Lihat / Cetak</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
