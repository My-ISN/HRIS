<?php
try {
    $dsn = "mysql:host=127.0.0.1;dbname=u128823797_ISKOM;charset=utf8mb4";
    $pdo = new PDO($dsn, "u128823797_ISKOM", "#Hris404#", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    echo "USER TYPES IN ci_erp_users:\n";
    $stmt = $pdo->query("SELECT DISTINCT user_type FROM ci_erp_users");
    print_r($stmt->fetchAll());

    echo "\nSOME USERS:\n";
    $stmt = $pdo->query("SELECT user_id, username, email, user_type, first_name, last_name, company_id FROM ci_erp_users LIMIT 10");
    print_r($stmt->fetchAll());

    echo "\nTABLES LIKE notification OR log OR history OR activity:\n";
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $t) {
        if (preg_match('/(notif|log|hist|audit|activity)/i', $t)) {
            echo "- $t\n";
        }
    }
} catch (Exception $e) {
    echo "PDO Error: " . $e->getMessage() . "\n";
}
