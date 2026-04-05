<?php

namespace com\icemalta\kahuna\model;

// require 'com/icemalta/kahuna/model/DBConnect.php';

use \PDO;
use \JsonSerializable;
use \com\icemalta\kahuna\model\DBConnect;

class Registration implements JsonSerializable
{
    private static $db;

    private int $id = 0; // default value zero, override when inserting

    private int $userId; // FK from Users table
    private int $productId; // FK from Products table
    private string $serial; // Unique per registered items
    private string $registeredAt; // Timestamp, from which point the given warranty starts counting 

    public function __construct(
        int $userId,
        int $productId,
        string $serial,
        string $registeredAt = '', 
        int $id = 0 // will be given by db -> AUTO_INCREMENT
    ) 
        {
            $this->userId = $userId;
            $this->productId = $productId;
            $this->serial = $serial;
            // datetime stamp in format 1992-01-31 10:58:32. The ternary operator will set it if not set.
            $this->registeredAt = $registeredAt ?: date('Y-m-d H:i:s'); 
            $this->id = $id;

            self::$db = DBConnect::getInstance()->getConnection();
        }

        // Getters and setters
        public function getId():int {
            return $this->id;
        }

        public function setId(int $id): self
        {
            $this->id = $id;
            return $this;
        }

        public function getUserId():int
        {
            return $this->userId;
        }
        public function setUserId(int $userId): self
        {
            $this->userId = $userId;
            return $this;
        }

        public function getProductId():int 
        {
            return $this->productId;
        }

        public function setProductId(int $productId): self
        {
            $this->productId = $productId;
            return $this;
        }

        public function getSerial():string 
        {
            return $this->serial;
        }

        public function setSerial(string $serial): self
        {
            $this->serial = $serial;
            return $this;
        }
/* registered_at is given by the db (timestamp), but in the future I'll need it when retrieving warranty data
and calculating remaining warranty */
        public function getRegisteredAt():string
        {
            return $this->registeredAt;
        }

        public function setRegisteredAt(string $date):self
        {
            $this->registeredAt = $date;
            return $this;
        }



        /*
        Save function -> in this class there is no need for update, so it's not an "upsert" function  
        Users shouldn't be able to manipulate data after registration
        */
        public static function save(Registration $reg): Registration
        {
            $sql = 'INSERT INTO Registrations (user_id, product_id, serial) 
                                                VALUES (:user_id, :product_id, :serial)'; 
            // Prepared statement
            $sth = self::$db->prepare($sql);
            $sth->bindValue(':user_id', $reg->getUserId());
            $sth->bindValue(':product_id', $reg->getProductId());
            $sth->bindValue(':serial', $reg->getSerial());
            $sth->execute();

            // If product wasn't registered, insert it into the table
            if($sth->rowCount() > 0){
                $reg->setId(self::$db->lastInsertId());
            }
            return $reg;

        }

        /*Get all registered items for the user (SELECT * items) */
        public static function getByUser(int $userId): array
        {
            self::$db = DBConnect::getInstance()->getConnection();
            $sql = 'SELECT 
                            r.id,
                            r.serial,
                            r.registered_at,
                            p.name AS productName,
                            p.warrantyLength,
                            p.id AS productId
                    FROM Registrations r
                    JOIN Products p ON r.product_id = p.id
                    WHERE r.user_id = :user_id'; // Get the products only for the logged in user, not everyone's products

            $sth = self::$db->prepare($sql);
            $sth->bindValue(':user_id', $userId);
            $sth->execute();
            /*I use FETCH_ASSOC instead of FETCH_OBJ as the JOIN query returns extra fields, that are not 
            part of the Registrations class. The returned result will be an associative array. The array is assigned to
            a variable named "rows". Later I'll be able to use foreach method applied to all rows. */
            $rows = $sth->fetchAll(PDO::FETCH_ASSOC);

            // Add warranty remaining to each row
            foreach($rows as &$row) // using reference to the array, so I add the remaining time not only to the copy of the product (row).
                {
                    $row['warrantyRemaining'] = self::calculateWarrantyRemaining(
                        $row['registered_at'],
                        $row['warrantyLength']
                    );
                }
                return $rows;
        }

        // Get a specific product for the user by its serial number
        public static function getBySerial(string $serial): ?array
        {
            self::$db = DBConnect::getInstance()->getConnection();
            $sql = 'SELECT
                        r.id,
                        r.serial,
                        r.registered_at,
                        p.name AS productName,
                        p.warrantyLength,
                        p.id AS productId,
                        u.email AS userEmail
                    FROM Registrations r
                    JOIN Products p ON r.product_id = p.id
                    JOIN Users u ON r.user_id = u.id
                    WHERE r.serial = :serial'; 
            
            // Prepared statement
            $sth = self::$db->prepare($sql);
            $sth->bindValue(':serial', $serial);
            $sth->execute();

            $row = $sth->fetch(PDO::FETCH_ASSOC);

            if(!$row){
                return null;
            }
            // Add warrantyRemaining
            $row['warrantyRemaining'] = self::calculateWarrantyRemaining(
                $row['registered_at'],
                $row['warrantyLength']
            );
            return $row;
        }
        // The fun part: warranty calc helper
        /*
        The function accepts 2 arguments as parameters
         - registered_at -> given by the timestamp in SQL table
         - length of warranty in years -> provided by kahuna
        */
        public static function calculateWarrantyRemaining(string $registeredAt, int $warrantyLength): int
        {
            // Add years of warranty to the timestamp
            $expiry =  date('Y-m-d',/*-> the output format of the expiry date */ strtotime("$registeredAt +$warrantyLength years")); /*->
            adds the length of warranty in years to the date of registration */

            /* Calculate remaining days floor will round down to the nearest integer. 
            86400 seconds in a day, hence dividing the remaining time with that number (86400) 
            gives as the remaining time to warranty expiration in days.
            */
            $remainingDays = floor((strtotime($expiry) - time()) / 86400);

            // Prevent returning negative values -> expired warranty will show 0 days to expiring (it's already gone)
            return max(0, $remainingDays);
        }

        // JSON output
        public function jsonSerialize(): array
        {
            return [
                'id' => $this->id,
                'userId' => $this->userId,
                'productId' => $this->productId,
                'serial' => $this->serial,
                'registeredAt' => $this->registeredAt
            ];
        }


}