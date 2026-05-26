<?php
/**
 * Admin Dashboard - สถิติภาพรวม
 */

require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Dashboard สถิติ';

// Get Stats
$db = getDB();

// 1. Card Stats
$stats = getTicketStats();

// 2. Daily Stats (Last 30 Days)
$dailySql = "SELECT 
    DATE(created_at) as date,
    COUNT(*) as total,
    SUM(CASE WHEN status IN ('resolved', 'closed') THEN 1 ELSE 0 END) as resolved
    FROM tickets 
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY date
    ORDER BY date ASC";
$dailyStats = $db->query($dailySql)->fetchAll();

// 3. Department Stats
$deptSql = "SELECT d.name, COUNT(t.id) as count 
    FROM tickets t 
    JOIN departments d ON t.department_id = d.id 
    GROUP BY d.id, d.name 
    ORDER BY count DESC";
$deptStats = $db->query($deptSql)->fetchAll();

// 4. Category Stats
$catSql = "SELECT c.name, COUNT(t.id) as count 
    FROM tickets t 
    JOIN categories c ON t.category_id = c.id 
    GROUP BY c.id, c.name 
    ORDER BY count DESC";
$catStats = $db->query($catSql)->fetchAll();

// 5. Work (Sub-department) Stats
$subDeptSql = "SELECT sd.name, COUNT(t.id) as count 
    FROM tickets t 
    JOIN sub_departments sd ON t.sub_department_id = sd.id 
    GROUP BY sd.id, sd.name 
    ORDER BY count DESC
    LIMIT 10";
$subDeptStats = $db->query($subDeptSql)->fetchAll();

include 'includes/header.php';
?>

<!-- Headers -->
<div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h1 class="page-title"><i class="fas fa-chart-line"></i> Dashboard สถิติ</h1>
        <p class="page-subtitle">ภาพรวมข้อมูลการแจ้งซ่อม</p>
    </div>
    <a href="../api/export-csv.php" class="btn btn-secondary" target="_blank">
        <i class="fas fa-file-excel"></i> Export Excel
    </a>
</div>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card total fade-in">
        <div class="stat-info">
            <div class="stat-label">ทั้งหมด</div>
            <div class="stat-value"><?php echo $stats['total']; ?></div>
        </div>
        <div class="stat-icon total"><i class="fas fa-ticket-alt"></i></div>
    </div>

    <div class="stat-card pending fade-in">
        <div class="stat-info">
            <div class="stat-label">รอดำเนินการ</div>
            <div class="stat-value"><?php echo $stats['open_count'] + $stats['accepted_count']; ?></div>
        </div>
        <div class="stat-icon pending"><i class="fas fa-clock"></i></div>
    </div>

    <div class="stat-card in-progress fade-in">
        <div class="stat-info">
            <div class="stat-label">กำลังดำเนินการ</div>
            <div class="stat-value"><?php echo $stats['in_progress_count']; ?></div>
        </div>
        <div class="stat-icon in-progress"><i class="fas fa-spinner fa-spin"></i></div>
    </div>

    <div class="stat-card resolved fade-in">
        <div class="stat-info">
            <div class="stat-label">เสร็จสิ้น</div>
            <div class="stat-value"><?php echo $stats['resolved_count'] + $stats['closed_count']; ?></div>
        </div>
        <div class="stat-icon resolved"><i class="fas fa-check-circle"></i></div>
    </div>
</div>

