<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['Calon Siswa', 'Pimpinan', 'Panitia PPDB']);

$pdo = get_pdo();
$user = current_user();

$page_title = 'Hasil Seleksi';
require __DIR__ . '/includes/header.php';
?>

<h2>Hasil Seleksi PPDB</h2>

<?php if ($user['level'] === 'Calon Siswa'): ?>
    <?php
    $stmt = $pdo->prepare('
        SELECT h.*, cs.nama_siswa, cs.nik, p.jalur_pendaftaran,
               r.total_nilai, r.rata_rata, r.peringkat
        FROM calon_siswa cs
        JOIN pendaftaran p ON p.no_pendaftaran = cs.no_pendaftaran
        LEFT JOIN hasil_seleksi h ON h.no_pendaftaran = cs.no_pendaftaran
        LEFT JOIN v_peringkat_ujian r ON r.no_pendaftaran = cs.no_pendaftaran
        WHERE cs.id_pengguna = ?
        LIMIT 1
    ');
    $stmt->execute([$user['id_pengguna']]);
    $data = $stmt->fetch();
    ?>
    <?php if (!$data || empty($data['no_hasil_seleksi'])): ?>
        <div class="alert alert-info">Hasil seleksi belum tersedia.</div>
    <?php else: ?>
        <div class="card">
            <table>
                <tr><th style="width:230px;">No. Hasil Seleksi</th><td><?= e($data['no_hasil_seleksi']) ?></td></tr>
                <tr><th>No. Pendaftaran</th><td><?= e($data['no_pendaftaran']) ?></td></tr>
                <tr><th>Nama Siswa</th><td><?= e($data['nama_siswa']) ?></td></tr>
                <tr><th>Jalur Pendaftaran</th><td><?= e($data['jalur_pendaftaran']) ?></td></tr>
                <tr><th>Total Nilai / Rata-rata</th><td><?= e((string)($data['total_nilai'] ?? '-')) ?> / <?= e((string)($data['rata_rata'] ?? '-')) ?></td></tr>
                <tr><th>Peringkat</th><td><?= e((string)($data['peringkat'] ?? '-')) ?></td></tr>
                <tr><th>Tanggal Pengumuman</th><td><?= e($data['tgl_hasil_seleksi']) ?></td></tr>
                <tr>
                    <th>Keputusan</th>
                    <td>
                        <?php if ($data['hasil_seleksi'] === 'Diterima'): ?>
                            <span class="badge badge-ok">Diterima</span>
                        <?php else: ?>
                            <span class="badge badge-no">Tidak Diterima</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php if ($data['hasil_seleksi'] === 'Diterima'): ?>
                    <tr><th>Tanggal Daftar Ulang</th><td><?= e($data['tgl_daftar_ulang']) ?></td></tr>
                    <tr><th>Waktu Daftar Ulang</th><td><?= e($data['waktu_daftar_ulang']) ?></td></tr>
                    <tr><th>Tempat Daftar Ulang</th><td><?= e($data['tempat_daftar_ulang']) ?></td></tr>
                <?php endif; ?>
            </table>
        </div>
    <?php endif; ?>
<?php else: ?>
    <?php $rows = $pdo->query('SELECT * FROM v_laporan_hasil_seleksi')->fetchAll(); ?>
    <div class="card">
        <?php if (empty($rows)): ?>
            <p>Hasil seleksi belum tersedia.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Peringkat</th>
                        <th>No. Hasil</th>
                        <th>No. Pendaftaran</th>
                        <th>Nama Siswa</th>
                        <th>Jalur</th>
                        <th>Total Nilai</th>
                        <th>Rata-rata</th>
                        <th>Hasil Seleksi</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= e((string)($r['peringkat'] ?? '-')) ?></td>
                            <td><?= e($r['no_hasil_seleksi']) ?></td>
                            <td><?= e($r['no_pendaftaran']) ?></td>
                            <td><?= e($r['nama_siswa']) ?></td>
                            <td><?= e($r['jalur_pendaftaran']) ?></td>
                            <td><?= e((string)($r['total_nilai'] ?? '-')) ?></td>
                            <td><?= e((string)($r['rata_rata'] ?? '-')) ?></td>
                            <td>
                                <span class="badge <?= $r['hasil_seleksi'] === 'Diterima' ? 'badge-ok' : 'badge-no' ?>">
                                    <?= e($r['hasil_seleksi']) ?>
                                </span>
                            </td>
                            <td><?= e($r['tgl_hasil_seleksi']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
