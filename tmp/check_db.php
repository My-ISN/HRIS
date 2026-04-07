<?php
$dsn = 'mysql:host=127.0.0.1;dbname=foxgeen_database;charset=utf8mb4';
$username = 'root';
$password = '';

try {
    $db = new PDO($dsn, $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Connected successfully to foxgeen_database.\n";

    // Check if table exists
    $result = $db->query("SHOW TABLES LIKE 'ci_personal_budgets'");
    if ($result->rowCount() == 0) {
        echo "Table ci_personal_budgets NOT FOUND. Creating...\n";
        $sql = "CREATE TABLE ci_personal_budgets (
            budget_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            category VARCHAR(100) NOT NULL,
            amount DECIMAL(15,2) NOT NULL,
            budget_month DATE NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (user_id),
            INDEX (budget_month)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        
        $db->exec($sql);
        echo "Table created successfully.\n";
    } else {
        echo "Table ci_personal_budgets already exists.\n";
        $cols = $db->query("DESCRIBE ci_personal_budgets")->fetchAll(PDO::FETCH_ASSOC);
        foreach($cols as $col) {
            echo "Column: {$col['Field']} - Type: {$col['Type']}\n";
        }
    }

} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage() . "\n";
}
