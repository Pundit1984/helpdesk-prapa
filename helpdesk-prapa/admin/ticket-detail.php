<?php
/**
 * Admin Ticket Detail
 * IT Helpdesk System - กองการประปา เทศบาลนครภูเก็ต
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/telegram.php';

$pageTitle = 'รายละเอียด Ticket';
$ticketId = intval($_GET['id'] ?? 0);
$success = $_GET['created'] ?? false;
$updateSuccess = false;
$error = '';

$db = getDB();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_status') {
        $newStatus = $_POST['status'] ?? '';
        $comment = trim($_POST['comment'] ?? '');
        $resolution = trim($_POST['resolution'] ?? '');
        
        // Get current ticket
        $currentTicket = $db->prepare("SELECT * FROM tickets WHERE id = ?");
        $currentTicket->execute([$ticketId]);
        $current = $currentTicket->fetch();
        
        if ($current && $newStatus) {
            $oldStatus = $current['status'];
            
            // Update ticket
            $updateSql = "UPDATE tickets SET status = ?, resolution = ?, updated_at = NOW()";
            $params = [$newStatus, $resolution];
            
            if ($newStatus === 'resolved' || $newStatus === 'closed') {
                $updateSql .= ", resolved_at = NOW()";
            }
            if ($newStatus === 'closed') {
                $updateSql .= ", closed_at = NOW()";
            }
            
            $updateSql .= " WHERE id = ?";
            $params[] = $ticketId;
            
            $db->prepare($updateSql)->execute($params);
            
            // Add log
            $logSql = "INSERT INTO ticket_updates (ticket_id, user_id, action, old_value, new_value, comment, is_public) 
                       VALUES (?, ?, 'status_change', ?, ?, ?, 1)";
            $db->prepare($logSql)->execute([$ticketId, $_SESSION['admin_id'], $oldStatus, $newStatus, $comment]);
            
            // Send Telegram notification
            notifyTicketUpdate([
                'ticket_number' => $current['ticket_number'],
                'requester_name' => $current['requester_name'],
                'title' => $current['title']
            ], $oldStatus, $newStatus, $comment);
            
            $updateSuccess = true;
        }
    } elseif ($action === 'assign_ticket' && $_SESSION['admin_role'] === 'admin') {
        $assignedTo = intval($_POST['assigned_to'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');
        
        $assignedSql = "UPDATE tickets SET assigned_to = ?, updated_at = NOW() WHERE id = ?";
        $db->prepare($assignedSql)->execute([$assignedTo ?: null, $ticketId]);
        
        // Get user name
        $assigneeName = 'ไม่ระบุ';
        if ($assignedTo) {
            $u = $db->query("SELECT fullname FROM users WHERE id = {$assignedTo}")->fetch();
            if ($u) $assigneeName = $u['fullname'];
        }
        
        $logSql = "INSERT INTO ticket_updates (ticket_id, user_id, action, new_value, comment, is_public) 
                   VALUES (?, ?, 'assignment', ?, ?, 1)";
        $db->prepare($logSql)->execute([$ticketId, $_SESSION['admin_id'], $assigneeName, $comment]);
        
        $updateSuccess = true;
    } elseif ($action === 'add_comment') {
        $comment = trim($_POST['comment'] ?? '');
        if ($comment) {
            $logSql = "INSERT INTO ticket_updates (ticket_id, user_id, action, comment, is_public) 
                       VALUES (?, ?, 'comment', ?, 1)";
            $db->prepare($logSql)->execute([$ticketId, $_SESSION['admin_id'], $comment]);
            $updateSuccess = true;
        }
    }
}

// Get ticket
$sql = "SELECT t.*, d.name as department_name, c.name as category_name, c.icon as category_icon,
               u.fullname as assigned_name
        FROM tickets t
        LEFT JOIN departments d ON t.department_id = d.id
        LEFT JOIN categories c ON t.category_id = c.id
        LEFT JOIN users u ON t.assigned_to = u.id
        WHERE t.id = ?";
$stmt = $db->prepare($sql);
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    header('Location: index.php');
    exit;
}

// Get updates
$updateSql = "SELECT tu.*, u.fullname as user_name
              FROM ticket_updates tu
              LEFT JOIN users u ON tu.user_id = u.id
              WHERE tu.ticket_id = ?
              ORDER BY tu.created_at DESC";
$stmt = $db->prepare($updateSql);
$stmt->execute([$ticketId]);
$updates = $stmt->fetchAll();

// Get attachments
$attachSql = "SELECT * FROM attachments WHERE ticket_id = ?";
$stmt = $db->prepare($attachSql);
$stmt->execute([$ticketId]);
$attachments = $stmt->fetchAll();

// Get active users for assignment
$users = $db->query("SELECT id, fullname, role FROM users WHERE status = 'active' ORDER BY fullname ASC")->fetchAll();

// Status labels
$statusLabels = [
    'open' => ['label' => 'รอรับเรื่อง', 'color' => '#dc2626'],
    'accepted' => ['label' => 'รับเรื่อง', 'color' => '#3b82f6'],
    'in_progress' => ['label' => 'กำลังดำเนินการ', 'color' => '#10b981'],
    'resolved' => ['label' => 'เสร็จสิ้น', 'color' => '#2E7D32']
];

$priorityLabels = [
    'low' => ['label' => 'ปกติ', 'color' => '#2E7D32'],
    'medium' => ['label' => 'ปกติ', 'color' => '#1976D2'],
    'high' => ['label' => 'เร่งด่วน', 'color' => '#f59e0b'],
    'urgent' => ['label' => 'ด่วนมาก', 'color' => '#b91c1c']
];

function formatThaiDateTime($date) {
    if (!$date) return '-';
    $months = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $timestamp = strtotime($date);
    $day = date('j', $timestamp);
    $month = $months[intval(date('n', $timestamp))];
    $year = date('Y', $timestamp) + 543;
    $time = date('H:i', $timestamp);
    return "{$day} {$month} {$year} {$time} น.";
}

function calculateDuration($start, $end) {
    if (!$start || !$end) return '';
    $startTime = new DateTime($start);
    $endTime = new DateTime($end);
    $interval = $startTime->diff($endTime);
    
    $parts = [];
    if ($interval->d > 0) $parts[] = $interval->d . ' วัน';
    if ($interval->h > 0) $parts[] = $interval->h . ' ชม.';
    if ($interval->i > 0 || empty($parts)) $parts[] = $interval->i . ' น.';
    
    return implode(' ', $parts);
}

include 'includes/header.php';
?>

<div class="page-container">

<!-- Page Header -->
<div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h1 class="page-title"><i class="fas fa-ticket-alt"></i> #<?php echo htmlspecialchars($ticket['ticket_number']); ?></h1>
        <p class="page-subtitle"><?php echo htmlspecialchars($ticket['title']); ?></p>
    </div>
    <a href="tickets.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> กลับ
    </a>
</div>

<?php if ($success): ?>
<div class="alert alert-success">
    <i class="fas fa-check-circle"></i>
    <span>สร้าง Ticket สำเร็จ!</span>
</div>
<?php endif; ?>

<?php if ($updateSuccess): ?>
<div class="alert alert-success">
    <i class="fas fa-check-circle"></i>
    <span>อัพเดทสำเร็จ!</span>
</div>
<?php endif; ?>

<div class="grid-detail">
    <!-- Main Content -->
    <div>
        <!-- Ticket Info -->
        <div class="card fade-in" style="margin-bottom: 1.5rem;">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-info-circle"></i> ข้อมูล Ticket</h3>
                <?php 
                $displayStatus = ($ticket['status'] === 'closed') ? 'resolved' : $ticket['status'];
                ?>
                <span class="badge badge-<?php echo $displayStatus; ?>" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                    <?php echo $statusLabels[$displayStatus]['label'] ?? $displayStatus; ?>
                </span>
            </div>
            <div class="card-body">
                <div class="ticket-meta">
                <div class="ticket-meta">
                    <div class="meta-item">
                        <label><i class="fas fa-user"></i> ผู้แจ้ง</label>
                        <span><?php echo htmlspecialchars($ticket['requester_name']); ?></span>
                    </div>
                    <?php if ($ticket['assigned_name']): ?>
                    <div class="meta-item">
                        <label><i class="fas fa-user-cog"></i> ผู้รับผิดชอบ</label>
                        <span style="font-weight: 600; color: var(--primary);"><?php echo htmlspecialchars($ticket['assigned_name']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="meta-item">
                        <label><i class="fas fa-building"></i> หน่วยงาน</label>
                        <span><?php echo htmlspecialchars($ticket['department_name']); ?></span>
                    </div>
                    <div class="meta-item">
                        <label><i class="fas fa-folder"></i> หมวดหมู่</label>
                        <span><?php echo htmlspecialchars($ticket['category_name']); ?></span>
                    </div>
                    <div class="meta-item">
                        <label><i class="fas fa-flag"></i> ความสำคัญ</label>
                        <span class="badge" style="background: <?php echo $priorityLabels[$ticket['priority']]['color']; ?>; color: white; border-radius: 99px; padding: 0.2rem 0.75rem; font-size: 0.8rem;">
                            <?php echo $priorityLabels[$ticket['priority']]['label']; ?>
                        </span>
                    </div>
                    <div class="meta-item">
                        <label><i class="fas fa-calendar"></i> วันที่แจ้ง</label>
                        <span><?php echo formatThaiDateTime($ticket['created_at']); ?></span>
                    </div>
                    <?php if ($ticket['resolved_at']): ?>
                    <div class="meta-item">
                        <label><i class="fas fa-calendar-check"></i> วันที่ซ่อมเสร็จ</label>
                        <span>
                            <?php echo formatThaiDateTime($ticket['resolved_at']); ?>
                            <div style="font-size: 0.85rem; color: var(--success); margin-top: 2px;">
                                <i class="far fa-clock"></i> ใช้เวลา: <?php echo calculateDuration($ticket['created_at'], $ticket['resolved_at']); ?>
                            </div>
                        </span>
                    </div>
                    <?php endif; ?>
                    <?php if ($ticket['requester_phone']): ?>
                    <div class="meta-item">
                        <label><i class="fas fa-phone"></i> เบอร์โทร</label>
                        <span><?php echo htmlspecialchars($ticket['requester_phone']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <h4 style="margin: 1.5rem 0 0.75rem; color: var(--gray-700);">รายละเอียด</h4>
                <div style="padding: 1rem; background: var(--gray-50); border-radius: var(--radius); white-space: pre-wrap;">
                    <?php echo htmlspecialchars($ticket['description'] ?: 'ไม่มีรายละเอียด'); ?>
                </div>
                
                <?php if (!empty($attachments)): ?>
                <h4 style="margin: 1.5rem 0 0.75rem; color: var(--gray-700);">ไฟล์แนบ</h4>
                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                    <?php foreach ($attachments as $attach): ?>
                    <a href="../<?php echo htmlspecialchars($attach['filename']); ?>" 
                       target="_blank" class="btn btn-secondary btn-sm">
                        <i class="fas fa-file"></i> <?php echo htmlspecialchars($attach['original_name']); ?>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <?php if ($ticket['resolution']): ?>
                <h4 style="margin: 1.5rem 0 0.75rem; color: var(--success);">
                    <i class="fas fa-check-circle"></i> การแก้ไข
                </h4>
                <div style="padding: 1rem; background: rgba(16, 185, 129, 0.1); border-radius: var(--radius); border: 1px solid rgba(16, 185, 129, 0.2); white-space: pre-wrap;">
                    <?php echo htmlspecialchars($ticket['resolution']); ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Updates Timeline -->
        <div class="card fade-in">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-history"></i> ประวัติการดำเนินการ</h3>
            </div>
            <div class="card-body">
                <?php if (empty($updates)): ?>
                <p style="text-align: center; color: var(--gray-400); padding: 2rem;">ยังไม่มีการอัพเดท</p>
                <?php else: ?>
                <div class="timeline" style="padding-left: 1.5rem; border-left: 2px solid var(--gray-200);">
                    <?php foreach ($updates as $update): ?>
                    <div style="position: relative; padding-bottom: 1.5rem; padding-left: 1.5rem;">
                        <div style="position: absolute; left: -9px; top: 0; width: 16px; height: 16px; background: var(--primary); border-radius: 50%; border: 2px solid white;"></div>
                        <div style="font-size: 0.75rem; color: var(--gray-400); margin-bottom: 0.25rem;">
                            <?php echo formatThaiDateTime($update['created_at']); ?>
                            <?php if ($update['user_name']): ?>
                            - <?php echo htmlspecialchars($update['user_name']); ?>
                            <?php endif; ?>
                        </div>
                        <div style="padding: 0.75rem; background: var(--gray-50); border-radius: var(--radius);">
                            <?php if ($update['action'] === 'status_change'): ?>
                            <strong>เปลี่ยนสถานะ:</strong>
                            <span class="badge badge-<?php echo ($update['old_value'] === 'closed' ? 'resolved' : $update['old_value']); ?>"><?php echo $statusLabels[$update['old_value']]['label'] ?? ($update['old_value'] === 'closed' ? 'เสร็จสิ้น' : $update['old_value']); ?></span>
                            → 
                            <span class="badge badge-<?php echo ($update['new_value'] === 'closed' ? 'resolved' : $update['new_value']); ?>"><?php echo $statusLabels[$update['new_value']]['label'] ?? ($update['new_value'] === 'closed' ? 'เสร็จสิ้น' : $update['new_value']); ?></span>
                            <?php elseif ($update['action'] === 'created'): ?>
                            <strong>สร้าง Ticket ใหม่</strong>
                            <?php elseif ($update['action'] === 'assignment'): ?>
                            <strong>มอบหมายงานให้:</strong> <?php echo htmlspecialchars($update['new_value']); ?>
                            <?php elseif ($update['action'] === 'comment'): ?>
                            <strong>เพิ่มความคิดเห็น</strong>
                            <?php endif; ?>
                            
                            <?php if ($update['comment']): ?>
                            <p style="margin-top: 0.5rem; color: var(--gray-600);">
                                <?php echo nl2br(htmlspecialchars($update['comment'])); ?>
                            </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Sidebar Actions -->
    <div>
        <!-- Update Status -->
        <div class="card fade-in" style="margin-bottom: 1.5rem;">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-edit"></i> อัพเดทสถานะ</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="update_status">
                    
                    <div class="form-group">
                        <label class="form-label">สถานะ</label>
                        <select name="status" class="form-control">
                            <?php 
                            $currentVal = ($ticket['status'] === 'closed') ? 'resolved' : $ticket['status'];
                            foreach ($statusLabels as $key => $status): 
                            ?>
                            <option value="<?php echo $key; ?>" <?php echo $currentVal === $key ? 'selected' : ''; ?>>
                                <?php echo $status['label']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">การแก้ไข/หมายเหตุ</label>
                        <textarea name="resolution" class="form-control" rows="3" 
                                  placeholder="อธิบายการแก้ไขหรือหมายเหตุ..."><?php echo htmlspecialchars($ticket['resolution'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">ความคิดเห็น (จะแสดงใน Timeline)</label>
                        <textarea name="comment" class="form-control" rows="2" 
                                  placeholder="เพิ่มความคิดเห็น..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-save"></i> บันทึก
                    </button>
                </form>
            </div>
        </div>
        
        <?php if ($_SESSION['admin_role'] === 'admin'): ?>
        <!-- Assign Ticket -->
         <div class="card fade-in" style="margin-bottom: 1.5rem;">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-user-check"></i> มอบหมายงาน</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="assign_ticket">
                    
                    <div class="form-group">
                        <label class="form-label">ผู้รับผิดชอบ</label>
                        <select name="assigned_to" class="form-control">
                            <option value="">-- ไม่ระบุ --</option>
                            <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>" <?php echo $ticket['assigned_to'] == $user['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($user['fullname']); ?> (<?php echo ucfirst($user['role']); ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">หมายเหตุ (Optional)</label>
                        <textarea name="comment" class="form-control" rows="2" 
                                  placeholder="เพิ่มหมายเหตุ..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-save"></i> บันทึกการมอบหมาย
                    </button>
                </form>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Add Comment -->
        <div class="card fade-in">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-comment"></i> เพิ่มความคิดเห็น</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="add_comment">
                    
                    <div class="form-group">
                        <textarea name="comment" class="form-control" rows="3" 
                                  placeholder="พิมพ์ความคิดเห็น..." required></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-secondary" style="width: 100%;">
                        <i class="fas fa-paper-plane"></i> ส่ง
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

</div>

<?php include 'includes/footer.php'; ?>
