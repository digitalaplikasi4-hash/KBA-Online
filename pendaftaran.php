<?php
// htdocs/kba_mobile/pendaftaran.php
require_once 'koneksi.php';

$success_msg = '';
$error_msg = '';

// Ambil data pelatihan secara dinamis dari database untuk dropdown
$stmtPelatihan = $pdo->query("SELECT * FROM pelatihan");
$daftar_pelatihan = $stmtPelatihan->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama           = trim($_POST['nama_lengkap']);
    $no_wa          = trim($_POST['no_whatsapp']);
    $alamat         = trim($_style['alamat'] ?? $_POST['alamat']);
    $jk             = $_POST['jenis_kelamin'];
    $id_pelatihan   = $_POST['id_pelatihan'];

    if (!empty($nama) && !empty($no_wa) && !empty($jk) && !empty($id_pelatihan)) {
        try {
            // Cek apakah nomor WA sudah terdaftar sebagai username
            $stmtCheck = $pdo->prepare("SELECT id_user FROM users WHERE username = ?");
            $stmtCheck->execute([$no_wa]);
            
            if ($stmtCheck->rowCount() > 0) {
                $error_msg = "Nomor WhatsApp tersebut sudah terdaftar!";
            } else {
                // POIN 2: Pembuatan Akun Otomatis (Password acak 6 digit teks/angka)
                $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
                $random_password = substr(str_shuffle($characters), 0, 6);
                
                // Username diambil dari nomor WhatsApp
                $username = $no_wa; 

                // Insert ke database
                $sql = "INSERT INTO users (username, password, nama_lengkap, no_whatsapp, alamat, jenis_kelamin, role, id_pelatihan, status) 
                        VALUES (?, ?, ?, ?, ?, ?, 'peserta', ?, 'active')";
                
                $stmtInsert = $pdo->prepare($sql);
                $stmtInsert->execute([$username, $random_password, $nama, $no_wa, $alamat, $jk, $id_pelatihan]);

                $success_msg = "Pendaftaran Berhasil!<br><strong>Username:</strong> $username<br><strong>Password Anda:</strong> $random_password<br><span class='text-xs text-gray-500'>*Catat password ini untuk login.</span>";
            }
        } catch (PDOException $e) {
            $error_msg = "Terjadi kesalahan: " . $e->getMessage();
        }
    } else {
        $error_msg = "Mohon lengkapi semua data utama.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Peserta - KBA Mobile</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-gray-100 py-10 px-4">
    <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-lg mx-auto">
        <h2 class="text-2xl font-bold text-center text-emerald-600 mb-6">Formulir Pendaftaran KBA</h2>
        
        <?php if (!empty($error_msg)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 text-sm">
                <?= $error_msg ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_msg)): ?>
            <div class="bg-emerald-100 border border-emerald-400 text-emerald-800 px-4 py-3 rounded mb-6 text-sm">
                <?= $success_msg ?>
                <div class="mt-4">
                    <a href="login.php" class="inline-block bg-emerald-600 text-white px-4 py-2 rounded text-xs font-semibold hover:bg-emerald-700">Pergi Ke Halaman Login</a>
                </div>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-emerald-500 focus:border-emerald-500 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Nomor Telepon / WhatsApp</label>
                <input type="text" name="no_whatsapp" placeholder="Contoh: 08123456789" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-emerald-500 focus:border-emerald-500 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Jenis Kelamin</label>
                <div class="mt-2 flex space-x-4 text-sm">
                    <label class="flex items-center"><input type="radio" name="jenis_kelamin" value="L" checked class="mr-2 text-emerald-600"> Laki-laki</label>
                    <label class="flex items-center"><input type="radio" name="jenis_kelamin" value="P" class="mr-2 text-emerald-600"> Perempuan</label>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Alamat Rumah</label>
                <textarea name="alamat" rows="2" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-emerald-500 focus:border-emerald-500 text-sm"></textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Pilihan Pelatihan</label>
                <select name="id_pelatihan" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-emerald-500 focus:border-emerald-500 text-sm bg-white">
                    <option value="">-- Pilih Program Pelatihan --</option>
                    <?php foreach ($daftar_pelatihan as $p): ?>
                        <option value="<?= $p['id_pelatihan'] ?>"><?= htmlspecialchars($p['nama_pelatihan']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 px-4 rounded-md text-sm transition duration-200">
                Daftar Sekarang
            </button>
        </form>
        <div class="text-center mt-4 text-sm">
            <a href="login.php" class="text-gray-500 hover:underline">Kembali ke Login</a>
        </div>
    </div>
</body>
</html>