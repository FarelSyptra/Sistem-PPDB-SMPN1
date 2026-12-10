<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['Calon Siswa', 'Panitia PPDB']);

$pdo = get_pdo();
$isPanitia = has_role(['Panitia PPDB']);
$errors = [];
$editRow = null;

if ($isPanitia && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $kode = trim($_POST['kode_ujian'] ?? '');
        try {
            $del = $pdo->prepare('DELETE FROM jadwal_ujian WHERE kode_ujian = ?');
            $del->execute([$kode]);
            set_flash('success', 'Jadwal ujian ' . $kode . ' berhasil dihapus.');
        } catch (PDOException $e) {
            set_flash('error', 'Jadwal tidak dapat dihapus karena sudah digunakan pada data nilai ujian.');
        }
        header('Location: jadwal.php');
        exit;
    }

    if ($action === 'save') {
        $mode               = $_POST['mode'] ?? 'create';
        $kode_ujian         = strtoupper(trim($_POST['kode_ujian'] ?? ''));
        $mata_ujian         = trim($_POST['mata_ujian'] ?? '');
        $hari_tanggal_ujian = trim($_POST['hari_tanggal_ujian'] ?? '');
        $waktu_ujian        = trim($_POST['waktu_ujian'] ?? '');
        $ruang_ujian        = trim($_POST['ruang_ujian'] ?? '');

        if ($kode_ujian === '' || $mata_ujian === '' || $hari_tanggal_ujian === '' || $waktu_ujian === '' || $ruang_ujian === '') {
            $errors[] = 'Semua kolom jadwal ujian wajib diisi.';
        }
        if ($kode_ujian !== '' && strlen($kode_ujian) > 5) {
            $errors[] = 'Kode ujian maksimal 5 karakter.';
        }
        // Validasi format sesuai Tahap 5 & bagian 8 (contoh: Senin, 16/06/2025 dan 07.30-09.00)
        if ($hari_tanggal_ujian !== '' && !preg_match('/^[A-Za-z]+,\s*\d{2}\/\d{2}\/\d{4}$/', $hari_tanggal_ujian)) {
            $errors[] = 'Format Hari & Tanggal harus seperti: Senin, 16/06/2025';
        }
        if ($waktu_ujian !== '' && !preg_match('/^\d{2}\.\d{2}-\d{2}\.\d{2}$/', $waktu_ujian)) {
            $errors[] = 'Format Waktu harus seperti: 07.30-09.00';
        }

        if (empty($errors)) {
            if ($mode === 'edit') {
                $upd = $pdo->prepare('UPDATE jadwal_ujian SET mata_ujian = ?, hari_tanggal_ujian = ?, waktu_ujian = ?, ruang_ujian = ? WHERE kode_ujian = ?');
                $upd->execute([$mata_ujian, $hari_tanggal_ujian, $waktu_ujian, $ruang_ujian, $kode_ujian]);
                set_flash('success', 'Jadwal ujian berhasil diperbarui.');
                header('Location: jadwal.php');
                exit;
            } else {
                $cek = $pdo->prepare('SELECT 1 FROM jadwal_ujian WHERE kode_ujian = ?');
                $cek->execute([$kode_ujian]);
                if ($cek->fetch()) {
                    $errors[] = 'Kode ujian sudah ada.';
                } else {
                    $ins = $pdo->prepare('INSERT INTO jadwal_ujian (kode_ujian, mata_ujian, hari_tanggal_ujian, waktu_ujian, ruang_ujian) VALUES (?, ?, ?, ?, ?)');
                    $ins->execute([$kode_ujian, $mata_ujian, $hari_tanggal_ujian, $waktu_ujian, $ruang_ujian]);
                    set_flash('success', 'Jadwal ujian berhasil ditambahkan.');
                    header('Location: jadwal.php');
                    exit;
                }
            }
        }
    }
}

