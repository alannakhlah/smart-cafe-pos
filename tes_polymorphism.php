
<?php

require_once "classes/FoodItem.php";
require_once "classes/DrinkItem.php";
require_once "classes/MerchandiseItem.php";

// Membuat objek dari setiap class
$daftarMenu = [
    new FoodItem("F01", "Nasi Goreng", 25000, 20),
    new DrinkItem("D01", "Kopi Susu", 18000, 30),
    new MerchandiseItem("M01", "Tote Bag", 40000, 10)
];

// Polymorphism: memanggil method yang sama
// dengan perilaku berbeda sesuai jenis objek
echo "<h2>Pengujian Polymorphism Smart Cafe POS</h2>";

echo "<table border='1' cellpadding='10'>";
echo "<tr>
        <th>Nama Menu</th>
        <th>Kategori</th>
        <th>Diskon untuk 3 Item</th>
      </tr>";

foreach ($daftarMenu as $menu) {
    $diskon = $menu->calculateDiscount(3);

    echo "<tr>";
    echo "<td>" . htmlspecialchars($menu->getName()) . "</td>";
    echo "<td>" . htmlspecialchars($menu->getCategory()) . "</td>";
    echo "<td>Rp" . number_format($diskon, 0, ',', '.') . "</td>";
    echo "</tr>";
}

echo "</table>";

?>
