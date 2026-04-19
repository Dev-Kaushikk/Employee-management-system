<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user'])) { header("Location: login.php"); exit(); }

include "../backend/db.php"; 

$page = basename($_SERVER['PHP_SELF']);

$adminOnlyPages = [
    'dashboard.php',
    'view-employee.php',
    'add-employee.php',
    'edit-employee.php',
    'financial-insights.php',
    'generate-salary.php',
    'manage-attendance.php',
    'attendance-history.php',
    'performance-reviews.php',
    'activity-logs.php',
    'manage-notices.php'
];

$employeeOnlyPages = [
    'employee-dashboard.php',
    'my-profile.php',
    'my-salary.php',
    'attendance.php',
    'my-performance.php',
    'notices.php'
];

if (($_SESSION['role'] ?? '') === 'employee' && in_array($page, $adminOnlyPages, true)) {
    header('Location: employee-dashboard.php');
    exit();
}

if (($_SESSION['role'] ?? '') === 'admin' && in_array($page, $employeeOnlyPages, true)) {
    header('Location: dashboard.php');
    exit();
}

// Filter: Bell shows everything EXCEPT attendance marking
$notifs = $conn->query("SELECT * FROM activity_logs WHERE action NOT LIKE '%marked%' AND action NOT LIKE '%Punched%' ORDER BY created_at DESC LIMIT 3");

// Logic: Check for Pending Leaves to show as a "Notice"
$pendingLeaves = (int) ($conn->query("SELECT COUNT(*) as c FROM leave_requests WHERE status='Pending'")->fetch_assoc()['c'] ?? 0);

$accountSettings = load_user_settings($conn);
$themePref = in_array(($accountSettings['theme_pref'] ?? 'light'), ['light', 'dark'], true) ? $accountSettings['theme_pref'] : 'light';
$prefEmail = (int) ($accountSettings['notify_email'] ?? 1);
$prefSystem = (int) ($accountSettings['notify_system'] ?? 1);

$csrfToken = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');

$_SESSION['notify_email'] = $prefEmail;
$_SESSION['notify_system'] = $prefSystem;
$_SESSION['theme_pref'] = $themePref;

$title = "EMS";
if($page == "dashboard.php") $title = "Admin Dashboard";
elseif($page == "view-employee.php") $title = "Employee Directory";
elseif($page == "add-employee.php") $title = "Add Employee";
elseif($page == "edit-employee.php") $title = "Edit Employee";
elseif($page == "financial-insights.php") $title = "Financial Analytics";
elseif($page == "generate-salary.php") $title = "Generate Salary";
elseif($page == "performance-reviews.php") $title = "Performance Reviews";
elseif($page == "manage-attendance.php") $title = "Attendance";
elseif($page == "attendance-history.php") $title = "Attendance History";
elseif($page == "leave-management.php") $title = "Leave Requests";
elseif($page == "manage-notices.php") $title = "Notices";
elseif($page == "activity-logs.php") $title = "Activity Logs";
elseif($page == "employee-dashboard.php") $title = "My Dashboard";
elseif($page == "my-profile.php") $title = "My Profile";
elseif($page == "my-salary.php") $title = "My Salary";
elseif($page == "my-performance.php") $title = "My Performance";
elseif($page == "attendance.php") $title = "My Attendance";
elseif($page == "salary.php") $title = "Salary History";
elseif($page == "holidays.php") $title = "Holidays";
elseif($page == "change-password.php") $title = "Change Password";
elseif($page == "notices.php") $title = "Notices & Announcements";
elseif($page == "settings.php") $title = "Settings";
?>
<!DOCTYPE html>
<html lang="en"<?= $themePref === 'dark' ? ' data-theme="dark"' : '' ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title; ?> | EMS</title>
    <link rel="stylesheet" href="../css/style.css?v=<?php echo urlencode((string) filemtime(dirname(__DIR__) . '/css/style.css')); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
