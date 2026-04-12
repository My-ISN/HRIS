<?php
$host = 'localhost';
$user = 'u128823797_ISKOM';
$pass = '#Hris404#';
$db   = 'u128823797_ISKOM';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = "ALTER TABLE ci_stock_products ADD COLUMN total_sold INT DEFAULT 0 AFTER product_rating";

if ($conn->query($sql) === TRUE) {
    echo "Column total_sold added successfully";
} else {
    echo "Error adding column: " . $conn->error;
}

$conn->close();
