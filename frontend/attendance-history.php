<?php
include "layout.php";
include "../backend/db.php";

if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$selectedMonth = trim($_GET['month'] ?? "");
$selectedDate = trim($_GET['date'] ?? "");
$isMonthSelected = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $selectedMonth) === 1;
$isDateSelected = preg_match('/^\d{4}-(0[1-9]|1[0-2])-([0-2][0-9]|3[0-1])$/', $selectedDate) === 1;

$monthsQuery = $conn->query("
    SELECT
        DATE_FORMAT(attendance_date, '%M %Y') AS month_name,
        DATE_FORMAT(attendance_date, '%Y-%m') AS month_val,
        COUNT(*) AS total_logs
    FROM attendance
    GROUP BY month_val
    ORDER BY attendance_date DESC
");

// Get days in selected month
$daysInMonth = [];
$monthStats = [];
if ($isMonthSelected) {
    $year = (int) substr($selectedMonth, 0, 4);
    $month = (int) substr($selectedMonth, 5, 2);
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
    
    // Get stats for each day in the month
    $statsQuery = $conn->prepare("
        SELECT
            DATE_FORMAT(attendance_date, '%Y-%m-%d') AS date_val,
            SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS present_count,
            SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) AS absent_count,
            SUM(CASE WHEN status = 'Leave' THEN 1 ELSE 0 END) AS leave_count
        FROM attendance
        WHERE DATE_FORMAT(attendance_date, '%Y-%m') = ?
        GROUP BY date_val
    ");
    $statsQuery->bind_param("s", $selectedMonth);
    $statsQuery->execute();
    $statsResult = $statsQuery->get_result();
    while ($stat = $statsResult->fetch_assoc()) {
        $monthStats[$stat['date_val']] = $stat;
    }
}

// Get selected date stats
$dateStats = ['present_count' => 0, 'absent_count' => 0, 'leave_count' => 0];
if ($isDateSelected) {
    $dateStatsQuery = $conn->prepare("
        SELECT
            SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS present_count,
            SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) AS absent_count,
            SUM(CASE WHEN status = 'Leave' THEN 1 ELSE 0 END) AS leave_count
        FROM attendance
        WHERE attendance_date = ?
    ");
    $dateStatsQuery->bind_param("s", $selectedDate);
    $dateStatsQuery->execute();
    $dateStatsRow = $dateStatsQuery->get_result()->fetch_assoc();
    if ($dateStatsRow) {
        $dateStats = $dateStatsRow;
    }
}
?>

<div class="page-container holiday-page-wrap salary-container salary-history-wrap">
    <div class="activity-hero-full u-inline-2b13a8d8">
        <div class="hero-left hero-left-activity u-inline-bf7c4907">
            <div class="hero-text">
                <h1 class="u-inline-b71d2496"><i class="fas fa-history"></i> Attendance History</h1>
                <p class="u-inline-f5ea0b80"><?php 
                    if ($isDateSelected) {
                        echo 'Attendance records for ' . date('d M, Y', strtotime($selectedDate));
                    } elseif ($isMonthSelected) {
                        echo 'Select a date to view records';
                    } else {
                        echo 'View past attendance records by month';
                    }
                ?></p>
            </div>
        </div>
        <?php if ($isDateSelected): ?>
            <a href="attendance-history.php?month=<?= urlencode($selectedMonth) ?>" class="action-btn-premium u-inline-4028425d">
                <i class="fas fa-arrow-left"></i> Back to Calendar
            </a>
        <?php elseif ($isMonthSelected): ?>
            <a href="attendance-history.php" class="action-btn-premium u-inline-4028425d">
                <i class="fas fa-arrow-left"></i> Back to Months
            </a>
        <?php endif; ?>
    </div>

    <?php if (!$isMonthSelected): ?>
        <!-- Month Selection View -->
        <div class="u-inline-834f9c1c salary-cycle-grid">
            <?php while ($m = $monthsQuery->fetch_assoc()): ?>
                <a href="attendance-history.php?month=<?= urlencode((string) $m['month_val']) ?>" class="u-inline-8354e9b3">
                    <div class="folder-card u-inline-d7cc3fd3 salary-cycle-card">
                        <div class="u-inline-b1e994b6"><i class="fas fa-folder-closed"></i></div>
                        <div class="u-inline-107dad9b"><?= htmlspecialchars((string) $m['month_name'], ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="u-inline-6c5ef328"><?= (int) $m['total_logs'] ?> Records Stored</div>
                        <div class="u-inline-98e04e97">
                            <span class="u-inline-37428813">View Calendar</span>
                            <span class="u-inline-6fa5882c"><i class="fas fa-arrow-right"></i></span>
                        </div>
                    </div>
                </a>
            <?php endwhile; ?>
        </div>

    <?php elseif ($isMonthSelected && !$isDateSelected): ?>
        <!-- Compact Calendar View -->
        <div class="attendance-cal-shell">
            <div class="attendance-cal-head">
                <h3><?= date('F Y', strtotime($selectedMonth . '-01')) ?></h3>
                <span><?= count($monthStats) ?> day(s) with records</span>
            </div>

            <div class="attendance-cal-grid attendance-cal-week-header">
                <div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div><div>Sun</div>
            </div>

            <div class="attendance-cal-grid attendance-cal-days">
                <?php
                $firstDay = new DateTime($selectedMonth . '-01');
                $startWeekday = (int) $firstDay->format('N');
                $today = new DateTime('today');

                for ($blank = 1; $blank < $startWeekday; $blank++) {
                    echo '<div class="attendance-day-cell muted"></div>';
                }

                for ($day = 1; $day <= $daysInMonth; $day++) {
                    $dateStr = sprintf('%s-%02d', $selectedMonth, $day);
                    $hasData = isset($monthStats[$dateStr]);
                    $stats = $monthStats[$dateStr] ?? ['present_count' => 0, 'absent_count' => 0, 'leave_count' => 0];

                    $cellDate = DateTime::createFromFormat('Y-m-d', $dateStr);
                    $isTodayCell = $cellDate && $cellDate->format('Y-m-d') === $today->format('Y-m-d');
                    $isWeekendCell = $cellDate && (int) $cellDate->format('N') >= 6;

                    $classes = 'attendance-day-cell';
                    if ($hasData) {
                        $classes .= ' has-data';
                    }
                    if ($isWeekendCell) {
                        $classes .= ' is-weekend';
                    }
                    if ($isTodayCell) {
                        $classes .= ' is-today';
                    }

                    if ($hasData) {
                        echo '<a href="attendance-history.php?month=' . urlencode($selectedMonth) . '&date=' . urlencode($dateStr) . '" class="' . $classes . '">';
                    } else {
                        echo '<div class="' . $classes . '">';
                    }

                    echo '<div class="attendance-day-number">' . $day . '</div>';

                    if ($hasData) {
                        echo '<div class="attendance-day-dots">';
                        if ((int) $stats['present_count'] > 0) {
                            echo '<span class="dot dot-present" title="Present"></span>';
                        }
                        if ((int) $stats['absent_count'] > 0) {
                            echo '<span class="dot dot-absent" title="Absent"></span>';
                        }
                        if ((int) $stats['leave_count'] > 0) {
                            echo '<span class="dot dot-leave" title="Leave"></span>';
                        }
                        echo '</div>';
                        echo '<div class="attendance-day-total">' . ((int) $stats['present_count'] + (int) $stats['absent_count'] + (int) $stats['leave_count']) . ' entries</div>';
                    }

                    if ($hasData) {
                        echo '</a>';
                    } else {
                        echo '</div>';
                    }
                }
                ?>
            </div>
        </div>

    <?php else: ?>
        <!-- Date Records View -->
        <div class="date-stats-container">
            <div class="stat-card-row">
                <div class="stat-card present-card">
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-info">
                        <div class="stat-value"><?= (int) $dateStats['present_count'] ?></div>
                        <div class="stat-name">Present</div>
                    </div>
                </div>
                <div class="stat-card absent-card">
                    <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
                    <div class="stat-info">
                        <div class="stat-value"><?= (int) $dateStats['absent_count'] ?></div>
                        <div class="stat-name">Absent</div>
                    </div>
                </div>
                <div class="stat-card leave-card">
                    <div class="stat-icon"><i class="fas fa-calendar-times"></i></div>
                    <div class="stat-info">
                        <div class="stat-value"><?= (int) $dateStats['leave_count'] ?></div>
                        <div class="stat-name">On Leave</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-wrapper-premium u-inline-90d97246">
            <table class="u-inline-91f0dac5">
                <thead class="u-inline-e63c4d9b">
                    <tr>
                        <th class="u-inline-dbd935be">Employee</th>
                        <th class="u-inline-dbd935be">Check-in</th>
                        <th class="u-inline-dbd935be">Check-out</th>
                        <th class="u-inline-946effb1">Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $listStmt = $conn->prepare("
                    SELECT a.*, e.emp_name
                    FROM attendance a
                    JOIN employee e ON a.emp_id = e.emp_id
                    WHERE a.attendance_date = ?
                    ORDER BY e.emp_name ASC
                ");
                $listStmt->bind_param("s", $selectedDate);
                $listStmt->execute();
                $list = $listStmt->get_result();

                if ($list->num_rows === 0) {
                    echo '<tr><td colspan="4" class="u-inline-no-data">No records for this date</td></tr>';
                }

                while ($row = $list->fetch_assoc()):
                    $status = strtoupper((string) ($row['status'] ?? ''));
                    $statusClass = 'status-chip-leave';
                    if ($status === 'PRESENT') {
                        $statusClass = 'status-chip-present';
                    } elseif ($status === 'ABSENT') {
                        $statusClass = 'status-chip-absent';
                    }
                ?>
                    <tr class="u-inline-bd4d1d67">
                        <td class="u-inline-59dfeef0"><div class="u-inline-65807fd6"><?= htmlspecialchars((string) $row['emp_name'], ENT_QUOTES, 'UTF-8') ?></div></td>
                        <td class="u-inline-4176aecb"><?= $row['check_in'] ?? '-' ?></td>
                        <td class="u-inline-4176aecb"><?= $row['check_out'] ?? '-' ?></td>
                        <td class="u-inline-4159b68d">
                            <span class="status-chip <?= $statusClass ?>">
                                <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<style>
/* Compact calendar month view */
.attendance-cal-shell {
    background: var(--ledger-card);
    border: 1px solid var(--ledger-border);
    border-radius: 10px;
    padding: 16px;
    margin: 18px 0;
    box-shadow: 0 1px 6px rgba(0, 0, 0, 0.07);
}

.attendance-cal-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.attendance-cal-head h3 {
    margin: 0;
    font-size: 20px;
    color: var(--ledger-text);
}

.attendance-cal-head span {
    font-size: 12px;
    color: var(--ledger-muted);
}

.attendance-cal-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 6px;
}

.attendance-cal-week-header div {
    text-align: center;
    font-size: 11px;
    font-weight: 600;
    color: var(--ledger-muted);
    padding: 4px 0 6px;
}

.attendance-day-cell {
    min-height: 74px;
    border-radius: 8px;
    border: 1px solid var(--ledger-border);
    background: var(--ledger-card-alt);
    padding: 7px;
    text-decoration: none;
    color: inherit;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: border-color 0.15s ease, transform 0.15s ease, background 0.15s ease;
}

.attendance-day-cell.muted {
    background: transparent;
    border-color: transparent;
}

.attendance-day-cell.is-weekend:not(.muted) {
    background: color-mix(in srgb, var(--ledger-card-alt) 92%, #ffffff 8%);
}

.attendance-day-cell.has-data {
    border-color: color-mix(in srgb, var(--ledger-accent) 38%, var(--ledger-border));
    background: color-mix(in srgb, var(--ledger-card-alt) 86%, #e8f0ff 14%);
    cursor: pointer;
}

.attendance-day-cell.has-data:hover {
    border-color: color-mix(in srgb, var(--ledger-accent) 52%, var(--ledger-border));
    transform: translateY(-1px);
    background: color-mix(in srgb, var(--ledger-card-alt) 74%, #dce8ff 26%);
}

.attendance-day-cell.is-today:not(.muted) {
    border-color: var(--ledger-warning);
    background: color-mix(in srgb, var(--ledger-warning) 16%, var(--ledger-card) 84%);
}

.attendance-day-number {
    font-size: 13px;
    font-weight: 700;
    color: var(--ledger-text);
}

.attendance-day-dots {
    display: flex;
    align-items: center;
    gap: 4px;
}

.dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    display: inline-block;
}

.dot-present { background: #10b981; }
.dot-absent { background: #ef4444; }
.dot-leave { background: #f59e0b; }

.attendance-day-total {
    font-size: 10px;
    color: var(--ledger-muted);
    line-height: 1.1;
}

@media (max-width: 900px) {
    .attendance-day-cell {
        min-height: 66px;
        padding: 6px;
    }

    .attendance-day-total {
        display: none;
    }
}

@media (max-width: 640px) {
    .attendance-cal-shell {
        padding: 12px;
    }

    .attendance-cal-head {
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
    }

    .attendance-cal-head h3 {
        font-size: 18px;
    }

    .attendance-cal-grid {
        gap: 4px;
    }

    .attendance-day-cell {
        min-height: 54px;
        padding: 5px;
    }

    .attendance-day-number {
        font-size: 12px;
    }

    .attendance-cal-week-header div {
        font-size: 10px;
    }
}

/* Date Stats Container (for detail view) */
.date-stats-container {
    margin: 24px 0 32px 0;
    padding: 0;
}

.stat-card-row {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 32px;
}

.stat-card {
    background: var(--ledger-card);
    border: 1px solid var(--ledger-border);
    border-radius: 12px;
    padding: 24px;
    display: flex;
    align-items: center;
    gap: 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    border-left: 4px solid transparent;
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 16px rgba(0, 0, 0, 0.12);
}

.stat-card.present-card {
    border-left-color: #10b981;
}

.stat-card.present-card .stat-icon {
    background: rgba(16, 185, 129, 0.1);
    color: #10b981;
}

.stat-card.absent-card {
    border-left-color: #ef4444;
}

.stat-card.absent-card .stat-icon {
    background: rgba(239, 68, 68, 0.1);
    color: #ef4444;
}

.stat-card.leave-card {
    border-left-color: #f59e0b;
}

.stat-card.leave-card .stat-icon {
    background: rgba(245, 158, 11, 0.1);
    color: #f59e0b;
}

.stat-icon {
    width: 56px;
    height: 56px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    flex-shrink: 0;
}

.stat-info {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.stat-value {
    font-size: 32px;
    font-weight: 700;
    color: var(--ledger-text);
    line-height: 1;
}

.stat-name {
    font-size: 14px;
    color: var(--ledger-muted);
    font-weight: 500;
}

.u-inline-no-data {
    text-align: center;
    padding: 48px !important;
    color: var(--ledger-muted);
    font-style: italic;
}

[data-theme="dark"] .attendance-cal-shell,
[data-theme="dark"] .stat-card {
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.22);
}

[data-theme="dark"] .attendance-day-cell.muted {
    background: transparent;
    border-color: transparent;
}

@media (max-width: 1024px) {
    .stat-card-row {
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
    }
}

@media (max-width: 768px) {
    .stat-card-row {
        grid-template-columns: 1fr;
    }

    .stat-card {
        padding: 16px;
        gap: 16px;
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        font-size: 20px;
    }

    .stat-value {
        font-size: 24px;
    }

    .stat-name {
        font-size: 12px;
    }
}
</style>

<?php include "footer.php"; ?>
