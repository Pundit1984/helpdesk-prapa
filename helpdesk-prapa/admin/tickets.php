<?php
/**
 * Admin Dashboard - รายการ Ticket
 * IT Helpdesk System - กองการประปา เทศบาลนครภูเก็ต
 */

require_once __DIR__ . '/../config/database.php';

$pageTitle = 'รายการ Ticket';

// Get filter parameters
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$category = $_GET['category'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = intval(getSetting('items_per_page', 25));
$offset = ($page - 1) * $perPage;

// Build query
$db = getDB();
$where = [];
$params = [];

if ($search) {
    $where[] = "(t.ticket_number LIKE ? OR t.requester_name LIKE ? OR t.title LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($status) {
    if ($status === 'resolved') {
        $where[] = "t.status IN ('resolved', 'closed')";
    } else {
        $where[] = "t.status = ?";
        $params[] = $status;
    }
}

if ($category) {
    $where[] = "t.category_id = ?";
    $params[] = $category;
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Get total count
$countSql = "SELECT COUNT(*) as total FROM tickets t {$whereClause}";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$total = $stmt->fetch()['total'];
$totalPages = ceil($total / $perPage);

// Get tickets with reply count and assignee
$sql = "SELECT t.*, d.name as department_name, c.name as category_name,
               u.fullname as assigned_to_name,
               (SELECT COUNT(*) FROM ticket_updates WHERE ticket_id = t.id) as reply_count
        FROM tickets t
        LEFT JOIN departments d ON t.department_id = d.id
        LEFT JOIN categories c ON t.category_id = c.id
        LEFT JOIN users u ON t.assigned_to = u.id
        {$whereClause}
        ORDER BY t.created_at DESC
        LIMIT {$perPage} OFFSET {$offset}";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

// Get stats
$stats = getTicketStats();
$categories = getCategories();

// Status labels
// Status labels
$statusLabels = [
    'open' => 'รอรับเรื่อง',
    'accepted' => 'รับเรื่อง',
    'in_progress' => 'กำลังดำเนินการ',
    'resolved' => 'เสร็จสิ้น',
    'cancelled' => 'ยกเลิก'
];

$categoryBadges = [
    'Support' => 'support',
    'Sales' => 'sales',
    'Account' => 'account',
    'Abuse' => 'abuse'
];

$priorityLabels = [
    'low' => ['label' => 'ปกติ', 'color' => '#2E7D32'],
    'medium' => ['label' => 'ปกติ', 'color' => '#1976D2'],
    'high' => ['label' => 'เร่งด่วน', 'color' => '#f59e0b'],
    'urgent' => ['label' => 'ด่วนมาก', 'color' => '#b91c1c']
];

// Format date Thai
function formatThaiDate($date) {
    $months = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $timestamp = strtotime($date);
    $day = date('j', $timestamp);
    $month = $months[intval(date('n', $timestamp))];
    $year = date('Y', $timestamp) + 543;
    return "{$day} {$month} {$year}";
}

// Format duration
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

<!-- Page Header -->
<div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h1 class="page-title"><i class="fas fa-list-ul"></i> รายการ Ticket</h1>
        <p class="page-subtitle">จัดการและติดตามสถานการณ์แจ้งปัญหา</p>
    </div>
</div>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card waiting">
        <div>
            <div class="stat-label">รายการทั้งหมด</div>
            <div class="stat-value"><?php echo $stats['total'] ?? ($stats['open_count'] + $stats['accepted_count'] + $stats['in_progress_count'] + $stats['resolved_count'] + $stats['closed_count']); ?></div>
        </div>
        <div class="stat-icon waiting" style="background: var(--primary);"><i class="fas fa-file-alt"></i></div>
    </div>
    <div class="stat-card open">
        <div>
            <div class="stat-label">รอดำเนินการ</div>
            <div class="stat-value"><?php echo $stats['open_count']; ?></div>
        </div>
        <div class="stat-icon open"><i class="fas fa-exclamation-triangle"></i></div>
    </div>
    <div class="stat-card in-progress">
        <div>
            <div class="stat-label">กำลังดำเนินการ</div>
            <div class="stat-value"><?php echo $stats['in_progress_count']; ?></div>
        </div>
        <div class="stat-icon in-progress"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card closed">
        <div>
            <div class="stat-label">เสร็จสิ้น</div>
            <div class="stat-value"><?php echo $stats['resolved_count'] + ($stats['closed_count'] ?? 0); ?></div>
        </div>
        <div class="stat-icon closed"><i class="fas fa-check-circle"></i></div>
    </div>
</div>

<!-- Ticket List Card -->
<div class="card fade-in">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-ticket-alt"></i> รายการทั้งหมด</h3>
        <a href="create-ticket.php" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> สร้าง Ticket
        </a>
    </div>
    
    <div class="card-body">
        <!-- Filter Bar -->
        <form method="GET" class="filter-bar" action="tickets.php">
            <div class="search-input">
                <i class="fas fa-search"></i>
                <input type="text" name="search" placeholder="ค้นหา Ticket..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <select name="status" class="form-control" style="width: auto;">
                <option value="">ทุกสถานะ</option>
                <?php foreach ($statusLabels as $key => $label): ?>
                <option value="<?php echo $key; ?>" <?php echo $status === $key ? 'selected' : ''; ?>>
                    <?php echo $label; ?>
                </option>
                <?php endforeach; ?>
            </select>
            
            <select name="category" class="form-control" style="width: auto;">
                <option value="">ทุกหมวด</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat['id']; ?>" <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($cat['name']); ?>
                </option>
                <?php endforeach; ?>
            </select>
            
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-search"></i> ค้นหา
            </button>
            
            <a href="tickets.php" class="btn btn-secondary btn-sm">
                <i class="fas fa-redo"></i> ล้าง
            </a>
        </form>
        
        <!-- Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Ticket</th>
                        <th>หัวข้อ</th>
                        <th>หมวด</th>
                        <th>ผู้รับผิดชอบ</th>
                        <th>สถานะ</th>
                        <th>ความสำคัญ</th>
                        <th>วันที่สร้าง</th>
                        <th>วันที่ซ่อมเสร็จ</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tickets)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 3rem; color: var(--gray-400);">
                            <i class="fas fa-inbox" style="font-size: 2rem; display: block; margin-bottom: 0.5rem;"></i>
                            ไม่พบรายการ
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($tickets as $ticket): ?>
                    <tr class="fade-in">
                        <td data-label="Ticket">
                            <a href="ticket-detail.php?id=<?php echo $ticket['id']; ?>" class="ticket-link">
                                #<?php echo htmlspecialchars($ticket['ticket_number']); ?>
                            </a>
                        </td>
                        <td data-label="หัวข้อ">
                            <div style="font-weight: 600; color: var(--gray-800);"><?php echo htmlspecialchars(mb_substr($ticket['title'], 0, 50)); ?><?php echo mb_strlen($ticket['title']) > 50 ? '...' : ''; ?></div>
                            <div style="font-size: 0.85rem; color: var(--gray-500); margin-top: 2px;">
                                <i class="fas fa-user-edit" style="font-size: 0.75rem; opacity: 0.7;"></i> <?php echo htmlspecialchars($ticket['requester_name']); ?>
                            </div>
                        </td>
                        <td data-label="หมวด">
                            <span class="badge" style="background: rgba(21, 101, 192, 0.1); color: var(--primary);">
                                <?php echo htmlspecialchars($ticket['category_name']); ?>
                            </span>
                        </td>
                        <td data-label="ผู้รับผิดชอบ">
                            <?php if (!empty($ticket['assigned_to_name'])): ?>
                                <span style="display: inline-flex; align-items: center; gap: 0.35rem; color: var(--gray-700); font-weight: 500;">
                                    <i class="fas fa-user-circle" style="color: var(--primary); font-size: 0.9rem;"></i>
                                    <?php echo htmlspecialchars($ticket['assigned_to_name']); ?>
                                </span>
                            <?php else: ?>
                                <span style="display: inline-flex; align-items: center; gap: 0.35rem; color: var(--gray-400);">
                                    <i class="fas fa-user-clock"></i> รอรับเรื่อง
                                </span>
                            <?php endif; ?>
                        </td>
                        <td data-label="สถานะ">
                            <span class="badge badge-<?php echo ($ticket['status'] === 'closed') ? 'resolved' : $ticket['status']; ?>" style="font-size: 0.75rem;">
                                <i class="fas fa-circle" style="font-size: 0.5rem; opacity: 0.5;"></i>
                                <?php echo $statusLabels[$ticket['status']] ?? 'เสร็จสิ้น'; ?>
                            </span>
                        </td>
                        <td data-label="ความสำคัญ">
                            <?php 
                            $pColor = '#10b981'; // Default/Low
                            $pIcon = 'flag';
                            if ($ticket['priority'] === 'urgent') { $pColor = '#ef4444'; $pIcon = 'fire'; }
                            elseif ($ticket['priority'] === 'high') { $pColor = '#f59e0b'; $pIcon = 'bolt'; }
                            elseif ($ticket['priority'] === 'medium') { $pColor = '#3b82f6'; $pIcon = 'flag'; }
                            
                            $pLabel = 'ปกติ';
                            if ($ticket['priority'] === 'urgent') $pLabel = 'ด่วนมาก';
                            elseif ($ticket['priority'] === 'high') $pLabel = 'เร่งด่วน';
                            ?>
                            <span style="color: <?php echo $pColor; ?>; font-weight: 600; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                                <i class="fas fa-<?php echo $pIcon; ?>"></i>
                                <?php echo $pLabel; ?>
                            </span>
                        </td>
                        <td data-label="วันที่สร้าง"><?php echo formatThaiDate($ticket['created_at']); ?></td>
                        <td data-label="วันที่เสร็จ">
                            <?php if ($ticket['resolved_at']): ?>
                                <div style="font-weight: 500; color: var(--success);">
                                    <?php echo formatThaiDate($ticket['resolved_at']); ?>
                                </div>
                                <div style="font-size: 0.75rem; color: var(--gray-500); margin-top: 2px;">
                                    <i class="far fa-clock" style="font-size: 0.7rem;"></i> <?php echo calculateDuration($ticket['created_at'], $ticket['resolved_at']); ?>
                                </div>
                            <?php else: ?>
                                <span style="color: var(--gray-300);">-</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="จัดการ">
                            <div class="action-buttons">
                                <a href="ticket-detail.php?id=<?php echo $ticket['id']; ?>" 
                                   class="btn btn-secondary btn-icon" title="ดูรายละเอียด">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
            <a href="tickets.php?page=1&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&category=<?php echo $category; ?>">
                <i class="fas fa-angle-double-left"></i>
            </a>
            <a href="tickets.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&category=<?php echo $category; ?>">
                <i class="fas fa-angle-left"></i>
            </a>
            <?php endif; ?>
            
            <?php
            $startPage = max(1, $page - 2);
            $endPage = min($totalPages, $page + 2);
            for ($i = $startPage; $i <= $endPage; $i++):
            ?>
            <a href="tickets.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&category=<?php echo $category; ?>" 
               class="<?php echo $i == $page ? 'active' : ''; ?>">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
            
            <?php if ($page < $totalPages): ?>
            <a href="tickets.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&category=<?php echo $category; ?>">
                <i class="fas fa-angle-right"></i>
            </a>
            <a href="tickets.php?page=<?php echo $totalPages; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&category=<?php echo $category; ?>">
                <i class="fas fa-angle-double-right"></i>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
