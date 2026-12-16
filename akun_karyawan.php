
<?php

require_once "admin_guard.php";
require_once "koneksi.php";

$database = new Database();
$conn = $database->getConnection();

// Token keamanan formulir
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

// Proses formulir
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Permintaan tidak valid. Silakan muat ulang halaman.");
    }

    $action = $_POST['action'] ?? '';

    try {

        // TAMBAH AKUN KARYAWAN
        if ($action === 'tambah') {

            $nama = trim($_POST['full_name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($nama === '' || $username === '' || $password === '') {
                throw new Exception("Semua kolom wajib diisi.");
            }

            if (strlen($username) < 3) {
                throw new Exception("Username minimal 3 karakter.");
            }

            if (strlen($password) < 6) {
                throw new Exception("Password minimal 6 karakter.");
            }

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO users
                (full_name, username, password_hash, role, is_active)
                VALUES (?, ?, ?, 'karyawan', 1)"
            );

            $stmt->execute([
                $nama,
                $username,
                $passwordHash
            ]);

            $_SESSION['message'] = "Akun karyawan berhasil ditambahkan.";
        }

        // EDIT NAMA DAN USERNAME
        elseif ($action === 'edit') {

            $userId = (int) ($_POST['user_id'] ?? 0);
            $nama = trim($_POST['full_name'] ?? '');
            $username = trim($_POST['username'] ?? '');

            if ($userId < 1 || $nama === '' || $username === '') {
                throw new Exception("Data akun tidak valid.");
            }

            if (strlen($username) < 3) {
                throw new Exception("Username minimal 3 karakter.");
            }

            $stmt = $conn->prepare(
                "UPDATE users
                 SET full_name = ?, username = ?
                 WHERE user_id = ? AND role = 'karyawan'"
            );

            $stmt->execute([
                $nama,
                $username,
                $userId
            ]);

            $_SESSION['message'] = "Data karyawan berhasil diperbarui.";
        }

        // RESET PASSWORD
        elseif ($action === 'reset_password') {

            $userId = (int) ($_POST['user_id'] ?? 0);
            $password = $_POST['password'] ?? '';

            if ($userId < 1 || strlen($password) < 6) {
                throw new Exception("Password baru minimal 6 karakter.");
            }

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "UPDATE users
                 SET password_hash = ?
                 WHERE user_id = ? AND role = 'karyawan'"
            );

            $stmt->execute([
                $passwordHash,
                $userId
            ]);

            $_SESSION['message'] = "Password karyawan berhasil direset.";
        }

        // AKTIFKAN / NONAKTIFKAN AKUN
        elseif ($action === 'toggle') {

            $userId = (int) ($_POST['user_id'] ?? 0);

            if ($userId < 1) {
                throw new Exception("ID akun tidak valid.");
            }

            $stmt = $conn->prepare(
                "UPDATE users
                 SET is_active = IF(is_active = 1, 0, 1)
                 WHERE user_id = ? AND role = 'karyawan'"
            );

            $stmt->execute([$userId]);

            $_SESSION['message'] = "Status akun berhasil diperbarui.";
        }

        else {
            throw new Exception("Aksi tidak dikenal.");
        }

    } catch (PDOException $e) {

        if ($e->getCode() === '23000') {
            $_SESSION['message'] =
                "Username sudah digunakan. Silakan gunakan username lain.";
        } else {
            $_SESSION['message'] =
                "Terjadi kesalahan database. Silakan coba lagi.";
        }

    } catch (Exception $e) {

        $_SESSION['message'] = $e->getMessage();
    }

    header("Location: akun_karyawan.php");
    exit;
}

// Ambil daftar akun karyawan
$stmt = $conn->query(
    "SELECT user_id, full_name, username, is_active, created_at
     FROM users
     WHERE role = 'karyawan'
     ORDER BY user_id DESC"
);

