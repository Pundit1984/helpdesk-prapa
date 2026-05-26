<?php
/**
 * หน้าแรก - รายการแจ้งซ่อมทั้งหมด
 * IT Helpdesk System - กองการประปา เทศบาลนครภูเก็ต
 */

require_once 'config/database.php';

$pageTitle = 'รายการแจ้งซ่อม';

// Get filter parameters
$search = $_GET['search'] ?? '';
$department = $_GET['department'] ?? '';
$category = $_GET['category'] ?? '';
$status = $_GET['status'] ?? '';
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

if ($department) {
    $where[] = "t.department_id = ?";
    $params[] = $department;
}

if ($category) {
    $where[] = "t.category_id = ?";
    $params[] = $category;
}

if ($status) {
    if ($status === 'resolved') {
        $where[] = "t.status IN ('resolved', 'closed')";
    } else {
        $where[] = "t.status = ?";
        $params[] = $status;
    }
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Get total count
$countSql = "SELECT COUNT(*) as total FROM tickets t {$whereClause}";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$total = $stmt->fetch()['total'];
$totalPages = ceil($total / $perPage);

// Get tickets
$sql = "SELECT t.*, d.name as department_name, c.name as category_name, c.icon as category_icon, 
        sd.name as sub_department_name, u.fullname as assigned_to_name,
        (SELECT COUNT(*) FROM attachments WHERE ticket_id = t.id) as attachment_count,
        (SELECT filename FROM attachments WHERE ticket_id = t.id LIMIT 1) as attachment_image
        FROM tickets t
        LEFT JOIN departments d ON t.department_id = d.id
        LEFT JOIN categories c ON t.category_id = c.id
        LEFT JOIN sub_departments sd ON t.sub_department_id = sd.id
        LEFT JOIN users u ON t.assigned_to = u.id
        {$whereClause}
        ORDER BY t.created_at DESC, t.id DESC
        LIMIT {$perPage} OFFSET {$offset}";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

// Get filter options
$departments = getDepartments();
$categories = getCategories();

// Status labels
$statusLabels = [
    'open' => 'รอรับเรื่อง',
    'accepted' => 'รับเรื่อง',
    'in_progress' => 'กำลังดำเนินการ',
    'resolved' => 'เสร็จสิ้น',
    'cancelled' => 'ยกเลิก'
];

$priorityLabels = [
    'low' => ['label' => 'ปกติ', 'color' => '#10b981', 'icon' => 'fa-flag'],
    'medium' => ['label' => 'ปกติ', 'color' => '#3b82f6', 'icon' => 'fa-flag'],
    'high' => ['label' => 'เร่งด่วน', 'color' => '#f59e0b', 'icon' => 'fa-bolt'],
    'urgent' => ['label' => 'ด่วนมาก', 'color' => '#ef4444', 'icon' => 'fa-fire']
];

// Format date Thai
function formatThaiDate($date) {
    $months = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $timestamp = strtotime($date);
    $day = date('j', $timestamp);
    $month = $months[intval(date('n', $timestamp))];
    $year = date('Y', $timestamp) + 543;
    $time = date('H:i', $timestamp);
    return "{$day} {$month} {$year}<br><span style='color: var(--gray-500); font-size: 0.85em;'>{$time} น.</span>";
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

<!-- Main Content -->
<main>
    <!-- Stats Cards -->
    <?php $stats = getTicketStats(); ?>
    <div class="stats-grid">
        <div class="stat-card total">
            <div class="stat-icon" style="background: #E3F2FD; color: #1565C0;"><i class="fas fa-file-alt"></i></div>
            <div style="margin-left: 1rem;">
                <div class="stat-value"><?php echo $stats['total'] ?? ($stats['open_count'] + $stats['accepted_count'] + $stats['in_progress_count'] + $stats['resolved_count']); ?></div>
                <div class="stat-label">รายการทั้งหมด</div>
            </div>
        </div>
        <div class="stat-card pending">
             <div class="stat-icon" style="background: #FFF8E1; color: #F57F17;"><i class="fas fa-exclamation-triangle"></i></div>
             <div style="margin-left: 1rem;">
                <div class="stat-value"><?php echo $stats['open_count']; ?></div>
                <div class="stat-label">รอดำเนินการ</div>
             </div>
        </div>
        <div class="stat-card in-progress">
            <div class="stat-icon" style="background: #FFF3E0; color: #EF6C00;"><i class="fas fa-clock"></i></div>
            <div style="margin-left: 1rem;">
                <div class="stat-value"><?php echo $stats['in_progress_count']; ?></div>
                <div class="stat-label">กำลังดำเนินการ</div>
            </div>
        </div>
        <div class="stat-card completed">
            <div class="stat-icon" style="background: #E8F5E9; color: #2E7D32;"><i class="fas fa-check-circle"></i></div>
            <div style="margin-left: 1rem;">
                <div class="stat-value"><?php echo $stats['resolved_count'] + ($stats['closed_count'] ?? 0); ?></div>
                <div class="stat-label">เสร็จสิ้น</div>
            </div>
        </div>
    </div>

    <!-- Filter & Action Row -->
    <div style="display: flex; gap: 1rem; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap;">
        <form method="GET" style="display: flex; gap: 0.5rem; flex: 1; min-width: 300px;">
            <div style="position: relative; flex: 2; min-width: 200px;">
                <i class="fas fa-search" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--gray-400);"></i>
                <input type="text" name="search" placeholder="ค้นหาชื่อ, แผนก..." value="<?php echo htmlspecialchars($search); ?>" 
                       style="width: 100%; padding: 0.75rem 1rem 0.75rem 2.5rem; border: 1px solid var(--gray-200); border-radius: var(--radius); background: white; font-size: 1.1rem;">
            </div>
            
            <select name="department" style="flex: 1; min-width: 150px; padding: 0.75rem; border: 1px solid var(--gray-200); border-radius: var(--radius); background: white; color: var(--gray-600); font-size: 1.1rem;">
                <option value="">แผนก ทั้งหมด</option>
                <?php foreach ($departments as $dept): ?>
                <option value="<?php echo $dept['id']; ?>" <?php echo $department == $dept['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($dept['name']); ?>
                </option>
                <?php endforeach; ?>
            </select>

            <select name="status" style="flex: 1; min-width: 150px; padding: 0.75rem; border: 1px solid var(--gray-200); border-radius: var(--radius); background: white; color: var(--gray-600); font-size: 1.1rem;">
                <option value="">สถานะ ทั้งหมด</option>
                <?php foreach ($statusLabels as $key => $label): ?>
                <option value="<?php echo $key; ?>" <?php echo $status == $key ? 'selected' : ''; ?>>
                    <?php echo $label; ?>
                </option>
                <?php endforeach; ?>
            </select>

            <div style="display: flex; gap: 0.5rem;">
                <button type="submit" class="btn btn-primary" style="padding: 0.75rem 1.25rem; border-radius: var(--radius-md); font-size: 1.1rem;">
                    <i class="fas fa-search"></i> ค้นหา
                </button>
                <a href="index.php" class="btn btn-secondary" style="padding: 0.75rem 1.25rem; border-radius: var(--radius-md); background: #f8fafc; border: 1px solid var(--gray-200); color: var(--gray-600); font-size: 1.1rem;">
                    <i class="fas fa-sync-alt"></i> ล้าง
                </a>
            </div>
        </form>

        <button type="button" class="btn btn-primary" style="padding: 0.75rem 1.5rem; border-radius: var(--radius);" onclick="openTicketModal()">
            <i class="fas fa-plus"></i> แจ้งซ่อม/บริการ
        </button>
    </div>

    <!-- Ticket List Table -->
    <div class="card fade-in" style="box-shadow: var(--shadow-sm); border: none;">
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th style="width: 60px; text-align: center;">ลำดับ</th>
                        <th>เลขที่ใบงาน</th>
                        <th>ชื่อ</th>
                        <th>แผนก</th>
                        <th>หมวด</th>
                        <th style="text-align: center;">ความเร่งด่วน</th>
                        <th style="text-align: center;">รูปภาพ</th>
                        <th>รายละเอียด</th>
                        <th style="text-align: center;">สถานะ Admin</th>
                        <th>ผู้รับผิดชอบ</th>
                        <th>วันที่แจ้ง</th>
                        <th>วันที่ซ่อมเสร็จ</th>
                        <th style="text-align: center;">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tickets)): ?>
                    <tr>
                        <td colspan="12" style="text-align: center; padding: 3rem;">
                            <i class="fas fa-inbox" style="font-size: 3rem; color: var(--gray-300); display: block; margin-bottom: 1rem;"></i>
                            <p style="color: var(--gray-500);">ไม่พบรายการแจ้งซ่อม</p>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($tickets as $index => $ticket): ?>
                    <tr style="transition: background-color 0.2s;">
                        <td style="text-align: center; color: var(--gray-900); font-weight: 500;">
                            <?php echo $total - ($offset + $index); ?>
                        </td>
                        <td>
                            <a href="track-ticket.php?id=<?php echo $ticket['ticket_number']; ?>" style="font-weight: 600; color: var(--primary); text-decoration: none;">
                                <?php echo htmlspecialchars($ticket['ticket_number']); ?>
                            </a>
                            <?php if (($ticket['status'] === 'resolved' || $ticket['status'] === 'closed') && empty($ticket['rating'])): ?>
                                <div style="margin-top: 2px;">
                                    <a href="track-ticket.php?id=<?php echo $ticket['ticket_number']; ?>&eval=1" class="btn btn-sm" style="background: #f59e0b; color: white; font-size: 0.65rem; padding: 1px 6px; line-height: 1.2;">ประเมิน</a>
                                </div>
                            <?php elseif (!empty($ticket['rating'])): ?>
                                <div style="margin-top: 2px; color: #f59e0b; font-size: 0.7rem;">
                                    <?php for($i=1; $i<=5; $i++) echo $i <= $ticket['rating'] ? '★' : '☆'; ?>
                                </div>
                            <?php endif; ?>
                        </td>

                        <td style="font-weight: 500; color: var(--gray-800);">
                            <?php echo htmlspecialchars($ticket['requester_name']); ?>
                        </td>
                            <td style="color: var(--gray-600);">
                                <div><?php echo htmlspecialchars($ticket['department_name']); ?></div>
                                <?php if (!empty($ticket['sub_department_name'])): ?>
                                    <div style="font-size: 0.85rem; color: #1565C0; margin-top: 0.1rem;">
                                        <?php echo htmlspecialchars($ticket['sub_department_name']); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="color: var(--gray-600);">
                                <?php echo htmlspecialchars($ticket['category_name']); ?>
                            </td>
                        <td style="text-align: center;">
                            <span style="color: <?php echo $priorityLabels[$ticket['priority']]['color']; ?>; font-weight: 600; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.35rem; justify-content: center; width: 100%;">
                                <i class="fas <?php echo $priorityLabels[$ticket['priority']]['icon']; ?>"></i>
                                <?php echo $priorityLabels[$ticket['priority']]['label']; ?>
                            </span>
                        </td>
                            </span>
                        </td>
                        <td style="text-align: center;">
                            <?php if ($ticket['attachment_count'] > 0 && !empty($ticket['attachment_image'])): ?>
                                <a href="javascript:void(0);" onclick="showImage('<?php echo htmlspecialchars($ticket['attachment_image']); ?>', '<?php echo htmlspecialchars($ticket['title']); ?>')" style="color: var(--primary);">
                                    <i class="far fa-image"></i>
                                </a>
                            <?php elseif ($ticket['attachment_count'] > 0): ?>
                                <a href="track-ticket.php?id=<?php echo $ticket['ticket_number']; ?>" style="color: var(--primary);">
                                    <i class="far fa-file"></i>
                                </a>
                            <?php else: ?>
                                <span style="color: var(--gray-300);">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                             <a href="track-ticket.php?id=<?php echo $ticket['ticket_number']; ?>" style="color: var(--gray-700); text-decoration: none;">
                                <?php echo htmlspecialchars(mb_substr($ticket['title'], 0, 30)); ?>
                                <?php echo mb_strlen($ticket['title']) > 30 ? '...' : ''; ?>
                             </a>
                        </td>
                        <td style="text-align: center;">
                            <span class="badge badge-<?php echo $ticket['status'] === 'closed' ? 'resolved' : $ticket['status']; ?>" style="border-radius: 99px;">
                                <?php echo $statusLabels[$ticket['status']] ?? 'เสร็จสิ้น'; ?>
                            </span>
                        </td>
                        <td style="color: var(--gray-600); font-size: 0.9rem;">
                            <?php if (!empty($ticket['assigned_to_name'])): ?>
                                <span style="display: inline-flex; align-items: center; gap: 0.25rem;">
                                    <i class="fas fa-user-circle" style="color: var(--gray-400);"></i>
                                    <?php echo htmlspecialchars($ticket['assigned_to_name']); ?>
                                </span>
                            <?php else: ?>
                                <span style="display: inline-flex; align-items: center; gap: 0.25rem; color: var(--gray-400);">
                                    <i class="fas fa-user-shield"></i> Admin
                                </span>
                            <?php endif; ?>
                        </td>
                        <td style="color: var(--gray-600); font-size: 0.9rem;">
                            <?php echo formatThaiDate($ticket['created_at']); ?>
                        </td>
                        <td style="color: var(--success); font-size: 0.9rem; font-weight: 500;">
                            <?php 
                                if (!empty($ticket['resolved_at'])) {
                                    echo formatThaiDate($ticket['resolved_at']);
                                    echo '<div style="font-size: 0.75rem; color: var(--gray-500); margin-top: 2px;">';
                                    echo '<i class="far fa-clock" style="font-size: 0.7rem;"></i> ' . calculateDuration($ticket['created_at'], $ticket['resolved_at']);
                                    echo '</div>';
                                } else {
                                    echo '<span style="color: var(--gray-300);">-</span>';
                                }
                            ?>
                        </td>
                        <td style="text-align: center;">
                            <a href="track-ticket.php?id=<?php echo $ticket['ticket_number']; ?>" class="btn btn-sm btn-primary" style="padding: 0.4rem 0.8rem; font-size: 0.85rem; border-radius: 6px; display: inline-flex; align-items: center; gap: 0.4rem;">
                                <i class="fas fa-eye"></i> ดูรายละเอียด
                            </a>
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
                <a href="?page=1&search=<?php echo urlencode($search); ?>&department=<?php echo $department; ?>&category=<?php echo $category; ?>&status=<?php echo $status; ?>">
                    <i class="fas fa-angle-double-left"></i>
                </a>
                <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&department=<?php echo $department; ?>&category=<?php echo $category; ?>&status=<?php echo $status; ?>">
                    <i class="fas fa-angle-left"></i>
                </a>
                <?php endif; ?>
                
                <?php
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                for ($i = $startPage; $i <= $endPage; $i++):
                ?>
                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&department=<?php echo $department; ?>&category=<?php echo $category; ?>&status=<?php echo $status; ?>" 
                   class="<?php echo $i == $page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&department=<?php echo $department; ?>&category=<?php echo $category; ?>&status=<?php echo $status; ?>">
                    <i class="fas fa-angle-right"></i>
                </a>
                <a href="?page=<?php echo $totalPages; ?>&search=<?php echo urlencode($search); ?>&department=<?php echo $department; ?>&category=<?php echo $category; ?>&status=<?php echo $status; ?>">
                    <i class="fas fa-angle-double-right"></i>
                </a>
                <?php endif; ?>
            </div>
            <div style="text-align: center; font-size: 0.875rem; color: var(--gray-500);">
                แสดง <?php echo $offset + 1; ?> ถึง <?php echo min($offset + $perPage, $total); ?> จาก <?php echo $total; ?> รายการ
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Quick Links -->
    <div style="display: flex; gap: 1rem; justify-content: center; margin-top: 2rem;">
        <button type="button" class="btn btn-primary btn-lg" onclick="openTicketModal()">
            <i class="fas fa-plus-circle"></i> แจ้งซ่อมใหม่
        </button>
        <a href="track-ticket.php" class="btn btn-secondary btn-lg">
            <i class="fas fa-search"></i> ติดตามสถานะ
        </a>
    </div>
