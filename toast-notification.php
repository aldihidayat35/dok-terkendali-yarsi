<!-- ==================== MODERN TOAST NOTIFICATION ==================== -->
<?php if (!empty($pesan)): ?>
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;">
    <div id="notificationToast" class="toast toast-modern toast-<?= $pesan_type ?>" role="alert" aria-live="assertive" aria-atomic="true" data-bs-autohide="true" data-bs-delay="5000">
        <div class="toast-header-modern">
            <div class="toast-icon-wrapper">
                <?php if ($pesan_type === 'success'): ?>
                    <i class="fas fa-check-circle"></i>
                <?php elseif ($pesan_type === 'danger'): ?>
                    <i class="fas fa-exclamation-circle"></i>
                <?php elseif ($pesan_type === 'warning'): ?>
                    <i class="fas fa-exclamation-triangle"></i>
                <?php else: ?>
                    <i class="fas fa-info-circle"></i>
                <?php endif; ?>
            </div>
            <strong class="me-auto toast-title">
                <?php 
                $titles = [
                    'success' => 'Berhasil!',
                    'danger' => 'Error!',
                    'warning' => 'Peringatan!',
                    'info' => 'Informasi'
                ];
                echo $titles[$pesan_type] ?? 'Notifikasi';
                ?>
            </strong>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body-modern">
            <?= $pesan ?>
        </div>
        <div class="toast-progress">
            <div class="toast-progress-bar toast-progress-<?= $pesan_type ?>"></div>
        </div>
    </div>
</div>

<style>
/* ==================== MODERN TOAST STYLES ==================== */
.toast-modern {
    min-width: 350px;
    max-width: 450px;
    border: none;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
    backdrop-filter: blur(10px);
    animation: slideInRight 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
}

@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

/* Success Toast */
.toast-success {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
}

.toast-success .toast-icon-wrapper {
    background: rgba(255, 255, 255, 0.2);
}

.toast-success .toast-progress-bar {
    background: rgba(255, 255, 255, 0.5);
}

/* Danger Toast */
.toast-danger {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    color: white;
}

.toast-danger .toast-icon-wrapper {
    background: rgba(255, 255, 255, 0.2);
}

.toast-danger .toast-progress-bar {
    background: rgba(255, 255, 255, 0.5);
}

/* Warning Toast */
.toast-warning {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    color: white;
}

.toast-warning .toast-icon-wrapper {
    background: rgba(255, 255, 255, 0.2);
}

.toast-warning .toast-progress-bar {
    background: rgba(255, 255, 255, 0.5);
}

/* Info Toast */
.toast-info {
    background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
    color: white;
}

.toast-info .toast-icon-wrapper {
    background: rgba(255, 255, 255, 0.2);
}

.toast-info .toast-progress-bar {
    background: rgba(255, 255, 255, 0.5);
}

/* Toast Header */
.toast-header-modern {
    background: transparent;
    border: none;
    padding: 1rem 1.25rem;
    display: flex;
    align-items: center;
    gap: 12px;
}

.toast-icon-wrapper {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    flex-shrink: 0;
}

.toast-title {
    font-size: 1rem;
    font-weight: 700;
    letter-spacing: 0.3px;
}

.btn-close-white {
    filter: brightness(0) invert(1);
    opacity: 0.8;
}

.btn-close-white:hover {
    opacity: 1;
}

/* Toast Body */
.toast-body-modern {
    padding: 0 1.25rem 1rem 1.25rem;
    font-size: 0.95rem;
    line-height: 1.6;
    color: rgba(255, 255, 255, 0.95);
}

.toast-body-modern strong {
    font-weight: 700;
    color: white;
}

/* Progress Bar */
.toast-progress {
    height: 4px;
    background: rgba(0, 0, 0, 0.1);
    overflow: hidden;
    position: relative;
}

.toast-progress-bar {
    height: 100%;
    width: 100%;
    transform-origin: left;
    animation: progressShrink 5s linear forwards;
}

@keyframes progressShrink {
    from {
        transform: scaleX(1);
    }
    to {
        transform: scaleX(0);
    }
}

/* Responsive */
@media (max-width: 576px) {
    .toast-modern {
        min-width: 320px;
        max-width: calc(100vw - 2rem);
    }
    
    .toast-header-modern {
        padding: 0.875rem 1rem;
    }
    
    .toast-body-modern {
        padding: 0 1rem 0.875rem 1rem;
        font-size: 0.9rem;
    }
    
    .toast-icon-wrapper {
        width: 36px;
        height: 36px;
        font-size: 1.1rem;
    }
}
</style>

<script>
// Auto-show toast
document.addEventListener('DOMContentLoaded', function() {
    const toastEl = document.getElementById('notificationToast');
    if (toastEl) {
        const toast = new bootstrap.Toast(toastEl);
        toast.show();
        
        // Sound effect (optional - hapus jika tidak ingin)
        <?php if ($pesan_type === 'success'): ?>
        // Bisa tambahkan sound success
        <?php elseif ($pesan_type === 'danger'): ?>
        // Bisa tambahkan sound error
        <?php endif; ?>
    }
});
</script>
<?php endif; ?>