<?php
include "db.php";

if (!isset($_SESSION['user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    die("Unauthorized Access");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../frontend/generate-salary.php');
    exit;
}

verify_csrf_or_die();

$emp_id = intval($_POST['emp_id'] ?? 0);
$month = trim($_POST['month'] ?? '');
$year = intval($_POST['year'] ?? 0);
$payment_date = trim($_POST['payment_date'] ?? '');
$status = trim($_POST['status'] ?? 'Pending');

$validMonths = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
];
$validStatuses = ['Pending', 'Paid', 'Overdue'];

if ($emp_id <= 0 || !in_array($month, $validMonths, true) || $year < 2000 || $year > 2100) {
    header('Location: ../frontend/generate-salary.php?error=' . urlencode('Invalid salary details provided.'));
    exit;
}

if (!in_array($status, $validStatuses, true)) {
    $status = 'Pending';
}

$dateObj = DateTime::createFromFormat('Y-m-d', $payment_date);
if (!$dateObj || $dateObj->format('Y-m-d') !== $payment_date) {
    $payment_date = date('Y-m-d');
}

$employeeStmt = $conn->prepare(
    'SELECT basic_salary, hra, medical, transport, phone_bill, internet, pf, tax, insurance, life_insurance
     FROM employee WHERE emp_id = ? LIMIT 1'
);
$employeeStmt->bind_param('i', $emp_id);
$employeeStmt->execute();
$employeeResult = $employeeStmt->get_result();
$employee = $employeeResult->fetch_assoc();

if (!$employee) {
    header('Location: ../frontend/generate-salary.php?error=' . urlencode('Employee not found.'));
    exit;
}

$basic_salary = (float) $employee['basic_salary'];
$total_allowances =
    (float) $employee['hra'] +
    (float) $employee['medical'] +
    (float) $employee['transport'] +
    (float) $employee['phone_bill'] +
    (float) $employee['internet'];

$total_deductions =
    (float) $employee['pf'] +
    (float) $employee['tax'] +
    (float) $employee['insurance'] +
    (float) $employee['life_insurance'];

$net_salary = $basic_salary + $total_allowances - $total_deductions;

$existingStmt = $conn->prepare('SELECT salary_id FROM salary WHERE emp_id = ? AND month = ? AND year = ? LIMIT 1');
$existingStmt->bind_param('isi', $emp_id, $month, $year);
$existingStmt->execute();
$existingResult = $existingStmt->get_result();
$existing = $existingResult->fetch_assoc();

if ($existing) {
    $salary_id = (int) $existing['salary_id'];

    $updateStmt = $conn->prepare(
        'UPDATE salary
         SET basic_salary = ?, total_allowances = ?, total_deductions = ?, net_salary = ?, payment_date = ?, status = ?
         WHERE salary_id = ?'
    );
    $updateStmt->bind_param(
        'ddddssi',
        $basic_salary,
        $total_allowances,
        $total_deductions,
        $net_salary,
        $payment_date,
        $status,
        $salary_id
    );

    if ($updateStmt->execute()) {
        header('Location: ../frontend/generate-salary.php?updated=1');
        exit;
    }

    header('Location: ../frontend/generate-salary.php?error=' . urlencode('Failed to update salary record.'));
    exit;
}

$insertStmt = $conn->prepare(
    'INSERT INTO salary (emp_id, month, year, basic_salary, total_allowances, total_deductions, net_salary, payment_date, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$insertStmt->bind_param(
    'isiddddss',
    $emp_id,
    $month,
    $year,
    $basic_salary,
    $total_allowances,
    $total_deductions,
    $net_salary,
    $payment_date,
    $status
);

if ($insertStmt->execute()) {
    header('Location: ../frontend/generate-salary.php?success=1');
    exit;
}

header('Location: ../frontend/generate-salary.php?error=' . urlencode('Failed to generate salary record.'));
exit;
?>