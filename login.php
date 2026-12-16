
<?php

require_once "auth.php";
require_once "koneksi.php";

// Jika sudah login, arahkan sesuai role
if (isset($_SESSION['user_id'])) {

    if ($_SESSION['role'] === 'admin') {
        header("Location: index.php");
        exit;
    }

    if ($_SESSION['role'] === 'karyawan') {
        header("Location: dashboard_karyawan.php");
        exit;
    }
}

// Token keamanan formulir login
if (empty($_SESSION['login_csrf_token'])) {
    $_SESSION['login_csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['login_csrf_token'], $csrfToken)
    ) {
        $error = "Permintaan tidak valid. Silakan muat ulang halaman.";
    } elseif ($username === '' || $password === '') {

        $error = "Username dan password wajib diisi.";

    } else {

        try {

            $database = new Database();
            $conn = $database->getConnection();

            $stmt = $conn->prepare(
                "SELECT user_id, full_name, username,
                        password_hash, role, is_active
                 FROM users
                 WHERE username = ?
                 LIMIT 1"
            );

            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                $user &&
                (int)$user['is_active'] === 1 &&
                password_verify($password, $user['password_hash'])
            ) {

                session_regenerate_id(true);

                $_SESSION['user_id'] = (int)$user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                // Reset data kasir saat login
                $_SESSION['cart'] = [];
                $_SESSION['is_member'] = false;
                unset($_SESSION['last_receipt']);

                // Buat token baru setelah login
                unset($_SESSION['login_csrf_token']);

                if ($user['role'] === 'admin') {
                    header("Location: index.php");
                    exit;
                }

                if ($user['role'] === 'karyawan') {
                    header("Location: dashboard_karyawan.php");
                    exit;
                }

                // Role tidak dikenal
                $_SESSION = [];
                session_destroy();

                header("Location: login.php");
                exit;

            } else {

                $error = "Username atau password salah, atau akun tidak aktif.";

            }

        } catch (PDOException $e) {

            $error = "Terjadi kesalahan saat menghubungkan database.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - Smart Cafe POS</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #102a43, #164e3b);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            background: white;
            padding: 35px;
            border-radius: 16px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.25);
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header h1 {
            color: #14532d;
            margin-bottom: 8px;
            font-size: 28px;
        }

        .login-header p {
            color: #64748b;
            margin: 0;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #334155;
        }

        .form-group input {
            width: 100%;
            padding: 13px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 15px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #16a34a;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.12);
        }

        .login-button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            background: #16a34a;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
        }

        .login-button:hover {
            background: #15803d;
        }

        .error-message {
            background: #fee2e2;
            color: #b91c1c;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .login-footer {
            text-align: center;
            margin-top: 25px;
            color: #94a3b8;
            font-size: 12px;
        }
    </style>
</head>

<body>

<div class="login-container">

    <div class="login-header">
        <h1>Smart Cafe POS</h1>
        <p>Silakan login untuk melanjutkan</p>
    </div>

    <?php if ($error !== ''): ?>
        <div class="error-message">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="login.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['login_csrf_token']) ?>"
        >

        <div class="form-group">
            <label for="username">Username</label>

            <input
                type="text"
                id="username"
                name="username"
                placeholder="Masukkan username"
                value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                autocomplete="username"
                required
                autofocus
            >
        </div>

        <div class="form-group">
            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Masukkan password"
                autocomplete="current-password"
                required
            >
        </div>

        <button type="submit" class="login-button">
            Login
        </button>

    </form>

    <div class="login-footer">
        Smart Cafe POS &copy; <?= date('Y') ?>
    </div>

</div>

</body>
</html>
