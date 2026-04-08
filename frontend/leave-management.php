<?php
include "layout.php";
include "../backend/db.php";

$user_role = $_SESSION['role'];
$emp_id = (int) ($_SESSION['emp_id'] ?? 0);
$pendingCount = 0;
$approvedCount = 0;
$rejectedCount = 0;
$leaveBalance = 24;

if ($user_role == 'admin') {
    $query = "SELECT l.*, e.emp_name FROM leave_requests l JOIN employee e ON l.emp_id = e.emp_id ORDER BY CASE WHEN l.status = 'Pending' THEN 1 ELSE 2 END, l.applied_date DESC";
    $result = mysqli_query($conn, $query);
    $pendingCountResult = $conn->query("SELECT COUNT(*) AS total FROM leave_requests WHERE status='Pending'");
    if ($pendingCountResult && ($pendingRow = $pendingCountResult->fetch_assoc())) {
        $pendingCount = (int) ($pendingRow['total'] ?? 0);
    }
} else {
    $stmt = $conn->prepare("SELECT * FROM leave_requests WHERE emp_id = ? ORDER BY applied_date DESC");
    $stmt->bind_param("i", $emp_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $statusStmt = $conn->prepare("SELECT status, COUNT(*) AS c FROM leave_requests WHERE emp_id = ? GROUP BY status");
    $statusStmt->bind_param("i", $emp_id);
    $statusStmt->execute();
    $statusResult = $statusStmt->get_result();
    while ($sr = $statusResult->fetch_assoc()) {
        $st = strtolower((string) ($sr['status'] ?? 'pending'));
        $count = (int) ($sr['c'] ?? 0);
        if ($st === 'pending') {
            $pendingCount = $count;
        } elseif ($st === 'approved') {
            $approvedCount = $count;
        } elseif ($st === 'rejected') {
            $rejectedCount = $count;
        }
    }

    $usedStmt = $conn->prepare("SELECT COALESCE(SUM(days_requested),0) AS used_days FROM leave_requests WHERE emp_id = ? AND status = 'Approved' AND YEAR(start_date)=YEAR(CURDATE())");
    $usedStmt->bind_param("i", $emp_id);
    $usedStmt->execute();
    $usedDays = (int) (($usedStmt->get_result()->fetch_assoc()['used_days'] ?? 0));
    $leaveBalance = max(0, 24 - $usedDays);
}
?>

<style>
.leave-page-wrap .activity-hero-full { margin-bottom: 10px !important; }
#leaveFormSection[aria-hidden="true"] { display: none; }
#leaveFormSection.is-open { display: block; margin-top: 8px; margin-bottom: 10px; }
.leave-stats-grid { display:grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap:12px; margin: 8px 0 12px; }
.leave-stat-card { background:#fff; border:1px solid #dbe5f6; border-radius:12px; padding:12px; box-shadow:0 8px 18px rgba(16,42,104,.05); }
.leave-stat-label { font-size:.78rem; text-transform:uppercase; color:#60749c; display:block; margin-bottom:4px; }
.leave-stat-value { font-size:1.15rem; font-weight:800; color:#163873; }
.leave-history-table { background:#fff; border:1px solid #d9e3f5; border-radius:14px; padding:0; margin-top:10px; overflow:hidden; }
.leave-history-table h3 { margin:0; padding:12px 14px; border-bottom:1px solid #e8eefb; background:linear-gradient(180deg,#f8fbff,#f1f6ff); }
.leave-history-table table { width:100%; border-collapse: collapse; }
.leave-history-table th { padding:10px 12px; border-bottom:1px solid #edf2fb; text-align:left; font-size:.74rem; text-transform:uppercase; letter-spacing:.55px; color:#5d729a; background:#fbfdff; }
.leave-history-table td { padding:11px 12px; border-bottom:1px solid #edf2fb; text-align:left; color:#2b3f65; font-size:.86rem; }
.leave-history-table tbody tr:nth-child(even) { background:#fcfdff; }
.leave-history-table tbody tr:hover { background:#f4f8ff; }
[data-theme="dark"] .leave-stat-card,
[data-theme="dark"] .leave-history-table { background: var(--ledger-card); border-color: var(--ledger-border); box-shadow: none; }
[data-theme="dark"] .leave-stat-label,
[data-theme="dark"] .leave-history-table th { color: var(--ledger-muted); }
[data-theme="dark"] .leave-stat-value,
[data-theme="dark"] .leave-history-table h3,
[data-theme="dark"] .leave-history-table td { color: var(--ledger-text); }
[data-theme="dark"] .leave-history-table h3,
[data-theme="dark"] .leave-history-table th { background: var(--ledger-card-alt); border-color: var(--ledger-border); }
[data-theme="dark"] .leave-history-table tbody tr:nth-child(even),
[data-theme="dark"] .leave-history-table tbody tr:hover { background: color-mix(in srgb, var(--ledger-card-alt) 90%, #0a1222 10%); }
@media (max-width:1000px){ .leave-stats-grid { grid-template-columns: repeat(2, minmax(0,1fr)); } }
@media (max-width:650px){ .leave-stats-grid { grid-template-columns: 1fr; } }
</style>

<div class="page-container holiday-page-wrap premium-wrapper leave-page-wrap">
    <!-- FULL WIDTH PREMIUM HERO -->
    <div class="activity-hero-full">
        <div class="hero-left hero-left-activity">
            <div class="hero-text-group">
                <h1><i class="fas fa-calendar-check"></i> Leave Management</h1>
                <p><?= ($user_role == 'admin') ? "Review and manage employee leave requests." : "Manage your leave requests quickly."; ?></p>
            </div>
        </div>
        <div class="hero-right">
            <?php if($user_role == 'employee'): ?>
                <div class="leave-hero-cta-wrap">
                <button id="leaveFormToggleBtn" type="button" onclick="toggleLeaveForm()" class="action-btn-premium leave-hero-cta-btn" aria-controls="leaveFormSection" aria-expanded="false">
                    <i class="fas fa-plus"></i> New Application
                </button>
                </div>
            <?php else: ?>
                <div class="total-pill">Pending Actions: <?= $pendingCount ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- EMPLOYEE APPLICATION FORM (MODERN LOOK) -->
    <?php if($user_role == 'employee'): ?>
    <div id="leaveFormSection" class="premium-form-card leave-form-panel" aria-hidden="true">
        <div class="form-header">
            <h3><i class="fas fa-paper-plane"></i> Submit New Request</h3>
        </div>
        <form action="../backend/leave_process.php" method="POST" class="leave-request-form">
            <?php csrf_input(); ?>
            <div class="p-grid">
                <div class="p-group">
                    <label>Leave Category</label>
                    <select name="leave_type">
                        <option value="Sick">Sick Leave</option>
                        <option value="Casual">Casual Leave</option>
                        <option value="Paid">Paid Leave</option>
                    </select>
                </div>
                <div class="p-group">
                    <label>Duration (Days)</label>
                    <input id="leaveDaysInput" type="number" name="days" required readonly>
                </div>
                <div class="p-group">
                    <label>Start Date</label>
                    <input id="leaveStartDate" type="date" name="start_date" required>
                </div>
                <div class="p-group">
                    <label>End Date</label>
                    <input id="leaveEndDate" type="date" name="end_date" required>
                </div>
                <div class="p-group full">
                    <label>Reason</label>
                    <textarea name="reason" rows="2" placeholder="Briefly explain the purpose of your leave..." required></textarea>
                </div>
            </div>
            <div class="form-actions">
                <button id="leaveFormCancelBtn" type="button" onclick="toggleLeaveForm()" class="btn-secondary">Cancel</button>
                <button type="submit" name="apply_leave" class="btn-primary">Send Request</button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <?php if($user_role == 'employee'): ?>
    <div class="leave-stats-grid">
        <div class="leave-stat-card"><span class="leave-stat-label">Leave Balance</span><div class="leave-stat-value"><?= $leaveBalance ?> Days</div></div>
        <div class="leave-stat-card"><span class="leave-stat-label">Approved</span><div class="leave-stat-value"><?= $approvedCount ?></div></div>
        <div class="leave-stat-card"><span class="leave-stat-label">Pending</span><div class="leave-stat-value"><?= $pendingCount ?></div></div>
        <div class="leave-stat-card"><span class="leave-stat-label">Rejected</span><div class="leave-stat-value"><?= $rejectedCount ?></div></div>
    </div>
    <?php endif; ?>

    <!-- PREMIUM STREAM LIST -->
    <div class="modern-stream">
        <div class="stream-header-info">
            <span>All Requests</span>
            <span>Pending First</span>
        </div>

        <?php while($row = mysqli_fetch_assoc($result)): 
            $status = (string) ($row['status'] ?? 'Pending');
            $statusUpper = strtoupper($status);
            $statusIcon = "fa-clock";
            $statusThemeClass = 'leave-theme-pending';
            if($statusUpper === 'APPROVED') { $statusThemeClass = 'leave-theme-approved'; $statusIcon = "fa-check-double"; }
            elseif($statusUpper === 'REJECTED') { $statusThemeClass = 'leave-theme-rejected'; $statusIcon = "fa-times-circle"; }
        ?>
        <div class="premium-row <?= $statusThemeClass ?>">
            <div class="p-marker"></div>
            
            <div class="p-user-section">
                <div class="p-avatar">
                    <i class="fas <?= $statusIcon ?>"></i>
                </div>
                <div class="p-user-info">
                    <span class="p-name"><?= ($user_role == 'admin') ? htmlspecialchars((string) ($row['emp_name'] ?? ''), ENT_QUOTES, 'UTF-8') : "My Application"; ?></span>
                    <span class="p-type"><?= htmlspecialchars($row['leave_type'], ENT_QUOTES, 'UTF-8') ?> Category</span>
                </div>
            </div>

            <div class="p-main-section">
                <p class="p-reason"><?= htmlspecialchars($row['reason']); ?></p>
                <div class="p-meta">
                    <span><i class="far fa-calendar-alt"></i> <?= date('M d', strtotime($row['start_date'])) ?> — <?= date('M d, Y', strtotime($row['end_date'])) ?></span>
                    <span><i class="fas fa-hourglass-half"></i> Total: <?= (int) $row['days_requested'] ?> Days</span>
                </div>
            </div>

            <div class="p-action-section">
                <?php if($user_role == 'admin' && $statusUpper === 'PENDING'): ?>
                    <div class="p-btn-group">
                        <form action="../backend/leave_process.php" class="u-inline-11a0635f" method="POST">
                            <?php csrf_input(); ?>
                            <input type="hidden" name="leave_id" value="<?= (int) $row['leave_id'] ?>">
                            <button type="submit" name="decision" value="Approved" class="p-btn approve">APPROVE</button>
                            <button type="submit" name="decision" value="Rejected" class="p-btn reject">REJECT</button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="p-status-badge">
                        <?= htmlspecialchars($statusUpper, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <?php if($user_role == 'employee'): ?>
    <div class="leave-history-table">
        <h3><i class="fas fa-table"></i> Leave History Table</h3>
        <table>
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Days</th>
                    <th>Status</th>
                    <th>Applied On</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $tableStmt = $conn->prepare("SELECT leave_type, start_date, end_date, days_requested, status, applied_date FROM leave_requests WHERE emp_id = ? ORDER BY applied_date DESC");
                $tableStmt->bind_param("i", $emp_id);
                $tableStmt->execute();
                $tableRows = $tableStmt->get_result();
                while ($t = $tableRows->fetch_assoc()):
                ?>
                <tr>
                    <td><?= htmlspecialchars((string) $t['leave_type'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $t['start_date'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $t['end_date'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int) ($t['days_requested'] ?? 0) ?></td>
                    <td><?= htmlspecialchars((string) $t['status'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= !empty($t['applied_date']) ? date('d M Y', strtotime((string) $t['applied_date'])) : '--' ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<script>
(function () {
    const formPanel = document.getElementById('leaveFormSection');
    const toggleBtn = document.getElementById('leaveFormToggleBtn');
    const cancelBtn = document.getElementById('leaveFormCancelBtn');
    const startInput = document.getElementById('leaveStartDate');
    const endInput = document.getElementById('leaveEndDate');
    const daysInput = document.getElementById('leaveDaysInput');

    if (!formPanel || !toggleBtn || !startInput || !endInput || !daysInput) {
        return;
    }

    function setToggleState(isOpen) {
        formPanel.classList.toggle('is-open', isOpen);
        formPanel.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
        toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        if (isOpen) {
            formPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    window.toggleLeaveForm = function toggleLeaveForm() {
        const isOpen = formPanel.classList.contains('is-open');
        setToggleState(!isOpen);
    };

    function calculateLeaveDays() {
        const startVal = startInput.value;
        const endVal = endInput.value;

        if (!startVal || !endVal) {
            daysInput.value = '';
            endInput.setCustomValidity('');
            return;
        }

        const startDate = new Date(startVal + 'T00:00:00');
        const endDate = new Date(endVal + 'T00:00:00');
        const diffMs = endDate.getTime() - startDate.getTime();
        const dayCount = Math.floor(diffMs / 86400000) + 1;

        if (dayCount <= 0) {
            daysInput.value = '';
            endInput.setCustomValidity('End date must be on or after start date.');
            return;
        }

        endInput.setCustomValidity('');
        daysInput.value = String(dayCount);
    }

    startInput.addEventListener('change', function () {
        endInput.min = startInput.value || '';
        calculateLeaveDays();
    });
    endInput.addEventListener('change', calculateLeaveDays);

    // Press feedback for smoother button click feel.
    toggleBtn.addEventListener('mousedown', function () { toggleBtn.classList.add('is-pressed'); });
    toggleBtn.addEventListener('mouseup', function () { toggleBtn.classList.remove('is-pressed'); });
    toggleBtn.addEventListener('mouseleave', function () { toggleBtn.classList.remove('is-pressed'); });

    if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
            toggleBtn.classList.remove('is-pressed');
        });
    }
})();
</script>

<?php include "footer.php"; ?>
