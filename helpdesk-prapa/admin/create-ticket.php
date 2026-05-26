<?php
/**
 * Admin Create Ticket
 * IT Helpdesk System - กองการประปา เทศบาลนครภูเก็ต
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/telegram.php';

$pageTitle = 'แจ้งปัญหา/สอบถาม';
$success = false;
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    
    $departmentId = intval($_POST['department_id'] ?? 0);
    $subDepartmentId = intval($_POST['sub_department_id'] ?? 0);
    $categoryId = intval($_POST['category_id'] ?? 0);
    $requesterName = trim($_POST['requester_name'] ?? '');
    $requesterPhone = trim($_POST['requester_phone'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? 'medium';
    
    if (!$categoryId || !$departmentId) {
        $error = 'กรุณาเลือกแผนกและหมวดหมู่';
    } elseif (empty($title)) {
        $error = 'กรุณากรอกหัวข้อ';
    } else {
        try {
            $ticketNumber = generateTicketNumber();
            
            $sql = "INSERT INTO tickets (ticket_number, department_id, sub_department_id, category_id, requester_name, requester_phone, title, description, priority, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'open', NOW())";
            $stmt = $db->prepare($sql);
            $stmt->execute([$ticketNumber, $departmentId, $subDepartmentId ?: null, $categoryId, $requesterName ?: $_SESSION['admin_fullname'], $requesterPhone, $title, $description, $priority]);
            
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
                        $filePath = $uploadDir . $newName;
                        
                        if (move_uploaded_file($_FILES['attachment']['tmp_name'][$key], $filePath)) {
                            $insertAttachment = $db->prepare("INSERT INTO attachments (ticket_id, filename, original_name, file_type, file_size, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)");
                            $insertAttachment->execute([
                                $ticketId,
                                str_replace('../', '', $filePath),
                                $name,
                                $_FILES['attachment']['type'][$key],
                                $_FILES['attachment']['size'][$key],
                                $_SESSION['admin_id']
                            ]);
                        }
                    }
                }
            }
            
            // Add log
            $logSql = "INSERT INTO ticket_updates (ticket_id, user_id, action, new_value, comment) VALUES (?, ?, 'created', 'open', 'สร้างโดย Admin')";
            $db->prepare($logSql)->execute([$ticketId, $_SESSION['admin_id']]);
            
            // Get names for notification
            $deptName = $db->query("SELECT name FROM departments WHERE id = {$departmentId}")->fetch()['name'];
            $catName = $db->query("SELECT name FROM categories WHERE id = {$categoryId}")->fetch()['name'];
            
            // Send Telegram
            notifyNewTicket([
                'ticket_number' => $ticketNumber,
                'requester_name' => $requesterName ?: $_SESSION['admin_fullname'],
                'department_name' => $deptName,
                'category_name' => $catName,
                'priority' => $priority,
                'title' => $title,
                'description' => $description
            ]);
            
            header('Location: ticket-detail.php?id=' . $ticketId . '&created=1');
            exit;
            
        } catch (PDOException $e) {
            error_log("Admin ticket creation failed: " . $e->getMessage());
            $error = 'เกิดข้อผิดพลาด กรุณาลองใหม่';
        }
    }
}

$departments = getDepartments();
$categories = getCategories();

$departments = getDepartments();
$categories = getCategories();

include 'includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <h1 class="page-title">แจ้งปัญหา/สอบถาม</h1>
    <p class="page-subtitle">กรุณากรอกรายละเอียดปัญหาที่พบหรือคำถามของคุณ</p>
</div>

<div class="card fade-in">
    <div class="card-body">
        <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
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
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <!-- Requester Name -->
                <div class="form-group">
                    <label class="form-label">ผู้ขอใช้บริการ (ระบุชื่อผู้แจ้งถ้าไม่ใช่ตัวท่านเอง)</label>
                    <input type="text" name="requester_name" class="form-control" 
                           placeholder="ระบุชื่อผู้แจ้ง" 
                           value="<?php echo htmlspecialchars($_POST['requester_name'] ?? $_SESSION['admin_fullname']); ?>">
                </div>
                
                <!-- Phone -->
                <div class="form-group">
                    <label class="form-label">เบอร์โทรศัพท์</label>
                    <input type="tel" name="requester_phone" class="form-control" 
                           placeholder="เช่น 081-234-5678"
                           value="<?php echo htmlspecialchars($_POST['requester_phone'] ?? ''); ?>">
                </div>
            </div>
            
            <!-- Title -->
            <div class="form-group">
                <label class="form-label">หัวข้อ <span class="required">*</span></label>
                <input type="text" name="title" class="form-control" 
                       placeholder="สรุปปัญหาหรือคำถาม" required
                       value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
            </div>
            
            <!-- Description -->
            <div class="form-group">
                <label class="form-label">รายละเอียด <span class="required">*</span></label>
                <textarea name="description" class="form-control" rows="5" 
                          placeholder="อธิบายปัญหาหรือคำถามโดยละเอียด..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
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
                <label class="form-label"><i class="fas fa-paperclip"></i> แนบไฟล์ (ถ้ามี)</label>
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
            
            <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i> สร้าง Ticket
                </button>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> ยกเลิก
                </a>
            </div>
        </form>
    </div>
</div>



<?php include 'includes/footer.php'; ?>

<script>
document.querySelector('select[name="department_id"]').addEventListener('change', function() {
    const deptId = this.value;
    const subDeptGroup = document.getElementById('sub_dept_group');
    const subDeptSelect = document.getElementById('sub_department_id');
    
    if (!deptId) {
        subDeptGroup.style.display = 'none';
        return;
    }
    
    fetch('../api/get-sub-departments.php?dept_id=' + deptId)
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

// File Upload Drag & Drop
const fileUpload = document.querySelector('.file-upload');
const fileInput = document.getElementById('file-input');
const filePreview = document.querySelector('.file-preview');
let selectedFiles = [];

// Drag & Drop Events
['dragenter', 'dragover'].forEach(eventName => {
    fileUpload.addEventListener(eventName, (e) => {
        e.preventDefault();
        fileUpload.classList.add('dragover');
    }, false);
});

['dragleave', 'drop'].forEach(eventName => {
    fileUpload.addEventListener(eventName, (e) => {
        e.preventDefault();
        fileUpload.classList.remove('dragover');
    }, false);
});

fileUpload.addEventListener('drop', (e) => {
    const dt = e.dataTransfer;
    const files = dt.files;
    handleFiles(files);
}, false);

fileInput.addEventListener('change', function() {
    handleFiles(this.files);
});

function handleFiles(files) {
    const filesArray = Array.from(files);
    selectedFiles = [...selectedFiles, ...filesArray];
    updateFilePreview();
    updateFileInput();
}

function updateFilePreview() {
    filePreview.innerHTML = '';
    selectedFiles.forEach((file, index) => {
        const item = document.createElement('div');
        item.className = 'file-preview-item';
        
        // Get file icon based on type
        let icon = 'fa-file';
        if (file.type.startsWith('image/')) icon = 'fa-file-image';
        else if (file.type.startsWith('video/')) icon = 'fa-file-video';
        else if (file.type.includes('pdf')) icon = 'fa-file-pdf';
        else if (file.type.includes('word')) icon = 'fa-file-word';
        else if (file.type.includes('excel') || file.type.includes('sheet')) icon = 'fa-file-excel';
        else if (file.type.includes('zip') || file.type.includes('compressed')) icon = 'fa-file-archive';
        
        item.innerHTML = `
            <i class="fas ${icon}"></i>
            <div class="file-name" title="${file.name}">${file.name}</div>
            <div class="remove" onclick="removeFile(${index})"><i class="fas fa-times"></i></div>
        `;
        filePreview.appendChild(item);
    });
}

function removeFile(index) {
    selectedFiles.splice(index, 1);
    updateFilePreview();
    updateFileInput();
}

function updateFileInput() {
    const dataTransfer = new DataTransfer();
    selectedFiles.forEach(file => {
        dataTransfer.items.add(file);
    });
    fileInput.files = dataTransfer.files;
}
</script>
