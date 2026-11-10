<?php
require_once __DIR__ . '/koneksi.php';
cekLogin(); // Bisa diakses Dosen maupun Taruna

$forum_id = isset($_GET['forum_id']) ? (int)$_GET['forum_id'] : 0;
$mapel_id = isset($_GET['mapel_id']) ? (int)$_GET['mapel_id'] : 0;
$user_id  = $_SESSION['user_id'];
$role     = $_SESSION['role'];

if ($forum_id <= 0) { header("Location: " . baseUrl() . "/" . $role . "/dashboard.php"); exit; }

// Proses Kirim Balasan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isi_balasan = trim($_POST['isi_balasan']);
    if (!empty($isi_balasan)) {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO forum_balasan (forum_id, user_id, isi) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iis", $forum_id, $user_id, $isi_balasan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Ambil info forum & kelas untuk pengiriman notifikasi
        $q_forum_info = mysqli_query($koneksi, "SELECT f.kelas_id, f.judul, f.user_id AS pembuat_id FROM forum f WHERE f.id = $forum_id LIMIT 1");
        $info = mysqli_fetch_assoc($q_forum_info);
        $forum_kelas_id = $info['kelas_id'] ?? 0;
        $forum_judul    = $info['judul'] ?? 'Diskusi';
        $nama_sender    = $_SESSION['nama_lengkap'] ?? 'User';

        if ($_SESSION['role'] === 'taruna') {
            notifKeDosenKelas($koneksi, $forum_kelas_id, "Balasan Forum: $forum_judul", "$nama_sender membalas diskusi: '$forum_judul'.", "/detail_forum.php?forum_id=$forum_id&kelas_id=$forum_kelas_id");
        } elseif ($_SESSION['role'] === 'dosen') {
            notifKeTarunaDiKelas($koneksi, $forum_kelas_id, "Balasan Forum dari Dosen", "Dosen ($nama_sender) membalas diskusi: '$forum_judul'.", "/detail_forum.php?forum_id=$forum_id&kelas_id=$forum_kelas_id");
        }
        
        $_SESSION['success'] = "Balasan berhasil dikirim!";
        header("Location: detail_forum.php?forum_id=$forum_id&mapel_id=$mapel_id");
        exit;
    }
}

// Ambil data Topik Utama
$q_forum = mysqli_query($koneksi, 
    "SELECT f.*, u.nama_lengkap, u.role AS role_pembuat 
     FROM forum f JOIN users u ON u.id = f.user_id 
     WHERE f.id = $forum_id");
$forum = mysqli_fetch_assoc($q_forum);

if (!$forum) { $_SESSION['error'] = "Forum tidak ditemukan."; header("Location: " . baseUrl() . "/" . $role . "/dashboard.php"); exit; }

// Ambil semua balasan
$q_balasan = mysqli_query($koneksi, 
    "SELECT fb.*, u.nama_lengkap, u.role AS role_pembalas 
     FROM forum_balasan fb JOIN users u ON u.id = fb.user_id 
     WHERE fb.forum_id = $forum_id ORDER BY fb.created_at ASC");

$page_title = 'Forum Diskusi'; $menu_active = 'dashboard';
$branding = require __DIR__ . '/config/branding.php';
include __DIR__ . '/includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="mb-3 animate-in">
                <a href="<?= baseUrl() ?>/<?= $role ?>/kelas.php?mapel_id=<?= $mapel_id ?>" class="text-decoration-none text-muted">
                    <i class="bi bi-arrow-left"></i> Kembali ke Kelas
                </a>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show animate-in" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?= $_SESSION['success'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <!-- Topik Utama -->
            <div class="card-modern mb-4 animate-in border-start border-4 border-primary" style="border-left-width: 5px !important;">
                <div class="d-flex justify-content-between mb-2 align-items-start">
                    <h4 class="fw-bold mb-0"><?= e($forum['judul']) ?></h4>
                    <div class="d-flex gap-1">
                        <?php if ($forum['user_id'] == $user_id || $role == 'dosen'): ?>
                            <a href="edit_forum.php?forum_id=<?= $forum_id ?>&mapel_id=<?= $mapel_id ?>" class="btn btn-sm btn-light border" title="Edit"><i class="bi bi-pencil-square text-primary"></i></a>
                            <a href="hapus_forum.php?forum_id=<?= $forum_id ?>&mapel_id=<?= $mapel_id ?>" class="btn btn-sm btn-light border" onclick="return confirm('Hapus topik diskusi ini beserta semua balasannya?')" title="Hapus"><i class="bi bi-trash text-danger"></i></a>
                        <?php endif; ?>
                        <span class="badge <?= $forum['role_pembuat']=='dosen'?'bg-primary':'bg-success' ?> align-self-start ms-2">
                            <?= e(ucfirst($forum['role_pembuat'])) ?>
                        </span>
                    </div>
                </div>
                <small class="text-muted d-block mb-3">
                    Oleh: <strong><?= e($forum['nama_lengkap']) ?></strong> • <?= date('d M Y, H:i', strtotime($forum['created_at'])) ?>
                </small>
                <p class="mb-0 text-dark" style="white-space: pre-wrap;"><?= e($forum['isi']) ?></p>
            </div>

            <!-- Daftar Balasan -->
            <h6 class="fw-bold mb-3"><i class="bi bi-chat-dots"></i> Balasan (<?= mysqli_num_rows($q_balasan) ?>)</h6>
            
            <?php if (mysqli_num_rows($q_balasan) > 0): ?>
                <?php while($b = mysqli_fetch_assoc($q_balasan)): ?>
                    <div class="card-modern mb-2 py-3 animate-in" style="background: <?= $b['role_pembalas']=='dosen' ? '#f0f7ff' : '#fff' ?>;">
                        <div class="d-flex justify-content-between mb-1 align-items-start">
                            <strong class="text-dark">
                                <?= e($b['nama_lengkap']) ?> 
                                <?php if ($b['role_pembalas'] == 'dosen'): ?>
                                    <span class="badge bg-primary ms-1" style="font-size:0.6rem;">Dosen</span>
                                <?php endif; ?>
                            </strong>
                            <div class="d-flex align-items-center gap-2">
                                <small class="text-muted" style="font-size:0.75rem;"><?= date('d M Y, H:i', strtotime($b['created_at'])) ?></small>
                                <?php if ($b['user_id'] == $user_id || $role == 'dosen'): ?>
                                    <a href="hapus_balasan.php?id=<?= $b['id'] ?>&forum_id=<?= $forum_id ?>&mapel_id=<?= $mapel_id ?>" class="text-danger" onclick="return confirm('Hapus balasan ini?')" title="Hapus Balasan"><i class="bi bi-x-circle-fill"></i></a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <p class="mb-0 small text-muted" style="white-space: pre-wrap;"><?= e($b['isi']) ?></p>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="alert alert-light border small">Belum ada balasan. Jadilah yang pertama menjawab!</div>
            <?php endif; ?>

            <!-- Form Balas -->
            <div class="card-modern mt-4 animate-in">
                <h6 class="fw-bold mb-3">Tulis Balasan</h6>
                <form method="POST">
                    <textarea name="isi_balasan" class="form-control mb-3" rows="3" placeholder="Ketik jawaban atau tanggapan Anda..." required></textarea>
                    <button type="submit" class="btn-modern primary"><i class="bi bi-reply-fill"></i> Kirim Balasan</button>
                </form>
            </div>

        </main>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>