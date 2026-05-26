<?php
/**
 * Admin User Management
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

// Handle Delete (Deactivate)
if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['id'])) {
    $userId = intval($_POST['id']);
    // Don't delete self
    if ($userId !== $_SESSION['admin_id']) {
        $stmt = $db->prepare("UPDATE users SET status = 'inactive' WHERE id = ?");
        $stmt->execute([$userId]);
    }
}

// Get all users
$stmt = $db->query("SELECT * FROM users ORDER BY status ASC, role ASC, fullname ASC");
$users = $stmt->fetchAll();

include 'includes/header.php';
?>

<!-- Page Header -->
<div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h1 class="page-title"><i class="fas fa-users-gear"></i> จัดการผู้ใช้งาน</h1>
        <p class="page-subtitle">จัดการรายชื่อเจ้าหน้าที่และผู้ดูแลระบบ</p>
    </div>
    <a href="user-form.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> เพิ่มผู้ใช้งาน
    </a>
</div>

<div class="card fade-in">
    <div class="card-body">
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ชื่อ-นามสกุล</th>
                        <th>Username</th>
                        <th>ตำแหน่ง</th>
                        <th>สถานะ</th>
                        <th>ใช้งานล่าสุด</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr style="<?php echo $user['status'] === 'inactive' ? 'opacity: 0.6;' : ''; ?>">
                        <td data-label="ชื่อ-นามสกุล">
                            <div style="font-weight: 600;"><?php echo htmlspecialchars($user['fullname']); ?></div>
                            <?php if (!empty($user['position'])): ?>
                            <div style="font-size: 0.85rem; color: var(--primary); margin-top: 0.1rem;">
                                <i class="fas fa-id-badge" style="font-size: 0.8rem;"></i> <?php echo htmlspecialchars($user['position']); ?>
                            </div>
                            <?php endif; ?>
                            <div style="font-size: 0.85rem; color: var(--gray-500); margin-top: 0.1rem;">
                                <?php echo htmlspecialchars($user['email']); ?>
                            </div>
                        </td>
                        <td data-label="Username"><?php echo htmlspecialchars($user['username']); ?></td>
                        <td data-label="ตำแหน่ง">
                            <?php if ($user['role'] === 'admin'): ?>
                            <span class="badge" style="background: rgba(99, 102, 241, 0.1); color: var(--primary);">
                                <i class="fas fa-user-shield"></i> Admin
                            </span>
                            <?php else: ?>
                            <span class="badge" style="background: rgba(16, 185, 129, 0.1); color: var(--success);">
                                <i class="fas fa-tools"></i> Staff
                            </span>
                            <?php endif; ?>
                        </td>
                        <td data-label="สถานะ">
                            <?php if ($user['status'] === 'active'): ?>
                            <span class="badge" style="background: rgba(16, 185, 129, 0.1); color: var(--success);">Active</span>
                            <?php else: ?>
                            <span class="badge" style="background: rgba(239, 68, 68, 0.1); color: var(--danger);">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="ใช้งานล่าสุด">
                            <?php echo $user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : '-'; ?>
                        </td>
                        <td data-label="จัดการ">
                            <div class="action-buttons">
                                <a href="user-form.php?id=<?php echo $user['id']; ?>" class="btn btn-secondary btn-icon" title="แก้ไข">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($user['id'] !== $_SESSION['admin_id'] && $user['status'] === 'active'): ?>
                                <button type="button" class="btn btn-secondary btn-icon" 
                                        onclick="if(confirm('ยืนยันการระงับการใช้งาน user นี้?')) { document.getElementById('delete-form-<?php echo $user['id']; ?>').submit(); }" 
                                        style="color: var(--danger);" title="ระงับการใช้งาน">
                                    <i class="fas fa-ban"></i>
                                </button>
                                <form id="delete-form-<?php echo $user['id']; ?>" method="POST" style="display: none;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
