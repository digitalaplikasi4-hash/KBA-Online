<?php
// htdocs/kba_mobile/admin_panel.php
session_start();
require_once 'koneksi.php';

// Proteksi Halaman: Hanya Admin yang boleh masuk ke file ini
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$tab = $_GET['tab'] ?? 'peserta';
$msg = '';

// Handle tambah video baru
if (isset($_POST['action']) && $_POST['action'] === 'add_video') {
    $id_p = $_POST['id_pelatihan'];
    $judul = trim($_POST['judul_video']);
    $url = trim($_POST['url_video']);
    
    $stmt = $pdo->prepare("INSERT INTO videos (id_pelatihan, judul_video, url_video) VALUES (?, ?, ?)");
    $stmt->execute([$id_p, $judul, $url]);
    $msg = "Video berhasil ditambahkan!";
}

// Handle tambah materi PDF baru
if (isset($_POST['action']) && $_POST['action'] === 'add_materi') {
    $id_p = $_POST['id_pelatihan'];
    $judul = trim($_POST['judul_materi']);
    
    // Simulasi path file karena ini native (Aslinya menggunakan move_uploaded_file)
    $file_name = preg_replace('/[^A-Za-z0-9 _.-]/', '', $_POST['file_name']) . '.pdf';
    $path = "uploads/materi/" . $file_name;
    
    // Di dunia nyata, Anda membuat direktori jika belum ada: mkdir('uploads/materi', 0777, true);
    
    $stmt = $pdo->prepare("INSERT INTO materi_pdf (id_pelatihan, judul_materi, file_path) VALUES (?, ?, ?)");
    $stmt->execute([$id_p, $judul, $path]);
    $msg = "Materi PDF berhasil didaftarkan!";
}

// Ambil semua daftar pelatihan untuk dropdown form
$pelatihans = $pdo->query("SELECT * FROM pelatihan")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - KBA Mobile</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-gray-100 text-gray-800">
    <nav class="bg-red-700 text-white px-6 py-4 flex justify-between items-center shadow">
        <h1 class="text-xl font-bold">KBA Admin Panel Panel</h1>
        <a href="index.php" class="text-sm bg-red-800 px-4 py-2 rounded hover:bg-red-900">◀ Kembali ke Dashboard</a>
    </nav>

    <div class="max-w-6xl mx-auto px-4 py-8">
        <?php if (!empty($msg)): ?>
            <div class="bg-emerald-100 text-emerald-800 p-4 rounded mb-4 text-sm font-medium border border-emerald-200"><?= $msg ?></div>
        <?php endif; ?>

        <div class="flex space-x-2 border-b border-gray-200 mb-6 text-sm">
            <a href="admin_panel.php?tab=peserta" class="py-2 px-4 font-semibold <?= $tab === 'peserta' ? 'border-b-2 border-red-700 text-red-700' : 'text-gray-500 hover:text-gray-700' ?>">Data Pendaftar & Kredensial</a>
            <a href="admin_panel.php?tab=video" class="py-2 px-4 font-semibold <?= $tab === 'video' ? 'border-b-2 border-red-700 text-red-700' : 'text-gray-500 hover:text-gray-700' ?>">Kelola Konten Video</a>
            <a href="admin_panel.php?tab=materi" class="py-2 px-4 font-semibold <?= $tab === 'materi' ? 'border-b-2 border-red-700 text-red-700' : 'text-gray-500 hover:text-gray-700' ?>">Kelola Dokumen PDF</a>
        </div>

        <?php if ($tab === 'peserta'): ?>
            <div class="bg-white p-6 rounded-lg shadow-sm overflow-x-auto">
                <h3 class="text-lg font-bold mb-4 text-gray-700">Daftar Akun Peserta Aktif</h3>
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 font-medium">
                            <th class="p-3">Nama Lengkap</th>
                            <th class="p-3">WhatsApp / Username</th>
                            <th class="p-3">Password (Kredensial)</th>
                            <th class="p-3">Program Kelas</th>
                            <th class="p-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php
                        $peserta = $pdo->query("SELECT u.*, p.nama_pelatihan FROM users u LEFT JOIN pelatihan p ON u.id_pelatihan = p.id_pelatihan WHERE u.role = 'peserta'")->fetchAll();
                        foreach ($peserta as $p):
                        ?>
                        <tr class="hover:bg-gray-50">
                            <td class="p-3 font-semibold text-gray-900"><?= htmlspecialchars($p['nama_lengkap']) ?></td>
                            <td class="p-3 text-gray-600"><?= htmlspecialchars($p['username']) ?></td>
                            <td class="p-3"><code class="bg-yellow-100 px-2 py-1 rounded font-bold text-red-700 text-xs"><?= htmlspecialchars($p['password']) ?></code></td>
                            <td class="p-3"><span class="bg-blue-50 text-blue-700 px-2 py-1 rounded text-xs font-semibold"><?= htmlspecialchars($p['nama_pelatihan']) ?></span></td>
                            <td class="p-3"><span class="text-xs bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded font-medium"><?= htmlspecialchars($p['status']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if ($tab === 'video'): ?>
            <div class="max-w-md bg-white p-6 rounded-lg shadow-sm border">
                <h3 class="text-lg font-bold mb-4 text-gray-700">Form Tambah Video Baru</h3>
                <form action="" method="POST" class="space-y-4 text-sm">
                    <input type="hidden" name="action" value="add_video">
                    <div>
                        <label class="block font-medium">Ikat ke Pelatihan</label>
                        <select name="id_pelatihan" required class="w-full p-2 border rounded mt-1 bg-white">
                            <?php foreach ($pelatihans as $pel): ?>
                                <option value="<?= $pel['id_pelatihan'] ?>"><?= htmlspecialchars($pel['nama_pelatihan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium">Judul Video</label>
                        <input type="text" name="judul_video" required class="w-full p-2 border rounded mt-1">
                    </div>
                    <div>
                        <label class="block font-medium">Embed URL YouTube</label>
                        <input type="url" name="url_video" placeholder="https://www.youtube.com/embed/..." required class="w-full p-2 border rounded mt-1">
                    </div>
                    <button type="submit" class="w-full bg-red-700 hover:bg-red-800 text-white font-semibold py-2 rounded">Simpan Konten Video</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($tab === 'materi'): ?>
            <div class="max-w-md bg-white p-6 rounded-lg shadow-sm border">
                <h3 class="text-lg font-bold mb-4 text-gray-700">Form Tambah Modul PDF</h3>
                <form action="" method="POST" class="space-y-4 text-sm">
                    <input type="hidden" name="action" value="add_materi">
                    <div>
                        <label class="block font-medium">Ikat ke Pelatihan</label>
                        <select name="id_pelatihan" required class="w-full p-2 border rounded mt-1 bg-white">
                            <?php foreach ($pelatihans as $pel): ?>
                                <option value="<?= $pel['id_pelatihan'] ?>"><?= htmlspecialchars($pel['nama_pelatihan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium">Judul Dokumen Materi</label>
                        <input type="text" name="judul_materi" required class="w-full p-2 border rounded mt-1">
                    </div>
                    <div>
                        <label class="block font-medium">Nama File PDF Simulasi (Tanpa .pdf)</label>
                        <input type="text" name="file_name" placeholder="contoh: modul_praktek_bekam" required class="w-full p-2 border rounded mt-1">
                    </div>
                    <button type="submit" class="w-full bg-red-700 hover:bg-red-800 text-white font-semibold py-2 rounded">Simpan Materi PDF</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>