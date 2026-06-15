<?php
/*********************************************************
 * INDEX.PHP â€“ DASHBOARD BIRU MUDA + SIDEBAR HITAM
 * REVISI: TOKEN DIPINDAHKAN KE UPLOAD.PHP
 *********************************************************/

include "config.php";
include "config-path.php";

// ==================== KONFIGURASI KEAMANAN ====================
date_default_timezone_set('Asia/Jakarta');

// FIX session double dengan security improvements
if (session_status() === PHP_SESSION_NONE) {
    // Session configuration untuk keamanan
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 1 : 0);
    
    session_start();
    
    // Regenerasi session ID untuk mencegah fixation
    if (!isset($_SESSION['last_regeneration']) || time() - $_SESSION['last_regeneration'] > 300) {
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }
}

// Cek apakah user sudah login
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// ==================== VALIDASI INPUT ====================
$nama = htmlspecialchars($_SESSION['user']['nama'] ?? '', ENT_QUOTES, 'UTF-8');
$role = htmlspecialchars($_SESSION['user']['role'] ?? '', ENT_QUOTES, 'UTF-8');

// Validasi halaman yang diizinkan
$allowed_pages = [
    'dashboard', 
    'sop', 
    'panduan', 
    'pedoman-pelayanan', 
    'pedoman-pengorganisasian', 
    'pedoman-kerja',
    'program-kerja',
    'formulir'
];

$page = isset($_GET['page']) ? trim($_GET['page']) : 'dashboard';
$page = in_array($page, $allowed_pages) ? $page : 'dashboard';

// Variabel pencarian global dengan sanitasi
$q = isset($_GET['q']) ? trim(htmlspecialchars($_GET['q'], ENT_QUOTES, 'UTF-8')) : '';

// ==================== STATISTIK DENGAN PREPARED STATEMENT ====================
function getDocumentCount($conn, $jenis = null) {
    if ($jenis) {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM dokumen WHERE jenis = ?");
        $stmt->bind_param("s", $jenis);
    } else {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM dokumen");
    }
    
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->close();
    
    return $count ?? 0;
}

// Ambil statistik
$stats = [
    'sop' => getDocumentCount($conn, 'SOP'),
    'panduan' => getDocumentCount($conn, 'PANDUAN'),
    'pelayanan' => getDocumentCount($conn, 'PEDOMAN-PELAYANAN'),
    'pengorganisasian' => getDocumentCount($conn, 'PEDOMAN-PENGORGANISASIAN'),
    'pedoman_kerja' => getDocumentCount($conn, 'PEDOMAN-KERJA'),
    'program' => getDocumentCount($conn, 'PROGRAM-KERJA'),
    'formulir' => getDocumentCount($conn, 'FORMULIR'),
    'total' => getDocumentCount($conn)
];

// Mapping page name ke stats key
$page_to_stats = [
    'sop' => 'sop',
    'panduan' => 'panduan',
    'pedoman-pelayanan' => 'pelayanan',
    'pedoman-pengorganisasian' => 'pengorganisasian',
    'pedoman-kerja' => 'pedoman_kerja',
    'program-kerja' => 'program',
    'formulir' => 'formulir'
];

// Get stats key untuk page saat ini
$current_stats_key = $page_to_stats[$page] ?? $page;

// ==================== PERSIAPAN FOLDER UPLOAD ====================
if (!defined('UPLOAD_DIR')) {
    define('UPLOAD_DIR', 'uploads/');
}

if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

$upload_dir = rtrim(UPLOAD_DIR, '/') . '/';

// ==================== NOTIFIKASI (HANYA TAMPILKAN, TIDAK PROSES UPLOAD) ====================
$pesan = "";
$pesan_type = "";

// AMBIL NOTIFIKASI DARI SESSION (SET OLEH UPLOAD.PHP)
if (isset($_SESSION['upload_status'])) {
    $pesan = $_SESSION['upload_status']['message'] ?? '';
    $pesan_type = $_SESSION['upload_status']['type'] ?? '';
    
    // Hapus setelah ditampilkan
    unset($_SESSION['upload_status']);
}

// ==================== GENERATE CSRF TOKEN UNTUK FORM ====================
// Token digenerate ulang setiap halaman dimuat
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// ==================== AMBIL DATA GRAFIK DARI DATABASE ====================
$current_year = date('Y');
$query = "SELECT MONTH(created_at) as bulan, COUNT(*) as jumlah 
          FROM dokumen 
          WHERE YEAR(created_at) = ? 
          GROUP BY MONTH(created_at) 
          ORDER BY bulan";

$stmt = $conn->prepare($query);
$stmt->bind_param("s", $current_year);
$stmt->execute();
$result = $stmt->get_result();

$bulan_nama = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$chart_data = [];
$chart_labels = [];

while ($row = $result->fetch_assoc()) {
    $bulan = intval($row['bulan']);
    $jumlah = intval($row['jumlah']);
    
    if ($jumlah > 0) {
        $chart_labels[] = $bulan_nama[$bulan] ?? "Bulan $bulan";
        $chart_data[] = $jumlah;
    }
}
$stmt->close();

if (empty($chart_data)) {
    $chart_labels = ['Belum ada data'];
    $chart_data = [0];
}

$chart_data_json = json_encode($chart_data);
$chart_labels_json = json_encode($chart_labels);

