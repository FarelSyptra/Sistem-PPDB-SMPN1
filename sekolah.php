<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['Panitia PPDB']);

$pdo = get_pdo();
$errors = [];
$editRow = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $kode = trim($_POST['kode_sekolah_asal'] ?? '');

        $cek = $pdo->prepare('SELECT COUNT(*) FROM calon_siswa WHERE kode_sekolah_asal = ?');
        $cek->execute([$kode]);
        if ((int)$cek->fetchColumn() > 0) {
            set_flash('error', 'Sekolah asal ' . $kode . ' tidak dapat dihapus karena sudah digunakan oleh data calon siswa.');
        } else {
            try {
                $del = $pdo->prepare('DELETE FROM sekolah_asal WHERE kode_sekolah_asal = ?');
                $del->execute([$kode]);
                set_flash('success', 'Sekolah asal ' . $kode . ' berhasil dihapus.');
            } catch (PDOException $e) {
                set_flash('error', 'Sekolah asal tidak dapat dihapus karena masih terhubung dengan data lain.');
            }
        }
        header('Location: sekolah.php');
        exit;
    }

    if ($action === 'save') {
        $mode                = $_POST['mode'] ?? 'create';
        $kode_sekolah_asal   = strtoupper(trim($_POST['kode_sekolah_asal'] ?? ''));
        $nama_sekolah_asal   = trim($_POST['nama_sekolah_asal'] ?? '');
        $alamat_sekolah_asal = trim($_POST['alamat_sekolah_asal'] ?? '');

        if ($kode_sekolah_asal === '' || $nama_sekolah_asal === '') {
            $errors[] = 'Kode dan nama sekolah asal wajib diisi.';
        }
        if (strlen($kode_sekolah_asal) > 10) {
            $errors[] = 'Kode sekolah asal maksimal 10 karakter.';
        }
        if (mb_strlen($nama_sekolah_asal) > 100) {
            $errors[] = 'Nama sekolah asal maksimal 100 karakter.';
        }
        if (mb_strlen($alamat_sekolah_asal) > 150) {
            $errors[] = 'Alamat sekolah asal maksimal 150 karakter.';
        }

        if (empty($errors)) {
            $alamat = $alamat_sekolah_asal !== '' ? $alamat_sekolah_asal : null;

            if ($mode === 'edit') {
                $upd = $pdo->prepare('UPDATE sekolah_asal SET nama_sekolah_asal = ?, alamat_sekolah_asal = ? WHERE kode_sekolah_asal = ?');
                $upd->execute([$nama_sekolah_asal, $alamat, $kode_sekolah_asal]);
                set_flash('success', 'Data sekolah asal berhasil diperbarui.');
                header('Location: sekolah.php');
                exit;
            } else {
                $cek = $pdo->prepare('SELECT 1 FROM sekolah_asal WHERE kode_sekolah_asal = ?');
                $cek->execute([$kode_sekolah_asal]);
                if ($cek->fetch()) {
                    $errors[] = 'Kode sekolah asal sudah digunakan.';
                } else {
                    $ins = $pdo->prepare('INSERT INTO sekolah_asal (kode_sekolah_asal, nama_sekolah_asal, alamat_sekolah_asal) VALUES (?, ?, ?)');
                    $ins->execute([$kode_sekolah_asal, $nama_sekolah_asal, $alamat]);
                    set_flash('success', 'Sekolah asal berhasil ditambahkan.');
                    header('Location: sekolah.php');
                    exit;
                }
            }
        }
    }
}

if (isset($_GET['edit'])) {
    $qEdit = $pdo->prepare('SELECT * FROM sekolah_asal WHERE kode_sekolah_asal = ? LIMIT 1');
    $qEdit->execute([trim($_GET['edit'])]);
    $editRow = $qEdit->fetch();
}

$sekolahList = $pdo->query('
    SELECT sa.*, (SELECT COUNT(*) FROM calon_siswa cs WHERE cs.kode_sekolah_asal = sa.kode_sekolah_asal) AS jumlah_siswa
    FROM sekolah_asal sa
    ORDER BY sa.kode_sekolah_asal ASC
')->fetchAll();

$isEditMode = ($editRow !== false && $editRow !== null) || (($_POST['mode'] ?? '') === 'edit' && !empty($errors));

$page_title = 'Kelola Sekolah Asal';
require __DIR__ . '/includes/header.php';
?>

<h2>Kelola Sekolah Asal</h2>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul style="margin:0;padding-left:18px;">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <h3><?= $isEditMode ? 'Edit Sekolah Asal (' . e($editRow['kode_sekolah_asal'] ?? $_POST['kode_sekolah_asal'] ?? '') . ')' : 'Tambah Sekolah Asal' ?></h3>
    <form method="post" action="sekolah.php">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="mode" value="<?= $isEditMode ? 'edit' : 'create' ?>">
        <div class="form-grid">
            <div class="form-group">
                <label>Kode Sekolah Asal (maks 10 karakter) *</label>
                <input type="text" name="kode_sekolah_asal" maxlength="10"
                       value="<?= e($editRow['kode_sekolah_asal'] ?? $_POST['kode_sekolah_asal'] ?? '') ?>"
                       <?= $isEditMode ? 'readonly' : 'required' ?>>
            </div>
            <div class="form-group">
                <label>Nama Sekolah Asal *</label>
                <input type="text" name="nama_sekolah_asal" maxlength="100"
                       value="<?= e($editRow['nama_sekolah_asal'] ?? $_POST['nama_sekolah_asal'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Alamat Sekolah Asal</label>
                <input type="text" name="alamat_sekolah_asal" maxlength="150"
                       value="<?= e($editRow['alamat_sekolah_asal'] ?? $_POST['alamat_sekolah_asal'] ?? '') ?>">
            </div>
        </div>
        <button type="submit" class="btn"><?= $isEditMode ? 'Simpan Perubahan' : 'Tambah Sekolah' ?></button>
        <?php if ($isEditMode): ?>
            <a href="sekolah.php" class="btn btn-secondary">Batal</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <h3>Daftar Sekolah Asal</h3>
    <?php if (empty($sekolahList)): ?>
        <p>Data sekolah asal belum tersedia.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Sekolah Asal</th>
                    <th>Alamat</th>
                    <th>Jumlah Siswa</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sekolahList as $s): ?>
                    <tr>
                        <td><?= e($s['kode_sekolah_asal']) ?></td>
                        <td><?= e($s['nama_sekolah_asal']) ?></td>
                        <td><?= e($s['alamat_sekolah_asal'] ?? '-') ?></td>
                        <td><?= (int)$s['jumlah_siswa'] ?></td>
                        <td>
                            <a href="sekolah.php?edit=<?= urlencode($s['kode_sekolah_asal']) ?>" class="btn btn-sm">Edit</a>
                            <form method="post" action="sekolah.php" style="display:inline;" onsubmit="return confirm('Hapus sekolah asal ini?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="kode_sekolah_asal" value="<?= e($s['kode_sekolah_asal']) ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
