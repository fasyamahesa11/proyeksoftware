<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('taruna');

$user_id = $_SESSION['user_id'];
$stmt = mysqli_prepare($koneksi, "SELECT id FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna_id = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['id'];

// Ambil semua kuis beserta nilai taruna (jika sudah dikerjakan)
$sql = "SELECT k.*, mp.nama_mapel, p.nama_pertemuan, kj.skor, kj.waktu_selesai
        FROM kuis k
        JOIN mata_pelajaran mp ON mp.id = k.mapel_id
        JOIN pertemuan p ON p.id = k.pertemuan_id
        LEFT JOIN kuis_jawaban kj ON kj.kuis_id = k.id AND kj.taruna_id = $taruna_id
        ORDER BY k.created_at DESC";
$result = mysqli_query($koneksi, $sql);

$page_title = 'Kuis Saya'; $menu_active = 'kuis';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in">
                <h1>Kuis Saya</h1>
                <p>Daftar kuis yang tersedia dan riwayat nilai Anda.</p>
            </div>

            <div class="row g-3 animate-in animate-delay-1">
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while($k = mysqli_fetch_assoc($result)): 
                        $sudah_selesai = ($k['skor'] !== null);
                    ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card-modern h-100 d-flex flex-column <?= $sudah_selesai ? 'border-top border-4 border-success' : 'border-top border-4 border-warning' ?>" style="border-top-width: 4px !important;">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bg-primary"><?= e($k['nama_mapel']) ?></span>
                                    <small class="text-muted" style="font-size:0.75rem;"><?= e($k['nama_pertemuan']) ?></small>
                                </div>
                                <h5 class="fw-bold mb-2"><?= e($k['judul']) ?></h5>
                                <p class="small text-muted flex-grow-1"><?= e($k['deskripsi'] ?: 'Tidak ada deskripsi.') ?></p>
                                
                                <?php if ($sudah_selesai): ?>
                                    <div class="bg-success bg-opacity-10 text-success p-3 rounded mt-2 text-center">
                                        <div style="font-size:0.8rem;">Skor Anda:</div>
                                        <div style="font-size:1.8rem; font-weight:800; line-height:1;"><?= $k['skor'] ?><span style="font-size:1rem; font-weight:500;">/100</span></div>
                                        <small style="font-size:0.7rem;"><?= date('d M Y, H:i', strtotime($k['waktu_selesai'])) ?></small>
                                    </div>
                                <?php else: ?>
                                    <a href="<?= baseUrl() ?>/taruna/kerjakan_kuis.php?kuis_id=<?= $k['id'] ?>&mapel_id=<?= $k['mapel_id'] ?>" class="btn-modern primary w-100 mt-2 justify-content-center">
                                        <i class="bi bi-pencil-square"></i> Kerjakan Sekarang
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12"><div class="alert alert-info">Belum ada kuis yang tersedia.</div></div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>