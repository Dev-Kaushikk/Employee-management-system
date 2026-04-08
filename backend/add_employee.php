<?php
include "db.php";

require_role_or_die('admin');
require_post_or_redirect("../frontend/view-employee.php");
verify_csrf_or_die();

$name  = trim($_POST['emp_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$dob = trim($_POST['dob'] ?? '');
$gender = trim($_POST['gender'] ?? '');
$house = trim($_POST['house'] ?? '');
$city = trim($_POST['city'] ?? '');
$state = trim($_POST['state'] ?? '');
$pincode = trim($_POST['pincode'] ?? '');
$country = trim($_POST['country'] ?? '');
$dept_id = intval($_POST['dept_id']);
$designation_val = trim($_POST['designation'] ?? ''); 
$basic_salary_input = trim($_POST['basic_salary'] ?? '');
$basic_salary = floatval(preg_replace('/[^0-9.]/', '', $basic_salary_input));
$employment_type = trim($_POST['employment_type'] ?? '');
$employment_status = trim($_POST['employment_status'] ?? '');

if ($name === '' || $email === '' || $dept_id <= 0) {
    header("Location: ../frontend/add-employee.php?error=missing_fields");
    exit;
}

// Salary components
$hra = floatval($_POST['hra']);
$medical = floatval($_POST['medical']);
$transport = floatval($_POST['transport']);
$phone_bill = floatval($_POST['phone_bill']);
$internet = floatval($_POST['internet']);
$pf = floatval($_POST['pf']);
$tax = floatval($_POST['tax']);
$insurance = floatval($_POST['insurance']);
$life_insurance = floatval($_POST['life_insurance']);

// AUTOMATIC JOINED DATE: 15 DAYS AGO
$joined_date = date('Y-m-d H:i:s', strtotime('-15 days'));

$username = explode('@', $email)[0];
$password = password_hash('password123', PASSWORD_DEFAULT);

$dept_name = "N/A";
$deptStmt = $conn->prepare("SELECT dept_name FROM department WHERE dept_id = ? LIMIT 1");
$deptStmt->bind_param("i", $dept_id);
$deptStmt->execute();
$d_res = $deptStmt->get_result();
if ($row = $d_res->fetch_assoc()) {
    $dept_name = $row['dept_name'];
}

$desig_map = ["75000"=>"Manager","70000"=>"Senior Manager","65000"=>"Lead Developer","60000"=>"Senior Engineer","55000"=>"Sales Manager","50000"=>"Software Engineer","45000"=>"Finance Executive","40000"=>"HR Executive","38000"=>"Marketing Executive","35000"=>"Support Executive"];
$designation = $desig_map[$designation_val] ?? "Employee";

$sql = "INSERT INTO employee (emp_name, email, phone, dob, gender, street, city, state, pincode, country, department, designation, basic_salary, employment_type, employment_status, hra, medical, transport, phone_bill, internet, pf, tax, insurance, life_insurance, username, password, dept_id, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ssssssssssssdssdddddddddssis", 
    $name, $email, $phone, $dob, $gender, $house, $city, $state, $pincode, $country, 
    $dept_name, $designation, $basic_salary, $employment_type, $employment_status, 
    $hra, $medical, $transport, $phone_bill, $internet, 
    $pf, $tax, $insurance, $life_insurance, $username, $password, $dept_id, $joined_date
);

if ($stmt->execute()) {
    logActivity($conn, $_SESSION['user'], "Added Employee: $name", "employee");
    header("Location: ../frontend/view-employee.php?success=1");
} else { echo "Error: " . $stmt->error; }
?>
