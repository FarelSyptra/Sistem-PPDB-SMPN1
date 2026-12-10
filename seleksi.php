<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['Panitia PPDB']);

$pdo = get_pdo();
$errors = [];

$totalMapel = (int)$pdo->query('SELECT COUNT(*) FROM jadwal_ujian')->fetchColumn();
$totalTerverifikasi = (int)$pdo->query("SELECT COUNT(*) FROM pendaftaran WHERE status_pendaftaran = 'Terverifikasi'")->fetchColumn();
$peringkatList = $pdo->query('SELECT * FROM v_peringkat_ujian ORDER BY peringkat ASC, no_pendaftaran ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kuota              = (int)($_POST['kuota'] ?? 0);
    $rata_rata_min      = (float)($_POST['rata_rata_min'] ?? 0);
    $tgl_hasil_seleksi  = trim($_POST['tgl_hasil_seleksi'] ?? date('Y-m-d'));
    $tgl_daftar_ulang   = trim($_POST['tgl_daftar_ulang'] ?? '');
    $waktu_daftar_ulang = trim($_POST['waktu_daftar_ulang'] ?? '');
    $tempat_daftar_ulang = trim($_POST['tempat_daftar_ulang'] ?? '');

    if ($kuota < 1) {
        $errors[] = 'Kuota diterima minimal 1.';
    }
    if ($rata_rata_min < 0 || $rata_rata_min > 100) {
        $errors[] = 'Rata-rata minimum harus antara 0 sampai 100.';
    }
    if ($tgl_daftar_ulang === '' || $waktu_daftar_ulang === '' || $tempat_daftar_ulang === '') {
        $errors[] = 'Tanggal, waktu, dan tempat daftar ulang wajib diisi untuk peserta yang diterima.';
    }
    if ($totalTerverifikasi === 0) {
        $errors[] = 'Belum ada peserta berstatus Terverifikasi.';
    } elseif ($totalMapel === 0) {
        $errors[] = 'Belum ada jadwal ujian.';
    } elseif (count($peringkatList) < $totalTerverifikasi) {
        $errors[] = 'Nilai ujian belum lengkap: masih ada peserta Terverifikasi yang belum memiliki nilai.';
    } else {
        foreach ($peringkatList as $row) {
            if ((int)$row['jumlah_mapel_dinilai'] < $totalMapel) {
                $errors[] = 'Nilai peserta ' . $row['no_pendaftaran'] . ' (' . $row['nama_siswa'] . ') belum lengkap untuk semua mata ujian.';
                break;
            }
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $tahun = substr($tgl_hasil_seleksi, 0, 4) ?: date('Y');
            $upsert = $pdo->prepare('
                INSERT INTO hasil_seleksi (
                    no_hasil_seleksi, no_pendaftaran, tgl_hasil_seleksi, hasil_seleksi,
                    tgl_daftar_ulang, waktu_daftar_ulang, tempat_daftar_ulang
                ) VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    tgl_hasil_seleksi = VALUES(tgl_hasil_seleksi),
                    hasil_seleksi = VALUES(hasil_seleksi),
                    tgl_daftar_ulang = VALUES(tgl_daftar_ulang),
                    waktu_daftar_ulang = VALUES(waktu_daftar_ulang),
                    tempat_daftar_ulang = VALUES(tempat_daftar_ulang)
            ');

            $urut = 1;
            foreach ($peringkatList as $row) {
                $diterima = ((int)$row['peringkat'] <= $kuota) && ((float)$row['rata_rata'] >= $rata_rata_min);
                $keputusan = $diterima ? 'Diterima' : 'Tidak Diterima';

                // Cek apakah sudah punya no_hasil_seleksi sebelumnya
                $cekNo = $pdo->prepare('SELECT no_hasil_seleksi FROM hasil_seleksi WHERE no_pendaftaran = ? LIMIT 1');
                $cekNo->execute([$row['no_pendaftaran']]);
                $noHasil = $cekNo->fetchColumn();
                if (!$noHasil) {
                    $noHasil = str_pad((string)$urut, 3, '0', STR_PAD_LEFT) . '/PPDB-SMPN1/' . $tahun;
                }

                $upsert->execute([
                    $noHasil,
                    $row['no_pendaftaran'],
                    $tgl_hasil_seleksi,
                    $keputusan,
                    $diterima ? $tgl_daftar_ulang : null,
                    $diterima ? $waktu_daftar_ulang : null,
                    $diterima ? $tempat_daftar_ulang : null,
                ]);
                $urut++;
            }

            $pdo->commit();
            set_flash('success', 'Proses seleksi berhasil dijalankan untuk ' . count($peringkatList) . ' peserta.');
            header('Location: seleksi.php');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Gagal memproses seleksi: ' . $e->getMessage();
        }
    }
}

$hasilMap = [];
foreach ($pdo->query('SELECT no_pendaftaran, hasil_seleksi FROM hasil_seleksi')->fetchAll() as $h) {
    $hasilMap[$h['no_pendaftaran']] = $h['hasil_seleksi'];
}

$page_title = 'Seleksi Hasil Ujian';
require __DIR__ . '/includes/header.php';
?>

<h2>Seleksi Hasil Ujian</h2>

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
    <h3>Kriteria &amp; Proses Seleksi</h3>
    <form method="post" action="seleksi.php">
        <div class="form-grid">
            <div class="form-group">
                <label>Kuota Diterima</label>
                <input type="number" name="kuota" min="1" value="<?= e($_POST['kuota'] ?? '1') ?>" required>
            </div>
            <div class="form-group">
                <label>Rata-rata Minimum</label>
                <input type="number" name="rata_rata_min" min="0" max="100" step="0.01" value="<?= e($_POST['rata_rata_min'] ?? '70') ?>" required>
            </div>
            <div class="form-group">
                <label>Tanggal Hasil Seleksi</label>
                <input type="date" name="tgl_hasil_seleksi" value="<?= e($_POST['tgl_hasil_seleksi'] ?? date('Y-m-d')) ?>" required>
            </div>
            <div class="form-group">
                <label>Tanggal Daftar Ulang (contoh: 23-25/06/2025)</label>
                <input type="text" name="tgl_daftar_ulang" maxlength="20" value="<?= e($_POST['tgl_daftar_ulang'] ?? '23-25/06/2025') ?>" required>
            </div>
            <div class="form-group">
                <label>Waktu Daftar Ulang (contoh: 08.00-14.00 WIB)</label>
                <input type="text" name="waktu_daftar_ulang" maxlength="20" value="<?= e($_POST['waktu_daftar_ulang'] ?? '08.00-14.00 WIB') ?>" required>
            </div>
            <div class="form-group">
                <label>Tempat Daftar Ulang</label>
                <input type="text" name="tempat_daftar_ulang" maxlength="50" value="<?= e($_POST['tempat_daftar_ulang'] ?? 'SMP Negeri 1') ?>" required>
            </div>
        </div>
        <button type="submit" class="btn">Proses Seleksi Otomatis</button>
    </form>
</div>

<div class="card">
    <h3>Peringkat Ujian Peserta Terverifikasi</h3>
    <?php if (empty($peringkatList)): ?>
        <p>Belum ada data nilai ujian peserta terverifikasi.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Peringkat</th>
                    <th>No. Pendaftaran</th>
                    <th>Nama Siswa</th>
                    <th>Mapel Dinilai</th>
                    <th>Total Nilai</th>
                    <th>Rata-rata</th>
                    <th>Keputusan Saat Ini</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($peringkatList as $row): ?>
                    <?php $kep = $hasilMap[$row['no_pendaftaran']] ?? '-'; ?>
                    <tr>
                        <td><strong>#<?= (int)$row['peringkat'] ?></strong></td>
                        <td><?= e($row['no_pendaftaran']) ?></td>
                        <td><?= e($row['nama_siswa']) ?></td>
                        <td><?= (int)$row['jumlah_mapel_dinilai'] ?> / <?= $totalMapel ?></td>
                        <td><?= (int)$row['total_nilai'] ?></td>
                        <td><?= e((string)$row['rata_rata']) ?></td>
                        <td>
                            <?php if ($kep === 'Diterima'): ?>
                                <span class="badge badge-ok">Diterima</span>
                            <?php elseif ($kep === 'Tidak Diterima'): ?>
                                <span class="badge badge-no">Tidak Diterima</span>
                            <?php else: ?>
                                <span class="badge badge-wait">Belum Diproses</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
