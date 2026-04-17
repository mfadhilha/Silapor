<?php
require_once __DIR__ . '/../config/db.php';

$laporan = null;
$fotos   = [];
$tindak  = [];
$error   = '';
$kode    = trim($_GET['kode'] ?? $_POST['kode'] ?? '');

if ($kode) {
    $stmt = $conn->prepare("
        SELECT l.*, k.nama_kategori, k.warna, u.nama as nama_penerima
        FROM laporan l
        JOIN kategori_laporan k ON l.id_kategori = k.id_kategori
        LEFT JOIN users u ON l.id_penerima = u.id_user
        WHERE l.kode_laporan = ?
    ");
    $stmt->bind_param('s', $kode);
    $stmt->execute();
    $laporan = $stmt->get_result()->fetch_assoc();

    if ($laporan) {
        $sf = $conn->prepare("SELECT * FROM foto_laporan WHERE id_laporan = ?");
        $sf->bind_param('i', $laporan['id_laporan']);
        $sf->execute();
        $fotos = $sf->get_result()->fetch_all(MYSQLI_ASSOC);

        $st = $conn->prepare("
            SELECT t.*, u.nama as nama_user
            FROM tindak_lanjut t
            JOIN users u ON t.id_user = u.id_user
            WHERE t.id_laporan = ?
            ORDER BY t.tanggal ASC
        ");
        $st->bind_param('i', $laporan['id_laporan']);
        $st->execute();
        $tindak = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    } else {
        $error = 'Kode laporan tidak ditemukan. Periksa kembali kode yang kamu masukkan.';
    }
}

$status_labels = ['menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cek Laporan - SILAPOR</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include '../partials/navbar.php'; ?>

<div class="page-header">
    <div class="page-header-inner">
        <h1>Cek Status Laporan</h1>
        <p>Masukkan kode unik yang kamu dapatkan saat mengirim laporan.</p>
    </div>
</div>

<div style="padding:40px 24px;max-width:720px;margin:0 auto;">

    <div class="card" style="margin-bottom:24px;">
        <div class="card-body">
            <form method="GET" action="" style="display:flex;gap:12px;flex-wrap:wrap;">
                <input type="text" name="kode" class="form-control" style="flex:1;min-width:200px;"
                       placeholder="Contoh: SLP-2026-0001"
                       value="<?= htmlspecialchars($kode) ?>" required>
                <button type="submit" class="btn btn-primary">Cari Laporan</button>
            </form>
        </div>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($laporan): ?>
    <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
            <div>
                <span style="font-size:0.75rem;color:var(--stone);font-weight:700;text-transform:uppercase;letter-spacing:0.05em;"><?= htmlspecialchars($laporan['kode_laporan']) ?></span>
                <h3 style="margin-top:4px;"><?= htmlspecialchars($laporan['judul']) ?></h3>
            </div>
            <span class="badge badge-<?= $laporan['status'] ?>"><?= $status_labels[$laporan['status']] ?></span>
        </div>
        <div class="card-body">

            <div style="display:flex;flex-wrap:wrap;gap:20px;margin-bottom:20px;">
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
                <?php if ($laporan['nama_penerima']): ?>
                <div>
                    <div class="form-label">Ditangani oleh</div>
                    <span><?= htmlspecialchars($laporan['nama_penerima']) ?></span>
                </div>
                <?php endif; ?>
            </div>

            <div class="form-label">Deskripsi</div>
            <p style="line-height:1.7;color:var(--ink-soft);"><?= nl2br(htmlspecialchars($laporan['deskripsi'])) ?></p>

            <?php if ($fotos): ?>
            <div class="form-label" style="margin-top:20px;">Foto Bukti</div>
            <div class="foto-preview-wrap">
                <?php foreach ($fotos as $f): ?>
                <a href="/<?= htmlspecialchars($f['path_file']) ?>" target="_blank">
                    <img src="/<?= htmlspecialchars($f['path_file']) ?>" class="foto-preview-item" alt="Foto laporan"
                         style="width:110px;height:110px;cursor:zoom-in;">
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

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
                        &mdash; Status diubah ke: <span class="badge badge-<?= $t['status_baru'] ?>"><?= $status_labels[$t['status_baru']] ?></span>
                    </div>
                    <div class="timeline-content"><?= nl2br(htmlspecialchars($t['catatan'])) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <svg width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <h3>Belum ada tindak lanjut</h3>
                <p>Laporan sedang menunggu untuk diproses.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php endif; ?>

    <?php if (!$laporan && !$error && !$kode): ?>
    <div class="alert alert-info">
        Masukkan kode laporan yang kamu simpan setelah mengirim laporan. Kode berbentuk seperti SLP-2026-0001.
    </div>
    <div style="margin-top:20px;">
        <a href="/murid/index.php" class="btn btn-primary">Buat Laporan Baru</a>
    </div>
    <?php endif; ?>

</div>

<footer>
    <div class="container">
        <p><strong>SILAPOR</strong> &mdash; Sistem Laporan Sekolah &copy; <?= date('Y') ?></p>
    </div>
</footer>

<script src="/assets/js/main.js"></script>
</body>
</html>
