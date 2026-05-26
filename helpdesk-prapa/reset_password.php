<?php
/**
 * Reset Admin Password Script
 * Run this once to fix the admin password
 */

require_once 'config/database.php';

$db = getDB();
$newPassword = 'admin123';
$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

try {
    $stmt = $db->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    $stmt->execute([$hashedPassword]);
    
    echo "Password updated successfully!<br>";
    echo "Username: admin<br>";
    echo "Password: admin123<br>";
    echo "<br><strong>Please delete this file after use!</strong>";
    echo "<br><br><a href='admin/login.php'>Go to Admin Login</a>";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
