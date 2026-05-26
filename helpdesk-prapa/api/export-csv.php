<?php
/**
 * Export Tickets to CSV
 * IT Helpdesk System - กองการประปา เทศบาลนครภูเก็ต
 */

require_once __DIR__ . '/../config/database.php';

// Check admin login
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../admin/login.php');
    exit;
}

$db = getDB();

// Get all tickets
$sql = "SELECT t.ticket_number, t.requester_name, t.requester_phone, t.title, t.description,
               t.priority, t.status, t.created_at, t.updated_at, t.resolved_at,
               d.name as department_name, c.name as category_name, u.fullname as assigned_to
        FROM tickets t
        LEFT JOIN departments d ON t.department_id = d.id
        LEFT JOIN categories c ON t.category_id = c.id
        LEFT JOIN users u ON t.assigned_to = u.id
        ORDER BY t.created_at DESC";

$tickets = $db->query($sql)->fetchAll();

// Status labels
$statusLabels = [
    'open' => 'เปิด',
    'in_progress' => 'กำลังดำเนินการ',
    'waiting' => 'รอตอบกลับ',
    'resolved' => 'แก้ไขแล้ว',
    'closed' => 'ปิด'
];

$priorityLabels = [
    'low' => 'ต่ำ',
    'medium' => 'ปานกลาง',
    'high' => 'สูง',
    'urgent' => 'ด่วนมาก'
];

// Set headers for CSV download
$filename = 'helpdesk_tickets_' . date('Y-m-d_His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Create output stream
$output = fopen('php://output', 'w');

// Add UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header row
fputcsv($output, [
    'หมายเลข',
    'ผู้แจ้ง',
    'เบอร์โทร',
    'หน่วยงาน',
    'ประเภท',
    'หัวข้อ',
    'รายละเอียด',
    'ความสำคัญ',
    'สถานะ',
    'ผู้รับผิดชอบ',
    'วันที่แจ้ง',
    'วันที่อัพเดท',
    'วันที่แก้ไข'
]);

// Data rows
foreach ($tickets as $ticket) {
    fputcsv($output, [
        $ticket['ticket_number'],
        $ticket['requester_name'],
        $ticket['requester_phone'],
        $ticket['department_name'],
        $ticket['category_name'],
        $ticket['title'],
        $ticket['description'],
        $priorityLabels[$ticket['priority']] ?? $ticket['priority'],
        $statusLabels[$ticket['status']] ?? $ticket['status'],
        $ticket['assigned_to'],
        $ticket['created_at'],
        $ticket['updated_at'],
        $ticket['resolved_at']
    ]);
}

fclose($output);
exit;
