
<?php

require_once "../auth.php";
require_once "../koneksi.php";
require_once "../classes/CafePOS.php";

requireRole(['karyawan']);

file_put_contents(
    __DIR__ . "/debug_pembayaran.txt",
    date("Y-m-d H:i:s") . " - File pembayaran dijalankan\n",
    FILE_APPEND
);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../kasir_karyawan.php");
    exit;
}

$conn = null;

try {

    $database = new Database();
    $conn = $database->getConnection();

    $cafe = new CafePOS($conn);

    $uangDibayar = filter_var(
        $_POST['paid'] ?? null,
        FILTER_VALIDATE_FLOAT
    );

    if (
        $uangDibayar === false ||
        $uangDibayar === null ||
        $uangDibayar < 0
    ) {
        throw new Exception("Masukkan jumlah uang yang valid.");
    }

    if (empty($_SESSION['cart'])) {
        throw new Exception("Keranjang masih kosong.");
    }

    $userId = (int) $_SESSION['user_id'];

    // Periksa shift aktif
    $stmtShift = $conn->prepare(
        "SELECT shift_id
         FROM cashier_shifts
         WHERE user_id = ?
         AND status = 'open'
         LIMIT 1"
    );

    $stmtShift->execute([$userId]);
    $shiftId = $stmtShift->fetchColumn();

    if (!$shiftId) {
        $_SESSION['message'] = "Kamu belum membuka shift.";
        header("Location: ../dashboard_karyawan.php");
        exit;
    }

    $shiftId = (int) $shiftId;

    // Ambil semua menu
    $daftarMenu = $cafe->getAllMenu();

    $menuById = [];

    foreach ($daftarMenu as $item) {
        $menuById[(string) $item->getId()] = $item;
    }

    $subtotal = 0;
    $detailTransaksi = [];

    foreach ($_SESSION['cart'] as $itemId => $qty) {

        // ID menu dipertahankan sebagai teks
        $itemId = (string) $itemId;
        $qty = (int) $qty;

        if (!isset($menuById[$itemId])) {
            throw new Exception(
                "Menu dengan ID " . $itemId . " tidak ditemukan."
            );
        }

        $item = $menuById[$itemId];

        if ($qty < 1 || $qty > $item->getStock()) {
            throw new Exception(
                "Stok " . $item->getName() . " tidak mencukupi."
            );
        }

        $harga = $item->getPrice();
        $lineTotal = $harga * $qty;

        $subtotal += $lineTotal;

        $detailTransaksi[] = [
            'item_id' => $itemId,
            'item_name' => $item->getName(),
            'quantity' => $qty,
            'price' => $harga,
            'line_total' => $lineTotal
        ];
    }

    // Diskon member 5%
    $isMember = !empty($_SESSION['is_member']);

    $diskonMember = $isMember
        ? $subtotal * 0.05
        : 0;

    $total = $subtotal - $diskonMember;

    if ($uangDibayar < $total) {
        throw new Exception("Uang pembayaran kurang.");
    }

    $kembalian = $uangDibayar - $total;

    $conn->beginTransaction();

    // Kunci shift
    $stmtShiftLock = $conn->prepare(
        "SELECT shift_id
         FROM cashier_shifts
         WHERE shift_id = ?
         AND user_id = ?
         AND status = 'open'
         FOR UPDATE"
    );

    $stmtShiftLock->execute([$shiftId, $userId]);

    if (!$stmtShiftLock->fetchColumn()) {
        throw new Exception(
            "Shift sudah ditutup. Periksa dashboard shift."
        );
    }

    // Periksa dan kunci stok
    $stmtStok = $conn->prepare(
        "SELECT stock
         FROM menu
         WHERE item_id = ?
         FOR UPDATE"
    );

    $stmtUpdateStok = $conn->prepare(
        "UPDATE menu
         SET stock = stock - ?
         WHERE item_id = ?"
    );

    foreach ($detailTransaksi as $detail) {

        $stmtStok->execute([$detail['item_id']]);
        $stokTersedia = $stmtStok->fetchColumn();

        if (
            $stokTersedia === false ||
            $stokTersedia < $detail['quantity']
        ) {
            throw new Exception(
                "Stok " . $detail['item_name'] .
                " tidak mencukupi."
            );
        }

        $stmtUpdateStok->execute([
            $detail['quantity'],
            $detail['item_id']
        ]);
    }

    // Simpan transaksi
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
        VALUES (?, ?, NOW(), ?, ?, ?, ?, ?, ?)"
    );

    $stmtTransaksi->execute([
        $userId,
        $shiftId,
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
        (
            transaction_id,
            item_id,
            item_name,
            quantity,
            price,
            line_total
        )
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

    // Simpan data struk
    $_SESSION['last_receipt'] = [
        'transaction_id' => $transactionId,
        'subtotal' => $subtotal,
        'discount' => $diskonMember,
        'total' => $total,
        'paid' => $uangDibayar,
        'change' => $kembalian,
        'details' => $detailTransaksi
    ];

    // Kosongkan keranjang
    $_SESSION['cart'] = [];
    $_SESSION['is_member'] = false;

    file_put_contents(
        __DIR__ . "/debug_pembayaran.txt",
        date("Y-m-d H:i:s") .
        " - Transaksi berhasil. ID: " .
        $transactionId . "\n",
        FILE_APPEND
    );

    header("Location: ../struk_karyawan.php");
    exit;

} catch (Throwable $e) {

    if ($conn && $conn->inTransaction()) {
        $conn->rollBack();
    }

    $_SESSION['message'] =
        "Transaksi gagal: " . $e->getMessage();

    file_put_contents(
        __DIR__ . "/debug_pembayaran.txt",
        date("Y-m-d H:i:s") .
        " - ERROR: " . $e->getMessage() . "\n",
        FILE_APPEND
    );

    header("Location: ../kasir_karyawan.php");
    exit;
}
