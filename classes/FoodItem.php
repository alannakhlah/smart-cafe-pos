<?php

require_once __DIR__ . "/MenuItem.php";

class FoodItem extends MenuItem
{
    // Polymorphism: diskon makanan 10%
    // jika membeli minimal 3 item
    public function calculateDiscount($qty)
    {
        if ($qty >= 3) {
            return ($this->getPrice() * $qty) * 0.10;
        }

        return 0;
    }

    public function getCategory()
    {
        return "Food";
    }
}
