
<?php

require_once "../admin_guard.php";
require_once "../koneksi.php";

$database = new Database();
$conn = $database->getConnection();

// Filter tanggal
$tanggalMulai = $_GET['mulai'] ?? date('Y-m-d');
$tanggalAkhir = $_GET['akhir'] ?? date('Y-m-d');

function tanggalValid($tanggal)
{
    if (!is_string($tanggal)) {
        return false;
    }

    $date = DateTime::createFromFormat('!Y-m-d', $tanggal);

    return $date && $date->format('Y-m-d') === $tanggal;
}

if (!tanggalValid($tanggalMulai) || !tanggalValid($tanggalAkhir)) {
    $tanggalMulai = date('Y-m-d');
    $tanggalAkhir = date('Y-m-d');
    $pesanError = "Format tanggal tidak valid.";
} elseif ($tanggalMulai > $tanggalAkhir) {
    $tanggalMulai = date('Y-m-d');
    $tanggalAkhir = date('Y-m-d');
    $pesanError = "Tanggal mulai tidak boleh melewati tanggal akhir.";
} else {
    $pesanError = '';
}

try {

    // Ringkasan penjualan
    $sqlRingkasan = "
        SELECT
            COUNT(*) AS jumlah_transaksi,
            COALESCE(SUM(subtotal), 0) AS total_subtotal,
            COALESCE(SUM(discount), 0) AS total_diskon,
            COALESCE(SUM(total), 0) AS total_pendapatan,
            COALESCE(SUM(paid), 0) AS total_uang_diterima,
            COALESCE(SUM(change_amount), 0) AS total_kembalian
        FROM transactions
        WHERE DATE(`timestamp`) BETWEEN ? AND ?
    ";

    $stmtRingkasan = $conn->prepare($sqlRingkasan);
    $stmtRingkasan->execute([$tanggalMulai, $tanggalAkhir]);
    $ringkasan = $stmtRingkasan->fetch(PDO::FETCH_ASSOC);

    // Daftar transaksi
    $sqlTransaksi = "
        SELECT *
        FROM transactions
        WHERE DATE(`timestamp`) BETWEEN ? AND ?
        ORDER BY `timestamp` DESC
    ";

    $stmtTransaksi = $conn->prepare($sqlTransaksi);
    $stmtTransaksi->execute([$tanggalMulai, $tanggalAkhir]);
    $daftarTransaksi = $stmtTransaksi->fetchAll(PDO::FETCH_ASSOC);

    // Detail barang setiap transaksi
    $detailTransaksi = [];

    if (count($daftarTransaksi) > 0) {

        $transactionIds = array_column($daftarTransaksi, 'transaction_id');

        $placeholder = implode(
            ',',
            array_fill(0, count($transactionIds), '?')
        );

        $sqlDetail = "
            SELECT
                transaction_id,
                item_id,
                item_name,
                quantity,
                price,
                line_total
            FROM transaction_details
            WHERE transaction_id IN ($placeholder)
            ORDER BY detail_id ASC
        ";

        $stmtDetail = $conn->prepare($sqlDetail);
        $stmtDetail->execute($transactionIds);

        while ($row = $stmtDetail->fetch(PDO::FETCH_ASSOC)) {
            $idTransaksi = $row['transaction_id'];

            if (!isset($detailTransaksi[$idTransaksi])) {
                $detailTransaksi[$idTransaksi] = [];
            }

            $detailTransaksi[$idTransaksi][] = $row;
        }
    }

    // Rekap penjualan berdasarkan nama menu
    $sqlMenu = "
        SELECT
            td.item_id,
            td.item_name,
            COALESCE(SUM(td.quantity), 0) AS total_item,
            COALESCE(SUM(td.line_total), 0) AS total_penjualan
        FROM transaction_details td
        INNER JOIN transactions t
            ON td.transaction_id = t.transaction_id
        WHERE DATE(t.`timestamp`) BETWEEN ? AND ?
        GROUP BY td.item_id, td.item_name
        ORDER BY total_item DESC, td.item_name ASC
    ";

    $stmtMenu = $conn->prepare($sqlMenu);
    $stmtMenu->execute([$tanggalMulai, $tanggalAkhir]);
    $rekapMenu = $stmtMenu->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Terjadi kesalahan saat mengambil laporan penjualan.");
}

// Format rupiah
function rupiah($angka)
{
    return "Rp " . number_format((float)$angka, 0, ',', '.');
}

