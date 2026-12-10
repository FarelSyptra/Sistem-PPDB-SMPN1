<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['Calon Siswa', 'Panitia PPDB']);

$pdo = get_pdo();
$user = current_user();
$no = trim($_GET['no'] ?? '');

if ($user['level'] === 'Calon Siswa') {
    $stmt = $pdo->prepare('
        SELECT p.berkas_syarat
        FROM calon_siswa cs
        JOIN pendaftaran p ON p.no_pendaftaran = cs.no_pendaftaran
        WHERE cs.id_pengguna = ?
        LIMIT 1
    ');
    $stmt->execute([$user['id_pengguna']]);
} else {
    $stmt = $pdo->prepare('SELECT berkas_syarat FROM pendaftaran WHERE no_pendaftaran = ? LIMIT 1');
    $stmt->execute([$no]);
}

$relPath = $stmt->fetchColumn();
if (!$relPath) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}

$baseDir = realpath(__DIR__ . '/uploads');
$fullPath = realpath(__DIR__ . '/' . $relPath);

if (!$baseDir || !$fullPath || strpos($fullPath, $baseDir) !== 0 || !is_file($fullPath)) {
    http_response_code(404);
    exit('File berkas belum tersedia di server.');
}

$ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
$mimeTypes = [
    'pdf'  => 'application/pdf',
    'zip'  => 'application/zip',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
];
$mime = $mimeTypes[$ext] ?? 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($fullPath));
header('Content-Disposition: inline; filename="' . basename($fullPath) . '"');
readfile($fullPath);
exit;
