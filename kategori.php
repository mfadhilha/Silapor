<?php
require_once __DIR__ . '/../config/db.php';
requireLogin('admin');

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tambah') {
    $nama  = trim($_POST['nama_kategori'] ?? '');
    $desk  = trim($_POST['deskripsi'] ?? '');
    $warna = $_POST['warna'] ?? '#555555';

    if (!$nama) {
        $error = 'Nama kategori tidak boleh kosong.';
    } else {
        $stmt = $conn->prepare("INSERT INTO kategori_laporan (nama_kategori, deskripsi, warna) VALUES (?,?,?)");
        $stmt->bind_param('sss', $nama, $desk, $warna);
        $stmt->execute() ? $success = 'Kategori berhasil ditambahkan.' : $error = 'Gagal menambah kategori.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    $id = (int)$_POST['id_kategori'];
    $conn->prepare("UPDATE kategori_laporan SET is_active = 1 - is_active WHERE id_kategori = ?")->bind_param('i', $id) || null;
    $stmt = $conn->prepare("UPDATE kategori_laporan SET is_active = 1 - is_active WHERE id_kategori = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $success = 'Status kategori diperbarui.';
}

$kategori_list = $conn->query("SELECT * FROM kategori_laporan ORDER BY nama_kategori")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kategori - Admin SILAPOR</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include '../partials/navbar.php'; ?>

<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-section">
            <div class="sidebar-label">Admin Panel</div>
            <a href="/silapor/admin/index.php" class="sidebar-item">Dashboard</a>
            <a href="/silapor/admin/laporan.php" class="sidebar-item">Semua Laporan</a>
            <a href="/silapor/admin/users.php" class="sidebar-item">Manajemen Pengguna</a>
            <a href="/silapor/admin/kategori.php" class="sidebar-item active">Kategori</a>
        </div>
        <div class="sidebar-divider"></div>
        <div class="sidebar-section">
            <a href="/silapor/logout.php" class="sidebar-item" style="color:var(--red);">Keluar</a>
        </div>
    </aside>

    <main class="main-content">
        <?php if ($success): ?><div class="alert alert-success" data-auto-close><?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error" data-auto-close><?= $error ?></div><?php endif; ?>

        <div style="display:grid;grid-template-columns:1fr 320px;gap:24px;align-items:start;">

            <div>
                <div class="section-heading"><h2>Kategori Laporan</h2></div>
                <div class="card">
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Warna</th>
                                    <th>Nama Kategori</th>
                                    <th>Deskripsi</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($kategori_list as $k): ?>
                                <tr>
                                    <td>
                                        <span style="display:inline-block;width:24px;height:24px;border-radius:4px;background:<?= htmlspecialchars($k['warna']) ?>;border:1px solid rgba(0,0,0,0.1);"></span>
                                    </td>
                                    <td style="font-weight:500;"><?= htmlspecialchars($k['nama_kategori']) ?></td>
                                    <td style="font-size:0.85rem;color:var(--stone);max-width:220px;"><?= htmlspecialchars($k['deskripsi'] ?? '') ?></td>
                                    <td><?= $k['is_active'] ? '<span class="badge badge-selesai">Aktif</span>' : '<span class="badge badge-ditolak">Nonaktif</span>' ?></td>
                                    <td>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="id_kategori" value="<?= $k['id_kategori'] ?>">
                                            <button class="btn btn-ghost btn-sm"><?= $k['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div>
                <div class="section-heading"><h2>Tambah Kategori</h2></div>
                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="tambah">
                            <div class="form-group">
                                <label class="form-label">Nama Kategori <span class="text-red">*</span></label>
                                <input type="text" name="nama_kategori" class="form-control" placeholder="Nama kategori" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Deskripsi</label>
                                <textarea name="deskripsi" class="form-control" rows="3" placeholder="Deskripsi singkat kategori ini"></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Warna Label</label>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <input type="color" name="warna" value="#c84b2f"
                                           style="width:44px;height:38px;border:1.5px solid var(--stone-light);border-radius:var(--radius);cursor:pointer;padding:2px;">
                                    <span class="text-muted" style="font-size:0.8rem;">Pilih warna untuk label kategori</span>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Tambah Kategori</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<script src="/assets/js/main.js"></script>
</body>
</html>
