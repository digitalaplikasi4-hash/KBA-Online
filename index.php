<?php
// htdocs/kba_mobile/index.php
session_start();
require_once 'koneksi.php';

// Proteksi Halaman: Jika belum login, tendang ke login.php
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];
$id_pelatihan_user = $_SESSION['id_pelatihan'];
$nama_user = $_SESSION['nama_lengkap'];

// Ambil Informasi Nama Pelatihan jika dia Peserta
$nama_pelatihan = "Semua Program (Akses Admin)";
if ($role === 'peserta') {
    $stmtPelatihan = $pdo->prepare("SELECT nama_pelatihan FROM pelatihan WHERE id_pelatihan = ?");
    $stmtPelatihan->execute([$id_pelatihan_user]);
    $p = $stmtPelatihan->fetch();
    $nama_pelatihan = $p ? $p['nama_pelatihan'] : 'Tidak Diketahui';
}

// =======================================================
// 1. ENGINE DASHBOARD (Hitung statistik real-time dari DB)
// =======================================================
// Total Peserta
$totalPeserta = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'peserta'")->fetchColumn();
// Peserta Terdaftar Hari Ini
$today = date('Y-m-d');
$stmtHariIni = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'peserta' AND DATE(created_at) = ?");
$stmtHariIni->execute([$today]);
$pesertaHariIni = $stmtHariIni->fetchColumn();

// =======================================================
// 2. SECURING CONTENT ACCESS (Sekat Konten Berbasis Pelatihan)
// =======================================================
if ($role === 'admin') {
    // Admin melihat semua video & materi beserta nama pelatitahannya
    $totalVideo = $pdo->query("SELECT COUNT(*) FROM videos")->fetchColumn();
    $totalMateri = $pdo->query("SELECT COUNT(*) FROM materi_pdf")->fetchColumn();

    $stmtVideo = $pdo->query("SELECT v.*, p.nama_pelatihan FROM videos v JOIN pelatihan p ON v.id_pelatihan = p.id_pelatihan ORDER BY v.id_video DESC");
    $videos = $stmtVideo->fetchAll();

    $stmtMateri = $pdo->query("SELECT m.*, p.nama_pelatihan FROM materi_pdf m JOIN pelatihan p ON m.id_pelatihan = p.id_pelatihan ORDER BY m.id_materi DESC");
    $materi = $stmtMateri->fetchAll();
} else {
    // Peserta HANYA melihat jumlah & konten video/materi yang terikat id_pelatihan mereka sendiri
    $stmtCountVid = $pdo->prepare("SELECT COUNT(*) FROM videos WHERE id_pelatihan = ?");
    $stmtCountVid->execute([$id_pelatihan_user]);
    $totalVideo = $stmtCountVid->fetchColumn();

    $stmtCountMat = $pdo->prepare("SELECT COUNT(*) FROM materi_pdf WHERE id_pelatihan = ?");
    $stmtCountMat->execute([$id_pelatihan_user]);
    $totalMateri = $stmtCountMat->fetchColumn();

    $stmtVideo = $pdo->prepare("SELECT * FROM videos WHERE id_pelatihan = ? ORDER BY id_video DESC");
    $stmtVideo->execute([$id_pelatihan_user]);
    $videos = $stmtVideo->fetchAll();

    $stmtMateri = $pdo->prepare("SELECT * FROM materi_pdf WHERE id_pelatihan = ? ORDER BY id_materi DESC");
    $stmtMateri->execute([$id_pelatihan_user]);
    $materi = $stmtMateri->fetchAll();
}

