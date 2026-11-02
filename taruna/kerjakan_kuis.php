<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

$kuis_id = (int)$_GET['kuis_id'];
$mapel_id = (int)$_GET['mapel_id'];
$user_id = $_SESSION['user_id'];

// Ambil taruna_id
$stmt = mysqli_prepare($koneksi, "SELECT id FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna_id = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['id'];

// Cek apakah sudah pernah mengerjakan
$cek = mysqli_query($koneksi, "SELECT skor FROM kuis_jawaban WHERE kuis_id = $kuis_id AND taruna_id = $taruna_id");
if (mysqli_num_rows($cek) > 0) {
    $_SESSION['error'] = "Anda sudah mengerjakan kuis ini.";
    header("Location: kelas.php?mapel_id=$mapel_id"); exit;
}

// Ambil info kuis
$q_kuis = mysqli_query($koneksi, "SELECT judul FROM kuis WHERE id = $kuis_id");
$kuis = mysqli_fetch_assoc($q_kuis);

// Ambil soal
$q_soal = mysqli_query($koneksi, "SELECT * FROM kuis_soal WHERE kuis_id = $kuis_id");

$page_title = 'Kerjakan Kuis'; $menu_active = 'dashboard';
$branding = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            <div class="card-modern animate-in">
                <h3 class="fw-bold mb-4"><?= e($kuis['judul']) ?></h3>
                <div class="alert alert-info small"><i class="bi bi-info-circle"></i> Pilih jawaban yang paling benar. Anda hanya bisa mengerjakan kuis ini satu kali.</div>
                
                <form action="proses_kuis.php" method="POST">
                    <input type="hidden" name="kuis_id" value="<?= $kuis_id ?>">
                    <input type="hidden" name="mapel_id" value="<?= $mapel_id ?>">
                    
                    <?php $no = 1; while ($s = mysqli_fetch_assoc($q_soal)): ?>
                        <div class="mb-4 p-3 bg-light rounded border">
                            <div class="fw-bold mb-3"><?= $no++ ?>. <?= nl2br(e($s['pertanyaan'])) ?></div>
                            
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="jawaban[<?= $s['id'] ?>]" value="A" id="soal<?= $s['id'] ?>A" required>
                                <label class="form-check-label" for="soal<?= $s['id'] ?>A">A. <?= e($s['pilihan_a']) ?></label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="jawaban[<?= $s['id'] ?>]" value="B" id="soal<?= $s['id'] ?>B">
                                <label class="form-check-label" for="soal<?= $s['id'] ?>B">B. <?= e($s['pilihan_b']) ?></label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="jawaban[<?= $s['id'] ?>]" value="C" id="soal<?= $s['id'] ?>C">
                                <label class="form-check-label" for="soal<?= $s['id'] ?>C">C. <?= e($s['pilihan_c']) ?></label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="jawaban[<?= $s['id'] ?>]" value="D" id="soal<?= $s['id'] ?>D">
                                <label class="form-check-label" for="soal<?= $s['id'] ?>D">D. <?= e($s['pilihan_d']) ?></label>
                            </div>
                        </div>
                    <?php endwhile; ?>
                    
                    <button type="submit" class="btn-modern primary" onclick="return confirm('Kirim jawaban? Anda tidak bisa mengulang kuis ini.')">
                        <i class="bi bi-send-fill"></i> Kirim Jawaban
                    </button>
                    <a href="kelas.php?mapel_id=<?= $mapel_id ?>" class="btn-modern ghost">Batal</a>
                </form>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>