// ==================== AMBIL DATA DOKUMEN TERBARU ====================
$query_recent = "SELECT jenis, judul, created_at FROM dokumen ORDER BY created_at DESC LIMIT 5";
$result_recent = mysqli_query($conn, $query_recent);
$recent_docs = [];
while ($row = mysqli_fetch_assoc($result_recent)) {
    $recent_docs[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Sistem Manajemen Dokumen Terkendali">
<meta name="author" content="IT Ibnu Sina Bukittinggi">
<title>Dokumen Terkendali</title>
<link rel="icon" type="image/png" sizes="32x32" href="assets/logo.png">
<link rel="shortcut icon" type="image/png" href="assets/logo.png">
<link rel="apple-touch-icon" href="assets/logo.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
:root {
    --primary-color: #1d4ed8;
    --secondary-color: #0f172a;
    --accent-color: #60a5fa;
    --light-blue: #e0f2fe;
    --bg-color: #f0f9ff;
    --nav-height: 74px;
    --sidebar-width: 320px;
    --nav-glass: linear-gradient(102deg, rgba(15, 23, 42, 0.92) 0%, rgba(28, 63, 122, 0.9) 100%);
    --sidebar-glass: linear-gradient(180deg, #0c1b32 0%, #102742 45%, #122d4b 100%);
}

* {
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: var(--light-blue);
    color: #1e293b;
    min-height: 100vh;
    margin: 0;
    overflow-x: hidden;
}

/* Navbar */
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
    color: #f8fbff;
    text-decoration: none;
}

.navbar-custom .btn-link {
    text-decoration: none;
}

.sidebar-toggle-btn {
    border: none;
    background: rgba(255, 255, 255, 0.12);
    color: #f8fbff;
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.25s ease;
}

.sidebar-toggle-btn:hover {
    background: rgba(255, 255, 255, 0.18);
    transform: translateY(-1px);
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

.top-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}

.top-user-pill {
    padding: 0.52rem 0.9rem;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.2);
    background: rgba(255, 255, 255, 0.12);
    color: #eff6ff;
    font-size: 0.86rem;
    font-weight: 500;
    align-items: center;
}

.btn-top-manage,
.btn-top-logout {
    border: none;
    border-radius: 11px;
    padding: 0.55rem 0.95rem;
    font-size: 0.84rem;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s ease;
}

.btn-top-manage {
    background: linear-gradient(120deg, #22c55e, #16a34a);
    color: #fff;
}

.btn-top-manage:hover {
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 10px 18px rgba(22, 163, 74, 0.28);
}

.btn-top-logout {
    background: linear-gradient(120deg, #f97316, #ea580c);
    color: #fff;
}

.btn-top-logout:hover {
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 10px 18px rgba(234, 88, 12, 0.28);
}

/* Sidebar */
.sidebar {
    position: fixed;
    top: var(--nav-height);
    left: 0;
    bottom: 0;
    width: var(--sidebar-width);
    background: var(--sidebar-glass);
    border-right: 1px solid rgba(255, 255, 255, 0.08);
    overflow-y: auto;
    overflow-x: hidden;
    z-index: 1020;
    box-shadow: 6px 0 24px rgba(7, 18, 33, 0.32);
    display: flex;
    flex-direction: column;
    transition: transform 0.3s ease;
}

.sidebar-head {
    padding: 1rem 1rem 0.9rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    align-items: center;
    gap: 10px;
}

.sidebar-head-icon {
    width: 36px;
    height: 36px;
    border-radius: 11px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(96, 165, 250, 0.2);
    border: 1px solid rgba(96, 165, 250, 0.25);
    color: #bae6fd;
    flex-shrink: 0;
}

.sidebar-title {
    margin: 0;
    color: #f8fbff;
    font-weight: 600;
    font-size: 1rem;
}

.sidebar-subtitle {
    color: rgba(203, 217, 236, 0.75);
    font-size: 0.74rem;
}

.sidebar-content {
    flex: 1;
    padding: 0.9rem 0;
}

.sidebar .nav-link {
    color: #bed0e4;
    padding: 0.76rem 0.88rem;
    display: flex;
    align-items: center;
    border-radius: 12px;
    margin: 0.2rem 0.55rem;
    gap: 10px;
    transition: all 0.25s ease;
    font-size: 0.9rem;
    font-weight: 500;
    text-decoration: none;
    min-width: 0;
}

.sidebar .nav-link i {
    width: 30px;
    height: 30px;
    border-radius: 9px;
    text-align: center;
    font-size: 0.95rem;
    color: #9fd0ff;
    background: rgba(255, 255, 255, 0.09);
    border: 1px solid rgba(255, 255, 255, 0.1);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.sidebar .nav-link .nav-label {
    flex: 1 1 auto;
    min-width: 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.sidebar .nav-link:hover {
    color: #ffffff;
    background: rgba(96, 165, 250, 0.22);
    transform: translateX(3px);
}

.sidebar .nav-link.active {
    color: #ffffff;
    background: linear-gradient(110deg, rgba(59, 130, 246, 0.32), rgba(56, 189, 248, 0.24));
    border: 1px solid rgba(147, 197, 253, 0.34);
    font-weight: 600;
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.07);
}

.sidebar .nav-link .nav-count {
    background: rgba(255, 255, 255, 0.14);
    color: #e2ecff;
    border: 1px solid rgba(255, 255, 255, 0.17);
    font-size: 0.7rem;
    font-weight: 600;
    border-radius: 999px;
    min-width: 44px;
    padding: 0.22rem 0.5rem;
    text-align: center;
    margin-left: auto;
    white-space: nowrap;
    flex-shrink: 0;
}

.sidebar-footer {
    padding: 0.95rem 1rem 1.2rem;
    text-align: center;
    color: #adc3dc;
    font-size: 0.8rem;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    margin-top: auto;
}

.sidebar-footer p {
    margin: 0;
    line-height: 1.5;
}

/* Main Content */
.main-content {
    margin-left: var(--sidebar-width);
    margin-top: var(--nav-height);
    padding: 2rem 2.25rem;
    min-height: calc(100vh - var(--nav-height));
    background: linear-gradient(180deg, #f4f9ff 0%, #eff7ff 100%);
    border-radius: 18px 0 0 0;
    transition: margin-left 0.3s ease;
}

/* Dashboard Cards */
.dashboard-card {
    background: #ffffff;
    border: 1px solid #d7e4f0;
    border-radius: 14px;
    padding: 1.35rem 1rem;
    text-align: center;
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    box-shadow: 0 3px 10px rgba(15, 23, 42, 0.05);
    height: 100%;
}

.dashboard-card:hover {
    transform: translateY(-3px);
    border-color: #c6d8e7;
    box-shadow: 0 10px 20px rgba(15, 23, 42, 0.1);
}

.dashboard-summary-card {
    background: #ffffff;
    border: 1px solid #d7e4f0;
    border-radius: 14px;
    box-shadow: 0 3px 10px rgba(15, 23, 42, 0.05);
    padding: 1.15rem 1.2rem;
}

.dashboard-summary-card .card-title {
    font-size: 1.05rem;
    font-weight: 700;
    color: #1a3650;
}

.dashboard-summary-card .card-text {
    color: #334155;
}

.stat-icon { 
    font-size: 2.8rem; 
    margin-bottom: 0.8rem; 
    opacity: 0.9; 
}
.stat-title { 
    font-size: 1.05rem; 
    font-weight: 500; 
    margin-bottom: 0.4rem; 
    color: #1e293b; 
}
.stat-number { 
    font-size: 2.6rem; 
    font-weight: 700; 
    line-height: 1; 
    color: var(--primary-color); 
}

/* Chart */
.chart-wrapper {
    background: #ffffff;
    border: 1px solid #d7e4f0;
    border-radius: 14px;
    padding: 1.5rem;
    height: 400px;
    box-shadow: 0 3px 10px rgba(15, 23, 42, 0.05);
}

.chart-wrapper h5 {
    color: #1a3650;
    font-weight: 700;
}

.recent-panel {
    background: #ffffff;
    border: 1px solid #d7e4f0;
    border-radius: 14px;
    box-shadow: 0 3px 10px rgba(15, 23, 42, 0.05);
    overflow: hidden;
}

.recent-panel-header {
    padding: 1rem 1.2rem;
    border-bottom: 1px solid #e2ebf3;
    color: #1a3650;
    font-weight: 700;
    background: #f8fbff;
}

.recent-panel-header h5 {
    margin: 0;
    font-size: 1rem;
    color: inherit;
}

.recent-panel-body {
    padding: 1rem 1.2rem;
}

/* Card Dokumen Terbaru */
.recent-doc-card {
    background: #ffffff;
    border: 1px solid #e4edf5;
    border-radius: 10px;
    padding: 1rem;
    margin-bottom: 0.75rem;
    transition: all 0.2s ease;
}

.recent-doc-card:hover {
    background: #f9fcff;
    border-color: #cadbe9;
}

.recent-doc-type {
    font-size: 0.75rem;
    padding: 0.2rem 0.5rem;
    border-radius: 4px;
    font-weight: 600;
}

/* Alert Custom */
.alert-custom {
    border-left: 5px solid;
    border-radius: 8px;
}

/* Overlay untuk mobile */
.overlay {
    display: none;
    position: fixed;
    top: var(--nav-height);
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(2, 15, 30, 0.45);
    z-index: 1019;
}

/* Responsive */
@media (max-width: 992px) {
    .sidebar {
        width: min(var(--sidebar-width), 86vw);
        transform: translateX(-110%);
    }

    .sidebar.show {
        transform: translateX(0);
    }

    .sidebar.show + .overlay {
        display: block;
    }

    .main-content {
        margin-left: 0 !important;
        padding: 1.5rem;
    }
}

@media (max-width: 768px) {
    .navbar-custom {
        padding: 0.75rem 1rem;
    }

    .brand-title {
        font-size: 0.98rem;
    }

    .brand-subtitle {
        font-size: 0.67rem;
    }

    .top-actions {
        gap: 8px;
    }

    .btn-top-manage,
    .btn-top-logout {
        padding: 0.48rem 0.72rem;
        font-size: 0.76rem;
    }

    .main-content {
        padding: 1rem;
    }
}

/* Warna untuk ikon statistik */
.text-purple { color: #8b5cf6 !important; }

/* Warna untuk tipe dokumen */
.type-sop { background-color: #dbeafe; color: #1e40af; }
.type-panduan { background-color: #f0f9ff; color: #0c4a6e; }
.type-pelayanan { background-color: #f0fdf4; color: #166534; }
.type-pengorganisasian { background-color: #faf5ff; color: #7c3aed; }
.type-program { background-color: #fefce8; color: #854d0e; }

/* ==================== MODERN TOAST NOTIFICATION STYLES ==================== */
.toast-modern {
    min-width: 350px;
    max-width: 450px;
    border: none;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.25), 0 0 0 1px rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    animation: slideInRight 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
}

@keyframes slideInRight {
    from {
        transform: translateX(120%) scale(0.9);
        opacity: 0;
    }
    to {
        transform: translateX(0) scale(1);
        opacity: 1;
    }
}

.toast-modern.hiding {
    animation: slideOutRight 0.3s ease-out forwards;
}

@keyframes slideOutRight {
    to {
        transform: translateX(120%) scale(0.9);
        opacity: 0;
    }
}

/* Success Toast - Green Gradient */
.toast-success {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
}

.toast-success .toast-icon-wrapper {
    background: rgba(255, 255, 255, 0.25);
}

.toast-success .toast-progress-bar {
    background: rgba(255, 255, 255, 0.6);
}

/* Danger Toast - Red Gradient */
.toast-danger {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    color: white;
}

.toast-danger .toast-icon-wrapper {
    background: rgba(255, 255, 255, 0.25);
}

.toast-danger .toast-progress-bar {
    background: rgba(255, 255, 255, 0.6);
}

/* Warning Toast - Orange Gradient */
.toast-warning {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    color: white;
}

.toast-warning .toast-icon-wrapper {
    background: rgba(255, 255, 255, 0.25);
}

.toast-warning .toast-progress-bar {
    background: rgba(255, 255, 255, 0.6);
}

/* Info Toast - Blue Gradient */
.toast-info {
    background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
    color: white;
}

.toast-info .toast-icon-wrapper {
    background: rgba(255, 255, 255, 0.25);
}

.toast-info .toast-progress-bar {
    background: rgba(255, 255, 255, 0.6);
}

/* Toast Header */
.toast-header-modern {
    background: transparent;
    border: none;
    padding: 1.25rem 1.5rem 0.75rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 12px;
}

.toast-icon-wrapper {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
    flex-shrink: 0;
    animation: iconPulse 0.5s ease-out;
}

@keyframes iconPulse {
    0% {
        transform: scale(0);
    }
    50% {
        transform: scale(1.1);
    }
    100% {
        transform: scale(1);
    }
}

.toast-title {
    font-size: 1.05rem;
    font-weight: 700;
    letter-spacing: 0.3px;
    text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
}

.btn-close-white {
    filter: brightness(0) invert(1);
    opacity: 0.7;
    transition: all 0.2s ease;
}

.btn-close-white:hover {
    opacity: 1;
    transform: scale(1.1);
}

/* Toast Body */
.toast-body-modern {
    padding: 0.75rem 1.5rem 1.25rem 1.5rem;
    font-size: 0.95rem;
    line-height: 1.6;
    color: rgba(255, 255, 255, 0.95);
}

.toast-body-modern strong {
    font-weight: 700;
    color: white;
    text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
}

/* Progress Bar */
.toast-progress {
    height: 4px;
    background: rgba(0, 0, 0, 0.15);
    overflow: hidden;
    position: relative;
}

.toast-progress-bar {
    height: 100%;
    width: 100%;
    transform-origin: left;
    animation: progressShrink 5s linear forwards;
    box-shadow: 0 0 10px rgba(255, 255, 255, 0.3);
}

@keyframes progressShrink {
    from {
        transform: scaleX(1);
    }
    to {
        transform: scaleX(0);
    }
}

/* Responsive Toast */
@media (max-width: 576px) {
    .toast-modern {
        min-width: 300px;
        max-width: calc(100vw - 2rem);
        border-radius: 12px;
    }
    
    .toast-header-modern {
        padding: 1rem 1.25rem 0.5rem 1.25rem;
    }
    
    .toast-body-modern {
        padding: 0.5rem 1.25rem 1rem 1.25rem;
        font-size: 0.9rem;
    }
    
    .toast-icon-wrapper {
        width: 38px;
        height: 38px;
        font-size: 1.15rem;
    }
    
    .toast-title {
        font-size: 1rem;
    }
}
</style>

<style>
/* Minimal dashboard remaster - tuned to match document pages */
:root {
    --page-bg: #eef4fa;
    --surface: #ffffff;
    --surface-soft: #f6f9fc;
    --line: #d5e3ef;
    --line-strong: #c2d6e7;
    --text: #19364f;
    --muted: #60778d;
    --primary: #0f6f9e;
    --primary-dark: #0b5d84;
    --primary-soft: #e8f3fb;
    --success: #16824f;
    --warning: #b45309;
    --danger: #be123c;
    --nav-height: 72px;
    --sidebar-width: 330px;
}

body {
    background: radial-gradient(circle at 92% 0%, #f8fbff 0%, #f1f6fb 35%, #eaf1f8 100%);
    color: var(--text);
}

.navbar-custom {
    background: rgba(255, 255, 255, 0.94);
    backdrop-filter: blur(10px);
    border-bottom: 1px solid var(--line);
    box-shadow: 0 10px 24px rgba(13, 38, 60, 0.08);
    height: var(--nav-height);
    padding: 0.72rem 1.2rem;
}

.navbar-custom .navbar-brand {
    color: var(--text);
}

.sidebar-toggle-btn {
    border: 1px solid var(--line);
    background: var(--surface-soft);
    color: #35536c;
}

.sidebar-toggle-btn:hover {
    background: #edf4fa;
    color: #1b3d5a;
    transform: translateY(-1px);
}

.brand-logo-wrap {
    background: var(--surface-soft);
    border: 1px solid var(--line);
}

.brand-title {
    color: var(--text);
}

.brand-subtitle {
    color: var(--muted);
}

.top-user-pill {
    border: 1px solid var(--line);
    background: var(--surface-soft);
    color: #28465f;
}

.btn-top-manage,
.btn-top-logout {
    border-radius: 10px;
    padding: 0.5rem 0.9rem;
    font-size: 0.82rem;
    font-weight: 600;
    border: 1px solid transparent;
}

.btn-top-manage {
    background: var(--primary);
    border-color: var(--primary);
    color: #fff;
}

.btn-top-manage:hover {
    background: var(--primary-dark);
    border-color: var(--primary-dark);
    color: #fff;
    box-shadow: 0 10px 20px rgba(15, 111, 158, 0.26);
}

.btn-top-logout {
    background: #fff;
    color: #304d65;
    border-color: var(--line);
}

.btn-top-logout:hover {
    color: #1f3d56;
    background: var(--surface-soft);
    border-color: var(--line-strong);
    box-shadow: 0 8px 18px rgba(13, 38, 60, 0.12);
}

.sidebar {
    top: calc(var(--nav-height) + 12px);
    left: 12px;
    bottom: 12px;
    width: var(--sidebar-width);
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 16px;
    box-shadow: 0 14px 30px rgba(13, 38, 60, 0.09);
}

.sidebar-head {
    padding: 1rem 1rem 0.9rem;
    border-bottom: 1px solid #e3edf6;
}

.sidebar-head-icon {
    background: var(--primary-soft);
    border: 1px solid #c8dff0;
    color: var(--primary);
}

.sidebar-title {
    color: var(--text);
}

.sidebar-subtitle {
    color: #7289a0;
}

.sidebar-content {
    padding: 0.75rem 0;
}

.sidebar .nav-link {
    color: #3a576f;
    margin: 0.2rem 0.52rem;
    border: 1px solid transparent;
    padding: 0.68rem 0.78rem;
}

.sidebar .nav-link i {
    width: 32px;
    height: 32px;
    background: #f2f7fc;
    border: 1px solid #dae8f3;
    color: #4d708b;
}

.sidebar .nav-link:hover {
    color: #1e425f;
    background: #f4f9fd;
    border-color: #d8e7f2;
    transform: none;
}

.sidebar .nav-link.active {
    color: #0f4f79;
    background: #e8f3fb;
    border-color: #bad7ea;
    box-shadow: none;
}

.sidebar .nav-link .nav-count {
    background: #edf5fb;
    color: #224e70;
    border: 1px solid #c8dff0;
}

.sidebar-footer {
    color: #678096;
    border-top: 1px solid #e3edf6;
}

.sidebar-footer .text-muted {
    color: #8aa0b4 !important;
}

.main-content {
    margin-left: calc(var(--sidebar-width) + 28px);
    margin-top: calc(var(--nav-height) + 12px);
    padding: 1.6rem 1.8rem 2rem;
    min-height: calc(100vh - var(--nav-height) - 12px);
    background: transparent;
    border-radius: 0;
}

.dashboard-head,
.page-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
    flex-wrap: wrap;
}

.dashboard-kicker {
    display: inline-block;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #6e879d;
    margin-bottom: 0.4rem;
}

.dashboard-title,
.page-title {
    margin: 0;
    font-size: 1.48rem;
    font-weight: 700;
    color: #16344d;
}

.dashboard-subtitle,
.page-subtitle {
    color: var(--muted);
    max-width: 760px;
}

.dashboard-date {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 999px;
    padding: 0.46rem 0.85rem;
    font-size: 0.82rem;
    font-weight: 600;
    color: #35536d;
    box-shadow: 0 4px 10px rgba(13, 38, 60, 0.05);
}

.dashboard-summary-card,
.dashboard-card,
.chart-wrapper,
.recent-panel,
.workspace-card {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 14px;
    box-shadow: 0 4px 14px rgba(13, 38, 60, 0.06);
}

.dashboard-summary-card {
    padding: 1rem 1.15rem;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
    flex-wrap: wrap;
}

.summary-title {
    font-size: 1.02rem;
    font-weight: 700;
    color: #1a3a55;
    margin-bottom: 0.45rem;
}

.summary-text {
    color: #324f67;
}

.summary-muted {
    color: #6d849a;
}

.summary-pill-list {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    justify-content: flex-end;
}

.summary-pill {
    background: var(--surface-soft);
    border: 1px solid #d8e6f2;
    border-radius: 999px;
    padding: 0.34rem 0.72rem;
    font-size: 0.76rem;
    font-weight: 600;
    color: #3f607a;
}

.dashboard-card {
    padding: 1rem;
    height: 100%;
    text-align: left;
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}

.dashboard-card:hover {
    transform: translateY(-2px);
    border-color: #c5d9e9;
    box-shadow: 0 12px 20px rgba(13, 38, 60, 0.1);
}

.stat-head {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    margin-bottom: 0.55rem;
}

.stat-icon-badge {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #d7e5f1;
    background: #eef5fb;
    flex-shrink: 0;
}

.stat-title {
    font-size: 0.86rem;
    font-weight: 700;
    color: #3b5972;
    margin: 0;
}

.stat-number {
    font-size: 1.95rem;
    font-weight: 700;
    line-height: 1.1;
    color: #173d59;
    margin-bottom: 0.2rem;
}

.stat-note {
    margin: 0;
    font-size: 0.78rem;
    color: #6a8197;
}

.chart-wrapper,
.recent-panel,
.workspace-card {
    overflow: hidden;
}

.panel-head,
.workspace-card-header {
    padding: 0.95rem 1rem;
    border-bottom: 1px solid #e3edf6;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.7rem;
    flex-wrap: wrap;
}

.panel-head h5,
.workspace-card-header h5 {
    margin: 0;
    font-size: 0.98rem;
    font-weight: 700;
    color: #183852;
}

.panel-chip {
    background: var(--primary-soft);
    border: 1px solid #c6dff0;
    color: #245170;
    border-radius: 999px;
    padding: 0.28rem 0.66rem;
    font-size: 0.74rem;
    font-weight: 600;
}

.panel-chip-muted {
    background: #f4f8fc;
    border-color: #dce8f2;
    color: #657d94;
}

.chart-canvas-wrap {
    height: 320px;
    padding: 0.9rem 1rem 1rem;
}

.chart-canvas-wrap canvas {
    width: 100% !important;
    height: 100% !important;
}

.recent-panel-body,
.workspace-card-body {
    padding: 1rem;
}

.recent-doc-card {
    background: #fbfdff;
    border: 1px solid #e1ebf4;
    border-radius: 11px;
    padding: 0.8rem;
    margin-bottom: 0.6rem;
    transition: border-color 0.2s ease, background-color 0.2s ease;
}

.recent-doc-card:hover {
    border-color: #c8dcee;
    background: #f5faff;
}

.recent-doc-type {
    border-radius: 999px;
    padding: 0.2rem 0.55rem;
    font-size: 0.66rem;
    font-weight: 700;
    letter-spacing: 0.03em;
}

.recent-doc-title {
    color: #2a455d;
    font-size: 0.9rem;
    font-weight: 500;
}

.workspace-card .form-label {
    font-size: 0.78rem;
    font-weight: 700;
    letter-spacing: 0.03em;
    text-transform: uppercase;
    color: #48637a;
}

.workspace-card .form-control,
.workspace-card .form-select {
    min-height: 40px;
    border: 1px solid #cfddea;
    border-radius: 10px;
}

.workspace-card .form-control:focus,
.workspace-card .form-select:focus {
    border-color: #9ec0d8;
    box-shadow: 0 0 0 3px rgba(15, 111, 158, 0.12);
}

.workspace-card .btn-primary {
    background: var(--primary);
    border-color: var(--primary);
    border-radius: 10px;
}

.workspace-card .btn-primary:hover {
    background: var(--primary-dark);
    border-color: var(--primary-dark);
}

.upload-guidance {
    background: #f4f9fd;
    border: 1px solid #d8e7f2;
    border-radius: 12px;
    padding: 0.95rem 1rem;
    color: #4b677f;
}

.upload-guidance h6 {
    color: #2a4962;
    font-weight: 700;
    margin-bottom: 0.6rem;
}

.upload-guidance ul {
    margin-bottom: 0;
}

.upload-guidance li {
    margin-bottom: 0.3rem;
}

.upload-guidance li:last-child {
    margin-bottom: 0;
}

.type-sop { background-color: #eaf3ff; color: #1d4f80; }
.type-panduan { background-color: #e9f8ff; color: #0e5a7e; }
.type-pelayanan { background-color: #ebfbf1; color: #1f7448; }
.type-pengorganisasian { background-color: #f2ecff; color: #5c3ea8; }
.type-program { background-color: #fff8e6; color: #8c5a15; }
.type-formulir { background-color: #e8f7ff; color: #0b5f82; }

.overlay {
    top: var(--nav-height);
    background: rgba(8, 22, 37, 0.35);
}

.toast-modern {
    min-width: 320px;
    max-width: 430px;
    border: 1px solid var(--line);
    border-radius: 14px;
    background: #fff;
    color: #21425c;
    box-shadow: 0 14px 28px rgba(12, 34, 54, 0.16);
}

.toast-modern.hiding {
    opacity: 0;
    transform: translateX(12px);
    transition: all 0.2s ease;
}

.toast-success { border-left: 4px solid #16a34a; }
.toast-danger { border-left: 4px solid #dc2626; }
.toast-warning { border-left: 4px solid #d97706; }
.toast-info { border-left: 4px solid #0f6f9e; }

.toast-header-modern {
    border: none;
    background: transparent;
    padding: 0.85rem 1rem 0.35rem;
    gap: 10px;
}

.toast-icon-wrapper {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    font-size: 1rem;
    animation: none;
}

.toast-success .toast-icon-wrapper { background: #eaf8ef; color: #15803d; }
.toast-danger .toast-icon-wrapper { background: #feeff1; color: #be123c; }
.toast-warning .toast-icon-wrapper { background: #fff6e9; color: #b45309; }
.toast-info .toast-icon-wrapper { background: #e8f3fb; color: #0f6f9e; }

.toast-title {
    color: #193a54;
    font-size: 0.95rem;
    font-weight: 700;
    text-shadow: none;
}

.btn-close-white {
    filter: none;
    opacity: 0.45;
}

.btn-close-white:hover {
    opacity: 0.8;
    transform: none;
}

.toast-body-modern {
    color: #42607a;
    padding: 0.45rem 1rem 0.95rem;
    font-size: 0.88rem;
    line-height: 1.5;
}

.toast-body-modern strong {
    color: #1f4765;
    text-shadow: none;
}

.toast-progress {
    height: 3px;
    background: #edf3f8;
}

.toast-progress-bar {
    box-shadow: none;
}

.toast-progress-success { background: #16a34a; }
.toast-progress-danger { background: #dc2626; }
.toast-progress-warning { background: #d97706; }
.toast-progress-info { background: #0f6f9e; }

@media (max-width: 1200px) {
    .main-content {
        padding: 1.35rem 1.4rem 1.6rem;
    }
}

@media (max-width: 992px) {
    .sidebar {
        top: var(--nav-height);
        left: 0;
        bottom: 0;
        border-radius: 0;
        width: min(var(--sidebar-width), 92vw);
        transform: translateX(-108%);
        box-shadow: 0 16px 34px rgba(8, 22, 37, 0.28);
    }

    .main-content {
        margin-left: 0 !important;
        margin-top: var(--nav-height);
        padding: 1.25rem;
    }
}

@media (max-width: 768px) {
    .navbar-custom {
        padding: 0.7rem 0.9rem;
    }

    .brand-title {
        font-size: 0.98rem;
    }

    .brand-subtitle {
        font-size: 0.65rem;
    }

    .top-actions {
        gap: 0.5rem;
    }

    .btn-top-manage,
    .btn-top-logout {
        padding: 0.45rem 0.68rem;
        font-size: 0.74rem;
    }

    .dashboard-title,
    .page-title {
        font-size: 1.2rem;
    }

    .dashboard-date {
        width: 100%;
        text-align: center;
    }

    .chart-canvas-wrap {
        height: 280px;
    }
}

@media (max-width: 576px) {
    .main-content {
        padding: 1rem;
    }

    .summary-pill-list {
        justify-content: flex-start;
    }

    .toast-modern {
        min-width: 280px;
        max-width: calc(100vw - 1.2rem);
    }
}
</style>
</head>

<body>

<!-- Navbar -->
<nav class="navbar navbar-custom">
    <div class="container-fluid px-0 navbar-inner">
        <button class="sidebar-toggle-btn d-lg-none me-2" id="sidebarToggle" aria-label="Toggle sidebar">
            <i class="fas fa-bars"></i>
        </button>

        <a class="navbar-brand d-flex align-items-center top-brand" href="?page=dashboard">
            <span class="brand-logo-wrap">
            <?php if (file_exists('assets/logo.png')): ?>
                <img src="assets/logo.png" alt="Logo">
            <?php else: ?>
                <i class="fas fa-file-waveform text-white"></i>
            <?php endif; ?>
            </span>

            <span class="brand-copy">
                <span class="brand-title">Dokumen Terkendali</span>
                <span class="brand-subtitle">Sistem Dokumen Digital</span>
            </span>
        </a>

        <div class="top-actions ms-auto">
            <div class="top-user-pill d-none d-md-flex">
                <i class="fas fa-user me-2"></i><?= $nama ?> (<?= ucfirst($role) ?>)
            </div>
            <?php if ($role === 'admin'): ?>
                <a href="user.php" class="btn-top-manage d-none d-md-inline-flex">
                    <i class="fas fa-users-cog"></i>
                    Kelola User
                </a>
            <?php endif; ?>

            <a href="logout.php" class="btn-top-logout">
                <i class="fas fa-right-from-bracket"></i>
                Logout
            </a>
        </div>
    </div>
</nav>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-head">
        <span class="sidebar-head-icon">
            <i class="fas fa-folder-open"></i>
        </span>
        <div>
            <h5 class="sidebar-title">Menu Dokumen</h5>
            <small class="sidebar-subtitle">Pilih kategori dokumen</small>
        </div>
    </div>

    <div class="nav flex-column p-2 sidebar-content">
        <a href="?page=dashboard" class="nav-link <?= $page === 'dashboard' ? 'active' : '' ?>">
            <i class="fas fa-home"></i>
            <span class="nav-label">Dashboard</span>
        </a>
        <a href="?page=sop" class="nav-link <?= $page === 'sop' ? 'active' : '' ?>">
            <i class="fas fa-file-alt"></i>
            <span class="nav-label">SOP</span>
            <span class="nav-count"><?= number_format($stats['sop']) ?></span>
        </a>
        <a href="?page=panduan" class="nav-link <?= $page === 'panduan' ? 'active' : '' ?>">
            <i class="fas fa-book"></i>
            <span class="nav-label">Panduan</span>
            <span class="nav-count"><?= number_format($stats['panduan']) ?></span>
        </a>
        <a href="?page=pedoman-pelayanan" class="nav-link <?= $page === 'pedoman-pelayanan' ? 'active' : '' ?>">
            <i class="fas fa-hands-helping"></i>
            <span class="nav-label">Pedoman Pelayanan</span>
            <span class="nav-count"><?= number_format($stats['pelayanan']) ?></span>
        </a>
        <a href="?page=pedoman-pengorganisasian" class="nav-link <?= $page === 'pedoman-pengorganisasian' ? 'active' : '' ?>">
            <i class="fas fa-sitemap"></i>
            <span class="nav-label">Pedoman Pengorganisasian</span>
            <span class="nav-count"><?= number_format($stats['pengorganisasian']) ?></span>
        </a>
        <a href="?page=pedoman-kerja" class="nav-link <?= $page === 'pedoman-kerja' ? 'active' : '' ?>">
            <i class="fas fa-briefcase"></i>
            <span class="nav-label">Pedoman Kerja</span>
            <span class="nav-count"><?= number_format($stats['pedoman_kerja']) ?></span>
        </a>
        <a href="?page=program-kerja" class="nav-link <?= $page === 'program-kerja' ? 'active' : '' ?>">
            <i class="fas fa-tasks"></i>
            <span class="nav-label">Program Kerja</span>
            <span class="nav-count"><?= number_format($stats['program']) ?></span>
        </a>
        <a href="?page=formulir" class="nav-link <?= $page === 'formulir' ? 'active' : '' ?>">
            <i class="fas fa-file-signature"></i>
            <span class="nav-label">Formulir</span>
            <span class="nav-count"><?= number_format($stats['formulir']) ?></span>
        </a>
    </div>

    <!-- Tulisan di paling bawah sidebar -->
    <div class="sidebar-footer">
        <p><i class="fas fa-hospital me-1"></i> IT Ibnu Sina Bukittinggi</p>
        <p><i class="fas fa-calendar me-1"></i> <?= date('Y') ?></p>
        <p class="text-muted mt-2" style="font-size: 0.75rem;">Versi 2.0</p>
    </div>
</div>

<!-- Overlay untuk mobile -->
<div class="overlay" id="overlay"></div>

<!-- Main Content -->
<div class="main-content">
    
    <!-- ==================== MODERN TOAST NOTIFICATION ==================== -->
    <?php if (!empty($pesan)): ?>
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;">
        <div id="notificationToast" class="toast toast-modern toast-<?= $pesan_type ?>" role="alert" aria-live="assertive" aria-atomic="true" data-bs-autohide="true" data-bs-delay="5000">
            <div class="toast-header-modern">
                <div class="toast-icon-wrapper">
                    <?php if ($pesan_type === 'success'): ?>
                        <i class="fas fa-check-circle"></i>
                    <?php elseif ($pesan_type === 'danger'): ?>
                        <i class="fas fa-exclamation-circle"></i>
                    <?php elseif ($pesan_type === 'warning'): ?>
                        <i class="fas fa-exclamation-triangle"></i>
                    <?php else: ?>
                        <i class="fas fa-info-circle"></i>
                    <?php endif; ?>
                </div>
                <strong class="me-auto toast-title">
                    <?php 
                    $titles = [
                        'success' => 'Berhasil!',
                        'danger' => 'Error!',
                        'warning' => 'Peringatan!',
                        'info' => 'Informasi'
                    ];
                    echo $titles[$pesan_type] ?? 'Notifikasi';
                    ?>
                </strong>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body-modern">
                <?= $pesan ?>
            </div>
            <div class="toast-progress">
                <div class="toast-progress-bar toast-progress-<?= $pesan_type ?>"></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($page === 'dashboard'): ?>
        <div class="dashboard-head mb-4">
            <div>
                <span class="dashboard-kicker">Ringkasan Sistem</span>
                <h3 class="dashboard-title mb-1">Dashboard Dokumen Terkendali</h3>
                <p class="dashboard-subtitle mb-0">Pantau statistik dokumen, aktivitas upload, dan pembaruan terbaru dalam satu tampilan yang rapi dan minimalis.</p>
            </div>
            <div class="dashboard-date">
                <i class="fas fa-calendar-alt me-2"></i><?= date('d F Y') ?>
            </div>
        </div>

        <div class="dashboard-summary-card mb-4">
            <div>
                <h5 class="summary-title"><i class="fas fa-chart-line me-2"></i>Ringkasan Cepat</h5>
                <p class="summary-text mb-1">Saat ini terdapat <strong><?= number_format($stats['total']) ?></strong> dokumen terkendali dalam sistem.</p>
                <small class="summary-muted">Kategori terbanyak: <strong>SOP</strong> (<?= number_format($stats['sop']) ?> dokumen).</small>
            </div>
            <div class="summary-pill-list">
                <span class="summary-pill">SOP <?= number_format($stats['sop']) ?></span>
                <span class="summary-pill">Panduan <?= number_format($stats['panduan']) ?></span>
                <span class="summary-pill">Program <?= number_format($stats['program']) ?></span>
                <span class="summary-pill">Formulir <?= number_format($stats['formulir']) ?></span>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-xxl-3 col-xl-4 col-md-6">
                <div class="dashboard-card">
                    <div class="stat-head">
                        <span class="stat-icon-badge text-primary"><i class="fas fa-file-alt"></i></span>
                        <span class="stat-title">Total SOP</span>
                    </div>
                    <div class="stat-number"><?= number_format($stats['sop']) ?></div>
                    <p class="stat-note">Standard Operating Procedure</p>
                </div>
            </div>
            <div class="col-xxl-3 col-xl-4 col-md-6">
                <div class="dashboard-card">
                    <div class="stat-head">
                        <span class="stat-icon-badge text-info"><i class="fas fa-book"></i></span>
                        <span class="stat-title">Total Panduan</span>
                    </div>
                    <div class="stat-number"><?= number_format($stats['panduan']) ?></div>
                    <p class="stat-note">Pedoman teknis operasional</p>
                </div>
            </div>
            <div class="col-xxl-3 col-xl-4 col-md-6">
                <div class="dashboard-card">
                    <div class="stat-head">
                        <span class="stat-icon-badge text-success"><i class="fas fa-hands-helping"></i></span>
                        <span class="stat-title">Pedoman Pelayanan</span>
                    </div>
                    <div class="stat-number"><?= number_format($stats['pelayanan']) ?></div>
                    <p class="stat-note">Standar pelayanan pasien</p>
                </div>
            </div>
            <div class="col-xxl-3 col-xl-4 col-md-6">
                <div class="dashboard-card">
                    <div class="stat-head">
                        <span class="stat-icon-badge text-purple"><i class="fas fa-sitemap"></i></span>
                        <span class="stat-title">Pedoman Pengorganisasian</span>
                    </div>
                    <div class="stat-number"><?= number_format($stats['pengorganisasian']) ?></div>
                    <p class="stat-note">Struktur dan tata kelola unit</p>
                </div>
            </div>
            <div class="col-xxl-3 col-xl-4 col-md-6">
                <div class="dashboard-card">
                    <div class="stat-head">
                        <span class="stat-icon-badge text-dark"><i class="fas fa-briefcase"></i></span>
                        <span class="stat-title">Pedoman Kerja</span>
                    </div>
                    <div class="stat-number"><?= number_format($stats['pedoman_kerja']) ?></div>
                    <p class="stat-note">Pedoman pelaksanaan kerja</p>
                </div>
            </div>
            <div class="col-xxl-3 col-xl-4 col-md-6">
                <div class="dashboard-card">
                    <div class="stat-head">
                        <span class="stat-icon-badge text-warning"><i class="fas fa-tasks"></i></span>
                        <span class="stat-title">Program Kerja</span>
                    </div>
                    <div class="stat-number"><?= number_format($stats['program']) ?></div>
                    <p class="stat-note">Rencana kerja tahunan</p>
                </div>
            </div>
            <div class="col-xxl-3 col-xl-4 col-md-6">
                <div class="dashboard-card">
                    <div class="stat-head">
                        <span class="stat-icon-badge text-info"><i class="fas fa-file-signature"></i></span>
                        <span class="stat-title">Formulir</span>
                    </div>
                    <div class="stat-number"><?= number_format($stats['formulir']) ?></div>
                    <p class="stat-note">Template dan berkas formulir</p>
                </div>
            </div>
            <div class="col-xxl-3 col-xl-4 col-md-6">
                <div class="dashboard-card">
                    <div class="stat-head">
                        <span class="stat-icon-badge text-secondary"><i class="fas fa-folder"></i></span>
                        <span class="stat-title">Total Dokumen</span>
                    </div>
                    <div class="stat-number"><?= number_format($stats['total']) ?></div>
                    <p class="stat-note">Semua jenis dokumen</p>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-xl-8">
                <div class="chart-wrapper h-100">
                    <div class="panel-head">
                        <h5><i class="fas fa-chart-column me-2"></i>Aktivitas Upload</h5>
                        <span class="panel-chip">Tahun <?= date('Y') ?></span>
                    </div>
                    <div class="chart-canvas-wrap">
                        <canvas id="uploadChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="recent-panel h-100">
                    <div class="panel-head">
                        <h5><i class="fas fa-clock me-2"></i>Dokumen Terbaru</h5>
                        <span class="panel-chip panel-chip-muted"><?= count($recent_docs) ?> item</span>
                    </div>
                    <div class="recent-panel-body">
                        <?php if (!empty($recent_docs)): ?>
                            <div class="recent-docs-list">
                                <?php foreach ($recent_docs as $doc): ?>
                                <div class="recent-doc-card">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="recent-doc-type type-<?= strtolower(str_replace('-', '', explode('-', $doc['jenis'])[0])) ?>">
                                            <?= htmlspecialchars($doc['jenis']) ?>
                                        </span>
                                        <small class="text-muted">
                                            <?= date('d/m/Y', strtotime($doc['created_at'])) ?>
                                        </small>
                                    </div>
                                    <p class="recent-doc-title mb-0 text-truncate" title="<?= htmlspecialchars($doc['judul']) ?>">
                                        <?= htmlspecialchars($doc['judul']) ?>
                                    </p>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted mb-0">Belum ada dokumen</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($role === 'admin'): ?>
        <div class="workspace-card mt-4">
            <div class="workspace-card-header">
                <h5><i class="fas fa-upload me-2"></i>Upload Dokumen Baru</h5>
                <span class="panel-chip">Admin Only</span>
            </div>
            <div class="workspace-card-body">
                <div class="row g-4">
                    <div class="col-lg-8">
                        <form action="upload.php" method="POST" enctype="multipart/form-data" id="uploadForm">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="upload" value="1">
                            <input type="hidden" name="page" id="pageInput" value="sop">

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Jenis Dokumen *</label>
                                    <select class="form-select" name="doc_type" required>
                                        <option value="">Pilih Jenis</option>
                                        <option value="SOP">SOP</option>
                                        <option value="PANDUAN">PANDUAN</option>
                                        <option value="PEDOMAN-PELAYANAN">PEDOMAN PELAYANAN</option>
                                        <option value="PEDOMAN-PENGORGANISASIAN">PEDOMAN PENGORGANISASIAN</option>
                                        <option value="PEDOMAN-KERJA">PEDOMAN KERJA</option>
                                        <option value="PROGRAM-KERJA">PROGRAM KERJA</option>
                                        <option value="FORMULIR">FORMULIR</option>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Unit/Bagian</label>
                                    <input type="text" class="form-control" name="unit" placeholder="Contoh: IT, HRD, Keuangan">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Nomor Dokumen</label>
                                    <input type="text" class="form-control" name="nomor" placeholder="Contoh: SOP-IT-001">
                                </div>

                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Judul Dokumen *</label>
                                    <input type="text" class="form-control" name="judul" required placeholder="Masukkan judul lengkap">
                                </div>

                                <div class="col-md-2 mb-3">
                                    <label class="form-label">Revisi Ke *</label>
                                    <input type="number" class="form-control" name="revisi_ke" min="0" max="999" value="0" required>
                                </div>

                                <div class="col-md-2 mb-3">
                                    <label class="form-label">Tahun Dokumen *</label>
                                    <input type="number" class="form-control" name="tahun_dokumen" min="2000" max="<?= date('Y') + 10 ?>" value="<?= date('Y') ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">File PDF *</label>
                                <input type="file" class="form-control" name="file" accept=".pdf" required>
                                <small class="text-muted">Maksimal 10MB, format PDF</small>
                            </div>

                            <button type="submit" name="upload" class="btn btn-primary px-4">
                                <i class="fas fa-upload me-2"></i>Upload Dokumen
                            </button>
                        </form>

                        <script>
                        const docTypeSelect = document.querySelector('select[name="doc_type"]');
                        if (docTypeSelect) {
                            docTypeSelect.addEventListener('change', function() {
                                const docType = this.value;
                                const folderMap = {
                                    'SOP': 'sop',
                                    'PANDUAN': 'panduan',
                                    'PEDOMAN-PELAYANAN': 'pedoman-pelayanan',
                                    'PEDOMAN-PENGORGANISASIAN': 'pedoman-pengorganisasian',
                                    'PEDOMAN-KERJA': 'pedoman-kerja',
                                    'PROGRAM-KERJA': 'program-kerja',
                                    'FORMULIR': 'formulir'
                                };
                                const pageInput = document.getElementById('pageInput');
                                if (pageInput && folderMap[docType]) {
                                    pageInput.value = folderMap[docType];
                                }
                            });
                        }
                        </script>
                    </div>
                    <div class="col-lg-4">
                        <div class="upload-guidance">
                            <h6><i class="fas fa-info-circle me-2"></i>Petunjuk Upload</h6>
                            <ul class="ps-3">
                                <li>Pastikan file dalam format PDF.</li>
                                <li>Maksimal ukuran file 10MB.</li>
                                <li>Isi judul dokumen dengan jelas.</li>
                                <li>Lengkapi revisi ke dan tahun dokumen.</li>
                                <li>Nomor dokumen membantu pencarian cepat.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="page-head mb-4">
            <div>
                <h3 class="page-title mb-1">
                    <?php 
                    $page_titles = [
                        'sop' => 'STANDARD OPERATING PROCEDURE (SOP)',
                        'panduan' => 'PANDUAN',
                        'pedoman-pelayanan' => 'PEDOMAN PELAYANAN',
                        'pedoman-pengorganisasian' => 'PEDOMAN PENGORGANISASIAN',
                        'pedoman-kerja' => 'PEDOMAN KERJA',
                        'program-kerja' => 'PROGRAM KERJA',
                        'formulir' => 'DOKUMEN FORMULIR'
                    ];
                    echo $page_titles[$page] ?? strtoupper(str_replace('-', ' ', $page));
                    ?>
                </h3>
                <p class="page-subtitle mb-0">Total dokumen pada kategori ini: <strong><?= number_format($stats[$current_stats_key] ?? 0) ?></strong>.</p>
            </div>
        </div>

        <div class="workspace-card">
            <div class="workspace-card-body">
                <?php
                $page_file = "pages/" . str_replace('-', '_', $page) . ".php";
                if (file_exists($page_file)) {
                    include $page_file;
                } else {
                    echo '<div class="alert alert-warning">Halaman tidak ditemukan.</div>';
                }
                ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Toggle Sidebar untuk mobile
const sidebarToggle = document.getElementById('sidebarToggle');
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('overlay');

if (sidebarToggle && sidebar && overlay) {
    sidebarToggle.addEventListener('click', function() {
        sidebar.classList.toggle('show');
        overlay.style.display = sidebar.classList.contains('show') ? 'block' : 'none';
    });

    overlay.addEventListener('click', function() {
        sidebar.classList.remove('show');
        overlay.style.display = 'none';
    });
}

// Grafik Chart.js dengan data dinamis dari PHP
const ctx = document.getElementById('uploadChart');
if (ctx) {
    try {
        const chartData = <?= $chart_data_json ?>;
        const chartLabels = <?= $chart_labels_json ?>;
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Jumlah Upload',
                    data: chartData,
                    backgroundColor: 'rgba(15, 111, 158, 0.78)',
                    borderColor: '#0f6f9e',
                    borderWidth: 1,
                    borderRadius: 8,
                    maxBarThickness: 36
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { 
                    legend: { 
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#ffffff',
                        titleColor: '#1b344d',
                        bodyColor: '#4c667d',
                        borderColor: '#d5e3ef',
                        borderWidth: 1,
                        displayColors: false,
                        padding: 10
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: '#688198',
                            precision: 0
                        },
                        grid: {
                            color: 'rgba(92, 120, 144, 0.18)',
                            drawBorder: false
                        }
                    },
                    x: {
                        ticks: {
                            color: '#688198'
                        },
                        grid: {
                            display: false,
                            drawBorder: false
                        }
                    }
                }
            }
        });
    } catch (e) {
        console.error('Error creating chart:', e);
    }
}
</script>

<!-- Modern Toast Auto-Show Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const toastEl = document.getElementById('notificationToast');
    if (toastEl) {
        const toast = new bootstrap.Toast(toastEl, {
            animation: true,
            autohide: true,
            delay: 5000
        });
        
        // Show toast
        toast.show();
        
        // Add hiding class before hide for animation
        toastEl.addEventListener('hide.bs.toast', function() {
            this.classList.add('hiding');
        });
        
        // Optional: Play sound effect
        const toastType = toastEl.classList.contains('toast-success') ? 'success' :
                         toastEl.classList.contains('toast-danger') ? 'error' :
                         toastEl.classList.contains('toast-warning') ? 'warning' : 'info';
        
        // Uncomment jika ingin tambah sound
        // if (toastType === 'success') {
        //     new Audio('sounds/success.mp3').play().catch(() => {});
        // } else if (toastType === 'error') {
        //     new Audio('sounds/error.mp3').play().catch(() => {});
        // }
    }
});
</script>
</body>
</html>