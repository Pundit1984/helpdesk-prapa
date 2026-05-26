<?php
/**
 * Admin Reports
 * IT Helpdesk System - กองการประปา เทศบาลนครภูเก็ต
 */

require_once __DIR__ . '/../config/database.php';

$pageTitle = 'รายงานสรุประบบ';

$db = getDB();

// Filters
$year = $_GET['year'] ?? date('Y');
$month = $_GET['month'] ?? '';
$dept_id = $_GET['dept_id'] ?? '';
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

// Build Date Clause
$whereClause = " WHERE 1=1 ";
$params = [];

if ($startDate && $endDate) {
    $whereClause .= " AND DATE(t.created_at) BETWEEN ? AND ? ";
    $params[] = $startDate;
    $params[] = $endDate;
} else {
    $whereClause .= " AND YEAR(t.created_at) = ? ";
    $params[] = $year;
    if ($month) {
        $whereClause .= " AND MONTH(t.created_at) = ? ";
        $params[] = $month;
    }
}

// Get Filter Options
$years = $db->query("SELECT DISTINCT YEAR(created_at) as year FROM tickets ORDER BY year DESC")->fetchAll();
$departments = getDepartments();

// 1. Monthly Summary (Always by month, but filtered by range/year)
$summary_sql = "SELECT 
    DATE_FORMAT(t.created_at, '%Y-%m') as month_key,
    COUNT(*) as total,
    SUM(CASE WHEN t.status IN ('resolved', 'closed') THEN 1 ELSE 0 END) as resolved,
    SUM(CASE WHEN t.status = 'open' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN t.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress
FROM tickets t " . $whereClause;

$summary_params = $params;
if ($dept_id) {
    $summary_sql .= " AND t.department_id = ? ";
    $summary_params[] = $dept_id;
}

$summary_sql .= " GROUP BY month_key ORDER BY month_key DESC";
$summary_stmt = $db->prepare($summary_sql);
$summary_stmt->execute($summary_params);
$summaries = $summary_stmt->fetchAll();

// 2. Department Report
// We need to re-verify the where clause for the left join subquery or outer join
$dept_report_sql = "SELECT 
    d.name as dept_name,
    COUNT(t.id) as total,
    SUM(CASE WHEN t.status IN ('resolved', 'closed') THEN 1 ELSE 0 END) as resolved
FROM departments d
LEFT JOIN tickets t ON d.id = t.department_id " . str_replace('WHERE', 'AND', $whereClause) . "
GROUP BY d.id ORDER BY total DESC";

$dept_stmt = $db->prepare($dept_report_sql);
$dept_stmt->execute($params);
$dept_stats = $dept_stmt->fetchAll();

// 3. Staff Performance
$staff_sql = "SELECT 
    u.fullname,
    u.role,
    COUNT(t.id) as assigned_total,
    SUM(CASE WHEN t.status IN ('resolved', 'closed') THEN 1 ELSE 0 END) as resolved,
    SUM(CASE WHEN t.status = 'in_progress' THEN 1 ELSE 0 END) as working,
    AVG(CASE WHEN t.status IN ('resolved', 'closed') THEN TIMESTAMPDIFF(SECOND, t.created_at, t.resolved_at) ELSE NULL END) as avg_seconds
FROM users u
LEFT JOIN tickets t ON u.id = t.assigned_to " . str_replace('WHERE', 'AND', $whereClause) . "
GROUP BY u.id ORDER BY resolved DESC";

$staff_stmt = $db->prepare($staff_sql);
$staff_stmt->execute($params);
$staff_stats = $staff_stmt->fetchAll();

function getThaiMonthName($monthNum) {
    $months = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    return $months[intval($monthNum)];
}

function formatDurationSeconds($seconds) {
    if ($seconds === null) return '-';
    $seconds = round($seconds);
    $d = floor($seconds / 86400);
    $h = floor(($seconds % 86400) / 3600);
    $m = floor(($seconds % 3600) / 60);
    
    $parts = [];
    if ($d > 0) $parts[] = $d . ' วัน';
    if ($h > 0) $parts[] = $h . ' ชม.';
    if ($m > 0 || empty($parts)) $parts[] = $m . ' น.';
    
    return implode(' ', $parts);
}

include 'includes/header.php';
?>

<div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h1 class="page-title"><i class="fas fa-file-invoice"></i> รายงานสรุปข้อมูล</h1>
        <p class="page-subtitle">แสดงสถิติการรับงานซ่อมและการทำงานของเจ้าหน้าที่</p>
    </div>
</div>

<!-- Filters -->
<div class="card fade-in" style="margin-bottom: 2rem;">
    <div class="card-body">
        <form method="GET" id="filterForm">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; align-items: flex-end;">
                
                <!-- Quick Date Filter -->
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">ปี (พ.ศ.)</label>
                    <select name="year" class="form-control" <?php echo ($startDate || $endDate) ? 'disabled' : ''; ?>>
                        <?php if (empty($years)): ?>
                            <option value="<?php echo date('Y'); ?>"><?php echo date('Y') + 543; ?></option>
                        <?php else: ?>
                            <?php foreach ($years as $y): ?>
                            <option value="<?php echo $y['year']; ?>" <?php echo $year == $y['year'] ? 'selected' : ''; ?>>
                                <?php echo $y['year'] + 543; ?>
                            </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">เดือน</label>
                    <select name="month" class="form-control" <?php echo ($startDate || $endDate) ? 'disabled' : ''; ?>>
                        <option value="">ทุกเดือน</option>
                        <?php for($i=1; $i<=12; $i++): ?>
                        <option value="<?php echo $i; ?>" <?php echo $month == $i ? 'selected' : ''; ?>>
                            <?php echo getThaiMonthName($i); ?>
                        </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">แผนก</label>
                    <select name="dept_id" class="form-control">
                        <option value="">ทุกแผนก</option>
                        <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo $dept['id']; ?>" <?php echo $dept_id == $dept['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($dept['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Date Range Filter -->
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">ตั้งแต่วันที่</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($startDate); ?>">
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">ถึงวันที่</label>
                    <input type="date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($endDate); ?>">
                </div>

                <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> กรองข้อมูล
                    </button>
                    <a href="reports.php" class="btn btn-secondary" title="ล้างตัวกรอง">
                        <i class="fas fa-redo"></i>
                    </a>
                    <button type="button" class="btn btn-secondary" onclick="window.print();">
                        <i class="fas fa-print"></i>
                    </button>
                </div>
            </div>
            <div style="margin-top: 0.5rem; font-size: 0.8rem; color: var(--gray-500);">
                <i class="fas fa-info-circle"></i> หากระบุ <strong>ช่วงวันที่</strong> ระบบจะล้างตัวกรอง ปี/เดือน อัตโนมัติ
            </div>
        </form>
    </div>
</div>

<div class="grid-2" style="margin-bottom: 2rem; gap: 1.5rem;">
    <!-- Monthly Summary Table -->
    <div class="card fade-in">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-calendar-alt"></i> สรุปรายเดือน</h3>
        </div>
        <div class="card-body">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>เดือน</th>
                            <th style="text-align: center;">ทั้งหมด</th>
                            <th style="text-align: center;">เสร็จสิ้น</th>
                            <th style="text-align: center;">กำลังทำ/รอดำเนินการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($summaries as $row): 
                            $m = explode('-', $row['month_key'])[1];
                        ?>
                        <tr>
                            <td><?php echo getThaiMonthName($m); ?></td>
                            <td style="text-align: center; font-weight: 600;"><?php echo $row['total']; ?></td>
                            <td style="text-align: center; color: var(--success);"><?php echo $row['resolved']; ?></td>
                            <td style="text-align: center; color: var(--danger);"><?php echo $row['pending'] + $row['in_progress']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($summaries)): ?>
                        <tr><td colspan="4" style="text-align: center; padding: 2rem;">ไม่พบข้อมูล</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Department Summary Table -->
    <div class="card fade-in">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-building"></i> สรุปรายแผนก</h3>
        </div>
        <div class="card-body">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>แผนก</th>
                            <th style="text-align: center;">ทั้งหมด</th>
                            <th style="text-align: center;">เสร็จสิ้น</th>
                            <th style="text-align: center;">% สำเร็จ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dept_stats as $row): 
                            $percent = $row['total'] > 0 ? round(($row['resolved'] / $row['total']) * 100) : 0;
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['dept_name']); ?></td>
                            <td style="text-align: center;"><?php echo $row['total']; ?></td>
                            <td style="text-align: center;"><?php echo $row['resolved']; ?></td>
                            <td style="text-align: center;">
                                <div style="display: flex; align-items: center; gap: 0.5rem; justify-content: center;">
                                    <div style="flex: 1; height: 8px; background: var(--gray-100); border-radius: 4px; overflow: hidden; max-width: 60px;">
                                        <div style="width: <?php echo $percent; ?>%; height: 100%; background: var(--primary);"></div>
                                    </div>
                                    <span style="font-size: 0.75rem; font-weight: 600;"><?php echo $percent; ?>%</span>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Staff Performance -->
