<?php

$db = mysqli_connect('127.0.0.1', 'root', '', 'u128823797_ISKOM');

if (!$db) {
    die("Connection failed: " . mysqli_connect_error());
}

$sql = "ALTER TABLE ci_rentals ADD COLUMN emergency_contact_number VARCHAR(255) DEFAULT NULL AFTER whatsapp";

if (mysqli_query($db, $sql)) {
    echo "Column 'emergency_contact_number' added successfully to 'ci_rentals'.\n";
} else {
    echo "Error adding column: " . mysqli_error($db) . "\n";
}

mysqli_close($db);
?>
