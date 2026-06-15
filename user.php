<?php
/*********************************************************
 * USERS.PHP – MANAJEMEN USER (ADMIN ONLY)
 * Revisi dengan design yang konsisten dengan index.php
 *********************************************************/

include "config.php";

// ==================== KONFIGURASI KEAMANAN ====================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek apakah user sudah login
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$nama = htmlspecialchars($_SESSION['user']['nama'] ?? '', ENT_QUOTES, 'UTF-8');
$role = htmlspecialchars($_SESSION['user']['role'] ?? '', ENT_QUOTES, 'UTF-8');

// Hanya admin yang bisa mengakses halaman ini
if ($role !== 'admin') {
    header("Location: index.php");
    exit;
}

// ==================== CSRF PROTECTION ====================
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ==================== HANDLE ACTIONS ====================
$pesan = "";
$pesan_type = "success";

// ADD USER
if (isset($_POST['add_user'])) {
    // Validasi CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $pesan = "Token keamanan tidak valid.";
        $pesan_type = "danger";
    } else {
        $new_nama = trim(htmlspecialchars($_POST['nama'] ?? '', ENT_QUOTES, 'UTF-8'));
        $new_username = trim(htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8'));
        $new_password = $_POST['password'] ?? '';
        $new_role = $_POST['role'] ?? 'user';
        
        // Validasi input
        if (empty($new_nama) || empty($new_username) || empty($new_password)) {
            $pesan = "Semua field harus diisi.";
            $pesan_type = "danger";
        } else {
            // Check if username already exists menggunakan prepared statement
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->bind_param("s", $new_username);
            $stmt->execute();
            $stmt->store_result();
            
            if ($stmt->num_rows > 0) {
                $pesan = "❌ Username sudah digunakan";
                $pesan_type = "danger";
            } else {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                $stmt = $conn->prepare("INSERT INTO users (nama, username, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
                $stmt->bind_param("ssss", $new_nama, $new_username, $hashed_password, $new_role);
                
                if ($stmt->execute()) {
                    $pesan = "✅ User berhasil ditambahkan";
                    $pesan_type = "success";
                    
                    // Regenerate CSRF token setelah operasi sukses
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                } else {
                    $pesan = "❌ Gagal menambahkan user: " . $conn->error;
                    $pesan_type = "danger";
                }
                $stmt->close();
            }
        }
    }
}

// UPDATE USER
if (isset($_POST['update_user'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $pesan = "Token keamanan tidak valid.";
        $pesan_type = "danger";
    } else {
        $user_id = (int)$_POST['user_id'];
        $upd_nama = trim(htmlspecialchars($_POST['nama'] ?? '', ENT_QUOTES, 'UTF-8'));
        $upd_username = trim(htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8'));
        $upd_role = $_POST['role'] ?? 'user';
        
        // Check if username exists for other users
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->bind_param("si", $upd_username, $user_id);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $pesan = "❌ Username sudah digunakan oleh user lain";
            $pesan_type = "danger";
        } else {
            $stmt = $conn->prepare("UPDATE users SET nama = ?, username = ?, role = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("sssi", $upd_nama, $upd_username, $upd_role, $user_id);
            
            if ($stmt->execute()) {
                $pesan = "✅ User berhasil diupdate";
                $pesan_type = "success";
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } else {
                $pesan = "❌ Gagal mengupdate user: " . $conn->error;
                $pesan_type = "danger";
            }
        }
        $stmt->close();
    }
}

// RESET PASSWORD
if (isset($_POST['reset_password'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $pesan = "Token keamanan tidak valid.";
        $pesan_type = "danger";
    } else {
        $user_id = (int)$_POST['user_id'];
        $new_password = $_POST['new_password'] ?? '';
        
        if (empty($new_password)) {
            $pesan = "Password baru harus diisi.";
            $pesan_type = "danger";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $user_id);
            
            if ($stmt->execute()) {
                $pesan = "✅ Password berhasil direset";
                $pesan_type = "success";
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } else {
                $pesan = "❌ Gagal mereset password: " . $conn->error;
                $pesan_type = "danger";
            }
            $stmt->close();
        }
    }
}

// DELETE USER
if (isset($_POST['delete_user'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $pesan = "Token keamanan tidak valid.";
        $pesan_type = "danger";
    } else {
        $user_id = (int)$_POST['user_id'];
        
        // Prevent deleting yourself
        if ($user_id == $_SESSION['user']['id']) {
            $pesan = "❌ Anda tidak bisa menghapus akun sendiri";
            $pesan_type = "danger";
        } else {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            
            if ($stmt->execute()) {
                $pesan = "✅ User berhasil dihapus";
                $pesan_type = "success";
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } else {
                $pesan = "❌ Gagal menghapus user: " . $conn->error;
                $pesan_type = "danger";
            }
            $stmt->close();
        }
    }
}

// ==================== GET ALL USERS ====================
$stmt = $conn->prepare("SELECT id, nama, username, role, DATE_FORMAT(created_at, '%d/%m/%Y') as tanggal_buat FROM users ORDER BY id ASC");
$stmt->execute();
$result = $stmt->get_result();
$users = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Hitung jumlah user
$total_users = count($users);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen User - Dokumen Terkendali</title>
<link rel="icon" type="image/png" sizes="32x32" href="assets/logo.png">
<link rel="shortcut icon" type="image/png" href="assets/logo.png">
<link rel="apple-touch-icon" href="assets/logo.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --primary-color: #1d4ed8;
    --secondary-color: #0f172a;
    --accent-color: #60a5fa;
    --light-blue: #e0f2fe;
    --bg-color: #f0f9ff;
    --nav-height: 74px;
    --nav-glass: linear-gradient(102deg, rgba(15, 23, 42, 0.92) 0%, rgba(28, 63, 122, 0.9) 100%);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: var(--light-blue);
    color: #1e293b;
    min-height: 100vh;
}

/* ================= NAVBAR ================= */
.navbar-custom {
    background: var(--nav-glass);
    backdrop-filter: blur(16px);
    border-bottom: 1px solid rgba(148, 163, 184, 0.22);
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.28);
    padding: 0.75rem 1.4rem;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1030;
    height: var(--nav-height);
}

.navbar-inner {
    height: 100%;
}

.navbar-custom .navbar-brand {
    font-weight: 700;
    color: white !important;
    text-decoration: none;
}

.navbar-custom .btn-link {
    text-decoration: none;
}

.top-brand {
    gap: 12px;
}

.brand-logo-wrap {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.13);
    border: 1px solid rgba(255, 255, 255, 0.2);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.brand-logo-wrap img {
    max-width: 30px;
    max-height: 30px;
    object-fit: contain;
}

.brand-copy {
    display: flex;
    flex-direction: column;
    line-height: 1.15;
}

.brand-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: #f8fbff;
    letter-spacing: 0.02em;
}

.brand-subtitle {
    font-size: 0.72rem;
    color: rgba(226, 238, 255, 0.8);
    margin-top: 3px;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.user-badge {
    background: rgba(255, 255, 255, 0.12);
    color: #eff6ff;
    padding: 0.52rem 0.9rem;
    border-radius: 999px;
    font-weight: 500;
    font-size: 0.86rem;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.btn-back {
    background: linear-gradient(120deg, #0ea5e9, #0284c7);
    border: none;
    color: white;
    padding: 0.55rem 0.95rem;
    border-radius: 11px;
    font-size: 0.84rem;
    font-weight: 600;
    transition: all 0.2s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-back:hover {
    background: linear-gradient(120deg, #0284c7, #0369a1);
    color: white;
    transform: translateY(-1px);
    box-shadow: 0 10px 18px rgba(2, 132, 199, 0.3);
}

/* ================= MAIN CONTENT ================= */
.main-container {
    margin-top: var(--nav-height);
    padding: 2rem 2.5rem;
    min-height: calc(100vh - var(--nav-height));
    background: var(--bg-color);
}

/* ================= HEADER ================= */
.page-header {
    margin-bottom: 2rem;
}

.page-header h1 {
    color: var(--secondary-color);
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.stats-card {
    background: #ffffff;
    border: 1px solid #d7e4f0;
    border-radius: 14px;
    padding: 1rem;
    text-align: center;
    box-shadow: 0 3px 10px rgba(15, 23, 42, 0.05);
}

.stats-number {
    font-size: 2rem;
    font-weight: 700;
    color: var(--primary-color);
    display: block;
}

.stats-label {
    font-size: 0.9rem;
    color: #64748b;
}

/* ================= ALERT ================= */
.alert-custom {
    border-left: 5px solid;
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    animation: slideDown 0.3s ease;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* ================= CARDS ================= */
.card-custom {
    background: #ffffff;
    border: 1px solid #d7e4f0;
    border-radius: 14px;
    box-shadow: 0 3px 10px rgba(15, 23, 42, 0.05);
    margin-bottom: 2rem;
    overflow: hidden;
}

.card-header-custom {
    background: #f8fbff;
    color: #1a3650;
    border-bottom: 1px solid #e2ebf3;
    padding: 1rem 1.3rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
}

.card-body-custom {
    padding: 1.5rem;
}

/* ================= FORM ================= */
.form-control, .form-select {
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 10px 15px;
    transition: all 0.3s ease;
}

.form-control:focus, .form-select:focus {
    border-color: var(--accent-color);
    box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.15);
    outline: none;
}

.form-label {
    font-weight: 600;
    color: #334155;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
}

/* ================= BUTTONS ================= */
.btn-add {
    background: #0f766e;
    border: none;
    color: white;
    padding: 10px 24px;
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.2s ease;
}

.btn-add:hover {
    background: #115e59;
    transform: translateY(-1px);
    box-shadow: 0 8px 18px rgba(15, 118, 110, 0.25);
    color: white;
}

.btn-primary-custom {
    background: var(--primary-color);
    border: none;
    color: white;
    padding: 8px 20px;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-primary-custom:hover {
    background: #1e40af;
    color: white;
    transform: translateY(-2px);
}

/* ================= TABLE ================= */
.table-wrapper {
    overflow-x: auto;
    border-radius: 12px;
    border: 1px solid #dbe7f2;
}

.table-custom {
    margin: 0;
    border-collapse: separate;
    border-spacing: 0;
}

.table-custom thead {
    background: #f8fafc;
}

.table-custom thead th {
    padding: 1rem 1.25rem;
    font-weight: 600;
    color: #334155;
    border-bottom: 1px solid #dbe5ef;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.table-custom tbody tr {
    transition: all 0.2s ease;
    border-bottom: 1px solid #edf2f7;
}

.table-custom tbody tr:hover {
    background: #f9fbfe;
}

.table-custom tbody td {
    padding: 1rem 1.25rem;
    vertical-align: middle;
    color: #475569;
}

/* ================= BADGES ================= */
.badge-role {
    padding: 6px 12px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

.badge-admin {
    background: #eef2ff;
    color: #4338ca;
    border: 1px solid #c7d2fe;
}

.badge-user {
    background: #e0f2fe;
    color: #0369a1;
    border: 1px solid #bae6fd;
}

/* ================= ACTION BUTTONS ================= */
.action-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.btn-action {
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.85rem;
    font-weight: 500;
    transition: all 0.3s ease;
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.btn-edit {
    background: #fbbf24;
    color: #78350f;
}

.btn-edit:hover {
    background: #f59e0b;
    color: #78350f;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(251, 191, 36, 0.3);
}

.btn-reset {
    background: #60a5fa;
    color: white;
}

.btn-reset:hover {
    background: #3b82f6;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

.btn-delete {
    background: #ef4444;
    color: white;
}

.btn-delete:hover {
    background: #dc2626;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
}

/* ================= MODAL ================= */
.modal-content {
    border: none;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 10px 40px rgba(0,0,0,0.1);
}

.modal-header {
    background: #f8fbff;
    color: #1a3650;
    border-bottom: 1px solid #e2ebf3;
    padding: 1rem 1.3rem;
}

.modal-header .btn-close {
    filter: none;
    opacity: 0.7;
}

.modal-header .btn-close:hover {
    opacity: 1;
}

.modal-title {
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
}

.modal-body {
    padding: 1.5rem;
}

.modal-footer {
    border: none;
    padding: 1rem 1.5rem;
    background: #f8fafc;
}

/* ================= RESPONSIVE ================= */
@media (max-width: 768px) {
    .main-container {
        padding: 1.5rem;
    }
    
    .navbar-custom {
        padding: 0.75rem 1rem;
    }

    .brand-title {
        font-size: 0.98rem;
    }

    .brand-subtitle {
        font-size: 0.67rem;
    }
    
    .user-info {
        gap: 10px;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .btn-action {
        width: 100%;
        justify-content: center;
    }
    
    .table-custom thead th,
    .table-custom tbody td {
        padding: 0.75rem 1rem;
        font-size: 0.9rem;
    }
}

@media (max-width: 576px) {
    .card-body-custom {
        padding: 1rem;
    }
    
    .form-control, .form-select {
        font-size: 0.9rem;
    }
}

/* ================= ANIMATIONS ================= */
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.table-custom tbody tr {
    animation: fadeIn 0.3s ease;
}
</style>
</head>

<body>

<!-- ================= NAVBAR ================= -->
<nav class="navbar navbar-custom">
    <div class="container-fluid px-0 navbar-inner">
        <a class="navbar-brand d-flex align-items-center top-brand" href="index.php?page=dashboard">
            <span class="brand-logo-wrap">
                <?php if (file_exists('assets/logo.png')): ?>
                    <img src="assets/logo.png" alt="Logo">
                <?php else: ?>
                    <i class="fas fa-users-cog text-white"></i>
                <?php endif; ?>
            </span>

            <span class="brand-copy">
                <span class="brand-title">Manajemen User</span>
                <span class="brand-subtitle">Dokumen Terkendali</span>
            </span>
        </a>

        <div class="user-info">
            <div class="user-badge d-none d-md-flex align-items-center">
                <i class="fas fa-user-shield me-2"></i><?= $nama ?> (Admin)
            </div>
            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i>
                Kembali ke Dashboard
            </a>
        </div>
    </div>
</nav>

<div class="main-container">

<!-- ================= PAGE HEADER ================= -->
<div class="page-header">
    <div class="row align-items-center mb-4">
        <div class="col-md-8">
            <h1><i class="fas fa-users-cog me-2"></i>Manajemen User</h1>
            <p class="text-muted mb-0">Kelola akses dan data pengguna sistem</p>
        </div>
        <div class="col-md-4">
            <div class="stats-card">
                <span class="stats-number"><?= $total_users ?></span>
                <span class="stats-label">Total Pengguna</span>
            </div>
        </div>
    </div>
</div>

<!-- ================= ALERT MESSAGES ================= -->
<?php if ($pesan): ?>
<div class="alert alert-<?= $pesan_type ?> alert-custom alert-dismissible fade show mb-4" role="alert">
    <div class="d-flex align-items-center">
        <i class="fas fa-<?= $pesan_type === 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
        <div><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?></div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- ================= ADD USER CARD ================= -->
<div class="card-custom mb-4">
    <div class="card-header-custom">
        <i class="fas fa-user-plus"></i>
        Tambah User Baru
    </div>
    <div class="card-body-custom">
        <form method="post" id="addUserForm">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Nama Lengkap *</label>
                    <input type="text" name="nama" class="form-control" placeholder="Nama lengkap" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Username *</label>
                    <input type="text" name="username" class="form-control" placeholder="Username" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" class="form-control" placeholder="Password" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Role *</label>
                    <select name="role" class="form-select" required>
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" name="add_user" class="btn btn-add w-100">
                        <i class="fas fa-plus me-1"></i> Tambah User
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ================= USERS TABLE CARD ================= -->
<div class="card-custom">
    <div class="card-header-custom d-flex justify-content-between align-items-center">
        <div>
            <i class="fas fa-users"></i>
            Daftar User Sistem
        </div>
        <span class="badge bg-primary"><?= $total_users ?> User</span>
    </div>
    
    <div class="card-body-custom p-0">
        <div class="table-wrapper">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th width="60">ID</th>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th width="120">Role</th>
                        <th width="140">Tanggal Buat</th>
                        <th width="250" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4">
                            <i class="fas fa-users-slash fa-2x text-muted mb-3 d-block"></i>
                            <p class="text-muted">Belum ada user terdaftar</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><strong>#<?= $user['id'] ?></strong></td>
                        <td>
                            <div class="fw-medium"><?= htmlspecialchars($user['nama']) ?></div>
                        </td>
                        <td>
                            <code><?= htmlspecialchars($user['username']) ?></code>
                        </td>
                        <td>
                            <span class="badge-role badge-<?= $user['role'] ?>">
                                <i class="fas fa-<?= $user['role'] === 'admin' ? 'user-shield' : 'user' ?> me-1"></i>
                                <?= ucfirst($user['role']) ?>
                            </span>
                        </td>
                        <td>
                            <small class="text-muted"><?= $user['tanggal_buat'] ?></small>
                        </td>
                        <td class="text-center">
                            <div class="action-buttons">
                                <!-- Edit Button -->
                                <button type="button" class="btn-action btn-edit" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editModal<?= $user['id'] ?>">
                                    <i class="fas fa-edit"></i>
                                    <span class="d-none d-md-inline">Edit</span>
                                </button>
                                
                                <!-- Reset Password Button -->
                                <button type="button" class="btn-action btn-reset" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#resetModal<?= $user['id'] ?>">
                                    <i class="fas fa-key"></i>
                                    <span class="d-none d-md-inline">Reset</span>
                                </button>
                                
                                <!-- Delete Button (hide for current user) -->
                                <?php if ($user['id'] != $_SESSION['user']['id']): ?>
                                <button type="button" class="btn-action btn-delete" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#deleteModal<?= $user['id'] ?>">
                                    <i class="fas fa-trash"></i>
                                    <span class="d-none d-md-inline">Hapus</span>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    
                    <!-- Edit Modal -->
                    <div class="modal fade" id="editModal<?= $user['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">
                                        <i class="fas fa-edit me-2"></i>Edit User
                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label">Nama Lengkap</label>
                                            <input type="text" name="nama" class="form-control" 
                                                   value="<?= htmlspecialchars($user['nama']) ?>" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Username</label>
                                            <input type="text" name="username" class="form-control" 
                                                   value="<?= htmlspecialchars($user['username']) ?>" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Role</label>
                                            <select name="role" class="form-select" required>
                                                <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>User</option>
                                                <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="update_user" class="btn btn-primary-custom">
                                            <i class="fas fa-save me-1"></i> Simpan Perubahan
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reset Password Modal -->
                    <div class="modal fade" id="resetModal<?= $user['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">
                                        <i class="fas fa-key me-2"></i>Reset Password
                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    
                                    <div class="modal-body">
                                        <p class="mb-3">Reset password untuk user:</p>
                                        <div class="alert alert-info">
                                            <i class="fas fa-user me-2"></i>
                                            <strong><?= htmlspecialchars($user['nama']) ?></strong>
                                            <small class="d-block text-muted mt-1">@<?= htmlspecialchars($user['username']) ?></small>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Password Baru *</label>
                                            <input type="password" name="new_password" class="form-control" 
                                                   placeholder="Masukkan password baru" required>
                                            <small class="text-muted">Password minimal 6 karakter</small>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="reset_password" class="btn btn-primary-custom">
                                            <i class="fas fa-check me-1"></i> Reset Password
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Delete Modal -->
                    <?php if ($user['id'] != $_SESSION['user']['id']): ?>
                    <div class="modal fade" id="deleteModal<?= $user['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">
                                        <i class="fas fa-exclamation-triangle me-2"></i>Konfirmasi Hapus
                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    
                                    <div class="modal-body">
                                        <div class="text-center mb-4">
                                            <i class="fas fa-trash-alt fa-3x text-danger mb-3"></i>
                                            <p class="mb-2">Apakah Anda yakin ingin menghapus user ini?</p>
                                            <div class="alert alert-warning">
                                                <strong><?= htmlspecialchars($user['nama']) ?></strong>
                                                <small class="d-block text-muted">@<?= htmlspecialchars($user['username']) ?></small>
                                            </div>
                                            <p class="text-danger small mb-0">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Tindakan ini tidak dapat dibatalkan!
                                            </p>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="delete_user" class="btn btn-delete">
                                            <i class="fas fa-trash me-1"></i> Ya, Hapus User
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Password validation
document.getElementById('addUserForm')?.addEventListener('submit', function(e) {
    const password = this.querySelector('input[name="password"]');
    if (password.value.length < 6) {
        e.preventDefault();
        alert('Password minimal 6 karakter');
        password.focus();
    }
});

// Auto-hide alert after 5 seconds
setTimeout(() => {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);

// Confirm before reset password
document.querySelectorAll('[data-bs-target^="#resetModal"]').forEach(button => {
    button.addEventListener('click', function() {
        const modalId = this.getAttribute('data-bs-target');
        const modal = document.querySelector(modalId);
        const form = modal.querySelector('form');
        
        form.addEventListener('submit', function(e) {
            const password = this.querySelector('input[name="new_password"]');
            if (password.value.length < 6) {
                e.preventDefault();
                alert('Password baru minimal 6 karakter');
                password.focus();
            }
        });
    });
});
</script>
</body>
</html>