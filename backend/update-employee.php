<?php
include "db.php";

require_role_or_die('admin');
require_post_or_redirect("../frontend/view-employee.php");
verify_csrf_or_die();

$id = intval($_POST['emp_id']);
$name = trim($_POST['emp_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$dob = trim($_POST['dob'] ?? '');
$gender = trim($_POST['gender'] ?? '');
$street = trim($_POST['house'] ?? '');
$city = trim($_POST['city'] ?? '');
$state = trim($_POST['state'] ?? '');
$pincode = trim($_POST['pincode'] ?? '');
$country = trim($_POST['country'] ?? '');
$dept_id = intval($_POST['dept_id'] ?? 0);
$designationVal = trim($_POST['designation'] ?? '');
$basic_salary_input = trim($_POST['basic_salary'] ?? '');
$basic_salary = floatval(preg_replace('/[^0-9.]/', '', $basic_salary_input));
$employment_type = trim($_POST['employment_type'] ?? '');
$employment_status = trim($_POST['employment_status'] ?? '');

$hra = floatval($_POST['hra'] ?? 0);
$medical = floatval($_POST['medical'] ?? 0);
$transport = floatval($_POST['transport'] ?? 0);
$phone_bill = floatval($_POST['phone_bill'] ?? 0);
$internet = floatval($_POST['internet'] ?? 0);
$pf = floatval($_POST['pf'] ?? 0);
$tax = floatval($_POST['tax'] ?? 0);
$insurance = floatval($_POST['insurance'] ?? 0);
$life_insurance = floatval($_POST['life_insurance'] ?? 0);

if ($id <= 0 || $name === '' || $email === '' || $dept_id <= 0) {
    header("Location: ../frontend/view-employee.php?error=invalid_input");
    exit;
}

/* GET DEPARTMENT NAME */
$department = '';
$stmt = $conn->prepare("SELECT dept_name FROM department WHERE dept_id=? LIMIT 1");
$stmt->bind_param("i", $dept_id);
$stmt->execute();
$dept_result = $stmt->get_result();
if ($dept_row = $dept_result->fetch_assoc()) {
    $department = $dept_row['dept_name'];
}

$desig_map = [
    "75000" => "Manager",
    "70000" => "Senior Manager",
    "65000" => "Lead Developer",
    "60000" => "Senior Engineer",
    "55000" => "Sales Manager",
    "50000" => "Software Engineer",
    "45000" => "Finance Executive",
    "40000" => "HR Executive",
    "38000" => "Marketing Executive",
    "35000" => "Support Executive"
];
$designation = $desig_map[$designationVal] ?? "Employee";

$stmt = $conn->prepare(
    "UPDATE employee
     SET emp_name=?, email=?, phone=?, dob=?, gender=?, street=?, city=?, state=?, pincode=?, country=?,
         department=?, designation=?, basic_salary=?, employment_type=?, employment_status=?,
         hra=?, medical=?, transport=?, phone_bill=?, internet=?,
         pf=?, tax=?, insurance=?, life_insurance=?, dept_id=?
     WHERE emp_id=?"
);
$stmt->bind_param(
    "ssssssssssssdssdddddddddii",
    $name,
    $email,
    $phone,
    $dob,
    $gender,
    $street,
    $city,
    $state,
    $pincode,
    $country,
    $department,
    $designation,
    $basic_salary,
    $employment_type,
    $employment_status,
    $hra,
    $medical,
    $transport,
    $phone_bill,
    $internet,
    $pf,
    $tax,
    $insurance,
    $life_insurance,
    $dept_id,
    $id
);

if ($stmt->execute()) {
    logActivity($conn, $_SESSION['user'], "Updated Profile for Employee ID: $id ($name)", "employee");
    
    header("Location: ../frontend/view-employee.php?updated=1");
    exit;
} else {
    echo "Error updating employee: " . $stmt->error;
}
?>