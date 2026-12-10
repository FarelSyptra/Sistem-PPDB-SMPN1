<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['Panitia PPDB', 'Pimpinan']);

$pdo = get_pdo();
$kode = trim($_GET['kode'] ?? '');
$tgl_awal = trim($_GET['tgl_awal'] ?? '');
$tgl_akhir = trim($_GET['tgl_akhir'] ?? '');

$stmt = $pdo->prepare('SELECT * FROM laporan WHERE kode_laporan = ? LIMIT 1');
$stmt->execute([$kode]);
$lap = $stmt->fetch();

if (!$lap) {
    set_flash('error', 'Data laporan tidak ditemukan.');
    header('Location: laporan.php');
    exit;
}

$page_title = $lap['jenis_laporan'];
require __DIR__ . '/includes/header.php';
?>

<div class="no-print" style="margin-bottom:12px;">
    <a href="laporan.php" class="btn btn-secondary">Kembali</a>
    <button type="button" class="btn" onclick="window.print()">Cetak Laporan</button>
</div>

<div class="card no-print">
    <form method="get" action="laporan_cetak.php" class="form-inline">
        <input type="hidden" name="kode" value="<?= e($lap['kode_laporan']) ?>">
        <div class="form-group" style="margin-bottom:0;">
            <label>Periode Awal (Opsional)</label>
            <input type="date" name="tgl_awal" value="<?= e($tgl_awal) ?>">
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <label>Periode Akhir (Opsional)</label>
            <input type="date" name="tgl_akhir" value="<?= e($tgl_akhir) ?>">
        </div>
        <button type="submit" class="btn">Terapkan Periode</button>
        <a href="laporan_cetak.php?kode=<?= urlencode($lap['kode_laporan']) ?>" class="btn btn-secondary">Reset</a>
    </form>
</div>

<div class="card">
    <div class="print-header">
        <h2 style="margin:0;"><?= e(strtoupper($lap['jenis_laporan'])) ?></h2>
        <div>Nomor: <?= e($lap['nomor_laporan']) ?> | Tanggal: <?= e($lap['tanggal_laporan']) ?></div>
        <?php if ($tgl_awal !== '' || $tgl_akhir !== ''): ?>
            <div>Periode: <?= e($tgl_awal !== '' ? $tgl_awal : 'Awal') ?> s/d <?= e($tgl_akhir !== '' ? $tgl_akhir : 'Akhir') ?></div>
        <?php endif; ?>
    </div>

    <?php if ($lap['jenis_laporan'] === 'Laporan Jumlah Pendaftar'): ?>
        <?php
        $sql = 'SELECT * FROM v_rekap_pendaftar_harian WHERE 1=1';
        $params = [];
        if ($tgl_awal !== '') {
            $sql .= ' AND tgl_pendaftaran >= ?';
            $params[] = $tgl_awal;
        }
        if ($tgl_akhir !== '') {
            $sql .= ' AND tgl_pendaftaran <= ?';
            $params[] = $tgl_akhir;
        }
        $sql .= ' ORDER BY tgl_pendaftaran ASC';
        $q = $pdo->prepare($sql);
        $q->execute($params);
        $rows = $q->fetchAll();

        $totAll = $totWait = $totOk = $totNo = 0;
        ?>
        <?php if (empty($rows)): ?>
            <p>Data pendaftar pada periode ini tidak ditemukan.</p>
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
                    <?php foreach ($rows as $r): ?>
                        <?php
                        $totAll  += (int)$r['jumlah_pendaftar'];
                        $totWait += (int)$r['menunggu'];
                        $totOk   += (int)$r['terverifikasi'];
                        $totNo   += (int)$r['ditolak'];
                        ?>
                        <tr>
                            <td><?= e($r['tgl_pendaftaran']) ?></td>
                            <td><?= (int)$r['jumlah_pendaftar'] ?></td>
                            <td><?= (int)$r['menunggu'] ?></td>
                            <td><?= (int)$r['terverifikasi'] ?></td>
                            <td><?= (int)$r['ditolak'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th>Total</th>
                        <th><?= $totAll ?></th>
                        <th><?= $totWait ?></th>
                        <th><?= $totOk ?></th>
                        <th><?= $totNo ?></th>
                    </tr>
                </tfoot>
            </table>
        <?php endif; ?>
    <?php else: ?>
        <?php
        $sql = 'SELECT * FROM v_laporan_hasil_seleksi WHERE 1=1';
        $params = [];
        if ($tgl_awal !== '') {
            $sql .= ' AND tgl_hasil_seleksi >= ?';
            $params[] = $tgl_awal;
        }
        if ($tgl_akhir !== '') {
            $sql .= ' AND tgl_hasil_seleksi <= ?';
            $params[] = $tgl_akhir;
        }
        $q = $pdo->prepare($sql);
        $q->execute($params);
        $rows = $q->fetchAll();
        ?>
        <?php if (empty($rows)): ?>
            <p>Data hasil seleksi pada periode ini tidak ditemukan.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Peringkat</th>
                        <th>No. Hasil Seleksi</th>
                        <th>No. Pendaftaran</th>
                        <th>Nama Siswa</th>
                        <th>NIK</th>
                        <th>Jalur</th>
                        <th>Total Nilai</th>
                        <th>Rata-rata</th>
                        <th>Hasil Seleksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= e((string)($r['peringkat'] ?? '-')) ?></td>
                            <td><?= e($r['no_hasil_seleksi']) ?></td>
                            <td><?= e($r['no_pendaftaran']) ?></td>
                            <td><?= e($r['nama_siswa']) ?></td>
                            <td><?= e($r['nik']) ?></td>
                            <td><?= e($r['jalur_pendaftaran']) ?></td>
                            <td><?= e((string)($r['total_nilai'] ?? '-')) ?></td>
                            <td><?= e((string)($r['rata_rata'] ?? '-')) ?></td>
                            <td><?= e($r['hasil_seleksi']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>

    <div style="margin-top:24px;display:flex;justify-content:space-between;">
        <div>Diserahkan kepada: <strong><?= e($lap['diserahkan_kepada']) ?></strong></div>
        <div>Dibuat oleh: <strong><?= e($lap['dibuat_oleh']) ?></strong></div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
