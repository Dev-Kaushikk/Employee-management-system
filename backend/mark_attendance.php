<?php
include "db.php";

require_role_or_die('employee');
require_post_or_redirect("../frontend/employee-dashboard.php");
verify_csrf_or_die();

$emp_id = (int) ($_SESSION['emp_id'] ?? 0);
$action = trim($_POST['action'] ?? '');
$today = date('Y-m-d');
$now = date('H:i:s');

if ($emp_id <= 0 || !in_array($action, ['check_in', 'check_out'], true)) {
    header("Location: ../frontend/employee-dashboard.php?attendance=invalid_request");
    exit;
}

$fetchStmt = $conn->prepare("SELECT attendance_id, check_in, check_out FROM attendance WHERE emp_id = ? AND attendance_date = ? ORDER BY attendance_id DESC LIMIT 1");
$fetchStmt->bind_param("is", $emp_id, $today);
$fetchStmt->execute();
$existing = $fetchStmt->get_result()->fetch_assoc();

if ($action === 'check_in') {
    if ($existing && !empty($existing['check_in'])) {
        header("Location: ../frontend/employee-dashboard.php?attendance=already_checked_in");
        exit;
    }

    if ($existing) {
        $updateStmt = $conn->prepare("UPDATE attendance SET status='Present', check_in=? WHERE attendance_id=?");
        $updateStmt->bind_param("si", $now, $existing['attendance_id']);
        $updateStmt->execute();
    } else {
        $insertStmt = $conn->prepare("INSERT INTO attendance (emp_id, attendance_date, status, check_in) VALUES (?, ?, 'Present', ?)");
        $insertStmt->bind_param("iss", $emp_id, $today, $now);
        $insertStmt->execute();
    }

    logActivity($conn, $_SESSION['user'], "Punched In", "attendance");
    header("Location: ../frontend/employee-dashboard.php?attendance=checked_in");
    exit;
}

if (!$existing || empty($existing['check_in'])) {
    header("Location: ../frontend/employee-dashboard.php?attendance=check_in_first");
    exit;
}

if (!empty($existing['check_out'])) {
    header("Location: ../frontend/employee-dashboard.php?attendance=already_checked_out");
    exit;
}

$checkoutStmt = $conn->prepare("UPDATE attendance SET status='Present', check_out=? WHERE attendance_id=?");
$checkoutStmt->bind_param("si", $now, $existing['attendance_id']);
$checkoutStmt->execute();

logActivity($conn, $_SESSION['user'], "Punched Out", "attendance");
header("Location: ../frontend/employee-dashboard.php?attendance=checked_out");
exit;
