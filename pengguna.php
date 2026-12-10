<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['Panitia PPDB']);

$pdo = get_pdo();
$me = current_user();
$levels = ['Panitia PPDB', 'Calon Siswa', 'Pimpinan'];
$errors = [];
$editRow = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($_POST['id_pengguna'] ?? 0);

        if ($id === (int)$me['id_pengguna']) {
            set_flash('error', 'Anda tidak dapat menghapus akun yang sedang Anda gunakan.');
        } else {
            $cek = $pdo->prepare('SELECT COUNT(*) FROM calon_siswa WHERE id_pengguna = ?');
            $cek->execute([$id]);
            if ((int)$cek->fetchColumn() > 0) {
                set_flash('error', 'Akun tidak dapat dihapus karena sudah terhubung dengan data calon siswa.');
            } else {
                try {
                    $del = $pdo->prepare('DELETE FROM pengguna WHERE id_pengguna = ?');
                    $del->execute([$id]);
                    set_flash('success', 'Akun pengguna berhasil dihapus.');
                } catch (PDOException $e) {
                    set_flash('error', 'Akun tidak dapat dihapus karena masih terhubung dengan data lain.');
                }
            }
        }
        header('Location: pengguna.php');
        exit;
    }

    if ($action === 'save') {
        $mode         = $_POST['mode'] ?? 'create';
        $id           = (int)($_POST['id_pengguna'] ?? 0);
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $username     = trim($_POST['username'] ?? '');
        $password     = $_POST['password'] ?? '';
        $level        = $_POST['level'] ?? '';

        if ($nama_lengkap === '' || $username === '' || $level === '') {
            $errors[] = 'Nama lengkap, username, dan level wajib diisi.';
        }
        if (mb_strlen($nama_lengkap) > 70) {
            $errors[] = 'Nama lengkap maksimal 70 karakter.';
        }
        if (mb_strlen($username) > 50) {
            $errors[] = 'Username maksimal 50 karakter.';
        }
        if (!in_array($level, $levels, true)) {
            $errors[] = 'Level pengguna tidak valid.';
        }
        if ($mode !== 'edit' && $password === '') {
            $errors[] = 'Password wajib diisi untuk akun baru.';
        }
        if ($password !== '' && strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        }
        // Cegah panitia menurunkan level akunnya sendiri
        if ($mode === 'edit' && $id === (int)$me['id_pengguna'] && $level !== 'Panitia PPDB') {
            $errors[] = 'Anda tidak dapat mengubah level akun yang sedang Anda gunakan.';
        }

        if (empty($errors)) {
            $cekUser = $pdo->prepare('SELECT 1 FROM pengguna WHERE username = ? AND id_pengguna <> ? LIMIT 1');
            $cekUser->execute([$username, $mode === 'edit' ? $id : 0]);
            if ($cekUser->fetch()) {
                $errors[] = 'Username sudah dipakai. Silakan gunakan username lain.';
            }
        }

        if (empty($errors)) {
            if ($mode === 'edit') {
                if ($password !== '') {
                    $upd = $pdo->prepare('UPDATE pengguna SET nama_lengkap = ?, username = ?, password = ?, level = ? WHERE id_pengguna = ?');
                    $upd->execute([$nama_lengkap, $username, password_hash($password, PASSWORD_DEFAULT), $level, $id]);
                } else {
                    $upd = $pdo->prepare('UPDATE pengguna SET nama_lengkap = ?, username = ?, level = ? WHERE id_pengguna = ?');
                    $upd->execute([$nama_lengkap, $username, $level, $id]);
                }

                // Sinkronkan sesi bila akun sendiri yang diedit
                if ($id === (int)$me['id_pengguna']) {
                    $_SESSION['user']['nama_lengkap'] = $nama_lengkap;
                    $_SESSION['user']['username'] = $username;
                }
                set_flash('success', 'Data pengguna berhasil diperbarui.');
            } else {
                $ins = $pdo->prepare('INSERT INTO pengguna (nama_lengkap, username, password, level) VALUES (?, ?, ?, ?)');
                $ins->execute([$nama_lengkap, $username, password_hash($password, PASSWORD_DEFAULT), $level]);
                set_flash('success', 'Akun pengguna berhasil ditambahkan.');
            }
            header('Location: pengguna.php');
            exit;
        }
    }
}

