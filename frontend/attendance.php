<?php
include "layout.php";
include "../backend/db.php";

$role = $_SESSION['role'] ?? '';
if ($role !== 'employee') {
	header("Location: dashboard.php");
	exit;
}

$emp_id = (int) ($_SESSION['emp_id'] ?? 0);
$today = date('Y-m-d');

$todayStmt = $conn->prepare("SELECT * FROM attendance WHERE emp_id = ? AND attendance_date = ? ORDER BY attendance_id DESC LIMIT 1");
$todayStmt->bind_param("is", $emp_id, $today);
$todayStmt->execute();
$todayAttendance = $todayStmt->get_result()->fetch_assoc();

$historyStmt = $conn->prepare(
	"SELECT e.emp_name, a.attendance_date, a.status, a.check_in, a.check_out
	 FROM attendance a
	 JOIN employee e ON a.emp_id = e.emp_id
	 WHERE a.emp_id = ?
	 ORDER BY a.attendance_date DESC, a.attendance_id DESC
	 LIMIT 120"
);
$historyStmt->bind_param("i", $emp_id);
$historyStmt->execute();
$historyResult = $historyStmt->get_result();

$selectedMonth = trim($_GET['month'] ?? date('Y-m'));
$monthDate = DateTime::createFromFormat('Y-m', $selectedMonth) ?: new DateTime(date('Y-m-01'));
$monthStart = $monthDate->format('Y-m-01');
$monthEnd = $monthDate->format('Y-m-t');

$summaryStmt = $conn->prepare(
	"SELECT status, COUNT(*) AS c
	 FROM attendance
	 WHERE emp_id = ? AND attendance_date BETWEEN ? AND ?
	 GROUP BY status"
);
$summaryStmt->bind_param("iss", $emp_id, $monthStart, $monthEnd);
$summaryStmt->execute();
$summaryResult = $summaryStmt->get_result();

$presentDays = 0;
$absentDays = 0;
$lateDays = 0;
while ($row = $summaryResult->fetch_assoc()) {
	$st = strtolower((string) ($row['status'] ?? ''));
	$count = (int) ($row['c'] ?? 0);
	if ($st === 'present') {
		$presentDays = $count;
	} elseif ($st === 'absent') {
		$absentDays = $count;
	} elseif ($st === 'late') {
		$lateDays = $count;
	}
}

$calendarStmt = $conn->prepare("SELECT attendance_date, status FROM attendance WHERE emp_id = ? AND attendance_date BETWEEN ? AND ?");
$calendarStmt->bind_param("iss", $emp_id, $monthStart, $monthEnd);
$calendarStmt->execute();
$calendarRows = $calendarStmt->get_result();
$calendarMap = [];
while ($c = $calendarRows->fetch_assoc()) {
	$calendarMap[(string) $c['attendance_date']] = strtolower((string) ($c['status'] ?? 'present'));
}

$monthLabel = $monthDate->format('F Y');
$monthValue = $monthDate->format('Y-m');
$firstWeekday = (int) date('N', strtotime($monthStart));
$daysInMonth = (int) date('t', strtotime($monthStart));
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&display=swap');

