<?php
/*********************************************************
 * UPLOAD.PHP - PROSES UPLOAD DOKUMEN
 * Version: 3.0 FINAL - 13 Feb 2026
 * PATH: Z:\DokumenTerkendali\
 *********************************************************/

// FORCE ERROR DISPLAY
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/upload_errors.log');

// ==================== FUNCTION LOGGING ====================
function writeLog($message) {
    $timestamp = date('Y-m-d H:i:s');
    $log = "[$timestamp] $message\n";
    file_put_contents(__DIR__ . '/upload_debug.log', $log, FILE_APPEND);
}

writeLog("=== UPLOAD REQUEST START ===");
writeLog("REQUEST_METHOD: " . $_SERVER['REQUEST_METHOD']);
writeLog("POST data: " . print_r($_POST, true));
writeLog("FILES data: " . print_r($_FILES, true));

// ==================== LOAD CONFIG ====================
if (!file_exists("config.php")) {
    writeLog("ERROR: config.php tidak ditemukan!");
    die("ERROR: config.php tidak ditemukan!");
}
require_once "config.php";

if (!file_exists("config-path.php")) {
    writeLog("ERROR: config-path.php tidak ditemukan!");
    die("ERROR: config-path.php tidak ditemukan!");
}
require_once "config-path.php";

// ==================== SESSION CHECK ====================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

writeLog("Session status: " . (isset($_SESSION['user']) ? 'LOGGED IN' : 'NOT LOGGED IN'));

if (!isset($_SESSION['user'])) {
    writeLog("ERROR: User tidak login");
    $_SESSION['upload_status'] = [
        'message' => '❌ Anda harus login terlebih dahulu.',
        'type' => 'danger'
    ];
    header("Location: login.php");
    exit;
}

writeLog("User info: " . print_r($_SESSION['user'], true));

// ==================== ROLE CHECK ====================
$user_role = $_SESSION['user']['role'] ?? '';
if ($user_role !== 'admin') {
    writeLog("ERROR: User bukan admin (role: $user_role)");
    $_SESSION['upload_status'] = [
        'message' => '❌ Akses ditolak. Hanya admin yang bisa upload.',
        'type' => 'danger'
    ];
    header("Location: index.php?page=dashboard");
    exit;
}

// ==================== GET USER ID ====================
$user_id = $_SESSION['user']['id'] ?? 0;
writeLog("User ID from session: $user_id");

if ($user_id <= 0) {
    writeLog("ERROR: User ID tidak valid ($user_id)");
    $_SESSION['upload_status'] = [
        'message' => '❌ User ID tidak valid. Silakan login ulang.',
        'type' => 'danger'
    ];
    header("Location: login.php");
    exit;
}

