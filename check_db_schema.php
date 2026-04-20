<?php
try {
    $mysqli = new mysqli("localhost", "u128823797_ISKOM", "#Hris404#", "u128823797_ISKOM");
    if ($mysqli->connect_error) {
        die("Connection failed: " . $mysqli->connect_error);
    }
    
    echo "MAS_LAPTOP FIELDS:\n";
    $result = $mysqli->query("SHOW COLUMNS FROM mas_laptop");
    while($row = $result->fetch_assoc()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }

    echo "\nMAS_HARGA FIELDS:\n";
    $result = $mysqli->query("SHOW COLUMNS FROM mas_harga");
    while($row = $result->fetch_assoc()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
    
    echo "\nCI_STOCK_PRODUCTS FIELDS:\n";
    $result = $mysqli->query("SHOW COLUMNS FROM ci_stock_products");
    while($row = $result->fetch_assoc()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }

    $mysqli->close();
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
