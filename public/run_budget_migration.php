<?php
// Script ini dijalankan via browser atau CLI untuk membuat tabel Budget & Expenses
// Akses: https://istanakomputer.com/HRIS/run_budget_migration.php
// HAPUS FILE INI setelah dijalankan!

require_once dirname(__DIR__) . '/vendor/autoload.php';

// Load CI4 environment
$dotenv = \Dotenv\Dotenv::createUnsafeImmutable(dirname(__DIR__));
$dotenv->load();

$host = $_ENV['database.default.hostname'] ?? 'localhost';
$db   = $_ENV['database.default.database'] ?? '';
$user = $_ENV['database.default.username'] ?? '';
$pass = $_ENV['database.default.password'] ?? '';

try {
    $pdo = new PDO("mysql:host={$host};dbname={$db};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    $sqls = [];

    // 1. Budget Categories
    $sqls[] = "CREATE TABLE IF NOT EXISTS `ci_erp_budget_categories` (
      `category_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
      `company_id`  INT NOT NULL DEFAULT 0,
      `name`        VARCHAR(100) NOT NULL,
      `color`       VARCHAR(20) DEFAULT '#6366f1',
      `created_at`  DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    // Seed categories (only if table is fresh)
    $sqls[] = "INSERT IGNORE INTO `ci_erp_budget_categories` (`category_id`, `company_id`, `name`, `color`) VALUES
      (1, 0, 'Development',  '#3b82f6'),
      (2, 0, 'Design & UX',  '#8b5cf6'),
      (3, 0, 'Marketing',    '#f59e0b'),
      (4, 0, 'Operations',   '#10b981'),
      (5, 0, 'HR',           '#ec4899'),
      (6, 0, 'Testing',      '#06b6d4'),
      (7, 0, 'Other',        '#6b7280')";

    // 2. Budgets
    $sqls[] = "CREATE TABLE IF NOT EXISTS `ci_erp_budgets` (
      `budget_id`    INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
      `company_id`   INT NOT NULL,
      `project_id`   INT NOT NULL DEFAULT 0,
      `title`        VARCHAR(255) DEFAULT NULL,
      `total_budget` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
      `period_type`  ENUM('monthly','quarterly','yearly','custom') DEFAULT 'monthly',
      `start_date`   DATE DEFAULT NULL,
      `end_date`     DATE DEFAULT NULL,
      `description`  TEXT DEFAULT NULL,
      `category`     VARCHAR(100) DEFAULT NULL,
      `status`       TINYINT(1) NOT NULL DEFAULT 1,
      `added_by`     INT DEFAULT NULL,
      `created_at`   DATETIME DEFAULT CURRENT_TIMESTAMP,
      `updated_at`   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      INDEX `idx_company` (`company_id`),
      INDEX `idx_project` (`project_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    // 3. Expenses
    $sqls[] = "CREATE TABLE IF NOT EXISTS `ci_erp_expenses` (
      `expense_id`     INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
      `company_id`     INT NOT NULL,
      `project_id`     INT NOT NULL DEFAULT 0,
      `budget_id`      INT DEFAULT NULL,
      `task_id`        INT DEFAULT NULL,
      `category_id`    INT DEFAULT NULL,
      `title`          VARCHAR(255) NOT NULL,
      `amount`         DECIMAL(15,2) NOT NULL DEFAULT 0.00,
      `expense_date`   DATE DEFAULT NULL,
      `description`    TEXT DEFAULT NULL,
      `status`         ENUM('pending','approved','rejected') DEFAULT 'pending',
      `added_by`       INT DEFAULT NULL,
      `approved_by`    INT DEFAULT NULL,
      `approved_at`    DATETIME DEFAULT NULL,
      `rejection_note` TEXT DEFAULT NULL,
      `created_at`     DATETIME DEFAULT CURRENT_TIMESTAMP,
      `updated_at`     DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      INDEX `idx_company` (`company_id`),
      INDEX `idx_project` (`project_id`),
      INDEX `idx_status`  (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    foreach ($sqls as $sql) {
        $pdo->exec($sql);
        echo "<p style='color:green'>✓ " . htmlspecialchars(substr($sql, 0, 60)) . "...</p>";
    }

    echo "<h2 style='color:green'>✅ Migration berhasil! Hapus file ini sekarang.</h2>";
    echo "<pre>Tabel yang dibuat:\n- ci_erp_budget_categories\n- ci_erp_budgets\n- ci_erp_expenses</pre>";

} catch (Exception $e) {
    echo "<h2 style='color:red'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</h2>";
}
