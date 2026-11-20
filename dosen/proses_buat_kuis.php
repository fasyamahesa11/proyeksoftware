<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$mapel_id     = isset($_POST['mapel_id']) ? (int)$_POST['mapel_id'] : (isset($_GET['mapel_id']) ? (int)$_GET['mapel_id'] : 0);
$kelas_id     = isset($_POST['kelas_id']) ? (int)$_POST['kelas_id'] : (isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0);
$pertemuan_id = isset($_POST['pertemuan_id']) ? (int)$_POST['pertemuan_id'] : (isset($_GET['pertemuan_id']) ? (int)$_GET['pertemuan_id'] : 0);

$page_title = 'Buat Kuis'; $menu_active = 'kuis';
$branding = require __DIR__ . '/../config/branding.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($mapel_id === 0 || $kelas_id === 0 || $pertemuan_id === 0) {
        die("Error: Parameter Mapel, Kelas, atau Pertemuan ada yang tidak valid.");
    }

    $judul     = trim($_POST['judul']);
    $deskripsi = trim($_POST['deskripsi']);

    $stmt = mysqli_prepare($koneksi, "INSERT INTO kuis (mapel_id, kelas_id, pertemuan_id, judul, deskripsi) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iiiss", $mapel_id, $kelas_id, $pertemuan_id, $judul, $deskripsi);
    mysqli_stmt_execute($stmt);
    $kuis_id = mysqli_insert_id($koneksi);
    mysqli_stmt_close($stmt);

    if (isset($_POST['pertanyaan']) && is_array($_POST['pertanyaan'])) {
        $stmt_s = mysqli_prepare($koneksi, "INSERT INTO kuis_soal (kuis_id, pertanyaan, pilihan_a, pilihan_b, pilihan_c, pilihan_d, jawaban_benar) VALUES (?, ?, ?, ?, ?, ?, ?)");
        for ($i = 0; $i < count($_POST['pertanyaan']); $i++) {
            $p = trim($_POST['pertanyaan'][$i]);
            $a = trim($_POST['pilihan_a'][$i]);
            $b = trim($_POST['pilihan_b'][$i]);
            $c = trim($_POST['pilihan_c'][$i]);
            $d = trim($_POST['pilihan_d'][$i]);
            $kunci = $_POST['jawaban_benar'][$i];

            if (!empty($p)) {
                mysqli_stmt_bind_param($stmt_s, "issssss", $kuis_id, $p, $a, $b, $c, $d, $kunci);
                mysqli_stmt_execute($stmt_s);
            }
        }
        mysqli_stmt_close($stmt_s);
    }

    mysqli_query($koneksi, "UPDATE pertemuan SET ada_kuis = 1 WHERE id = $pertemuan_id");

    // FILTER DISTRIBUSI TARUNA BERDASARKAN JURUSAN MAPEL
    $q_m = mysqli_query($koneksi, "SELECT jurusan FROM mata_pelajaran WHERE id = $mapel_id LIMIT 1");
    $jurusan_mapel = mysqli_fetch_assoc($q_m)['jurusan'] ?? 'Semua';

    $pesan_notif = "Dosen membuka kuis: $judul. Silakan kerjakan!";
    $link_notif = "/taruna/kelas.php?kelas_id=$kelas_id";
    $judul_notif = "Kuis Baru";

    $sql_taruna = ($jurusan_mapel === 'Semua') 
        ? "SELECT user_id FROM taruna" 
        : "SELECT user_id FROM taruna WHERE jurusan = '$jurusan_mapel'";
    
    $q_taruna = mysqli_query($koneksi, $sql_taruna);
    $stmt_notif = mysqli_prepare($koneksi, "INSERT INTO notifikasi (user_id, judul, pesan, link, is_read) VALUES (?, ?, ?, ?, 0)");
    
    while($t = mysqli_fetch_assoc($q_taruna)) {
        mysqli_stmt_bind_param($stmt_notif, "isss", $t['user_id'], $judul_notif, $pesan_notif, $link_notif);
        mysqli_stmt_execute($stmt_notif);
    }
    mysqli_stmt_close($stmt_notif);

    $_SESSION['success'] = "Kuis berhasil dibuat dan didistribusikan ke Taruna jurusan $jurusan_mapel!";
    header("Location: kelas.php?kelas_id=$kelas_id");
    exit;
}

include __DIR__ . '/../includes/header.php';
// ... (BIARKAN KODE HTML KE BAWAH TETAP SAMA) ...
?>

<style>
    .question-block {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        border-left: 4px solid #0d6efd;
        position: relative;
    }
    .btn-remove-question {
        position: absolute;
        top: 1rem;
        right: 1rem;
    }
</style>

