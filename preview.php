<?php
include "config.php";
require_once "config-path.php";

// CEK SESSION USER
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$file   = $_GET['file'] ?? '';
$folder = $_GET['folder'] ?? '';

if (empty($file) || empty($folder)) {
    die("Parameter tidak lengkap");
}

$full_path = getDocumentFullPath($folder, $file);

if ($full_path === null) {
    http_response_code(404);
    die("File tidak ditemukan");
}

// Cek file
if (!file_exists($full_path)) {
    die("File tidak ditemukan di: " . $full_path);
}

// Tampilkan PDF
header("Content-Type: application/pdf");
header("Content-Disposition: inline; filename=\"" . basename($full_path) . "\"");
header("Content-Length: " . filesize($full_path));

// Bersihkan buffer
ob_clean();
flush();

readfile($full_path);
exit;
?>