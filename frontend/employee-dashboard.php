<?php
include "layout.php";

$emp_id = (int) ($_SESSION['emp_id'] ?? 0);
if ($emp_id <= 0) {
    header("Location: login.php");
    exit;
}

$today = date('Y-m-d');

$empStmt = $conn->prepare("SELECT e.*, d.dept_name FROM employee e LEFT JOIN department d ON e.dept_id = d.dept_id WHERE e.emp_id = ? LIMIT 1");
$empStmt->bind_param("i", $emp_id);
$empStmt->execute();
$employee = $empStmt->get_result()->fetch_assoc();

if (!$employee) {
    header("Location: login.php");
    exit;
}

$attStmt = $conn->prepare("SELECT * FROM attendance WHERE emp_id = ? AND attendance_date = ? ORDER BY attendance_id DESC LIMIT 1");
$attStmt->bind_param("is", $emp_id, $today);
$attStmt->execute();
$attendance = $attStmt->get_result()->fetch_assoc();

$historyStmt = $conn->prepare("SELECT * FROM attendance WHERE emp_id = ? ORDER BY attendance_date DESC, attendance_id DESC LIMIT 5");
$historyStmt->bind_param("i", $emp_id);
$historyStmt->execute();
$history = $historyStmt->get_result();

$notices = $conn->query("SELECT * FROM notices ORDER BY created_at DESC LIMIT 3");
$firstName = htmlspecialchars(explode(' ', trim((string) $employee['emp_name']))[0], ENT_QUOTES, 'UTF-8');

$monthStart = date('Y-m-01');
$monthEnd = date('Y-m-t');
$summaryStmt = $conn->prepare("SELECT status, COUNT(*) AS c FROM attendance WHERE emp_id = ? AND attendance_date BETWEEN ? AND ? GROUP BY status");
$summaryStmt->bind_param("iss", $emp_id, $monthStart, $monthEnd);
$summaryStmt->execute();
$summaryResult = $summaryStmt->get_result();
$presentDays = 0;
$leaveDays = 0;
$absentDays = 0;
while ($s = $summaryResult->fetch_assoc()) {
    $status = strtolower((string) ($s['status'] ?? ''));
    $count = (int) ($s['c'] ?? 0);
    if ($status === 'present') {
        $presentDays = $count;
    } elseif ($status === 'leave') {
        $leaveDays = $count;
    } elseif ($status === 'absent') {
        $absentDays = $count;
    }
}

$hoursToday = 0;
if (!empty($attendance['check_in'])) {
    $inTs = strtotime($today . ' ' . $attendance['check_in']);
    $outTs = !empty($attendance['check_out']) ? strtotime($today . ' ' . $attendance['check_out']) : time();
    if ($inTs && $outTs && $outTs > $inTs) {
        $hoursToday = round(($outTs - $inTs) / 3600, 2);
    }
}

$leaveUsedStmt = $conn->prepare("SELECT COALESCE(SUM(days_requested),0) AS used_days FROM leave_requests WHERE emp_id = ? AND status = 'Approved' AND YEAR(start_date) = YEAR(CURDATE())");
$leaveUsedStmt->bind_param("i", $emp_id);
$leaveUsedStmt->execute();
$leaveUsed = (int) (($leaveUsedStmt->get_result()->fetch_assoc()['used_days'] ?? 0));
$annualLeaveQuota = 24;
$leaveBalance = max(0, $annualLeaveQuota - $leaveUsed);

$holidayRes = $conn->query("SELECT holiday_name, holiday_date FROM holidays WHERE holiday_date >= CURDATE() ORDER BY holiday_date ASC LIMIT 1");
$upcomingHoliday = $holidayRes ? $holidayRes->fetch_assoc() : null;
?>

