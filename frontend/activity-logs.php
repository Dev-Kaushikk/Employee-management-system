<?php
include "../backend/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: employee-dashboard.php");
    exit;
}

include "layout.php";

function activity_relative_time($timestamp) {
    $created = strtotime((string) $timestamp);
    if (!$created) {
        return 'just now';
    }
    $diff = time() - $created;
    if ($diff < 60) {
        return 'just now';
    }
    if ($diff < 3600) {
        $mins = (int) floor($diff / 60);
        return $mins . ' min' . ($mins === 1 ? '' : 's') . ' ago';
    }
    if ($diff < 86400) {
        $hours = (int) floor($diff / 3600);
        return $hours . ' hour' . ($hours === 1 ? '' : 's') . ' ago';
    }
    if ($diff < 604800) {
        $days = (int) floor($diff / 86400);
        return $days . ' day' . ($days === 1 ? '' : 's') . ' ago';
    }
    return date('M d, h:i A', $created);
}

function activity_detect_module($actionText, $tableName) {
    $table = strtolower(trim((string) $tableName));
    if ($table !== '') {
        $normalized = ucwords(str_replace('_', ' ', $table));
        return $normalized . ' Module';
    }

    $action = strtolower($actionText);
    if (strpos($action, 'salary') !== false || strpos($action, 'payroll') !== false) return 'Payroll Module';
    if (strpos($action, 'leave') !== false || strpos($action, 'approved') !== false || strpos($action, 'rejected') !== false) return 'Leave Module';
    if (strpos($action, 'employee') !== false || strpos($action, 'profile') !== false) return 'Employee Module';
    if (strpos($action, 'notice') !== false || strpos($action, 'announcement') !== false) return 'Notice Module';
    if (strpos($action, 'holiday') !== false) return 'Holiday Module';
    if (strpos($action, 'login') !== false || strpos($action, 'auth') !== false || strpos($action, 'password') !== false || strpos($action, 'logout') !== false) return 'Auth Module';
    return 'System Module';
}

function activity_format_action_summary($actionText) {
    $summary = trim((string) $actionText);
    $summary = preg_replace('/\s+for\s+/i', ' -> ', $summary, 1);
    $summary = preg_replace('/\s+id\s*:\s*/i', ' #', $summary);
    return $summary;
}

function activity_classify_log($row) {
    $action = strtolower((string) ($row['action'] ?? ''));

    $type = [
        'label' => 'Update',
        'icon' => '🔵',
        'class' => 'type-update',
        'theme' => 'log-theme-neutral'
    ];

    if (
        strpos($action, 'login') !== false ||
        strpos($action, 'logout') !== false ||
        strpos($action, 'auth') !== false ||
        strpos($action, 'password') !== false ||
        strpos($action, 'failed login') !== false ||
        strpos($action, 'bad password') !== false ||
        strpos($action, 'invalid credentials') !== false
    ) {
        $type = ['label' => 'Login / Auth', 'icon' => '🟣', 'class' => 'type-auth', 'theme' => 'log-theme-auth'];
    } elseif (strpos($action, 'delete') !== false || strpos($action, 'deleted') !== false || strpos($action, 'removed') !== false) {
        $type = ['label' => 'Delete', 'icon' => '🔴', 'class' => 'type-delete', 'theme' => 'log-theme-deleted'];
    } elseif (strpos($action, 'approved') !== false || strpos($action, 'rejected') !== false || strpos($action, 'approval') !== false) {
        $type = ['label' => 'Approval', 'icon' => '🟡', 'class' => 'type-approval', 'theme' => 'log-theme-approval'];
    } elseif (
        strpos($action, 'add') !== false ||
        strpos($action, 'created') !== false ||
        strpos($action, 'posted') !== false ||
        strpos($action, 'generated') !== false ||
        strpos($action, 'requested') !== false
    ) {
        $type = ['label' => 'Create', 'icon' => '🟢', 'class' => 'type-create', 'theme' => 'log-theme-added'];
    }

    $importantLabel = '';
    if (strpos($action, 'failed login') !== false || strpos($action, 'bad password') !== false || strpos($action, 'invalid credentials') !== false) {
        $importantLabel = 'Failed login attempt';
    } elseif ((strpos($action, 'delete') !== false || strpos($action, 'deleted') !== false) && strpos($action, 'employee') !== false) {
        $importantLabel = 'Deleted employee';
    } elseif (strpos($action, 'salary') !== false && (strpos($action, 'updated') !== false || strpos($action, 'changed') !== false || strpos($action, 'generated') !== false)) {
        $importantLabel = 'Salary change';
    }

    return [
        'typeLabel' => $type['label'],
        'typeIcon' => $type['icon'],
        'typeClass' => $type['class'],
        'themeClass' => $type['theme'],
        'moduleLabel' => activity_detect_module((string) ($row['action'] ?? ''), (string) ($row['affected_table'] ?? '')),
        'importantLabel' => $importantLabel,
        'formattedSummary' => activity_format_action_summary((string) ($row['action'] ?? ''))
    ];
}

