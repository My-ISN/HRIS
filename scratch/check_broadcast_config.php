<?php
$attempts = [
    ['host' => '127.0.0.1', 'user' => 'root', 'pass' => '', 'db' => 'u128823797_ISKOM'],
    ['host' => '127.0.0.1', 'user' => 'root', 'pass' => '', 'db' => 'hris'],
    ['host' => 'localhost', 'user' => 'root', 'pass' => '', 'db' => 'hris'],
    ['host' => '127.0.0.1', 'user' => 'root', 'pass' => '', 'db' => 'iskom'],
    ['host' => '127.0.0.1', 'user' => 'root', 'pass' => 'root', 'db' => 'u128823797_ISKOM'],
];

foreach ($attempts as $att) {
    try {
        $pdo = new PDO("mysql:host={$att['host']};dbname={$att['db']};port=3306", $att['user'], $att['pass']);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        echo "Connected successfully to {$att['host']}/{$att['db']} as {$att['user']}\n";
        
        $stmt = $pdo->query("SELECT * FROM ci_broadcast_config");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo "BROADCAST CONFIG:\n";
        foreach ($rows as $row) {
            echo "ID: " . $row['id'] . "\n";
            echo "Key: " . $row['broadcast_key'] . "\n";
            echo "Name: " . $row['broadcast_name'] . "\n";
            echo "Jam Kirim: " . $row['jam_kirim'] . "\n";
            echo "Is Active: " . $row['is_active'] . "\n";
            echo "Penerima Type: " . $row['penerima_type'] . "\n";
            echo "Penerima Custom: " . $row['penerima_custom'] . "\n";
            echo "Template:\n" . $row['template'] . "\n";
            echo "--------------------------------------------------\n";
        }
        exit;
    } catch (PDOException $e) {
        echo "Failed to connect to {$att['host']}/{$att['db']}: " . $e->getMessage() . "\n";
    }
}
