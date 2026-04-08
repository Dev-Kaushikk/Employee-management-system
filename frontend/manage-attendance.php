<?php
include "layout.php";
include "../backend/db.php";

if ($_SESSION['role'] !== 'admin') { header("Location: dashboard.php"); exit; }

$today = date('Y-m-d');

// --- 1. LEAVE INTEGRATION ---
$conn->query("INSERT IGNORE INTO attendance (emp_id, attendance_date, status) 
              SELECT emp_id, '$today', 'Leave' FROM leave_requests 
              WHERE status='Approved' AND '$today' BETWEEN start_date AND end_date");

// --- 2. STATS ---
$total_emp = $conn->query("SELECT COUNT(*) as total FROM employee")->fetch_assoc()['total'];
$present = $conn->query("SELECT COUNT(DISTINCT emp_id) as total FROM attendance WHERE attendance_date='$today' AND status='Present'")->fetch_assoc()['total'];
$absent = $conn->query("SELECT COUNT(DISTINCT emp_id) as total FROM attendance WHERE attendance_date='$today' AND status='Absent'")->fetch_assoc()['total'];
$on_leave = $conn->query("SELECT COUNT(DISTINCT emp_id) as total FROM attendance WHERE attendance_date='$today' AND status='Leave'")->fetch_assoc()['total'];
$today_label = date('D, d M Y');

$query = "SELECT e.emp_id, e.emp_name, d.dept_name, latest.status
          FROM employee e
          LEFT JOIN department d ON e.dept_id = d.dept_id
          LEFT JOIN (
              SELECT a.emp_id, a.status
              FROM attendance a
              INNER JOIN (
                  SELECT emp_id, MAX(attendance_id) AS max_attendance_id
                  FROM attendance
                  WHERE attendance_date = ?
                  GROUP BY emp_id
              ) x ON a.attendance_id = x.max_attendance_id
          ) latest ON e.emp_id = latest.emp_id
          ORDER BY e.emp_name ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $today);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="page-container holiday-page-wrap activity-wrapper attendance-wrapper">
    <?php csrf_input(); ?>
    <div class="activity-hero-full u-inline-22b41f0e">
        <div class="hero-left hero-left-activity u-inline-bf7c4907">
            <div class="hero-text-group">
                <h1 class="u-inline-be99a393"><i class="fas fa-user-check"></i> Manage Attendance</h1>
                <p class="u-inline-6deeb00d">Track daily attendance and update employee status in real time.</p>
            </div>
        </div>
        <div class="u-inline-d2f77295"><?= htmlspecialchars($today_label, ENT_QUOTES, 'UTF-8') ?></div>
    </div>

    <div class="activity-summary-grid">
        <div class="activity-summary-card">
            <span class="activity-summary-label">Strength</span>
            <span class="activity-summary-value"><?= (int) $total_emp ?></span>
        </div>
        <div class="activity-summary-card">
            <span class="activity-summary-label">Present</span>
            <span class="activity-summary-value"><?= (int) $present ?></span>
        </div>
        <div class="activity-summary-card">
            <span class="activity-summary-label">Absent</span>
            <span class="activity-summary-value"><?= (int) $absent ?></span>
        </div>
        <div class="activity-summary-card">
            <span class="activity-summary-label">On Leave</span>
            <span class="activity-summary-value"><?= (int) $on_leave ?></span>
        </div>
    </div>

    <div class="attendance-toolbar">
        <div class="attendance-search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" class="attendance-search-input" id="attendanceSearch" placeholder="Search by employee name or department...">
        </div>
        <button type="button" id="markAllPresentBtn" class="attendance-mark-all-btn">
            <i class="fas fa-bolt"></i> Mark All Present
        </button>
    </div>

    <div class="stream-container u-inline-95cfbdc7">
        <table>
            <thead><tr><th>Employee</th><th>Status</th><th class="is-action-col">Quick Action</th></tr></thead>
            <tbody id="attendanceTableBody">
                <?php while($row = mysqli_fetch_assoc($result)): 
                    $status = $row['status'] ?? 'Not Marked';
                    $statusUpper = strtoupper((string) $status);
                    $statusClass = 'status-chip-unmarked';
                    if ($statusUpper === 'PRESENT') {
                        $statusClass = 'status-chip-present';
                    } elseif ($statusUpper === 'ABSENT') {
                        $statusClass = 'status-chip-absent';
                    } elseif ($statusUpper === 'LEAVE') {
                        $statusClass = 'status-chip-leave';
                    }
                ?>
                <tr class="attendance-row" data-emp-id="<?= (int) $row['emp_id'] ?>">
                    <td>
                        <div class="emp-name"><?= htmlspecialchars($row['emp_name'], ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="emp-dept"><?= htmlspecialchars($row['dept_name'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?></div>
                    </td>
                    <td class="attendance-status-cell"><span class="status-chip <?= $statusClass ?>"><?= htmlspecialchars($statusUpper, ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td class="is-action-col">
                        <button type="button" class="attendance-mark-btn attendance-mark-btn-present" 
                                data-emp-id="<?= (int) $row['emp_id'] ?>" data-status="Present">
                            Present
                        </button>
                        <button type="button" class="attendance-mark-btn attendance-mark-btn-absent" 
                                data-emp-id="<?= (int) $row['emp_id'] ?>" data-status="Absent">
                            Absent
                        </button>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
const tableBody = document.getElementById('attendanceTableBody');
const csrfToken = document.querySelector('input[name="csrf_token"]')?.value || '';

function updateAttendanceUI(empId, newStatus) {
    const row = tableBody.querySelector(`tr[data-emp-id="${empId}"]`);
    if (!row) return;
    
    const statusUpper = newStatus.toUpperCase();
    const statusCell = row.querySelector('.attendance-status-cell .status-chip');
    if (statusCell) {
        statusCell.textContent = statusUpper;
        statusCell.className = 'status-chip ';
        if (statusUpper === 'PRESENT') statusCell.classList.add('status-chip-present');
        else if (statusUpper === 'ABSENT') statusCell.classList.add('status-chip-absent');
        else if (statusUpper === 'LEAVE') statusCell.classList.add('status-chip-leave');
    }
}

document.getElementById('attendanceSearch').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll('#attendanceTableBody tr');
    rows.forEach(row => { row.style.display = row.innerText.toLowerCase().includes(filter) ? '' : 'none'; });
});

document.querySelectorAll('.attendance-mark-btn').forEach(btn => {
    btn.addEventListener('click', async function(e) {
        e.preventDefault();
        const empId = this.dataset.empId;
        const status = this.dataset.status;
        
        const fd = new FormData();
        fd.append('emp_id', empId);
        fd.append('status', status);
        fd.append('csrf_token', csrfToken);
        fd.append('ajax', '1');
        
        try {
            const res = await fetch('../backend/admin_mark_attendance.php', { method: 'POST', body: fd });
            const text = await res.text();
            
            try {
                const data = JSON.parse(text);
                if (data.success) {
                    updateAttendanceUI(empId, status);
                } else {
                    console.error('Attendance update failed:', data.message);
                }
            } catch (parseErr) {
                console.error('Failed to parse JSON response:', text);
            }
        } catch (err) {
            console.error('Attendance update fetch error:', err);
        }
    });
});

document.getElementById('markAllPresentBtn').addEventListener('click', async function() {
    const empIds = Array.from(tableBody.querySelectorAll('tr')).map(row => row.dataset.empId).filter(id => id);
    
    for (const empId of empIds) {
        const fd = new FormData();
        fd.append('emp_id', empId);
        fd.append('status', 'Present');
        fd.append('csrf_token', csrfToken);
        fd.append('ajax', '1');
        try {
            const res = await fetch('../backend/admin_mark_attendance.php', { method: 'POST', body: fd });
            const text = await res.text();
            try {
                const data = JSON.parse(text);
                updateAttendanceUI(empId, 'Present');
            } catch (parseErr) {
                console.error('Failed to parse JSON for employee', empId, ':', text);
            }
        } catch (err) {
            console.error('Failed to mark employee', empId, 'present:', err);
        }
    }
});
</script>
<?php include "footer.php"; ?>
