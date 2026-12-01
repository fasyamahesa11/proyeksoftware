<?php
require_once __DIR__ . '/koneksi.php';
cekLogin();

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
$search_term = "%" . $keyword . "%";

$results = [];

if ($keyword !== '') {
    
    // ==========================================
    // FITUR PENCARIAN UNTUK ADMIN
    // ==========================================
    if ($role === 'admin') {
        // Cari Dosen
        $stmt = mysqli_prepare($koneksi, "SELECT id, nama_lengkap AS judul, email AS deskripsi, 'Dosen' AS tipe FROM users WHERE role = 'dosen' AND (nama_lengkap LIKE ? OR email LIKE ?)");
        mysqli_stmt_bind_param($stmt, "ss", $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

        // Cari Taruna
        $stmt = mysqli_prepare($koneksi, "SELECT id, nama_lengkap AS judul, email AS deskripsi, 'Taruna' AS tipe FROM users WHERE role = 'taruna' AND (nama_lengkap LIKE ? OR email LIKE ?)");
        mysqli_stmt_bind_param($stmt, "ss", $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

        // Cari Mapel
        $stmt = mysqli_prepare($koneksi, "SELECT id, nama_mapel AS judul, deskripsi, 'Mapel' AS tipe FROM mata_pelajaran WHERE nama_mapel LIKE ? OR kode_mapel LIKE ?");
        mysqli_stmt_bind_param($stmt, "ss", $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

    // ==========================================
    // FITUR PENCARIAN UNTUK DOSEN
    // ==========================================
    } elseif ($role === 'dosen') {
        $q_dosen = mysqli_query($koneksi, "SELECT id FROM dosen WHERE user_id = $user_id");
        $dosen_id = mysqli_fetch_assoc($q_dosen)['id'] ?? 0;

        // Cari Materi
        $stmt = mysqli_prepare($koneksi, "SELECT m.id, m.judul, m.deskripsi, 'Materi' AS tipe, k.id AS kelas_id FROM materi m JOIN kelas k ON k.id = m.kelas_id WHERE k.dosen_id = ? AND (m.judul LIKE ? OR m.deskripsi LIKE ?)");
        mysqli_stmt_bind_param($stmt, "iss", $dosen_id, $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

        // Cari Tugas
        $stmt = mysqli_prepare($koneksi, "SELECT t.id, t.judul, t.instruksi AS deskripsi, 'Tugas' AS tipe, k.id AS kelas_id FROM tugas t JOIN kelas k ON k.id = t.kelas_id WHERE k.dosen_id = ? AND (t.judul LIKE ? OR t.instruksi LIKE ?)");
        mysqli_stmt_bind_param($stmt, "iss", $dosen_id, $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

        // Cari Kuis
        $stmt = mysqli_prepare($koneksi, "SELECT ku.id, ku.judul, ku.deskripsi, 'Asesmen' AS tipe, k.id AS kelas_id FROM kuis ku JOIN kelas k ON k.id = ku.kelas_id WHERE k.dosen_id = ? AND (ku.judul LIKE ? OR ku.deskripsi LIKE ?)");
        mysqli_stmt_bind_param($stmt, "iss", $dosen_id, $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

        // Cari Mapel (yang diampu dosen ini)
        $stmt = mysqli_prepare($koneksi, "SELECT DISTINCT mp.id, mp.nama_mapel AS judul, mp.deskripsi, 'Mapel' AS tipe FROM kelas k JOIN mata_pelajaran mp ON mp.id = k.mapel_id WHERE k.dosen_id = ? AND (mp.nama_mapel LIKE ? OR mp.kode_mapel LIKE ?)");
        mysqli_stmt_bind_param($stmt, "iss", $dosen_id, $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

    // ==========================================
    // FITUR PENCARIAN UNTUK TARUNA
    // ==========================================
    } elseif ($role === 'taruna') {
        $q_taruna = mysqli_query($koneksi, "SELECT id, jurusan FROM taruna WHERE user_id = $user_id");
        $taruna = mysqli_fetch_assoc($q_taruna);
        $jurusan_taruna = $taruna['jurusan'] ?? 'Semua';
        
        $filter_jurusan = ($jurusan_taruna === 'Semua') ? "" : "AND (mp.jurusan = 'Semua' OR mp.jurusan = '$jurusan_taruna')";
        $ta = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT id FROM tahun_ajaran WHERE status = 'aktif' LIMIT 1"));
        $ta_id = $ta['id'] ?? 0;

        // Cari Mapel (yang tersedia untuk jurusan Taruna)
        $stmt = mysqli_prepare($koneksi, "SELECT mp.id, mp.nama_mapel AS judul, mp.deskripsi, 'Mapel' AS tipe, k.id AS kelas_id FROM mata_pelajaran mp JOIN kelas k ON k.mapel_id = mp.id WHERE k.tahun_ajaran_id = ? $filter_jurusan AND (mp.nama_mapel LIKE ? OR mp.kode_mapel LIKE ?)");
        mysqli_stmt_bind_param($stmt, "iss", $ta_id, $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

        // Cari Materi
        $stmt = mysqli_prepare($koneksi, "SELECT m.id, m.judul, m.deskripsi, 'Materi' AS tipe, k.id AS kelas_id FROM materi m JOIN kelas k ON k.id = m.kelas_id JOIN mata_pelajaran mp ON mp.id = k.mapel_id WHERE k.tahun_ajaran_id = ? $filter_jurusan AND (m.judul LIKE ? OR m.deskripsi LIKE ?)");
        mysqli_stmt_bind_param($stmt, "iss", $ta_id, $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

        // Cari Tugas
        $stmt = mysqli_prepare($koneksi, "SELECT t.id, t.judul, t.instruksi AS deskripsi, 'Tugas' AS tipe, k.id AS kelas_id FROM tugas t JOIN kelas k ON k.id = t.kelas_id JOIN mata_pelajaran mp ON mp.id = k.mapel_id WHERE k.tahun_ajaran_id = ? $filter_jurusan AND (t.judul LIKE ? OR t.instruksi LIKE ?)");
        mysqli_stmt_bind_param($stmt, "iss", $ta_id, $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($r = mysqli_fetch_assoc($res)) { $results[] = $r; }

        // Cari Kuis
        $stmt = mysqli_prepare($koneksi, "SELECT ku.id, ku.judul, ku.deskripsi, 'Asesmen' AS tipe, k.id AS kelas_id FROM kuis ku JOIN kelas k ON k.id = ku.kelas_id JOIN mata_pelajaran mp ON mp.id = k.mapel_id WHERE k.tahun_ajaran_id = ? $filter_jurusan AND (ku.judul LIKE ? OR ku.deskripsi LIKE ?)");
        mysqli_stmt_bind_param($stmt, "iss", $ta_id, $search_term, $search_term);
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
                                <p class="small text-muted flex-grow-1 mb-3" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                                    <?= e($r['deskripsi'] ?: 'Tidak ada keterangan.') ?>
                                </p>
                                <?php 
                                // Redirect berdasarkan tipe
                                $link = "#";
                                if ($r['tipe'] == 'Materi' || $r['tipe'] == 'Tugas' || $r['tipe'] == 'Asesmen') {
                                    $link = baseUrl() . "/" . $role . "/kelas.php?kelas_id=" . $r['kelas_id'];
                                } elseif ($r['tipe'] == 'Mapel') {
                                    // Jika mapel dan ada kelas_id, arahkan ke kelas. Jika tidak, arahkan ke halaman kelola mapel
                                    if (isset($r['kelas_id'])) {
                                        $link = baseUrl() . "/" . $role . "/kelas.php?kelas_id=" . $r['kelas_id'];
                                    } else {
                                        $link = baseUrl() . "/admin/mapel/edit.php?id=" . $r['id'];
                                    }
                                } elseif ($r['tipe'] == 'Dosen') {
                                    $link = baseUrl() . "/admin/dosen/edit.php?id=" . $r['id'];
                                } elseif ($r['tipe'] == 'Taruna') {
                                    $link = baseUrl() . "/admin/taruna/edit.php?id=" . $r['id'];
                                }
                                ?>
                                <a href="<?= $link ?>" class="btn-modern outline w-100 justify-content-center mt-auto">
                                    <i class="bi bi-box-arrow-in-right"></i> Buka
                                </a>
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