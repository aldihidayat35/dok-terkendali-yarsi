<?php
/*********************************************************
 * CONFIG.PHP - KONFIGURASI SISTEM DOKUMEN TERKENDALI
 * VERSI: FINAL - 12 FEBRUARI 2026
 * TIDAK ADA VALIDASI TOKEN DI SINI!
 *********************************************************/

// ==================== SESSION HANDLING ====================
// Hanya start session jika belum ada
if (session_status() === PHP_SESSION_NONE) {
    // Konfigurasi session untuk keamanan
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 1 : 0);
    ini_set('session.cookie_samesite', 'Strict');
    
    // Mulai session
    session_start();
}

// ==================== DATABASE CONFIGURATION ====================
// GANTI DENGAN KONFIGURASI DATABASE ANDA!
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // Sesuaikan dengan username MySQL Anda
define('DB_PASS', '');          // Sesuaikan dengan password MySQL Anda
define('DB_NAME', 'sop_db'); // Sesuaikan dengan nama database Anda!

// Membuat koneksi database
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Cek koneksi database
if (!$conn) {
    error_log("Database connection failed: " . mysqli_connect_error());
    die("
        <div style='padding:20px; background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; border-radius:5px; margin:20px;'>
            <h2 style='margin-top:0;'>❌ Koneksi Database Gagal!</h2>
            <p><strong>Error:</strong> " . mysqli_connect_error() . "</p>
            <p><strong>Cek:</strong> Nama database, username, password di file config.php</p>
        </div>
    ");
}

// Set charset ke UTF-8
mysqli_set_charset($conn, 'utf8mb4');

// ==================== TIMEZONE ====================
date_default_timezone_set('Asia/Jakarta');


// ==================== SESSION & USER DATA ====================
// Inisialisasi variabel user

$login = false;
$role = 'guest';
$user_data = [];
$nama = 'Guest';
$user_id = 0;

// Cek apakah user sudah login
if (isset($_SESSION['user']) && isset($_SESSION['login']) && $_SESSION['login'] === true) {
    $login = true;
    $user_data = $_SESSION['user'];
    $role = $user_data['role'] ?? 'user';
    $user_id = $user_data['id'] ?? 0;
    $nama = $user_data['nama'] ?? $user_data['username'] ?? 'User';
}

// ==================== CSRF TOKEN ====================
// Generate token untuk form (bukan untuk validasi otomatis!)
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Regenerasi token setiap 1 jam untuk keamanan
if (isset($_SESSION['csrf_token_time'])) {
    if (time() - $_SESSION['csrf_token_time'] > 3600) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
} else {
    $_SESSION['csrf_token_time'] = time();
}

// ==================== REGENERATE SESSION ID ====================
// Regenerasi session ID setiap 30 menit untuk mencegah fixation
if (!isset($_SESSION['last_regeneration'])) {
    $_SESSION['last_regeneration'] = time();
} elseif (time() - $_SESSION['last_regeneration'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}

// ==================== UPLOAD CONFIGURATION ====================
// Konfigurasi upload file
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_EXTENSIONS', ['pdf']);
define('UPLOAD_BASE_DIR', 'uploads/');

// Mapping jenis dokumen ke folder
$folder_mapping = [
    'SOP' => 'sop/',
    'PANDUAN' => 'panduan/',
    'PEDOMAN-PELAYANAN' => 'pedoman-pelayanan/',
    'PEDOMAN-PENGORGANISASIAN' => 'pedoman-pengorganisasian/',
    'PROGRAM-KERJA' => 'program-kerja/'
];

// ==================== GLOBAL FUNCTIONS ====================

/**
 * Sanitasi input string
 */
function sanitize($input) {
    global $conn;
    return htmlspecialchars(mysqli_real_escape_string($conn, trim($input)), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate nama file unik
 */
function generateFileName($jenis, $unit, $nomor) {
    $clean_unit = preg_replace('/[^A-Za-z0-9]/', '_', $unit);
    $clean_nomor = preg_replace('/[^A-Za-z0-9]/', '_', $nomor);
    $timestamp = time();
    return strtoupper($jenis) . '-' . $clean_unit . '-' . $clean_nomor . '-' . $timestamp . '.pdf';
}

/**
 * Format ukuran file
 */
function formatFileSize($bytes) {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

/**
 * Redirect dengan pesan
 */
function redirectWithMessage($url, $message, $type = 'success') {
    $_SESSION['upload_status'] = [
        'message' => $message,
        'type' => $type
    ];
    header("Location: " . $url);
    exit;
}

/**
 * Debug function - hanya tampil jika mode debug aktif
 */
function debug_log($data) {
    if (defined('DEBUG_MODE') && DEBUG_MODE === true) {
        $log_file = 'debug.log';
        $timestamp = date('Y-m-d H:i:s');
        $log_message = "[$timestamp] " . print_r($data, true) . PHP_EOL;
        file_put_contents($log_file, $log_message, FILE_APPEND);
    }
}

// ==================== CONSTANTS ====================
// App info
define('APP_NAME', 'Dokumen Terkendali');
define('APP_VERSION', '2.0.0');
define('APP_AUTHOR', 'IT Ibnu Sina Bukittinggi');
define('APP_YEAR', date('Y'));

// ==================== ERROR REPORTING ====================
// Matikan error reporting di production, aktifkan di development
if (isset($_SERVER['SERVER_NAME']) && $_SERVER['SERVER_NAME'] === 'localhost') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    define('DEBUG_MODE', true);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    define('DEBUG_MODE', false);
}

// ==================== TIDAK ADA VALIDASI TOKEN DI SINI! ====================
// Validasi token HANYA dilakukan di file proses (upload.php, login.php, dll)
// JANGAN TAMBAHKAN VALIDASI TOKEN DI FILE INI!

?>