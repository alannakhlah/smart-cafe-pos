
<?php

require_once "auth.php";
require_once "koneksi.php";

requireRole(['karyawan']);

// Periksa apakah data struk tersedia
if (!isset($_SESSION['last_receipt'])) {
    header("Location: dashboard_karyawan.php");
    exit;
}

$receipt = $_SESSION['last_receipt'];

$transactionId = (int) $receipt['transaction_id'];
$subtotal = $receipt['subtotal'];
$discount = $receipt['discount'];
$total = $receipt['total'];
$paid = $receipt['paid'];
$change = $receipt['change'];
$details = $receipt['details'];

// Ambil tanggal transaksi dan pastikan transaksi milik karyawan
$database = new Database();
$conn = $database->getConnection();

$stmt = $conn->prepare(
    "SELECT timestamp
     FROM transactions
     WHERE transaction_id = ?
     AND user_id = ?
     AND shift_id IS NOT NULL
     LIMIT 1"
);

$stmt->execute([
    $transactionId,
    $_SESSION['user_id']
]);

$transaction = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaction) {
    unset($_SESSION['last_receipt']);
    header("Location: dashboard_karyawan.php");
    exit;
}

$tanggalTransaksi = date(
    "d-m-Y H:i:s",
    strtotime($transaction['timestamp'])
);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Struk Pembayaran - Smart Cafe POS</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<main class="receipt-page">

    <div class="receipt">

        <div class="receipt-header">
            <h1>SMART CAFE</h1>
            <p>Struk Pembayaran</p>
            <p>Terima kasih telah berbelanja!</p>
        </div>

        <hr>

        <div class="receipt-info">
            <p>
                <span>ID Transaksi</span>
                <strong>#<?= htmlspecialchars((string)$transactionId) ?></strong>
            </p>

            <p>
                <span>Tanggal</span>
                <strong><?= htmlspecialchars($tanggalTransaksi) ?></strong>
            </p>
        </div>

        <hr>

        <h3>Detail Pesanan</h3>

        <table class="receipt-table">

            <thead>
                <tr>
                    <th>Menu</th>
                    <th>Qty</th>
                    <th>Total</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($details as $item): ?>

                    <tr>
                        <td>
                            <?= htmlspecialchars($item['item_name']) ?>
                        </td>

                        <td>
                            <?= (int)$item['quantity'] ?>
                        </td>

                        <td>
                            Rp <?= number_format((float)$item['line_total'], 0, ',', '.') ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

        <hr>

        <div class="receipt-summary">

            <p>
                Subtotal:
                <strong>
                    Rp <?= number_format((float)$subtotal, 0, ',', '.') ?>
                </strong>
            </p>

            <p>
                Total Diskon:
                <strong>
                    Rp <?= number_format((float)$discount, 0, ',', '.') ?>
                </strong>
            </p>

            <p>
                Total Bayar:
                <strong>
                    Rp <?= number_format((float)$total, 0, ',', '.') ?>
                </strong>
            </p>

            <p>
                Uang Diterima:
                <strong>
                    Rp <?= number_format((float)$paid, 0, ',', '.') ?>
                </strong>
            </p>

            <p class="change">
                Kembalian:
                <strong>
                    Rp <?= number_format((float)$change, 0, ',', '.') ?>
                </strong>
            </p>

        </div>

        <hr>

        <div class="receipt-footer">
            <p>Terima kasih atas kunjungan Anda.</p>
            <p>Smart Cafe POS</p>
        </div>

        <div class="receipt-actions">

            <button onclick="window.print()" class="print-button">
                Cetak Struk
            </button>

            <a href="kasir_karyawan.php" class="back-button">
                Kembali ke Kasir
            </a>

        </div>

    </div>

</main>

</body>
</html>
