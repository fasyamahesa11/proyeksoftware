<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$pertemuan_id = isset($_GET['pertemuan_id']) ? (int)$_GET['pertemuan_id'] : 0;
$mapel_id = isset($_GET['mapel_id']) ? (int)$_GET['mapel_id'] : 0;
$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;

$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = trim($_POST['judul'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $metode_input = $_POST['metode_input'] ?? 'manual';
    $raw_buka  = trim($_POST['waktu_buka'] ?? '');
    $raw_tutup = trim($_POST['waktu_tutup'] ?? '');

    $waktu_buka  = ($raw_buka !== '') ? date('Y-m-d H:i:s', strtotime($raw_buka)) : NULL;
    $waktu_tutup = ($raw_tutup !== '') ? date('Y-m-d H:i:s', strtotime($raw_tutup)) : NULL;
    
    if (empty($judul)) {
        $error_msg = "Judul Kuis wajib diisi.";
    } elseif ($waktu_buka && $waktu_tutup && strtotime($waktu_tutup) <= strtotime($waktu_buka)) {
        $error_msg = "Waktu tutup kuis harus lebih akhir dari waktu buka.";
    } else {
        // 1. Simpan Kuis
        $stmt = mysqli_prepare($koneksi, "INSERT INTO kuis (mapel_id, kelas_id, pertemuan_id, judul, deskripsi, waktu_buka, waktu_tutup) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iiissss", $mapel_id, $kelas_id, $pertemuan_id, $judul, $deskripsi, $waktu_buka, $waktu_tutup);
        mysqli_stmt_execute($stmt);
        $kuis_id = mysqli_insert_id($koneksi);
        mysqli_stmt_close($stmt);

        // 2. Simpan Soal (Manual atau Aiken)
        if ($metode_input === 'manual' && isset($_POST['pertanyaan'])) {
            for ($i = 0; $i < count($_POST['pertanyaan']); $i++) {
                $p = trim($_POST['pertanyaan'][$i]);
                $a = trim($_POST['pilihan_a'][$i]);
                $b = trim($_POST['pilihan_b'][$i]);
                $c = trim($_POST['pilihan_c'][$i]);
                $d = trim($_POST['pilihan_d'][$i]);
                $kunci = trim($_POST['jawaban_benar'][$i]);

                if (!empty($p)) {
                    $stmt_s = mysqli_prepare($koneksi, "INSERT INTO kuis_soal (kuis_id, pertanyaan, pilihan_a, pilihan_b, pilihan_c, pilihan_d, jawaban_benar) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt_s, "issssss", $kuis_id, $p, $a, $b, $c, $d, $kunci);
                    mysqli_stmt_execute($stmt_s);
                }
            }
        } elseif ($metode_input === 'aiken' && !empty($_POST['teks_aiken'])) {
            $teks = trim($_POST['teks_aiken']);
            // Ganti \r\n menjadi \n agar konsisten
            $teks = str_replace("\r\n", "\n", $teks);
            
            // Pisahkan per blok soal (berdasarkan baris kosong)
            $blok_soal = preg_split('/\n\s*\n/', $teks);
            
            $sukses_import = 0;
            foreach ($blok_soal as $blok) {
                $lines = explode("\n", trim($blok));
                if (count($lines) < 3) continue;
                
                $pertanyaan = '';
                $pilihan = [];
                $kunci = '';
                
                foreach ($lines as $line) {
                    $line = trim($line);
                    if (preg_match('/^ANSWER:\s*([A-D])/i', $line, $matches)) {
                        $kunci = strtoupper($matches[1]);
                    } elseif (preg_match('/^([A-D])[\.\)]\s*(.*)/i', $line, $matches)) {
                        $pilihan[strtoupper($matches[1])] = trim($matches[2]);
                    } else {
                        $pertanyaan .= $line . ' ';
                    }
                }
                
                $pertanyaan = trim($pertanyaan);
                $p_a = $pilihan['A'] ?? '-';
                $p_b = $pilihan['B'] ?? '-';
                $p_c = $pilihan['C'] ?? '-';
                $p_d = $pilihan['D'] ?? '-';
                
                if (!empty($pertanyaan) && !empty($kunci)) {
                    $stmt_s = mysqli_prepare($koneksi, "INSERT INTO kuis_soal (kuis_id, pertanyaan, pilihan_a, pilihan_b, pilihan_c, pilihan_d, jawaban_benar) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt_s, "issssss", $kuis_id, $pertanyaan, $p_a, $p_b, $p_c, $p_d, $kunci);
                    mysqli_stmt_execute($stmt_s);
                    $sukses_import++;
                }
            }
            
            if ($sukses_import == 0) {
                // Jika tidak ada soal yang berhasil di-parse, hapus kuis dan beri error
                mysqli_query($koneksi, "DELETE FROM kuis WHERE id = $kuis_id");
                $error_msg = "Gagal import. Pastikan format Aiken sesuai contoh (Pertanyaan, Pilihan A-D, ANSWER: X, pisahkan dengan baris kosong).";
            }
        }
        
        if (empty($error_msg)) {
            $_SESSION['success'] = "Kuis dan soal berhasil dibuat!";
            header("Location: kelas.php?kelas_id=$kelas_id");
            exit;
        }
    }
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
            
            <div class="page-header animate-in mb-4">
                <h1>Buat Kuis Baru</h1>
                <p>Isi detail kuis dan pilih metode input soal.</p>
            </div>

            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-danger alert-dismissible fade show animate-in">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($error_msg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card-modern animate-in">
                <form method="POST">
                    <input type="hidden" name="mapel_id" value="<?= $mapel_id ?>">
                    <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
                    <input type="hidden" name="pertemuan_id" value="<?= $pertemuan_id ?>">
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Judul Kuis <span class="text-danger">*</span></label>
                            <input type="text" name="judul" class="form-control" value="<?= e($_POST['judul'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Deskripsi Singkat</label>
                            <input type="text" name="deskripsi" class="form-control" value="<?= e($_POST['deskripsi'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Waktu Buka Kuis (Opsional)</label>
                            <input type="datetime-local" name="waktu_buka" class="form-control" value="<?= e($_POST['waktu_buka'] ?? '') ?>">
                            <small class="text-muted" style="font-size: 0.72rem;">Kosongkan jika kuis langsung dibuka sekarang.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Waktu Tutup / Batas Akhir (Opsional)</label>
                            <input type="datetime-local" name="waktu_tutup" class="form-control" value="<?= e($_POST['waktu_tutup'] ?? '') ?>">
                            <small class="text-muted" style="font-size: 0.72rem;">Timer countdown Taruna dihitung menuju waktu tutup ini.</small>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold small">Metode Input Soal</label>
                        <div class="d-flex gap-4">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="metode_input" id="metode_manual" value="manual" <?= (($_POST['metode_input'] ?? 'manual') === 'manual') ? 'checked' : '' ?> onchange="toggleMetode()">
                                <label class="form-check-label fw-semibold" for="metode_manual">Input Manual</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="metode_input" id="metode_aiken" value="aiken" <?= (($_POST['metode_input'] ?? '') === 'aiken') ? 'checked' : '' ?> onchange="toggleMetode()">
                                <label class="form-check-label fw-semibold" for="metode_aiken">Import Massal (Aiken Format)</label>
                            </div>
                        </div>
                    </div>

                    <!-- FORM INPUT MANUAL -->
                    <div id="form_manual" style="display: <?= (($_POST['metode_input'] ?? 'manual') === 'manual') ? 'block' : 'none' ?>;">
                        <div id="soal-container">
                            <div class="card p-3 mb-3 border bg-light">
                                <div class="mb-2">
                                    <label class="fw-bold small">Pertanyaan</label>
                                    <textarea name="pertanyaan[]" class="form-control" rows="2"></textarea>
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-md-6"><input type="text" name="pilihan_a[]" class="form-control form-control-sm" placeholder="Pilihan A"></div>
                                    <div class="col-md-6"><input type="text" name="pilihan_b[]" class="form-control form-control-sm" placeholder="Pilihan B"></div>
                                    <div class="col-md-6"><input type="text" name="pilihan_c[]" class="form-control form-control-sm" placeholder="Pilihan C"></div>
                                    <div class="col-md-6"><input type="text" name="pilihan_d[]" class="form-control form-control-sm" placeholder="Pilihan D"></div>
                                </div>
                                <div>
                                    <label class="fw-bold small">Kunci Jawaban Benar</label>
                                    <select name="jawaban_benar[]" class="form-select form-select-sm" style="width: 200px;">
                                        <option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm mb-4" onclick="tambahSoal()">+ Tambah Soal Manual</button>
                    </div>

                    <!-- FORM IMPORT AIKEN -->
                    <div id="form_aiken" style="display: <?= (($_POST['metode_input'] ?? '') === 'aiken') ? 'block' : 'none' ?>;">
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Tempelkan Soal (Format Aiken) <span class="text-danger">*</span></label>
                            <div class="alert alert-info py-2 small">
                                <strong>Contoh Format:</strong><br>
                                Pertanyaan soal pertama?<br>
                                A. Pilihan A<br>
                                B. Pilihan B<br>
                                C. Pilihan C<br>
                                D. Pilihan D<br>
                                ANSWER: B<br><br>
                                Pertanyaan soal kedua?<br>
                                A. Pilihan A<br>
                                B. Pilihan B<br>
                                ANSWER: A
                                <hr class="my-2">
                                <strong>Catatan:</strong> Pisahkan setiap soal dengan minimal 1 baris kosong.
                            </div>
                            <textarea name="teks_aiken" class="form-control" rows="12" placeholder="Pertanyaan 1...&#10;A. Pilihan&#10;B. Pilihan&#10;ANSWER: A&#10;&#10;Pertanyaan 2..."><?= e($_POST['teks_aiken'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-primary fw-bold px-4">
                            <i class="bi bi-save me-1"></i> Simpan Kuis
                        </button>
                        <a href="kelas.php?kelas_id=<?= $kelas_id ?>" class="btn btn-light">Batal</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</div>

<script>
function tambahSoal() {
    const container = document.getElementById('soal-container');
    const html = `
        <div class="card p-3 mb-3 border bg-light">
            <div class="mb-2">
                <label class="fw-bold small">Pertanyaan</label>
                <textarea name="pertanyaan[]" class="form-control" rows="2"></textarea>
            </div>
            <div class="row g-2 mb-2">
                <div class="col-md-6"><input type="text" name="pilihan_a[]" class="form-control form-control-sm" placeholder="Pilihan A"></div>
                <div class="col-md-6"><input type="text" name="pilihan_b[]" class="form-control form-control-sm" placeholder="Pilihan B"></div>
                <div class="col-md-6"><input type="text" name="pilihan_c[]" class="form-control form-control-sm" placeholder="Pilihan C"></div>
                <div class="col-md-6"><input type="text" name="pilihan_d[]" class="form-control form-control-sm" placeholder="Pilihan D"></div>
            </div>
            <div>
                <label class="fw-bold small">Kunci Jawaban Benar</label>
                <select name="jawaban_benar[]" class="form-select form-select-sm" style="width: 200px;">
                    <option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option>
                </select>
            </div>
        </div>`;
    container.insertAdjacentHTML('beforeend', html);
}

function toggleMetode() {
    const manual = document.getElementById('metode_manual').checked;
    document.getElementById('form_manual').style.display = manual ? 'block' : 'none';
    document.getElementById('form_aiken').style.display = manual ? 'none' : 'block';
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>