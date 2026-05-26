<?php
/**
 * Admin Settings
 * IT Helpdesk System - กองการประปา เทศบาลนครภูเก็ต
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/telegram.php';

$pageTitle = 'จัดการระบบ';

// Check admin role
if ($_SESSION['admin_role'] !== 'admin') {
    header('Location: index.php');
    exit;
}
$success = '';
$error = '';

$db = getDB();

// Fetch Sub-departments
$subDepartments = [];
$stmt = $db->query("SELECT * FROM sub_departments ORDER BY name");
while ($row = $stmt->fetch()) {
    $subDepartments[$row['department_id']][] = $row;
}


// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'telegram') {
        $botToken = trim($_POST['telegram_bot_token'] ?? '');
        $chatId = trim($_POST['telegram_chat_id'] ?? '');
        $enabled = isset($_POST['telegram_enabled']) ? '1' : '0';
        
        updateSetting('telegram_bot_token', $botToken);
        updateSetting('telegram_chat_id', $chatId);
        updateSetting('telegram_enabled', $enabled);
        
        $success = 'บันทึกการตั้งค่า Telegram สำเร็จ';
    }
    
    if ($action === 'test_telegram') {
        $result = testTelegram();
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    }
    
    if ($action === 'general') {
        $siteName = trim($_POST['site_name'] ?? '');
        $ticketPrefix = trim($_POST['ticket_prefix'] ?? 'TK');
        $itemsPerPage = intval($_POST['items_per_page'] ?? 25);
        
        updateSetting('site_name', $siteName);
        updateSetting('ticket_prefix', $ticketPrefix);
        updateSetting('items_per_page', $itemsPerPage);
        
        $success = 'บันทึกการตั้งค่าทั่วไปสำเร็จ';
    }
    

    
    // Department Actions
    if ($action === 'add_department') {
        $name = trim($_POST['dept_name'] ?? '');
        if ($name) {
            $stmt = $db->prepare("INSERT INTO departments (name, status) VALUES (?, 'active')");
            $stmt->execute([$name]);
            $success = 'เพิ่มหน่วยงานสำเร็จ';
        }
    }
    
    if ($action === 'edit_department') {
        $id = $_POST['dept_id'] ?? 0;
        $name = trim($_POST['dept_name'] ?? '');
        $status = $_POST['dept_status'] ?? 'active';
        
        if ($id && $name) {
            $stmt = $db->prepare("UPDATE departments SET name = ?, status = ? WHERE id = ?");
            $stmt->execute([$name, $status, $id]);
            $success = 'แก้ไขข้อมูลหน่วยงานสำเร็จ';
        }
    }

    if ($action === 'delete_department') {
        $id = $_POST['dept_id'] ?? 0;
        if ($id) {
            try {
                $stmt = $db->prepare("DELETE FROM departments WHERE id = ?");
                $stmt->execute([$id]);
                $success = 'ลบหน่วยงานสำเร็จ';
            } catch (PDOException $e) {
                $error = 'ไม่สามารถลบได้เนื่องจากมีการใช้งานหน่วยงานนี้อยู่ (แนะนำให้เปลี่ยนสถานะเป็น "ปิด" แทน)';
            }
        }
    }

    // Sub-department Actions
    if ($action === 'add_sub_department') {
        $deptId = intval($_POST['parent_dept_id'] ?? 0);
        $name = trim($_POST['sub_dept_name'] ?? '');
        if ($deptId && $name) {
            $stmt = $db->prepare("INSERT INTO sub_departments (department_id, name, status) VALUES (?, ?, 'active')");
            $stmt->execute([$deptId, $name]);
            $success = 'เพิ่มงาน/หน่วยงานย่อยสำเร็จ';
        }
    }

    if ($action === 'edit_sub_department') {
        $id = $_POST['sub_dept_id'] ?? 0;
        $name = trim($_POST['sub_dept_name'] ?? '');
        $status = $_POST['sub_dept_status'] ?? 'active';
        
        if ($id && $name) {
            $stmt = $db->prepare("UPDATE sub_departments SET name = ?, status = ? WHERE id = ?");
            $stmt->execute([$name, $status, $id]);
            $success = 'แก้ไขงาน/หน่วยงานย่อยสำเร็จ';
        }
    }

    if ($action === 'delete_sub_department') {
        $id = $_POST['sub_dept_id'] ?? 0;
        if ($id) {
            try {
                $stmt = $db->prepare("DELETE FROM sub_departments WHERE id = ?");
                $stmt->execute([$id]);
                $success = 'ลบงาน/หน่วยงานย่อยสำเร็จ';
            } catch (PDOException $e) {
                $error = 'ไม่สามารถลบได้เนื่องจากมีการใช้งานอยู่';
            }
        }
    }
    
    // Category Actions
    if ($action === 'add_category') {
        $name = trim($_POST['cat_name'] ?? '');
        if ($name) {
            $stmt = $db->prepare("INSERT INTO categories (name, status) VALUES (?, 'active')");
            $stmt->execute([$name]);
            $success = 'เพิ่มประเภทสำเร็จ';
        }
    }

    if ($action === 'edit_category') {
        $id = $_POST['cat_id'] ?? 0;
        $name = trim($_POST['cat_name'] ?? '');
        $status = $_POST['cat_status'] ?? 'active';
        $icon = $_POST['cat_icon'] ?? 'fa-folder';
        $color = $_POST['cat_color'] ?? '#6366f1';
        
        if ($id && $name) {
            $stmt = $db->prepare("UPDATE categories SET name = ?, status = ?, icon = ?, color = ? WHERE id = ?");
            $stmt->execute([$name, $status, $icon, $color, $id]);
            $success = 'แก้ไขข้อมูลประเภทสำเร็จ';
        }
    }

    if ($action === 'delete_category') {
        $id = $_POST['cat_id'] ?? 0;
        if ($id) {
            try {
                $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$id]);
                $success = 'ลบประเภทสำเร็จ';
            } catch (PDOException $e) {
                $error = 'ไม่สามารถลบได้เนื่องจากมีการใช้งานประเภทนี้อยู่ (แนะนำให้เปลี่ยนสถานะเป็น "ปิด" แทน)';
            }
        }
    }
}

// Get current settings
$settings = [
    'site_name' => getSetting('site_name', 'ระบบแจ้งซ่อมไอที กองการประปา'),
    'telegram_bot_token' => getSetting('telegram_bot_token', ''),
    'telegram_chat_id' => getSetting('telegram_chat_id', ''),
    'telegram_enabled' => getSetting('telegram_enabled', '0'),
    'ticket_prefix' => getSetting('ticket_prefix', 'TK'),
    'items_per_page' => getSetting('items_per_page', '25')
];

// Get departments and categories
$departments = $db->query("SELECT * FROM departments ORDER BY sort_order, name")->fetchAll();
$categories = $db->query("SELECT * FROM categories ORDER BY sort_order, name")->fetchAll();

include 'includes/header.php';
?>

<!-- Page Header -->
<div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h1 class="page-title"><i class="fas fa-gears"></i> จัดการระบบ</h1>
        <p class="page-subtitle">ตั้งค่าระบบและจัดการข้อมูลพื้นฐาน</p>
    </div>
</div>

<?php if ($success): ?>
<div class="alert alert-success">
    <i class="fas fa-check-circle"></i>
    <span><?php echo htmlspecialchars($success); ?></span>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger">
    <i class="fas fa-exclamation-circle"></i>
    <span><?php echo htmlspecialchars($error); ?></span>
</div>
<?php endif; ?>

<div class="grid-2">
    <!-- General Settings -->
    <div class="card fade-in">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-cog"></i> ตั้งค่าทั่วไป</h3>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="general">
                
                <div class="form-group">
                    <label class="form-label">ชื่อระบบ</label>
                    <input type="text" name="site_name" class="form-control" 
                           value="<?php echo htmlspecialchars($settings['site_name']); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">ตัวนำหน้าหมายเลข Ticket</label>
                    <input type="text" name="ticket_prefix" class="form-control" 
                           value="<?php echo htmlspecialchars($settings['ticket_prefix']); ?>" 
                           maxlength="5">
                </div>
                
                <div class="form-group">
                    <label class="form-label">จำนวนรายการต่อหน้า</label>
                    <select name="items_per_page" class="form-control">
                        <option value="10" <?php echo $settings['items_per_page'] == '10' ? 'selected' : ''; ?>>10</option>
                        <option value="25" <?php echo $settings['items_per_page'] == '25' ? 'selected' : ''; ?>>25</option>
                        <option value="50" <?php echo $settings['items_per_page'] == '50' ? 'selected' : ''; ?>>50</option>
                        <option value="100" <?php echo $settings['items_per_page'] == '100' ? 'selected' : ''; ?>>100</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> บันทึก
                </button>
            </form>
        </div>
    </div>
    
    <!-- Telegram Settings -->
    <div class="card fade-in">
        <div class="card-header">
            <h3 class="card-title"><i class="fab fa-telegram"></i> ตั้งค่า Telegram</h3>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="telegram">
                
                <div class="form-group">
                    <label class="form-label">Bot Token</label>
                    <input type="text" name="telegram_bot_token" class="form-control" 
                           placeholder="เช่น 123456789:ABCdefGHIjklMNOpqrSTUvwxYZ"
                           value="<?php echo htmlspecialchars($settings['telegram_bot_token']); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Chat ID / Group ID</label>
                    <input type="text" name="telegram_chat_id" class="form-control" 
                           placeholder="เช่น -1001234567890"
                           value="<?php echo htmlspecialchars($settings['telegram_chat_id']); ?>">
                </div>
                
                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                        <input type="checkbox" name="telegram_enabled" 
                               <?php echo $settings['telegram_enabled'] === '1' ? 'checked' : ''; ?>>
                        เปิดใช้งานการแจ้งเตือน Telegram
                    </label>
                </div>
                
                <div style="display: flex; gap: 0.5rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> บันทึก
                    </button>
                    <button type="submit" name="action" value="test_telegram" class="btn btn-secondary">
                        <i class="fas fa-paper-plane"></i> ทดสอบ
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Departments -->
    <div class="card fade-in">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-building"></i> หน่วยงาน</h3>
        </div>
        <div class="card-body">
            <form method="POST" style="display: flex; gap: 0.5rem; margin-bottom: 1rem;">
                <input type="hidden" name="action" value="add_department">
                <input type="text" name="dept_name" class="form-control" placeholder="ชื่อหน่วยงานใหม่" required>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i>
                </button>
            </form>
            
            <table style="font-size: 0.9rem;">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>ชื่อ</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($departments as $index => $dept): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td>
                            <div style="font-weight: 500;"><?php echo htmlspecialchars($dept['name']); ?></div>
                            <?php if (!empty($subDepartments[$dept['id']])): ?>
                                <div style="margin-top: 0.5rem; padding-left: 0.5rem; border-left: 2px solid var(--gray-200);">
                                    <?php foreach ($subDepartments[$dept['id']] as $sub): ?>
                                        <div style="font-size: 0.85rem; color: var(--gray-600); display: flex; align-items: center; gap: 0.5rem;">
                                            <span style="width: 6px; height: 1px; background: var(--gray-400);"></span>
                                            <?php echo htmlspecialchars($sub['name']); ?>
                                            <span class="badge badge-<?php echo $sub['status'] === 'active' ? 'in_progress' : 'closed'; ?>" style="font-size: 0.6rem; padding: 0.1rem 0.3rem;">
                                                <?php echo $sub['status'] === 'active' ? 'Chk' : 'Off'; ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div style="font-size: 0.8rem; color: var(--gray-400); margin-top: 0.25rem; font-style: italic;">
                                    ไม่มีงานย่อย
                                </div>
                            <?php endif; ?>
                        </td>
                        <td data-label="สถานะ">
                            <span class="badge badge-<?php echo $dept['status'] === 'active' ? 'in_progress' : 'closed'; ?>">
                                <?php echo $dept['status'] === 'active' ? 'ใช้งาน' : 'ปิด'; ?>
                            </span>
                        </td>
                        <td data-label="จัดการ">
                            <button type="button" class="btn btn-sm btn-info" onclick='manageSubDept(<?php echo json_encode($dept); ?>, <?php echo json_encode($subDepartments[$dept['id']] ?? []); ?>)' title="จัดการงานย่อย (เพิ่ม/แก้ไข/ลบ)">
                                <i class="fas fa-sitemap"></i> จัดการงาน
                            </button>
                            <button type="button" class="btn btn-sm btn-secondary" onclick="editDept(<?php echo htmlspecialchars(json_encode($dept)); ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form method="POST" style="display: inline-block;" onsubmit="return confirm('ยืนยันการลบหน่วยงานนี้?');">
                                <input type="hidden" name="action" value="delete_department">
                                <input type="hidden" name="dept_id" value="<?php echo $dept['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Categories -->
    <div class="card fade-in">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-folder"></i> ประเภทปัญหา</h3>
        </div>
        <div class="card-body">
            <form method="POST" style="display: flex; gap: 0.5rem; margin-bottom: 1rem;">
                <input type="hidden" name="action" value="add_category">
                <input type="text" name="cat_name" class="form-control" placeholder="ชื่อประเภทใหม่" required>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i>
                </button>
            </form>
            
            <table style="font-size: 0.9rem;">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>ชื่อ</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $index => $cat): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td>
                            <i class="fas <?php echo $cat['icon'] ?? 'fa-folder'; ?>" style="color: <?php echo $cat['color'] ?? 'var(--primary)'; ?>; margin-right: 0.5rem;"></i>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </td>
                        <td data-label="สถานะ">
                            <span class="badge badge-<?php echo $cat['status'] === 'active' ? 'in_progress' : 'closed'; ?>">
                                <?php echo $cat['status'] === 'active' ? 'ใช้งาน' : 'ปิด'; ?>
                            </span>
                        </td>
                        <td data-label="จัดการ">
                            <button type="button" class="btn btn-sm btn-secondary" onclick="editCat(<?php echo htmlspecialchars(json_encode($cat)); ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form method="POST" style="display: inline-block;" onsubmit="return confirm('ยืนยันการลบประเภทนี้?');">
                                <input type="hidden" name="action" value="delete_category">
                                <input type="hidden" name="cat_id" value="<?php echo $cat['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Export Section -->
<div class="card fade-in" style="margin-top: 1.5rem;">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-download"></i> ส่งออกข้อมูล</h3>
    </div>
    <div class="card-body">
        <p style="margin-bottom: 1rem; color: var(--gray-600);">ส่งออกข้อมูล Ticket ทั้งหมดในรูปแบบ CSV</p>
        <a href="../api/export-csv.php" class="btn btn-success">
            <i class="fas fa-file-csv"></i> ส่งออก CSV
        </a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- Edit Department Modal -->
<div id="deptModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div style="background: white; padding: 2rem; border-radius: 1rem; width: 100%; max-width: 400px;">
        <h3 style="margin-bottom: 1rem;">แก้ไขหน่วยงาน</h3>
        <form method="POST">
            <input type="hidden" name="action" value="edit_department">
            <input type="hidden" name="dept_id" id="edit_dept_id">
            
            <div class="form-group">
                <label class="form-label">ชื่อหน่วยงาน</label>
                <input type="text" name="dept_name" id="edit_dept_name" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">สถานะ</label>
                <select name="dept_status" id="edit_dept_status" class="form-control">
                    <option value="active">ใช้งาน</option>
                    <option value="inactive">ปิด</option>
                </select>
            </div>
            
            <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                <button type="button" class="btn btn-secondary" onclick="closeDeptModal()">ยกเลิก</button>
                <button type="submit" class="btn btn-primary">บันทึก</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Category Modal -->
<div id="catModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div style="background: white; padding: 2rem; border-radius: 1rem; width: 100%; max-width: 400px;">
        <h3 style="margin-bottom: 1rem;">แก้ไขประเภท</h3>
        <form method="POST">
            <input type="hidden" name="action" value="edit_category">
            <input type="hidden" name="cat_id" id="edit_cat_id">
            
            <div class="form-group">
                <label class="form-label">ชื่อประเภท</label>
                <input type="text" name="cat_name" id="edit_cat_name" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">ไอคอน (FontAwesome Class)</label>
                <input type="text" name="cat_icon" id="edit_cat_icon" class="form-control" placeholder="fa-desktop">
            </div>

            <div class="form-group">
                <label class="form-label">สี</label>
                <input type="color" name="cat_color" id="edit_cat_color" class="form-control" style="height: 40px; padding: 2px;">
            </div>
            
            <div class="form-group">
                <label class="form-label">สถานะ</label>
                <select name="cat_status" id="edit_cat_status" class="form-control">
                    <option value="active">ใช้งาน</option>
                    <option value="inactive">ปิด</option>
                </select>
            </div>
            
            <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                <button type="button" class="btn btn-secondary" onclick="closeCatModal()">ยกเลิก</button>
                <button type="submit" class="btn btn-primary">บันทึก</button>
            </div>
        </form>
    </div>
</div>

<!-- Manage Sub-department Modal -->
<div id="subDeptModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div style="background: white; padding: 2rem; border-radius: 1rem; width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <h3 style="margin: 0;">จัดการงาน/หน่วยงานย่อย <span id="sub_dept_parent_name" style="color: var(--primary);"></span></h3>
            <button type="button" onclick="closeSubDeptModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
        </div>

        <!-- Add Sub Dept Form -->
        <div class="card" style="margin-bottom: 2rem; background: var(--gray-50);">
            <div class="card-body">
                <form method="POST" style="display: flex; gap: 0.5rem;">
                    <input type="hidden" name="action" value="add_sub_department">
                    <input type="hidden" name="parent_dept_id" id="parent_dept_id">
                    <input type="text" name="sub_dept_name" class="form-control" placeholder="ชื่อหน่วยงานย่อย (เช่น งานธุรการ)" required>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i> เพิ่ม
                    </button>
                </form>
            </div>
        </div>

        <!-- List Sub Depts -->
        <div id="sub_dept_list">
            <!-- Populated via JS -->
        </div>
    </div>
</div>

<script>
function editDept(dept) {
    document.getElementById('edit_dept_id').value = dept.id;
    document.getElementById('edit_dept_name').value = dept.name;
    document.getElementById('edit_dept_status').value = dept.status;
    document.getElementById('deptModal').style.display = 'flex';
}

function closeDeptModal() {
    document.getElementById('deptModal').style.display = 'none';
}

function manageSubDept(dept, subDepts) {
    document.getElementById('parent_dept_id').value = dept.id;
    document.getElementById('sub_dept_parent_name').innerText = '(' + dept.name + ')';
    
    const listContainer = document.getElementById('sub_dept_list');
    listContainer.innerHTML = '';

    if (subDepts.length === 0) {
        listContainer.innerHTML = '<p class="text-center" style="color: var(--gray-500);">ยังไม่มีหน่วยงานย่อย</p>';
    } else {
        const table = document.createElement('table');
        table.style.width = '100%';
        table.innerHTML = `
            <thead>
                <tr style="text-align: left; border-bottom: 1px solid var(--gray-200);">
                    <th style="padding: 0.5rem;">ชื่อ</th>
                    <th style="padding: 0.5rem;">สถานะ</th>
                    <th style="padding: 0.5rem; text-align: right;">จัดการ</th>
                </tr>
            </thead>
            <tbody>
            </tbody>
        `;
        
        const tbody = table.querySelector('tbody');
        subDepts.forEach(sub => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td style="padding: 0.5rem;">
                    <form method="POST" id="edit_sub_${sub.id}" style="display: none;">
                        <input type="hidden" name="action" value="edit_sub_department">
                        <input type="hidden" name="sub_dept_id" value="${sub.id}">
                        <div style="display: flex; gap: 0.25rem;">
                            <input type="text" name="sub_dept_name" class="form-control form-control-sm" value="${sub.name}" required>
                            <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-check"></i></button>
                            <button type="button" class="btn btn-sm btn-secondary" onclick="toggleEditSub(${sub.id}, false)"><i class="fas fa-times"></i></button>
                        </div>
                    </form>
                    <span id="show_sub_${sub.id}">${sub.name}</span>
                </td>
                <td data-label="สถานะ" style="padding: 0.5rem;">
                   <span class="badge badge-${sub.status === 'active' ? 'in_progress' : 'closed'}">${sub.status === 'active' ? 'ใช้งาน' : 'ปิด'}</span>
                </td>
                <td data-label="จัดการ" style="padding: 0.5rem; text-align: right;">
                    <div class="grid-2">
                        <button type="button" class="btn btn-sm btn-secondary" onclick="toggleEditSub(${sub.id}, true)">
                            <i class="fas fa-edit"></i>
                        </button>
                        <form method="POST" style="display: inline-block;" onsubmit="return confirm('ยืนยันการลบ?')">
                            <input type="hidden" name="action" value="delete_sub_department">
                            <input type="hidden" name="sub_dept_id" value="${sub.id}">
                            <button type="submit" class="btn btn-sm btn-danger">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
        
        listContainer.appendChild(table);
    }
    
    document.getElementById('subDeptModal').style.display = 'flex';
}

function toggleEditSub(id, show) {
    document.getElementById(`edit_sub_${id}`).style.display = show ? 'block' : 'none';
    document.getElementById(`show_sub_${id}`).style.display = show ? 'none' : 'block';
}

function closeSubDeptModal() {
    document.getElementById('subDeptModal').style.display = 'none';
}

function editCat(cat) {
    document.getElementById('edit_cat_id').value = cat.id;
    document.getElementById('edit_cat_name').value = cat.name;
    document.getElementById('edit_cat_icon').value = cat.icon;
    document.getElementById('edit_cat_color').value = cat.color;
    document.getElementById('edit_cat_status').value = cat.status;
    document.getElementById('catModal').style.display = 'flex';
}

function closeCatModal() {
    document.getElementById('catModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target == document.getElementById('deptModal')) {
        closeDeptModal();
    }
    if (event.target == document.getElementById('catModal')) {
        closeCatModal();
    }
    if (event.target == document.getElementById('subDeptModal')) {
        closeSubDeptModal();
    }
}
</script>
