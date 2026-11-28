<?php
require_once __DIR__ . '/koneksi.php';
cekLogin();

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
$search_term = "%$keyword%";

$results = [];

if ($keyword !== '') {
    if ($role === 'admin') {
        // Admin: Cari Dosen
        $stmt = mysqli_prepare($koneksi, "SELECT u.id, u.nama_lengkap AS judul, u.email AS deskripsi, 'dosen' AS tipe FROM users u JOIN dosen d ON d.user_id = u.id WHERE u.nama_lengkap LIKE ? OR u.email LIKE ?");
        mysqli_stmt_bind_param($stmt, "ss", $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

        // Admin: Cari Taruna
        $stmt = mysqli_prepare($koneksi, "SELECT u.id, u.nama_lengkap AS judul, u.email AS deskripsi, 'taruna' AS tipe FROM users u JOIN taruna t ON t.user_id = u.id WHERE u.nama_lengkap LIKE ? OR u.email LIKE ? OR t.nit LIKE ?");
        mysqli_stmt_bind_param($stmt, "sss", $search_term, $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

        // Admin: Cari Mapel
        $stmt = mysqli_prepare($koneksi, "SELECT id, nama_mapel AS judul, deskripsi, 'mapel' AS tipe FROM mata_pelajaran WHERE nama_mapel LIKE ? OR kode_mapel LIKE ?");
        mysqli_stmt_bind_param($stmt, "ss", $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

    } elseif ($role === 'dosen') {
        // Dosen: Cari Materi, Tugas, Kuis milik kelasnya
        $q_dosen = mysqli_query($koneksi, "SELECT id FROM dosen WHERE user_id = $user_id");
        $dosen_id = mysqli_fetch_assoc($q_dosen)['id'] ?? 0;

        // Materi
        $stmt = mysqli_prepare($koneksi, "SELECT m.id, m.judul, m.deskripsi, 'materi' AS tipe, k.id AS kelas_id FROM materi m JOIN kelas k ON k.id = m.kelas_id WHERE k.dosen_id = ? AND (m.judul LIKE ? OR m.deskripsi LIKE ?)");
        mysqli_stmt_bind_param($stmt, "iss", $dosen_id, $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

        // Tugas
        $stmt = mysqli_prepare($koneksi, "SELECT t.id, t.judul, t.instruksi AS deskripsi, 'tugas' AS tipe, k.id AS kelas_id FROM tugas t JOIN kelas k ON k.id = t.kelas_id WHERE k.dosen_id = ? AND (t.judul LIKE ? OR t.instruksi LIKE ?)");
        mysqli_stmt_bind_param($stmt, "iss", $dosen_id, $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

        // Kuis
        $stmt = mysqli_prepare($koneksi, "SELECT ku.id, ku.judul, ku.deskripsi, 'kuis' AS tipe, k.id AS kelas_id FROM kuis ku JOIN kelas k ON k.id = ku.kelas_id WHERE k.dosen_id = ? AND (ku.judul LIKE ? OR ku.deskripsi LIKE ?)");
        mysqli_stmt_bind_param($stmt, "iss", $dosen_id, $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

    } elseif ($role === 'taruna') {
        // Taruna: Cari Materi, Tugas, Kuis dari kelas yang diikutinya (sesuai jurusan)
        $q_taruna = mysqli_query($koneksi, "SELECT id, jurusan FROM taruna WHERE user_id = $user_id");
        $taruna = mysqli_fetch_assoc($q_taruna);
        $jurusan_taruna = $taruna['jurusan'] ?? 'Semua';

        $filter_jurusan = ($jurusan_taruna === 'Semua') ? "" : "AND (mp.jurusan = 'Semua' OR mp.jurusan = '$jurusan_taruna')";

        // Materi
        $sql = "SELECT m.id, m.judul, m.deskripsi, 'materi' AS tipe, k.id AS kelas_id, mp.nama_mapel 
                FROM materi m 
                JOIN kelas k ON k.id = m.kelas_id 
                JOIN mata_pelajaran mp ON mp.id = k.mapel_id
                JOIN tahun_ajaran ta ON ta.id = k.tahun_ajaran_id
                WHERE ta.status = 'aktif' $filter_jurusan AND (m.judul LIKE ? OR m.deskripsi LIKE ?)";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

        // Tugas
        $sql = "SELECT t.id, t.judul, t.instruksi AS deskripsi, 'tugas' AS tipe, k.id AS kelas_id, mp.nama_mapel
                FROM tugas t 
                JOIN kelas k ON k.id = t.kelas_id 
                JOIN mata_pelajaran mp ON mp.id = k.mapel_id
                JOIN tahun_ajaran ta ON ta.id = k.tahun_ajaran_id
                WHERE ta.status = 'aktif' $filter_jurusan AND (t.judul LIKE ? OR t.instruksi LIKE ?)";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

        // Kuis
        $sql = "SELECT ku.id, ku.judul, ku.deskripsi, 'kuis' AS tipe, k.id AS kelas_id, mp.nama_mapel
                FROM kuis ku 
                JOIN kelas k ON k.id = ku.kelas_id 
                JOIN mata_pelajaran mp ON mp.id = k.mapel_id
                JOIN tahun_ajaran ta ON ta.id = k.tahun_ajaran_id
                WHERE ta.status = 'aktif' $filter_jurusan AND (ku.judul LIKE ? OR ku.deskripsi LIKE ?)";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }
    }
}

$page_title = 'Hasil Pencarian'; $menu_active = 'dashboard';
$branding = require __DIR__ . '/config/branding.php';
include __DIR__ . '/includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in mb-4">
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
                                <?php if ($r['tipe'] == 'materi' || $r['tipe'] == 'tugas' || $r['tipe'] == 'kuis'): ?>
                                    <a href="<?= baseUrl() ?>/<?= $role ?>/kelas.php?kelas_id=<?= $r['kelas_id'] ?>" class="btn-modern outline w-100 justify-content-center mt-auto">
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
                                <?php elseif ($r['tipe'] == 'mapel'): ?>
                                    <a href="<?= baseUrl() ?>/admin/mapel/edit.php?id=<?= $r['id'] ?>" class="btn-modern outline w-100 justify-content-center mt-auto">
                                        <i class="bi bi-pencil-square"></i> Kelola Mapel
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