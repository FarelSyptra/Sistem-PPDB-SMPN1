<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['Calon Siswa']);

$pdo = get_pdo();
$user = current_user();
$errors = [];

// Cek apakah calon siswa sudah pernah mendaftar
$stmt = $pdo->prepare('
    SELECT cs.*, p.tgl_pendaftaran, p.jalur_pendaftaran, p.pilihan_sekolah,
           p.prestasi, p.kebutuhan_khusus, p.berkas_syarat, p.status_berkas, p.status_pendaftaran,
           sa.nama_sekolah_asal
    FROM calon_siswa cs
    JOIN pendaftaran p ON p.no_pendaftaran = cs.no_pendaftaran
    JOIN sekolah_asal sa ON sa.kode_sekolah_asal = cs.kode_sekolah_asal
    WHERE cs.id_pengguna = ?
    LIMIT 1
');
$stmt->execute([$user['id_pengguna']]);
$existing = $stmt->fetch();

// Helper untuk upload berkas syarat (PDF/ZIP/JPG/PNG, maks 5MB)
function handle_berkas_upload(string $no_pendaftaran, array &$errors): ?string
{
    if (!isset($_FILES['berkas_syarat']) || $_FILES['berkas_syarat']['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES['berkas_syarat'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Gagal mengunggah berkas syarat.';
        return null;
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        $errors[] = 'Ukuran berkas maksimal 5 MB.';
        return null;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['pdf', 'zip', 'jpg', 'jpeg', 'png'];
    if (!in_array($ext, $allowed, true)) {
        $errors[] = 'Format berkas harus PDF, ZIP, JPG, atau PNG.';
        return null;
    }

    $relDir = 'uploads/' . $no_pendaftaran;
    $absDir = __DIR__ . '/' . $relDir;
    if (!is_dir($absDir) && !mkdir($absDir, 0755, true)) {
        $errors[] = 'Gagal membuat folder unggahan.';
        return null;
    }

    $filename = 'berkas_syarat.' . $ext;
    $absPath = $absDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $absPath)) {
        $errors[] = 'Gagal menyimpan berkas yang diunggah.';
        return null;
    }

    return $relDir . '/' . $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';

    if ($action === 'upload_ulang' && $existing) {
        if ($existing['status_pendaftaran'] !== 'Menunggu') {
            $errors[] = 'Berkas tidak dapat diubah karena status pendaftaran sudah ' . $existing['status_pendaftaran'] . '.';
        } else {
            $uploadedPath = handle_berkas_upload($existing['no_pendaftaran'], $errors);
            if ($uploadedPath === null && empty($errors)) {
                $errors[] = 'Silakan pilih file berkas untuk diunggah.';
            }
            if (empty($errors) && $uploadedPath !== null) {
                $upd = $pdo->prepare('UPDATE pendaftaran SET berkas_syarat = ? WHERE no_pendaftaran = ?');
                $upd->execute([$uploadedPath, $existing['no_pendaftaran']]);
                set_flash('success', 'Berkas syarat berhasil diperbarui.');
                header('Location: pendaftaran.php');
                exit;
            }
        }
    } elseif ($action === 'create' && !$existing) {
        $nama_siswa        = trim($_POST['nama_siswa'] ?? '');
        $nik               = trim($_POST['nik'] ?? '');
        $jenis_kelamin     = $_POST['jenis_kelamin'] ?? '';
        $tempat_lahir      = trim($_POST['tempat_lahir'] ?? '');
        $tgl_lahir         = trim($_POST['tgl_lahir'] ?? '');
        $agama             = trim($_POST['agama'] ?? '');
        $alamat_siswa      = trim($_POST['alamat_siswa'] ?? '');
        $no_telp_siswa     = trim($_POST['no_telp_siswa'] ?? '');
        $email_siswa       = trim($_POST['email_siswa'] ?? '');
        $kode_sekolah_asal = trim($_POST['kode_sekolah_asal'] ?? '');
        $tahun_lulus       = trim($_POST['tahun_lulus'] ?? '');
        $nama_ayah         = trim($_POST['nama_ayah'] ?? '');
        $pekerjaan_ayah    = trim($_POST['pekerjaan_ayah'] ?? '');
        $pendidikan_ayah   = trim($_POST['pendidikan_ayah'] ?? '');
        $nama_ibu          = trim($_POST['nama_ibu'] ?? '');
        $pekerjaan_ibu     = trim($_POST['pekerjaan_ibu'] ?? '');
        $pendidikan_ibu    = trim($_POST['pendidikan_ibu'] ?? '');
        $jalur_pendaftaran = trim($_POST['jalur_pendaftaran'] ?? '');
        $pilihan_sekolah   = trim($_POST['pilihan_sekolah'] ?? '');
        $prestasi          = trim($_POST['prestasi'] ?? '');
        $kebutuhan_khusus  = trim($_POST['kebutuhan_khusus'] ?? '');

        // Validasi UC-03
        if ($nama_siswa === '' || $nik === '' || $jenis_kelamin === '' || $tempat_lahir === '' || $tgl_lahir === '' ||
            $agama === '' || $alamat_siswa === '' || $kode_sekolah_asal === '' || $tahun_lulus === '' ||
            $jalur_pendaftaran === '' || $pilihan_sekolah === '') {
            $errors[] = 'Semua kolom bertanda wajib (*) harus diisi.';
        }
        if ($nik !== '' && !preg_match('/^[0-9]{16}$/', $nik)) {
            $errors[] = 'NIK harus terdiri dari tepat 16 digit angka.';
        }
        if (!in_array($jenis_kelamin, ['Laki-laki', 'Perempuan'], true)) {
            $errors[] = 'Jenis kelamin tidak valid.';
        }
        if ($tgl_lahir !== '' && !DateTime::createFromFormat('Y-m-d', $tgl_lahir)) {
            $errors[] = 'Format tanggal lahir tidak valid.';
        }
        if ($tahun_lulus !== '' && !preg_match('/^[0-9]{4}$/', $tahun_lulus)) {
            $errors[] = 'Tahun lulus harus 4 digit angka.';
        }

        if (empty($errors)) {
            $cekNik = $pdo->prepare('SELECT 1 FROM calon_siswa WHERE nik = ? LIMIT 1');
            $cekNik->execute([$nik]);
            if ($cekNik->fetch()) {
                $errors[] = 'NIK sudah terdaftar pada sistem.';
            }
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                $tahun = date('Y');
                $prefix = $tahun . '-';
                $qLast = $pdo->prepare('SELECT no_pendaftaran FROM calon_siswa WHERE no_pendaftaran LIKE ? ORDER BY no_pendaftaran DESC LIMIT 1 FOR UPDATE');
                $qLast->execute([$prefix . '%']);
                $lastNo = $qLast->fetchColumn();
                $nextNum = $lastNo ? ((int)substr($lastNo, 5) + 1) : 1;
                $no_pendaftaran = $prefix . str_pad((string)$nextNum, 6, '0', STR_PAD_LEFT);

                $berkasPath = handle_berkas_upload($no_pendaftaran, $errors);
                if (!empty($errors)) {
                    $pdo->rollBack();
                } else {
                    $insCalon = $pdo->prepare('
                        INSERT INTO calon_siswa (
                            no_pendaftaran, id_pengguna, nama_siswa, nik, jenis_kelamin, tempat_lahir, tgl_lahir, agama,
                            alamat_siswa, no_telp_siswa, email_siswa, kode_sekolah_asal, tahun_lulus,
                            nama_ayah, pekerjaan_ayah, pendidikan_ayah, nama_ibu, pekerjaan_ibu, pendidikan_ibu
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ');
                    $insCalon->execute([
                        $no_pendaftaran,
                        $user['id_pengguna'],
                        $nama_siswa,
                        $nik,
                        $jenis_kelamin,
                        $tempat_lahir,
                        $tgl_lahir,
                        $agama,
                        $alamat_siswa,
                        $no_telp_siswa !== '' ? $no_telp_siswa : null,
                        $email_siswa !== '' ? $email_siswa : null,
                        $kode_sekolah_asal,
                        (int)$tahun_lulus,
                        $nama_ayah !== '' ? $nama_ayah : null,
                        $pekerjaan_ayah !== '' ? $pekerjaan_ayah : null,
                        $pendidikan_ayah !== '' ? $pendidikan_ayah : null,
                        $nama_ibu !== '' ? $nama_ibu : null,
                        $pekerjaan_ibu !== '' ? $pekerjaan_ibu : null,
                        $pendidikan_ibu !== '' ? $pendidikan_ibu : null,
                    ]);

                    $insDaftar = $pdo->prepare('
                        INSERT INTO pendaftaran (
                            no_pendaftaran, tgl_pendaftaran, jalur_pendaftaran, pilihan_sekolah,
                            prestasi, kebutuhan_khusus, berkas_syarat, status_berkas, status_pendaftaran
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ');
                    $insDaftar->execute([
                        $no_pendaftaran,
                        date('Y-m-d'),
                        $jalur_pendaftaran,
                        $pilihan_sekolah,
                        $prestasi !== '' ? $prestasi : null,
                        $kebutuhan_khusus !== '' ? $kebutuhan_khusus : null,
                        $berkasPath,
                        'Belum Lengkap',
                        'Menunggu',
                    ]);

                    $pdo->commit();
                    set_flash('success', 'Pendaftaran berhasil disimpan dengan Nomor Pendaftaran: ' . $no_pendaftaran);
                    header('Location: pendaftaran.php');
                    exit;
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = 'Terjadi kesalahan saat menyimpan pendaftaran: ' . $e->getMessage();
            }
        }
    }
}

$sekolahList = $pdo->query('SELECT kode_sekolah_asal, nama_sekolah_asal FROM sekolah_asal ORDER BY nama_sekolah_asal')->fetchAll();

$page_title = 'Data Pendaftaran';
require __DIR__ . '/includes/header.php';
?>

<h2>Pendaftaran Calon Siswa</h2>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul style="margin:0;padding-left:18px;">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($existing): ?>
    <div class="card">
        <h3>Ringkasan Data Pendaftaran</h3>
        <table>
            <tr><th style="width:240px;">Nomor Pendaftaran</th><td><strong><?= e($existing['no_pendaftaran']) ?></strong></td></tr>
            <tr><th>Tanggal Pendaftaran</th><td><?= e($existing['tgl_pendaftaran']) ?></td></tr>
            <tr><th>Nama Siswa</th><td><?= e($existing['nama_siswa']) ?></td></tr>
            <tr><th>NIK</th><td><?= e($existing['nik']) ?></td></tr>
            <tr><th>Jenis Kelamin</th><td><?= e($existing['jenis_kelamin']) ?></td></tr>
            <tr><th>Tempat, Tanggal Lahir</th><td><?= e($existing['tempat_lahir']) ?>, <?= e($existing['tgl_lahir']) ?></td></tr>
            <tr><th>Agama</th><td><?= e($existing['agama']) ?></td></tr>
            <tr><th>Alamat</th><td><?= e($existing['alamat_siswa']) ?></td></tr>
            <tr><th>Asal Sekolah / Tahun Lulus</th><td><?= e($existing['nama_sekolah_asal']) ?> (<?= e((string)$existing['tahun_lulus']) ?>)</td></tr>
            <tr><th>Jalur Pendaftaran</th><td><?= e($existing['jalur_pendaftaran']) ?></td></tr>
            <tr><th>Pilihan Sekolah</th><td><?= e($existing['pilihan_sekolah']) ?></td></tr>
            <tr><th>Prestasi</th><td><?= e($existing['prestasi'] ?? '-') ?></td></tr>
            <tr><th>Kebutuhan Khusus</th><td><?= e($existing['kebutuhan_khusus'] ?? '-') ?></td></tr>
            <tr>
                <th>Berkas Syarat</th>
                <td>
                    <?php if (!empty($existing['berkas_syarat'])): ?>
                        <a href="download_berkas.php?no=<?= urlencode($existing['no_pendaftaran']) ?>" target="_blank">Lihat Berkas</a>
                    <?php else: ?>
                        Belum ada berkas diunggah
                    <?php endif; ?>
                </td>
            </tr>
            <tr><th>Status Berkas</th><td><?= e($existing['status_berkas']) ?></td></tr>
            <tr>
                <th>Status Pendaftaran</th>
                <td>
                    <?php
                    $cls = $existing['status_pendaftaran'] === 'Terverifikasi' ? 'badge-ok' : ($existing['status_pendaftaran'] === 'Ditolak' ? 'badge-no' : 'badge-wait');
                    ?>
                    <span class="badge <?= $cls ?>"><?= e($existing['status_pendaftaran']) ?></span>
                </td>
            </tr>
        </table>

        <div style="margin-top:14px;">
            <a href="formulir_cetak.php" class="btn">Cetak Formulir Pendaftaran</a>
            <?php if ($existing['status_pendaftaran'] === 'Terverifikasi'): ?>
                <a href="bukti_cetak.php" class="btn btn-success">Cetak Bukti Pendaftaran</a>
            <?php else: ?>
                <a href="bukti_cetak.php" class="btn btn-secondary">Cek Bukti Pendaftaran</a>
            <?php endif; ?>
        </div>

        <?php if ($existing['status_pendaftaran'] === 'Menunggu'): ?>
            <hr style="margin:16px 0;border:none;border-top:1px solid #eee;">
            <h4>Unggah / Perbarui Berkas Syarat</h4>
            <form method="post" action="pendaftaran.php" enctype="multipart/form-data" class="form-inline">
                <input type="hidden" name="action" value="upload_ulang">
                <div class="form-group" style="margin-bottom:0;">
                    <input type="file" name="berkas_syarat" accept=".pdf,.zip,.jpg,.jpeg,.png" required>
                </div>
                <button type="submit" class="btn">Unggah Berkas</button>
            </form>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="card">
        <h3>Formulir Pendaftaran Siswa Baru</h3>
        <form method="post" action="pendaftaran.php" enctype="multipart/form-data">
            <input type="hidden" name="action" value="create">

            <h4>A. Data Diri Calon Siswa</h4>
            <div class="form-grid">
                <div class="form-group">
                    <label>Nama Lengkap Siswa *</label>
                    <input type="text" name="nama_siswa" maxlength="70" value="<?= e($_POST['nama_siswa'] ?? $user['nama_lengkap']) ?>" required>
                </div>
                <div class="form-group">
                    <label>NIK (16 Digit) *</label>
                    <input type="text" name="nik" maxlength="16" minlength="16" pattern="[0-9]{16}" value="<?= e($_POST['nik'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Jenis Kelamin *</label>
                    <select name="jenis_kelamin" required>
                        <option value="">-- Pilih --</option>
                        <option value="Laki-laki" <?= ($_POST['jenis_kelamin'] ?? '') === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                        <option value="Perempuan" <?= ($_POST['jenis_kelamin'] ?? '') === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tempat Lahir *</label>
                    <input type="text" name="tempat_lahir" maxlength="50" value="<?= e($_POST['tempat_lahir'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Tanggal Lahir *</label>
                    <input type="date" name="tgl_lahir" value="<?= e($_POST['tgl_lahir'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Agama *</label>
                    <input type="text" name="agama" maxlength="20" value="<?= e($_POST['agama'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>No. Telepon</label>
                    <input type="text" name="no_telp_siswa" maxlength="15" value="<?= e($_POST['no_telp_siswa'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email_siswa" maxlength="70" value="<?= e($_POST['email_siswa'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Alamat Lengkap *</label>
                <textarea name="alamat_siswa" rows="2" required><?= e($_POST['alamat_siswa'] ?? '') ?></textarea>
            </div>

            <h4>B. Sekolah Asal &amp; Pilihan Pendaftaran</h4>
            <div class="form-grid">
                <div class="form-group">
                    <label>Sekolah Asal *</label>
                    <select name="kode_sekolah_asal" required>
                        <option value="">-- Pilih Sekolah Asal --</option>
                        <?php foreach ($sekolahList as $skl): ?>
                            <option value="<?= e($skl['kode_sekolah_asal']) ?>" <?= ($_POST['kode_sekolah_asal'] ?? '') === $skl['kode_sekolah_asal'] ? 'selected' : '' ?>>
                                <?= e($skl['kode_sekolah_asal'] . ' - ' . $skl['nama_sekolah_asal']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tahun Lulus *</label>
                    <input type="number" name="tahun_lulus" min="2015" max="2030" value="<?= e($_POST['tahun_lulus'] ?? date('Y')) ?>" required>
                </div>
                <div class="form-group">
                    <label>Jalur Pendaftaran *</label>
                    <select name="jalur_pendaftaran" required>
                        <option value="">-- Pilih Jalur --</option>
                        <?php foreach (['Jalur Zonasi', 'Jalur Prestasi', 'Jalur Afirmasi', 'Jalur Perpindahan Orang Tua'] as $j): ?>
                            <option value="<?= e($j) ?>" <?= ($_POST['jalur_pendaftaran'] ?? '') === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Pilihan Sekolah *</label>
                    <input type="text" name="pilihan_sekolah" maxlength="50" value="<?= e($_POST['pilihan_sekolah'] ?? 'SMP Negeri 1') ?>" required>
                </div>
                <div class="form-group">
                    <label>Prestasi (opsional)</label>
                    <input type="text" name="prestasi" maxlength="100" value="<?= e($_POST['prestasi'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Kebutuhan Khusus (opsional)</label>
                    <input type="text" name="kebutuhan_khusus" maxlength="100" value="<?= e($_POST['kebutuhan_khusus'] ?? '') ?>">
                </div>
            </div>

            <h4>C. Data Orang Tua</h4>
            <div class="form-grid">
                <div class="form-group">
                    <label>Nama Ayah</label>
                    <input type="text" name="nama_ayah" maxlength="70" value="<?= e($_POST['nama_ayah'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Pekerjaan Ayah</label>
                    <input type="text" name="pekerjaan_ayah" maxlength="50" value="<?= e($_POST['pekerjaan_ayah'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Pendidikan Ayah</label>
                    <input type="text" name="pendidikan_ayah" maxlength="30" value="<?= e($_POST['pendidikan_ayah'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Nama Ibu</label>
                    <input type="text" name="nama_ibu" maxlength="70" value="<?= e($_POST['nama_ibu'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Pekerjaan Ibu</label>
                    <input type="text" name="pekerjaan_ibu" maxlength="50" value="<?= e($_POST['pekerjaan_ibu'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Pendidikan Ibu</label>
                    <input type="text" name="pendidikan_ibu" maxlength="30" value="<?= e($_POST['pendidikan_ibu'] ?? '') ?>">
                </div>
            </div>

            <h4>D. Berkas Syarat</h4>
            <div class="form-group">
                <label>Unggah Berkas Syarat Gabungan (PDF / ZIP / JPG / PNG, maks 5MB)</label>
                <input type="file" name="berkas_syarat" accept=".pdf,.zip,.jpg,.jpeg,.png">
            </div>

            <button type="submit" class="btn">Simpan Pendaftaran</button>
        </form>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
