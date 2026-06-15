<?php
session_start();

// Set dummy session untuk test
if (!isset($_SESSION['user'])) {
    $_SESSION['user'] = [
        'id' => 1,
        'nama' => 'Administrator',
        'username' => 'admin',
        'role' => 'admin'
    ];
}

$_SESSION['csrf_token'] = 'test-token-123';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Upload Sederhana</title>
    <style>
        body { font-family: Arial; padding: 40px; background: #f0f9ff; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        h1 { color: #1e293b; }
        table { width: 100%; }
        td { padding: 10px; }
        input, select { width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 5px; }
        button { background: #10b981; color: white; padding: 12px 30px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; width: 100%; margin-top: 10px; }
        button:hover { background: #059669; }
        .info { background: #dbeafe; padding: 15px; border-radius: 5px; margin-bottom: 20px; border-left: 4px solid #3b82f6; }
        .success { background: #d1fae5; padding: 15px; border-radius: 5px; margin-bottom: 20px; border-left: 4px solid #10b981; }
    </style>
</head>
<body>

<div class="container">
    <h1>🧪 Test Upload Sederhana</h1>
    
    <div class="info">
        <strong>ℹ️ Informasi:</strong><br>
        Form ini akan langsung submit ke <code>upload.php</code> tanpa JavaScript apapun.<br>
        Session sudah di-set otomatis sebagai admin.
    </div>

    <?php if (isset($_GET['result'])): ?>
    <div class="success">
        ✅ Form berhasil di-submit! Cek file <strong>upload_debug.log</strong>
    </div>
    <?php endif; ?>

    <form action="upload.php" method="POST" enctype="multipart/form-data">
        <!-- Hidden fields -->
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" name="upload" value="1">
        <input type="hidden" name="page" value="dashboard">
        
        <table>
            <tr>
                <td><strong>Jenis Dokumen: *</strong></td>
                <td>
                    <select name="doc_type" required>
                        <option value="">-- Pilih Jenis --</option>
                        <option value="SOP">SOP</option>
                        <option value="PANDUAN">PANDUAN</option>
                        <option value="PEDOMAN-PELAYANAN">PEDOMAN PELAYANAN</option>
                        <option value="PEDOMAN-PENGORGANISASIAN">PEDOMAN PENGORGANISASIAN</option>
                        <option value="PROGRAM-KERJA">PROGRAM KERJA</option>
                    </select>
                </td>
            </tr>
            <tr>
                <td><strong>Unit/Bagian:</strong></td>
                <td><input type="text" name="unit" value="IT" placeholder="Contoh: IT, HRD"></td>
            </tr>
            <tr>
                <td><strong>Nomor Dokumen:</strong></td>
                <td><input type="text" name="nomor" value="TEST-001" placeholder="Contoh: SOP-IT-001"></td>
            </tr>
            <tr>
                <td><strong>Judul Dokumen: *</strong></td>
                <td><input type="text" name="judul" value="Test Upload Dokumen" required placeholder="Judul lengkap"></td>
            </tr>
            <tr>
                <td><strong>File PDF: *</strong></td>
                <td>
                    <input type="file" name="file" accept=".pdf" required>
                    <small style="color: #64748b;">Maksimal 10MB</small>
                </td>
            </tr>
        </table>
        
        <button type="submit" name="upload">
            📤 UPLOAD SEKARANG
        </button>
    </form>
    
    <div style="margin-top: 30px; padding: 15px; background: #f8fafc; border-radius: 5px;">
        <h3>📋 Checklist Sebelum Upload:</h3>
        <ul>
            <li>✅ Pilih Jenis Dokumen</li>
            <li>✅ Isi Judul Dokumen</li>
            <li>✅ Pilih File PDF</li>
            <li>✅ Klik tombol Upload</li>
        </ul>
        
        <h3>📝 Setelah Upload:</h3>
        <ol>
            <li>Lihat apakah ada pesan error/sukses</li>
            <li>Buka file <code>upload_debug.log</code> dengan Notepad</li>
            <li>Cek folder <code>Z:\DokumenTerkendali\sop\</code></li>
            <li>Screenshot hasilnya</li>
        </ol>
    </div>
    
    <div style="text-align: center; margin-top: 20px;">
        <a href="index.php" style="color: #3b82f6; text-decoration: none;">← Kembali ke Dashboard</a> | 
        <a href="test-upload.php" style="color: #3b82f6; text-decoration: none;">Debug Tool</a>
    </div>
</div>

</body>
</html>