// ==================== HANDLE DELETE ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_document'])) {
    writeLog("=== DELETE REQUEST ===");
    
    $doc_id = isset($_POST['dokumen_id']) ? (int)$_POST['dokumen_id'] : 0;
    $page = $_POST['page'] ?? 'dashboard';
    
    writeLog("Delete request - doc_id: $doc_id, page: $page");
    
    if ($doc_id <= 0) {
        $_SESSION['upload_status'] = [
            'message' => '❌ ID dokumen tidak valid.',
            'type' => 'danger'
        ];
        header("Location: index.php?page=" . $page);
        exit;
    }
    
    // Get document info
    $sql = "SELECT * FROM dokumen WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $doc_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $document = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if (!$document) {
        writeLog("ERROR: Document not found - ID: $doc_id");
        $_SESSION['upload_status'] = [
            'message' => '❌ Dokumen tidak ditemukan.',
            'type' => 'danger'
        ];
        header("Location: index.php?page=" . $page);
        exit;
    }
    
    writeLog("Document found: " . $document['nama_file']);
    
    // Determine folder
    $folder_map = [
        'FORMULIR' => 'formulir',
        'SOP' => 'sop',
        'PANDUAN' => 'panduan',
        'PEDOMAN-PELAYANAN' => 'pedoman-pelayanan',
        'PEDOMAN-PENGORGANISASIAN' => 'pedoman-pengorganisasian',
        'PROGRAM-KERJA' => 'program-kerja'
    ];
    
    $folder_key = $folder_map[$document['jenis']] ?? 'sop';
    
    // Cari lokasi file aktual di semua kandidat storage
    $file_path = getDocumentFullPath($folder_key, $document['nama_file'], true);

    if ($file_path === null) {
        // fallback untuk data lama jika file ada di uploads lokal
        $legacy_path = __DIR__ . '/uploads/' . $folder_key . '/' . $document['nama_file'];
        $file_path = $legacy_path;
    }
    
    writeLog("File path: $file_path");
    
    // Delete from database first
    $delete_sql = "DELETE FROM dokumen WHERE id = ?";
    $stmt = mysqli_prepare($conn, $delete_sql);
    mysqli_stmt_bind_param($stmt, "i", $doc_id);
    
    if (mysqli_stmt_execute($stmt)) {
        writeLog("Database delete SUCCESS");
        
        // Log aktivitas
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $keterangan = "Hapus dokumen: " . $document['judul'];
        
        $log_sql = "INSERT INTO log_aktivitas (user_id, aksi, keterangan, ip_address, created_at) 
                    VALUES (?, 'delete', ?, ?, NOW())";
        $log_stmt = mysqli_prepare($conn, $log_sql);
        if ($log_stmt) {
            mysqli_stmt_bind_param($log_stmt, "iss", $user_id, $keterangan, $ip);
            mysqli_stmt_execute($log_stmt);
            mysqli_stmt_close($log_stmt);
        }
        
        // Try to delete physical file
        if (file_exists($file_path)) {
            if (@unlink($file_path)) {
                writeLog("Physical file deleted: $file_path");
            } else {
                writeLog("WARNING: Could not delete physical file: $file_path");
            }
        } else {
            writeLog("WARNING: Physical file not found: $file_path");
        }
        
        $_SESSION['upload_status'] = [
            'message' => '✅ Dokumen <strong>' . htmlspecialchars($document['judul']) . '</strong> berhasil dihapus.',
            'type' => 'success'
        ];
    } else {
        writeLog("ERROR: Database delete failed - " . mysqli_error($conn));
        $_SESSION['upload_status'] = [
            'message' => '❌ Gagal menghapus dokumen.',
            'type' => 'danger'
        ];
    }
    
    mysqli_stmt_close($stmt);
    header("Location: index.php?page=" . $page);
    exit;
}

// ==================== HANDLE EDIT ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_document'])) {
    writeLog("=== EDIT REQUEST ===");
    
    $doc_id = isset($_POST['dokumen_id']) ? (int)$_POST['dokumen_id'] : 0;
    $judul_baru = trim($_POST['judul'] ?? '');
    $revisi_ke = isset($_POST['revisi_ke']) ? (int)$_POST['revisi_ke'] : -1;
    $tahun_dokumen = isset($_POST['tahun_dokumen']) ? (int)$_POST['tahun_dokumen'] : 0;
    $max_tahun_dokumen = (int)date('Y') + 10;
    $page = $_POST['page'] ?? 'dashboard';
    
    writeLog("Edit request - doc_id: $doc_id, judul: $judul_baru, revisi_ke: $revisi_ke, tahun_dokumen: $tahun_dokumen");
    
    if ($doc_id <= 0 || empty($judul_baru)) {
        $_SESSION['upload_status'] = [
            'message' => '❌ Data tidak valid.',
            'type' => 'danger'
        ];
        header("Location: index.php?page=" . $page);
        exit;
    }

    if ($revisi_ke < 0 || $revisi_ke > 999 || $tahun_dokumen < 2000 || $tahun_dokumen > $max_tahun_dokumen) {
        $_SESSION['upload_status'] = [
            'message' => '❌ Revisi ke atau tahun dokumen tidak valid.',
            'type' => 'danger'
        ];
        header("Location: index.php?page=" . $page);
        exit;
    }
    
    // Update data inti dokumen dari modal edit
    $update_sql = "UPDATE dokumen SET judul = ?, revisi_ke = ?, tahun_dokumen = ?, updated_at = NOW() WHERE id = ?";
    $stmt = mysqli_prepare($conn, $update_sql);
    
    if (!$stmt) {
        writeLog("ERROR: Prepare edit failed - " . mysqli_error($conn));
        $_SESSION['upload_status'] = [
            'message' => '❌ Gagal memproses perubahan data dokumen.',
            'type' => 'danger'
        ];
        header("Location: index.php?page=" . $page);
        exit;
    }

    mysqli_stmt_bind_param($stmt, "siii", $judul_baru, $revisi_ke, $tahun_dokumen, $doc_id);
    
    if (mysqli_stmt_execute($stmt)) {
        writeLog("Edit SUCCESS");
        
        // Log aktivitas
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $keterangan = "Edit dokumen ID: $doc_id, judul: $judul_baru, revisi_ke: $revisi_ke, tahun_dokumen: $tahun_dokumen";
        
        $log_sql = "INSERT INTO log_aktivitas (user_id, aksi, keterangan, ip_address, created_at) 
                    VALUES (?, 'edit', ?, ?, NOW())";
        $log_stmt = mysqli_prepare($conn, $log_sql);
        if ($log_stmt) {
            mysqli_stmt_bind_param($log_stmt, "iss", $user_id, $keterangan, $ip);
            mysqli_stmt_execute($log_stmt);
            mysqli_stmt_close($log_stmt);
        }
        
        $_SESSION['upload_status'] = [
            'message' => '✅ Data dokumen berhasil diubah.',
            'type' => 'success'
        ];
    } else {
        writeLog("ERROR: Edit failed - " . mysqli_error($conn));
        $_SESSION['upload_status'] = [
            'message' => '❌ Gagal mengubah data dokumen.',
            'type' => 'danger'
        ];
    }
    
    mysqli_stmt_close($stmt);
    header("Location: index.php?page=" . $page);
    exit;
}

