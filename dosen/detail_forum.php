<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna'); // Ubah jadi 'dosen' jika di folder dosen

$forum_id = (int)$_GET['forum_id'];
$mapel_id = (int)$_GET['mapel_id'];
$user_id = $_SESSION['user_id'];

// Proses kirim balasan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isi_balasan = trim($_POST['isi_balasan']);
    if (!empty($isi_balasan)) {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO forum_balasan (forum_id, user_id, isi) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iis", $forum_id, $user_id, $isi_balasan);
        mysqli_stmt_execute($stmt);
        header("Location: detail_forum.php?forum_id=$forum_id&mapel_id=$mapel_id");
        exit;
    }
}

// Ambil data topik utama
$q_forum = mysqli_query($koneksi, 
    "SELECT f.*, u.nama_lengkap, u.role 
     FROM forum f JOIN users u ON u.id = f.user_id 
     WHERE f.id = $forum_id");
$forum = mysqli_fetch_assoc($q_forum);

// Ambil balasan
$q_balasan = mysqli_query($koneksi, 
    "SELECT fb.*, u.nama_lengkap, u.role 
     FROM forum_balasan fb JOIN users u ON u.id = fb.user_id 
     WHERE fb.forum_id = $forum_id ORDER BY fb.created_at ASC");

$page_title = 'Diskusi Forum'; $menu_active = 'dashboard';
$branding = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="mb-3">
                <a href="kelas.php?mapel_id=<?= $mapel_id ?>" class="text-decoration-none text-muted"><i class="bi bi-arrow-left"></i> Kembali ke Kelas</a>
            </div>

            <!-- Topik Utama -->
            <div class="card-modern mb-4 animate-in border-start border-4 border-primary" style="border-left-width: 5px !important;">
                <div class="d-flex justify-content-between mb-2">
                    <h4 class="fw-bold mb-0"><?= e($forum['judul']) ?></h4>
                    <span class="badge <?= $forum['role']=='dosen'?'bg-primary':'bg-success' ?> align-self-start"><?= e(ucfirst($forum['role'])) ?></span>
                </div>
                <small class="text-muted d-block mb-3">Oleh: <strong><?= e($forum['nama_lengkap']) ?></strong> • <?= date('d M Y, H:i', strtotime($forum['created_at'])) ?></small>
                <p class="mb-0 text-dark" style="white-space: pre-wrap;"><?= e($forum['isi']) ?></p>
            </div>

            <!-- Daftar Balasan -->
            <h6 class="fw-bold mb-3"><i class="bi bi-chat-dots"></i> Balasan (<?= mysqli_num_rows($q_balasan) ?>)</h6>
            
            <?php if (mysqli_num_rows($q_balasan) > 0): ?>
                <?php while($b = mysqli_fetch_assoc($q_balasan)): ?>
                    <div class="card-modern mb-2 py-3 animate-in" style="background: <?= $b['role']=='dosen' ? '#f0f7ff' : '#fff' ?>;">
                        <div class="d-flex justify-content-between mb-1">
                            <strong class="text-dark"><?= e($b['nama_lengkap']) ?> 
                                <?php if ($b['role'] == 'dosen'): ?><span class="badge bg-primary ms-1" style="font-size:0.6rem;">Dosen</span><?php endif; ?>
                            </strong>
                            <small class="text-muted" style="font-size:0.75rem;"><?= date('d M Y, H:i', strtotime($b['created_at'])) ?></small>
                        </div>
                        <p class="mb-0 small text-muted" style="white-space: pre-wrap;"><?= e($b['isi']) ?></p>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="alert alert-light border small">Belum ada balasan. Jadilah yang pertama!</div>
            <?php endif; ?>

            <!-- Form Balas -->
            <div class="card-modern mt-4 animate-in">
                <h6 class="fw-bold mb-3">Tulis Balasan</h6>
                <form method="POST">
                    <textarea name="isi_balasan" class="form-control mb-3" rows="3" placeholder="Ketik balasan Anda..." required></textarea>
                    <button type="submit" class="btn-modern primary"><i class="bi bi-reply-fill"></i> Kirim Balasan</button>
                </form>
            </div>

        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>