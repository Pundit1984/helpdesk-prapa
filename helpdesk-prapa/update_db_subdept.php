<?php
require_once __DIR__ . '/config/database.php';

$db = getDB();

try {
    // 1. Create sub_departments table
    $sql1 = "CREATE TABLE IF NOT EXISTS `sub_departments` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `department_id` int(11) NOT NULL,
        `name` varchar(100) NOT NULL,
        `status` enum('active','inactive') DEFAULT 'active',
        `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `department_id` (`department_id`),
        CONSTRAINT `fk_sub_dept_main` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    $db->exec($sql1);
    echo "Created table sub_departments.\n";

    // 2. Add sub_department_id to tickets table
    // Check if column exists first
    $stmt = $db->query("SHOW COLUMNS FROM `tickets` LIKE 'sub_department_id'");
    if (!$stmt->fetch()) {
        $sql2 = "ALTER TABLE `tickets` ADD COLUMN `sub_department_id` int(11) DEFAULT NULL AFTER `department_id`";
        $db->exec($sql2);
        
        $sql3 = "ALTER TABLE `tickets` ADD CONSTRAINT `fk_tickets_sub_dept` FOREIGN KEY (`sub_department_id`) REFERENCES `sub_departments` (`id`) ON DELETE SET NULL";
        $db->exec($sql3);
        echo "Added sub_department_id to tickets table.\n";
    } else {
        echo "Column sub_department_id already exists.\n";
    }
    
    echo "Database update completed successfully.";

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
