<?php
$conn = new mysqli('localhost', 'root', '', 'foxgeen_database');
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

echo "Columns in ci_rentals:\n";
$res = $conn->query("DESCRIBE ci_rentals");
while($row = $res->fetch_assoc()) echo "  " . $row['Field'] . "\n";

echo "\nColumns in ci_rental_items:\n";
$res = $conn->query("DESCRIBE ci_rental_items");
while($row = $res->fetch_assoc()) echo "  " . $row['Field'] . "\n";

$conn->close();
