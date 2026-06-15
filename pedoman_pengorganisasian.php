<?php
/*********************************************************
 * PEDOMAN-PENGORGANISASIAN.PHP – HALAMAN PEDOMAN PELAYANAN
 * Revisi: Form upload benar, tombol submit aktif, layout rapi
 *********************************************************/

// Variabel $q, $role, $conn sudah dari index.php (include)
$q = $q ?? (isset($_GET['q']) ? trim($_GET['q']) : '');
?>

<!-- ================= UPLOAD PEDOMAN PELAYANAN (ADMIN) ================= -->
<?php if ($role === 'admin'): ?>
<div class="card-custom mb-4">
    <div class="card-header-custom">
        <h4>
            <i class="fas fa-cloud-upload-alt me-2"></i>
            Upload Pedoman Pengorganisasian Pengorganisasian Baru
        </h4>
    </div>
    <div class="card-body-custom">
        <form method="post" action="upload.php" enctype="multipart/form-data" class="upload-form">
            <input type="hidden" name="doc_type" value="PEDOMAN-PENGORGANISASIAN">
            <input type="hidden" name="page" value="pedoman-pengorganisasian">

            <div class="row g-3">
                <div class="col-md-2">
                    <label class="form-label">Unit</label>
                    <input type="text" 
                           name="unit" 
                           class="form-control" 
                           placeholder="Contoh: TIK" 
                           required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Nomor Document Pengorganisasian</label>
                    <input type="text" 
                           name="nomor" 
                           class="form-control" 
                           placeholder="Contoh: PPO.001/2025" 
                           required 
                           maxlength="50">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Judul Dokumen <span class="text-danger">*</span></label>
                    <input type="text" 
                           name="judul" 
                           class="form-control" 
                           placeholder="Masukkan judul pedoman pengorganisasian" 
                           required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">File PDF <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="file" 
                               name="file" 
                               class="form-control" 
                               accept="application/pdf" 
                               required>
                        <button type="submit" name="upload" class="btn btn-upload">
                            <i class="fas fa-upload me-1"></i> Upload
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ================= SEARCH ================= -->
<div class="search-wrapper mb-4">
    <form method="get">
        <input type="hidden" name="page" value="pedoman-pengorganisasian">
        <i class="fas fa-search search-icon"></i>
        <input type="text"
               name="q"
               value="<?= htmlspecialchars($q) ?>"
               class="search-input"
               placeholder="Cari Pedoman Pengorganisasian Pengorganisasian berdasarkan unit, nomor, atau judul...">
    </form>
</div>

<!-- ================= DAFTAR PEDOMAN PELAYANAN ================= -->
<div class="card-custom">
    <div class="card-header-custom">
        <h4>
            <i class="fas fa-list-ul me-2"></i>
            Daftar Pedoman Pengorganisasian Pengorganisasian Tersedia
        </h4>
    </div>
    
    <div class="table-wrapper">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th width="60">NO</th>
                    <th width="120">UNIT</th>
                    <th width="180">NOMOR DOCUMENT</th>
                    <th>JUDUL</th>
                    <th width="110" class="text-center">REVISI KE</th>
                    <th width="140" class="text-center">TAHUN DOKUMEN</th>
                    <th width="200" class="text-center">AKSI</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $sql = "SELECT d.*, u.nama as uploader_name 
                    FROM dokumen d 
                    LEFT JOIN users u ON d.upload_by = u.id 
                    WHERE d.jenis = 'PEDOMAN-PENGORGANISASIAN'";
            
            if ($q) {
                $q_escaped = mysqli_real_escape_string($conn, $q);
                $sql .= " AND (d.unit LIKE '%$q_escaped%' 
                         OR d.nomor LIKE '%$q_escaped%' 
                         OR d.judul LIKE '%$q_escaped%')";
            }
            
            $sql .= " ORDER BY d.created_at DESC";
            $result = mysqli_query($conn, $sql);
            
            $no = 1;
            
            if (mysqli_num_rows($result) > 0):
                while ($row = mysqli_fetch_assoc($result)):
            ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td>
                        <span class="badge bg-primary"><?= htmlspecialchars($row['unit']) ?></span>
                    </td>
                    <td>
                        <code style="background: #f1f5f9; padding: 4px 8px; border-radius: 4px; font-size: 0.9em;">
                            <?= htmlspecialchars($row['nomor']) ?>
                        </code>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($row['judul']) ?></strong>
                        <div style="font-size: 0.85rem; color: #94a3b8; margin-top: 4px;">
                            <i class="fas fa-file-pdf"></i> <?= htmlspecialchars($row['nama_file']) ?>
                            <span class="ms-2">
                                <i class="fas fa-clock"></i> <?= date('d M Y', strtotime($row['created_at'])) ?>
                            </span>
                        </div>
                    </td>
                    <td class="text-center"><?= isset($row['revisi_ke']) ? (int)$row['revisi_ke'] : 0 ?></td>
                    <td class="text-center"><?= isset($row['tahun_dokumen']) ? (int)$row['tahun_dokumen'] : (int)date('Y') ?></td>
                    <td class="text-center">
                        <a href="preview.php?file=<?= urlencode($row['nama_file']) ?>&folder=pedoman-pengorganisasian"
                           target="_blank"
                           class="btn btn-preview btn-sm">
                           <i class="fas fa-eye"></i> Preview
                        </a>
                        
                        <?php if ($role === 'admin'): ?>
                        <button class="btn btn-edit btn-sm" 
                                onclick="openEditModal(<?= $row['id'] ?>, '<?= addslashes($row['judul']) ?>')">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-delete btn-sm" 
                                onclick="openDeleteModal(<?= $row['id'] ?>, '<?= addslashes($row['nama_file']) ?>', '<?= addslashes($row['judul']) ?>')">
                            <i class="fas fa-trash"></i>
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php 
                endwhile;
            else:
            ?>
            <tr>
                <td colspan="7" class="text-center py-4">
                    <div class="empty-state">
                        <i class="fas fa-folder-open fa-3x text-muted"></i>
                        <p class="mt-3 text-muted">Tidak ada Pedoman Pengorganisasian Pengorganisasian yang ditemukan</p>
                    </div>
                </td>
            </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ================= EDIT MODAL ================= -->