<!-- Charts Section -->
<div class="grid-1" style="margin-bottom: 1.5rem;">
    <!-- Line Chart -->
    <div class="card fade-in">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-chart-area"></i> จำนวนคำร้องรายวัน (30 วันล่าสุด)</h3>
        </div>
        <div class="card-body">
            <div class="chart-container" style="position: relative; height: 300px; width: 100%;">
                <canvas id="monthlyChart"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="grid-2" style="margin-bottom: 2rem;">
    <!-- Bar Chart (Departments) -->
    <div class="card fade-in">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-building"></i> จำนวนคำร้องตามแผนก</h3>
        </div>
        <div class="card-body">
            <canvas id="deptChart" style="width: 100%; height: 250px;"></canvas>
        </div>
    </div>

    <!-- Donut/Pie Chart (Categories) -->
    <div class="card fade-in">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-tags"></i> สัดส่วนตามหมวดหมู่</h3>
        </div>
        <div class="card-body" style="position: relative; height: 282px; display: flex; justify-content: center;">
            <canvas id="catChart"></canvas>
        </div>
    </div>
</div>

<div class="grid-1" style="margin-bottom: 2rem;">
    <!-- Work (Sub-department) Stats Chart -->
    <div class="card fade-in">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-tasks"></i> สถิติตามประเภทงาน (Sub-department)</h3>
        </div>
        <div class="card-body">
            <div class="chart-container" style="position: relative; height: 350px; width: 100%;">
                <canvas id="subDeptChart"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Data for Daily Chart
const dailyData = <?php echo json_encode($dailyStats); ?>;
const dayLabels = dailyData.map(d => {
    const date = new Date(d.date);
    const months = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    return date.getDate() + ' ' + months[date.getMonth()];
});

// 1. Daily Line Chart
new Chart(document.getElementById('monthlyChart'), {
    type: 'line',
    data: {
        labels: dayLabels,
        datasets: [{
            label: 'คำร้องทั้งหมด',
            data: dailyData.map(d => d.total),
            borderColor: '#1565C0',
            backgroundColor: 'rgba(21, 101, 192, 0.1)',
            fill: true,
            tension: 0.4
        }, {
            label: 'เสร็จสิ้น',
            data: dailyData.map(d => d.resolved),
            borderColor: '#2E7D32',
            backgroundColor: 'rgba(46, 125, 50, 0.1)',
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom' }
        },
        scales: {
            y: { beginAtZero: true }
        }
    }
});

// Common Color Palette
const chartColors = [
    '#1565C0', '#2E7D32', '#FBC02D', '#E65100', '#D32F2F', 
    '#0288D1', '#7B1FA2', '#455A64', '#C2185B', '#5D4037',
    '#388E3C', '#FFA000', '#1976D2', '#D32F2F', '#AFB42B'
];

// 2. Department Bar Chart
const deptData = <?php echo json_encode($deptStats); ?>;
new Chart(document.getElementById('deptChart'), {
    type: 'bar',
    data: {
        labels: deptData.map(d => d.name),
        datasets: [{
            label: 'จำนวนคำร้อง',
            data: deptData.map(d => d.count),
            backgroundColor: deptData.map((_, i) => chartColors[i % chartColors.length])
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: { beginAtZero: true }
        }
    }
});

// 3. Category Pie Chart
const catData = <?php echo json_encode($catStats); ?>;
new Chart(document.getElementById('catChart'), {
    type: 'doughnut',
    data: {
        labels: catData.map(d => d.name),
        datasets: [{
            data: catData.map(d => d.count),
            backgroundColor: chartColors.slice(0, catData.length)
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'right' }
        }
    }
});

// 4. Sub-department (Work) Horizontal Bar Chart
const subDeptData = <?php echo json_encode($subDeptStats); ?>;
new Chart(document.getElementById('subDeptChart'), {
    type: 'bar',
    data: {
        labels: subDeptData.map(d => d.name),
        datasets: [{
            label: 'จำนวนงาน',
            data: subDeptData.map(d => d.count),
            backgroundColor: subDeptData.map((_, i) => chartColors[(i + 5) % chartColors.length]),
            borderRadius: 5
        }]
    },
    options: {
        indexAxis: 'y', // Makes it a horizontal bar chart
        responsive: true,
        plugins: {
            legend: { display: false }
        },
        scales: {
            x: { beginAtZero: true }
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>
