<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']['id_pengguna']);
}

function has_role(array $roles): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    return in_array($user['level'], $roles, true);
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Silakan login terlebih dahulu.');
        header('Location: login.php');
        exit;
    }
}

function require_role(array $roles): void
{
    require_login();
    if (!has_role($roles)) {
        http_response_code(403);
        $page_title = 'Akses Ditolak';
        require __DIR__ . '/header.php';
        echo '<div class="alert alert-error"><strong>403 - Akses Ditolak.</strong> Anda tidak memiliki hak akses untuk membuka halaman ini.</div>';
        echo '<p><a class="btn" href="index.php">Kembali ke Beranda</a></p>';
        require __DIR__ . '/footer.php';
        exit;
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}
