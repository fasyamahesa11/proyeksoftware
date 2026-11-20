<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$pertemuan_id = isset($_GET['pertemuan_id']) ? (int)$_GET['pertemuan_id'] : (isset($_POST['pertemuan_id']) ? (int)$_POST['pertemuan_id'] : 0);
$mapel_id     = isset($_GET['mapel_id'])     ? (int)$_GET['mapel_id']     : (isset($_POST['mapel_id'])     ? (int)$_POST['mapel_id']     : 0);
$kelas_id     = isset($_GET['kelas_id'])     ? (int)$_GET['kelas_id']     : (isset($_POST['kelas_id'])     ? (int)$_POST['kelas_id']     : 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = trim($_POST['judul']);
    $deskripsi = trim($_POST['deskripsi']);
    
    $stmt = mysqli_prepare($koneksi, "INSERT INTO kuis (mapel_id, kelas_id, pertemuan_id, judul, deskripsi) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iiiss", $mapel_id, $kelas_id, $pertemuan_id, $judul, $deskripsi);
    mysqli_stmt_execute($stmt);
    $kuis_id = mysqli_insert_id($koneksi);

    // Simpan soal-soal
    if (isset($_POST['pertanyaan'])) {
        for ($i = 0; $i < count($_POST['pertanyaan']); $i++) {
            $p = $_POST['pertanyaan'][$i];
            $a = $_POST['pilihan_a'][$i];
            $b = $_POST['pilihan_b'][$i];
            $c = $_POST['pilihan_c'][$i];
            $d = $_POST['pilihan_d'][$i];
            $kunci = $_POST['jawaban_benar'][$i];

            if (!empty($p)) {
                $stmt_s = mysqli_prepare($koneksi, "INSERT INTO kuis_soal (kuis_id, pertanyaan, pilihan_a, pilihan_b, pilihan_c, pilihan_d, jawaban_benar) VALUES (?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt_s, "issssss", $kuis_id, $p, $a, $b, $c, $d, $kunci);
                mysqli_stmt_execute($stmt_s);
            }
        }
    }
    $_SESSION['success'] = "Kuis berhasil dibuat!";
    // Update flag ada_kuis pada pertemuan agar tab Kuis muncul di halaman Dosen
    mysqli_query($koneksi, "UPDATE pertemuan SET ada_kuis = 1 WHERE id = $pertemuan_id");
    header("Location: kelas.php?kelas_id=$kelas_id");
    exit;
}

$page_title = 'Buat Kuis'; $menu_active = 'dashboard';
$branding = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            <div class="card-modern animate-in">
                <h4 class="fw-bold mb-4">Buat Kuis Baru</h4>
                <form method="POST">
                    <input type="hidden" name="mapel_id" value="<?= $mapel_id ?>">
                    <input type="hidden" name="pertemuan_id" value="<?= $pertemuan_id ?>">
                    <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Judul Kuis</label>
                        <input type="text" name="judul" class="form-control" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold">Deskripsi Singkat</label>
                        <textarea name="deskripsi" class="form-control" rows="2"></textarea>
                    </div>

                    <hr>
                    <h5 class="fw-bold mb-3">Daftar Soal (Pilihan Ganda)</h5>
                    
                    <div id="soal-container">
                        <!-- Soal 1 -->
                        <div class="card p-3 mb-3 border">
                            <div class="mb-2">
                                <label class="fw-bold small">Pertanyaan</label>
                                <textarea name="pertanyaan[]" class="form-control" required></textarea>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-md-6"><input type="text" name="pilihan_a[]" class="form-control form-control-sm" placeholder="Pilihan A" required></div>
                                <div class="col-md-6"><input type="text" name="pilihan_b[]" class="form-control form-control-sm" placeholder="Pilihan B" required></div>
                                <div class="col-md-6"><input type="text" name="pilihan_c[]" class="form-control form-control-sm" placeholder="Pilihan C" required></div>
                                <div class="col-md-6"><input type="text" name="pilihan_d[]" class="form-control form-control-sm" placeholder="Pilihan D" required></div>
                            </div>
                            <div>
                                <label class="fw-bold small">Kunci Jawaban Benar</label>
                                <select name="jawaban_benar[]" class="form-select form-select-sm" style="width: 200px;" required>
                                    <option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <button type="button" class="btn btn-outline-primary btn-sm mb-4" onclick="tambahSoal()">+ Tambah Soal Lain</button>
                    <br>
                    <button type="submit" class="btn btn-primary fw-bold px-4">Simpan Kuis</button>
                    <a href="kelas.php?mapel_id=<?= $mapel_id ?>" class="btn btn-light">Batal</a>
                </form>
            </div>
        </main>
    </div>
</div>
<script>
function tambahSoal() {
    const container = document.getElementById('soal-container');
    const html = `
        <div class="card p-3 mb-3 border">
            <div class="mb-2">
                <label class="fw-bold small">Pertanyaan</label>
                <textarea name="pertanyaan[]" class="form-control" required></textarea>
            </div>
            <div class="row g-2 mb-2">
                <div class="col-md-6"><input type="text" name="pilihan_a[]" class="form-control form-control-sm" placeholder="Pilihan A" required></div>
                <div class="col-md-6"><input type="text" name="pilihan_b[]" class="form-control form-control-sm" placeholder="Pilihan B" required></div>
                <div class="col-md-6"><input type="text" name="pilihan_c[]" class="form-control form-control-sm" placeholder="Pilihan C" required></div>
                <div class="col-md-6"><input type="text" name="pilihan_d[]" class="form-control form-control-sm" placeholder="Pilihan D" required></div>
            </div>
            <div>
                <label class="fw-bold small">Kunci Jawaban Benar</label>
                <select name="jawaban_benar[]" class="form-select form-select-sm" style="width: 200px;" required>
                    <option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option>
                </select>
            </div>
        </div>`;
    container.insertAdjacentHTML('beforeend', html);
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>