.attendance-shell { display:grid; gap:10px; }
.attendance-shell .activity-hero-full { margin-bottom: 8px !important; }
.attendance-grid { display:grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap:14px; }
.attendance-card { background:#fff; border:1px solid #d9e3f5; border-radius:14px; padding:14px; box-shadow:0 8px 20px rgba(15,43,108,.06); }
.attendance-label { font-size:.78rem; color:#5b6f95; text-transform:uppercase; letter-spacing:.5px; margin-bottom:4px; display:block; }
.attendance-value { font-size:1.2rem; font-weight:800; color:#163874; }
.attendance-actions { display:flex; gap:10px; flex-wrap:wrap; }
.attendance-actions form { margin:0; }
.attendance-layout { display:grid; grid-template-columns: 1.1fr .9fr; gap:16px; }
.calendar-shell { background:#fff; border:1px solid #d9e3f5; border-radius:14px; padding:14px; }
.calendar-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; }
.calendar-head input[type="month"] {
	font-family: 'Space Grotesk', 'Inter', sans-serif;
	font-weight: 600;
	letter-spacing: 0.4px;
	color: #1d396f;
}
.calendar-legend { display:flex; gap:8px; flex-wrap:wrap; margin: 10px 0 12px; }
.legend-chip { display:inline-flex; align-items:center; gap:6px; padding:4px 9px; border-radius:999px; font-size:.75rem; font-weight:700; }
.legend-dot { width:10px; height:10px; border-radius:50%; display:inline-block; }
.legend-chip.present { background:#e9f9ef; color:#1b6b33; }
.legend-chip.present .legend-dot { background:#1b6b33; }
.legend-chip.absent { background:#ffeef0; color:#8d1f33; }
.legend-chip.absent .legend-dot { background:#8d1f33; }
.legend-chip.leave { background:#fff8e8; color:#8a5a05; }
.legend-chip.leave .legend-dot { background:#8a5a05; }
.legend-chip.late { background:#eef5ff; color:#1e4e9e; }
.legend-chip.late .legend-dot { background:#1e4e9e; }
.calendar-grid { display:grid; grid-template-columns: repeat(7,minmax(0,1fr)); gap:6px; }
.calendar-cell, .calendar-day { text-align:center; padding:10px 4px; border-radius:10px; font-size:.82rem; }
.calendar-day { background:#f6f9ff; color:#2a416f; font-weight:700; }
.calendar-period-title {
	margin: 0 0 8px;
	text-align: center;
	padding: 9px 12px;
	border-radius: 10px;
	background: linear-gradient(135deg, #eef4ff, #e4edff);
	color: #1a3c76;
	font-family: 'Space Grotesk', 'Inter', sans-serif;
	font-size: 1.02rem;
	font-weight: 700;
	letter-spacing: 0.5px;
}
.calendar-cell { background:#fff; border:1px solid #e4ebfa; min-height:44px; }
.calendar-cell.present { background:#e9f9ef; border-color:#bfe9cc; color:#1b6b33; }
.calendar-cell.absent { background:#ffeef0; border-color:#ffd0d8; color:#8d1f33; }
.calendar-cell.leave { background:#fff8e8; border-color:#f8e0ab; color:#8a5a05; }
.calendar-cell.late { background:#eef5ff; border-color:#c8dcff; color:#1e4e9e; }
.calendar-cell.empty { background:transparent; border:0; }
.attendance-table { background:#fff; border:1px solid #d9e3f5; border-radius:14px; padding:0; overflow:hidden; }
.attendance-table h3 { margin:0; padding:12px 14px; border-bottom:1px solid #e8eefb; background:linear-gradient(180deg,#f8fbff,#f1f6ff); }
.attendance-table table { width:100%; border-collapse:collapse; }
.attendance-table th { padding:10px 12px; border-bottom:1px solid #edf2fb; text-align:left; font-size:.74rem; text-transform:uppercase; letter-spacing:.55px; color:#5d729a; background:#fbfdff; }
.attendance-table td { padding:11px 12px; border-bottom:1px solid #edf2fb; text-align:left; color:#2b3f65; font-size:.86rem; }
.attendance-table tbody tr:nth-child(even) { background:#fcfdff; }
.attendance-table tbody tr:hover { background:#f4f8ff; }
.status-pill { padding:4px 8px; border-radius:999px; font-size:.78rem; font-weight:700; display:inline-block; }
.status-pill.present { background:#e9f9ef; color:#1b6b33; }
.status-pill.absent { background:#ffeef0; color:#8d1f33; }
.status-pill.leave { background:#fff8e8; color:#8a5a05; }
.status-pill.late { background:#eef5ff; color:#1e4e9e; }
[data-theme="dark"] .attendance-card,
[data-theme="dark"] .calendar-shell,
[data-theme="dark"] .attendance-table { background: var(--ledger-card); border-color: var(--ledger-border); box-shadow: none; }
[data-theme="dark"] .attendance-label,
[data-theme="dark"] .attendance-table th,
[data-theme="dark"] .calendar-day { color: var(--ledger-muted); }
[data-theme="dark"] .attendance-value,
[data-theme="dark"] .attendance-table h3,
[data-theme="dark"] .attendance-table td,
[data-theme="dark"] .calendar-head h3,
[data-theme="dark"] .calendar-period-title { color: var(--ledger-text); }
[data-theme="dark"] .calendar-day { background: var(--ledger-card-alt); }
[data-theme="dark"] .calendar-cell { background: color-mix(in srgb, var(--ledger-card-alt) 88%, #0a1222 12%); border-color: var(--ledger-border); color: var(--ledger-text); }
[data-theme="dark"] .attendance-table h3,
[data-theme="dark"] .attendance-table th { background: var(--ledger-card-alt); border-color: var(--ledger-border); }
[data-theme="dark"] .attendance-table tbody tr:nth-child(even),
[data-theme="dark"] .attendance-table tbody tr:hover { background: color-mix(in srgb, var(--ledger-card-alt) 90%, #0a1222 10%); }
[data-theme="dark"] .calendar-period-title { background: color-mix(in srgb, var(--ledger-card-alt) 88%, #0a1222 12%); }
@media (max-width:1100px){ .attendance-grid { grid-template-columns: repeat(2,minmax(0,1fr)); } .attendance-layout { grid-template-columns:1fr; } }
@media (max-width:700px){ .attendance-grid { grid-template-columns: 1fr; } }
</style>

<div class="premium-wrapper attendance-shell">
	<div class="activity-hero-full">
		<div class="hero-left">
			<h1><i class="fas fa-clock"></i> Attendance</h1>
			<p>Check-in, check-out, summary, and monthly calendar.</p>
		</div>
	</div>

	<div class="attendance-grid">
		<div class="attendance-card">
			<span class="attendance-label">Present Days</span>
			<div class="attendance-value"><?= $presentDays ?></div>
		</div>
		<div class="attendance-card">
			<span class="attendance-label">Absent Days</span>
			<div class="attendance-value"><?= $absentDays ?></div>
		</div>
		<div class="attendance-card">
			<span class="attendance-label">Late Entries</span>
			<div class="attendance-value"><?= $lateDays ?></div>
		</div>
	</div>

	<div class="attendance-layout">
		<div class="calendar-shell">
			<div class="calendar-head">
				<h3>Monthly Calendar</h3>
				<form method="GET">
					<input type="month" name="month" value="<?= htmlspecialchars($monthValue, ENT_QUOTES, 'UTF-8') ?>" onchange="this.form.submit()">
				</form>
			</div>
			<div class="calendar-legend">
				<span class="legend-chip present"><span class="legend-dot"></span>Present</span>
				<span class="legend-chip absent"><span class="legend-dot"></span>Absent</span>
				<span class="legend-chip leave"><span class="legend-dot"></span>Leave</span>
				<span class="legend-chip late"><span class="legend-dot"></span>Late</span>
			</div>
			<div class="calendar-period-title"><?= htmlspecialchars($monthLabel, ENT_QUOTES, 'UTF-8') ?></div>
			<div class="calendar-grid">
				<div class="calendar-day">Mon</div><div class="calendar-day">Tue</div><div class="calendar-day">Wed</div><div class="calendar-day">Thu</div><div class="calendar-day">Fri</div><div class="calendar-day">Sat</div><div class="calendar-day">Sun</div>
				<?php for ($i = 1; $i < $firstWeekday; $i++): ?>
					<div class="calendar-cell empty"></div>
				<?php endfor; ?>
				<?php for ($d = 1; $d <= $daysInMonth; $d++): ?>
					<?php
					$dateStr = date('Y-m-', strtotime($monthStart)) . str_pad((string) $d, 2, '0', STR_PAD_LEFT);
					$st = $calendarMap[$dateStr] ?? '';
					?>
					<div class="calendar-cell <?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>"><?= $d ?></div>
				<?php endfor; ?>
			</div>
		</div>

		<div class="attendance-table">
			<h3>Attendance History</h3>
			<table>
				<thead>
					<tr>
						<th>Date</th>
						<th>Status</th>
						<th>Check-in</th>
						<th>Check-out</th>
					</tr>
				</thead>
				<tbody>
					<?php while ($row = $historyResult->fetch_assoc()): ?>
						<?php $status = strtolower((string) ($row['status'] ?? 'present')); ?>
						<tr>
							<td><?= htmlspecialchars((string) $row['attendance_date'], ENT_QUOTES, 'UTF-8') ?></td>
							<td><span class="status-pill <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(strtoupper($status), ENT_QUOTES, 'UTF-8') ?></span></td>
							<td><?= !empty($row['check_in']) ? htmlspecialchars((string) $row['check_in'], ENT_QUOTES, 'UTF-8') : '--' ?></td>
							<td><?= !empty($row['check_out']) ? htmlspecialchars((string) $row['check_out'], ENT_QUOTES, 'UTF-8') : '--' ?></td>
						</tr>
					<?php endwhile; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>

<?php include "footer.php"; ?>