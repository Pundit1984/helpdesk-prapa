<?php
/**
 * Admin Header with Sidebar
 * IT Helpdesk System - กองการประปา เทศบาลนครภูเก็ต
 */

// Check login
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Dashboard'; ?> - IT Helpdesk Admin</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="admin-layout">
        <!-- Mobile Top Bar -->
        <div class="mobile-header">
            <div class="header-logo">
                <img src="../assets/images/logo.png" alt="Logo">
                <span>Helpdesk</span>
            </div>
            <button id="toggleSidebar" class="menu-toggle">
                <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </button>
        </div>

        <!-- Sidebar Overlay -->
        <div id="sidebarOverlay" class="sidebar-overlay"></div>

        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <button id="closeSidebar" class="sidebar-close-btn">
                    <i class="fas fa-times"></i>
                </button>
                <div class="sidebar-logo">
                    <img src="../assets/images/logo.png" alt="Logo">
                </div>
                <div class="sidebar-title">Helpdesk</div>
                <div class="sidebar-subtitle">System</div>
            </div>
            
            <nav class="sidebar-nav">
                <a href="index.php" class="nav-link <?php echo $currentPage === 'index' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-pie"></i> Dashboard
                </a>
                <a href="tickets.php" class="nav-link <?php echo $currentPage === 'tickets' ? 'active' : ''; ?>">
                    <i class="fas fa-list-alt"></i> รายการ Ticket
                </a>

                <a href="create-ticket.php" class="nav-link <?php echo $currentPage === 'create-ticket' ? 'active' : ''; ?>">
                    <i class="fas fa-plus-circle"></i> สร้าง Ticket ใหม่
                </a>

                <a href="reports.php" class="nav-link <?php echo $currentPage === 'reports' ? 'active' : ''; ?>">
                    <i class="fas fa-file-contract"></i> รายงาน
                </a>
                
                <?php if ($_SESSION['admin_role'] === 'admin'): ?>
                <a href="settings.php" class="nav-link <?php echo $currentPage === 'settings' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i> จัดการระบบ
                </a>
                <?php endif; ?>

                <?php if ($_SESSION['admin_role'] === 'admin'): ?>
                <a href="users.php" class="nav-link <?php echo $currentPage === 'users' || $currentPage === 'user-form' ? 'active' : ''; ?>">
                    <i class="fas fa-users-cog"></i> จัดการผู้ใช้งาน
                </a>
                <?php endif; ?>
                
                <div class="nav-section">
                    <div class="nav-section-title">ผู้ดูแลระบบ</div>
                </div>
                
                <div class="user-info" style="margin: 0 0.75rem;">
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div>
                        <div class="user-name"><?php echo htmlspecialchars($_SESSION['admin_fullname']); ?></div>
                        <div class="user-role"><?php echo $_SESSION['admin_role'] === 'admin' ? 'Admin' : 'Staff'; ?></div>
                    </div>
                </div>
                
                <a href="logout.php" class="nav-link" style="margin-top: 1rem;">
                    <i class="fas fa-sign-out-alt"></i> ออกจากระบบ
                </a>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
