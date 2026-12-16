
<?php

require_once "auth.php";
require_once "koneksi.php";
require_once "classes/CafePOS.php";

requireRole(['karyawan']);

$database = new Database();
$conn = $database->getConnection();

// Pastikan karyawan memiliki shift aktif
$stmtShift = $conn->prepare(
    "SELECT *
     FROM cashier_shifts
     WHERE user_id = ?
     AND status = 'open'
     LIMIT 1"
);

$stmtShift->execute([$_SESSION['user_id']]);
$activeShift = $stmtShift->fetch(PDO::FETCH_ASSOC);

if (!$activeShift) {
    $_SESSION['message'] =
        "Kamu harus membuka shift terlebih dahulu sebelum menggunakan kasir.";

    header("Location: dashboard_karyawan.php");
    exit;
}

$cafe = new CafePOS($conn);
$daftarMenu = $cafe->getAllMenu();

// Keranjang dan status member
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (!isset($_SESSION['is_member'])) {
    $_SESSION['is_member'] = false;
}

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

$cartItems = [];
$subtotal = 0;

foreach ($daftarMenu as $item) {

    $itemId = $item->getId();

    if (isset($_SESSION['cart'][$itemId])) {

        $qty = (int)$_SESSION['cart'][$itemId];
        $hargaTotal = $item->getPrice() * $qty;

        $subtotal += $hargaTotal;

        $cartItems[] = [
            'item' => $item,
            'qty' => $qty,
            'harga_total' => $hargaTotal
        ];
    }
}

$diskonMember = $_SESSION['is_member']
    ? $subtotal * 0.05
    : 0;

$totalBayar = $subtotal - $diskonMember;