</main>

<!-- Image Modal (Modern Lightbox) -->
<div id="imageModal" class="image-modal" style="display: none;">
    <div class="image-modal-content">
        <button type="button" class="image-modal-close" onclick="closeImageModal()">&times;</button>
        <img id="modalImage" alt="แนบรูปภาพใบงาน">
        <div id="caption" class="image-modal-caption"></div>
    </div>
</div>

<script>
function showImage(src, title) {
    var modal = document.getElementById("imageModal");
    var modalImg = document.getElementById("modalImage");
    var captionText = document.getElementById("caption");
    modal.style.display = "flex";
    modalImg.src = src;
    captionText.innerHTML = title;
}

function closeImageModal() {
    var modal = document.getElementById("imageModal");
    modal.style.display = "none";
}

// Close modal when clicking outside of content
window.addEventListener('click', function(event) {
    var modal = document.getElementById("imageModal");
    if (!modal) return;
    if (event.target === modal) {
        closeImageModal();
    }
});

// Close modal with ESC key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape' || event.key === 'Esc') {
        var modal = document.getElementById("imageModal");
        if (modal && modal.style.display !== 'none') {
            closeImageModal();
        }
    }
});

</script>

<?php include 'includes/ticket-modal.php'; ?>
<?php include 'includes/footer.php'; ?>