<?php if ($role === 'admin'): ?>
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Judul Pedoman Pengorganisasian Pengorganisasian</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" action="delete.php">
                <div class="modal-body">
                    <input type="hidden" name="dokumen_id" id="edit_dokumen_id">
                    <input type="hidden" name="action" value="edit">
                    <div class="mb-3">
                        <label class="form-label">Judul Dokumen <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="judul" id="edit_judul" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="edit_document" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= DELETE MODAL ================= -->
<div class="modal fade" id="deleteModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Konfirmasi Hapus</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" action="delete.php">
                <div class="modal-body">
                    <input type="hidden" name="dokumen_id" id="delete_dokumen_id">
                    <input type="hidden" name="page" value="pedoman-pengorganisasian">
                    
                    <p>Apakah Anda yakin ingin menghapus dokumen ini?</p>
                    <div class="alert alert-warning">
                        <strong>File:</strong> <code id="delete_filename"></code><br>
                        <strong>Judul:</strong> <span id="delete_title"></span>
                    </div>
                    <p class="text-danger"><i class="fas fa-exclamation-triangle"></i> Tindakan ini tidak dapat dibatalkan!</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="delete_document" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Hapus
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEditModal(id, judul) {
    document.getElementById('edit_dokumen_id').value = id;
    document.getElementById('edit_judul').value = judul;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}

function openDeleteModal(id, filename, title) {
    document.getElementById('delete_dokumen_id').value = id;
    document.getElementById('delete_filename').textContent = filename;
    document.getElementById('delete_title').textContent = title;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>
<?php endif; ?>

<style>
.btn-upload {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    border: none;
    color: white;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-upload:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
}

.search-wrapper {
    position: relative;
}

.search-wrapper form {
    position: relative;
}

.search-icon {
    position: absolute;
    left: 20px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 1.1rem;
}

.search-input {
    width: 100%;
    padding: 15px 20px 15px 50px;
    border: 2px solid #e2e8f0;
    border-radius: 15px;
    font-size: 1rem;
    transition: all 0.3s ease;
    background: white;
}

.search-input:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.table-wrapper {
    overflow-x: auto;
}

.badge {
    padding: 6px 12px;
    font-weight: 500;
    font-size: 0.85rem;
}

/* Prevent form labels from wrapping */
.upload-form .form-label {
    white-space: nowrap;
    font-size: 0.9rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

/* Make sure all inputs have same height */
.upload-form .form-control,
.upload-form .input-group {
    height: 38px;
}

.upload-form .input-group .form-control {
    height: 100%;
}
</style>