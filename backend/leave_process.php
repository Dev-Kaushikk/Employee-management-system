<?php
include "db.php";

if (!isset($_SESSION['user'])) {
    http_response_code(403);
    exit("Unauthorized");
}

if (isset($_POST['apply_leave'])) {
    verify_csrf_or_die();

    if (($_SESSION['role'] ?? '') !== 'employee') {
        http_response_code(403);
        exit('Employees only');
    }

    $emp_id = $_SESSION['emp_id'];
    $type = trim($_POST['leave_type'] ?? '');
    $days = intval($_POST['days'] ?? 0);
    $start = trim($_POST['start_date'] ?? '');
    $end = trim($_POST['end_date'] ?? '');
    $reason = trim($_POST['reason'] ?? '');

    $validTypes = ['Sick', 'Casual', 'Paid', 'Annual'];
    if (!in_array($type, $validTypes, true) || $days <= 0 || $start === '' || $end === '' || $reason === '') {
        header("Location: ../frontend/leave-management.php?error=invalid_input");
        exit;
    }

    $startDate = DateTime::createFromFormat('Y-m-d', $start);
    $endDate = DateTime::createFromFormat('Y-m-d', $end);
    if (!$startDate || !$endDate || $startDate->format('Y-m-d') !== $start || $endDate->format('Y-m-d') !== $end) {
        header("Location: ../frontend/leave-management.php?error=invalid_dates");
        exit;
    }

    if ($endDate < $startDate) {
        header("Location: ../frontend/leave-management.php?error=date_order");
        exit;
    }

    $calculatedDays = (int) $startDate->diff($endDate)->days + 1;
    if ($calculatedDays <= 0 || $calculatedDays > 365 || $days !== $calculatedDays) {
        header("Location: ../frontend/leave-management.php?error=invalid_duration");
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO leave_requests (emp_id, leave_type, start_date, end_date, days_requested, reason, status) VALUES (?, ?, ?, ?, ?, ?, 'Pending')");
    $stmt->bind_param("isssis", $emp_id, $type, $start, $end, $calculatedDays, $reason);

    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user'], "Requested $type Leave", "leave_requests");
        header("Location: ../frontend/leave-management.php?success=1");
        exit;
    }

    header("Location: ../frontend/leave-management.php?error=save_failed");
    exit;
}

if (isset($_POST['leave_id']) && isset($_POST['decision'])) {
    require_role_or_die('admin');
    verify_csrf_or_die();

    $leave_id = intval($_POST['leave_id']);
    $action = trim($_POST['decision']);
    $validActions = ['Approved', 'Rejected'];

    if ($leave_id <= 0 || !in_array($action, $validActions, true)) {
        header("Location: ../frontend/leave-management.php?error=invalid_action");
        exit;
    }

    $stmt = $conn->prepare("UPDATE leave_requests SET status = ? WHERE leave_id = ?");
    $stmt->bind_param("si", $action, $leave_id);

    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user'], "$action Leave Request ID: $leave_id", "leave_requests");
        header("Location: ../frontend/leave-management.php?updated=1");
        exit;
    }
}

header("Location: ../frontend/leave-management.php");
exit;
