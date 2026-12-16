
<?php

require_once "../admin_guard.php";
require_once "../koneksi.php";
require_once "../classes/CafePOS.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$cafe = new CafePOS($conn);

$uangDibayar = filter_var(
    $_POST['paid'] ?? null,
    FILTER_VALIDATE_FLOAT
);

if ($uangDibayar === false || $uangDibayar === null || $uangDibayar < 0) {
    $_SESSION['message'] = "Masukkan jumlah uang yang valid.";
    header("Location: ../index.php");
    exit;
}

if (empty($_SESSION['cart'])) {
    $_SESSION['message'] = "Keranjang masih kosong.";
    header("Location: ../index.php");
    exit;
}

$daftarMenu = $cafe->getAllMenu();

$menuById = [];

foreach ($daftarMenu as $item) {
    $menuById[$item->getId()] = $item;
}

$subtotal = 0;
$detailTransaksi = [];

foreach ($_SESSION['cart'] as $itemId => $qty) {

    if (!isset($menuById[$itemId])) {
        $_SESSION['message'] = "Ada menu yang tidak ditemukan.";
        header("Location: ../index.php");
        exit;
    }

    $item = $menuById[$itemId];

    if ($qty < 1 || $qty > $item->getStock()) {
        $_SESSION['message'] = "Stok " . $item->getName() . " tidak mencukupi.";
        header("Location: ../index.php");
        exit;
    }

    $harga = $item->getPrice();
    $lineTotal = $harga * $qty;

    $subtotal += $lineTotal;

    $detailTransaksi[] = [
        'item_id' => $item->getId(),
        'item_name' => $item->getName(),
        'quantity' => $qty,
        'price' => $harga,
        'line_total' => $lineTotal
    ];
}

// Diskon hanya untuk member sebesar 5%
$isMember = !empty($_SESSION['is_member']);

$diskonMember = $isMember
    ? $subtotal * 0.05
    : 0;

$total = $subtotal - $diskonMember;

if ($uangDibayar < $total) {
    $_SESSION['message'] = "Uang pembayaran kurang.";
    header("Location: ../index.php");
    exit;
}

$kembalian = $uangDibayar - $total;

// ID admin yang sedang login
$userId = (int) $_SESSION['user_id'];

try {

    $conn->beginTransaction();

    // Periksa dan kunci stok menu
    $stmtStok = $conn->prepare(
        "SELECT stock FROM menu WHERE item_id = ? FOR UPDATE"
    );

    $stmtUpdateStok = $conn->prepare(
        "UPDATE menu SET stock = stock - ? WHERE item_id = ?"
    );

    foreach ($detailTransaksi as $detail) {

        $stmtStok->execute([$detail['item_id']]);
        $stokTersedia = $stmtStok->fetchColumn();

        if ($stokTersedia === false || $stokTersedia < $detail['quantity']) {
            throw new Exception(
                "Stok " . $detail['item_name'] . " tidak mencukupi."
            );
        }

        $stmtUpdateStok->execute([
            $detail['quantity'],
            $detail['item_id']
        ]);
    }

    // Simpan transaksi utama beserta akun admin
    // shift_id belum digunakan untuk transaksi admin
    $stmtTransaksi = $conn->prepare(
        "INSERT INTO transactions
        (
            user_id,
            shift_id,
            timestamp,
            subtotal,
            discount,
            total,
            paid,
            change_amount,
            is_member
        )
        VALUES (?, NULL, NOW(), ?, ?, ?, ?, ?, ?)"
    );

    $stmtTransaksi->execute([
        $userId,
        $subtotal,
        $diskonMember,
        $total,
        $uangDibayar,
        $kembalian,
        $isMember ? 1 : 0
    ]);

    $transactionId = $conn->lastInsertId();

    // Simpan detail transaksi
    $stmtDetail = $conn->prepare(
        "INSERT INTO transaction_details
        (transaction_id, item_id, item_name, quantity, price, line_total)
        VALUES (?, ?, ?, ?, ?, ?)"
    );

    foreach ($detailTransaksi as $detail) {

        $stmtDetail->execute([
            $transactionId,
            $detail['item_id'],
            $detail['item_name'],
            $detail['quantity'],
            $detail['price'],
            $detail['line_total']
        ]);
    }

    $conn->commit();

    // Kosongkan keranjang setelah transaksi berhasil
    $_SESSION['cart'] = [];
    $_SESSION['is_member'] = false;

    $_SESSION['last_receipt'] = [
        'transaction_id' => $transactionId,
        'subtotal' => $subtotal,
        'discount' => $diskonMember,
        'total' => $total,
        'paid' => $uangDibayar,
        'change' => $kembalian,
        'details' => $detailTransaksi
    ];

    header("Location: ../struk.php");
    exit;

} catch (Exception $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    $_SESSION['message'] = "Transaksi gagal: " . $e->getMessage();

    header("Location: ../index.php");
    exit;
}
