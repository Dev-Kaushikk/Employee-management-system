<?php
include "db.php";
$redirect = "../frontend/manage-attendance.php";
$isAjax = isset($_POST['ajax']) && $_POST['ajax'] === '1';

require_role_or_die('admin');
require_post_or_redirect($redirect);

// CSRF validation with AJAX support
$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    if ($isAjax) {
        header('Content-Type: application/json');
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid request token']);
        exit;
    }
    http_response_code(403);
    exit('Invalid request token. Please refresh and try again.');
}

$emp_id = (int) ($_POST['emp_id'] ?? 0);
$status = trim($_POST['status'] ?? '');
$allowedStatuses = ['Present', 'Absent', 'Leave'];

if ($emp_id <= 0 || !in_array($status, $allowedStatuses, true)) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid input']);
        exit;
    }
    header("Location: {$redirect}?error=invalid_input");
    exit;
}

$today = date('Y-m-d');
$now = date('H:i:s');

$checkStmt = $conn->prepare("SELECT attendance_id FROM attendance WHERE emp_id = ? AND attendance_date = ? ORDER BY attendance_id DESC LIMIT 1");
$checkStmt->bind_param("is", $emp_id, $today);
$checkStmt->execute();
$checkRow = $checkStmt->get_result()->fetch_assoc();

if ($checkRow) {
    $attendanceId = (int) $checkRow['attendance_id'];
    $stmt = $conn->prepare("UPDATE attendance SET status = ?, check_in = ? WHERE attendance_id = ?");
    $stmt->bind_param("ssi", $status, $now, $attendanceId);
} else {
    $stmt = $conn->prepare("INSERT INTO attendance (emp_id, attendance_date, status, check_in) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $emp_id, $today, $status, $now);
}

if ($stmt->execute()) {
    logActivity($conn, $_SESSION['user'], "Marked EMP#$emp_id as $status", "attendance");
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Attendance updated']);
        exit;
    }
    header("Location: {$redirect}?success=1");
    exit;
}

if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Failed to update attendance']);
    exit;
}
header("Location: {$redirect}?error=save_failed");
exit;