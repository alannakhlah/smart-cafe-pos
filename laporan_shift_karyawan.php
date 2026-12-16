
<?php
require_once "auth.php";
require_once "koneksi.php";

requireRole(['karyawan']);

$database = new Database();
$conn = $database->getConnection();

$userId = (int) $_SESSION['user_id'];

// Ambil shift yang sudah ditutup
$stmtShift = $conn->prepare(
    "SELECT *
     FROM cashier_shifts
     WHERE user_id = ?
     AND status = 'closed'
     ORDER BY closed_at DESC"
);
$stmtShift->execute([$userId]);
$shifts = $stmtShift->fetchAll(PDO::FETCH_ASSOC);

$selectedShift = null;
$shiftId = isset($_GET['shift_id']) ? (int) $_GET['shift_id'] : 0;

// Pilih shift berdasarkan ID atau gunakan shift terakhir
if (!empty($shifts)) {
    foreach ($shifts as $shift) {
        if ($shiftId > 0 && (int)$shift['shift_id'] === $shiftId) {
            $selectedShift = $shift;
            break;
        }
    }

    if ($shiftId === 0) {
        $selectedShift = $shifts[0];
    }
}

function rupiahLaporan($angka)
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

$totalTransaksi = 0;
$totalPenjualan = 0;
$totalTunaiSistem = 0;
$saldoAkhirSistem = 0;
$selisih = 0;
$produkTerjual = [];
$daftarTransaksi = [];

