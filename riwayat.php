
<?php

require_once "admin_guard.php";
require_once "koneksi.php";

$database = new Database();
$conn = $database->getConnection();

// Filter tanggal
$tanggalMulai = $_GET['mulai'] ?? '';
$tanggalAkhir = $_GET['akhir'] ?? '';

$kondisi = [];
$parameter = [];

if ($tanggalMulai !== '') {
    $kondisi[] = "DATE(`timestamp`) >= ?";
    $parameter[] = $tanggalMulai;
}

if ($tanggalAkhir !== '') {
    $kondisi[] = "DATE(`timestamp`) <= ?";
    $parameter[] = $tanggalAkhir;
}

$where = '';

if (!empty($kondisi)) {
    $where = "WHERE " . implode(" AND ", $kondisi);
}

// Mengambil ringkasan transaksi
$sqlRingkasan = "
    SELECT
        COUNT(*) AS jumlah_transaksi,
        COALESCE(SUM(total), 0) AS total_penjualan
    FROM transactions
    $where
";

$stmtRingkasan = $conn->prepare($sqlRingkasan);
$stmtRingkasan->execute($parameter);
$ringkasan = $stmtRingkasan->fetch(PDO::FETCH_ASSOC);

// Mengambil daftar transaksi
$sqlTransaksi = "
    SELECT
        transaction_id,
        `timestamp`,
        subtotal,
        discount,
        total,
        paid,
        change_amount,
        is_member
    FROM transactions
    $where
    ORDER BY `timestamp` DESC
    LIMIT 100
";

$stmtTransaksi = $conn->prepare($sqlTransaksi);
$stmtTransaksi->execute($parameter);
$daftarTransaksi = $stmtTransaksi->fetchAll(PDO::FETCH_ASSOC);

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

    <title>Riwayat Transaksi - Smart Cafe POS</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/riwayat.css">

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

<div class="container">

    <header class="page-header">
        <div>
            <h1>Riwayat Transaksi</h1>
            <p>Daftar transaksi yang pernah dilakukan di Smart Cafe POS.</p>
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

    <section class="riwayat-ringkasan">

        <div class="riwayat-card">
            <span>Jumlah Transaksi</span>
            <strong>
                <?= number_format((int)$ringkasan['jumlah_transaksi'], 0, ',', '.') ?>
            </strong>
        </div>

        <div class="riwayat-card">
            <span>Total Penjualan</span>
            <strong>
                <?= rupiah($ringkasan['total_penjualan']) ?>
            </strong>
        </div>

    </section>

    <section class="riwayat-section">

        <div class="riwayat-heading">
            <h2>Daftar Transaksi</h2>
        </div>

        <form method="GET" action="riwayat.php" class="riwayat-filter">

            <div>
                <label for="mulai">Dari tanggal</label>
                <input
                    type="date"
                    id="mulai"
                    name="mulai"
                    value="<?= htmlspecialchars($tanggalMulai) ?>"
                >
            </div>

            <div>
                <label for="akhir">Sampai tanggal</label>
                <input
                    type="date"
                    id="akhir"
                    name="akhir"
                    value="<?= htmlspecialchars($tanggalAkhir) ?>"
                >
            </div>

            <button type="submit">Filter</button>

            <a href="riwayat.php" class="reset-filter">Reset</a>

        </form>

        <div class="riwayat-table-wrapper">

            <table class="riwayat-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>ID Transaksi</th>
                        <th>Tanggal</th>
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

                    <?php if (empty($daftarTransaksi)): ?>

                        <tr>
                            <td colspan="10" class="riwayat-kosong">
                                Belum ada transaksi pada periode tersebut.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($daftarTransaksi as $index => $transaksi): ?>

                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td>
                                    #<?= (int)$transaksi['transaction_id'] ?>
                                </td>

                                <td>
                                    <?= date(
                                        'd-m-Y H:i',
                                        strtotime($transaksi['timestamp'])
                                    ) ?>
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
                                    <a
                                        href="detail_transaksi.php?id=<?= (int)$transaksi['transaction_id'] ?>"
                                        class="btn-detail"
                                    >
                                        Lihat
                                    </a>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <p class="riwayat-catatan">
            Menampilkan maksimal 100 transaksi terbaru sesuai filter.
        </p>

    </section>

</div>

</body>
</html>
