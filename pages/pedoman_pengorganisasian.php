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
            Upload Pedoman Pengorganisasian  Baru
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
                    <label class="form-label">Nomor Dokumen Pengorganisasian</label>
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
                <div class="col-md-2">
                    <label class="form-label">Revisi Ke</label>
                    <input type="number"
                           name="revisi_ke"
                           class="form-control"
                           min="0"
                           max="999"
                           value="0"
                           required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Tahun Dokumen</label>
                    <input type="number"
                           name="tahun_dokumen"
                           class="form-control"
                           min="2000"
                           max="<?= date('Y') + 10 ?>"
                           value="<?= date('Y') ?>"
                           required>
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
               placeholder="Cari Pedoman Pengorganisasian  berdasarkan unit, nomor, atau judul...">
    </form>
</div>

<!-- ================= DAFTAR PEDOMAN PELAYANAN ================= -->
<div class="card-custom">
    <div class="card-header-custom">
        <h4>
            <i class="fas fa-list-ul me-2"></i>
            Daftar Pedoman Pengorganisasian Tersedia
        </h4>
    </div>
    
    <div class="table-wrapper">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th width="60">NO</th>
                    <th width="120">UNIT</th>
                    <th width="180">NOMOR DOKUMEN</th>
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
                        <code class="doc-code">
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
                            onclick="openEditModal(<?= (int)$row['id'] ?>, '<?= addslashes($row['judul']) ?>', <?= isset($row['revisi_ke']) ? (int)$row['revisi_ke'] : 0 ?>, <?= isset($row['tahun_dokumen']) ? (int)$row['tahun_dokumen'] : (int)date('Y') ?>)">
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
                        <p class="mt-3 text-muted">Tidak ada Pedoman Pengorganisasian  yang ditemukan</p>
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
                <h5 class="modal-title">Edit Judul Pedoman Pengorganisasian</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" action="upload.php">
                <div class="modal-body">
                    <input type="hidden" name="dokumen_id" id="edit_dokumen_id">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="page" value="pedoman-pengorganisasian">
                    <div class="mb-3">
                        <label class="form-label">Judul Dokumen <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="judul" id="edit_judul" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Revisi Ke <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="revisi_ke" id="edit_revisi_ke" min="0" max="999" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tahun Dokumen <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="tahun_dokumen" id="edit_tahun_dokumen" min="2000" max="<?= date('Y') + 10 ?>" required>
                        </div>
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
            <div class="modal-header modal-header-danger">
                <h5 class="modal-title">Konfirmasi Hapus</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" action="upload.php">
                <div class="modal-body">
                    <input type="hidden" name="dokumen_id" id="delete_dokumen_id">
                    <input type="hidden" name="action" value="delete">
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
function openEditModal(id, judul, revisiKe, tahunDokumen) {
    document.getElementById('edit_dokumen_id').value = id;
    document.getElementById('edit_judul').value = judul;
    document.getElementById('edit_revisi_ke').value = revisiKe;
    document.getElementById('edit_tahun_dokumen').value = tahunDokumen;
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
    background: #0f766e;
    border: 1px solid #0f766e;
    color: white;
    font-weight: 600;
    transition: all 0.2s ease;
}

.btn-upload:hover {
    background: #115e59;
    border-color: #115e59;
    color: #ffffff;
    transform: translateY(-1px);
    box-shadow: 0 8px 18px rgba(15, 118, 110, 0.22);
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
    padding: 12px 16px 12px 44px;
    border: 1px solid #d7e4f0;
    border-radius: 12px;
    font-size: 0.95rem;
    transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
    background: #ffffff;
    color: #1e293b;
}

.search-input:focus {
    outline: none;
    border-color: #9fb9d2;
    box-shadow: 0 0 0 3px rgba(15, 111, 158, 0.12);
}

.table-wrapper {
    overflow-x: auto;
    border-top: 1px solid #e5edf5;
}

.badge {
    padding: 4px 10px;
    font-weight: 600;
    font-size: 0.75rem;
    border-radius: 999px;
}

.doc-code {
    background: #f3f7fb;
    border: 1px solid #d8e4ef;
    color: #30485f;
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 0.85rem;
    font-weight: 600;
}

/* Prevent form labels from wrapping */
.upload-form .form-label {
    white-space: nowrap;
    font-size: 0.84rem;
    font-weight: 600;
    margin-bottom: 0.45rem;
    color: #425b74;
    letter-spacing: 0.02em;
    text-transform: uppercase;
}

/* Make sure all inputs have same height */
.upload-form .form-control,
.upload-form .input-group {
    height: 40px;
}

.upload-form .input-group .form-control {
    height: 100%;
}

.upload-form .input-group .btn-upload {
    border-radius: 0 8px 8px 0;
}

.upload-form .form-control {
    border-color: #d2e2ef;
}

.upload-form .form-control:focus {
    border-color: #9fb9d2;
    box-shadow: 0 0 0 3px rgba(15, 111, 158, 0.12);
}

.modal-header-danger {
    background: #fff1f2;
    color: #9f1239;
    border-bottom: 1px solid #fecdd3;
}

.modal-header-danger .btn-close {
    filter: none;
    opacity: 0.7;
}
</style>