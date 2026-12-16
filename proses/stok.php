
<?php
session_start();

require_once "../koneksi.php";
require_once "../classes/CafePOS.php";

$database = new Database();
$conn = $database->getConnection();

$cafe = new CafePOS($conn);

$itemId = trim($_POST['item_id'] ?? '');
$quantity = filter_var(
    $_POST['quantity'] ?? null,
    FILTER_VALIDATE_INT
);

function kembaliKeStok($pesan)
{
    $_SESSION['message'] = $pesan;
    header("Location: ../stok.php");
    exit;
}

if (
    $itemId === '' ||
    $quantity === false ||
    $quantity === null ||
    $quantity < 1
) {
    kembaliKeStok("Jumlah stok tidak valid. Masukkan angka minimal 1.");
}

try {

    $berhasil = $cafe->addStock($itemId, $quantity);

    if ($berhasil) {
        kembaliKeStok(
            "Stok berhasil ditambahkan sebanyak " . $quantity . " barang."
        );
    }

    kembaliKeStok("Menu tidak ditemukan atau stok tidak berubah.");

} catch (PDOException $e) {

    kembaliKeStok("Terjadi kesalahan saat memperbarui stok.");
}
