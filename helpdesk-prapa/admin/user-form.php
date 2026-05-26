<?php
/**
 * Admin User Form (Add/Edit)
 * IT Helpdesk System - กองการประปา เทศบาลนครภูเก็ต
 */

require_once __DIR__ . '/../config/database.php';

$pageTitle = 'จัดการผู้ใช้งาน';

// Check admin role
if ($_SESSION['admin_role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

$db = getDB();
$userId = intval($_GET['id'] ?? 0);
$isEdit = $userId > 0;
$error = '';
$success = '';

$userData = [
    'username' => '',
    'fullname' => '',
    'position' => '',
    'email' => '',
    'phone' => '',
    'role' => 'staff',
    'status' => 'active'
];

// Get user data if edit
if ($isEdit) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if ($user) {
        $userData = $user;
    } else {
        header('Location: users.php');
        exit;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $fullname = trim($_POST['fullname'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'staff';
    $status = $_POST['status'] ?? 'active';
    
    // Validation
    if (empty($username) || empty($fullname)) {
        $error = 'กรุณากรอกข้อมูลที่จำเป็นให้ครบถ้วน';
    } elseif (!$isEdit && empty($password)) {
        $error = 'กรุณากำหนดรหัสผ่าน';
    } else {
        try {
            // Check duplicate username
            $checkSql = "SELECT id FROM users WHERE username = ?";
            if ($isEdit) {
                $checkSql .= " AND id != {$userId}";
            }
            $stmt = $db->prepare($checkSql);
            $stmt->execute([$username]);
            
            if ($stmt->fetch()) {
                $error = 'Username นี้มีผู้ใช้งานแล้ว';
            } else {
                if ($isEdit) {
                    // Update
                    $sql = "UPDATE users SET username = ?, fullname = ?, position = ?, email = ?, phone = ?, role = ?, status = ? WHERE id = ?";
                    $params = [$username, $fullname, $position, $email, $phone, $role, $status, $userId];
                    $db->prepare($sql)->execute($params);
                    
                    // Update password if provided
                    if (!empty($password)) {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $userId]);
                    }
                    
                    $success = 'บันทึกข้อมูลสำเร็จ';
                    $userData = array_merge($userData, $_POST);
                    
                } else {
                    // Create
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "INSERT INTO users (username, password, fullname, position, email, phone, role, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                    $db->prepare($sql)->execute([$username, $hash, $fullname, $position, $email, $phone, $role, $status]);
                    
                    header('Location: users.php?created=1');
                    exit;
                }
            }
        } catch (PDOException $e) {
            $error = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        }
    }
}

include 'includes/header.php';
?>

<!-- Page Header -->
<div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h1 class="page-title"><?php echo $isEdit ? 'แก้ไขผู้ใช้งาน' : 'เพิ่มผู้ใช้งานใหม่'; ?></h1>
        <p class="page-subtitle"><?php echo $isEdit ? 'แก้ไขข้อมูล: ' . htmlspecialchars($userData['fullname']) : 'สร้างบัญชีผู้ใช้งานใหม่'; ?></p>
    </div>
    <a href="users.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> กลับ
    </a>
</div>

<div class="card fade-in" style="max-width: 800px; margin: 0 auto;">
    <div class="card-body">
        <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <span><?php echo htmlspecialchars($success); ?></span>
        </div>
        <?php endif; ?>
        
        <form method="POST">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="form-group">
                    <label class="form-label">Username <span class="required">*</span></label>
                    <input type="text" name="username" class="form-control" 
                           placeholder="ชื่อผู้ใช้สำหรับเข้าสู่ระบบ" required
                           value="<?php echo htmlspecialchars($userData['username']); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        รหัสผ่าน 
                        <?php if ($isEdit): ?>
                        <span style="font-weight: normal; color: var(--gray-500); font-size: 0.85rem;">(เว้นว่างถ้าไม่ต้องการเปลี่ยน)</span>
                        <?php else: ?>
                        <span class="required">*</span>
                        <?php endif; ?>
                    </label>
                    <input type="password" name="password" class="form-control" 
                           placeholder="<?php echo $isEdit ? '••••••••' : 'กำหนดรหัสผ่าน'; ?>" 
                           <?php echo $isEdit ? '' : 'required'; ?>>
                </div>
                
                <div class="form-group">
                    <label class="form-label">ชื่อ-นามสกุล <span class="required">*</span></label>
                    <input type="text" name="fullname" class="form-control" 
                           placeholder="ชื่อจริง นามสกุล" required
                           value="<?php echo htmlspecialchars($userData['fullname']); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">ตำแหน่ง (Position)</label>
                    <input type="text" name="position" class="form-control" 
                           placeholder="เช่น นักวิชาการคอมพิวเตอร์, หัวหน้าฝ่าย"
                           value="<?php echo htmlspecialchars($userData['position']); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">อีเมล</label>
                    <input type="email" name="email" class="form-control" 
                           placeholder="email@example.com"
                           value="<?php echo htmlspecialchars($userData['email']); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">เบอร์โทรศัพท์</label>
                    <input type="text" name="phone" class="form-control" 
                           placeholder="เบอร์โทรศัพท์ติดต่อ"
                           value="<?php echo htmlspecialchars($userData['phone']); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">ตำแหน่ง/สิทธิ์ <span class="required">*</span></label>
                    <select name="role" class="form-control" required>
                        <option value="staff" <?php echo $userData['role'] === 'staff' ? 'selected' : ''; ?>>Staff (ช่าง/เจ้าหน้าที่)</option>
                        <option value="admin" <?php echo $userData['role'] === 'admin' ? 'selected' : ''; ?>>Admin (ผู้ดูแลระบบ)</option>
                    </select>
                    <p style="font-size: 0.8rem; color: var(--gray-500); margin-top: 0.25rem;">
                        Admin: จัดการได้ทุกอย่าง, Staff: จัดการ Ticket ได้แต่เข้าหน้าผู้ใช้งานไม่ได้
                    </p>
                </div>
                
                <div class="form-group">
                    <label class="form-label">สถานะ</label>
                    <select name="status" class="form-control">
                        <option value="active" <?php echo $userData['status'] === 'active' ? 'selected' : ''; ?>>Active (ใช้งานปกติ)</option>
                        <option value="inactive" <?php echo $userData['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive (ระงับการใช้งาน)</option>
                    </select>
                </div>
            </div>
            
            <hr style="border: 0; border-top: 1px solid var(--gray-200); margin: 2rem 0;">
            
            <div style="display: flex; gap: 1rem;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> บันทึกข้อมูล
                </button>
                <a href="users.php" class="btn btn-secondary">
                    ยกเลิก
                </a>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
