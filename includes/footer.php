<?php
/**
 * FOOTER - Script JS + closing tag
 * Wajib dipanggil di akhir setiap halaman
 */
if (!isset($branding)) {
    $branding = require __DIR__ . '/../config/branding.php';
}
$base_url = baseUrl();
?>
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Script utama -->
    <script>
        // Toggle sidebar (mobile)
        function toggleSidebar() {
            const sidebar = document.getElementById('appSidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const body = document.body;

            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');

            // Tambah/hapus class 'sidebar-open' di body
            if (sidebar.classList.contains('show')) {
                body.classList.add('sidebar-open');
            } else {
                body.classList.remove('sidebar-open');
            }
        }

        // Auto-hide alert setelah 5 detik
        setTimeout(() => {
            document.querySelectorAll('.alert-modern').forEach(el => {
                el.style.transition = 'opacity 0.5s';
                el.style.opacity = '0';
                setTimeout(() => el.remove(), 500);
            });
        }, 5000);
    </script>

    <!-- Custom JS (opsional) -->
    <script src="<?= $base_url ?>/assets/js/main.js"></script>
</body>
</html>