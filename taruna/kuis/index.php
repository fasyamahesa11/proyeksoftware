<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('taruna');

$user_id = $_SESSION['user_id'];

// 1. Ambil data Taruna (ID dan Jurusan)
$stmt_taruna = mysqli_prepare($koneksi, "SELECT id, jurusan FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_taruna, "i", $user_id);
mysqli_stmt_execute($stmt_taruna);
$data_taruna = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_taruna));
$taruna_id      = (int)($data_taruna['id'] ?? 0);
$jurusan_taruna = $data_taruna['jurusan'] ?? 'AVSEC';

// 2. Query Kuis dengan Filter Jurusan + JOIN skor taruna
$sql = "SELECT k.*, mp.nama_mapel, p.nama_pertemuan,
               kj.skor, kj.waktu_selesai
        FROM kuis k
        JOIN mata_pelajaran mp ON mp.id = k.mapel_id
        JOIN pertemuan p ON p.id = k.pertemuan_id
        JOIN kelas kl ON kl.id = k.kelas_id
        JOIN tahun_ajaran ta ON ta.id = kl.tahun_ajaran_id
        LEFT JOIN kuis_jawaban kj ON kj.kuis_id = k.id AND kj.taruna_id = ?
        WHERE ta.status = 'aktif'
          AND (mp.jurusan = 'Semua' OR mp.jurusan = ?)
        ORDER BY k.created_at DESC";

// 3. Eksekusi dengan Prepared Statement
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "is", $taruna_id, $jurusan_taruna);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$page_title = 'Kuis Saya'; $menu_active = 'kuis';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* --- CSS KHUSUS UNTUK KARTU KUIS --- */
    
    .quiz-card-wrapper {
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
    .quiz-card-wrapper:hover {
        transform: translateY(-4px);
        box-shadow: 0 15px 30px -10px rgba(37, 99, 235, 0.15);
        border-color: #bfdbfe;
    }

    /* Bagian Atas Card */
    .quiz-card-header {
        padding: 20px 20px 0;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    
    /* Badge Mapel yang di-clamp (dipotong) */
    .quiz-badge-mapel {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #eff6ff;
        color: #1e40af;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 6px 12px;
        border-radius: 8px;
        max-width: max-content;
        /* Mencegah text panjang meluber */
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }

    .quiz-pertemuan {
        font-size: 0.75rem;
        color: #64748b;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    /* Bagian Body Card */
    .quiz-card-body {
        padding: 16px 20px;
        flex-grow: 1;
    }
    
    .quiz-title {
        font-size: 1.1rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 8px;
        line-height: 1.4;
    }

    .quiz-desc {
        font-size: 0.85rem;
        color: #64748b;
        line-height: 1.5;
        display: -webkit-box;
        -webkit-line-clamp: 2; /* Maksimal 2 baris */
        -webkit-box-orient: vertical;
        overflow: hidden;
        margin-bottom: 0;
    }

    /* Bagian Footer Card (Tombol / Skor) */
    .quiz-card-footer {
        padding: 0 20px 20px;
    }

    /* Desain Tombol Kerjakan */
    .btn-kerjakan {
        background: linear-gradient(135deg, #1e40af, #3b82f6);
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 12px;
        font-weight: 700;
        font-size: 0.9rem;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.2s;
        box-shadow: 0 4px 12px -4px rgba(59, 130, 246, 0.5);
        text-decoration: none;
    }
    .btn-kerjakan:hover {
        filter: brightness(1.1);
        color: #fff;
        box-shadow: 0 6px 16px -4px rgba(59, 130, 246, 0.6);
    }

    /* Desain Box Skor Selesai */
    .score-box {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 12px;
        padding: 12px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .score-label {
        font-size: 0.75rem;
        color: #166534;
        font-weight: 600;
        margin-bottom: 2px;
    }
    .score-date {
        font-size: 0.65rem;
        color: #15803d;
        opacity: 0.8;
    }
    .score-value {
        font-size: 1.6rem;
        font-weight: 800;
        color: #16a34a;
        line-height: 1;
    }
    .score-value span {
        font-size: 0.85rem;
        font-weight: 600;
        color: #15803d;
    }

    /* Indikator Status di Pojok Kanan Atas */
    .status-indicator {
        position: absolute;
        top: 20px;
        right: 20px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
    }
    .status-indicator.pending { background: #f59e0b; box-shadow: 0 0 0 4px #fef3c7; }
    .status-indicator.done { background: #10b981; box-shadow: 0 0 0 4px #d1fae5; }
</style>

<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in mb-4">
                <h1 class="fw-bold" style="font-size: 1.8rem; letter-spacing: -0.5px;">Kuis Saya</h1>
                <p class="text-muted">Daftar kuis yang tersedia dan riwayat nilai Anda.</p>
            </div>

            <div class="row g-4 animate-in animate-delay-1">
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while($k = mysqli_fetch_assoc($result)): 
                        // Cek dengan !== null agar skor 0 tetap dianggap "selesai"
                        $sudah_selesai = (isset($k['skor']) && $k['skor'] !== null);
                    ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="quiz-card-wrapper">
                                <!-- Indikator Status (Titik Warna) -->
                                <div class="status-indicator <?= $sudah_selesai ? 'done' : 'pending' ?>" title="<?= $sudah_selesai ? 'Selesai' : 'Belum Dikerjakan' ?>"></div>

                                <!-- Header: Mapel & Pertemuan -->
                                <div class="quiz-card-header">
                                    <span class="quiz-badge-mapel" title="<?= e($k['nama_mapel']) ?>">
                                        <i class="bi bi-book"></i> <?= e($k['nama_mapel']) ?>
                                    </span>
                                    <span class="quiz-pertemuan">
                                        <i class="bi bi-calendar-event"></i> <?= e($k['nama_pertemuan']) ?>
                                    </span>
                                </div>

                                <!-- Body: Judul & Deskripsi -->
                                <div class="quiz-card-body">
                                    <h5 class="quiz-title"><?= e($k['judul']) ?></h5>
                                    <p class="quiz-desc"><?= e($k['deskripsi'] ?: 'Tidak ada deskripsi.') ?></p>
                                </div>
                                
                                <!-- Footer: Aksi / Skor -->
                                <div class="quiz-card-footer">
                                    <?php if ($sudah_selesai): ?>
                                        <div class="score-box">
                                            <div>
                                                <div class="score-label">Skor Akhir</div>
                                                <div class="score-date"><?= date('d M Y', strtotime($k['waktu_selesai'])) ?></div>
                                            </div>
                                            <div class="score-value"><?= $k['skor'] ?><span>/100</span></div>
                                        </div>
                                    <?php else: ?>
                                        <a href="<?= baseUrl() ?>/taruna/kerjakan_kuis.php?kuis_id=<?= $k['id'] ?>&kelas_id=<?= $k['kelas_id'] ?>" class="btn-kerjakan">
                                            <i class="bi bi-pencil-square"></i> Kerjakan Sekarang
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info d-flex align-items-center gap-2">
                            <i class="bi bi-info-circle-fill fs-5"></i>
                            <div>Belum ada kuis yang tersedia saat ini.</div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>