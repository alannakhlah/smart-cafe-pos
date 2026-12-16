<?php

class MenuItem
{
    // Encapsulation: atribut private
    private $itemId;
    private $name;
    private $price;
    private $stock;

    public function __construct($itemId, $name, $price, $stock)
    {
        $this->itemId = $itemId;
        $this->name = $name;
        $this->price = $price;
        $this->stock = $stock;
    }

    // Getter
    public function getId()
    {
        return $this->itemId;
    }

    public function getName()
    {
        return $this->name;
    }

    public function getPrice()
    {
        return $this->price;
    }

    public function getStock()
    {
        return $this->stock;
    }

    // Setter
    public function setName($name)
    {
        $this->name = $name;
    }

    public function setPrice($price)
    {
        $this->price = $price;
    }

    public function setStock($stock)
    {
        $this->stock = $stock;
    }

    // Mengurangi stok
    public function reduceStock($qty)
    {
        if ($qty > 0 && $qty <= $this->stock) {
            $this->stock -= $qty;
            return true;
        }

        return false;
    }

    // Method dasar untuk polymorphism
    public function calculateDiscount($qty)
    {
        return 0;
    }

    public function getCategory()
    {
        return "Menu";
    }
}
