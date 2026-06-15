<?php
session_start();
include "config.php";

// Cek login
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// TERIMA DATA
$doc_type = $_POST['doc_type'] ?? 'PANDUAN';
$unit = $_POST['unit'] ?? 'TEST';
$nomor = $_POST['nomor'] ?? 'TEST/' . date('Ymd');
$judul = $_POST['judul'] ?? 'Test Upload ' . date('Y-m-d H:i:s');

// PROSES FILE
$target_dir = "uploads/panduan/";
if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

$file_name = "TEST-" . time() . ".pdf";
$target_file = $target_dir . $file_name;

if (move_uploaded_file($_FILES["file"]["tmp_name"], $target_file)) {
    // SIMPAN KE DB
    $query = "INSERT INTO dokumen (jenis, unit, nomor, judul, nama_file, ukuran_file, upload_by, created_at) 
              VALUES ('$doc_type', '$unit', '$nomor', '$judul', '$file_name', {$_FILES['file']['size']}, 1, NOW())";
    
    if (mysqli_query($conn, $query)) {
        echo "SUKSES! File tersimpan.";
        echo "<br><a href='index.php?page=panduan'>Lihat Hasil</a>";
    } else {
        echo "Gagal DB: " . mysqli_error($conn);
    }
} else {
    echo "Gagal upload file";
}
?>