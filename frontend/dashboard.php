<?php
include "layout.php";
include "../backend/db.php";

/* DASHBOARD COUNTS */
$emp = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as total FROM employee"));
$dept = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as total FROM department"));
$sal = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as total FROM salary"));

/* GENDER STATS */
$male = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as total FROM employee WHERE gender='Male'"));
$female = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as total FROM employee WHERE gender='Female'"));

/* TODAY'S ATTENDANCE */
$presentToday = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as total FROM attendance WHERE status='Present' AND DATE(attendance_date) = CURDATE()"));
$absentToday = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as total FROM attendance WHERE status='Absent' AND DATE(attendance_date) = CURDATE()"));
// Using the logic you provided for leave
$leave = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as total FROM attendance WHERE status='Leave' AND DATE(attendance_date) = CURDATE()"));

/* DEPARTMENT DISTRIBUTION */
$deptChart = mysqli_query($conn,"SELECT d.dept_name, COUNT(e.emp_id) as total FROM department d LEFT JOIN employee e ON d.dept_id=e.dept_id GROUP BY d.dept_name");
$deptLabels = [];
$deptData = [];
while($row = mysqli_fetch_assoc($deptChart)){
    $deptLabels[] = $row['dept_name'];
    $deptData[] = $row['total'];
}

/* RECENT EMPLOYEES */
$recent = mysqli_query($conn,"SELECT e.emp_name, d.dept_name, e.created_at FROM employee e LEFT JOIN department d ON e.dept_id=d.dept_id ORDER BY e.created_at DESC LIMIT 5");
?>

<div class="dashboard-hero">
    <div class="hero-left">
        <h1 class="dashboard-hero-title"><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h1>
        <p class="dashboard-hero-subtitle">Welcome back! Here's your team overview.</p>
    </div>
</div>

<!-- STATS CARDS -->
<div class="dashboard-stats-grid">
    <div class="dashboard-stat-card dashboard-stat-employees">
        <div class="dashboard-stat-icon dashboard-stat-icon-employees"><i class="fas fa-users"></i></div>
        <h3 class="dashboard-stat-label">Total Employees</h3>
        <div class="dashboard-stat-value"><?php echo $emp['total']; ?></div>
    </div>

    <div class="dashboard-stat-card dashboard-stat-departments">
        <div class="dashboard-stat-icon dashboard-stat-icon-departments"><i class="fas fa-building"></i></div>
        <h3 class="dashboard-stat-label">Departments</h3>
        <div class="dashboard-stat-value"><?php echo $dept['total']; ?></div>
    </div>

    <div class="dashboard-stat-card dashboard-stat-male">
        <div class="dashboard-stat-icon dashboard-stat-icon-male"><i class="fas fa-mars"></i></div>
        <h3 class="dashboard-stat-label">Male Employees</h3>
        <div class="dashboard-stat-value"><?php echo $male['total']; ?></div>
    </div>

    <div class="dashboard-stat-card dashboard-stat-female">
        <div class="dashboard-stat-icon dashboard-stat-icon-female"><i class="fas fa-venus"></i></div>
        <h3 class="dashboard-stat-label">Female Employees</h3>
        <div class="dashboard-stat-value"><?php echo $female['total']; ?></div>
    </div>

    <div class="dashboard-stat-card dashboard-stat-present">
        <div class="dashboard-stat-icon dashboard-stat-icon-present"><i class="fas fa-check-circle"></i></div>
        <h3 class="dashboard-stat-label">Present Today</h3>
        <div class="dashboard-stat-value"><?php echo $presentToday['total']; ?></div>
    </div>

    <div class="dashboard-stat-card dashboard-stat-absent">
        <div class="dashboard-stat-icon dashboard-stat-icon-absent"><i class="fas fa-times-circle"></i></div>
        <h3 class="dashboard-stat-label">Absent Today</h3>
        <div class="dashboard-stat-value"><?php echo $absentToday['total']; ?></div>
    </div>

    <!-- ADDED LEAVE CARD BELOW -->
    <div class="dashboard-stat-card dashboard-stat-leave">
        <div class="dashboard-stat-icon dashboard-stat-icon-leave"><i class="fas fa-calendar-minus"></i></div>
        <h3 class="dashboard-stat-label">On Leave</h3>
        <div class="dashboard-stat-value"><?php echo $leave['total']; ?></div>
    </div>
</div>

