<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['Panitia PPDB']);

$pdo = get_pdo();
$errors = [];

$pesertaList = $pdo->query("
    SELECT cs.no_pendaftaran, cs.nama_siswa, p.jalur_pendaftaran
    FROM calon_siswa cs
    JOIN pendaftaran p ON p.no_pendaftaran = cs.no_pendaftaran
    WHERE p.status_pendaftaran = 'Terverifikasi'
    ORDER BY cs.no_pendaftaran ASC
")->fetchAll();

$jadwalList = $pdo->query('SELECT kode_ujian, mata_ujian FROM jadwal_ujian ORDER BY kode_ujian ASC')->fetchAll();

$selectedNo = trim($_GET['no'] ?? $_POST['no_pendaftaran'] ?? ($pesertaList[0]['no_pendaftaran'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $selectedNo !== '') {
    $nilaiInput = $_POST['nilai'] ?? [];

    // Pastikan peserta memang Terverifikasi
    $cekPeserta = $pdo->prepare("SELECT 1 FROM pendaftaran WHERE no_pendaftaran = ? AND status_pendaftaran = 'Terverifikasi'");
    $cekPeserta->execute([$selectedNo]);
    if (!$cekPeserta->fetch()) {
        $errors[] = 'Peserta tidak valid atau belum Terverifikasi.';
    } else {
        $validNilai = [];
        foreach ($jadwalList as $j) {
            $kode = $j['kode_ujian'];
            if (!isset($nilaiInput[$kode]) || $nilaiInput[$kode] === '') {
                continue;
            }
            $val = $nilaiInput[$kode];
            if (!is_numeric($val) || (int)$val != $val || (int)$val < 0 || (int)$val > 100) {
                $errors[] = 'Nilai untuk ' . $j['mata_ujian'] . ' harus bilangan bulat antara 0 sampai 100.';
            } else {
                $validNilai[$kode] = (int)$val;
            }
        }

        if (empty($errors) && !empty($validNilai)) {
            $pdo->beginTransaction();
            try {
                $upsert = $pdo->prepare('
                    INSERT INTO nilai_ujian (no_pendaftaran, kode_ujian, nilai)
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)
                ');
                foreach ($validNilai as $kode => $val) {
                    $upsert->execute([$selectedNo, $kode, $val]);
                }
                $pdo->commit();
                set_flash('success', 'Nilai ujian untuk ' . $selectedNo . ' berhasil disimpan.');
                header('Location: nilai.php?no=' . urlencode($selectedNo));
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = 'Gagal menyimpan nilai: ' . $e->getMessage();
            }
        }
    }
}

$existingScores = [];
if ($selectedNo !== '') {
    $qScores = $pdo->prepare('SELECT kode_ujian, nilai FROM nilai_ujian WHERE no_pendaftaran = ?');
    $qScores->execute([$selectedNo]);
    foreach ($qScores->fetchAll() as $row) {
        $existingScores[$row['kode_ujian']] = (int)$row['nilai'];
    }
}

$rekapNilai = $pdo->query("
    SELECT cs.no_pendaftaran, cs.nama_siswa,
           COUNT(n.kode_ujian) AS mapel_dinilai,
           COALESCE(SUM(n.nilai), 0) AS total_nilai
    FROM calon_siswa cs
    JOIN pendaftaran p ON p.no_pendaftaran = cs.no_pendaftaran
    LEFT JOIN nilai_ujian n ON n.no_pendaftaran = cs.no_pendaftaran
    WHERE p.status_pendaftaran = 'Terverifikasi'
    GROUP BY cs.no_pendaftaran, cs.nama_siswa
    ORDER BY cs.no_pendaftaran ASC
")->fetchAll();

$page_title = 'Nilai Ujian';
require __DIR__ . '/includes/header.php';
?>

<h2>Pengelolaan Nilai Ujian</h2>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul style="margin:0;padding-left:18px;">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (empty($pesertaList)): ?>
    <div class="alert alert-info">Belum ada peserta dengan status <strong>Terverifikasi</strong>.</div>
<?php elseif (empty($jadwalList)): ?>
    <div class="alert alert-info">Belum ada jadwal ujian. Tambahkan jadwal ujian terlebih dahulu.</div>
<?php else: ?>
    <div class="card">
        <h3>Input / Ubah Nilai Peserta</h3>
        <form method="get" action="nilai.php" class="form-inline">
            <div class="form-group" style="margin-bottom:0;min-width:300px;">
                <label>Pilih Peserta (Terverifikasi)</label>
                <select name="no" onchange="this.form.submit()">
                    <?php foreach ($pesertaList as $p): ?>
                        <option value="<?= e($p['no_pendaftaran']) ?>" <?= $selectedNo === $p['no_pendaftaran'] ? 'selected' : '' ?>>
                            <?= e($p['no_pendaftaran'] . ' - ' . $p['nama_siswa']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <noscript><button type="submit" class="btn">Pilih</button></noscript>
        </form>

        <form method="post" action="nilai.php">
            <input type="hidden" name="no_pendaftaran" value="<?= e($selectedNo) ?>">
            <table>
                <thead>
                    <tr>
                        <th>Kode Ujian</th>
                        <th>Mata Ujian</th>
                        <th style="width:160px;">Nilai (0 - 100)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jadwalList as $j): ?>
                        <?php $kode = $j['kode_ujian']; ?>
                        <tr>
                            <td><?= e($kode) ?></td>
                            <td><?= e($j['mata_ujian']) ?></td>
                            <td>
                                <input type="number" name="nilai[<?= e($kode) ?>]" min="0" max="100"
                                       value="<?= isset($existingScores[$kode]) ? (int)$existingScores[$kode] : '' ?>"
                                       style="width:100%;padding:5px;">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div style="margin-top:12px;">
                <button type="submit" class="btn">Simpan Nilai</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h3>Ringkasan Nilai Peserta Terverifikasi</h3>
        <table>
            <thead>
                <tr>
                    <th>No. Pendaftaran</th>
                    <th>Nama Siswa</th>
                    <th>Mapel Dinilai</th>
                    <th>Total Nilai (Otomatis)</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rekapNilai as $rn): ?>
                    <tr>
                        <td><?= e($rn['no_pendaftaran']) ?></td>
                        <td><?= e($rn['nama_siswa']) ?></td>
                        <td><?= (int)$rn['mapel_dinilai'] ?> / <?= count($jadwalList) ?></td>
                        <td><?= (int)$rn['total_nilai'] ?></td>
                        <td><a href="nilai.php?no=<?= urlencode($rn['no_pendaftaran']) ?>" class="btn btn-sm">Input/Edit</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