if (isset($_GET['edit'])) {
    $qEdit = $pdo->prepare('SELECT id_pengguna, nama_lengkap, username, level FROM pengguna WHERE id_pengguna = ? LIMIT 1');
    $qEdit->execute([(int)$_GET['edit']]);
    $editRow = $qEdit->fetch();
}

$penggunaList = $pdo->query('
    SELECT p.id_pengguna, p.nama_lengkap, p.username, p.level,
           (SELECT COUNT(*) FROM calon_siswa cs WHERE cs.id_pengguna = p.id_pengguna) AS punya_data
    FROM pengguna p
    ORDER BY p.level ASC, p.nama_lengkap ASC
')->fetchAll();

$isEditMode = ($editRow !== false && $editRow !== null) || (($_POST['mode'] ?? '') === 'edit' && !empty($errors));
$editId = $editRow['id_pengguna'] ?? (int)($_POST['id_pengguna'] ?? 0);
$selectedLevel = $editRow['level'] ?? $_POST['level'] ?? 'Calon Siswa';

$page_title = 'Kelola Pengguna';
require __DIR__ . '/includes/header.php';
?>

<h2>Kelola Akun Pengguna</h2>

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
    <h3><?= $isEditMode ? 'Edit Pengguna' : 'Tambah Pengguna' ?></h3>
    <form method="post" action="pengguna.php" autocomplete="off">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="mode" value="<?= $isEditMode ? 'edit' : 'create' ?>">
        <input type="hidden" name="id_pengguna" value="<?= (int)$editId ?>">
        <div class="form-grid">
            <div class="form-group">
                <label>Nama Lengkap *</label>
                <input type="text" name="nama_lengkap" maxlength="70"
                       value="<?= e($editRow['nama_lengkap'] ?? $_POST['nama_lengkap'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Username *</label>
                <input type="text" name="username" maxlength="50"
                       value="<?= e($editRow['username'] ?? $_POST['username'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Password <?= $isEditMode ? '(kosongkan jika tidak diubah)' : '*' ?></label>
                <input type="password" name="password" minlength="6" autocomplete="new-password" <?= $isEditMode ? '' : 'required' ?>>
            </div>
            <div class="form-group">
                <label>Level *</label>
                <select name="level" required>
                    <?php foreach ($levels as $lv): ?>
                        <option value="<?= e($lv) ?>" <?= $selectedLevel === $lv ? 'selected' : '' ?>><?= e($lv) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button type="submit" class="btn"><?= $isEditMode ? 'Simpan Perubahan' : 'Tambah Pengguna' ?></button>
        <?php if ($isEditMode): ?>
            <a href="pengguna.php" class="btn btn-secondary">Batal</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <h3>Daftar Pengguna</h3>
    <?php if (empty($penggunaList)): ?>
        <p>Data pengguna belum tersedia.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Lengkap</th>
                    <th>Username</th>
                    <th>Level</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($penggunaList as $u): ?>
                    <?php $isSelf = (int)$u['id_pengguna'] === (int)$me['id_pengguna']; ?>
                    <tr>
                        <td><?= (int)$u['id_pengguna'] ?></td>
                        <td><?= e($u['nama_lengkap']) ?><?= $isSelf ? ' <span class="badge badge-ok">Anda</span>' : '' ?></td>
                        <td><?= e($u['username']) ?></td>
                        <td><?= e($u['level']) ?></td>
                        <td>
                            <a href="pengguna.php?edit=<?= (int)$u['id_pengguna'] ?>" class="btn btn-sm">Edit</a>
                            <?php if (!$isSelf): ?>
                                <form method="post" action="pengguna.php" style="display:inline;" onsubmit="return confirm('Hapus akun pengguna ini?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id_pengguna" value="<?= (int)$u['id_pengguna'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
