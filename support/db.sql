CREATE DATABASE IF NOT EXISTS kahuna;

USE kahuna;

CREATE TABLE IF NOT EXISTS Products(
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    serial VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    warrantyLength INT(11) NOT NULL
);

ALTER TABLE Products
ADD CONSTRAINT unique_serial UNIQUE (serial);


INSERT INTO Products (serial, name, warrantyLength) VALUES
('KHWM8199911', 'CombiSpin Washing Machine', 2),
('KHWM8199912', 'CombiSpin + Dry Washing Machine', 2),
('KHMW789991', 'CombiGrill Microwave', 1),
('KHWP890001', 'K5 Water Pump', 5),
('KHWP890002', 'K5 Heated Water Pump', 5),
('KHSS988881', 'Smart Switch Lite', 2),
('KHSS988882', 'Smart Switch Pro', 2),
('KHSS988883', 'Smart Switch Pro V2', 2),
('KHHM89762', 'Smart Heated Mug', 1),
('KHSB0001', 'Smart Bulb 001', 1);

-- test the table
SELECT * FROM Products;
-- DELETE FROM Products;

-- DELETE FROM Products
-- WHERE id >= 31;

CREATE TABLE IF NOT EXISTS Users(
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    accessLevel ENUM('user', 'admin') NOT NULL DEFAULT 'user'
);



-- test the table
SELECT * FROM Users;

ALTER TABLE Users
MODIFY accessLevel ENUM('client', 'admin') NOT NULL DEFAULT 'client'; 
-- DELETE FROM Users;




CREATE TABLE IF NOT EXISTS Registrations(
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL, -- id from Users table
    product_id INT NOT NULL, -- id from Products table
    serial VARCHAR(255) NOT NULL UNIQUE, -- from Products table via JOIN. UNIQUE index ensures that there's no duplicate
    registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, -- we count the warrantyLength from the inserted datetime

    -- foreign key constraints
    FOREIGN KEY (user_id) REFERENCES Users(id),
    FOREIGN KEY (product_id) REFERENCES Products(id)
);

-- test the table
SELECT * FROM Registrations;
-- DELETE FROM Registrations;


-- AccessTokens

CREATE TABLE IF NOT EXISTS AccessTokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL,
    token VARCHAR(255) NOT NULL,
    birth DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (userId) REFERENCES Users(id)
);

-- test the table
SELECT * FROM AccessTokens;
-- DELETE FROM AccessTokens;