
<?php

require_once "../admin_guard.php";

require_once "../koneksi.php";
require_once "../classes/CafePOS.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../menu.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$cafe = new CafePOS($conn);

$action = $_POST['action'] ?? '';

function kembaliKeMenu($pesan)
{
    $_SESSION['message'] = $pesan;
    header("Location: ../menu.php");
    exit;
}

try {

    // TAMBAH MENU
    if ($action === 'add') {

        $itemId = strtoupper(trim($_POST['item_id'] ?? ''));
        $name = trim($_POST['name'] ?? '');
        $category = $_POST['category'] ?? '';

        $priceInput = trim($_POST['price'] ?? '');
        $stockInput = trim($_POST['stock'] ?? '');

        $price = is_numeric($priceInput)
            ? (float) $priceInput
            : 0;

        $stock = filter_var(
            $stockInput,
            FILTER_VALIDATE_INT
        );

        if (
            $itemId === '' ||
            $name === '' ||
            !in_array($category, ['Food', 'Drink', 'Merchandise'], true) ||
            $price <= 0 ||
            $stock === false ||
            $stock < 0
        ) {
            kembaliKeMenu("Data menu tidak valid. Periksa kembali isian.");
        }

        $cafe->addMenu(
            $itemId,
            $name,
            $category,
            $price,
            $stock
        );

        kembaliKeMenu("Menu berhasil ditambahkan.");
    }

    // EDIT MENU
    elseif ($action === 'update') {

        $itemId = trim($_POST['item_id'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $category = $_POST['category'] ?? '';

        $priceInput = trim($_POST['price'] ?? '');
        $stockInput = trim($_POST['stock'] ?? '');

        $price = is_numeric($priceInput)
            ? (float) $priceInput
            : 0;

        $stock = filter_var(
            $stockInput,
            FILTER_VALIDATE_INT
        );

        if (
            $itemId === '' ||
            $name === '' ||
            !in_array($category, ['Food', 'Drink', 'Merchandise'], true) ||
            $price <= 0 ||
            $stock === false ||
            $stock < 0
        ) {
            kembaliKeMenu("Data menu tidak valid. Periksa kembali isian.");
        }

        $berhasil = $cafe->updateMenu(
            $itemId,
            $name,
            $category,
            $price,
            $stock
        );

        if ($berhasil) {
            kembaliKeMenu("Menu berhasil diperbarui.");
        }

        kembaliKeMenu("Menu gagal diperbarui.");
    }

    // HAPUS MENU
    elseif ($action === 'delete') {

        $itemId = trim($_POST['item_id'] ?? '');

        if ($itemId === '') {
            kembaliKeMenu("ID menu tidak valid.");
        }

        $berhasil = $cafe->deleteMenu($itemId);

        if ($berhasil) {
            kembaliKeMenu("Menu berhasil dihapus.");
        }

        kembaliKeMenu(
            "Menu tidak dapat dihapus karena sudah digunakan dalam transaksi."
        );
    }

    else {
        kembaliKeMenu("Aksi tidak dikenali.");
    }

} catch (PDOException $e) {

    if ($e->getCode() == '23000') {
        kembaliKeMenu(
            "ID menu sudah digunakan atau data terkait tidak dapat dihapus."
        );
    }

    kembaliKeMenu(
        "Terjadi kesalahan database saat memproses menu."
    );

} catch (Exception $e) {

    kembaliKeMenu(
        "Terjadi kesalahan saat memproses menu: " . $e->getMessage()
    );
}
