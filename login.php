<?php
// htdocs/kba_mobile/login.php
session_start();
require_once 'koneksi.php';

// Jika sudah login, lempar ke index.php
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        // Query user berdasarkan username dan status aktif
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status = 'active'");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // Dalam produksi nyata, sangat disarankan menggunakan password_verify(). 
        // Namun, karena kebutuhan Admin harus bisa melihat password mentah peserta di panel, kita cocokkan teks langsung sesuai instruksi.
        if ($user && $user['password'] === $password) {
            // Set Session
            $_SESSION['user_id']      = $user['id_user'];
            $_SESSION['username']     = $user['username'];
            $_SESSION['nama_lengkap']  = $user['nama_lengkap'];
            $_SESSION['role']         = $user['role'];
            $_SESSION['id_pelatihan'] = $user['id_pelatihan']; // Akan NULL jika Admin

            header("Location: index.php");
            exit;
        } else {
            $error = 'Username atau Password salah, atau akun Anda dinonaktifkan.';
        }
    } else {
        $error = 'Silakan isi semua bidang.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - KBA Mobile</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">
    <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-md">
        <h2 class="text-2xl font-bold text-center text-emerald-600 mb-6">KBA MOBILE LOG-IN</h2>
        
        <?php if (!empty($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 text-sm">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Username / No. WA</label>
                <input type="text" name="username" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-emerald-500 focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Password</label>
                <input type="password" name="password" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-emerald-500 focus:border-emerald-500">
            </div>
            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2 px-4 rounded-md transition duration-200">
                Masuk Aplikasi
            </button>
        </form>
        <p class="text-sm text-center text-gray-500 mt-4">
            Belum terdaftar? <a href="pendaftaran.php" class="text-emerald-600 hover:underline">Daftar Sekarang</a>
        </p>
    </div>
</body>
</html>