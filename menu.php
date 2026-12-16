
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

$editItem = null;
$editId = $_GET['edit'] ?? '';

if ($editId !== '') {
    foreach ($daftarMenu as $item) {
        if ($item->getId() === $editId) {
            $editItem = $item;
            break;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Menu - Smart Cafe POS</title>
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
    <p>Manajemen Menu Cafe</p>
</header>

<nav class="main-nav">
    <a href="index.php">Kasir</a>
    <a href="menu.php" class="active">Manajemen Menu</a>
    <a href="stok.php">Manajemen Stok</a>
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

    <section class="menu-management-form">

        <h2><?= $editItem ? 'Edit Menu' : 'Tambah Menu Baru' ?></h2>

        <form action="proses/menu.php" method="POST">

            <input type="hidden" name="action"
                value="<?= $editItem ? 'update' : 'add' ?>">

            <div class="form-group">
                <label for="item_id">ID Menu</label>
                <input type="text" id="item_id" name="item_id"
                    maxlength="10" placeholder="Contoh: D03"
                    value="<?= $editItem ? htmlspecialchars($editItem->getId()) : '' ?>"
                    <?= $editItem ? 'readonly' : '' ?> required>
            </div>

            <div class="form-group">
                <label for="name">Nama Menu</label>
                <input type="text" id="name" name="name"
                    maxlength="100" placeholder="Masukkan nama menu"
                    value="<?= $editItem ? htmlspecialchars($editItem->getName()) : '' ?>"
                    required>
            </div>

            <div class="form-group">
                <label for="category">Kategori</label>
                <select id="category" name="category" required>
                    <option value="">Pilih Kategori</option>
                    <option value="Food" <?= ($editItem && $editItem->getCategory() == 'Food') ? 'selected' : '' ?>>Food</option>
                    <option value="Drink" <?= ($editItem && $editItem->getCategory() == 'Drink') ? 'selected' : '' ?>>Drink</option>
                    <option value="Merchandise" <?= ($editItem && $editItem->getCategory() == 'Merchandise') ? 'selected' : '' ?>>Merchandise</option>
                </select>
            </div>

            <div class="form-group">
                <label for="price">Harga (Rp)</label>
                <input type="number" id="price" name="price"
                    min="1" step="1" placeholder="Masukkan harga"
                    value="<?= $editItem ? htmlspecialchars($editItem->getPrice()) : '' ?>"
                    required>
            </div>

            <div class="form-group">
                <label for="stock">Stok</label>
                <input type="number" id="stock" name="stock"
                    min="0" step="1" placeholder="Masukkan stok"
                    value="<?= $editItem ? htmlspecialchars($editItem->getStock()) : '' ?>"
                    required>
            </div>

            <button type="submit" class="pay-button">
                <?= $editItem ? 'Simpan Perubahan' : 'Tambah Menu' ?>
            </button>

            <?php if ($editItem): ?>
                <a href="menu.php" class="cancel-link">Batal Edit</a>
            <?php endif; ?>

        </form>
    </section>

    <section class="menu-management-list">

        <h2>Daftar Menu Cafe</h2>

        <div class="menu-table-wrapper">
            <table class="menu-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Menu</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($daftarMenu as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item->getId()) ?></td>
                            <td><?= htmlspecialchars($item->getName()) ?></td>
                            <td><?= htmlspecialchars($item->getCategory()) ?></td>
                            <td>Rp <?= number_format($item->getPrice(), 0, ',', '.') ?></td>
                            <td><?= htmlspecialchars($item->getStock()) ?></td>

                            <td class="action-cell">
                                <a href="menu.php?edit=<?= urlencode($item->getId()) ?>"
                                   class="edit-button">Edit</a>

                                <form action="proses/menu.php" method="POST"
                                      onsubmit="return confirm('Yakin ingin menghapus menu ini?');">

                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="item_id"
                                           value="<?= htmlspecialchars($item->getId()) ?>">

                                    <button type="submit" class="remove-button">
                                        Hapus
                                    </button>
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
