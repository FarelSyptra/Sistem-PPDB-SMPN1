<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $pdo = get_pdo();
        $stmt = $pdo->prepare('SELECT id_pengguna, nama_lengkap, username, password, level FROM pengguna WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id_pengguna'  => (int)$user['id_pengguna'],
                'nama_lengkap' => $user['nama_lengkap'],
                'username'     => $user['username'],
                'level'        => $user['level'],
            ];
            header('Location: index.php');
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}

$page_title = 'Login';
require __DIR__ . '/includes/header.php';
?>
<div class="login-layout">
    <section class="login-showcase" aria-label="Informasi Sistem PPDB">
        <div class="showcase-content">
            <img class="tut-wuri-logo" src="assets/Logo-Tut-Wuri-Handayani-PNG-Warna.png" alt="Logo Tut Wuri Handayani">
            <span class="showcase-kicker">Penerimaan Peserta Didik Baru</span>
            <h1>Satu langkah menuju masa depan pendidikan yang lebih baik.</h1>
            <p>Kelola proses pendaftaran, verifikasi berkas, ujian, dan hasil seleksi dalam satu sistem yang terintegrasi.</p>
            <div class="showcase-points">
                <span>Pendaftaran online</span>
                <span>Proses transparan</span>
                <span>Akses mudah</span>
            </div>
        </div>
    </section>

    <section class="login-panel" aria-labelledby="login-title">
        <div class="login-panel-content">
            <span class="login-eyebrow">Selamat datang</span>
            <h2 id="login-title">Login Sistem PPDB</h2>
            <p class="login-intro">Masukkan akun Anda untuk melanjutkan ke sistem.</p>
            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="post" action="login.php">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?= e($username) ?>" required autofocus>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" class="btn">Login</button>
                <a href="register.php" class="btn btn-secondary">Registrasi Calon Siswa</a>
            </form>
        </div>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
