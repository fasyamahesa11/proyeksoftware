<?php
require_once __DIR__ . '/koneksi.php';
cekLogin();

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
$search_term = "%$keyword%";

$page_title = 'Hasil Pencarian';
$menu_active = 'dashboard';
$branding = require __DIR__ . '/config/branding.php';

// ==========================================
// LOGIKA QUERY BERDASARKAN ROLE
// ==========================================
$results = [];

if ($keyword !== '') {
    if ($role === 'admin') {
        // Admin mencari Dosen
        $sql_dosen = "SELECT u.id, u.nama_lengkap as judul, u.email as deskripsi, 'dosen' as tipe, d.nip 
                      FROM users u JOIN dosen d ON d.user_id = u.id 
                      WHERE u.nama_lengkap LIKE ? OR d.nip LIKE ? OR u.email LIKE ?";
        $stmt = mysqli_prepare($koneksi, $sql_dosen);
        mysqli_stmt_bind_param($stmt, "sss", $search_term, $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

        // Admin mencari Taruna
        $sql_taruna = "SELECT u.id, u.nama_lengkap as judul, u.email as deskripsi, 'taruna' as tipe, t.nit as nip 
                       FROM users u JOIN taruna t ON t.user_id = u.id 
                       WHERE u.nama_lengkap LIKE ? OR t.nit LIKE ? OR u.email LIKE ?";
        $stmt = mysqli_prepare($koneksi, $sql_taruna);
        mysqli_stmt_bind_param($stmt, "sss", $search_term, $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

    } elseif ($role === 'dosen') {
        // Dosen mencari Materi miliknya
        $sql_materi = "SELECT m.id, m.judul, m.deskripsi, 'materi' as tipe, mp.id as mapel_id
                       FROM materi m 
                       JOIN mata_pelajaran mp ON mp.id = m.mapel_id
                       JOIN pengampu p ON p.mapel_id = mp.id
                       JOIN dosen d ON d.id = p.dosen_id
                       WHERE d.user_id = ? AND (m.judul LIKE ? OR m.deskripsi LIKE ?)";
        $stmt = mysqli_prepare($koneksi, $sql_materi);
        mysqli_stmt_bind_param($stmt, "iss", $user_id, $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

    } elseif ($role === 'taruna') {
        // Taruna mencari Materi
        $sql_materi = "SELECT m.id, m.judul, m.deskripsi, 'materi' as tipe, mp.id as mapel_id
                       FROM materi m 
                       JOIN mata_pelajaran mp ON mp.id = m.mapel_id
                       WHERE m.judul LIKE ? OR m.deskripsi LIKE ?";
        $stmt = mysqli_prepare($koneksi, $sql_materi);
        mysqli_stmt_bind_param($stmt, "ss", $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }
    }
}

include __DIR__ . '/includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in">
                <h1>Hasil Pencarian</h1>
                <p>Menampilkan hasil untuk: <strong>"<?= e($keyword) ?>"</strong></p>
            </div>

            <div class="row g-3 animate-in animate-delay-1">
                <?php if (count($results) > 0): ?>
                    <?php foreach ($results as $r): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card-modern h-100 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bg-primary text-uppercase"><?= e($r['tipe']) ?></span>
                                    <i class="bi bi-search text-muted opacity-50"></i>
                                </div>
                                <h5 class="fw-bold mb-1"><?= e($r['judul']) ?></h5>
                                <p class="small text-muted flex-grow-1 mb-3">
                                    <?= e($r['deskripsi'] ?: 'Tidak ada keterangan.') ?>
                                </p>
                                
                                <!-- Tombol Aksi Berdasarkan Tipe -->
                                <?php if ($r['tipe'] == 'materi'): ?>
                                    <a href="<?= baseUrl() ?>/<?= $role ?>/kelas.php?mapel_id=<?= $r['mapel_id'] ?>" class="btn-modern outline w-100 justify-content-center mt-auto">
                                        <i class="bi bi-box-arrow-in-right"></i> Ke Ruang Kelas
                                    </a>
                                <?php elseif ($r['tipe'] == 'dosen'): ?>
                                    <a href="<?= baseUrl() ?>/admin/dosen/edit.php?id=<?= $r['id'] ?>" class="btn-modern outline w-100 justify-content-center mt-auto">
                                        <i class="bi bi-pencil-square"></i> Kelola Dosen
                                    </a>
                                <?php elseif ($r['tipe'] == 'taruna'): ?>
                                    <a href="<?= baseUrl() ?>/admin/taruna/edit.php?id=<?= $r['id'] ?>" class="btn-modern outline w-100 justify-content-center mt-auto">
                                        <i class="bi bi-pencil-square"></i> Kelola Taruna
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-warning d-flex align-items-center gap-2">
                            <i class="bi bi-emoji-frown fs-4"></i>
                            <div>
                                <strong>Tidak ada hasil ditemukan.</strong><br>
                                Coba gunakan kata kunci lain atau periksa ejaan Anda.
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>