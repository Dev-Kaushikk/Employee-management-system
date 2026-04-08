<?php
include "db.php";

require_role_or_die('employee');
require_post_or_redirect("../frontend/my-profile.php");
verify_csrf_or_die();

$emp_id = (int) ($_SESSION['emp_id'] ?? 0);
if ($emp_id <= 0) {
    header("Location: ../frontend/my-profile.php?error=invalid_employee");
    exit;
}

$beforeStmt = $conn->prepare("SELECT emp_name, email, phone, street, city, state, pincode, country FROM employee WHERE emp_id = ? LIMIT 1");
$beforeStmt->bind_param("i", $emp_id);
$beforeStmt->execute();
$before = $beforeStmt->get_result()->fetch_assoc();
if (!$before) {
    header("Location: ../frontend/my-profile.php?error=invalid_employee");
    exit;
}

$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$street = trim($_POST['street'] ?? '');
$city = trim($_POST['city'] ?? '');
$state = trim($_POST['state'] ?? '');
$pincode = trim($_POST['pincode'] ?? '');
$country = trim($_POST['country'] ?? '');

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../frontend/my-profile.php?error=invalid_email");
    exit;
}

$emailCheckStmt = $conn->prepare("SELECT emp_id FROM employee WHERE email = ? AND emp_id <> ? LIMIT 1");
$emailCheckStmt->bind_param("si", $email, $emp_id);
$emailCheckStmt->execute();
if ($emailCheckStmt->get_result()->fetch_assoc()) {
    header("Location: ../frontend/my-profile.php?error=email_exists");
    exit;
}

$updateStmt = $conn->prepare(
    "UPDATE employee
     SET email = ?, phone = ?, street = ?, city = ?, state = ?, pincode = ?, country = ?
     WHERE emp_id = ?"
);
$updateStmt->bind_param("sssssssi", $email, $phone, $street, $city, $state, $pincode, $country, $emp_id);

if ($updateStmt->execute()) {
    $changedFields = [];
    $fieldMap = [
        'email' => 'email',
        'phone' => 'phone',
        'street' => 'street',
        'city' => 'city',
        'state' => 'state',
        'pincode' => 'pincode',
        'country' => 'country'
    ];

    foreach ($fieldMap as $postKey => $label) {
        $oldVal = trim((string) ($before[$postKey] ?? ''));
        $newVal = trim((string) ($_POST[$postKey] ?? ''));
        if ($oldVal !== $newVal) {
            $changedFields[] = $label;
        }
    }

    $actor = trim((string) ($_SESSION['user'] ?? (string) $before['emp_name']));
    if ($actor === '') {
        $actor = (string) $before['emp_name'];
    }

    $action = "Employee self-profile updated (ID: {$emp_id}, Name: " . (string) $before['emp_name'] . ")";
    if (!empty($changedFields)) {
        $action .= ' | Fields: ' . implode(', ', $changedFields);
    }

    logActivity($conn, $actor, $action, "employee");
    header("Location: ../frontend/my-profile.php?success=profile_updated");
    exit;
}

header("Location: ../frontend/my-profile.php?error=save_failed");
exit;
