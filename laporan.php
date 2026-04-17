<?php
require_once __DIR__ . '/../config/db.php';
requireLogin('admin');

$status_labels = ['menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'];

$filter_status   = $_GET['status'] ?? '';
$filter_kategori = (int)($_GET['kategori'] ?? 0);
$filter_guru     = (int)($_GET['guru'] ?? 0);

$where = "WHERE 1=1";
$params = [];
$types  = '';

if ($filter_status) { $where .= " AND l.status=?"; $params[] = $filter_status; $types .= 's'; }
if ($filter_kategori) { $where .= " AND l.id_kategori=?"; $params[] = $filter_kategori; $types .= 'i'; }
if ($filter_guru) { $where .= " AND l.id_penerima=?"; $params[] = $filter_guru; $types .= 'i'; }

$q = $conn->prepare("
    SELECT l.*, k.nama_kategori, k.warna, u.nama as nama_penerima
    FROM laporan l
    JOIN kategori_laporan k ON l.id_kategori=k.id_kategori
    LEFT JOIN users u ON l.id_penerima=u.id_user
    $where
    ORDER BY l.tanggal_lapor DESC
");
if ($params) $q->bind_param($types, ...$params);
$q->execute();
$rows = $q->get_result()->fetch_all(MYSQLI_ASSOC);

$kategori_list = $conn->query("SELECT * FROM kategori_laporan WHERE is_active=1 ORDER BY nama_kategori")->fetch_all(MYSQLI_ASSOC);
$guru_list = $conn->query("SELECT u.id_user, u.nama FROM users u JOIN roles r ON u.id_role=r.id_role WHERE r.nama_role='guru' AND u.is_active=1 ORDER BY u.nama")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Semua Laporan - Admin SILAPOR</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include '../partials/navbar.php'; ?>

<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-section">
            <div class="sidebar-label">Admin Panel</div>
            <a href="/silapor/admin/index.php" class="sidebar-item">Dashboard</a>
            <a href="/silapor/admin/laporan.php" class="sidebar-item active">Semua Laporan</a>
            <a href="/silapor/admin/users.php" class="sidebar-item">Manajemen Pengguna</a>
            <a href="/silapor/admin/kategori.php" class="sidebar-item">Kategori</a>
        </div>
        <div class="sidebar-divider"></div>
        <div class="sidebar-section">
            <a href="/silapor/logout.php" class="sidebar-item" style="color:var(--red);">Keluar</a>
        </div>
    </aside>

    <main class="main-content">
        <div class="section-heading" style="margin-bottom:20px;">
            <h2>Semua Laporan <span style="font-size:1rem;color:var(--stone);font-weight:400;">(<?= count($rows) ?>)</span></h2>
        </div>

        <div class="card" style="margin-bottom:20px;">
            <div class="card-body" style="padding:16px 24px;">
                <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
                    <div>
                        <label class="form-label">Status</label>
                        <select name="status" class="form-control" style="min-width:140px;">
                            <option value="">Semua</option>
                            <?php foreach ($status_labels as $val => $lbl): ?>
                            <option value="<?= $val ?>" <?= $filter_status===$val ? 'selected' : '' ?>><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Kategori</label>
                        <select name="kategori" class="form-control" style="min-width:160px;">
                            <option value="0">Semua</option>
                            <?php foreach ($kategori_list as $k): ?>
                            <option value="<?= $k['id_kategori'] ?>" <?= $filter_kategori==$k['id_kategori'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kategori']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Guru</label>
                        <select name="guru" class="form-control" style="min-width:160px;">
                            <option value="0">Semua</option>
                            <?php foreach ($guru_list as $g): ?>
                            <option value="<?= $g['id_user'] ?>" <?= $filter_guru==$g['id_user'] ? 'selected' : '' ?>><?= htmlspecialchars($g['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                    <a href="/silapor/admin/laporan.php" class="btn btn-ghost">Reset</a>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="table-wrap">
                <?php if ($rows): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Judul</th>
                            <th>Kategori</th>
                            <th>Penerima</th>
                            <th>Tanggal</th>
                            <th>Prioritas</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><span style="font-size:0.75rem;font-weight:700;color:var(--stone);"><?= htmlspecialchars($row['kode_laporan']) ?></span></td>
                            <td style="max-width:220px;">
                                <span style="font-weight:500;"><?= htmlspecialchars($row['judul']) ?></span>
                                <?php if ($row['lokasi']): ?><br><span class="text-muted"><?= htmlspecialchars($row['lokasi']) ?></span><?php endif; ?>
                            </td>
                            <td><span class="kategori-dot" style="background:<?= htmlspecialchars($row['warna']) ?>"></span><?= htmlspecialchars($row['nama_kategori']) ?></td>
                            <td><?= htmlspecialchars($row['nama_penerima'] ?? '-') ?></td>
                            <td style="font-size:0.85rem;"><?= date('d M Y', strtotime($row['tanggal_lapor'])) ?></td>
                            <td><span class="badge badge-<?= $row['prioritas'] ?>"><?= ucfirst($row['prioritas']) ?></span></td>
                            <td><span class="badge badge-<?= $row['status'] ?>"><?= $status_labels[$row['status']] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="empty-state">
                    <svg width="48" height="48" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    <h3>Tidak ada laporan ditemukan</h3>
                    <p>Coba ubah filter pencarian.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
<script src="/assets/js/main.js"></script>
</body>
</html>
