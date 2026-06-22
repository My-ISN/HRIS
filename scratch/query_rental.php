<?php
try {
    // Try local root connection with empty password
    $pdo = new PDO('mysql:host=127.0.0.1;charset=utf8', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Show databases
    $stmt = $pdo->query("SHOW DATABASES");
    $databases = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Databases found: " . implode(', ', $databases) . "\n";
    
    // Let's check which database looks like ISKOM or HRIS
    $dbName = '';
    foreach ($databases as $db) {
        if (stripos($db, 'iskom') !== false || stripos($db, 'hris') !== false) {
            $dbName = $db;
            break;
        }
    }
    
    if ($dbName) {
        echo "Using database: $dbName\n";
        $pdo->query("USE `$dbName`");
        $stmt = $pdo->prepare("SELECT * FROM ci_rentals WHERE rental_id = 66");
        $stmt->execute();
        $rental = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($rental) {
            print_r([
                'foto_pengembalian_client' => $rental['foto_pengembalian_client'] ?? null,
                'gdrive_foto_pengembalian_id' => $rental['gdrive_foto_pengembalian_id'] ?? null,
                'foto_tiba_gudang' => $rental['foto_tiba_gudang'] ?? null,
                'gdrive_foto_tiba_gudang_id' => $rental['gdrive_foto_tiba_gudang_id'] ?? null,
                'status' => $rental['status'] ?? null,
            ]);
        } else {
            echo "Rental ID 66 not found in database $dbName.\n";
            // Let's print the count of rentals
            $count = $pdo->query("SELECT COUNT(*) FROM ci_rentals")->fetchColumn();
            echo "Total rentals in table: $count\n";
            // Let's print the last 3 rentals
            $stmt = $pdo->query("SELECT rental_id, status FROM ci_rentals ORDER BY rental_id DESC LIMIT 3");
            print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
        }
    } else {
        echo "No matching database found (no 'iskom' or 'hris' in list).\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
