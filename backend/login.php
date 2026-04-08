<?php
include "db.php";

require_post_or_redirect("../frontend/login.php");
verify_csrf_or_die();

$role = trim($_POST['role'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if (!in_array($role, ['admin', 'employee'], true) || $username === '' || $password === '') {
    header("Location: ../frontend/login.php?error=1");
    exit;
}

if ($role === 'admin') {
    $stmt = $conn->prepare("SELECT * FROM admin WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($admin = $result->fetch_assoc()) {
        if (password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = $admin['username'];
            $_SESSION['role'] = "admin";
            $_SESSION['admin_id'] = $admin['admin_id'];
            header("Location: ../frontend/dashboard.php");
            exit;
        }
    }
} elseif ($role === 'employee') {
    $stmt = $conn->prepare("SELECT * FROM employee WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($emp = $result->fetch_assoc()) {
        if (password_verify($password, $emp['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = $emp['emp_name'];
            $_SESSION['role'] = "employee";
            $_SESSION['emp_id'] = $emp['emp_id'];
            header("Location: ../frontend/employee-dashboard.php");
            exit;
        }
    }
}
header("Location: ../frontend/login.php?error=1");
