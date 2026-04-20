<?php
$hostname = 'localhost';
$username = 'u128823797_ISKOM';
$password = '#Hris404#';
$database = 'u128823797_ISKOM';

$conn = new mysqli($hostname, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = "ALTER TABLE ci_rentals ADD COLUMN metode_pembayaran VARCHAR(50) DEFAULT NULL AFTER status_pembayaran";

if ($conn->query($sql) === TRUE) {
    echo "Column 'metode_pembayaran' added successfully";
} else {
    echo "Error adding column: " . $conn->error;
}

$conn->close();
?>
