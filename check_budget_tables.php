<?php
try {
    $pdo = new PDO("mysql:host=localhost;dbname=u128823797_ISKOM", "u128823797_ISKOM", "#Hris404#");
    $tables = ['ci_erp_budgets', 'ci_erp_budget_categories', 'ci_erp_expenses'];
    foreach ($tables as $t) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$t'");
        if ($stmt->fetch()) {
            echo "Table '$t' EXISTS!\n";
        } else {
            echo "Table '$t' does NOT exist!\n";
        }
    }
} catch (Exception $e) {
    echo "PDO Error: " . $e->getMessage() . "\n";
}
