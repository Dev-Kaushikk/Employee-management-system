<?php
include "db.php";
require_role_or_die('admin');
require_post_or_redirect("../frontend/manage-attendance.php");
verify_csrf_or_die();

$status = trim($_POST['bulk_status'] ?? '');
$allowedStatuses = ['Present', 'Absent', 'Leave'];
if (!in_array($status, $allowedStatuses, true)) {
    header("Location: ../frontend/manage-attendance.php?error=invalid_status");
    exit;
}

$dept_id = $_POST['dept_id'] ?? "";
$today = date('Y-m-d');
$now = date('H:i:s');

$sql = "SELECT emp_id FROM employee";
if ($dept_id != "") { $sql .= " WHERE dept_id = " . intval($dept_id); }
$employees = $conn->query($sql);

while ($emp = $employees->fetch_assoc()) {
    $id = $emp['emp_id'];
    $checkStmt = $conn->prepare("SELECT attendance_id FROM attendance WHERE emp_id = ? AND attendance_date = ? ORDER BY attendance_id DESC LIMIT 1");
    $checkStmt->bind_param("is", $id, $today);
    $checkStmt->execute();
    $checkRow = $checkStmt->get_result()->fetch_assoc();

    if ($checkRow) {
        $attendanceId = (int) $checkRow['attendance_id'];
        $updateStmt = $conn->prepare("UPDATE attendance SET status = ?, check_in = ? WHERE attendance_id = ?");
        $updateStmt->bind_param("ssi", $status, $now, $attendanceId);
        $updateStmt->execute();
    } else {
        $insertStmt = $conn->prepare("INSERT INTO attendance (emp_id, attendance_date, status, check_in) VALUES (?, ?, ?, ?)");
        $insertStmt->bind_param("isss", $id, $today, $status, $now);
        $insertStmt->execute();
    }
}

logActivity($conn, $_SESSION['user'], "Bulk marked attendance as $status", "attendance");
header("Location: ../frontend/manage-attendance.php?bulk=success");
exit;