<div class="layout">
    <div class="sidebar">
        <div class="sidebar-header">
            <h2 class="logo"><i class="fas fa-building"></i> <span>EMS</span></h2>
            <div class="sidebar-subtitle">People. Process. Performance</div>
        </div>
        <nav class="sidebar-nav">
            <?php if($_SESSION['role'] == 'admin'): ?>
                <a href="dashboard.php" class="<?= $page=='dashboard.php'?'active':'' ?>"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a>
                <div class="sidebar-divider"></div>
                <a href="view-employee.php" class="<?= ($page=='view-employee.php'||$page=='add-employee.php'||$page=='edit-employee.php')?'active':'' ?>"><i class="fas fa-users"></i> <span>Employees</span></a>
                <a href="financial-insights.php" class="<?= $page=='financial-insights.php'?'active':'' ?>"><i class="fas fa-chart-pie"></i> <span>Financial Insights</span></a>
                <a href="generate-salary.php" class="<?= $page=='generate-salary.php'?'active':'' ?>"><i class="fas fa-file-invoice-dollar"></i> <span>Payroll Processing</span></a>
                <a href="manage-attendance.php" class="<?= $page=='manage-attendance.php'?'active':'' ?>"><i class="fas fa-clipboard-check"></i> <span>Manage Attendance</span></a>
                <a href="attendance-history.php" class="<?= $page=='attendance-history.php'?'active':'' ?>"><i class="fas fa-clock-rotate-left"></i> <span>Attendance History</span></a>
                <a href="performance-reviews.php" class="<?= $page=='performance-reviews.php'?'active':'' ?>"><i class="fas fa-star"></i> <span>Performance</span></a>
                <a href="manage-notices.php" class="<?= $page=='manage-notices.php'?'active':'' ?>"><i class="fas fa-bullhorn"></i> <span>Notices</span></a>
            <?php else: ?>
                <a href="employee-dashboard.php" class="<?= $page=='employee-dashboard.php'?'active':'' ?>"><i class="fas fa-house-user"></i> <span>My Dashboard</span></a>
                <a href="attendance.php" class="<?= $page=='attendance.php'?'active':'' ?>"><i class="fas fa-clock"></i> <span>Attendance</span></a>
                <a href="leave-management.php" class="<?= $page=='leave-management.php'?'active':'' ?>"><i class="fas fa-calendar-minus"></i> <span>Leave Management</span></a>
                <a href="salary.php" class="<?= $page=='salary.php'?'active':'' ?>"><i class="fas fa-money-bill-wave"></i> <span>Salary & Payslips</span></a>
                <a href="my-performance.php" class="<?= $page=='my-performance.php'?'active':'' ?>"><i class="fas fa-chart-line"></i> <span>Performance</span></a>
                <a href="notices.php" class="<?= $page=='notices.php'?'active':'' ?>"><i class="fas fa-bullhorn"></i> <span>Notices & Announcements</span></a>
                <a href="my-profile.php" class="<?= $page=='my-profile.php'?'active':'' ?>"><i class="fas fa-user"></i> <span>My Profile</span></a>
                <a href="settings.php" class="<?= ($page=='settings.php'||$page=='change-password.php')?'active':'' ?>"><i class="fas fa-gear"></i> <span>Settings</span></a>
            <?php endif; ?>
            <?php if($_SESSION['role'] == 'admin'): ?>
                <a href="salary.php" class="<?= $page=='salary.php'?'active':'' ?>"><i class="fas fa-money-bill-wave"></i> <span>Salary History</span></a>
                <a href="leave-management.php" class="<?= $page=='leave-management.php'?'active':'' ?>"><i class="fas fa-calendar-minus"></i> <span>Leave Requests</span></a>
                <a href="holidays.php" class="<?= $page=='holidays.php'?'active':'' ?>"><i class="fas fa-umbrella-beach"></i> <span>Holidays</span></a>
            <?php endif; ?>
            <?php if($_SESSION['role'] == 'admin'): ?>
                <a href="activity-logs.php" class="<?= $page=='activity-logs.php'?'active':'' ?>"><i class="fas fa-history"></i> <span>Activity Logs</span></a>
            <?php endif; ?>
        </nav>
    </div>

    <div class="main">
        <div class="topbar">
            <div class="topbar-left"><button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button><h2 class="page-title"><?php echo $title; ?></h2></div>
            <div class="topbar-right">
                <!-- NOTIFICATION BELL -->
                <div class="dropdown-wrapper">
                    <button class="notification-btn" id="notifTrigger">
                        <i class="fas fa-bell"></i>
                        <?php if($pendingLeaves > 0): ?><span class="notification-badge"><?= $pendingLeaves ?></span><?php endif; ?>
                    </button>
                    <div class="custom-dropdown" id="notifDropdown">
                        <div class="dropdown-title">Notifications & Tasks</div>
                        
                        <!-- NEW PENDING TASK NOTICE -->
                        <?php if($pendingLeaves > 0): ?>
                        <a href="leave-management.php" class="notif-task-link">
                            <div class="dropdown-item-notif pending-notice">
                                <strong class="pending-notice-title"><i class="fas fa-exclamation-triangle"></i> Pending Leave Requests</strong>
                                <span class="pending-notice-text">There are <?= $pendingLeaves ?> applications waiting for approval.</span>
                            </div>
                        </a>
                        <?php endif; ?>

                        <?php while($n = $notifs->fetch_assoc()): ?>
                            <div class="dropdown-item-notif">
                                <strong><?= htmlspecialchars($n['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                                <?= htmlspecialchars($n['action'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                <span><?= date('h:i A', strtotime($n['created_at'])) ?></span>
                            </div>
                        <?php endwhile; ?>
                        <a href="activity-logs.php" class="view-all-link">View Detailed Audit</a>
                    </div>
                </div>

                <!-- USER PROFILE -->
                <div class="dropdown-wrapper">
                    <div class="user-profile" id="userDropdownTrigger">
                        <div class="user-avatar"><i class="fas fa-user-circle"></i></div>
                        <div class="user-info">
                            <span class="user-name"><?php echo htmlspecialchars($_SESSION['user'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="user-role"><?php echo htmlspecialchars(ucfirst($_SESSION['role']), ENT_QUOTES, 'UTF-8'); ?> <i class="fas fa-chevron-down"></i></span>
                        </div>
                    </div>
                    <div class="custom-dropdown user-menu-dropdown" id="userDropdown">
                        <div class="dropdown-title">Account Menu</div>
                        <a href="settings.php" class="dropdown-link"><i class="fas fa-user-gear"></i> Settings</a>
                        <a href="#" id="themeToggle" class="dropdown-link"><i class="fas fa-moon"></i> Dark Mode</a>
                        <a href="change-password.php" class="dropdown-link"><i class="fas fa-lock"></i> Change Password</a>
                        <div class="dropdown-divider"></div>
                        <a href="../backend/logout.php" class="dropdown-link logout"><i class="fas fa-sign-out-alt"></i> Sign Out</a>
                    </div>
                </div>

            </div>
        </div>
        <div class="content">

<script>
function setupDropdown(triggerId, dropdownId) {
    const trigger = document.getElementById(triggerId);
    const dropdown = document.getElementById(dropdownId);
    trigger.addEventListener('click', (e) => {
        e.stopPropagation();
        document.querySelectorAll('.custom-dropdown').forEach(d => { if(d !== dropdown) d.classList.remove('show'); });
        dropdown.classList.toggle('show');
    });
}
setupDropdown('notifTrigger', 'notifDropdown');
setupDropdown('userDropdownTrigger', 'userDropdown');
document.addEventListener('click', () => { document.querySelectorAll('.custom-dropdown').forEach(d => d.classList.remove('show')); });
const themeToggle = document.getElementById('themeToggle');
const savedThemeFromServer = "<?= htmlspecialchars($themePref, ENT_QUOTES, 'UTF-8') ?>";
if (savedThemeFromServer === 'dark') {
    document.documentElement.setAttribute('data-theme', 'dark');
} else {
    document.documentElement.removeAttribute('data-theme');
}

function persistThemePreference(theme) {
    const payload = new URLSearchParams();
    if (<?= $prefEmail ? 'true' : 'false' ?>) {
        payload.append('notify_email', '1');
    }
    if (<?= $prefSystem ? 'true' : 'false' ?>) {
        payload.append('notify_system', '1');
    }
    payload.append('theme_pref', theme);
    payload.append('csrf_token', "<?= $csrfToken ?>");

    fetch('../backend/update_settings.php', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
            'Accept': 'application/json'
        },
        body: payload.toString()
    }).catch(() => {});
}

if (themeToggle) {
    themeToggle.addEventListener('click', (e) => {
        e.preventDefault();
        const html = document.documentElement;
        const nextTheme = html.hasAttribute('data-theme') ? 'light' : 'dark';
        if (nextTheme === 'dark') {
            html.setAttribute('data-theme', 'dark');
        } else {
            html.removeAttribute('data-theme');
        }
        persistThemePreference(nextTheme);
    });
}
document.getElementById('menuToggle').addEventListener('click', () => { document.querySelector('.sidebar').classList.toggle('show'); });
</script>