// Helper untuk ekstrak ID YouTube untuk Thumbnail otomatis
function getYoutubeThumb($url) {
    $id = "";
    if (preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/||user/[^/]+/)|youtu\.be/)([^"&?/ ] text-gray-500 font-semibold){11}%', $url, $match)) {
        $id = $match[1];
    }
    if (!empty($id)) {
        return "https://img.youtube.com/vi/$id/mqdefault.jpg";
    }
    return "https://images.unsplash.com/photo-1584515979956-d9f6e5d09982?w=500&auto=format&fit=crop&q=60";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>KBA Mobile - Keluarga Bekam Aswaja</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght=300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --kba-green: #1b4d3e;
            --kba-light-green: #2c6e49;
            --kba-gold: #d4af37;
            --kba-light-gold: #f4e8c1;
            --kba-white: #ffffff;
            --kba-bg: #f1f5f2;
            --kba-dark: #212529;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--kba-bg);
            color: var(--kba-dark);
            padding-bottom: 75px;
            user-select: none;
        }

        .app-header {
            background-color: var(--kba-green);
            color: var(--kba-white);
            padding: 12px 16px;
            position: sticky;
            top: 0;
            z-index: 1030;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 65px;
            background-color: var(--kba-white);
            box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-around;
            align-items: center;
            z-index: 1040;
            border-top: 1px solid #e2e8f0;
        }

        .bottom-nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #718096;
            text-decoration: none;
            font-size: 11px;
            font-weight: 500;
            width: 25%; /* Disesuaikan karena menu pendaftaran & data dipisah ke file eksternal */
            height: 100%;
            transition: all 0.2s ease;
        }

        .bottom-nav-item i {
            font-size: 20px;
            margin-bottom: 2px;
        }

        .bottom-nav-item.active-nav {
            color: var(--kba-green);
            font-weight: 700;
        }

        .bottom-nav-item.active-nav i {
            color: var(--kba-gold);
            transform: scale(1.1);
        }

        .sidebar-drawer {
            position: fixed;
            top: 0;
            left: -280px;
            width: 280px;
            height: 100vh;
            background-color: var(--kba-green);
            color: var(--kba-white);
            z-index: 1050;
            transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 4px 0 15px rgba(0,0,0,0.2);
        }

        .sidebar-drawer.open { left: 0; }

        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0,0,0,0.5);
            z-index: 1045;
            display: none;
        }

        .sidebar-overlay.show { display: block; }

        .video-card-thumb {
            position: relative;
            width: 100%;
            padding-top: 56.25%;
            background-color: #000;
            overflow: hidden;
            border-radius: 8px 8px 0 0;
        }

        .video-card-thumb img {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            object-fit: cover;
        }

        .play-btn-overlay {
            position: absolute;
            top: 50%; left: 50%; transform: translate(-50%, -50%);
            background: rgba(27, 77, 62, 0.85);
            color: var(--kba-gold);
            width: 50px; height: 50px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.3);
            transition: all 0.2s;
        }

        .card-custom {
            border: none;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.06);
            background-color: var(--kba-white);
            margin-bottom: 12px;
            overflow: hidden;
        }

        .page-section {
            display: none;
        }

        .page-section.active-page {
            display: block;
            animation: slideUp 0.3s ease-out forwards;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .logo-placeholder {
            width: 40px; height: 40px;
            background-color: var(--kba-gold);
            border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            color: var(--kba-green); font-weight: bold;
        }
    </style>
</head>
<body>

    <header class="app-header">
        <div class="d-flex align-items-center gap-2">
            <div class="logo-placeholder">KBA</div>
            <span class="fw-bold tracking-wide text-uppercase" style="font-size: 14px;">KELUARGA BEKAM ASWAJA</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge <?= $role === 'admin' ? 'bg-warning text-dark' : 'bg-primary' ?>" style="font-size: 10px;"><?= ucfirst($role) ?></span>
            <button class="btn text-white p-1" onclick="toggleSidebarDrawer()"><i class="fa-solid fa-bars fa-lg"></i></button>
        </div>
    </header>

    <div class="sidebar-overlay" id="drawerOverlay" onclick="toggleSidebarDrawer()"></div>
    <div class="sidebar-drawer" id="sidebarDrawer">
        <div class="p-3 border-bottom border-secondary d-flex justify-content-between align-items-center">
            <div class="fw-bold text-warning"><i class="fa-solid fa-user me-2"></i>PROFIL USER</div>
            <button class="btn-close btn-close-white" onclick="toggleSidebarDrawer()"></button>
        </div>
        <div class="p-3 border-bottom border-secondary">
            <div class="small text-muted">Nama Pengguna:</div>
            <div class="fw-bold text-white"><?= htmlspecialchars($nama_user) ?></div>
            <div class="small text-muted mt-2">Program Pelatihan:</div>
            <div class="small text-warning font-semibold"><?= htmlspecialchars($nama_pelatihan) ?></div>
        </div>
        <div class="list-group list-group-flush p-2">
            <a href="index.php" class="list-group-item list-group-item-action bg-transparent text-white border-0 py-3"><i class="fa-solid fa-chart-pie me-3 text-warning"></i>Dashboard</a>
            <a href="pendaftaran.php" class="list-group-item list-group-item-action bg-transparent text-white border-0 py-3"><i class="fa-solid fa-clipboard-list me-3 text-warning"></i>Pendaftaran Baru</a>
            
            <?php if ($role === 'admin'): ?>
                <div class="admin-element">
                    <hr class="bg-white">
                    <div class="px-3 small text-muted text-uppercase mb-2">Panel Kontrol Admin</div>
                    <a href="admin_panel.php?tab=peserta" class="list-group-item list-group-item-action bg-transparent text-white border-0 py-2 ps-4"><i class="fa-solid fa-users me-2 text-danger"></i>Data Pendaftar & Akun</a>
                    <a href="admin_panel.php?tab=video" class="list-group-item list-group-item-action bg-transparent text-white border-0 py-2 ps-4"><i class="fa-solid fa-plus-circle me-2 text-danger"></i>Tambah Video</a>
                    <a href="admin_panel.php?tab=materi" class="list-group-item list-group-item-action bg-transparent text-white border-0 py-2 ps-4"><i class="fa-solid fa-file-circle-plus me-2 text-danger"></i>Tambah Materi</a>
                </div>
            <?php endif; ?>
            
            <hr class="bg-white">
            <a href="logout.php" class="btn btn-danger btn-sm m-3 fw-bold text-white"><i class="fa-solid fa-sign-out-alt me-2"></i>Keluar Aplikasi</a>
        </div>
    </div>

    <main class="p-3 container">
        
        <div id="page-dashboard" class="page-section active-page">
            <div class="card card-custom p-3 bg-white mb-3 border-start border-success border-4">
                <h6 class="m-0 text-muted small uppercase">Selamat Datang Kembali,</h6>
                <h5 class="fw-bold text-success m-0 mt-1"><?= htmlspecialchars($nama_user) ?></h5>
                <p class="text-xs text-secondary m-0 mt-2" style="font-size:11px;">Kelas: <strong><?= htmlspecialchars($nama_pelatihan) ?></strong></p>
            </div>

            <div class="row g-2 mb-3">
                <?php if($role === 'admin'): ?>
                <div class="col-6">
                    <div class="card card-custom p-3 text-center border-bottom border-success border-3">
                        <i class="fa-solid fa-users text-success mb-1 fa-lg"></i>
                        <div class="small text-muted text-uppercase" style="font-size: 10px;">Total Peserta</div>
                        <h4 class="fw-bold m-0"><?= $totalPeserta ?></h4>
                    </div>
                </div>
                <div class="col-6">
                    <div class="card card-custom p-3 text-center border-bottom border-danger border-3">
                        <i class="fa-solid fa-user-plus text-danger mb-1 fa-lg"></i>
                        <div class="small text-muted text-uppercase" style="font-size: 10px;">Hari Ini</div>
                        <h4 class="fw-bold m-0"><?= $pesertaHariIni ?></h4>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="<?= $role === 'admin' ? 'col-6' : 'col-12 class mb-2' ?>">
                    <div class="card card-custom p-3 text-center border-bottom border-primary border-3">
                        <i class="fa-solid fa-video text-primary mb-1 fa-lg"></i>
                        <div class="small text-muted text-uppercase" style="font-size: 10px;">Akses Video</div>
                        <h4 class="fw-bold m-0"><?= $totalVideo ?></h4>
                    </div>
                </div>
                <div class="<?= $role === 'admin' ? 'col-6' : 'col-12' ?>">
                    <div class="card card-custom p-3 text-center border-bottom border-warning border-3">
                        <i class="fa-solid fa-book text-warning mb-1 fa-lg"></i>
                        <div class="small text-muted text-uppercase" style="font-size: 10px;">Akses Materi</div>
                        <h4 class="fw-bold m-0"><?= $totalMateri ?></h4>
                    </div>
                </div>
            </div>

            <?php if($role === 'admin'): ?>
                <div class="card card-custom p-2 mb-3">
                    <h6 class="fw-bold text-success p-1 m-0 mb-2"><i class="fa-solid fa-chart-line me-1"></i>Statistik Grafik Wilayah</h6>
                    <div style="height: 180px;"><canvas id="chartPesertaPHP"></canvas></div>
                </div>
            <?php endif; ?>
        </div>

        <div id="page-video" class="page-section">
            <h6 class="fw-bold text-success text-uppercase border-start border-3 border-warning ps-2 mb-3" style="font-size:13px;">
                🎥 Video Tutorial Anda
            </h6>
            <div id="videoContainerMaster">
                <?php if (count($videos) > 0): ?>
                    <?php foreach ($videos as $vid): ?>
                        <div class="card card-custom" onclick="openVideoModal('<?= htmlspecialchars($vid['judul_video']) ?>', '<?= htmlspecialchars($vid['url_video']) ?>')">
                            <div class="video-card-thumb">
                                <img src="<?= getYoutubeThumb($vid['url_video']) ?>" alt="Thumbnail">
                                <div class="play-btn-overlay"><i class="fa-solid fa-play"></i></div>
                            </div>
                            <div class="p-2">
                                <span class="text-muted" style="font-size: 10px;"><i class="fa-brands fa-youtube text-danger me-1"></i>Materi Pelatihan</span>
                                <h6 class="m-0 fw-bold text-dark lh-sm mt-1" style="font-size: 13px;"><?= htmlspecialchars($vid['judul_video']) ?></h6>
                                <?php if($role === 'admin'): ?>
                                    <span class="badge bg-danger mt-1" style="font-size:9px;"><?= htmlspecialchars($vid['nama_pelatihan']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center text-muted p-4 bg-white rounded border">Belum ada video rujukan untuk pelatihan Anda.</div>
                <?php endif; ?>
            </div>
        </div>

        <div id="page-materi" class="page-section">
            <h6 class="fw-bold text-success text-uppercase border-start border-3 border-warning ps-2 mb-3" style="font-size:13px;">
                📚 Dokumen & Modul Pembelajaran
            </h6>
            <div class="row g-2">
                <?php if (count($materi) > 0): ?>
                    <?php foreach ($materi as $mat): ?>
                        <div class="col-12">
                            <div class="card card-custom p-3">
                                <div class="fw-bold text-dark text-uppercase mb-1" style="font-size:13px;">
                                    <i class="fa-regular fa-file-pdf text-danger me-2"></i><?= htmlspecialchars($mat['judul_materi']) ?>
                                </div>
                                <?php if($role === 'admin'): ?>
                                    <span class="badge bg-danger mb-2 align-self-start" style="font-size:9px; width:fit-content;"><?= htmlspecialchars($mat['nama_pelatihan']) ?></span>
                                <?php endif; ?>
                                <div class="d-flex gap-1 mt-1">
                                    <a href="<?= htmlspecialchars($mat['file_path']) ?>" download class="btn btn-sm btn-success flex-grow-1">Unduh Materi (PDF)</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center text-muted p-4 bg-white rounded border">Belum ada file dokumen rujukan untuk pelatihan Anda.</div>
                <?php endif; ?>
            </div>
        </div>

    </main>

    <nav class="bottom-nav">
        <a href="#" class="bottom-nav-item active-nav" id="nav-dashboard" onclick="switchPage('dashboard')"><i class="fa-solid fa-chart-pie"></i>Dash</a>
        <a href="pendaftaran.php" class="bottom-nav-item"><i class="fa-solid fa-clipboard-list"></i>Daftar</a>
        <a href="#" class="bottom-nav-item" id="nav-video" onclick="switchPage('video')"><i class="fa-solid fa-video"></i>Video</a>
        <a href="#" class="bottom-nav-item" id="nav-materi" onclick="switchPage('materi')"><i class="fa-solid fa-book"></i>Materi</a>
    </nav>

    <div class="modal fade" id="modalPlayVideo" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-dark text-white">
                <div class="modal-header border-secondary p-2">
                    <h6 class="modal-title small text-warning fw-bold" id="videoModalTitle">Play Video</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" onclick="stopModalVideoPlayer()"></button>
                </div>
                <div class="modal-body p-0">
                    <div style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden;">
                        <iframe id="modalVideoPlayerFrame" style="position: absolute; top:0; left:0; width:100%; height:100%;" src="" frameborder="0" allowfullscreen allow="autoplay; encrypted-media"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        function toggleSidebarDrawer() {
            document.getElementById('sidebarDrawer').classList.toggle('open');
            document.getElementById('drawerOverlay').classList.toggle('show');
        }

        // CLIENT SIDE ROUTING UNTUK MENJAGA SENSASI SPA MOBILE
        function switchPage(pageId) {
            document.querySelectorAll('.page-section').forEach(sec => sec.classList.remove('active-page'));
            const targetPage = document.getElementById(`page-${pageId}`);
            if(targetPage) targetPage.classList.add('active-page');

            document.querySelectorAll('.bottom-nav-item').forEach(nav => nav.classList.remove('active-nav'));
            const targetNav = document.getElementById(`nav-${pageId}`);
            if(targetNav) targetNav.classList.add('active-nav');

            document.getElementById('sidebarDrawer').classList.remove('open');
            document.getElementById('drawerOverlay').classList.remove('show');
        }

        function getEmbedUrl(url) {
            if (url.includes('youtu.be/') || url.includes('youtube.com')) {
                let id = "";
                if (url.includes('youtu.be/')) id = url.split('youtu.be/')[1].split(/[?#]/)[0];
                else if (url.includes('shorts/')) id = url.split('shorts/')[1].split(/[?#]/)[0];
                else id = new URLSearchParams(new URL(url).search).get('v');
                return `https://www.youtube.com/embed/${id}?autoplay=1`;
            }
            return url;
        }

        function openVideoModal(title, url) {
            document.getElementById('videoModalTitle').innerText = title;
            document.getElementById('modalVideoPlayerFrame').setAttribute('src', getEmbedUrl(url));
            const videoModal = new bootstrap.Modal(document.getElementById('modalPlayVideo'));
            videoModal.show();
        }

        function stopModalVideoPlayer() {
            document.getElementById('modalVideoPlayerFrame').setAttribute('src', '');
        }

        // Ambil data statistik dari server ke Chart JS jika role admin
        <?php if($role === 'admin'): 
            // Ambil data jumlah user per kota untuk grafik
            $chartQuery = $pdo->query("SELECT alamat as kota, COUNT(*) as jumlah FROM users WHERE role='peserta' GROUP BY alamat")->fetchAll();
            $labels = []; $data = [];
            foreach($chartQuery as $c) {
                $labels[] = !empty($c['kota']) ? $c['kota'] : 'Lainnya';
                $data[] = $c['jumlah'];
            }
        ?>
        window.onload = function() {
            const ctx = document.getElementById('chartPesertaPHP').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($labels) ?>,
                    datasets: [{
                        label: 'Jumlah Peserta',
                        data: <?= json_encode($data) ?>,
                        backgroundColor: '#1b4d3e'
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        };
        <?php endif; ?>
    </script>
</body>
</html>