if ($isPanitia && isset($_GET['edit'])) {
    $qEdit = $pdo->prepare('SELECT * FROM jadwal_ujian WHERE kode_ujian = ? LIMIT 1');
    $qEdit->execute([trim($_GET['edit'])]);
    $editRow = $qEdit->fetch();
}

$jadwalList = $pdo->query('SELECT * FROM jadwal_ujian ORDER BY kode_ujian ASC')->fetchAll();

$page_title = 'Jadwal Ujian';
require __DIR__ . '/includes/header.php';
?>

<div class="no-print" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
    <h2 style="margin:0;">Jadwal Ujian Seleksi</h2>
    <?php if (!empty($jadwalList)): ?>
        <button type="button" class="btn btn-secondary" onclick="window.print()">Cetak Jadwal</button>
    <?php endif; ?>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error no-print">
        <ul style="margin:0;padding-left:18px;">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($isPanitia): ?>
    <div class="card no-print">
        <h3><?= $editRow ? 'Edit Jadwal Ujian (' . e($editRow['kode_ujian']) . ')' : 'Tambah Jadwal Ujian' ?></h3>
        <form method="post" action="jadwal.php">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="mode" value="<?= $editRow ? 'edit' : 'create' ?>">
            <div class="form-grid">
                <div class="form-group">
                    <label>Kode Ujian (maks 5 karakter)</label>
                    <input type="text" name="kode_ujian" maxlength="5" value="<?= e($editRow['kode_ujian'] ?? $_POST['kode_ujian'] ?? '') ?>" <?= $editRow ? 'readonly' : 'required' ?>>
                </div>
                <div class="form-group">
                    <label>Mata Ujian</label>
                    <input type="text" name="mata_ujian" maxlength="50" value="<?= e($editRow['mata_ujian'] ?? $_POST['mata_ujian'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Hari, Tanggal (contoh: Senin, 16/06/2025)</label>
                    <input type="text" name="hari_tanggal_ujian" maxlength="30" value="<?= e($editRow['hari_tanggal_ujian'] ?? $_POST['hari_tanggal_ujian'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Waktu (contoh: 07.30-09.00)</label>
                    <input type="text" name="waktu_ujian" maxlength="20" value="<?= e($editRow['waktu_ujian'] ?? $_POST['waktu_ujian'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Ruang Ujian</label>
                    <input type="text" name="ruang_ujian" maxlength="50" value="<?= e($editRow['ruang_ujian'] ?? $_POST['ruang_ujian'] ?? '') ?>" required>
                </div>
            </div>
            <button type="submit" class="btn"><?= $editRow ? 'Simpan Perubahan' : 'Tambah Jadwal' ?></button>
            <?php if ($editRow): ?>
                <a href="jadwal.php" class="btn btn-secondary">Batal</a>
            <?php endif; ?>
        </form>
    </div>
<?php endif; ?>

<div class="card">
    <div class="print-header" style="display:none;">
        <h2>JADWAL UJIAN SELEKSI PPDB</h2>
    </div>
    <?php if (empty($jadwalList)): ?>
        <p>Jadwal ujian belum tersedia.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Mata Ujian</th>
                    <th>Hari, Tanggal</th>
                    <th>Waktu</th>
                    <th>Ruang Ujian</th>
                    <?php if ($isPanitia): ?><th class="no-print">Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($jadwalList as $j): ?>
                    <tr>
                        <td><?= e($j['kode_ujian']) ?></td>
                        <td><?= e($j['mata_ujian']) ?></td>
                        <td><?= e($j['hari_tanggal_ujian']) ?></td>
                        <td><?= e($j['waktu_ujian']) ?></td>
                        <td><?= e($j['ruang_ujian']) ?></td>
                        <?php if ($isPanitia): ?>
                            <td class="no-print">
                                <a href="jadwal.php?edit=<?= urlencode($j['kode_ujian']) ?>" class="btn btn-sm">Edit</a>
                                <form method="post" action="jadwal.php" style="display:inline;" onsubmit="return confirm('Hapus jadwal ini?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="kode_ujian" value="<?= e($j['kode_ujian']) ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
