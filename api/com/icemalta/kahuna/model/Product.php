<?php

// Namespace -> be identical with the folder structure
namespace com\icemalta\kahuna\model;

// Create connection with the database
require 'com/icemalta/kahuna/model/DBConnect.php';


use \PDO;
use \JsonSerializable;
use com\icemalta\kahuna\model\DBConnect;


class Product implements JsonSerializable {
    private static $db;
    private int $id = 0; // Autoincrement in DB, default is 0 
    private string $serial; // Unique serial number for all items
    private string $name; // Product name
    private int $warrantyLength = 0; // Length of warranty in years

    // Constructor
    public function __construct(string $serial, string $name, int $warrantyLength, int $id = 0)
    {
        $this->serial = $serial;
        $this->name = $name;
        $this->warrantyLength = $warrantyLength;
        $this->id = $id;
        self::$db = DBConnect::getInstance()->getConnection();
    }

    // Getters & setters

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): self
    {
        $this->id = $id;
        return $this;
    }
    public function getSerial(): string
    {
        return $this->serial;
    }

    public function setSerial(string $serial): self
    {
        $this->serial = $serial;
        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

     public function getWarrantyLength(): int
    {
        return $this->warrantyLength;
    }

    public function setWarrantyLength(int $warrantyLength): self
    {
        $this->warrantyLength = $warrantyLength;
        return $this;
    }

    // JSON output
   public function jsonSerialize(): array{

    return get_object_vars($this);
}


    // Upsert function to save new product, or, update existing one in db
    public static function save(Product $product): Product
    {
        if($product->getId() === 0) // 0 id possible only if the product didn't exist in the database 
        { 
            // New product
            $sql = 'INSERT INTO Products(serial, name, warrantyLength) VALUES (:serial, :name, :warrantyLength)';
            $sth = self::$db->prepare($sql);
        } else {
            // Update exisiting product
            $sql = 'UPDATE Products SET serial = :serial, name = :name, warrantyLength = :warrantyLength WHERE id = :id';
            $sth = self::$db->prepare($sql);
            $sth->bindValue('id', $product->getId()); // only existing items have valid id that can be retrieved with getId()
        }
        $sth->bindValue('serial', $product->getSerial());
        $sth->bindValue('name', $product->getName());
        $sth->bindValue('warrantyLength', $product->getWarrantyLength());
        $sth->execute();

        // Ensure that the product had been inserted / updated succesfully
       if($sth->rowCount() > 0 && $product->getId() === 0) {
        $product->setId(self::$db->lastInsertId());
       }
    return $product;
    }

        // Load products function (all of them)
        public static function load():array
        {
            self::$db = DBConnect::getInstance()->getConnection();

            $sql = 'SELECT serial, name, warrantyLength, id FROM Products';
            $sth = self::$db->prepare($sql);
            $sth->execute();
            // Fetch the products' parameters from db
            $products = $sth->fetchAll(PDO::FETCH_FUNC, fn(...$fields) => new Product(...$fields));
            return $products;
        }

        // Load individual product for user (=> serial number required)
        public static function loadBySerial(string $serial): ?Product
        {
            self::$db = DBConnect::getInstance()->getConnection();
            $sql = 'SELECT serial, name, warrantyLength, id FROM Products WHERE serial = :serial';
            $sth = self::$db->prepare($sql);
            $sth->bindValue(':serial', $serial);
            $sth->execute();
            $result = $sth->fetch(PDO::FETCH_ASSOC);

            // If there is no product with the specified serial number
            if(!$result){
                return null;
            }

            // If product found with the serial number
            return new Product(
                $result['serial'],
                $result['name'],
                $result['warrantyLength'],
                $result['id']
            );
        }

    }
   