// Filter logic: Exclude attendance marking and punch logs
$query = "SELECT * FROM activity_logs
          WHERE action NOT LIKE '%marked%'
          AND action NOT LIKE '%Punched%'
          ORDER BY created_at DESC";
$result = mysqli_query($conn, $query);

$logs = [];
if ($result) {
    while ($r = mysqli_fetch_assoc($result)) {
        $logs[] = $r;
    }
}

$adminUsernames = [];
$adminQ = mysqli_query($conn, "SELECT username FROM admin");
while ($adminQ && ($a = mysqli_fetch_assoc($adminQ))) {
    $adminUsernames[strtolower((string) $a['username'])] = true;
}

$employeeNames = [];
$empQ = mysqli_query($conn, "SELECT emp_name FROM employee");
while ($empQ && ($e = mysqli_fetch_assoc($empQ))) {
    $employeeNames[strtolower((string) $e['emp_name'])] = true;
}

$todayStart = strtotime(date('Y-m-d 00:00:00'));
$totalLogsToday = 0;

foreach ($logs as $logRow) {
    $createdAt = strtotime((string) ($logRow['created_at'] ?? ''));
    if ($createdAt !== false && $createdAt >= $todayStart) {
        $totalLogsToday++;
    }
}

$lastActionText = !empty($logs) ? activity_format_action_summary((string) ($logs[0]['action'] ?? 'N/A')) : 'No actions yet';
?>

<div class="page-container holiday-page-wrap activity-wrapper">
    <!-- HERO HEADER -->
    <div class="activity-hero-full u-inline-22b41f0e">
        <div class="hero-left hero-left-activity u-inline-bf7c4907">
            <div class="hero-text-group">
                <h1 class="u-inline-be99a393"><i class="fas fa-terminal"></i> Activity Logs</h1>
                <p class="u-inline-6deeb00d">View recent admin actions and system updates.</p>
            </div>
        </div>
        <div class="u-inline-d2f77295">Live</div>
    </div>

    <div class="activity-summary-grid">
        <div class="activity-summary-card">
            <span class="activity-summary-label">📌 Total Logs Today</span>
            <span class="activity-summary-value"><?= (int) $totalLogsToday ?></span>
        </div>
        <div class="activity-summary-card">
            <span class="activity-summary-label">🔥 Last Action</span>
            <span class="activity-summary-value activity-summary-last"><?= htmlspecialchars($lastActionText, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    </div>

    <div class="stream-container u-inline-95cfbdc7">
        <?php if (count($logs) > 0): ?>
            <?php foreach ($logs as $row):
                $usernameRaw = (string) ($row['username'] ?? 'system');
                $usernameEsc = htmlspecialchars($usernameRaw, ENT_QUOTES, 'UTF-8');
                $usernameLower = strtolower($usernameRaw);
                $roleLabel = 'System';
                if (isset($adminUsernames[$usernameLower])) {
                    $roleLabel = 'Admin';
                } elseif (isset($employeeNames[$usernameLower])) {
                    $roleLabel = 'Employee';
                }
                $avatarLetter = strtoupper(substr($usernameRaw !== '' ? $usernameRaw : 'U', 0, 1));

                $meta = activity_classify_log($row);
                $relativeTime = activity_relative_time((string) ($row['created_at'] ?? ''));
                $exactTime = date('M d, h:i A', strtotime((string) ($row['created_at'] ?? 'now')));

                $importantClass = $meta['importantLabel'] !== '' ? 'log-important' : '';
            ?>
            <div class="stream-row u-inline-6fd2f684 <?= htmlspecialchars($meta['themeClass'], ENT_QUOTES, 'UTF-8') ?> <?= $importantClass ?>">
                <div class="log-accent-bar"></div>
                <div class="activity-row-main">
                    <div class="u-inline-c969bb71 activity-user-block">
                        <div class="log-avatar-chip"><?= htmlspecialchars($avatarLetter, ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="activity-user-wrap">
                            <div class="activity-user-line">
                                <span class="u-inline-0408a21c">@<?= $usernameEsc ?></span>
                                <span class="activity-role-label">(<?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?>)</span>
                            </div>
                            <div class="activity-meta-line">
                                <span class="activity-type-chip <?= htmlspecialchars($meta['typeClass'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($meta['typeIcon'] . ' ' . $meta['typeLabel'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <span class="activity-module-label"><?= htmlspecialchars($meta['moduleLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ($meta['importantLabel'] !== ''): ?>
                                    <span class="activity-important-chip">🚨 <?= htmlspecialchars($meta['importantLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="u-inline-49cdf874 activity-action-body">
                        <p class="u-inline-eba15fa0"><?= htmlspecialchars($meta['formattedSummary'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
                <div class="u-inline-e90f69e9 activity-time-text" title="<?= htmlspecialchars($exactTime, ENT_QUOTES, 'UTF-8') ?>">
                    ⏱ <?= htmlspecialchars($relativeTime, ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="u-inline-67b4cd3f">No significant logs found.</div>
        <?php endif; ?>
    </div>
</div>
<?php include "footer.php"; ?>
