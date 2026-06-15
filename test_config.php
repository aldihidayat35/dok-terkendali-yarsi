<?php
require_once 'config.php';

echo "<h1>✅ CONFIG.PHP BERHASIL!</h1>";
echo "<h2>📌 SESSION:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h2>📌 USER:</h2>";
echo "<pre>";
echo "Login: " . ($login ? 'Ya' : 'Tidak') . "\n";
echo "Role: $role\n";
echo "Nama: $nama\n";
echo "User ID: $user_id\n";
echo "</pre>";

echo "<h2>📌 DATABASE:</h2>";
echo "<pre>";
echo "Database: " . DB_NAME . "\n";
$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM dokumen");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "Total dokumen: " . $row['total'] . "\n";
} else {
    echo "Error: " . mysqli_error($conn) . "\n";
}
echo "</pre>";

echo "<h2>📌 CSRF TOKEN:</h2>";
echo "<pre>";
echo $_SESSION['csrf_token'] . "\n";
echo "</pre>";
?>