$daftarKaryawan = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Akun Karyawan - Smart Cafe POS</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        .account-section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .account-form {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .account-form input {
            width: 100%;
            padding: 11px;
            border: 1px solid #ddd;
            border-radius: 6px;
            box-sizing: border-box;
        }

        .account-form button,
        .action-button {
            border: none;
            padding: 10px 14px;
            border-radius: 6px;
            cursor: pointer;
            color: white;
            font-weight: 600;
        }

        .btn-add {
            background: #198754;
            grid-column: 1 / -1;
        }

        .btn-edit {
            background: #0d6efd;
        }

        .btn-reset {
            background: #6f42c1;
        }

        .btn-toggle {
            background: #dc3545;
        }

        .btn-activate {
            background: #198754;
        }

        .account-table-wrapper {
            overflow-x: auto;
        }

        .account-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        .account-table th,
        .account-table td {
            padding: 13px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        .account-table th {
            background: #f5f6f8;
        }

        .status-active {
            color: #198754;
            font-weight: bold;
        }

        .status-inactive {
            color: #dc3545;
            font-weight: bold;
        }

        .account-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            min-width: 190px;
        }

        .account-actions form {
            display: flex;
            gap: 6px;
        }

        .account-actions input {
            min-width: 0;
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        .message-box {
            padding: 12px 16px;
            background: #e8f5e9;
            color: #176b35;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .nav-account {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .nav-username {
            color: white;
            font-weight: 600;
        }

        .logout-link {
            background: #dc3545;
            color: white !important;
            padding: 9px 15px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .account-form {
                grid-template-columns: 1fr;
            }

            .nav-account {
                margin-left: 0;
                width: 100%;
                justify-content: space-between;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <header class="page-header">
        <div>
            <h1>Manajemen Akun Karyawan</h1>
            <p>Kelola akun karyawan Smart Cafe POS.</p>
        </div>
    </header>

    <nav class="main-nav">
        <a href="index.php">Kasir</a>
        <a href="menu.php">Manajemen Menu</a>
        <a href="stok.php">Manajemen Stok</a>
        <a href="proses/laporan.php">Laporan Penjualan</a>
        <a href="riwayat.php">Riwayat Transaksi</a>
        <a href="akun_karyawan.php" class="active">Akun Karyawan</a>

        <div class="nav-account">
            <span class="nav-username">
                <?= htmlspecialchars($_SESSION['full_name']) ?> (Admin)
            </span>

            <a href="logout.php" class="logout-link">Logout</a>
        </div>
    </nav>

    <?php if ($message): ?>
        <div class="message-box">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <section class="account-section">

        <h2>Tambah Akun Karyawan</h2>
        <p>Admin dapat membuat akun login untuk karyawan baru.</p>

        <form method="POST" class="account-form">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="action" value="tambah">

            <input
                type="text"
                name="full_name"
                placeholder="Nama lengkap karyawan"
                required
            >

            <input
                type="text"
                name="username"
                placeholder="Username"
                minlength="3"
                required
            >

            <input
                type="password"
                name="password"
                placeholder="Password (minimal 6 karakter)"
                minlength="6"
                required
            >

            <button type="submit" class="btn-add">
                Tambah Akun Karyawan
            </button>

        </form>

    </section>

    <section class="account-section">

        <h2>Daftar Akun Karyawan</h2>

        <div class="account-table-wrapper">

            <table class="account-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Status</th>
                        <th>Tanggal Dibuat</th>
                        <th>Pengelolaan Akun</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($daftarKaryawan)): ?>

                        <tr>
                            <td colspan="6">
                                Belum ada akun karyawan.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($daftarKaryawan as $index => $karyawan): ?>

                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= htmlspecialchars($karyawan['full_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($karyawan['username']) ?>
                                </td>

                                <td>
                                    <?php if ($karyawan['is_active']): ?>
                                        <span class="status-active">Aktif</span>
                                    <?php else: ?>
                                        <span class="status-inactive">Nonaktif</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= date('d-m-Y', strtotime($karyawan['created_at'])) ?>
                                </td>

                                <td>
                                    <div class="account-actions">

                                        <form method="POST">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                            <input type="hidden" name="action" value="edit">
                                            <input type="hidden" name="user_id"
                                                   value="<?= (int)$karyawan['user_id'] ?>">

                                            <input type="text" name="full_name"
                                                   value="<?= htmlspecialchars($karyawan['full_name']) ?>"
                                                   placeholder="Nama" required>

                                            <input type="text" name="username"
                                                   value="<?= htmlspecialchars($karyawan['username']) ?>"
                                                   placeholder="Username" required>

                                            <button type="submit" class="action-button btn-edit">
                                                Simpan
                                            </button>
                                        </form>

                                        <form method="POST">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                            <input type="hidden" name="action"
                                                   value="reset_password">

                                            <input type="hidden" name="user_id"
                                                   value="<?= (int)$karyawan['user_id'] ?>">

                                            <input type="password" name="password"
                                                   placeholder="Password baru"
                                                   minlength="6" required>

                                            <button type="submit" class="action-button btn-reset">
                                                Reset
                                            </button>
                                        </form>

                                        <form method="POST"
                                              onsubmit="return confirm('Yakin ingin mengubah status akun ini?');">

                                            <input type="hidden" name="csrf_token"
                                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                            <input type="hidden" name="action" value="toggle">

                                            <input type="hidden" name="user_id"
                                                   value="<?= (int)$karyawan['user_id'] ?>">

                                            <?php if ($karyawan['is_active']): ?>
                                                <button type="submit"
                                                        class="action-button btn-toggle">
                                                    Nonaktifkan Akun
                                                </button>
                                            <?php else: ?>
                                                <button type="submit"
                                                        class="action-button btn-activate">
                                                    Aktifkan Akun
                                                </button>
                                            <?php endif; ?>

                                        </form>

                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

</body>
</html>
