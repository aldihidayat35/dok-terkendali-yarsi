<?php
/*********************************************************
 * TEST-UPLOAD.PHP - DEBUGGING UPLOAD FORM
 * Jalankan file ini untuk cek apakah form terkirim
 *********************************************************/

session_start();

echo "<!DOCTYPE html>
<html>
<head>
    <title>Test Upload Debug</title>
    <style>
        body { font-family: Arial; margin: 20px; background: #f5f5f5; }
        .box { background: white; padding: 20px; margin: 10px 0; border-radius: 8px; border: 1px solid #ddd; }
        .success { background: #d1fae5; color: #059669; }
        .error { background: #fee2e2; color: #dc2626; }
        .info { background: #e0f2fe; color: #0284c7; }
        pre { background: #1e293b; color: #fff; padding: 15px; overflow: auto; border-radius: 5px; }
        h2 { color: #1e293b; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px; }
    </style>
</head>
<body>";

echo "<h1>🔍 Upload Form Debugging</h1>";

// ==================== CEK SESSION ====================
echo "<div class='box'>";
echo "<h2>1. Session Status</h2>";
if (isset($_SESSION['user'])) {
    echo "<div class='success'><strong>✅ User Login:</strong><br>";
    echo "Nama: " . htmlspecialchars($_SESSION['user']['nama']) . "<br>";
    echo "Username: " . htmlspecialchars($_SESSION['user']['username']) . "<br>";
    echo "Role: " . htmlspecialchars($_SESSION['user']['role']) . "<br>";
    echo "ID: " . $_SESSION['user']['id'] . "</div>";
} else {
    echo "<div class='error'>❌ User TIDAK login!</div>";
    echo "<p><a href='login.php'>Klik untuk login</a></p>";
}
echo "</div>";

// ==================== CEK POST DATA ====================
echo "<div class='box'>";
echo "<h2>2. POST Data</h2>";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<div class='success'>✅ Form terkirim via POST</div>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    
    echo "<h3>FILES Data:</h3>";
    echo "<pre>";
    print_r($_FILES);
    echo "</pre>";
} else {
    echo "<div class='info'>ℹ️ Tidak ada POST request (halaman baru dibuka)</div>";
}
echo "</div>";

// ==================== CEK DATABASE ====================
echo "<div class='box'>";
echo "<h2>3. Database Connection</h2>";
require_once "config.php";
if ($conn) {
    echo "<div class='success'>✅ Database terhubung</div>";
    
    // Cek tabel dokumen
    $check = mysqli_query($conn, "SHOW TABLES LIKE 'dokumen'");
    if (mysqli_num_rows($check) > 0) {
        echo "<div class='success'>✅ Tabel 'dokumen' ada</div>";
        
        // Cek struktur tabel
        $desc = mysqli_query($conn, "DESCRIBE dokumen");
        echo "<h4>Struktur tabel:</h4><pre>";
        while ($row = mysqli_fetch_assoc($desc)) {
            echo $row['Field'] . " - " . $row['Type'] . "\n";
        }
        echo "</pre>";
    } else {
        echo "<div class='error'>❌ Tabel 'dokumen' tidak ada!</div>";
    }
    
    // Cek tabel log_aktivitas
    $check_log = mysqli_query($conn, "SHOW TABLES LIKE 'log_aktivitas'");
    if (mysqli_num_rows($check_log) > 0) {
        echo "<div class='success'>✅ Tabel 'log_aktivitas' ada</div>";
    } else {
        echo "<div class='error'>❌ Tabel 'log_aktivitas' tidak ada!</div>";
    }
} else {
    echo "<div class='error'>❌ Database tidak terhubung: " . mysqli_connect_error() . "</div>";
}
echo "</div>";

// ==================== CEK FOLDER UPLOAD ====================
echo "<div class='box'>";
echo "<h2>4. Upload Folders</h2>";
require_once "config-path.php";

$folders = [
    'sop' => 'Z:/DokumenTerkendali/sop/',
    'panduan' => 'Z:/DokumenTerkendali/panduan/',
    'pedoman-pelayanan' => 'Z:/DokumenTerkendali/pedoman-pelayanan/',
    'pedoman-pengorganisasian' => 'Z:/DokumenTerkendali/pedoman-pengorganisasian/',
    'program-kerja' => 'Z:/DokumenTerkendali/program-kerja/'
];

foreach ($folders as $name => $path) {
    echo "<strong>$name:</strong> ";
    if (is_dir($path)) {
        echo "<span style='color:green'>✅ Ada</span> - ";
        if (is_writable($path)) {
            echo "<span style='color:green'>✅ Writable</span>";
        } else {
            echo "<span style='color:red'>❌ NOT Writable</span>";
        }
    } else {
        echo "<span style='color:red'>❌ Tidak ada</span>";
    }
    echo " ($path)<br>";
}
echo "</div>";

// ==================== CEK PHP SETTINGS ====================
echo "<div class='box'>";
echo "<h2>5. PHP Upload Settings</h2>";
echo "<table border='1' cellpadding='8' style='border-collapse:collapse; width:100%'>";
echo "<tr><th>Setting</th><th>Value</th></tr>";
echo "<tr><td>file_uploads</td><td>" . (ini_get('file_uploads') ? 'ON' : 'OFF') . "</td></tr>";
echo "<tr><td>upload_max_filesize</td><td>" . ini_get('upload_max_filesize') . "</td></tr>";
echo "<tr><td>post_max_size</td><td>" . ini_get('post_max_size') . "</td></tr>";
echo "<tr><td>max_execution_time</td><td>" . ini_get('max_execution_time') . "s</td></tr>";
echo "<tr><td>memory_limit</td><td>" . ini_get('memory_limit') . "</td></tr>";
echo "</table>";
echo "</div>";

// ==================== FORM TEST ====================
if (!isset($_SESSION['user'])) {
    echo "<div class='box error'>";
    echo "<h2>⚠️ Tidak Bisa Test</h2>";
    echo "<p>Anda harus login terlebih dahulu!</p>";
    echo "<a href='login.php' style='display:inline-block; background:#3b82f6; color:white; padding:10px 20px; text-decoration:none; border-radius:5px;'>Login Sekarang</a>";
    echo "</div>";
} else {
    echo "<div class='box'>";
    echo "<h2>6. Test Form Upload</h2>";
    echo "<form method='POST' enctype='multipart/form-data'>";
    echo "<input type='hidden' name='csrf_token' value='" . ($_SESSION['csrf_token'] ?? '') . "'>";
    echo "<input type='hidden' name='upload' value='1'>";
    echo "<input type='hidden' name='page' value='sop'>";
    
    echo "<table>";
    echo "<tr><td>Jenis Dokumen:</td><td>";
    echo "<select name='doc_type' required>";
    echo "<option value='SOP'>SOP</option>";
    echo "<option value='PANDUAN'>PANDUAN</option>";
    echo "</select></td></tr>";
    
    echo "<tr><td>Unit:</td><td><input type='text' name='unit' value='IT'></td></tr>";
    echo "<tr><td>Nomor:</td><td><input type='text' name='nomor' value='001'></td></tr>";
    echo "<tr><td>Judul:</td><td><input type='text' name='judul' value='Test Upload' required></td></tr>";
    echo "<tr><td>File PDF:</td><td><input type='file' name='file' accept='.pdf' required></td></tr>";
    echo "<tr><td colspan='2'><button type='submit' style='background:#10b981; color:white; padding:10px 20px; border:none; border-radius:5px; cursor:pointer;'>Test Upload</button></td></tr>";
    echo "</table>";
    echo "</form>";
    echo "</div>";
}

// ==================== CEK LOG FILE ====================
echo "<div class='box'>";
echo "<h2>7. Upload Log</h2>";
if (file_exists('upload_debug.log')) {
    $log_content = file_get_contents('upload_debug.log');
    $log_lines = explode("\n", $log_content);
    $last_50 = array_slice($log_lines, -50);
    
    echo "<div class='success'>✅ File log ditemukan</div>";
    echo "<p><strong>50 baris terakhir:</strong></p>";
    echo "<pre style='max-height:400px; overflow:auto;'>";
    echo htmlspecialchars(implode("\n", $last_50));
    echo "</pre>";
} else {
    echo "<div class='info'>ℹ️ File upload_debug.log belum ada (normal jika belum pernah upload)</div>";
}
echo "</div>";

echo "<div class='box'>";
echo "<h2>Quick Actions</h2>";
echo "<a href='index.php' style='display:inline-block; background:#3b82f6; color:white; padding:10px 20px; text-decoration:none; border-radius:5px; margin:5px;'>Dashboard</a>";
echo "<a href='check-system.php' style='display:inline-block; background:#f59e0b; color:white; padding:10px 20px; text-decoration:none; border-radius:5px; margin:5px;'>System Check</a>";
echo "<a href='?refresh=1' style='display:inline-block; background:#10b981; color:white; padding:10px 20px; text-decoration:none; border-radius:5px; margin:5px;'>Refresh Page</a>";
echo "</div>";

echo "</body></html>";
?>