// ==================== HANDLE UPLOAD ====================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    writeLog("Not a POST request, redirecting to dashboard");
    header("Location: index.php?page=dashboard");
    exit;
}

if (!isset($_POST['upload'])) {
    writeLog("ERROR: 'upload' parameter tidak ada dalam POST");
    $_SESSION['upload_status'] = [
        'message' => '❌ Request tidak valid (parameter upload tidak ada).',
        'type' => 'danger'
    ];
    header("Location: index.php?page=dashboard");
    exit;
}

writeLog("=== PROCESSING UPLOAD ===");

// ==================== GET FORM DATA ====================
$doc_type = strtoupper(trim($_POST['doc_type'] ?? ''));
$unit     = trim($_POST['unit'] ?? '');
$nomor    = trim($_POST['nomor'] ?? '');
$judul    = trim($_POST['judul'] ?? '');
$revisi_ke = isset($_POST['revisi_ke']) ? (int)$_POST['revisi_ke'] : -1;
$tahun_dokumen = isset($_POST['tahun_dokumen']) ? (int)$_POST['tahun_dokumen'] : 0;
$max_tahun_dokumen = (int)date('Y') + 10;
$page     = $_POST['page'] ?? 'dashboard';

// Jika unit kosong, set default
if (empty($unit)) {
    $unit = 'UMUM';
    writeLog("Unit kosong, set ke default: UMUM");
}
$unit = strtoupper($unit);

writeLog("Form data - doc_type: $doc_type, unit: $unit, nomor: $nomor, judul: $judul, revisi_ke: $revisi_ke, tahun_dokumen: $tahun_dokumen, page: $page");

// ==================== VALIDATION ====================
if (empty($doc_type)) {
    writeLog("ERROR: Jenis dokumen kosong");
    $_SESSION['upload_status'] = [
        'message' => '❌ Jenis dokumen harus dipilih.',
        'type' => 'danger'
    ];
    header("Location: index.php?page=" . $page);
    exit;
}

if (empty($judul)) {
    writeLog("ERROR: Judul kosong");
    $_SESSION['upload_status'] = [
        'message' => '❌ Judul dokumen harus diisi.',
        'type' => 'danger'
    ];
    header("Location: index.php?page=" . $page);
    exit;
}

if ($revisi_ke < 0 || $revisi_ke > 999 || $tahun_dokumen < 2000 || $tahun_dokumen > $max_tahun_dokumen) {
    writeLog("ERROR: Revisi ke atau tahun dokumen tidak valid (revisi_ke=$revisi_ke, tahun_dokumen=$tahun_dokumen)");
    $_SESSION['upload_status'] = [
        'message' => '❌ Revisi ke atau tahun dokumen tidak valid.',
        'type' => 'danger'
    ];
    header("Location: index.php?page=" . $page);
    exit;
}

// ==================== CHECK FILE UPLOAD ====================
writeLog("Checking file upload...");

if (!isset($_FILES['file'])) {
    writeLog("ERROR: \$_FILES['file'] tidak ada");
    $_SESSION['upload_status'] = [
        'message' => '❌ File tidak ditemukan dalam request.',
        'type' => 'danger'
    ];
    header("Location: index.php?page=" . $page);
    exit;
}

$file_error = $_FILES['file']['error'];
writeLog("File error code: $file_error");