<!-- CHARTS -->
<div class="dashboard-charts-grid">
    <div class="dashboard-chart-panel">
        <h3 class="dashboard-chart-title"><i class="fas fa-chart-bar"></i> Today's Attendance</h3>
        <div class="dashboard-chart-canvas-wrap">
            <canvas id="attendanceChart"></canvas>
        </div>
    </div>

    <div class="dashboard-chart-panel">
        <h3 class="dashboard-chart-title"><i class="fas fa-chart-pie"></i> Department Distribution</h3>
        <div class="dashboard-dept-layout">
            <div class="dashboard-dept-canvas-wrap">
                <canvas id="deptChart"></canvas>
            </div>
            <div id="deptLegend" class="dashboard-dept-legend"></div>
        </div>
    </div>
</div>
<!-- NOTICE BOARD WIDGET -->
<div class="announcement-panel">
    <h3 class="announcement-title">
        <i class="fas fa-bullhorn announcement-title-icon"></i> Company Announcements
    </h3>
    <?php
    $notices = $conn->query("SELECT * FROM notices ORDER BY created_at DESC LIMIT 3");
    while($n = $notices->fetch_assoc()): ?>
        <div class="announcement-item">
            <div class="announcement-item-title"><?= htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8') ?></div>
            <p class="announcement-item-content"><?= htmlspecialchars($n['content'], ENT_QUOTES, 'UTF-8') ?></p>
            <div class="announcement-item-meta">
                Posted on <?= date('d M', strtotime($n['created_at'])) ?> by <?= htmlspecialchars($n['posted_by'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        </div>
    <?php endwhile; ?>
    <?php if($notices->num_rows == 0): ?>
        <p class="announcement-empty">No active announcements.</p>
    <?php endif; ?>
</div>
<!-- RECENT EMPLOYEES -->
<div class="dashboard-recent-panel">
    <h3 class="dashboard-recent-title"><i class="fas fa-user-plus"></i> Recently Added Employees</h3>
    <?php while($r = mysqli_fetch_assoc($recent)){ ?>
    <div class="dashboard-recent-item">
        <div class="dashboard-recent-avatar">
            <?php echo strtoupper(substr($r['emp_name'], 0, 1)); ?>
        </div>
        <div class="dashboard-recent-main">
            <h4 class="dashboard-recent-name"><?php echo htmlspecialchars($r['emp_name']); ?></h4>
            <p class="dashboard-recent-dept"><?php echo htmlspecialchars($r['dept_name'] ?? 'N/A'); ?></p>
        </div>
        <div class="dashboard-recent-meta">
            <span class="dashboard-recent-meta-label">Added On</span>
            <span class="dashboard-recent-meta-date"><?php echo date('d M Y', strtotime((string) $r['created_at'])); ?></span>
            <span class="dashboard-recent-meta-time"><?php echo date('h:i A', strtotime((string) $r['created_at'])); ?></span>
        </div>
    </div>
    <?php } ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const attendanceCtx = document.getElementById("attendanceChart");
if(attendanceCtx){
    new Chart(attendanceCtx, {
        type: 'bar',
        data: {
            labels: ["Present", "Absent", "Leave"],
            datasets: [{
                label: "Count",
                data: [<?php echo $presentToday['total']; ?>, <?php echo $absentToday['total']; ?>, <?php echo $leave['total']; ?>],
                backgroundColor: ["#10b981", "#ef4444", "#f59e0b"],
                borderRadius: 6,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: true, position: 'top' }
            },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } }
            }
        }
    });
}

const deptCtx = document.getElementById("deptChart");
if(deptCtx){
    const deptChart = new Chart(deptCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($deptLabels); ?>,
            datasets: [{
                data: <?php echo json_encode($deptData); ?>,
                backgroundColor: ["#dc2626", "#0891b2", "#059669", "#ea580c", "#7c3aed", "#db2777", "#2563eb", "#ca8a04", "#16a34a", "#9333ea"],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: "65%",
            plugins: { legend: { display: false } }
        }
    });

    const legendContainer = document.getElementById("deptLegend");
    legendContainer.innerHTML = '';
    deptChart.data.labels.forEach((label, index) => {
        const color = deptChart.data.datasets[0].backgroundColor[index];
        const value = deptChart.data.datasets[0].data[index];
        const item = document.createElement("div");
        item.className = "dashboard-legend-item";
        const colorSwatch = document.createElement("span");
        colorSwatch.className = "dashboard-legend-color";
        colorSwatch.style.background = color;
        item.appendChild(colorSwatch);
        item.appendChild(document.createTextNode(`${label} (${value})`));
        legendContainer.appendChild(item);
    });
}
</script>

<?php include "footer.php"; ?>
