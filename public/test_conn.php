<?php
$conn = mysqli_connect('localhost', 'u128823797_ISKOM', '#Hris404#', 'u128823797_ISKOM');
if (!$conn) {
    echo "Error: " . mysqli_connect_error() . "\n";
} else {
    echo "Connected successfully!\n";
    $res = mysqli_query($conn, "SELECT count(*) FROM mas_laptop");
    $row = mysqli_fetch_row($res);
    echo "Laptops count: " . $row[0] . "\n";
    
    // Let's print one laptop
    $res2 = mysqli_query($conn, "SELECT kode_laptop, nama_laptop, price_group FROM mas_laptop LIMIT 5");
    while ($r = mysqli_fetch_assoc($res2)) {
        echo "Laptop: " . $r['kode_laptop'] . " | Name: " . $r['nama_laptop'] . " | Group: " . $r['price_group'] . "\n";
    }
}
