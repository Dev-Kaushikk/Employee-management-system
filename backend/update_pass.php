<?php
include "db.php";

require_post_or_redirect("../frontend/change-password.php");

$returnTo = trim((string) ($_POST['return_to'] ?? 'change-password.php'));
$allowedReturnPages = ['change-password.php', 'settings.php'];
if (!in_array($returnTo, $allowedReturnPages, true)) {
    $returnTo = 'change-password.php';
}
$redirectBase = "../frontend/" . $returnTo;

if (!isset($_SESSION['user']) || !isset($_SESSION['role'])) {
    header("Location: ../frontend/login.php");
    exit;
}

verify_csrf_or_die();

$current_pass = trim($_POST['current_pass'] ?? '');
$new_pass = trim($_POST['new_pass'] ?? '');
$confirm_pass = trim($_POST['confirm_pass'] ?? '');

if ($current_pass === '' || $new_pass === '' || $confirm_pass === '') {
    header("Location: {$redirectBase}?error=missing_fields");
    exit;
}

if (strlen($new_pass) < 8) {
    header("Location: {$redirectBase}?error=weak_password");
    exit;
}

if ($new_pass !== $confirm_pass) {
    header("Location: {$redirectBase}?error=mismatch");
    exit;
}

$hashed = password_hash($new_pass, PASSWORD_DEFAULT);
$role = $_SESSION['role'];

if (!in_array($role, ['admin', 'employee'], true)) {
    header("Location: ../frontend/login.php");
    exit;
}

if ($role === 'admin') {
    $user = $_SESSION['user'];
    $verifyStmt = $conn->prepare("SELECT password FROM admin WHERE username = ? LIMIT 1");
    $verifyStmt->bind_param("s", $user);
    $verifyStmt->execute();
    $verifyResult = $verifyStmt->get_result()->fetch_assoc();

    if (!$verifyResult || !password_verify($current_pass, $verifyResult['password'])) {
        header("Location: {$redirectBase}?error=invalid_current");
        exit;
    }

    $updateStmt = $conn->prepare("UPDATE admin SET password = ? WHERE username = ?");
    $updateStmt->bind_param("ss", $hashed, $user);
} else {
    $emp_id = (int) ($_SESSION['emp_id'] ?? 0);
    $verifyStmt = $conn->prepare("SELECT password FROM employee WHERE emp_id = ? LIMIT 1");
    $verifyStmt->bind_param("i", $emp_id);
    $verifyStmt->execute();
    $verifyResult = $verifyStmt->get_result()->fetch_assoc();

    if (!$verifyResult || !password_verify($current_pass, $verifyResult['password'])) {
        header("Location: {$redirectBase}?error=invalid_current");
        exit;
    }

    $updateStmt = $conn->prepare("UPDATE employee SET password = ? WHERE emp_id = ?");
    $updateStmt->bind_param("si", $hashed, $emp_id);
}

if ($updateStmt && $updateStmt->execute()) {
    // Re-read from DB and verify the just-submitted password to guarantee persistence.
    if ($role === 'admin') {
        $confirmStmt = $conn->prepare("SELECT password FROM admin WHERE username = ? LIMIT 1");
        $confirmStmt->bind_param("s", $user);
    } else {
        $confirmStmt = $conn->prepare("SELECT password FROM employee WHERE emp_id = ? LIMIT 1");
        $confirmStmt->bind_param("i", $emp_id);
    }

    $confirmed = false;
    if ($confirmStmt) {
        $confirmStmt->execute();
        $updatedRow = $confirmStmt->get_result()->fetch_assoc();
        $confirmed = (bool) ($updatedRow && password_verify($new_pass, (string) $updatedRow['password']));
    }

    if (!$confirmed) {
        header("Location: {$redirectBase}?error=update_failed");
        exit;
    }

    logActivity($conn, $_SESSION['user'], "Updated account security", "auth");
    header("Location: {$redirectBase}?success=password_updated");
    exit;
}

header("Location: {$redirectBase}?error=update_failed");
exit;