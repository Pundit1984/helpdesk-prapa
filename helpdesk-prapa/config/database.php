<?php
/**
 * Database Configuration
 * IT Helpdesk System - กองการประปา เทศบาลนครภูเก็ต
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'helpdesk_prapa');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Get database connection using PDO
 * @return PDO|null
 */
function getDB() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            return null;
        }
    }
    
    return $pdo;
}

/**
 * Get setting value from database
 * @param string $key Setting key
 * @param mixed $default Default value if not found
 * @return mixed
 */
function getSetting($key, $default = null) {
    $db = getDB();
    if (!$db) return $default;
    
    try {
        $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        return $result ? $result['setting_value'] : $default;
    } catch (PDOException $e) {
        return $default;
    }
}

/**
 * Update setting value in database
 * @param string $key Setting key
 * @param mixed $value Setting value
 * @return bool
 */
function updateSetting($key, $value) {
    $db = getDB();
    if (!$db) return false;
    
    try {
        $stmt = $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
        return $stmt->execute([$value, $key]);
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Generate unique ticket number
 * Format: TKYYMMDDxxx (e.g., TK2601070001)
 * @return string
 */
function generateTicketNumber() {
    $db = getDB();
    if (!$db) return 'TK' . date('ymd') . '0001';
    
    $prefix = getSetting('ticket_prefix', 'TK');
    $datePrefix = $prefix . date('ymd');
    
    try {
        $stmt = $db->prepare("SELECT ticket_number FROM tickets WHERE ticket_number LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$datePrefix . '%']);
        $result = $stmt->fetch();
        
        if ($result) {
            $lastNumber = intval(substr($result['ticket_number'], -4));
            $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '0001';
        }
        
        return $datePrefix . $newNumber;
    } catch (PDOException $e) {
        return $datePrefix . '0001';
    }
}

/**
 * Get all departments
 * @return array
 */
function getDepartments() {
    $db = getDB();
    if (!$db) return [];
    
    try {
        $stmt = $db->query("SELECT * FROM departments WHERE status = 'active' ORDER BY sort_order, name");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Get all categories
 * @return array
 */
function getCategories() {
    $db = getDB();
    if (!$db) return [];
    
    try {
        $stmt = $db->query("SELECT * FROM categories WHERE status = 'active' ORDER BY sort_order, name");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Get ticket statistics
 * @return array
 */
function getTicketStats() {
    $db = getDB();
    if (!$db) return ['total' => 0, 'open_count' => 0, 'in_progress_count' => 0, 'waiting_count' => 0, 'closed_count' => 0];
    
    try {
        $stmt = $db->query("SELECT * FROM v_ticket_stats");
        $result = $stmt->fetch();
        return $result ?: ['total' => 0, 'open_count' => 0, 'in_progress_count' => 0, 'waiting_count' => 0, 'closed_count' => 0];
    } catch (PDOException $e) {
        return ['total' => 0, 'open_count' => 0, 'in_progress_count' => 0, 'waiting_count' => 0, 'closed_count' => 0];
    }
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set timezone
date_default_timezone_set('Asia/Bangkok');
