
<?php

require_once "auth.php";
require_once "koneksi.php";

requireLogin();

// Karyawan tidak boleh logout selama masih memiliki shift aktif
if ($_SESSION['role'] === 'karyawan') {

    $database = new Database();
    $conn = $database->getConnection();

    $stmt = $conn->prepare(
        "SELECT shift_id
         FROM cashier_shifts
         WHERE user_id = ?
         AND status = 'open'
         LIMIT 1"
    );

    $stmt->execute([$_SESSION['user_id']]);

    $activeShift = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($activeShift) {
        $_SESSION['message'] =
            "Kamu harus menutup shift terlebih dahulu sebelum logout.";

        header("Location: dashboard_karyawan.php");
        exit;
    }
}

// Hapus seluruh data sesi
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

header("Location: login.php");
exit;
