<?php

require_once __DIR__ . "/MenuItem.php";

class DrinkItem extends MenuItem
{
    // Polymorphism: diskon minuman sebesar 15%
    public function calculateDiscount($qty)
    {
        return ($this->getPrice() * $qty) * 0.15;
    }

    public function getCategory()
    {
        return "Drink";
    }
}
