<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
$nama_lengkap = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username     = trim($_POST['username'] ?? '');
    $password     = $_POST['password'] ?? '';
    $konfirmasi   = $_POST['konfirmasi_password'] ?? '';

    if ($nama_lengkap === '' || $username === '' || $password === '' || $konfirmasi === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $pdo = get_pdo();
        $cek = $pdo->prepare('SELECT 1 FROM pengguna WHERE username = ? LIMIT 1');
        $cek->execute([$username]);

        if ($cek->fetch()) {
            $error = 'Username sudah dipakai. Silakan gunakan username lain.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare('INSERT INTO pengguna (nama_lengkap, username, password, level) VALUES (?, ?, ?, ?)');
            $stmt->execute([$nama_lengkap, $username, $hash, 'Calon Siswa']);

            set_flash('success', 'Registrasi berhasil. Silakan login dengan akun Anda.');
            header('Location: login.php');
            exit;
        }
    }
}

$page_title = 'Registrasi Akun';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-box card">
    <h2>Registrasi Akun Calon Siswa</h2>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="register.php">
        <div class="form-group">
            <label for="nama_lengkap">Nama Lengkap</label>
            <input type="text" id="nama_lengkap" name="nama_lengkap" maxlength="70" value="<?= e($nama_lengkap) ?>" required>
        </div>
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" maxlength="50" value="<?= e($username) ?>" required>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" minlength="6" required>
        </div>
        <div class="form-group">
            <label for="konfirmasi_password">Konfirmasi Password</label>
            <input type="password" id="konfirmasi_password" name="konfirmasi_password" minlength="6" required>
        </div>
        <button type="submit" class="btn">Daftar</button>
        <a href="login.php" class="btn btn-secondary">Kembali ke Login</a>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
