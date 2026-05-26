<?php
/**
 * API - สร้าง Ticket แจ้งซ่อม (AJAX)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/telegram.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$db = getDB();
if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Validate input
$departmentId = intval($_POST['department_id'] ?? 0);
$subDepartmentId = intval($_POST['sub_department_id'] ?? 0);
$categoryId = intval($_POST['category_id'] ?? 0);
$requesterName = trim($_POST['requester_name'] ?? '');
$requesterPhone = trim($_POST['requester_phone'] ?? '');
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$priority = $_POST['priority'] ?? 'medium';
$themeColor = $_POST['theme_color'] ?? null;

// Validation
if (!$departmentId) {
    echo json_encode(['success' => false, 'message' => 'กรุณาเลือกหน่วยงาน']);
    exit;
} elseif (!$categoryId) {
    echo json_encode(['success' => false, 'message' => 'กรุณาเลือกประเภท']);
    exit;
} elseif (empty($requesterName)) {
    echo json_encode(['success' => false, 'message' => 'กรุณากรอกชื่อผู้ขอใช้บริการ']);
    exit;
} elseif (empty($title)) {
    echo json_encode(['success' => false, 'message' => 'กรุณากรอกอาการ/ปัญหา']);
    exit;
}

try {
    // Generate ticket number
    $ticketNumber = generateTicketNumber();
    
    // Insert ticket
    $sql = "INSERT INTO tickets (ticket_number, department_id, sub_department_id, category_id, requester_name, requester_phone, title, description, priority, theme_color, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'open', NOW())";
    $stmt = $db->prepare($sql);
    $stmt->execute([$ticketNumber, $departmentId, $subDepartmentId ?: null, $categoryId, $requesterName, $requesterPhone, $title, $description, $priority, $themeColor]);
    
    $ticketId = $db->lastInsertId();
    
    // Handle file upload
    if (!empty($_FILES['attachment']['name'][0])) {
        $uploadDir = '../uploads/' . date('Y/m/');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        foreach ($_FILES['attachment']['name'] as $key => $name) {
            if ($_FILES['attachment']['error'][$key] === UPLOAD_ERR_OK) {
                $ext = pathinfo($name, PATHINFO_EXTENSION);
                $newName = uniqid() . '.' . $ext;
                $filePathRel = 'uploads/' . date('Y/m/') . $newName;
                $filePathFull = '../' . $filePathRel;
                
                if (move_uploaded_file($_FILES['attachment']['tmp_name'][$key], $filePathFull)) {
                    $insertAttachment = $db->prepare("INSERT INTO attachments (ticket_id, filename, original_name, file_type, file_size) VALUES (?, ?, ?, ?, ?)");
                    $insertAttachment->execute([
                        $ticketId,
                        $filePathRel, // Store relative path as used in the system
                        $name,
                        $_FILES['attachment']['type'][$key],
                        $_FILES['attachment']['size'][$key]
                    ]);
                }
            }
        }
    }
    
    // Add initial update log
    $logSql = "INSERT INTO ticket_updates (ticket_id, action, new_value, comment) VALUES (?, 'created', 'open', 'สร้างรายการแจ้งซ่อมใหม่')";
    $db->prepare($logSql)->execute([$ticketId]);
    
    // Get department and category names for notification
    $deptStmt = $db->prepare("SELECT name FROM departments WHERE id = ?");
    $deptStmt->execute([$departmentId]);
    $deptName = $deptStmt->fetch()['name'] ?? 'N/A';
    
    $catStmt = $db->prepare("SELECT name FROM categories WHERE id = ?");
    $catStmt->execute([$categoryId]);
    $catName = $catStmt->fetch()['name'] ?? 'N/A';
    
    // Send Telegram notification
    notifyNewTicket([
        'ticket_number' => $ticketNumber,
        'requester_name' => $requesterName,
        'department_name' => $deptName,
        'category_name' => $catName,
        'priority' => $priority,
        'title' => $title,
        'description' => $description
    ]);
    
    echo json_encode([
        'success' => true, 
        'ticket_number' => $ticketNumber,
        'message' => 'ส่งแจ้งซ่อมเรียบร้อยแล้ว'
    ]);
    
} catch (PDOException $e) {
    error_log("Ticket creation failed: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด กรุณาลองใหม่อีกครั้ง: ' . $e->getMessage()]);
}
