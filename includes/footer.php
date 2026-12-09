<?php
declare(strict_types=1);
?>
        </main>

        <footer class="app-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-inline-flex align-items-center gap-2">
                <span class="db-status-dot"></span>
                <span class="db-status-text">Terhubung ke database.</span>
            </div>
            <div class="footer-watermark text-center">
                &copy;2026 Sistem Manajemen MyLaundry. <span class="d-none d-md-inline">&bull;</span><br class="d-md-none">
                Programer by Riki Ramadhan-231011400777
            </div>
            <?php
            $hariIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            $footerClockInit = $hariIndo[(int) date('w')] . ', ' . formatTanggal(date('Y-m-d')) . ' ' . date('H:i:s');
            ?>
            <div id="liveFooterClock" class="text-muted"><?php echo e($footerClockInit); ?></div>
        </footer>
    </div>
</div>

<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-danger" id="deleteConfirmModalLabel">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>Konfirmasi Penghapusan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="deleteConfirmForm" method="POST" action="">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" id="deleteConfirmId" name="id" value="">
                <div class="modal-body py-3">
                    <p class="mb-1 text-secondary">Apakah Anda yakin ingin menghapus data berikut?</p>
                    <div class="p-3 rounded-3 bg-light border fw-semibold" id="deleteConfirmLabel">
                        Data terpilih
                    </div>
                    <small class="text-muted d-block mt-2">Tindakan ini tidak dapat dibatalkan setelah dikonfirmasi.</small>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger px-4">
                        <i class="bi bi-trash3 me-1"></i>Ya, Hapus
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="<?php echo e(baseUrl('assets/js/script.js')); ?>"></script>

<?php if (!empty($extraScripts)): ?>
    <?php echo $extraScripts; ?>
<?php endif; ?>
</body>
</html>
