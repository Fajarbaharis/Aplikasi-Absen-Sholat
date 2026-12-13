<!-- File: layouts/logout_modal.php -->
<!-- Modal Konfirmasi Logout -->
<div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="logoutModalLabel">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    Konfirmasi Logout
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center py-4">
                <div class="mb-3">
                    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" class="bi bi-box-arrow-right text-danger" viewBox="0 0 16 16">
                        <path fill-rule="evenodd" d="M6 12.5a.5.5 0 0 0 .5.5h8a.5.5 0 0 0 .5-.5v-9a.5.5 0 0 0-.5-.5h-8a.5.5 0 0 0-.5.5v2a.5.5 0 0 1-1 0v-2A1.5 1.5 0 0 1 6.5 2h8A1.5 1.5 0 0 1 16 3.5v9a1.5 1.5 0 0 1-1.5 1.5h-8A1.5 1.5 0 0 1 5 12.5v-2a.5.5 0 0 1 1 0v2z"/>
                        <path fill-rule="evenodd" d="M.146 8.354a.5.5 0 0 1 0-.708l3-3a.5.5 0 1 1 .708.708L1.707 7.5H10.5a.5.5 0 0 1 0 1H1.707l2.147 2.146a.5.5 0 0 1-.708.708l-3-3z"/>
                    </svg>
                </div>
                <h6 class="mb-2">Apakah Anda yakin ingin keluar?</h6>
                <p class="text-muted small mb-0">
                    Anda harus login kembali untuk mengakses sistem.
                </p>
            </div>
            <div class="modal-footer border-0 justify-content-center">
                <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">
                    Batal
                </button>
                <a href="../auth/logout.php" class="btn btn-danger px-4">
                    <i class="bi bi-box-arrow-right me-1"></i> Ya, Logout
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Script untuk trigger modal -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Semua link dengan class 'btn-logout' akan trigger modal
    const logoutLinks = document.querySelectorAll('.btn-logout');
    const logoutModal = new bootstrap.Modal(document.getElementById('logoutModal'));
    
    logoutLinks.forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            // Set href ke modal
            document.querySelector('#logoutModal .btn-danger').href = this.href;
            logoutModal.show();
        });
    });
});
</script>