<style>
.employee-ctl-grid { display:grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap: 14px; margin-bottom: 16px; }
.employee-ctl-card { background:#fff; border:1px solid #dae3f3; border-radius:14px; padding:14px; box-shadow:0 8px 20px rgba(16,42,104,.06); }
.employee-ctl-label { display:block; font-size:.78rem; color:#5d6f92; text-transform:uppercase; letter-spacing:.5px; margin-bottom:4px; }
.employee-ctl-value { font-size:1.22rem; font-weight:800; color:#17356f; }
.employee-quick-row { display:flex; gap:10px; flex-wrap:wrap; margin-top:10px; }
.employee-quick-row .btn-submit, .employee-quick-row .btn-delete { margin:0; }
.employee-holiday-chip { margin-top:8px; padding:10px 12px; border:1px dashed #b9caea; border-radius:12px; background:#f4f8ff; color:#173a7a; font-weight:600; }
[data-theme="dark"] .employee-ctl-card { background: var(--ledger-card-alt); border-color: var(--ledger-border); box-shadow: none; }
[data-theme="dark"] .employee-ctl-label { color: var(--ledger-muted); }
[data-theme="dark"] .employee-ctl-value { color: var(--ledger-text); }
[data-theme="dark"] .employee-holiday-chip { background: color-mix(in srgb, var(--ledger-card-alt) 86%, #0a1222 14%); border-color: var(--ledger-border); color: var(--ledger-text); }
@media (max-width: 1100px){ .employee-ctl-grid { grid-template-columns: repeat(2, minmax(0,1fr)); } }
@media (max-width: 700px){ .employee-ctl-grid { grid-template-columns: 1fr; } }
</style>

<div class="premium-wrapper employee-dash-shell">
    <div class="activity-hero-full employee-dash-hero">
        <div>
            <h1>Welcome, <?= $firstName ?></h1>
            <p>Your personal control center for attendance, leave, salary, and performance.</p>
        </div>
        <div class="employee-dash-hero-actions">
            <a href="my-profile.php" class="btn-add"><i class="fas fa-user"></i> My Profile</a>
            <a href="leave-management.php" class="btn-add"><i class="fas fa-calendar-plus"></i> Apply Leave</a>
            <a href="../backend/logout.php" class="btn-delete employee-dash-logout-link"><i class="fas fa-sign-out-alt"></i> Sign Out</a>
        </div>
    </div>

    <div class="employee-ctl-grid">
        <div class="employee-ctl-card">
            <span class="employee-ctl-label">Present Days (This Month)</span>
            <div class="employee-ctl-value"><?= $presentDays ?></div>
        </div>
        <div class="employee-ctl-card">
            <span class="employee-ctl-label">Leave Balance (Annual)</span>
            <div class="employee-ctl-value"><?= $leaveBalance ?> Days</div>
        </div>
        <div class="employee-ctl-card">
            <span class="employee-ctl-label">Upcoming Holiday</span>
            <?php if ($upcomingHoliday): ?>
                <div class="employee-ctl-value"><?= htmlspecialchars((string) $upcomingHoliday['holiday_name'], ENT_QUOTES, 'UTF-8') ?></div>
                <div class="employee-holiday-chip"><?= date('D, d M Y', strtotime((string) $upcomingHoliday['holiday_date'])) ?></div>
            <?php else: ?>
                <div class="employee-ctl-value">No upcoming</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="employee-dash-grid">
        <div class="employee-dash-main">
            <div class="employee-dash-card">
                <h3><i class="fas fa-stopwatch"></i> Shift</h3>
                <div class="employee-dash-status-row">
                    <div>
                        <span class="employee-dash-label">Current Status</span>
                        <?php if (!$attendance): ?>
                            <strong class="employee-dash-status employee-dash-status-warn">Not Punched In</strong>
                        <?php elseif (!empty($attendance['check_out'])): ?>
                            <strong class="employee-dash-status employee-dash-status-muted">Shift Completed</strong>
                        <?php else: ?>
                            <strong class="employee-dash-status employee-dash-status-ok">On Duty</strong>
                        <?php endif; ?>
                    </div>

                    <div class="employee-quick-row">
                        <form action="../backend/mark_attendance.php" method="POST" class="employee-dash-action-form">
                            <?php csrf_input(); ?>
                            <?php if (!$attendance): ?>
                                <button type="submit" name="action" value="check_in" class="btn-submit">Check-in</button>
                            <?php elseif (empty($attendance['check_out'])): ?>
                                <button type="submit" name="action" value="check_out" class="btn-delete">Check-out</button>
                            <?php else: ?>
                                <button type="button" class="employee-dash-btn-disabled" disabled>Session Ended</button>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>

            <div class="employee-dash-card">
                <h3><i class="fas fa-bullhorn"></i> Announcements</h3>
                <?php while ($n = $notices->fetch_assoc()): ?>
                    <div class="announcement-item employee-dash-announcement-item">
                        <div class="announcement-item-title"><?= htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="announcement-item-content"><?= htmlspecialchars($n['content'], ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="announcement-item-meta">Posted <?= date('d M, Y', strtotime($n['created_at'])) ?> by <?= htmlspecialchars($n['posted_by'], ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                <?php endwhile; ?>
                <?php if ($notices->num_rows === 0): ?>
                    <p class="announcement-empty">No announcements right now.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="employee-dash-side">
            <div class="employee-dash-card employee-dash-history-card">
                <h3><i class="fas fa-history"></i> Recent Attendance</h3>
                <?php while ($h = $history->fetch_assoc()): ?>
                    <?php
                    $status = strtoupper((string) ($h['status'] ?? 'Present'));
                    $statusClass = 'employee-dash-pill-present';
                    if ($status === 'ABSENT') {
                        $statusClass = 'employee-dash-pill-absent';
                    } elseif ($status === 'LEAVE') {
                        $statusClass = 'employee-dash-pill-leave';
                    }
                    ?>
                    <div class="employee-dash-history-row">
                        <div>
                            <div class="employee-dash-history-date"><?= date('D, d M', strtotime($h['attendance_date'])) ?></div>
                            <div class="employee-dash-history-time">In: <?= !empty($h['check_in']) ? date('h:i A', strtotime($h['check_in'])) : '--' ?></div>
                        </div>
                        <span class="employee-dash-pill <?= $statusClass ?>"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>