if ($file_error !== UPLOAD_ERR_OK) {
    $error_messages = [
        UPLOAD_ERR_INI_SIZE   => 'File melebihi upload_max_filesize (' . ini_get('upload_max_filesize') . ')',
        UPLOAD_ERR_FORM_SIZE  => 'File melebihi MAX_FILE_SIZE di form',
        UPLOAD_ERR_PARTIAL    => 'File hanya ter-upload sebagian',
        UPLOAD_ERR_NO_FILE    => 'Tidak ada file yang dipilih',
        UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak ada',
        UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk',
        UPLOAD_ERR_EXTENSION  => 'Upload dihentikan oleh extension'
    ];
    
    $error_msg = $error_messages[$file_error] ?? "Upload error code: $file_error";
    writeLog("ERROR: $error_msg");
    
    $_SESSION['upload_status'] = [
        'message' => "❌ $error_msg",
        'type' => 'danger'
    ];
    header("Location: index.php?page=" . $page);
    exit;
}

// ==================== FILE VALIDATION ====================
$tmp_name = $_FILES['file']['tmp_name'];
$original_name = $_FILES['file']['name'];
$file_size = $_FILES['file']['size'];

writeLog("File info - name: $original_name, size: $file_size, tmp: $tmp_name");

// Check extension
$file_ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
if ($file_ext !== 'pdf') {
    writeLog("ERROR: File bukan PDF (ext: $file_ext)");
    $_SESSION['upload_status'] = [
        'message' => '❌ Hanya file PDF yang diizinkan.',
        'type' => 'danger'
    ];
    header("Location: index.php?page=" . $page);
    exit;
}

// Check size (10MB max)
if ($file_size > 10 * 1024 * 1024) {
    $size_mb = round($file_size / 1024 / 1024, 2);
    writeLog("ERROR: File terlalu besar ($size_mb MB)");
    $_SESSION['upload_status'] = [
        'message' => "❌ File terlalu besar ($size_mb MB). Maksimal 10MB.",
        'type' => 'danger'
    ];
    header("Location: index.php?page=" . $page);
    exit;
}

writeLog("File validation passed");

// ==================== DETERMINE UPLOAD FOLDER ====================
// Map jenis dokumen ke folder
$folder_map = [
    'FORMULIR' => 'formulir',
    'SOP' => 'sop',
    'PANDUAN' => 'panduan',
    'PEDOMAN-PELAYANAN' => 'pedoman-pelayanan',
    'PEDOMAN-PENGORGANISASIAN' => 'pedoman-pengorganisasian',
    'PROGRAM-KERJA' => 'program-kerja'
];

$folder_name = $folder_map[$doc_type] ?? 'sop';
writeLog("Folder name determined: $folder_name");

// Gunakan folder pertama yang writable dari kandidat storage
$UPLOAD_DIR = getWritableDocumentFolderPath($folder_name);

if ($UPLOAD_DIR === null) {
    $UPLOAD_DIR = __DIR__ . '/uploads/' . $folder_name . '/';
}

writeLog("Upload directory: $UPLOAD_DIR");

// ==================== CHECK & CREATE FOLDER ====================
if (!is_dir($UPLOAD_DIR)) {
    writeLog("Folder tidak ada, mencoba buat: $UPLOAD_DIR");
    if (!@mkdir($UPLOAD_DIR, 0755, true)) {
        writeLog("ERROR: Gagal membuat folder $UPLOAD_DIR");
        $_SESSION['upload_status'] = [
            'message' => '❌ Gagal menyimpan file. Silakan hubungi administrator.',
            'type' => 'danger'
        ];
        header("Location: index.php?page=" . $page);
        exit;
    }
    writeLog("Folder berhasil dibuat");
}

// Check writable
if (!is_writable($UPLOAD_DIR)) {
    writeLog("ERROR: Folder tidak writable: $UPLOAD_DIR");
    $_SESSION['upload_status'] = [
        'message' => '❌ Gagal menyimpan file. Silakan hubungi administrator.',
        'type' => 'danger'
    ];
    header("Location: index.php?page=" . $page);
    exit;
}

writeLog("Folder writable: OK");

// ==================== GENERATE FILENAME ====================
$timestamp = time();
$safe_nomor = preg_replace('/[^A-Za-z0-9\-_]/', '_', $nomor);

if (!empty($safe_nomor)) {
    $new_filename = $doc_type . '-' . $safe_nomor . '-' . $timestamp . '.pdf';
} else {
    $new_filename = $doc_type . '-' . $timestamp . '.pdf';
}

$target_path = $UPLOAD_DIR . $new_filename;
writeLog("Target path: $target_path");