// EKSPOR TXT
if (isset($_GET['export']) && $_GET['export'] === 'txt') {

    $namaFile = "laporan_penjualan_" .
        $tanggalMulai . "_sampai_" . $tanggalAkhir . ".txt";

    header("Content-Type: text/plain; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"$namaFile\"");

    echo "========================================\n";
    echo "          SMART CAFE POS\n";
    echo "          LAPORAN PENJUALAN\n";
    echo "========================================\n\n";

    echo "Periode       : $tanggalMulai sampai $tanggalAkhir\n";
    echo "Tanggal Cetak : " . date('d-m-Y H:i:s') . "\n\n";

    echo "RINGKASAN PENJUALAN\n";
    echo "----------------------------------------\n";
    echo "Jumlah Transaksi : " . $ringkasan['jumlah_transaksi'] . "\n";
    echo "Subtotal         : " . rupiah($ringkasan['total_subtotal']) . "\n";
    echo "Total Diskon     : " . rupiah($ringkasan['total_diskon']) . "\n";
    echo "Total Pendapatan : " . rupiah($ringkasan['total_pendapatan']) . "\n";
    echo "Uang Diterima    : " . rupiah($ringkasan['total_uang_diterima']) . "\n";
    echo "Total Kembalian  : " . rupiah($ringkasan['total_kembalian']) . "\n\n";

    echo "REKAP PENJUALAN PER MENU\n";
    echo "----------------------------------------\n";

    if (count($rekapMenu) > 0) {

        foreach ($rekapMenu as $menu) {

            echo "Nama Menu      : " . $menu['item_name'] . "\n";
            echo "Kode Menu      : " . $menu['item_id'] . "\n";
            echo "Jumlah Terjual : " . $menu['total_item'] . "\n";
            echo "Total Penjualan: " . rupiah($menu['total_penjualan']) . "\n";
            echo "----------------------------------------\n";
        }

    } else {
        echo "Belum ada penjualan pada periode ini.\n";
    }

    echo "\nRIWAYAT TRANSAKSI\n";
    echo "----------------------------------------\n";

    foreach ($daftarTransaksi as $transaksi) {

        echo "\nTransaksi #" . $transaksi['transaction_id'] . "\n";
        echo "Waktu      : " . $transaksi['timestamp'] . "\n";
        echo "Subtotal   : " . rupiah($transaksi['subtotal']) . "\n";
        echo "Diskon     : " . rupiah($transaksi['discount']) . "\n";
        echo "Total      : " . rupiah($transaksi['total']) . "\n";
        echo "Dibayar    : " . rupiah($transaksi['paid']) . "\n";
        echo "Kembalian  : " . rupiah($transaksi['change_amount']) . "\n";
        echo "Member     : " . ($transaksi['is_member'] ? 'Ya' : 'Tidak') . "\n";

        echo "Barang:\n";

        $idTransaksi = $transaksi['transaction_id'];

        if (isset($detailTransaksi[$idTransaksi])) {
            foreach ($detailTransaksi[$idTransaksi] as $detail) {
                echo "- " . $detail['item_name'];
                echo " (" . $detail['item_id'] . ")";
                echo " x" . $detail['quantity'];
                echo " = " . rupiah($detail['line_total']) . "\n";
            }
        }
    }

    echo "\n========================================\n";
    echo "          AKHIR LAPORAN\n";
    echo "========================================\n";

    exit;
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Laporan Penjualan - Smart Cafe POS</title>

    <link rel="stylesheet" href="../css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">

    <style>
        .nav-account {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-username {
            color: white;
            font-weight: bold;
            padding: 10px 14px;
            background: rgba(255,255,255,0.10);
            border-radius: 8px;
        }

        .logout-link {
            display: inline-block;
            color: white !important;
            background: #dc3545;
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 8px;
            font-weight: bold;
            transition: 0.2s;
        }

        .logout-link:hover {
            background: #b91c1c !important;
        }

        @media (max-width: 900px) {
            .nav-account {
                margin-left: 0;
            }
        }

        @media (max-width: 600px) {
            .nav-account {
                width: 100%;
                justify-content: center;
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>Smart Cafe POS</h1>
    <p>Laporan Penjualan Cafe</p>
</header>

<nav class="main-nav">
    <a href="../index.php">Kasir</a>
    <a href="../menu.php">Manajemen Menu</a>
    <a href="../stok.php">Manajemen Stok</a>
    <a href="laporan.php" class="active">Laporan Penjualan</a>
    <a href="../riwayat.php">Riwayat Transaksi</a>
    <a href="../akun_karyawan.php">Akun Karyawan</a>

    <div class="nav-account">
        <span class="nav-username">
            <?= htmlspecialchars($_SESSION['full_name']) ?> (Admin)
        </span>

        <a
            href="../logout.php"
            class="logout-link"
            onclick="return confirm('Apakah kamu yakin ingin logout?');"
        >
            Logout
        </a>
    </div>
</nav>

<main>

    <section class="report-section">

        <div class="report-heading">
            <div>
                <h2>Laporan Penjualan</h2>
                <p>
                    Periode:
                    <?= htmlspecialchars($tanggalMulai) ?>
                    sampai
                    <?= htmlspecialchars($tanggalAkhir) ?>
                </p>
            </div>
        </div>

        <?php if ($pesanError): ?>
            <div class="message">
                <?= htmlspecialchars($pesanError) ?>
            </div>
        <?php endif; ?>

        <!-- FILTER TANGGAL -->
        <div class="report-filter">

            <h3>Filter Periode Laporan</h3>

            <form action="laporan.php" method="GET">

                <div class="report-filter-fields">

                    <div>
                        <label for="mulai">Tanggal Mulai</label>
                        <input
                            type="date"
                            id="mulai"
                            name="mulai"
                            value="<?= htmlspecialchars($tanggalMulai) ?>"
                            required
                        >
                    </div>

                    <div>
                        <label for="akhir">Tanggal Akhir</label>
                        <input
                            type="date"
                            id="akhir"
                            name="akhir"
                            value="<?= htmlspecialchars($tanggalAkhir) ?>"
                            required
                        >
                    </div>

                    <button type="submit">Tampilkan Laporan</button>

                </div>

            </form>

            <a href="laporan.php" class="report-today-link">
                Lihat Laporan Hari Ini
            </a>

        </div>

        <!-- RINGKASAN -->
        <h3>Ringkasan Penjualan</h3>

        <div class="report-cards">

            <div class="report-card">
                <p>Jumlah Transaksi</p>
                <h2><?= number_format($ringkasan['jumlah_transaksi']) ?></h2>
            </div>

            <div class="report-card">
                <p>Total Subtotal</p>
                <h2><?= rupiah($ringkasan['total_subtotal']) ?></h2>
            </div>

            <div class="report-card">
                <p>Total Diskon</p>
                <h2><?= rupiah($ringkasan['total_diskon']) ?></h2>
            </div>

            <div class="report-card">
                <p>Total Pendapatan</p>
                <h2><?= rupiah($ringkasan['total_pendapatan']) ?></h2>
            </div>

        </div>

        <!-- REKAP MENU -->
        <h3>Rekap Penjualan per Menu</h3>

        <div class="report-table-wrapper">

            <table class="report-table">

                <thead>
                    <tr>
                        <th>Kode Menu</th>
                        <th>Nama Menu</th>
                        <th>Jumlah Terjual</th>
                        <th>Total Penjualan</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($rekapMenu as $menu): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($menu['item_id']) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars($menu['item_name']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= number_format($menu['total_item']) ?>
                            </td>

                            <td>
                                <?= rupiah($menu['total_penjualan']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (count($rekapMenu) === 0): ?>
                        <tr>
                            <td colspan="4">
                                Belum ada penjualan pada periode ini.
                            </td>
                        </tr>
                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <!-- RIWAYAT TRANSAKSI -->
        <div class="report-heading report-history-heading">

            <h3>Riwayat Transaksi</h3>

            <a
                href="laporan.php?mulai=<?= urlencode($tanggalMulai) ?>&akhir=<?= urlencode($tanggalAkhir) ?>&export=txt"
                class="export-button"
            >
                Export TXT
            </a>

        </div>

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
                        <th>Member</th>
                        <th>Detail</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($daftarTransaksi as $transaksi): ?>

                        <tr>

                            <td>
                                #<?= htmlspecialchars($transaksi['transaction_id']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($transaksi['timestamp']) ?>
                            </td>

                            <td><?= rupiah($transaksi['subtotal']) ?></td>

                            <td><?= rupiah($transaksi['discount']) ?></td>

                            <td>
                                <strong>
                                    <?= rupiah($transaksi['total']) ?>
                                </strong>
                            </td>

                            <td><?= rupiah($transaksi['paid']) ?></td>

                            <td><?= rupiah($transaksi['change_amount']) ?></td>

                            <td>
                                <?= $transaksi['is_member'] ? 'Ya' : 'Tidak' ?>
                            </td>

                            <td>
                                <details class="transaction-detail">

                                    <summary>Lihat Barang</summary>

                                    <?php
                                    $idTransaksi = $transaksi['transaction_id'];
                                    ?>

                                    <?php if (isset($detailTransaksi[$idTransaksi])): ?>

                                        <?php foreach ($detailTransaksi[$idTransaksi] as $detail): ?>

                                            <div class="detail-product">

                                                <strong>
                                                    <?= htmlspecialchars($detail['item_name']) ?>
                                                </strong>

                                                <p>
                                                    ID: <?= htmlspecialchars($detail['item_id']) ?>
                                                </p>

                                                <p>
                                                    Jumlah: <?= $detail['quantity'] ?>
                                                </p>

                                                <p>
                                                    Harga: <?= rupiah($detail['price']) ?>
                                                </p>

                                                <p>
                                                    Total: <?= rupiah($detail['line_total']) ?>
                                                </p>

                                            </div>

                                        <?php endforeach; ?>

                                    <?php else: ?>

                                        <p>Tidak ada detail barang.</p>

                                    <?php endif; ?>

                                </details>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (count($daftarTransaksi) === 0): ?>
                        <tr>
                            <td colspan="9">
                                Tidak ada transaksi pada periode ini.
                            </td>
                        </tr>
                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>
