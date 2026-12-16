<?php

require_once __DIR__ . "/MenuItem.php";

class MerchandiseItem extends MenuItem
{
    // Polymorphism: diskon Rp5.000 per item
    // jika harga barang lebih dari Rp10.000
    public function calculateDiscount($qty)
    {
        if ($this->getPrice() > 10000) {
            return 5000 * $qty;
        }

        return 0;
    }

    public function getCategory()
    {
        return "Merchandise";
    }
}
