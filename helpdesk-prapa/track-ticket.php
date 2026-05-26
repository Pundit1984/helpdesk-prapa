<?php
/**
 * หน้าติดตามสถานะ Ticket
 * IT Helpdesk System - กองการประปา เทศบาลนครภูเก็ต
 */

require_once 'config/database.php';

$pageTitle = 'ติดตามสถานะ';
$ticket = null;
$updates = [];
$attachments = [];

$ticketId = $_GET['id'] ?? '';

if ($ticketId) {
    $db = getDB();
    
    // Get ticket details
    $sql = "SELECT t.*, d.name as department_name, c.name as category_name, c.icon as category_icon,
                   u.fullname as assigned_name
            FROM tickets t
            LEFT JOIN departments d ON t.department_id = d.id
            LEFT JOIN categories c ON t.category_id = c.id
            LEFT JOIN users u ON t.assigned_to = u.id
            WHERE t.ticket_number = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$ticketId]);
    $ticket = $stmt->fetch();
    
    if ($ticket) {
        // Handle evaluation submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_evaluation') {
            $rating = intval($_POST['rating'] ?? 0);
            $comment = trim($_POST['comment'] ?? '');
            
            if ($rating >= 1 && $rating <= 5) {
                $updateSql = "UPDATE tickets SET status = 'closed', rating = ?, evaluation_comment = ?, evaluated_at = NOW(), closed_at = NOW() WHERE id = ?";
                $db->prepare($updateSql)->execute([$rating, $comment, $ticket['id']]);
                
                // Add log
                $logComment = 'ผู้ใช้งานประเมินความพึงพอใจ: ' . ($comment ?: 'ไม่มีข้อความ');
                $logSql = "INSERT INTO ticket_updates (ticket_id, action, old_value, new_value, comment, is_public) 
                           VALUES (?, 'status_change', 'resolved', 'closed', ?, 1)";
                $db->prepare($logSql)->execute([$ticket['id'], $logComment]);
                
                // Refresh ticket data
                header("Location: track-ticket.php?id=" . $ticket['ticket_number'] . "&evaluated=true");
                exit;
            }
        }

        // Get updates
        $updateSql = "SELECT tu.*, u.fullname as user_name
                      FROM ticket_updates tu
                      LEFT JOIN users u ON tu.user_id = u.id
                      WHERE tu.ticket_id = ? AND tu.is_public = 1
                      ORDER BY tu.created_at DESC";
        $stmt = $db->prepare($updateSql);
        $stmt->execute([$ticket['id']]);
        $updates = $stmt->fetchAll();
        
        // Get attachments
        $attachSql = "SELECT * FROM attachments WHERE ticket_id = ?";
        $stmt = $db->prepare($attachSql);
        $stmt->execute([$ticket['id']]);
        $attachments = $stmt->fetchAll();
    }
}

// Status labels
$statusLabels = [
    'open' => ['label' => 'รอรับเรื่อง', 'icon' => 'folder-open', 'color' => '#dc2626'],
    'accepted' => ['label' => 'รับเรื่อง', 'icon' => 'check', 'color' => '#3b82f6'],
    'in_progress' => ['label' => 'กำลังดำเนินการ', 'icon' => 'tools', 'color' => '#10b981'],
    'resolved' => ['label' => 'เสร็จสิ้น', 'icon' => 'check-circle', 'color' => '#10b981'],
    'closed' => ['label' => 'เสร็จสิ้น', 'icon' => 'check-circle', 'color' => '#10b981'],
    'cancelled' => ['label' => 'ยกเลิก', 'icon' => 'times-circle', 'color' => '#6b7280']
];

$priorityLabels = [
    'low' => ['label' => 'ปกติ', 'color' => '#10b981', 'icon' => 'fa-flag'],
    'medium' => ['label' => 'ปกติ', 'color' => '#3b82f6', 'icon' => 'fa-flag'],
    'high' => ['label' => 'เร่งด่วน', 'color' => '#f59e0b', 'icon' => 'fa-bolt'],
    'urgent' => ['label' => 'ด่วนมาก', 'color' => '#ef4444', 'icon' => 'fa-fire']
];

