<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class MigrateOrders extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'migrate:orders';
    protected $description = 'Migrate Orders Table';

    public function run(array $params)
    {
        $db = \Config\Database::connect();

        CLI::write("Creating ci_app_orders...");
        $sql1 = "CREATE TABLE IF NOT EXISTS `ci_app_orders` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `order_number` varchar(50) NOT NULL,
          `user_id` int(11) NOT NULL,
          `order_type` enum('purchase','rental') NOT NULL DEFAULT 'purchase',
          `rental_id` int(11) DEFAULT NULL COMMENT 'FK ke ci_rentals jika rental',
          
          `subtotal_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
          `shipping_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
          `admin_fee` decimal(15,2) NOT NULL DEFAULT 0.00,
          `grand_total` decimal(15,2) NOT NULL DEFAULT 0.00,
          
          `payment_method` varchar(50) NOT NULL COMMENT 'Contoh: Flip, COD, Cash',
          `payment_status` enum('unpaid','paid','expired','cancelled') NOT NULL DEFAULT 'unpaid',
          `order_status` enum('pending','processed','shipping','completed','cancelled') NOT NULL DEFAULT 'pending',
          
          `shipping_address` text DEFAULT NULL COMMENT 'Alamat detail/jalan',
          `shipping_village` varchar(100) DEFAULT NULL,
          `shipping_district` varchar(100) DEFAULT NULL,
          `shipping_city` varchar(100) DEFAULT NULL,
          `shipping_state` varchar(100) DEFAULT NULL,
          `shipping_zipcode` varchar(10) DEFAULT NULL,
          
          `notes` text DEFAULT NULL,
          `created_at` datetime DEFAULT NULL,
          `updated_at` datetime DEFAULT NULL,
          PRIMARY KEY (`id`),
          UNIQUE KEY `order_number` (`order_number`),
          KEY `user_id` (`user_id`),
          KEY `rental_id` (`rental_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $db->query($sql1);

        CLI::write("Creating ci_app_order_items...");
        $sql2 = "CREATE TABLE IF NOT EXISTS `ci_app_order_items` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `order_id` int(11) NOT NULL,
          `product_id` varchar(50) NOT NULL,
          `product_name` varchar(255) NOT NULL,
          `quantity` int(11) NOT NULL DEFAULT 1,
          `unit_price` decimal(15,2) NOT NULL DEFAULT 0.00,
          `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
          PRIMARY KEY (`id`),
          KEY `order_id` (`order_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $db->query($sql2);

        CLI::write("Altering ci_invoices...");
        try {
            $db->query("ALTER TABLE `ci_invoices` ADD COLUMN `order_id` INT(11) DEFAULT NULL AFTER `rental_id`");
            $db->query("ALTER TABLE `ci_invoices` ADD INDEX (`order_id`)");
            CLI::write("Added order_id to ci_invoices");
        } catch (\Exception $e) {
            CLI::write("order_id already exists or error: " . $e->getMessage());
        }

        CLI::write("Done!");
    }
}
