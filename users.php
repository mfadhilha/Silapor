<?php
require_once __DIR__ . '/../config/db.php';
requireLogin('admin');
 
$success = '';
$error   = '';
 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tambah') {
    $nama     = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $email    = trim($_POST['email'] ?? '');
    $id_role  = (int)($_POST['id_role'] ?? 0);
 
    if (!$nama || !$username || !$password || !$id_role) {
        $error = 'Mohon lengkapi semua kolom yang wajib diisi.';
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("INSERT INTO users (id_role, nama, username, password, email) VALUES (?,?,?,?,?)");
        $stmt->bind_param('issss', $id_role, $nama, $username, $hash, $email);
        try {
            $stmt->execute();
            $success = 'Pengguna berhasil ditambahkan.';
        } catch (mysqli_sql_exception $e) {
            $error = 'Error: ' . $e->getMessage() . ' (code: ' . $e->getCode() . ')';
        }
    }
}
 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    $id       = (int)($_POST['id_user'] ?? 0);
    $nama     = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $id_role  = (int)($_POST['id_role'] ?? 0);
    $password = $_POST['password'] ?? '';
 
    if (!$nama || !$username || !$id_role) {
        $error = 'Mohon lengkapi semua kolom yang wajib diisi.';
    } else {
        if (!empty($password)) {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("UPDATE users SET nama=?, username=?, email=?, id_role=?, password=? WHERE id_user=?");
            $stmt->bind_param('sssssi', $nama, $username, $email, $id_role, $hash, $id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET nama=?, username=?, email=?, id_role=? WHERE id_user=?");
            $stmt->bind_param('sssii', $nama, $username, $email, $id_role, $id);
        }
        if ($stmt->execute()) {
            $success = 'Data pengguna berhasil diperbarui.';
        } else {
            $error = 'Username sudah digunakan oleh pengguna lain.';
        }
    }
}
 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hapus') {
    $id = (int)($_POST['id_user'] ?? 0);
    if ($id === (int)$_SESSION['id_user']) {
        $error = 'Tidak dapat menghapus akun yang sedang digunakan.';
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id_user = ?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $success = 'Pengguna berhasil dihapus.';
        } else {
            $error = 'Gagal menghapus pengguna.';
        }
    }
}
 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    $id = (int)($_POST['id_user'] ?? 0);
    $stmt = $conn->prepare("UPDATE users SET is_active = 1 - is_active WHERE id_user = ? AND id_user != ?");
    $stmt->bind_param('ii', $id, $_SESSION['id_user']);
    $stmt->execute();
    $success = 'Status pengguna diperbarui.';
}
 