if ($selectedShift) {

    $shiftId = (int) $selectedShift['shift_id'];

    // Ringkasan transaksi shift
    $stmtSummary = $conn->prepare(
        "SELECT
            COUNT(*) AS total_transaksi,
            COALESCE(SUM(total), 0) AS total_penjualan
         FROM transactions
         WHERE shift_id = ?
         AND user_id = ?"
    );

    $stmtSummary->execute([$shiftId, $userId]);
    $summary = $stmtSummary->fetch(PDO::FETCH_ASSOC);

    $totalTransaksi = (int) $summary['total_transaksi'];
    $totalPenjualan = (float) $summary['total_penjualan'];

    // Seluruh transaksi diasumsikan dibayar tunai
    $totalTunaiSistem = $totalPenjualan;

    $saldoAkhirSistem =
        (float) $selectedShift['opening_cash'] +
        $totalTunaiSistem;

    $selisih =
        (float) $selectedShift['closing_cash_actual'] -
        $saldoAkhirSistem;

    // Rekap produk yang terjual
    $stmtProduk = $conn->prepare(
        "SELECT
            td.item_id,
            td.item_name,
            SUM(td.quantity) AS total_qty,
            td.price,
            SUM(td.line_total) AS total_penjualan
         FROM transaction_details td
         INNER JOIN transactions t
            ON td.transaction_id = t.transaction_id
         WHERE t.shift_id = ?
         AND t.user_id = ?
         GROUP BY td.item_id, td.item_name, td.price
         ORDER BY total_qty DESC"
    );

    $stmtProduk->execute([$shiftId, $userId]);
    $produkTerjual = $stmtProduk->fetchAll(PDO::FETCH_ASSOC);

    // Daftar transaksi
    $stmtTransaksi = $conn->prepare(
        "SELECT
            transaction_id,
            timestamp,
            subtotal,
            discount,
            total,
            paid,
            change_amount
         FROM transactions
         WHERE shift_id = ?
         AND user_id = ?
         ORDER BY timestamp ASC"
    );

    $stmtTransaksi->execute([$shiftId, $userId]);
    $daftarTransaksi = $stmtTransaksi->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Laporan Shift - Smart Cafe POS</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        .report-section {
            background: white;
            padding: 24px;
            border-radius: 12px;
            margin-bottom: 22px;
        }

        .report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 16px;
            margin-bottom: 22px;
        }

        .report-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
        }

        .report-card h3 {
            font-size: 14px;
            color: #64748b;
            margin: 0 0 12px;
        }

        .report-card strong {
            font-size: 21px;
            color: #166534;
        }

        .report-table-wrapper {
            overflow-x: auto;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        .report-table th,
        .report-table td {
            padding: 13px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
        }

        .report-table th {
            background: #f1f5f9;
        }

        .shift-select {
            width: 100%;
            max-width: 450px;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
            margin-top: 10px;
        }

        .back-link {
            display: inline-block;
            padding: 10px 17px;
            background: #198754;
            color: white;
            border-radius: 7px;
            text-decoration: none;
            margin-bottom: 20px;
        }

        .difference {
            font-size: 21px;
            font-weight: bold;
        }

        .positive {
            color: #198754;
        }

        .negative {
            color: #dc3545;
        }

        .empty-message {
            background: #fff7ed;
            padding: 20px;
            border-radius: 8px;
            color: #9a3412;
        }

        @media print {
            .main-nav,
            .back-link,
            .shift-select,
            .no-print {
                display: none !important;
            }

            body {
                background: white;
            }

            .report-section,
            .report-card {
                break-inside: avoid;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <header class="page-header">
        <h1>Laporan Penjualan Per Shift</h1>
        <p>Rekap penjualan dan kas karyawan.</p>
    </header>

    <nav class="main-nav">
        <span>
            <?= htmlspecialchars($_SESSION['full_name']) ?>
            (Karyawan)
        </span>
    </nav>

    <a href="dashboard_karyawan.php" class="back-link no-print">
        &larr; Kembali ke Dashboard
    </a>

    <section class="report-section">
        <h2>Pilih Shift</h2>

        <?php if (empty($shifts)): ?>

            <div class="empty-message">
                Belum ada shift yang ditutup.
                Laporan akan tersedia setelah kamu menutup shift.
            </div>

        <?php else: ?>

            <form method="GET">
                <label for="shift_id">
                    Pilih riwayat shift:
                </label>

                <select
                    name="shift_id"
                    id="shift_id"
                    class="shift-select"
                    onchange="this.form.submit()"
                >
                    <?php foreach ($shifts as $shift): ?>
                        <option
                            value="<?= (int)$shift['shift_id'] ?>"
                            <?= (int)$selectedShift['shift_id'] === (int)$shift['shift_id'] ? 'selected' : '' ?>
                        >
                            Shift #<?= (int)$shift['shift_id'] ?>
                            -
                            <?= date('d-m-Y H:i', strtotime($shift['opened_at'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>

        <?php endif; ?>
    </section>

    <?php if ($selectedShift): ?>

        <section class="report-section">
            <h2>Informasi Shift</h2>

            <p>
                <strong>Nomor Shift:</strong>
                #<?= (int)$selectedShift['shift_id'] ?>
            </p>

            <p>
                <strong>Waktu Buka:</strong>
                <?= date('d-m-Y H:i', strtotime($selectedShift['opened_at'])) ?>
            </p>

            <p>
                <strong>Waktu Tutup:</strong>
                <?= date('d-m-Y H:i', strtotime($selectedShift['closed_at'])) ?>
            </p>
        </section>

        <h2>Ringkasan Penjualan</h2>

        <div class="report-grid">

            <div class="report-card">
                <h3>Jumlah Transaksi</h3>
                <strong><?= $totalTransaksi ?> transaksi</strong>
            </div>

            <div class="report-card">
                <h3>Total Penjualan</h3>
                <strong><?= rupiahLaporan($totalPenjualan) ?></strong>
            </div>

            <div class="report-card">
                <h3>Modal Awal</h3>
                <strong>
                    <?= rupiahLaporan($selectedShift['opening_cash']) ?>
                </strong>
            </div>

            <div class="report-card">
                <h3>Total Tunai Sistem</h3>
                <strong><?= rupiahLaporan($totalTunaiSistem) ?></strong>
            </div>

            <div class="report-card">
                <h3>Saldo Akhir Sistem</h3>
                <strong><?= rupiahLaporan($saldoAkhirSistem) ?></strong>
            </div>

            <div class="report-card">
                <h3>Uang Tunai Aktual</h3>
                <strong>
                    <?= rupiahLaporan($selectedShift['closing_cash_actual']) ?>
                </strong>
            </div>

            <div class="report-card">
                <h3>Selisih Kas</h3>

                <div class="difference <?= $selisih >= 0 ? 'positive' : 'negative' ?>">
                    <?= rupiahLaporan($selisih) ?>
                </div>

                <small>
                    <?php
                    if ($selisih > 0) {
                        echo 'Kas lebih.';
                    } elseif ($selisih < 0) {
                        echo 'Kas kurang.';
                    } else {
                        echo 'Kas sesuai.';
                    }
                    ?>
                </small>
            </div>

        </div>

        <section class="report-section">
            <h2>Rekap Produk Terjual</h2>

            <div class="report-table-wrapper">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>ID Menu</th>
                            <th>Nama Produk</th>
                            <th>Harga</th>
                            <th>Jumlah</th>
                            <th>Total</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($produkTerjual)): ?>

                        <tr>
                            <td colspan="6">
                                Belum ada produk yang terjual.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php $no = 1; ?>

                        <?php foreach ($produkTerjual as $produk): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($produk['item_id']) ?></td>
                                <td><?= htmlspecialchars($produk['item_name']) ?></td>
                                <td><?= rupiahLaporan($produk['price']) ?></td>
                                <td><?= (int)$produk['total_qty'] ?></td>
                                <td><?= rupiahLaporan($produk['total_penjualan']) ?></td>
                            </tr>
                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>
        </section>

        <section class="report-section">
            <h2>Riwayat Transaksi Shift</h2>

            <div class="report-table-wrapper">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>ID Transaksi</th>
                            <th>Waktu</th>
                            <th>Subtotal</th>
                            <th>Diskon</th>
                            <th>Total</th>
                            <th>Dibayar</th>
                            <th>Kembalian</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($daftarTransaksi)): ?>

                        <tr>
                            <td colspan="7">
                                Belum ada transaksi pada shift ini.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($daftarTransaksi as $transaksi): ?>
                            <tr>
                                <td>
                                    #<?= (int)$transaksi['transaction_id'] ?>
                                </td>

                                <td>
                                    <?= date('d-m-Y H:i', strtotime($transaksi['timestamp'])) ?>
                                </td>

                                <td>
                                    <?= rupiahLaporan($transaksi['subtotal']) ?>
                                </td>

                                <td>
                                    <?= rupiahLaporan($transaksi['discount']) ?>
                                </td>

                                <td>
                                    <?= rupiahLaporan($transaksi['total']) ?>
                                </td>

                                <td>
                                    <?= rupiahLaporan($transaksi['paid']) ?>
                                </td>

                                <td>
                                    <?= rupiahLaporan($transaksi['change_amount']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>
        </section>

        <div class="no-print" style="margin-bottom:30px;">
            <button
                type="button"
                onclick="window.print()"
                style="padding:12px 22px;background:#198754;color:white;border:0;border-radius:7px;cursor:pointer;"
            >
                Cetak Laporan
            </button>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
