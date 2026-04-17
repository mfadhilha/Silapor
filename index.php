<?php
require_once __DIR__ . '/../config/db.php';

$success_kode = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_kategori     = (int)($_POST['id_kategori'] ?? 0);
    $id_penerima     = (int)($_POST['id_penerima'] ?? 0);
    $judul           = trim($_POST['judul'] ?? '');
    $deskripsi       = trim($_POST['deskripsi'] ?? '');
    $lokasi          = trim($_POST['lokasi'] ?? '');
    $tanggal         = $_POST['tanggal_kejadian'] ?? '';
    $prioritas       = $_POST['prioritas'] ?? 'sedang';

    if (!$id_kategori || !$id_penerima || !$judul || !$deskripsi || !$tanggal) {
        $error = 'Mohon lengkapi semua kolom yang wajib diisi.';
    } else {
        $kode = generateKodeLaporan($conn);

        $stmt = $conn->prepare("INSERT INTO laporan (id_kategori, judul, deskripsi, lokasi, tanggal_kejadian, prioritas, kode_laporan, id_penerima) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->bind_param('issssssi', $id_kategori, $judul, $deskripsi, $lokasi, $tanggal, $prioritas, $kode, $id_penerima);

        if ($stmt->execute()) {
            $id_laporan = $conn->insert_id;

            // Handle foto upload
            if (!empty($_FILES['foto']['name'][0])) {
                $upload_dir = __DIR__ . '/../uploads/laporan/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

                foreach ($_FILES['foto']['tmp_name'] as $i => $tmp) {
                    if ($_FILES['foto']['error'][$i] !== UPLOAD_ERR_OK) continue;
                    $ext = strtolower(pathinfo($_FILES['foto']['name'][$i], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg','jpeg','png','webp'])) continue;
                    $size = $_FILES['foto']['size'][$i];
                    if ($size > 5 * 1024 * 1024) continue;

                    $filename = 'foto_' . $id_laporan . '_' . uniqid() . '.' . $ext;
                    $dest = $upload_dir . $filename;
                    if (move_uploaded_file($tmp, $dest)) {
                        $path = 'uploads/laporan/' . $filename;
                        $sf = $conn->prepare("INSERT INTO foto_laporan (id_laporan, nama_file, path_file, ukuran_file) VALUES (?,?,?,?)");
                        $sf->bind_param('issi', $id_laporan, $filename, $path, $size);
                        $sf->execute();
                    }
                }
            }

            $success_kode = $kode;
        } else {
            $error = 'Terjadi kesalahan. Silakan coba lagi.';
        }
    }
}

$kategori_list = $conn->query("SELECT * FROM kategori_laporan WHERE is_active = 1 ORDER BY nama_kategori")->fetch_all(MYSQLI_ASSOC);
$guru_list = $conn->query("SELECT u.id_user, u.nama FROM users u JOIN roles r ON u.id_role = r.id_role WHERE r.nama_role = 'guru' AND u.is_active = 1 ORDER BY u.nama")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Buat Laporan - SILAPOR</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include '../partials/navbar.php'; ?>

<?php if ($success_kode): ?>
<div style="min-height:calc(100vh - 64px);display:flex;align-items:center;justify-content:center;padding:40px 24px;background:var(--cream);">
    <div style="max-width:520px;width:100%;text-align:center;">
        <div style="width:64px;height:64px;background:var(--success);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 24px;">
            <svg width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <h2 style="font-size:1.8rem;margin-bottom:8px;">Laporan Berhasil Dikirim</h2>
        <p class="text-muted" style="margin-bottom:32px;">Laporan kamu sudah diterima dan akan segera ditindaklanjuti oleh guru yang bersangkutan.</p>

        <div class="kode-box" style="margin-bottom:28px;">
            <p>Kode Laporan Kamu</p>
            <span class="kode-value"><?= htmlspecialchars($success_kode) ?></span>
            <p>Simpan kode ini untuk memantau status laporan kamu.</p>
            <button class="btn btn-ghost btn-sm" style="color:#fff;border-color:rgba(255,255,255,0.2);margin-top:14px;"
                onclick="copyText('<?= $success_kode ?>', this)">Salin Kode</button>
        </div>

        <div class="alert alert-info" style="text-align:left;">
            Identitasmu sepenuhnya anonim. Tidak ada data pribadi yang tersimpan dalam laporan ini.
        </div>

        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:24px;">
            <a href="/silapor/murid/cek_laporan.php" class="btn btn-outline">Cek Status Laporan</a>
            <a href="/silapor/murid/index.php" class="btn btn-primary">Buat Laporan Lain</a>
        </div>
    </div>
</div>

<?php else: ?>

<div class="page-header">
    <div class="page-header-inner">
        <div class="anon-tag" style="margin-bottom:12px;">
            <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            Laporan Anonim
        </div>
        <h1>Buat Laporan</h1>
        <p>Identitasmu tidak akan diketahui siapapun. Laporan langsung masuk ke guru yang kamu pilih.</p>
    </div>
</div>

<div style="padding:40px 24px;max-width:760px;margin:0 auto;">

    <?php if ($error): ?>
    <div class="alert alert-error" data-auto-close><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data">

        <div class="card" style="margin-bottom:20px;">
            <div class="card-header"><h3>Informasi Laporan</h3></div>
            <div class="card-body">

                <div class="form-group">
                    <label class="form-label" for="id_kategori">Kategori Laporan <span class="text-red">*</span></label>
                    <select name="id_kategori" id="id_kategori" class="form-control" required>
                        <option value="">-- Pilih kategori --</option>
                        <?php foreach ($kategori_list as $k): ?>
                        <option value="<?= $k['id_kategori'] ?>"
                            <?= (($_POST['id_kategori'] ?? '') == $k['id_kategori']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($k['nama_kategori']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="judul">Judul Laporan <span class="text-red">*</span></label>
                    <input type="text" id="judul" name="judul" class="form-control"
                           placeholder="Ringkasan singkat masalah yang dilaporkan"
                           value="<?= htmlspecialchars($_POST['judul'] ?? '') ?>" required maxlength="200">
                </div>

                <div class="form-group">
                    <label class="form-label" for="deskripsi">Deskripsi Lengkap <span class="text-red">*</span></label>
                    <textarea id="deskripsi" name="deskripsi" class="form-control" rows="5"
                              placeholder="Jelaskan masalah secara detail. Semakin detail, semakin mudah ditindaklanjuti." required><?= htmlspecialchars($_POST['deskripsi'] ?? '') ?></textarea>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label" for="lokasi">Lokasi Kejadian</label>
                        <input type="text" id="lokasi" name="lokasi" class="form-control"
                               placeholder="Contoh: Ruang Kelas X-A, Kantin..."
                               value="<?= htmlspecialchars($_POST['lokasi'] ?? '') ?>" maxlength="200">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tanggal_kejadian">Tanggal Kejadian <span class="text-red">*</span></label>
                        <input type="date" id="tanggal_kejadian" name="tanggal_kejadian" class="form-control"
                               value="<?= htmlspecialchars($_POST['tanggal_kejadian'] ?? date('Y-m-d')) ?>"
                               max="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>

            </div>
        </div>

        <div class="card" style="margin-bottom:20px;">
            <div class="card-header"><h3>Tujuan &amp; Prioritas</h3></div>
            <div class="card-body">

                <div class="form-group">
                    <label class="form-label" for="id_penerima">Kirim kepada Guru <span class="text-red">*</span></label>
                    <select name="id_penerima" id="id_penerima" class="form-control" required>
                        <option value="">-- Pilih guru penerima --</option>
                        <?php foreach ($guru_list as $g): ?>
                        <option value="<?= $g['id_user'] ?>"
                            <?= (($_POST['id_penerima'] ?? '') == $g['id_user']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($g['nama']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Prioritas</label>
                    <div style="display:flex;gap:12px;flex-wrap:wrap;">
                        <?php foreach (['rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi (Mendesak)'] as $val => $label): ?>
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:8px 16px;border:1.5px solid var(--stone-light);border-radius:var(--radius);font-size:0.875rem;transition:all 0.15s;"
                               onmouseover="this.style.borderColor='var(--red)'" onmouseout="checkPriority(this, '<?= $val ?>')">
                            <input type="radio" name="prioritas" value="<?= $val ?>"
                                <?= (($_POST['prioritas'] ?? 'sedang') === $val) ? 'checked' : '' ?>
                                style="accent-color:var(--red);">
                            <?= $label ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
        </div>

        <div class="card" style="margin-bottom:28px;">
            <div class="card-header"><h3>Foto Pendukung (Opsional)</h3></div>
            <div class="card-body">
                <p class="text-muted" style="margin-bottom:16px;">Tambahkan foto sebagai bukti. Maks. 5 foto, ukuran masing-masing maks. 5MB. Format: JPG, PNG, WebP.</p>

                <div class="upload-area" id="upload-area">
                    <svg width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="var(--stone)" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <p>Klik atau seret foto ke sini</p>
                    <input type="file" id="foto-input" name="foto[]" accept="image/*" multiple style="display:none;">
                </div>

                <div class="foto-preview-wrap" id="foto-preview"></div>
            </div>
        </div>

        <div class="alert alert-info">
            Dengan mengirim laporan ini, kamu menyatakan bahwa informasi yang disampaikan adalah benar dan dapat dipertanggungjawabkan.
            Identitasmu tetap anonim dan tidak tersimpan di sistem.
        </div>

        <div style="display:flex;gap:12px;margin-top:20px;">
            <a href="/" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary btn-lg">Kirim Laporan</button>
        </div>
    </form>
</div>

<?php endif; ?>

<footer>
    <div class="container">
        <p><strong>SILAPOR</strong> &mdash; Sistem Laporan Sekolah &copy; <?= date('Y') ?></p>
    </div>
</footer>

<script src="../assets/js/main.js"></script>
<script>
initUpload('foto-input', 'upload-area', 'foto-preview');
function checkPriority(el, val) {
    const checked = el.querySelector('input').checked;
    el.style.borderColor = checked ? 'var(--red)' : 'var(--stone-light)';
}
document.querySelectorAll('input[name="prioritas"]').forEach(r => {
    const lbl = r.closest('label');
    if (r.checked) lbl.style.borderColor = 'var(--red)';
    r.addEventListener('change', () => {
        document.querySelectorAll('input[name="prioritas"]').forEach(x => {
            x.closest('label').style.borderColor = x.checked ? 'var(--red)' : 'var(--stone-light)';
        });
    });
});
</script>
</body>
</html>
