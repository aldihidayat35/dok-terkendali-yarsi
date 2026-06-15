<?php
/*********************************************************
 * UPLOAD.PHP - PROSES UPLOAD DOKUMEN TERPISAH
 * Revisi: 14 Feb 2026 - Fixed $UPLOAD_DIR issue
 *********************************************************/

// DEBUG MODE - Tampilkan semua error
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log semua POST data
file_put_contents('upload_debug.log', date('Y-m-d H:i:s') . " - POST: " . print_r($_POST, true) . "\n", FILE_APPEND);
file_put_contents('upload_debug.log', date('Y-m-d H:i:s') . " - FILES: " . print_r($_FILES, true) . "\n", FILE_APPEND);

include "config.php";
include "config-path.php";

// Pastikan session aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    $_SESSION['upload_status'] = ['message' => 'Akses ditolak. Hanya admin yang bisa upload.', 'type' => 'danger'];
    header("Location: index.php?page=dashboard");
    exit;
}

// ==================== PROSES UPLOAD ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload'])) {
    $doc_type = strtoupper(trim($_POST['doc_type'] ?? ''));
    $unit     = strtoupper(trim($_POST['unit'] ?? ''));
    $nomor    = trim($_POST['nomor'] ?? '');
    $judul    = trim($_POST['judul'] ?? '');
    $page     = $_POST['page'] ?? 'sop';

    // Validasi input wajib
    if (empty($doc_type) || empty($unit) || empty($nomor) || empty($judul)) {
        $_SESSION['upload_status'] = ['message' => 'Semua field wajib diisi.', 'type' => 'danger'];
        header("Location: index.php?page=" . $page);
        exit;
    }

    // Cek file
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        $error_codes = [
            UPLOAD_ERR_INI_SIZE   => 'File melebihi batas upload_max_filesize di php.ini',
            UPLOAD_ERR_FORM_SIZE  => 'File melebihi batas MAX_FILE_SIZE di form',
            UPLOAD_ERR_PARTIAL    => 'File hanya ter-upload sebagian',
            UPLOAD_ERR_NO_FILE    => 'Tidak ada file yang dipilih',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary hilang',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk',
            UPLOAD_ERR_EXTENSION  => 'Ekstensi PHP menghentikan upload'
        ];

        $err_code = $_FILES['file']['error'] ?? 4;
        $msg = $error_codes[$err_code] ?? 'Upload gagal (error code: ' . $err_code . ')';

        $_SESSION['upload_status'] = ['message' => $msg, 'type' => 'danger'];
        header("Location: index.php?page=" . $page);
        exit;
    }

    // Validasi tipe & ekstensi
    $file_ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
    if ($file_ext !== 'pdf') {
        $_SESSION['upload_status'] = ['message' => 'Hanya file PDF yang diizinkan.', 'type' => 'danger'];
        header("Location: index.php?page=" . $page);
        exit;
    }

    // Tentukan folder upload berdasarkan page
    $UPLOAD_DIR = $DOCUMENT_FOLDERS[$page] ?? $DOCUMENT_FOLDERS['sop'];

    // Pastikan folder ada & writable
    if (!is_dir($UPLOAD_DIR)) {
        if (!mkdir($UPLOAD_DIR, 0755, true)) {
            $_SESSION['upload_status'] = ['message' => 'Gagal membuat folder upload: ' . $UPLOAD_DIR, 'type' => 'danger'];
            header("Location: index.php?page=" . $page);
            exit;
        }
    }

    // Pakai nama file asli dari user
    $nama_file = $_FILES['file']['name'];
    $target = $UPLOAD_DIR . $nama_file;

    // Cek apakah nomor sudah ada di database
    $check_sql = "SELECT id FROM dokumen WHERE jenis = ? AND unit = ? AND nomor = ?";
    $stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($stmt, "sss", $doc_type, $unit, $nomor);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        $_SESSION['upload_status'] = ['message' => 'Dokumen dengan nomor tersebut sudah ada!', 'type' => 'danger'];
        header("Location: index.php?page=" . $page);
        exit;
    }

    // Pindahkan file
    if (move_uploaded_file($_FILES['file']['tmp_name'], $target)) {
        // Dapatkan ukuran file
        $ukuran_file = filesize($target);
        
        // Simpan ke database
        $insert_sql = "INSERT INTO dokumen (jenis, unit, nomor, judul, nama_file, ukuran_file, upload_by) 
                       VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $insert_sql);
        mysqli_stmt_bind_param($stmt, "sssssii", $doc_type, $unit, $nomor, $judul, $nama_file, $ukuran_file, $user_id);

        if (mysqli_stmt_execute($stmt)) {
            // Log aktivitas
            $dokumen_id = mysqli_insert_id($conn);
            $ip = $_SERVER['REMOTE_ADDR'];
            $keterangan = "Upload dokumen: $nama_file";
            
            $log_sql = "INSERT INTO log_aktivitas (user_id, aksi, dokumen_id, keterangan, ip_address) 
                        VALUES (?, 'upload', ?, ?, ?)";
            $log_stmt = mysqli_prepare($conn, $log_sql);
            mysqli_stmt_bind_param($log_stmt, "iiss", $user_id, $dokumen_id, $keterangan, $ip);
            mysqli_stmt_execute($log_stmt);
            
            $_SESSION['upload_status'] = ['message' => '✅ Upload berhasil! Dokumen telah tersimpan.', 'type' => 'success'];
        } else {
            // Hapus file jika database gagal
            @unlink($target);
            $_SESSION['upload_status'] = ['message' => '❌ Gagal menyimpan ke database: ' . mysqli_error($conn), 'type' => 'danger'];
        }
        mysqli_stmt_close($stmt);
    } else {
        $error_msg = error_get_last()['message'] ?? 'Unknown error';
        $_SESSION['upload_status'] = ['message' => '❌ Gagal memindahkan file. Error: ' . $error_msg, 'type' => 'danger'];
    }

    header("Location: index.php?page=" . $page);
    exit;
}

// Jika bukan POST → redirect aman
header("Location: index.php?page=dashboard");
exit;
?>
