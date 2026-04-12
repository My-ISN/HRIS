<?php
require 'app/Config/Database.php';
$config = new \Config\Database();
$db = \Config\Database::connect();

$sql = "CREATE TABLE IF NOT EXISTS ci_items_catalog (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    item_code VARCHAR(100),
    item_name VARCHAR(255),
    category_id INT(11),
    description TEXT,
    image VARCHAR(255),
    stock INT(11) DEFAULT 0,
    is_rental TINYINT(1) DEFAULT 0,
    rental_price_daily DECIMAL(15,2) DEFAULT 0.00,
    rental_price_monthly DECIMAL(15,2) DEFAULT 0.00,
    is_purchase TINYINT(1) DEFAULT 0,
    purchase_price DECIMAL(15,2) DEFAULT 0.00,
    status TINYINT(1) DEFAULT 1,
    company_id INT(11),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if ($db->query($sql)) {
    echo "Table created successfully\n";
} else {
    echo "Error creating table\n";
}