function rupiahKasirKaryawan($angka)
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kasir Karyawan - Smart Cafe POS</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        .main-nav {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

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

        .dashboard-link {
            display: inline-block;
            color: white !important;
            background: #198754;
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 8px;
            font-weight: bold;
        }

        .dashboard-link:hover {
            background: #146c43 !important;
        }

        .add-to-cart-form {
            display: flex !important;
            flex-direction: row !important;
            align-items: flex-end !important;
            gap: 12px !important;
            width: 100%;
            margin-top: 12px;
        }

        .quantity-field {
            flex: 1 !important;
            min-width: 0;
        }

        .quantity-field label {
            display: block;
            margin-bottom: 6px;
        }

        .quantity-field input {
            width: 100% !important;
            box-sizing: border-box !important;
            margin: 0 !important;
        }

        .plus-button {
            width: 44px !important;
            height: 44px !important;
            min-width: 44px !important;
            max-width: 44px !important;
            flex: 0 0 44px !important;
            padding: 0 !important;
            border-radius: 50% !important;
            border: none !important;
            background-color: #16a34a !important;
            color: white !important;
            font-size: 28px !important;
            font-weight: bold !important;
            line-height: 1 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            cursor: pointer;
            margin: 0 !important;
            transition: 0.2s ease;
        }

        .plus-button:hover {
            background-color: #15803d !important;
            transform: scale(1.08);
        }

        .plus-button:active {
            transform: scale(0.95);
        }

        .plus-button:disabled {
            background-color: #9ca3af !important;
            cursor: not-allowed;
            transform: none;
        }

        .shift-info {
            background: #e8f5e9;
            color: #176b35;
            padding: 12px 16px;
            border-radius: 8px;
            margin: 15px 0;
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
    <p>Sistem Kasir Karyawan</p>
</header>

<nav class="main-nav">

    <a href="kasir_karyawan.php" class="active">Kasir</a>

    <a href="dashboard_karyawan.php">
        Dashboard Shift
    </a>

    <div class="nav-account">

        <span class="nav-username">
            <?= htmlspecialchars($_SESSION['full_name']) ?>
            (Karyawan)
        </span>

    </div>

</nav>

<main>

    <div class="shift-info">
        <strong>Shift Aktif:</strong>
        #<?= (int)$activeShift['shift_id'] ?>

        &nbsp; | &nbsp;

        <strong>Modal Awal:</strong>
        <?= rupiahKasirKaryawan($activeShift['opening_cash']) ?>
    </div>

    <?php if ($message): ?>
        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="pos-layout">

        <!-- DAFTAR MENU -->
        <section class="menu-section">

            <h2>Daftar Menu</h2>

            <div class="menu-container">

                <?php foreach ($daftarMenu as $item): ?>

                    <div class="menu-card">

                        <span class="category">
                            <?= htmlspecialchars($item->getCategory()) ?>
                        </span>

                        <h3>
                            <?= htmlspecialchars($item->getName()) ?>
                        </h3>

                        <p class="price">
                            <?= rupiahKasirKaryawan($item->getPrice()) ?>
                        </p>

                        <p class="stock">
                            Stok: <?= (int)$item->getStock() ?>
                        </p>

                        <form
                            action="proses/keranjang.php"
                            method="POST"
                            class="add-to-cart-form"
                        >

                            <input
                                type="hidden"
                                name="action"
                                value="add"
                            >

                            <input
                                type="hidden"
                                name="item_id"
                                value="<?= htmlspecialchars($item->getId()) ?>"
                            >

                            <div class="quantity-field">

                                <label>Jumlah:</label>

                                <input
                                    type="number"
                                    name="quantity"
                                    value="1"
                                    min="1"
                                    max="<?= (int)$item->getStock() ?>"
                                    required
                                    <?= $item->getStock() <= 0 ? 'disabled' : '' ?>
                                >

                            </div>

                            <button
                                type="submit"
                                class="plus-button"
                                title="Tambah ke Keranjang"
                                aria-label="Tambah ke Keranjang"
                                <?= $item->getStock() <= 0 ? 'disabled' : '' ?>
                            >+</button>

                        </form>

                    </div>

                <?php endforeach; ?>

            </div>

        </section>

        <!-- KERANJANG -->
        <aside class="cart-section">

            <h2>Keranjang Belanja</h2>

            <?php if (count($cartItems) > 0): ?>

                <?php foreach ($cartItems as $cart): ?>

                    <div class="cart-item">

                        <div>

                            <strong>
                                <?= htmlspecialchars($cart['item']->getName()) ?>
                            </strong>

                            <p>
                                <?= $cart['qty'] ?> x
                                <?= rupiahKasirKaryawan($cart['item']->getPrice()) ?>
                            </p>

                            <p>
                                Total:
                                <?= rupiahKasirKaryawan($cart['harga_total']) ?>
                            </p>

                        </div>

                        <form action="proses/keranjang.php" method="POST">

                            <input
                                type="hidden"
                                name="action"
                                value="remove"
                            >

                            <input
                                type="hidden"
                                name="item_id"
                                value="<?= htmlspecialchars($cart['item']->getId()) ?>"
                            >

                            <button type="submit" class="remove-button">
                                Hapus
                            </button>

                        </form>

                    </div>

                <?php endforeach; ?>

                <hr>

                <!-- MEMBER -->
                <div class="member-option">

                    <form action="proses/keranjang.php" method="POST">

                        <input
                            type="hidden"
                            name="action"
                            value="member"
                        >

                        <label>

                            <input
                                type="checkbox"
                                name="is_member"
                                value="1"
                                onchange="this.form.submit()"
                                <?= $_SESSION['is_member'] ? 'checked' : '' ?>
                            >

                            Pelanggan Member (Diskon 5%)

                        </label>

                    </form>

                </div>

                <!-- RINGKASAN -->
                <div class="cart-summary">

                    <p>
                        Subtotal:

                        <strong>
                            <?= rupiahKasirKaryawan($subtotal) ?>
                        </strong>
                    </p>

                    <?php if ($_SESSION['is_member']): ?>

                        <p>
                            Diskon Member (5%):

                            <strong>
                                -<?= rupiahKasirKaryawan($diskonMember) ?>
                            </strong>
                        </p>

                    <?php else: ?>

                        <p>
                            Diskon:
                            <strong>Rp 0</strong>
                        </p>

                    <?php endif; ?>

                    <hr>

                    <h3>
                        Total Bayar:

                        <span>
                            <?= rupiahKasirKaryawan($totalBayar) ?>
                        </span>
                    </h3>

                </div>

                <!-- PEMBAYARAN -->
                <div class="payment-section">

                    <h3>Pembayaran</h3>

                    <form action="proses/transaksi_karyawan.php" method="POST">

                        <label for="paid">
                            Uang Diterima (Rp)
                        </label>

                        <input
                            type="number"
                            name="paid"
                            id="paid"
                            min="<?= ceil($totalBayar) ?>"
                            step="1"
                            placeholder="Masukkan uang pelanggan"
                            required
                        >

                        <button type="submit" class="pay-button">
                            Bayar Sekarang
                        </button>

                    </form>

                </div>

                <!-- KOSONGKAN KERANJANG -->
                <form action="proses/keranjang.php" method="POST">

                    <input
                        type="hidden"
                        name="action"
                        value="clear"
                    >

                    <button type="submit" class="clear-button">
                        Kosongkan Keranjang
                    </button>

                </form>

            <?php else: ?>

                <p class="empty-cart">
                    Keranjang masih kosong.
                </p>

            <?php endif; ?>

        </aside>

    </div>

</main>

</body>
</html>
