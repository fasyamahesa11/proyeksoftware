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

// Ambil materi berdasarkan kelas yang diajar oleh dosen ini
$sql = "SELECT DISTINCT m.*, mp.nama_mapel, p.nama_pertemuan
        FROM materi m
        JOIN kelas k ON k.id = m.kelas_id
        JOIN mata_pelajaran mp ON mp.id = k.mapel_id
        JOIN pertemuan p ON p.id = m.pertemuan_id
        WHERE k.dosen_id = ?
        ORDER BY m.created_at DESC";

$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "i", $dosen_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$page_title = 'Materi Saya'; $menu_active = 'materi';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* --- CSS KHUSUS KARTU MATERI --- */
    
    .material-card {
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
    .material-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 15px 30px -10px rgba(37, 99, 235, 0.15);
        border-color: #bfdbfe;
    }

    /* Bagian Header (Mapel & Tanggal) */
    .material-header {
        padding: 16px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        border-bottom: 1px solid #f1f5f9;
    }
    
    /* Badge Mapel Anti-Meluber */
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
        
        /* Kunci agar teks panjang tidak merusak layout */
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }

    .material-date {
        font-size: 0.75rem;
        color: #64748b;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 4px;
        flex-shrink: 0; /* Tanggal tidak boleh mengecil */
    }

    /* Bagian Body (Judul, Ikon, Deskripsi) */
    .material-body {
        padding: 20px;
        flex-grow: 1;
        display: flex;
        gap: 16px;
    }

    /* Ikon Dokumen */
    .file-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: #fef2f2;
        color: #dc2626; /* Warna merah soft untuk dokumen/PDF */
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        flex-shrink: 0;
    }

    .material-title {
        font-size: 1.05rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 4px;
        line-height: 1.4;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .material-pertemuan {
        font-size: 0.8rem;
        color: #64748b;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 4px;
        margin-bottom: 12px;
    }

    .material-desc {
        font-size: 0.85rem;
        color: #64748b;
        line-height: 1.5;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        margin-bottom: 0;
    }

    /* Bagian Footer (Tombol) */
    .material-footer {
        padding: 0 20px 20px;
        display: flex;
        gap: 10px;
    }
    
    .btn-lihat {
        flex: 1;
        background: #fff;
        border: 1.5px solid #cbd5e1;
        color: #334155;
        border-radius: 10px;
        padding: 10px;
        font-weight: 700;
        font-size: 0.85rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all 0.2s;
        text-decoration: none;
    }
    .btn-lihat:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .btn-ke-kelas {
        flex: 1;
        background: linear-gradient(135deg, #1e40af, #3b82f6);
        border: none;
        color: #fff;
        border-radius: 10px;
        padding: 10px;
        font-weight: 700;
        font-size: 0.85rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all 0.2s;
        box-shadow: 0 4px 10px -2px rgba(59, 130, 246, 0.4);
        text-decoration: none;
    }
    .btn-ke-kelas:hover {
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
                <h1 class="fw-bold" style="font-size: 1.8rem; letter-spacing: -0.5px;">Materi Pembelajaran</h1>
                <p class="text-muted">Rekap seluruh materi yang Anda unggah di semua kelas.</p>
            </div>

            <div class="row g-4 animate-in animate-delay-1">
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while($m = mysqli_fetch_assoc($result)): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="material-card">
                                
                                <!-- 1. Header: Mapel & Tanggal -->
                                <div class="material-header">
                                    <span class="badge-mapel" title="<?= e($m['nama_mapel']) ?>">
                                        <i class="bi bi-book"></i> <?= e($m['nama_mapel']) ?>
                                    </span>
                                    <span class="material-date">
                                        <i class="bi bi-calendar3"></i> <?= date('d M Y', strtotime($m['created_at'])) ?>
                                    </span>
                                </div>

                                <!-- 2. Body: Ikon, Judul, Deskripsi -->
                                <div class="material-body">
                                    <div class="file-icon">
                                        <i class="bi bi-file-earmark-text-fill"></i>
                                    </div>
                                    <div style="min-width: 0;">
                                        <h5 class="material-title"><?= e($m['judul']) ?></h5>
                                        <div class="material-pertemuan">
                                            <i class="bi bi-collection"></i> <?= e($m['nama_pertemuan']) ?>
                                        </div>
                                        <p class="material-desc"><?= e($m['deskripsi'] ?: 'Tidak ada deskripsi untuk materi ini.') ?></p>
                                    </div>
                                </div>

                                <!-- 3. Footer: Tombol Aksi -->
                                <div class="material-footer">
                                    <a href="<?= baseUrl() ?>/uploads/materi/<?= e($m['file_path']) ?>" target="_blank" class="btn-lihat">
                                        <i class="bi bi-eye"></i> Lihat
                                    </a>
                                    <a href="<?= baseUrl() ?>/dosen/kelas.php?kelas_id=<?= $m['kelas_id'] ?>&mapel_id=<?= $m['mapel_id'] ?>#pertemuan-<?= $m['pertemuan_id'] ?>" class="btn-ke-kelas">
                                        <i class="bi bi-box-arrow-in-right"></i> Ke Kelas
                                    </a>
                                </div>

                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info d-flex align-items-center gap-2">
                            <i class="bi bi-info-circle-fill fs-5"></i>
                            <div>Anda belum mengunggah materi apapun.</div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>