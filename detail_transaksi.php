
<?php
require_once "admin_guard.php";
require_once "koneksi.php";

$database = new Database();
$conn = $database->getConnection();

$transactionId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$transactionId || $transactionId < 1) {
    die("ID transaksi tidak valid.");
}

// Mengambil data transaksi
$sql = "SELECT * FROM transactions WHERE transaction_id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$transactionId]);
$transaksi = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaksi) {
    die("Data transaksi tidak ditemukan.");
}

// Mengambil detail barang transaksi
$sqlDetail = "
    SELECT item_name, quantity, price, line_total
    FROM transaction_details
    WHERE transaction_id = ?
    ORDER BY detail_id ASC
";

$stmtDetail = $conn->prepare($sqlDetail);
$stmtDetail->execute([$transactionId]);
$daftarDetail = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);

function rupiah($angka)
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Transaksi - Smart Cafe POS</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/riwayat.css">

    <style>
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

        .logout-link:hover {
            background: #bb2d3b;
        }

        @media (max-width: 768px) {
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
            <h1>Detail Transaksi</h1>
            <p>Informasi lengkap transaksi Smart Cafe POS.</p>
        </div>
    </header>

    <nav class="main-nav">
        <a href="index.php">Kasir</a>
        <a href="menu.php">Manajemen Menu</a>
        <a href="stok.php">Manajemen Stok</a>
        <a href="proses/laporan.php">Laporan Penjualan</a>
        <a href="riwayat.php" class="active">Riwayat Transaksi</a>
        <a href="akun_karyawan.php">Akun Karyawan</a>

        <div class="nav-account">
            <span class="nav-username">
                <?= htmlspecialchars($_SESSION['full_name']) ?> (Admin)
            </span>

            <a
                href="logout.php"
                class="logout-link"
                onclick="return confirm('Apakah kamu yakin ingin logout?');"
            >
                Logout
            </a>
        </div>
    </nav>

    <section class="riwayat-section">

        <h2>Transaksi #<?= (int)$transaksi['transaction_id'] ?></h2>

        <p>
            <strong>Tanggal:</strong>
            <?= date('d-m-Y H:i:s', strtotime($transaksi['timestamp'])) ?>
        </p>

        <p>
            <strong>Status Member:</strong>
            <?= $transaksi['is_member'] ? 'Ya' : 'Tidak' ?>
        </p>

        <hr>

        <h3>Barang yang Dibeli</h3>

        <div class="riwayat-table-wrapper">
            <table class="riwayat-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Barang</th>
                        <th>Harga</th>
                        <th>Jumlah</th>
                        <th>Total</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($daftarDetail as $index => $detail): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= htmlspecialchars($detail['item_name']) ?></td>
                            <td><?= rupiah($detail['price']) ?></td>
                            <td><?= (int)$detail['quantity'] ?></td>
                            <td><?= rupiah($detail['line_total']) ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($daftarDetail)): ?>
                        <tr>
                            <td colspan="5" class="riwayat-kosong">
                                Detail barang tidak ditemukan.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <hr>

        <div class="detail-total">
            <p>Subtotal: <strong><?= rupiah($transaksi['subtotal']) ?></strong></p>
            <p>Diskon: <strong><?= rupiah($transaksi['discount']) ?></strong></p>
            <p>Total: <strong><?= rupiah($transaksi['total']) ?></strong></p>
            <p>Dibayar: <strong><?= rupiah($transaksi['paid']) ?></strong></p>
            <p>Kembalian: <strong><?= rupiah($transaksi['change_amount']) ?></strong></p>
        </div>

        <div class="detail-actions">
            <a href="riwayat.php" class="reset-filter">Kembali ke Riwayat</a>
            <button onclick="window.print()" class="btn-detail">Cetak Detail</button>
        </div>

    </section>

</div>

</body>
</html>
