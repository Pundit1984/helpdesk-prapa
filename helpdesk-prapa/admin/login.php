<?php
/**
 * Admin Login Page
 * IT Helpdesk System - กองการประปา เทศบาลนครภูเก็ต
 */

require_once __DIR__ . '/../config/database.php';

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($username) || empty($password)) {
        $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND status = 'active'");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_fullname'] = $user['fullname'];
            $_SESSION['admin_role'] = $user['role'];
            
            // Update last login
            $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
            
            // Redirect to dashboard
            header('Location: index.php');
            exit;
        } else {
            $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - IT Helpdesk</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="login-page">
    <div class="login-container fade-in">
        <!-- Header -->
        <div class="login-header">
            <div class="login-logo" style="margin-bottom: 1.5rem;">
                <img src="../assets/images/logo.png" alt="Logo" style="width: 100px; height: 100px; border-radius: 50%; background: white; padding: 5px; border: 4px solid rgba(255, 255, 255, 0.2);">
            </div>
            <h1 class="login-title">ระบบแจ้งซ่อมครุภัณฑ์คอมพิวเตอร์</h1>
            <p class="login-subtitle">กองการประปา เทศบาลนครภูเก็ต</p>
        </div>
        
        <!-- Login Card -->
        <div class="login-card">
            <h2>เข้าสู่ระบบ</h2>
            
            <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-envelope"></i> อีเมล</label>
                    <input type="text" name="username" class="form-control" 
                           placeholder="your@email.com" required
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-lock"></i> รหัสผ่าน</label>
                    <input type="password" name="password" class="form-control" 
                           placeholder="••••••••" required>
                </div>
                
                <div class="form-group" style="display: flex; justify-content: space-between; align-items: center;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                        <input type="checkbox" name="remember"> จดจำฉันไว้
                    </label>
                    <a href="#" style="color: var(--primary); text-decoration: none; font-size: 0.9rem;">ลืมรหัสผ่าน?</a>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.875rem;">
                    <i class="fas fa-sign-in-alt"></i> เข้าสู่ระบบ
                </button>
            </form>
            
            <div style="text-align: center; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid var(--gray-200);">
                <p style="color: var(--gray-500); margin-bottom: 1rem;">ข้อมูลทดสอบ</p>
                <div style="background: var(--gray-50); padding: 1rem; border-radius: var(--radius); text-align: left; font-size: 0.875rem;">
                    <p><strong>Admin</strong><br>
                    Email: admin / Password: admin123</p>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="login-footer">
            <p>สงวนสิทธิ์ กองการประปา เทศบาลนครภูเก็ต @2026<br>จัดทำและพัฒนาโดย นายบัณฑิต ปานแก้ว นักวิชาการคอมพิวเตอร์ชำนาญการ</p>
        </div>
    </div>
</body>
</html>
