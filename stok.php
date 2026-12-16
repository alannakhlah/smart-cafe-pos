
<?php

require_once "admin_guard.php";

require_once "koneksi.php";
require_once "classes/CafePOS.php";

$database = new Database();
$conn = $database->getConnection();

$cafe = new CafePOS($conn);
$daftarMenu = $cafe->getAllMenu();

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Stok - Smart Cafe POS</title>
    <link rel="stylesheet" href="css/style.css">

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
    <p>Manajemen Stok Barang</p>
</header>

<nav class="main-nav">
    <a href="index.php">Kasir</a>
    <a href="menu.php">Manajemen Menu</a>
    <a href="stok.php" class="active">Manajemen Stok</a>
    <a href="proses/laporan.php">Laporan Penjualan</a>
    <a href="riwayat.php">Riwayat Transaksi</a>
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

<main>

    <?php if ($message): ?>
        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <section class="stock-management">

        <h2>Daftar Stok Menu</h2>

        <p class="stock-description">
            Tambahkan jumlah stok barang melalui formulir pada setiap menu.
        </p>

        <div class="stock-table-wrapper">
            <table class="stock-table">

                <thead>
                    <tr>
                        <th>ID Menu</th>
                        <th>Nama Menu</th>
                        <th>Kategori</th>
                        <th>Stok Saat Ini</th>
                        <th>Status</th>
                        <th>Tambah Stok</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($daftarMenu as $item): ?>
                        <tr>

                            <td><?= htmlspecialchars($item->getId()) ?></td>

                            <td><?= htmlspecialchars($item->getName()) ?></td>

                            <td><?= htmlspecialchars($item->getCategory()) ?></td>

                            <td>
                                <strong><?= (int)$item->getStock() ?></strong>
                            </td>

                            <td>
                                <?php if ($item->getStock() <= 0): ?>
                                    <span class="stock-status stock-empty">Habis</span>
                                <?php elseif ($item->getStock() <= 5): ?>
                                    <span class="stock-status stock-low">Stok Menipis</span>
                                <?php else: ?>
                                    <span class="stock-status stock-safe">Tersedia</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <form action="proses/stok.php"
                                      method="POST"
                                      class="stock-form">

                                    <input type="hidden" name="item_id"
                                           value="<?= htmlspecialchars($item->getId()) ?>">

                                    <input type="number" name="quantity"
                                           min="1" step="1"
                                           placeholder="Jumlah" required>

                                    <button type="submit">Tambah</button>
                                </form>
                            </td>

                        </tr>
                    <?php endforeach; ?>

                    <?php if (count($daftarMenu) === 0): ?>
                        <tr>
                            <td colspan="6">Belum ada menu.</td>
                        </tr>
                    <?php endif; ?>

                </tbody>

            </table>
        </div>

    </section>

</main>

</body>
</html>
