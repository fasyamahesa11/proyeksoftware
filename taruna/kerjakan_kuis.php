<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

$kuis_id  = (int)($_GET['kuis_id'] ?? 0);
$kelas_id = (int)($_GET['kelas_id'] ?? 0);
$user_id  = (int)$_SESSION['user_id'];

// Ambil info kuis & mapel
$q_kuis = mysqli_query($koneksi, "SELECT k.*, mp.nama_mapel FROM kuis k LEFT JOIN mata_pelajaran mp ON mp.id = k.mapel_id WHERE k.id = $kuis_id LIMIT 1");
$kuis = mysqli_fetch_assoc($q_kuis);

if (!$kuis) {
    $_SESSION['error'] = "Kuis tidak ditemukan.";
    header("Location: dashboard.php");
    exit;
}

if ($kelas_id <= 0) {
    $kelas_id = (int)$kuis['kelas_id'];
}
$mapel_id = (int)$kuis['mapel_id'];

// Ambil taruna_id
$stmt = mysqli_prepare($koneksi, "SELECT id FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$taruna_id = (int)($taruna_row['id'] ?? 0);
mysqli_stmt_close($stmt);

// Cek apakah sudah pernah mengerjakan
$cek = mysqli_query($koneksi, "SELECT skor FROM kuis_jawaban WHERE kuis_id = $kuis_id AND taruna_id = $taruna_id");
if ($cek && mysqli_num_rows($cek) > 0) {
    $_SESSION['error'] = "Anda sudah mengerjakan kuis ini.";
    header("Location: kelas.php?kelas_id=$kelas_id");
    exit;
}

// Validasi jadwal buka & tutup global
$now_ts = time();
$now_dt = date('Y-m-d H:i:s', $now_ts);
$waktu_buka  = $kuis['waktu_buka'] ?? null;
$waktu_tutup = $kuis['waktu_tutup'] ?? null;

if (!empty($waktu_buka) && $now_dt < $waktu_buka) {
    $_SESSION['error'] = "Kuis belum dibuka. Kuis baru dapat dikerjakan pada " . date('d M Y, H:i', strtotime($waktu_buka)) . " WIB.";
    header("Location: kelas.php?kelas_id=$kelas_id");
    exit;
}

if (!empty($waktu_tutup) && $now_dt > $waktu_tutup) {
    $_SESSION['error'] = "Waktu pengerjaan kuis sudah ditutup pada " . date('d M Y, H:i', strtotime($waktu_tutup)) . " WIB.";
    header("Location: kelas.php?kelas_id=$kelas_id");
    exit;
}

// Hitung sisa waktu langsung dari waktu_tutup server (F5/refresh tetap akurat, tidak reset)
$has_timer  = !empty($waktu_tutup);
$sisa_detik = $has_timer ? max(0, strtotime($waktu_tutup) - $now_ts) : 0;

// Ambil soal
$q_soal = mysqli_query($koneksi, "SELECT * FROM kuis_soal WHERE kuis_id = $kuis_id");

$page_title = 'Kerjakan Kuis';
$menu_active = 'dashboard';
$branding = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>

<style>
    .quiz-timer-sticky {
        position: sticky;
        top: 76px;
        z-index: 1020;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 10px 18px;
        border-radius: 12px;
        font-weight: 700;
        box-shadow: 0 8px 20px -6px rgba(0, 0, 0, 0.15);
        transition: background-color 0.3s ease, color 0.3s ease;
    }
</style>

<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">

            <!-- TIMER STICKY DI POJOK KANAN ATAS -->
            <div class="d-flex justify-content-end mb-3" style="position: sticky; top: 76px; z-index: 1020; pointer-events: none;">
                <?php if ($has_timer): ?>
                    <div id="quizTimerBox" class="quiz-timer-sticky <?= $sisa_detik < 300 ? 'bg-danger text-white' : 'bg-primary text-white' ?>" style="pointer-events: auto;">
                        <i class="bi bi-alarm-fill fs-5"></i>
                        <div>
                            <div style="font-size: 0.7rem; opacity: 0.9; line-height: 1;">SISA WAKTU</div>
                            <div id="quizCountdown" class="fs-5" style="line-height: 1.2; font-variant-numeric: tabular-nums;">--:--:--</div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="quiz-timer-sticky bg-light text-dark border" style="pointer-events: auto;">
                        <i class="bi bi-infinity text-primary fs-5"></i>
                        <span class="small">Tanpa Batas Waktu</span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card-modern animate-in">
                <h3 class="fw-bold mb-2"><?= e($kuis['judul']) ?></h3>
                <?php if (!empty($kuis['deskripsi'])): ?>
                    <p class="text-muted small mb-3"><?= e($kuis['deskripsi']) ?></p>
                <?php endif; ?>
                <div class="alert alert-info small">
                    <i class="bi bi-info-circle me-1"></i> Pilih jawaban yang paling benar. Anda hanya bisa mengerjakan kuis ini satu kali.
                    <?php if ($has_timer): ?>
                        Batas akhir: <strong><?= e(date('d M Y, H:i', strtotime($waktu_tutup))) ?> WIB</strong> (jawaban akan terkirim otomatis saat waktu habis).
                    <?php endif; ?>
                </div>

                <form id="formKuis" action="proses_kuis.php" method="POST">
                    <input type="hidden" name="kuis_id" value="<?= $kuis_id ?>">
                    <input type="hidden" name="mapel_id" value="<?= $mapel_id ?>">
                    <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
                    <input type="hidden" name="sisa_waktu" id="inputSisaWaktu" value="<?= $sisa_detik ?>">

                    <?php $no = 1; while ($s = mysqli_fetch_assoc($q_soal)): ?>
                        <div class="mb-4 p-3 bg-light rounded border">
                            <div class="fw-bold mb-3"><?= $no++ ?>. <?= nl2br(e($s['pertanyaan'])) ?></div>

                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="jawaban[<?= $s['id'] ?>]" value="A" id="soal<?= $s['id'] ?>A">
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

                    <button type="submit" id="btnKirimKuis" class="btn-modern primary" onclick="return confirm('Kirim jawaban? Anda tidak bisa mengulang kuis ini.')">
                        <i class="bi bi-send-fill"></i> Kirim Jawaban
                    </button>
                    <a href="kelas.php?kelas_id=<?= $kelas_id ?>" class="btn-modern ghost">Batal</a>
                </form>
            </div>
        </main>
    </div>
</div>

<?php if ($has_timer): ?>
<script>
(function() {
    let sisaDetik = <?= (int)$sisa_detik ?>;
    const displayEl = document.getElementById('quizCountdown');
    const boxEl     = document.getElementById('quizTimerBox');
    const inputEl   = document.getElementById('inputSisaWaktu');
    const formEl    = document.getElementById('formKuis');
    let sudahSubmit = false;

    function formatWaktu(detik) {
        const d = Math.max(0, detik);
        const jam = Math.floor(d / 3600);
        const mnt = Math.floor((d % 3600) / 60);
        const dtk = d % 60;
        return String(jam).padStart(2, '0') + ':' + String(mnt).padStart(2, '0') + ':' + String(dtk).padStart(2, '0');
    }

    function updateTimer() {
        if (inputEl) inputEl.value = Math.max(0, sisaDetik);
        if (displayEl) displayEl.textContent = formatWaktu(sisaDetik);

        if (boxEl && sisaDetik < 300) {
            boxEl.classList.remove('bg-primary');
            boxEl.classList.add('bg-danger');
        }

        if (sisaDetik <= 0 && !sudahSubmit) {
            sudahSubmit = true;
            if (displayEl) displayEl.textContent = '00:00:00';
            if (formEl) {
                formEl.submit();
            } else if (document.forms.length > 0) {
                document.forms[0].submit();
            }
            return;
        }

        sisaDetik--;
    }

    updateTimer();
    setInterval(updateTimer, 1000);
})();
</script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