$users = $conn->query("
    SELECT u.*, r.nama_role FROM users u
    JOIN roles r ON u.id_role = r.id_role
    ORDER BY r.nama_role, u.nama
")->fetch_all(MYSQLI_ASSOC);
 
$roles = $conn->query("SELECT * FROM roles ORDER BY id_role")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen Pengguna - Admin SILAPOR</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(26,20,16,0.55);
    z-index: 500;
    align-items: center;
    justify-content: center;
    padding: 24px;
}
.modal-overlay.active {
    display: flex;
}
.modal {
    background: var(--white);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-lg);
    width: 100%;
    max-width: 480px;
    animation: modalIn 0.2s ease;
}
@keyframes modalIn {
    from { opacity: 0; transform: translateY(-16px) scale(0.98); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}
.modal-header {
    padding: 20px 24px;
    border-bottom: 1px solid var(--stone-light);
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.modal-header h3 { font-size: 1rem; }
.modal-close {
    background: none;
    border: none;
    cursor: pointer;
    color: var(--stone);
    padding: 4px;
    border-radius: var(--radius);
    display: flex;
    align-items: center;
    transition: color 0.15s;
}
.modal-close:hover { color: var(--ink); }
.modal-body { padding: 24px; }
.modal-footer {
    padding: 16px 24px;
    border-top: 1px solid var(--stone-light);
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}
 
.confirm-icon {
    width: 52px;
    height: 52px;
    background: #fee2e2;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
}
.confirm-icon svg { color: #ef4444; }
.confirm-text { text-align: center; margin-bottom: 8px; }
.confirm-text h3 { margin-bottom: 6px; }
.confirm-text p { font-size: 0.875rem; color: var(--stone); }
 
.action-group { display: flex; gap: 6px; }
.btn-danger {
    background: transparent;
    color: var(--red);
    border: 1.5px solid #fecaca;
    padding: 6px 12px;
    font-size: 0.8rem;
}
.btn-danger:hover { background: var(--red); color: var(--white); border-color: var(--red); }
 
.password-hint {
    font-size: 0.78rem;
    color: var(--stone);
    margin-top: 4px;
}
</style>
</head>
<body>
<?php include '../partials/navbar.php'; ?>
 
<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-section">
            <div class="sidebar-label">Admin Panel</div>
            <a href="/silapor/admin/index.php" class="sidebar-item">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                Dashboard
            </a>
            <a href="/silapor/admin/laporan.php" class="sidebar-item">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Semua Laporan
            </a>
            <a href="/silapor/admin/users.php" class="sidebar-item active">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                Manajemen Pengguna
            </a>
            <a href="/silapor/admin/kategori.php" class="sidebar-item">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                Kategori
            </a>
        </div>
        <div class="sidebar-divider"></div>
        <div class="sidebar-section">
            <a href="/silapor/logout.php" class="sidebar-item" style="color:var(--red);">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                Keluar
            </a>
        </div>
    </aside>
 
    <main class="main-content">
        <?php if ($success): ?><div class="alert alert-success" data-auto-close><?= htmlspecialchars($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error" data-auto-close><?= htmlspecialchars($error) ?></div><?php endif; ?>
 
        <div style="display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start;">
 
            <div>
                <div class="section-heading">
                    <h2>Pengguna Sistem</h2>
                </div>
                <div class="card">
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th style="text-align:center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td style="font-weight:500;"><?= htmlspecialchars($u['nama']) ?></td>
                                    <td style="font-size:0.85rem;color:var(--stone);"><?= htmlspecialchars($u['username']) ?></td>
                                    <td>
                                        <span class="badge" style="background:var(--cream-dark);color:var(--ink-soft);">
                                            <?= htmlspecialchars($u['nama_role']) ?>
                                        </span>
                                    </td>
                                    <td style="font-size:0.85rem;"><?= htmlspecialchars($u['email'] ?? '-') ?></td>
                                    <td>
                                        <?php if ($u['is_active']): ?>
                                        <span class="badge badge-selesai">Aktif</span>
                                        <?php else: ?>
                                        <span class="badge badge-ditolak">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-group" style="justify-content:center;">
                                            <button type="button" class="btn btn-ghost btn-sm"
                                                onclick="openEditModal(<?= htmlspecialchars(json_encode($u)) ?>)">
                                                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                                Edit
                                            </button>
 
                                            <?php if ($u['id_user'] != $_SESSION['id_user']): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="toggle">
                                                <input type="hidden" name="id_user" value="<?= $u['id_user'] ?>">
                                                <button type="submit" class="btn btn-ghost btn-sm">
                                                    <?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                </button>
                                            </form>
 
                                            <button type="button" class="btn btn-danger btn-sm"
                                                onclick="openDeleteModal(<?= $u['id_user'] ?>, '<?= htmlspecialchars($u['nama'], ENT_QUOTES) ?>')">
                                                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                Hapus
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
 
            <div>
                <div class="section-heading"><h2>Tambah Pengguna</h2></div>
                <div class="card">
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="tambah">
                            <div class="form-group">
                                <label class="form-label">Nama Lengkap <span class="text-red">*</span></label>
                                <input type="text" name="nama" class="form-control" placeholder="Nama lengkap" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Role <span class="text-red">*</span></label>
                                <select name="id_role" class="form-control" required>
                                    <option value="">-- Pilih role --</option>
                                    <?php foreach ($roles as $r): ?>
                                    <option value="<?= $r['id_role'] ?>"><?= ucfirst(htmlspecialchars($r['nama_role'])) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Username <span class="text-red">*</span></label>
                                <input type="text" name="username" class="form-control" placeholder="Username unik" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Password <span class="text-red">*</span></label>
                                <input type="password" name="password" class="form-control" placeholder="Min. 6 karakter" required minlength="6">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" placeholder="email@sekolah.id">
                            </div>
                            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Tambah Pengguna</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
 
<div class="modal-overlay" id="modalEdit">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Pengguna</h3>
            <button class="modal-close" onclick="closeModal('modalEdit')">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id_user" id="edit_id_user">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap <span class="text-red">*</span></label>
                    <input type="text" name="nama" id="edit_nama" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Role <span class="text-red">*</span></label>
                    <select name="id_role" id="edit_id_role" class="form-control" required>
                        <?php foreach ($roles as $r): ?>
                        <option value="<?= $r['id_role'] ?>"><?= ucfirst(htmlspecialchars($r['nama_role'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Username <span class="text-red">*</span></label>
                    <input type="text" name="username" id="edit_username" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" id="edit_email" class="form-control">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Password Baru</label>
                    <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ingin diganti" minlength="6">
                    <p class="password-hint">Biarkan kosong jika tidak ingin mengubah password.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost btn-sm" onclick="closeModal('modalEdit')">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
 
<div class="modal-overlay" id="modalHapus">
    <div class="modal">
        <form method="POST" action="">
            <input type="hidden" name="action" value="hapus">
            <input type="hidden" name="id_user" id="hapus_id_user">
            <div class="modal-body" style="padding-top:32px;">
                <div class="confirm-icon">
                    <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>
                <div class="confirm-text">
                    <h3>Hapus Pengguna?</h3>
                    <p>Akun <strong id="hapus_nama"></strong> akan dihapus permanen dan tidak dapat dikembalikan.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost btn-sm" onclick="closeModal('modalHapus')">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm" style="background:var(--red);">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>
 
<script src="/silapor/assets/js/main.js"></script>
<script>
function openEditModal(user) {
    document.getElementById('edit_id_user').value  = user.id_user;
    document.getElementById('edit_nama').value     = user.nama;
    document.getElementById('edit_username').value = user.username;
    document.getElementById('edit_email').value    = user.email ?? '';
    document.getElementById('edit_id_role').value  = user.id_role;
    document.getElementById('modalEdit').classList.add('active');
}
 
function openDeleteModal(id, nama) {
    document.getElementById('hapus_id_user').value = id;
    document.getElementById('hapus_nama').textContent = nama;
    document.getElementById('modalHapus').classList.add('active');
}
 
function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}
 
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function(e) {
        if (e.target === this) closeModal(this.id);
    });
});
 
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay.active').forEach(m => m.classList.remove('active'));
    }
});
</script>
</body>
</html>
 