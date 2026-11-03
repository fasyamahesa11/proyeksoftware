<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

$user_id = $_SESSION['user_id'];

// 1. Ambil data taruna
$stmt = mysqli_prepare($koneksi, "SELECT t.nit, t.angkatan, t.jurusan FROM taruna t WHERE t.user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$data_taruna = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// 2. Cek apakah sedang melihat detail Dosen
$dosen_id = isset($_GET['dosen_id']) ? (int)$_GET['dosen_id'] : 0;

// Ambil dosen yang aktif di tahun ajaran ini
$sql_dosen = "
    SELECT d.id AS dosen_id, u.nama_lengkap, u.foto_profil, d.nip, d.jabatan,
           COUNT(k.id) AS total_kelas
    FROM dosen d
    JOIN users u ON u.id = d.user_id
    LEFT JOIN kelas k ON k.dosen_id = d.id
    LEFT JOIN tahun_ajaran ta ON ta.id = k.tahun_ajaran_id AND ta.status = 'aktif'
    WHERE u.status = 'aktif'
    GROUP BY d.id
    ORDER BY u.nama_lengkap ASC
";
$list_dosen = mysqli_query($koneksi, $sql_dosen);

$detail_dosen = null;
$list_kelas   = null;

if ($dosen_id > 0) {
    $stmt = mysqli_prepare($koneksi,
        "SELECT d.id, u.nama_lengkap, u.foto_profil, d.nip, d.jabatan
         FROM dosen d JOIN users u ON u.id = d.user_id
         WHERE d.id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $dosen_id);
    mysqli_stmt_execute($stmt);
    $detail_dosen = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($detail_dosen) {
        // Ambil KELAS (bukan mapel) di tahun ajaran aktif
        $stmt = mysqli_prepare($koneksi,
            "SELECT k.id AS kelas_id, k.kode_kelas, mp.nama_mapel, mp.deskripsi
             FROM kelas k
             JOIN mata_pelajaran mp ON mp.id = k.mapel_id
             JOIN tahun_ajaran ta ON ta.id = k.tahun_ajaran_id
             WHERE k.dosen_id = ? AND ta.status = 'aktif'
             ORDER BY mp.nama_mapel ASC");
        mysqli_stmt_bind_param($stmt, "i", $dosen_id);
        mysqli_stmt_execute($stmt);
        $list_kelas = mysqli_stmt_get_result($stmt);
    }
}

$page_title  = $detail_dosen ? 'Kelas ' . $detail_dosen['nama_lengkap'] : 'Dashboard';
$menu_active = 'dashboard';
$branding    = require __DIR__ . '/../config/branding.php';

include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">

        <?php if ($detail_dosen): ?>
            <!-- MODE DETAIL DOSEN -->
            <div class="page-header animate-in mb-4">
                <div class="breadcrumb-modern mb-2">
                    <a href="dashboard.php">Beranda</a> / <a href="dashboard.php">Daftar Dosen</a> / <span><?= e($detail_dosen['nama_lengkap']) ?></span>
                </div>
            </div>

            <div class="card-modern mb-4 animate-in animate-delay-1" style="padding: 32px;">
                <div class="d-flex align-items-center gap-4">
                    <?php if (!empty($detail_dosen['foto_profil']) && file_exists(__DIR__ . '/../uploads/profil/' . $detail_dosen['foto_profil'])): ?>
                        <img src="<?= baseUrl() ?>/uploads/profil/<?= e($detail_dosen['foto_profil']) ?>" class="rounded-3" style="width:96px; height:96px; object-fit:cover;">
                    <?php else: ?>
                        <div style="width:96px; height:96px; border-radius:24px; background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff; display:flex; align-items:center; justify-content:center; font-size:2.4rem; font-weight:800;">
                            <?= strtoupper(substr($detail_dosen['nama_lengkap'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    <div class="flex-grow-1">
                        <h2 class="fw-bold mb-1"><?= e($detail_dosen['nama_lengkap']) ?></h2>
                        <span class="badge bg-primary mb-2">Dosen Pengampu</span>
                        <div class="d-flex gap-3 text-muted small">
                            <span><i class="bi bi-card-text"></i> NIP: <?= e($detail_dosen['nip'] ?: '-') ?></span>
                            <span><i class="bi bi-briefcase"></i> <?= e($detail_dosen['jabatan'] ?: '-') ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <h5 class="fw-bold mb-3">Mata Pelajaran (Tahun Ajaran Aktif)</h5>
            <?php if ($list_kelas && mysqli_num_rows($list_kelas) > 0): ?>
                <div class="row g-4">
                    <?php while ($k = mysqli_fetch_assoc($list_kelas)): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card-modern h-100 d-flex flex-column" style="border-top: 4px solid <?= explode(' ', getMapelColor($k['kelas_id']))[1] ?>;">
                                <span class="badge mb-2 align-self-start" style="background: <?= explode(' ', getMapelColor($k['kelas_id']))[1] ?>;"><?= e($k['kode_kelas']) ?></span>
                                <h5 class="fw-bold mb-2"><?= e($k['nama_mapel']) ?></h5>
                                <p class="small text-muted mb-4 flex-grow-1"><?= e($k['deskripsi'] ?: '-') ?></p>
                                <a href="kelas.php?kelas_id=<?= $k['kelas_id'] ?>" class="btn btn-primary w-100 fw-bold mt-auto py-2" style="font-size: 0.9rem;">
                                    Masuk Ruang Kelas <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-warning">Dosen ini belum memiliki kelas di tahun ajaran aktif.</div>
            <?php endif; ?>

        <?php else: ?>
            <!-- MODE DAFTAR DOSEN -->
            <div class="page-header animate-in mb-4">
                <h1 class="mb-1">Selamat Datang, <?= e($_SESSION['nama_lengkap']) ?> 👋</h1>
                <p class="text-muted">NIT: <?= e($data_taruna['nit'] ?? '-') ?> • Jurusan: <?= e($data_taruna['jurusan'] ?? '-') ?></p>
            </div>

            <div class="row g-4">
                <?php while ($d = mysqli_fetch_assoc($list_dosen)): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card-modern h-100 d-flex flex-column">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <?php if (!empty($d['foto_profil']) && file_exists(__DIR__ . '/../uploads/profil/' . $d['foto_profil'])): ?>
                                    <img src="<?= baseUrl() ?>/uploads/profil/<?= e($d['foto_profil']) ?>" class="rounded-circle" style="width:56px;height:56px;object-fit:cover;">
                                <?php else: ?>
                                    <div style="width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--primary-light));color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.4rem;font-weight:800;">
                                        <?= strtoupper(substr($d['nama_lengkap'], 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <h5 class="fw-bold mb-0"><?= e($d['nama_lengkap']) ?></h5>
                                    <small class="text-muted"><?= e($d['jabatan']) ?></small>
                                </div>
                            </div>
                            <div class="mb-3 text-muted small">NIP: <?= e($d['nip']) ?></div>
                            <a href="dashboard.php?dosen_id=<?= $d['dosen_id'] ?>" class="btn btn-outline-primary w-100 fw-bold mt-auto">
                                Lihat Kelas (<?= $d['total_kelas'] ?>)
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>

        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>