<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$deptId = intval($_GET['dept_id'] ?? 0);

if (!$deptId) {
    echo json_encode([]);
    exit;
}

$db = getDB();
$stmt = $db->prepare("SELECT id, name FROM sub_departments WHERE department_id = ? AND status = 'active' ORDER BY name");
$stmt->execute([$deptId]);
$subDepts = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($subDepts);