<div class="card fade-in">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-users"></i> รายงานการจัดการงานซ่อมของเจ้าหน้าที่</h3>
    </div>
    <div class="card-body">
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>เจ้าหน้าที่</th>
                        <th>บทบาท</th>
                        <th style="text-align: center;">งานที่ได้รับมอบหมาย</th>
                        <th style="text-align: center;">กำลังทำ</th>
                        <th style="text-align: center;">เสร็จสิ้น</th>
                        <th style="text-align: center;">เฉลี่ยเวลาปิดงาน</th>
                        <th style="text-align: center;">อัตราความสำเร็จ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($staff_stats as $row): 
                        if ($row['assigned_total'] == 0 && $row['resolved'] == 0) continue;
                        $percent = $row['assigned_total'] > 0 ? round(($row['resolved'] / $row['assigned_total']) * 100) : 0;
                    ?>
                    <tr>
                        <td>
                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                <div style="width: 32px; height: 32px; background: var(--gray-100); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--gray-500);">
                                    <i class="fas fa-user-circle"></i>
                                </div>
                                <strong><?php echo htmlspecialchars($row['fullname']); ?></strong>
                            </div>
                        </td>
                        <td>
                            <span class="badge" style="background: <?php echo $row['role'] === 'admin' ? '#EEF2FF' : '#F3F4F6'; ?>; color: <?php echo $row['role'] === 'admin' ? '#4F46E5' : '#4B5563'; ?>;">
                                <?php echo ucfirst($row['role']); ?>
                            </span>
                        </td>
                        <td style="text-align: center; font-weight: 600;"><?php echo $row['assigned_total']; ?></td>
                        <td style="text-align: center; color: var(--warning);"><?php echo $row['working']; ?></td>
                        <td style="text-align: center; color: var(--success);"><?php echo $row['resolved']; ?></td>
                        <td style="text-align: center; font-size: 0.85rem; color: var(--gray-600);"><?php echo formatDurationSeconds($row['avg_seconds']); ?></td>
                        <td style="text-align: center;">
                            <div style="display: flex; align-items: center; gap: 0.5rem; justify-content: center;">
                                <div style="flex: 1; height: 10px; background: var(--gray-100); border-radius: 5px; overflow: hidden; max-width: 100px;">
                                    <div style="width: <?php echo $percent; ?>%; height: 100%; background: var(--success);"></div>
                                </div>
                                <span style="font-weight: 700; color: var(--gray-800);"><?php echo $percent; ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
@media print {
    .sidebar, .page-header, .card-header .btn, .filter-bar, nav, aside {
        display: none !important;
    }
    .main-content {
        margin-left: 0 !important;
        padding: 0 !important;
    }
    .card {
        box-shadow: none !important;
        border: 1px solid #eee !important;
    }
    body {
        background: white !important;
    }
}
</style>

<?php include 'includes/footer.php'; ?>
