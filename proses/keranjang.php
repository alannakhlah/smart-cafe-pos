
<?php

require_once "../auth.php";
require_once "../koneksi.php";
require_once "../classes/CafePOS.php";

requireLogin();

// Tentukan halaman kasir berdasarkan role
if ($_SESSION['role'] === 'admin') {
    $halamanKasir = "../index.php";
} elseif ($_SESSION['role'] === 'karyawan') {
    $halamanKasir = "../kasir_karyawan.php";
} else {
    http_response_code(403);
    exit("Akses ditolak.");
}

// Karyawan wajib memiliki shift aktif
if ($_SESSION['role'] === 'karyawan') {

    $database = new Database();
    $conn = $database->getConnection();

    $stmtShift = $conn->prepare(
        "SELECT shift_id
         FROM cashier_shifts
         WHERE user_id = ?
         AND status = 'open'
         LIMIT 1"
    );

    $stmtShift->execute([$_SESSION['user_id']]);

    if (!$stmtShift->fetch()) {
        $_SESSION['message'] = "Kamu harus membuka shift terlebih dahulu.";
        header("Location: ../dashboard_karyawan.php");
        exit;
    }

} else {

    $database = new Database();
    $conn = $database->getConnection();
}

$cafe = new CafePOS($conn);
$daftarMenu = $cafe->getAllMenu();

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (!isset($_SESSION['is_member'])) {
    $_SESSION['is_member'] = false;
}

$action = $_POST['action'] ?? '';

if ($action === 'add') {

    $itemId = $_POST['item_id'] ?? '';
    $qty = filter_var(
        $_POST['quantity'] ?? 0,
        FILTER_VALIDATE_INT
    );

    if (!$qty || $qty < 1) {

        $_SESSION['message'] =
            "Jumlah harus berupa angka minimal 1.";

        header("Location: $halamanKasir");
        exit;
    }

    $itemDipilih = null;

    foreach ($daftarMenu as $item) {
        if ((string)$item->getId() === (string)$itemId) {
            $itemDipilih = $item;
            break;
        }
    }

    if (!$itemDipilih) {

        $_SESSION['message'] = "Menu tidak ditemukan.";

    } else {

        $jumlahLama = (int)($_SESSION['cart'][$itemId] ?? 0);
        $jumlahBaru = $jumlahLama + $qty;

        if ($jumlahBaru > $itemDipilih->getStock()) {

            $_SESSION['message'] =
                "Stok tidak mencukupi. Stok tersedia: "
                . $itemDipilih->getStock();

        } else {

            $_SESSION['cart'][$itemId] = $jumlahBaru;

            $_SESSION['message'] =
                $itemDipilih->getName()
                . " berhasil ditambahkan ke keranjang.";
        }
    }

} elseif ($action === 'remove') {

    $itemId = $_POST['item_id'] ?? '';

    unset($_SESSION['cart'][$itemId]);

    $_SESSION['message'] =
        "Menu berhasil dihapus dari keranjang.";

} elseif ($action === 'clear') {

    $_SESSION['cart'] = [];

    $_SESSION['message'] =
        "Keranjang berhasil dikosongkan.";

} elseif ($action === 'member') {

    $_SESSION['is_member'] =
        isset($_POST['is_member']);

} else {

    $_SESSION['message'] =
        "Permintaan tidak dikenali.";
}

header("Location: $halamanKasir");
exit;
