<?php
/**
 * หน้าเปิด Ticket แจ้งซ่อม (User - ไม่ต้อง Login)
 * IT Helpdesk System - กองการประปา เทศบาลนครภูเก็ต
 */

require_once 'config/database.php';
require_once 'config/telegram.php';

$pageTitle = 'แจ้งซ่อมออนไลน์';
$success = false;
$error = '';
$ticketNumber = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    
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
        $error = 'กรุณาเลือกหน่วยงาน';
    } elseif (!$categoryId) {
        $error = 'กรุณาเลือกประเภท';
    } elseif (empty($requesterName)) {
        $error = 'กรุณากรอกชื่อผู้ขอใช้บริการ';
    } elseif (empty($title)) {
        $error = 'กรุณากรอกอาการ/ปัญหา';
    } else {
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
                $uploadDir = 'uploads/' . date('Y/m/');
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                foreach ($_FILES['attachment']['name'] as $key => $name) {
                    if ($_FILES['attachment']['error'][$key] === UPLOAD_ERR_OK) {
                        $ext = pathinfo($name, PATHINFO_EXTENSION);
                        $newName = uniqid() . '.' . $ext;
                        $filePath = $uploadDir . $newName;
                        
                        if (move_uploaded_file($_FILES['attachment']['tmp_name'][$key], $filePath)) {
                            $insertAttachment = $db->prepare("INSERT INTO attachments (ticket_id, filename, original_name, file_type, file_size) VALUES (?, ?, ?, ?, ?)");
                            $insertAttachment->execute([
                                $ticketId,
                                $filePath,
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
            $deptName = $deptStmt->fetch()['name'];
            
            $catStmt = $db->prepare("SELECT name FROM categories WHERE id = ?");
            $catStmt->execute([$categoryId]);
            $catName = $catStmt->fetch()['name'];
            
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
            
            $success = true;
            
        } catch (PDOException $e) {
            error_log("Ticket creation failed: " . $e->getMessage());
            $error = 'เกิดข้อผิดพลาด กรุณาลองใหม่อีกครั้ง';
        }
    }
}

// Get dropdown options
$departments = getDepartments();
$categories = getCategories();



include 'includes/header.php';
?>

<!-- Main Content -->
<main>
    <?php if ($success): ?>
    <!-- Success Message -->
    <div class="card form-card fade-in" style="text-align: center; padding: 3rem;">
        <div class="success-icon">
            <i class="fas fa-check"></i>
        </div>
        <h2 style="color: var(--success); margin-bottom: 1rem;">แจ้งซ่อมสำเร็จ!</h2>
        <p style="margin-bottom: 1.5rem;">หมายเลขคำขอของคุณคือ</p>
        <div style="font-size: 2rem; font-weight: 700; color: var(--primary); padding: 1rem; background: var(--gray-50); border-radius: var(--radius-md); margin-bottom: 2rem;">
            <?php echo htmlspecialchars($ticketNumber); ?>
        </div>
        <p style="color: var(--gray-500); margin-bottom: 2rem;">กรุณาบันทึกหมายเลขนี้ไว้เพื่อติดตามสถานะ</p>
        <div style="display: flex; gap: 1rem; justify-content: center;">
            <a href="track-ticket.php?id=<?php echo $ticketNumber; ?>" class="btn btn-primary">
                <i class="fas fa-search"></i> ติดตามสถานะ
            </a>
            <a href="create-ticket.php" class="btn btn-secondary">
                <i class="fas fa-plus"></i> แจ้งซ่อมอีกครั้ง
            </a>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-home"></i> หน้าแรก
            </a>
        </div>
    </div>
    
    <?php else: ?>
    <!-- Ticket Form -->
    <div class="card form-card fade-in">
        <div class="card-header" style="background: var(--gradient-primary); color: white; text-align: center; padding: 2rem;">
            <h2 style="color: white; justify-content: center;">
                <i class="fas fa-wrench"></i> แจ้งซ่อมออนไลน์
            </h2>
            <p style="margin-top: 0.5rem; opacity: 0.9;">กรอกข้อมูลเพื่อแจ้งซ่อมอุปกรณ์ได้ทันที ไม่ต้อง Login</p>
        </div>
        
        <div class="card-body">
            <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data" data-validate>
                <!-- Department -->
                <div class="form-group">
                    <label class="form-label">หน่วยงาน <span class="required">*</span></label>
                    <select name="department_id" class="form-control" required>
                        <option value="">เลือกหน่วยงาน</option>
                        <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo $dept['id']; ?>" <?php echo (isset($_POST['department_id']) && $_POST['department_id'] == $dept['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($dept['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Sub Department (Hidden by default) -->
                <div class="form-group" id="sub_dept_group" style="display: none;">
                    <label class="form-label">งาน/หน่วยงานย่อย</label>
                    <select name="sub_department_id" id="sub_department_id" class="form-control">
                        <option value="">เลือกหน่วยงานย่อย</option>
                    </select>
                </div>
                
                <!-- Requester Name -->
                <div class="form-group">
                    <label class="form-label">ผู้ขอใช้บริการ <span class="required">*</span></label>
                    <input type="text" name="requester_name" class="form-control" 
                           placeholder="กรอกชื่อ-นามสกุล" required
                           value="<?php echo htmlspecialchars($_POST['requester_name'] ?? ''); ?>">
                </div>
                
                <!-- Phone (Optional) -->
                <div class="form-group">
                    <label class="form-label">เบอร์โทรศัพท์</label>
                    <input type="tel" name="requester_phone" class="form-control" 
                           placeholder="เช่น 081-234-5678"
                           value="<?php echo htmlspecialchars($_POST['requester_phone'] ?? ''); ?>">
                </div>
                
                <!-- Category -->
                <div class="form-group">
                    <label class="form-label">ประเภท <span class="required">*</span></label>
                    <select name="category_id" class="form-control" required>
                        <option value="">เลือกประเภทอุปกรณ์/ปัญหา</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Title / Issue -->
                <div class="form-group">
                    <label class="form-label">อาการ <span class="required">*</span></label>
                    <input type="text" name="title" class="form-control" 
                           placeholder="อธิบายอาการเบื้องต้น" required
                           value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                </div>
                
                <!-- Description -->
                <div class="form-group">
                    <label class="form-label">รายละเอียดเพิ่มเติม</label>
                    <textarea name="description" class="form-control" rows="4" 
                              placeholder="อธิบายปัญหาหรือคำถามของคุณโดยละเอียด..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>
                
                <!-- Priority -->
                <div class="form-group">
                    <label class="form-label">ความสำคัญ</label>
                    <div class="priority-options">
                        <div class="priority-option medium">
                            <input type="radio" name="priority" id="priority-medium" value="medium" 
                                   <?php echo (($_POST['priority'] ?? 'medium') === 'medium') ? 'checked' : ''; ?>>
                            <label for="priority-medium">🟡 ปกติ</label>
                        </div>
                        <div class="priority-option high">
                            <input type="radio" name="priority" id="priority-high" value="high" 
                                   <?php echo (($_POST['priority'] ?? 'medium') === 'high') ? 'checked' : ''; ?>>
                            <label for="priority-high">🟠 เร่งด่วน</label>
                        </div>
                        <div class="priority-option urgent">
                            <input type="radio" name="priority" id="priority-urgent" value="urgent" 
                                   <?php echo (($_POST['priority'] ?? 'medium') === 'urgent') ? 'checked' : ''; ?>>
                            <label for="priority-urgent">🔴 ด่วนมาก</label>
                        </div>

                    </div>
                </div>
                
                <!-- File Upload -->
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-paperclip"></i> รูปแบบ (ไม่บังคับ)</label>
                    <div class="file-upload">
                        <div class="file-upload-icon">
                            <i class="fas fa-cloud-upload-alt"></i>
                        </div>
                        <div class="file-upload-text">
                            <strong style="color: var(--primary);">เลือกไฟล์</strong> หรือลากไฟล์มาวางที่นี่
                        </div>
                        <div class="file-upload-hint">
                            รองรับไฟล์: JPG, PNG, PDF, DOC, XLS, ZIP, MP4, MOV, AVI, WEBM (สูงสุด 50MB)
                        </div>
                        <input type="file" id="file-input" name="attachment[]" multiple 
                               accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.xls,.xlsx,.zip,.mp4,.mov,.avi,.webm">
                    </div>
                    <div class="file-preview"></div>
                </div>
                
                <!-- Submit -->
                <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                    <button type="submit" class="btn btn-primary btn-lg" style="flex: 1;">
                        <i class="fas fa-paper-plane"></i> ส่งแจ้งซ่อม
                    </button>
                    <a href="index.php" class="btn btn-secondary btn-lg">
                        <i class="fas fa-home"></i> หน้าแรก
                    </a>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
</main>

<script>
document.querySelector('select[name="department_id"]').addEventListener('change', function() {
    const deptId = this.value;
    const subDeptGroup = document.getElementById('sub_dept_group');
    const subDeptSelect = document.getElementById('sub_department_id');
    
    if (!deptId) {
        subDeptGroup.style.display = 'none';
        return;
    }
    
    fetch('api/get-sub-departments.php?dept_id=' + deptId)
        .then(response => response.json())
        .then(data => {
            if (data.length > 0) {
                subDeptSelect.innerHTML = '<option value="">เลือกงาน/หน่วยงานย่อย</option>';
                data.forEach(sub => {
                    subDeptSelect.innerHTML += `<option value="${sub.id}">${sub.name}</option>`;
                });
                subDeptGroup.style.display = 'block';
            } else {
                subDeptGroup.style.display = 'none';
                subDeptSelect.value = '';
            }
        });
});
</script>

<?php include 'includes/footer.php'; ?>
