<?php
require_once __DIR__ . "/FoodItem.php";
require_once __DIR__ . "/DrinkItem.php";
require_once __DIR__ . "/MerchandiseItem.php";

class CafePOS
{
    private $conn;

    public function __construct($database)
    {
        $this->conn = $database;
    }

    // Mengambil seluruh menu
    public function getAllMenu()
    {
        $sql = "SELECT * FROM menu ORDER BY item_id ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        $dataMenu = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($row['category'] == "Food") {
                $item = new FoodItem(
                    $row['item_id'],
                    $row['name'],
                    $row['price'],
                    $row['stock']
                );
            } elseif ($row['category'] == "Drink") {
                $item = new DrinkItem(
                    $row['item_id'],
                    $row['name'],
                    $row['price'],
                    $row['stock']
                );
            } elseif ($row['category'] == "Merchandise") {
                $item = new MerchandiseItem(
                    $row['item_id'],
                    $row['name'],
                    $row['price'],
                    $row['stock']
                );
            } else {
                continue;
            }

            $dataMenu[] = $item;
        }

        return $dataMenu;
    }

    // Menambahkan menu baru
    public function addMenu($itemId, $name, $category, $price, $stock)
    {
        $sql = "INSERT INTO menu (item_id, name, category, price, stock)
                VALUES (?, ?, ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            $itemId,
            $name,
            $category,
            $price,
            $stock
        ]);
    }

    // Mengedit menu
    public function updateMenu($itemId, $name, $category, $price, $stock)
    {
        $sql = "UPDATE menu
                SET name = ?, category = ?, price = ?, stock = ?
                WHERE item_id = ?";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            $name,
            $category,
            $price,
            $stock,
            $itemId
        ]);
    }

    // Menghapus menu
    public function deleteMenu($itemId)
    {
        $sqlCheck = "SELECT COUNT(*) FROM transaction_details
                     WHERE item_id = ?";

        $stmtCheck = $this->conn->prepare($sqlCheck);
        $stmtCheck->execute([$itemId]);

        if ($stmtCheck->fetchColumn() > 0) {
            return false;
        }

        $sql = "DELETE FROM menu WHERE item_id = ?";
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([$itemId]);
    }

    // Menambahkan stok barang
    public function addStock($itemId, $quantity)
    {
        $sql = "UPDATE menu
                SET stock = stock + ?
                WHERE item_id = ?";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            $quantity,
            $itemId
        ]);

        return $stmt->rowCount() > 0;
    }
}