<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in mb-4">
                <h1 class="h3 fw-bold mb-1">Buat Kuis Baru</h1>
                <p class="text-muted mb-0">Isi detail kuis dan tambahkan soal pilihan ganda di bawah ini.</p>
            </div>

            <form method="POST" action="">
                <!-- Hidden inputs PENTING agar ID tidak hilang saat submit -->
                <input type="hidden" name="mapel_id" value="<?= $mapel_id ?>">
                <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
                <input type="hidden" name="pertemuan_id" value="<?= $pertemuan_id ?>">

                <!-- INFORMASI KUIS -->
                <div class="card card-modern border-0 shadow-sm mb-4 animate-in">
                    <div class="card-body p-4">
                        <h5 class="fw-bold text-primary mb-3"><i class="bi bi-info-circle me-2"></i>Informasi Kuis</h5>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Judul Kuis <span class="text-danger">*</span></label>
                            <input type="text" name="judul" class="form-control form-control-lg" required placeholder="Contoh: Kuis 1 - Dasar Keselamatan Penerbangan">
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-bold">Deskripsi Singkat</label>
                            <textarea name="deskripsi" class="form-control" rows="3" placeholder="Jelaskan petunjuk pengerjaan kuis..."></textarea>
                        </div>
                    </div>
                </div>

                <!-- DAFTAR SOAL -->
                <div class="card card-modern border-0 shadow-sm mb-4 animate-in animate-delay-1">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
                            <h5 class="fw-bold text-primary mb-0"><i class="bi bi-list-check me-2"></i>Daftar Soal (Pilihan Ganda)</h5>
                            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill fw-bold" id="btn-tambah-soal">
                                <i class="bi bi-plus-lg me-1"></i> Tambah Soal
                            </button>
                        </div>

                        <div id="wadah-soal">
                            <!-- Soal Pertama (Default) -->
                            <div class="question-block">
                                <h6 class="fw-bold mb-3">Soal 1</h6>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold">Pertanyaan</label>
                                    <textarea name="pertanyaan[]" class="form-control" rows="2" required placeholder="Tulis pertanyaan di sini..."></textarea>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="input-group">
                                            <span class="input-group-text fw-bold bg-white">A</span>
                                            <input type="text" name="pilihan_a[]" class="form-control" required placeholder="Pilihan A">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="input-group">
                                            <span class="input-group-text fw-bold bg-white">B</span>
                                            <input type="text" name="pilihan_b[]" class="form-control" required placeholder="Pilihan B">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="input-group">
                                            <span class="input-group-text fw-bold bg-white">C</span>
                                            <input type="text" name="pilihan_c[]" class="form-control" required placeholder="Pilihan C">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="input-group">
                                            <span class="input-group-text fw-bold bg-white">D</span>
                                            <input type="text" name="pilihan_d[]" class="form-control" required placeholder="Pilihan D">
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-3 col-md-4">
                                    <label class="form-label small fw-bold text-success">Kunci Jawaban</label>
                                    <select name="jawaban_benar[]" class="form-select border-success fw-bold text-success" required>
                                        <option value="A">A</option>
                                        <option value="B">B</option>
                                        <option value="C">C</option>
                                        <option value="D">D</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="card-footer bg-white p-4 text-end border-top">
                        <a href="kelas.php?kelas_id=<?= $kelas_id ?>" class="btn btn-light border fw-bold px-4 me-2">Batal</a>
                        <button type="submit" class="btn btn-primary fw-bold px-4">
                            <i class="bi bi-save me-1"></i> Simpan Kuis & Soal
                        </button>
                    </div>
                </div>

            </form>
        </main>
    </div>
</div>

<!-- SCRIPT UNTUK MENAMBAH SOAL DINAMIS -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const wadahSoal = document.getElementById('wadah-soal');
    const btnTambah = document.getElementById('btn-tambah-soal');
    let nomorSoal = 1;

    btnTambah.addEventListener('click', function() {
        nomorSoal++;
        const htmlSoalBaru = `
            <div class="question-block animate-in">
                <button type="button" class="btn btn-sm btn-outline-danger btn-remove-question" onclick="this.closest('.question-block').remove()">
                    <i class="bi bi-trash"></i> Hapus
                </button>
                <h6 class="fw-bold mb-3">Soal ${nomorSoal}</h6>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Pertanyaan</label>
                    <textarea name="pertanyaan[]" class="form-control" rows="2" required placeholder="Tulis pertanyaan di sini..."></textarea>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text fw-bold bg-white">A</span>
                            <input type="text" name="pilihan_a[]" class="form-control" required placeholder="Pilihan A">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text fw-bold bg-white">B</span>
                            <input type="text" name="pilihan_b[]" class="form-control" required placeholder="Pilihan B">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text fw-bold bg-white">C</span>
                            <input type="text" name="pilihan_c[]" class="form-control" required placeholder="Pilihan C">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text fw-bold bg-white">D</span>
                            <input type="text" name="pilihan_d[]" class="form-control" required placeholder="Pilihan D">
                        </div>
                    </div>
                </div>
                <div class="mt-3 col-md-4">
                    <label class="form-label small fw-bold text-success">Kunci Jawaban</label>
                    <select name="jawaban_benar[]" class="form-select border-success fw-bold text-success" required>
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="C">C</option>
                        <option value="D">D</option>
                    </select>
                </div>
            </div>
        `;
        wadahSoal.insertAdjacentHTML('beforeend', htmlSoalBaru);
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>