<?php
require_once __DIR__ . '/../config/db.php';
requireLogin('guru');
$id_user = $_SESSION['id_user'];
$id_laporan = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT l.*, k.nama_kategori, k.warna
    FROM laporan l
    JOIN kategori_laporan k ON l.id_kategori = k.id_kategori
    WHERE l.id_laporan = ? AND l.id_penerima = ?
");
$stmt->bind_param('ii', $id_laporan, $id_user);
$stmt->execute();
$laporan = $stmt->get_result()->fetch_assoc();

if (!$laporan) {
    header('Location: /guru/index.php');
    exit;
}

$sf = $conn->prepare("SELECT * FROM foto_laporan WHERE id_laporan = ?");
$sf->bind_param('i', $id_laporan);
$sf->execute();
$fotos = $sf->get_result()->fetch_all(MYSQLI_ASSOC);

$st = $conn->prepare("SELECT t.*, u.nama as nama_user FROM tindak_lanjut t JOIN users u ON t.id_user = u.id_user WHERE t.id_laporan = ? ORDER BY t.tanggal ASC");
$st->bind_param('i', $id_laporan);
$st->execute();
$tindak = $st->get_result()->fetch_all(MYSQLI_ASSOC);

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $catatan    = trim($_POST['catatan'] ?? '');
    $status_baru = $_POST['status_baru'] ?? '';

    if (!$catatan || !$status_baru) {
        $error = 'Mohon isi catatan dan pilih status baru.';
    } else {
        $ins = $conn->prepare("INSERT INTO tindak_lanjut (id_laporan, id_user, catatan, status_baru) VALUES (?,?,?,?)");
        $ins->bind_param('iiss', $id_laporan, $id_user, $catatan, $status_baru);
        $ins->execute();

        $upd = $conn->prepare("UPDATE laporan SET status = ? WHERE id_laporan = ?");
        $upd->bind_param('si', $status_baru, $id_laporan);
        $upd->execute();

        $laporan['status'] = $status_baru;
        $success = 'Tindak lanjut berhasil disimpan.';

        $st->execute();
        $tindak = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

$status_labels = ['menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Detail Laporan - SILAPOR</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include '../partials/navbar.php'; ?>

<div class="page-header">
    <div class="page-header-inner">
        <a href="/guru/index.php" style="color:var(--stone);font-size:0.875rem;display:inline-flex;align-items:center;gap:6px;margin-bottom:12px;">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Dashboard
        </a>
        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
            <h1 style="font-size:1.5rem;"><?= htmlspecialchars($laporan['judul']) ?></h1>
            <span class="badge badge-<?= $laporan['status'] ?>"><?= $status_labels[$laporan['status']] ?></span>
        </div>
        <p style="color:var(--stone);margin-top:6px;"><?= htmlspecialchars($laporan['kode_laporan']) ?></p>
    </div>
</div>

<div style="padding:32px 24px;max-width:1000px;margin:0 auto;">

    <?php if ($success): ?><div class="alert alert-success" data-auto-close><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error" data-auto-close><?= $error ?></div><?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 360px;gap:24px;align-items:start;">
        <div>
            <div class="card" style="margin-bottom:20px;">
                <div class="card-header"><h3>Detail Laporan</h3></div>
                <div class="card-body">
                    <div style="display:flex;flex-wrap:wrap;gap:24px;margin-bottom:20px;">
                        <div>
                            <div class="form-label">Kategori</div>
                            <span>
                                <span class="kategori-dot" style="background:<?= htmlspecialchars($laporan['warna']) ?>"></span>
                                <?= htmlspecialchars($laporan['nama_kategori']) ?>
                            </span>
                        </div>
                        <div>
                            <div class="form-label">Prioritas</div>
                            <span class="badge badge-<?= $laporan['prioritas'] ?>"><?= ucfirst($laporan['prioritas']) ?></span>
                        </div>
                        <div>
                            <div class="form-label">Tanggal Kejadian</div>
                            <span><?= date('d M Y', strtotime($laporan['tanggal_kejadian'])) ?></span>
                        </div>
                        <div>
                            <div class="form-label">Dilaporkan pada</div>
                            <span><?= date('d M Y, H:i', strtotime($laporan['tanggal_lapor'])) ?></span>
                        </div>
                        <?php if ($laporan['lokasi']): ?>
                        <div>
                            <div class="form-label">Lokasi</div>
                            <span><?= htmlspecialchars($laporan['lokasi']) ?></span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-label">Deskripsi Masalah</div>
                    <p style="line-height:1.75;color:var(--ink-soft);"><?= nl2br(htmlspecialchars($laporan['deskripsi'])) ?></p>

                    <div class="alert alert-info" style="margin-top:20px;margin-bottom:0;">
                        Laporan ini bersifat anonim. Identitas pelapor tidak tersedia.
                    </div>
                </div>
            </div>

            <?php if ($fotos): ?>
            <div class="card" style="margin-bottom:20px;">
                <div class="card-header"><h3>Foto Bukti</h3></div>
                <div class="card-body">
                    <div style="display:flex;flex-wrap:wrap;gap:12px;">
                        <?php foreach ($fotos as $f): ?>
                        <a href="/<?= htmlspecialchars($f['path_file']) ?>" target="_blank">
                            <img src="/<?= htmlspecialchars($f['path_file']) ?>" alt="Foto"
                                 style="width:140px;height:140px;object-fit:cover;border-radius:var(--radius);border:2px solid var(--stone-light);cursor:zoom-in;transition:transform 0.2s;"
                                 onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'">
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header"><h3>Riwayat Tindak Lanjut</h3></div>
                <div class="card-body">
                    <?php if ($tindak): ?>
                    <div class="timeline">
                        <?php foreach ($tindak as $t): ?>
                        <div class="timeline-item">
                            <div class="timeline-meta">
                                <?= htmlspecialchars($t['nama_user']) ?> &mdash;
                                <?= date('d M Y, H:i', strtotime($t['tanggal'])) ?>
                                &mdash; <span class="badge badge-<?= $t['status_baru'] ?>"><?= $status_labels[$t['status_baru']] ?></span>
                            </div>
                            <div class="timeline-content"><?= nl2br(htmlspecialchars($t['catatan'])) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <p class="text-muted">Belum ada tindak lanjut untuk laporan ini.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div>
            <div class="card" style="position:sticky;top:88px;">
                <div class="card-header"><h3>Tambah Tindak Lanjut</h3></div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="form-group">
                            <label class="form-label" for="status_baru">Ubah Status</label>
                            <select name="status_baru" id="status_baru" class="form-control" required>
                                <option value="">-- Pilih status --</option>
                                <?php foreach ($status_labels as $val => $lbl): ?>
                                <option value="<?= $val ?>" <?= $laporan['status'] === $val ? 'selected' : '' ?>><?= $lbl ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="catatan">Catatan Tindak Lanjut</label>
                            <textarea id="catatan" name="catatan" class="form-control" rows="5"
                                      placeholder="Tuliskan langkah yang sudah atau akan dilakukan..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Simpan Tindak Lanjut</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/assets/js/main.js"></script>
</body>
</html>
