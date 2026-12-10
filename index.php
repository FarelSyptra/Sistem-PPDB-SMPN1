<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$pdo = get_pdo();
$user = current_user();
$page_title = 'Beranda';
require __DIR__ . '/includes/header.php';
?>

<h2>Beranda &mdash; <?= e($user['level']) ?></h2>
<p>Selamat datang, <strong><?= e($user['nama_lengkap']) ?></strong>.</p>

<?php if ($user['level'] === 'Calon Siswa'): ?>
    <?php
    $stmt = $pdo->prepare('
        SELECT cs.no_pendaftaran, cs.nama_siswa, p.tgl_pendaftaran, p.jalur_pendaftaran,
               p.pilihan_sekolah, p.status_berkas, p.status_pendaftaran,
               hs.hasil_seleksi
        FROM calon_siswa cs
        JOIN pendaftaran p ON p.no_pendaftaran = cs.no_pendaftaran
        LEFT JOIN hasil_seleksi hs ON hs.no_pendaftaran = cs.no_pendaftaran
        WHERE cs.id_pengguna = ?
        LIMIT 1
    ');
    $stmt->execute([$user['id_pengguna']]);
    $data = $stmt->fetch();
    ?>
    <?php if (!$data): ?>
        <div class="card">
            <p>Anda belum mengisi formulir pendaftaran.</p>
            <a href="pendaftaran.php" class="btn">Isi Formulir Pendaftaran</a>
        </div>
    <?php else: ?>
        <div class="grid">
            <div class="stat-box">
                <div class="label">No. Pendaftaran</div>
                <div class="value" style="font-size:18px;"><?= e($data['no_pendaftaran']) ?></div>
            </div>
            <div class="stat-box">
                <div class="label">Status Berkas</div>
                <div class="value" style="font-size:18px;"><?= e($data['status_berkas']) ?></div>
            </div>
            <div class="stat-box">
                <div class="label">Status Pendaftaran</div>
                <div class="value" style="font-size:18px;"><?= e($data['status_pendaftaran']) ?></div>
            </div>
            <div class="stat-box">
                <div class="label">Hasil Seleksi</div>
                <div class="value" style="font-size:18px;"><?= e($data['hasil_seleksi'] ?? 'Belum Diumumkan') ?></div>
            </div>
        </div>
        <div class="card">
            <a href="pendaftaran.php" class="btn">Lihat Data Pendaftaran</a>
            <a href="formulir_cetak.php" class="btn btn-secondary">Cetak Formulir</a>
            <?php if ($data['status_pendaftaran'] === 'Terverifikasi'): ?>
                <a href="bukti_cetak.php" class="btn btn-success">Cetak Bukti Pendaftaran</a>
            <?php endif; ?>
            <a href="jadwal.php" class="btn btn-secondary">Lihat Jadwal Ujian</a>
            <a href="hasil_seleksi.php" class="btn btn-secondary">Lihat Hasil Seleksi</a>
        </div>
    <?php endif; ?>

<?php else: ?>
    <?php
    $summary = $pdo->query("
        SELECT
            COUNT(*) AS total,
            SUM(status_pendaftaran = 'Menunggu') AS menunggu,
            SUM(status_pendaftaran = 'Terverifikasi') AS terverifikasi,
            SUM(status_pendaftaran = 'Ditolak') AS ditolak
        FROM pendaftaran
    ")->fetch();

    $hasil = $pdo->query("
        SELECT
            SUM(hasil_seleksi = 'Diterima') AS diterima,
            SUM(hasil_seleksi = 'Tidak Diterima') AS tidak_diterima
        FROM hasil_seleksi
    ")->fetch();

    $rekap = $pdo->query('SELECT * FROM v_rekap_pendaftar_harian ORDER BY tgl_pendaftaran DESC')->fetchAll();
    ?>
    <div class="grid">
        <div class="stat-box">
            <div class="label">Total Pendaftar</div>
            <div class="value"><?= (int)($summary['total'] ?? 0) ?></div>
        </div>
        <div class="stat-box">
            <div class="label">Menunggu Verifikasi</div>
            <div class="value"><?= (int)($summary['menunggu'] ?? 0) ?></div>
        </div>
        <div class="stat-box">
            <div class="label">Terverifikasi</div>
            <div class="value"><?= (int)($summary['terverifikasi'] ?? 0) ?></div>
        </div>
        <div class="stat-box">
            <div class="label">Ditolak</div>
            <div class="value"><?= (int)($summary['ditolak'] ?? 0) ?></div>
        </div>
        <div class="stat-box">
            <div class="label">Diterima</div>
            <div class="value"><?= (int)($hasil['diterima'] ?? 0) ?></div>
        </div>
        <div class="stat-box">
            <div class="label">Tidak Diterima</div>
            <div class="value"><?= (int)($hasil['tidak_diterima'] ?? 0) ?></div>
        </div>
    </div>

    <div class="card">
        <h3>Rekap Pendaftar Harian</h3>
        <?php if (empty($rekap)): ?>
            <p>Belum ada data pendaftar.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Tanggal Pendaftaran</th>
                        <th>Jumlah Pendaftar</th>
                        <th>Menunggu</th>
                        <th>Terverifikasi</th>
                        <th>Ditolak</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rekap as $row): ?>
                        <tr>
                            <td><?= e($row['tgl_pendaftaran']) ?></td>
                            <td><?= (int)$row['jumlah_pendaftar'] ?></td>
                            <td><?= (int)$row['menunggu'] ?></td>
                            <td><?= (int)$row['terverifikasi'] ?></td>
                            <td><?= (int)$row['ditolak'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