// ==================== CHECK DUPLICATE ====================
if (!empty($nomor)) {
    writeLog("Checking duplicate nomor: $nomor");
    $check_sql = "SELECT id FROM dokumen WHERE jenis = ? AND nomor = ?";
    $stmt = mysqli_prepare($conn, $check_sql);
    
    if (!$stmt) {
        writeLog("ERROR: Prepare failed - " . mysqli_error($conn));
    } else {
        mysqli_stmt_bind_param($stmt, "ss", $doc_type, $nomor);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            writeLog("ERROR: Duplicate nomor found");
            $_SESSION['upload_status'] = [
                'message' => '❌ Dokumen dengan nomor tersebut sudah ada!',
                'type' => 'danger'
            ];
            mysqli_stmt_close($stmt);
            header("Location: index.php?page=" . $page);
            exit;
        }
        mysqli_stmt_close($stmt);
        writeLog("No duplicate found");
    }
}

// ==================== MOVE FILE ====================
writeLog("Moving uploaded file from $tmp_name to $target_path");

if (!move_uploaded_file($tmp_name, $target_path)) {
    $last_error = error_get_last();
    writeLog("ERROR: Move file failed - " . print_r($last_error, true));
    
    $_SESSION['upload_status'] = [
        'message' => '❌ Gagal menyimpan file. Silakan coba lagi atau hubungi administrator.',
        'type' => 'danger'
    ];
    header("Location: index.php?page=" . $page);
    exit;
}

writeLog("File moved successfully");

// Get final file size
$final_size = filesize($target_path);
writeLog("Final file size: $final_size bytes");

// ==================== INSERT TO DATABASE ====================
writeLog("Inserting to database...");
writeLog("Data: jenis=$doc_type, unit=$unit, nomor=$nomor, judul=$judul, revisi_ke=$revisi_ke, tahun_dokumen=$tahun_dokumen, file=$new_filename, size=$final_size, user=$user_id");

$insert_sql = "INSERT INTO dokumen (jenis, unit, nomor, judul, revisi_ke, tahun_dokumen, nama_file, ukuran_file, upload_by, created_at) 
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

$stmt = mysqli_prepare($conn, $insert_sql);

if (!$stmt) {
    writeLog("ERROR: Prepare INSERT failed - " . mysqli_error($conn));
    @unlink($target_path);
    
    $_SESSION['upload_status'] = [
        'message' => '❌ Gagal prepare database: ' . mysqli_error($conn),
        'type' => 'danger'
    ];
    header("Location: index.php?page=" . $page);
    exit;
}

mysqli_stmt_bind_param($stmt, "ssssiisii", $doc_type, $unit, $nomor, $judul, $revisi_ke, $tahun_dokumen, $new_filename, $final_size, $user_id);

if (!mysqli_stmt_execute($stmt)) {
    writeLog("ERROR: Execute INSERT failed - " . mysqli_error($conn));
    @unlink($target_path);
    
    $_SESSION['upload_status'] = [
        'message' => '❌ Gagal menyimpan ke database: ' . mysqli_error($conn),
        'type' => 'danger'
    ];
    mysqli_stmt_close($stmt);
    header("Location: index.php?page=" . $page);
    exit;
}

$dokumen_id = mysqli_insert_id($conn);
writeLog("Database insert SUCCESS - ID: $dokumen_id");
mysqli_stmt_close($stmt);

// ==================== LOG AKTIVITAS ====================
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$keterangan = "Upload dokumen: $new_filename";

writeLog("Logging aktivitas...");

// Check if table exists
$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'log_aktivitas'");
if (mysqli_num_rows($check_table) > 0) {
    $log_sql = "INSERT INTO log_aktivitas (user_id, aksi, dokumen_id, keterangan, ip_address, created_at) 
                VALUES (?, 'upload', ?, ?, ?, NOW())";
    $log_stmt = mysqli_prepare($conn, $log_sql);
    
    if ($log_stmt) {
        mysqli_stmt_bind_param($log_stmt, "iiss", $user_id, $dokumen_id, $keterangan, $ip);
        mysqli_stmt_execute($log_stmt);
        mysqli_stmt_close($log_stmt);
        writeLog("Activity logged");
    }
} else {
    writeLog("WARNING: Tabel log_aktivitas tidak ada, skip logging");
}

// ==================== SUCCESS ====================
writeLog("=== UPLOAD SUCCESS ===");

// Format ukuran file
$ukuran_formatted = $final_size >= 1048576 
    ? number_format($final_size / 1048576, 2) . ' MB'
    : number_format($final_size / 1024, 2) . ' KB';

$_SESSION['upload_status'] = [
    'message' => "✅ Upload berhasil! Dokumen <strong>" . htmlspecialchars($judul) . "</strong> telah tersimpan ($ukuran_formatted)",
    'type' => 'success'
];

header("Location: index.php?page=" . $page);
exit;
?>