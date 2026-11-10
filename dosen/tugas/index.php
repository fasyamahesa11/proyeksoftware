<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('dosen');

$user_id = $_SESSION['user_id'];

// Ambil ID Dosen dari user_id
$stmt_dosen = mysqli_prepare($koneksi, "SELECT id FROM dosen WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_dosen, "i", $user_id);
mysqli_stmt_execute($stmt_dosen);
$data_dosen = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_dosen));
$dosen_id = $data_dosen['id'] ?? 0;

// Ambil tugas dari kelas yang diajar dosen ini
$sql = "SELECT DISTINCT t.*, mp.nama_mapel, p.nama_pertemuan, 
               (SELECT COUNT(*) FROM pengumpulan_tugas pt WHERE pt.tugas_id = t.id) AS total_kumpul
        FROM tugas t
        JOIN kelas k ON k.id = t.kelas_id
        JOIN mata_pelajaran mp ON mp.id = k.mapel_id
        JOIN pertemuan p ON p.id = t.pertemuan_id
        WHERE k.dosen_id = ?
        ORDER BY t.deadline ASC";

$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "i", $dosen_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$page_title = 'Tugas Saya'; $menu_active = 'tugas';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* --- CSS KHUSUS KARTU TUGAS --- */
    
    .task-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        display: flex;
        flex-direction: column;
        height: 100%;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }
    .task-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 15px 30px -10px rgba(37, 99, 235, 0.15);
        border-color: #bfdbfe;
    }

    /* Bagian Header: Mapel & Deadline */
    .task-header {
        padding: 16px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        border-bottom: 1px solid #f1f5f9;
    }
    
    /* Badge Mapel */
    .badge-mapel {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #eff6ff;
        color: #1e40af;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 6px 12px;
        border-radius: 8px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 60%; /* Agar tidak menabrak deadline */
    }

    /* Badge Deadline */
    .badge-deadline {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 6px 12px;
        border-radius: 8px;
        flex-shrink: 0;
    }
    .badge-deadline.aktif {
        background: #fef2f2;
        color: #dc2626; /* Merah soft */
    }
    .badge-deadline.lewat {
        background: #f1f5f9;
        color: #475569; /* Abu-abu */
    }

    /* Bagian Body: Judul & Pertemuan */
    .task-body {
        padding: 20px;
        flex-grow: 1;
    }

    .task-title {
        font-size: 1.1rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 6px;
        line-height: 1.4;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .task-pertemuan {
        font-size: 0.8rem;
        color: #64748b;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 16px;
    }

    /* Kotak Statistik Pengumpulan */
    .stats-box {
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 12px;
        padding: 12px 16px;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .stats-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: #e0e7ff;
        color: #4338ca;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }
    .stats-info {
        line-height: 1.2;
    }
    .stats-count {
        font-size: 1.15rem;
        font-weight: 800;
        color: #0f172a;
        display: block;
    }
    .stats-label {
        font-size: 0.72rem;
        font-weight: 600;
        color: #64748b;
    }

    /* Bagian Footer: Tombol Aksi */
    .task-footer {
        padding: 0 20px 20px;
    }
    
    .btn-nilai {
        background: linear-gradient(135deg, #1e40af, #3b82f6);
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 12px;
        font-weight: 700;
        font-size: 0.88rem;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.2s;
        box-shadow: 0 4px 10px -2px rgba(59, 130, 246, 0.4);
        text-decoration: none;
    }
    .btn-nilai:hover {
        filter: brightness(1.1);
        color: #fff;
        box-shadow: 0 6px 14px -2px rgba(59, 130, 246, 0.5);
    }
</style>

<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in mb-4">
                <h1 class="fw-bold" style="font-size: 1.8rem; letter-spacing: -0.5px;">Daftar Tugas</h1>
                <p class="text-muted">Pantau tugas yang Anda berikan dan status pengumpulannya.</p>
            </div>

            <div class="row g-4 animate-in animate-delay-1">
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while($t = mysqli_fetch_assoc($result)): 
                        $is_terlambat = (date('Y-m-d H:i:s') > $t['deadline']);
                    ?>
                        <div class="col-md-6">
                            <div class="task-card">
                                
                                <!-- 1. Header: Mapel & Deadline -->
                                <div class="task-header">
                                    <span class="badge-mapel" title="<?= e($t['nama_mapel']) ?>">
                                        <i class="bi bi-book"></i> <?= e($t['nama_mapel']) ?>
                                    </span>
                                    <span class="badge-deadline <?= $is_terlambat ? 'lewat' : 'aktif' ?>">
                                        <i class="bi bi-clock-history"></i> <?= date('d M Y, H:i', strtotime($t['deadline'])) ?>
                                    </span>
                                </div>

                                <!-- 2. Body: Judul & Pertemuan & Statistik -->
                                <div class="task-body">
                                    <h5 class="task-title"><?= e($t['judul']) ?></h5>
                                    <div class="task-pertemuan">
                                        <i class="bi bi-collection"></i> <?= e($t['nama_pertemuan']) ?>
                                    </div>
                                    
                                    <!-- Kotak Statistik -->
                                    <div class="stats-box">
                                        <div class="stats-icon">
                                            <i class="bi bi-people-fill"></i>
                                        </div>
                                        <div class="stats-info">
                                            <span class="stats-count"><?= $t['total_kumpul'] ?></span>
                                            <span class="stats-label">Taruna sudah mengumpulkan</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- 3. Footer: Tombol Nilai -->
                                <div class="task-footer">
                                    <a href="<?= baseUrl() ?>/dosen/nilai_tugas.php?tugas_id=<?= $t['id'] ?>" class="btn-nilai">
                                        <i class="bi bi-pencil-square"></i> Beri Nilai & Lihat Jawaban
                                    </a>
                                </div>

                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info d-flex align-items-center gap-2">
                            <i class="bi bi-info-circle-fill fs-5"></i>
                            <div>Anda belum membuat tugas apapun.</div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>