// Format date Thai
function formatThaiDateTime($date) {
    $months = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $timestamp = strtotime($date);
    $day = date('j', $timestamp);
    $month = $months[intval(date('n', $timestamp))];
    $year = date('Y', $timestamp) + 543;
    $time = date('H:i', $timestamp);
    return "{$day} {$month} {$year} {$time} น.";
}

include 'includes/header.php';
?>

<!-- Main Content -->
<main>
    <!-- Search Form -->
    <div class="card form-card fade-in" style="margin-bottom: 2rem;">
        <div class="card-body">
            <form method="GET" class="track-form">
                <label class="form-label">ค้นหาด้วยหมายเลขคำขอ</label>
                <div class="search-wrapper" style="display: flex; gap: 0.5rem;">
                    <input type="text" name="id" class="form-control" 
                           placeholder="เช่น TK2601070001" 
                           value="<?php echo htmlspecialchars($ticketId); ?>">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> ค้นหา
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <?php if ($ticketId && !$ticket): ?>
    <!-- Not Found -->
    <div class="card form-card fade-in" style="text-align: center; padding: 3rem;">
        <i class="fas fa-search" style="font-size: 4rem; color: var(--gray-300); margin-bottom: 1rem;"></i>
        <h3 style="color: var(--gray-600); margin-bottom: 1rem;">ไม่พบคำขอ</h3>
        <p style="color: var(--gray-500);">ไม่พบคำขอหมายเลข "<?php echo htmlspecialchars($ticketId); ?>"</p>
        <p style="color: var(--gray-400); font-size: 0.875rem;">กรุณาตรวจสอบหมายเลขอีกครั้ง</p>
        <div style="margin-top: 2rem;">
            <a href="index.php" class="btn btn-primary">
                <i class="fas fa-home"></i> กลับหน้าหลัก
            </a>
        </div>
    </div>
    
    <?php elseif ($ticket): ?>
    <!-- Ticket Details -->
    <div class="card fade-in">
        <div class="card-header" style="background: <?php echo $ticket['theme_color'] ?? 'var(--primary)'; ?>; color: white;">
            <h2 style="color: white;">
                <i class="fas fa-ticket-alt"></i> 
                <?php echo htmlspecialchars($ticket['ticket_number']); ?>
            </h2>
            <span class="badge" style="background: rgba(255,255,255,0.2); color: white; font-size: 1rem; padding: 0.5rem 1rem;">
                <i class="fas fa-<?php echo $statusLabels[$ticket['status']]['icon']; ?>"></i>
                <?php echo $statusLabels[$ticket['status']]['label']; ?>
            </span>
        </div>
        
        <div class="card-body">
            <!-- Ticket Info Grid -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                <div>
                    <div style="font-size: 0.875rem; color: var(--gray-500); margin-bottom: 0.25rem;">
                        <i class="fas fa-user"></i> ผู้แจ้ง
                    </div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($ticket['requester_name']); ?></div>
                    <?php if ($ticket['requester_phone']): ?>
                    <div style="font-size: 0.875rem; color: var(--gray-500);">
                        <i class="fas fa-phone"></i> <?php echo htmlspecialchars($ticket['requester_phone']); ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div>
                    <div style="font-size: 0.875rem; color: var(--gray-500); margin-bottom: 0.25rem;">
                        <i class="fas fa-building"></i> หน่วยงาน
                    </div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($ticket['department_name']); ?></div>
                </div>
                
                <div>
                    <div style="font-size: 0.875rem; color: var(--gray-500); margin-bottom: 0.25rem;">
                        <i class="fas fa-<?php echo $ticket['category_icon']; ?>"></i> ประเภท
                    </div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($ticket['category_name']); ?></div>
                </div>
                
                <div>
                    <div style="font-size: 0.875rem; color: var(--gray-500); margin-bottom: 0.25rem;">
                        <i class="fas fa-flag"></i> ความสำคัญ
                    </div>
                    <div style="font-weight: 600; color: <?php echo $priorityLabels[$ticket['priority']]['color']; ?>; display: flex; align-items: center; gap: 0.35rem;">
                        <i class="fas <?php echo $priorityLabels[$ticket['priority']]['icon']; ?>"></i>
                        <?php echo $priorityLabels[$ticket['priority']]['label']; ?>
                    </div>
                </div>
                
                <div>
                    <div style="font-size: 0.875rem; color: var(--gray-500); margin-bottom: 0.25rem;">
                        <i class="fas fa-calendar"></i> วันที่แจ้ง
                    </div>
                    <div style="font-weight: 600;"><?php echo formatThaiDateTime($ticket['created_at']); ?></div>
                </div>
                
                <?php if ($ticket['assigned_name']): ?>
                <div>
                    <div style="font-size: 0.875rem; color: var(--gray-500); margin-bottom: 0.25rem;">
                        <i class="fas fa-user-cog"></i> ผู้รับผิดชอบ
                    </div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($ticket['assigned_name']); ?></div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Issue Description -->
            <div style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.1rem; color: var(--gray-700); margin-bottom: 0.75rem;">
                    <i class="fas fa-exclamation-circle"></i> อาการ/ปัญหา
                </h3>
                <div style="padding: 1rem; background: var(--gray-50); border-radius: var(--radius-md);">
                    <strong><?php echo htmlspecialchars($ticket['title']); ?></strong>
                    <?php if ($ticket['description']): ?>
                    <p style="margin-top: 0.5rem; white-space: pre-wrap;"><?php echo htmlspecialchars($ticket['description']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($ticket['resolution']): ?>
            <div style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.1rem; color: var(--success); margin-bottom: 0.75rem;">
                    <i class="fas fa-check-circle"></i> การแก้ไข
                </h3>
                <div style="padding: 1rem; background: rgba(16, 185, 129, 0.1); border-radius: var(--radius-md); border: 1px solid rgba(16, 185, 129, 0.2);">
                    <p style="white-space: pre-wrap;"><?php echo htmlspecialchars($ticket['resolution']); ?></p>
                </div>
            </div>
            <?php endif; ?>

            <!-- User Evaluation Display -->
            <?php if ($ticket['rating']): ?>
            <div style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.1rem; color: #f59e0b; margin-bottom: 0.75rem;">
                    <i class="fas fa-star"></i> ผลการประเมิน
                </h3>
                <div style="padding: 1.25rem; background: #fffbeb; border-radius: var(--radius-md); border: 1px solid #fef3c7;">
                    <div style="font-size: 1.5rem; color: #f59e0b; margin-bottom: 0.5rem;">
                        <?php for($i=1; $i<=5; $i++) echo $i <= $ticket['rating'] ? '★' : '☆'; ?>
                    </div>
                    <?php if ($ticket['evaluation_comment']): ?>
                    <p style="color: #92400e; font-style: italic;">"<?php echo htmlspecialchars($ticket['evaluation_comment']); ?>"</p>
                    <?php endif; ?>
                    <div style="font-size: 0.8rem; color: #b45309; margin-top: 0.5rem; opacity: 0.8;">
                        ประเมินเมื่อ: <?php echo formatThaiDateTime($ticket['evaluated_at']); ?>
                    </div>
                </div>
            </div>
            <?php elseif ($ticket['status'] === 'resolved' || $ticket['status'] === 'closed'): ?>
            <div style="margin-bottom: 2rem; text-align: center; padding: 1.5rem; background: #f8fafc; border: 2px dashed #e2e8f0; border-radius: var(--radius-md);">
                <p style="color: var(--gray-600); margin-bottom: 1rem;">คุณพึงพอใจกับการบริการของเราหรือไม่?</p>
                <button onclick="document.getElementById('evaluationModal').style.display='flex'" class="btn btn-primary" style="background: #f59e0b;">
                    <i class="fas fa-star"></i> ประเมินความพึงพอใจ
                </button>
            </div>
            <?php endif; ?>
            
            <!-- Attachments -->
            <?php if (!empty($attachments)): ?>
            <div style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.1rem; color: var(--gray-700); margin-bottom: 0.75rem;">
                    <i class="fas fa-paperclip"></i> ไฟล์แนบ
                </h3>
                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                    <?php foreach ($attachments as $attach): ?>
                    <a href="<?php echo htmlspecialchars($attach['filename']); ?>" 
                       target="_blank" class="btn btn-secondary" style="font-size: 0.875rem;">
                        <i class="fas fa-file"></i> <?php echo htmlspecialchars($attach['original_name']); ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Timeline -->
            <div>
                <h3 style="font-size: 1.1rem; color: var(--gray-700); margin-bottom: 1rem;">
                    <i class="fas fa-history"></i> ประวัติการดำเนินการ
                </h3>
                
                <?php if (empty($updates)): ?>
                <p style="color: var(--gray-500); text-align: center; padding: 2rem;">ยังไม่มีการอัพเดท</p>
                <?php else: ?>
                <div class="timeline">
                    <?php foreach ($updates as $update): ?>
                    <div class="timeline-item">
                        <div class="timeline-date">
                            <?php echo formatThaiDateTime($update['created_at']); ?>
                            <?php if ($update['user_name']): ?>
                            - โดย <?php echo htmlspecialchars($update['user_name']); ?>
                            <?php endif; ?>
                        </div>
                        <div class="timeline-content">
                            <?php if ($update['action'] === 'status_change'): ?>
                            <strong>เปลี่ยนสถานะ:</strong>
                            <?php echo isset($statusLabels[$update['old_value']]) ? $statusLabels[$update['old_value']]['label'] : $update['old_value']; ?>
                            → <?php echo isset($statusLabels[$update['new_value']]) ? $statusLabels[$update['new_value']]['label'] : $update['new_value']; ?>
                            <?php elseif ($update['action'] === 'created'): ?>
                            <strong>สร้างคำขอใหม่</strong>
                            <?php elseif ($update['action'] === 'comment'): ?>
                            <strong>หมายเหตุ</strong>
                            <?php else: ?>
                            <strong><?php echo htmlspecialchars($update['action']); ?></strong>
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
        
        <div class="card-footer" style="display: flex; gap: 1rem; justify-content: center;">
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> กลับหน้าแรก
            </a>
            <a href="create-ticket.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> แจ้งซ่อมใหม่
            </a>
        </div>
    </div>
    
    <?php else: ?>
    <!-- Default State -->
    <div class="card form-card fade-in" style="text-align: center; padding: 3rem;">
        <i class="fas fa-search" style="font-size: 4rem; color: var(--primary); margin-bottom: 1rem;"></i>
        <h3 style="color: var(--gray-700); margin-bottom: 1rem;">ติดตามสถานะการซ่อม</h3>
        <p style="color: var(--gray-500);">กรอกหมายเลขคำขอด้านบนเพื่อตรวจสอบสถานะ</p>
        <div style="margin-top: 2rem;">
            <a href="index.php" class="btn btn-primary">
                <i class="fas fa-home"></i> กลับหน้าหลัก
            </a>
        </div>
    </div>
    <?php endif; ?>
</main>

<!-- Evaluation Modal -->
<?php if ($ticket && (($ticket['status'] === 'resolved' || $ticket['status'] === 'closed') && !$ticket['rating'])): ?>
<div id="evaluationModal" style="display: <?php echo isset($_GET['eval']) ? 'flex' : 'none'; ?>; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); align-items: center; justify-content: center;">
    <div style="background-color: white; border-radius: 8px; width: 90%; max-width: 500px; box-shadow: 0 4px 20px rgba(0,0,0,0.2); overflow: hidden;">
        <div style="padding: 1.5rem; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
            <h2 style="margin: 0; font-size: 1.25rem; color: #333;">ให้คะแนน</h2>
            <button onclick="document.getElementById('evaluationModal').style.display='none'" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #999;">&times;</button>
        </div>
        <form method="POST" style="padding: 1.5rem;">
            <input type="hidden" name="action" value="submit_evaluation">
            <input type="hidden" name="rating" id="ratingValue" value="0">
            
            <div style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 1rem;">
                <label style="color: #666; font-size: 0.95rem; min-width: 100px;">เลขที่บริการ</label>
                <input type="text" value="<?php echo htmlspecialchars($ticket['ticket_number']); ?>" readonly 
                       style="flex: 1; padding: 0.5rem; border: 1px solid #ddd; background: #f9f9f9; border-radius: 4px; color: #666;">
            </div>
            
            <div style="display: flex; justify-content: space-between; margin: 2rem 0; padding: 0 1rem;">
                <!-- Rating 1 (Red) -->
                <div class="emoji-btn" onclick="setRating(1)" data-rating="1" style="cursor: pointer; text-align: center; transition: all 0.2s;">
                    <svg width="55" height="55" viewBox="0 0 50 50" class="rating-svg">
                        <circle cx="25" cy="25" r="23" fill="#f35b5b"/>
                        <path d="M17 25 Q20 23 23 25" stroke="rgba(0,0,0,0.3)" fill="none" stroke-width="2" stroke-linecap="round"/>
                        <path d="M27 25 Q30 23 33 25" stroke="rgba(0,0,0,0.3)" fill="none" stroke-width="2" stroke-linecap="round"/>
                        <path d="M20 35 Q25 32 30 35" stroke="rgba(0,0,0,0.3)" fill="none" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </div>
                <!-- Rating 2 (Orange) -->
                <div class="emoji-btn" onclick="setRating(2)" data-rating="2" style="cursor: pointer; text-align: center; transition: all 0.2s;">
                    <svg width="55" height="55" viewBox="0 0 50 50" class="rating-svg">
                        <circle cx="25" cy="25" r="23" fill="#f38d5b"/>
                        <circle cx="18" cy="22" r="2" fill="rgba(0,0,0,0.3)"/>
                        <circle cx="32" cy="22" r="2" fill="rgba(0,0,0,0.3)"/>
                        <path d="M20 34 Q25 30 30 34" stroke="rgba(0,0,0,0.3)" fill="none" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </div>
                <!-- Rating 3 (Yellow) -->
                <div class="emoji-btn" onclick="setRating(3)" data-rating="3" style="cursor: pointer; text-align: center; transition: all 0.2s;">
                    <svg width="55" height="55" viewBox="0 0 50 50" class="rating-svg">
                        <circle cx="25" cy="25" r="23" fill="#f3d45b"/>
                        <circle cx="18" cy="23" r="2" fill="rgba(0,0,0,0.3)"/>
                        <circle cx="32" cy="23" r="2" fill="rgba(0,0,0,0.3)"/>
                        <line x1="18" y1="33" x2="32" y2="33" stroke="rgba(0,0,0,0.3)" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </div>
                <!-- Rating 4 (Light Green) -->
                <div class="emoji-btn" onclick="setRating(4)" data-rating="4" style="cursor: pointer; text-align: center; transition: all 0.2s;">
                    <svg width="55" height="55" viewBox="0 0 50 50" class="rating-svg">
                        <circle cx="25" cy="25" r="23" fill="#97d08b"/>
                        <circle cx="18" cy="23" r="2" fill="rgba(0,0,0,0.3)"/>
                        <circle cx="32" cy="23" r="2" fill="rgba(0,0,0,0.3)"/>
                        <path d="M20 32 Q25 37 30 32" stroke="rgba(0,0,0,0.3)" fill="none" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </div>
                <!-- Rating 5 (Green) -->
                <div class="emoji-btn" onclick="setRating(5)" data-rating="5" style="cursor: pointer; text-align: center; transition: all 0.2s;">
                    <svg width="55" height="55" viewBox="0 0 50 50" class="rating-svg">
                        <circle cx="25" cy="25" r="23" fill="#50b06b"/>
                        <path d="M16 23 Q18 20 20 23" stroke="rgba(0,0,0,0.3)" fill="none" stroke-width="2" stroke-linecap="round"/>
                        <path d="M30 23 Q32 20 34 23" stroke="rgba(0,0,0,0.3)" fill="none" stroke-width="2" stroke-linecap="round"/>
                        <path d="M18 30 Q25 40 32 30 Z" fill="rgba(0,0,0,0.3)"/>
                    </svg>
                </div>
            </div>

            <div style="margin-bottom: 1.5rem;">
                <label style="display: block; color: #666; font-size: 0.95rem; margin-bottom: 0.5rem;">ความคิดเห็นเพิ่มเติม (ถ้ามี)</label>
                <textarea name="comment" rows="3" style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; resize: none;" placeholder="บอกเราหน่อยว่าคุณประทับใจอะไร หรือควรปรับปรุงตรงไหน..."></textarea>
            </div>
            
            <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                <button type="submit" id="submitBtn" disabled 
                        style="flex: 1; padding: 0.75rem; background: #00b894; color: white; border: none; border-radius: 4px; font-weight: 600; cursor: not-allowed; opacity: 0.6; display: flex; align-items: center; justify-content: center; gap: 0.5rem; transition: all 0.2s;">
                    <i class="fas fa-check"></i> ยืนยัน
                </button>
                <button type="button" onclick="document.getElementById('evaluationModal').style.display='none'" 
                        style="flex: 1; padding: 0.75rem; background: #ee5253; color: white; border: none; border-radius: 4px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.5rem; transition: all 0.2s;">
                    <i class="fas fa-times"></i> ยกเลิก
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function setRating(val) {
    document.getElementById('ratingValue').value = val;
    document.getElementById('submitBtn').disabled = false;
    document.getElementById('submitBtn').style.opacity = '1';
    document.getElementById('submitBtn').style.cursor = 'pointer';
    
    // Highlight selected emoji
    document.querySelectorAll('.emoji-btn svg').forEach((svg, idx) => {
        if (idx + 1 === val) {
            svg.style.filter = 'none';
            svg.style.opacity = '1';
            svg.style.transform = 'scale(1.2)';
        } else {
            svg.style.filter = 'grayscale(1)';
            svg.style.opacity = '0.4';
            svg.style.transform = 'scale(0.9)';
        }
    });
}
</script>
<?php endif; ?>

<?php if (isset($_GET['evaluated'])): ?>
<div id="successSplash" onclick="this.remove()" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 3000; display: flex; flex-direction: column; align-items: center; justify-content: center; color: white; text-align: center; cursor: pointer;">
    <div style="font-size: 5rem; color: #00b894; margin-bottom: 1rem; animation: bounceIn 0.8s;">
        <i class="fas fa-check-circle"></i>
    </div>
    <h2 style="font-size: 2rem; margin-bottom: 0.5rem;">ประเมินสำเร็จ</h2>
    <p style="font-size: 1.2rem; opacity: 0.9;">ขอบคุณสำหรับคำแนะนำของคุณ</p>
    <p style="margin-top: 2rem; font-size: 0.9rem; opacity: 0.6;">(คลิกเพื่อปิด)</p>
</div>
<style>
@keyframes bounceIn {
    0% { transform: scale(0.3); opacity: 0; }
    50% { transform: scale(1.05); opacity: 1; }
    70% { transform: scale(0.9); }
    100% { transform: scale(1); }
}
</style>
<?php endif; ?>

<style>
.emoji-btn:hover {
    transform: scale(1.1);
}
</style>
</main>

<?php include 'includes/footer.php'; ?>
