<?php
include "db.php";

require_role_or_die('admin');
require_post_or_redirect("../frontend/view-employee.php");
verify_csrf_or_die();

$dept_ids = $_POST['dept_ids'] ?? [];

if (!function_exists('csv_safe')) {
    function csv_safe($value) {
        $text = (string) $value;
        if ($text !== '' && preg_match('/^[=\-+@]/', $text) === 1) {
            return "'" . $text;
        }
        return $text;
    }
}

$sql = "SELECT e.emp_id, e.emp_name, e.email, e.phone, e.dob, e.gender, 
               e.street, e.city, e.state, e.pincode, e.country, 
               d.dept_name, e.designation, e.employment_type, e.employment_status, e.created_at 
        FROM employee e 
        LEFT JOIN department d ON e.dept_id = d.dept_id";

if(!empty($dept_ids)) {
    $ids = implode(',', array_map('intval', $dept_ids));
    $sql .= " WHERE e.dept_id IN ($ids)";
}

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="Employee_Report_'.date('Ymd').'.csv"');

$output = fopen('php://output', 'w');

fputcsv($output, [
    'Employee ID', 'Full Name', 'Email Address', 'Phone Number', 'Date of Birth', 'Gender',
    'Street Address', 'City', 'State', 'Pincode', 'Country',
    'Department', 'Designation', 'Employment Type', 'Status', 'Joining Date'
]);

$result = mysqli_query($conn, $sql);
while ($row = mysqli_fetch_assoc($result)) {
    fputcsv($output, [
        "EMP" . date('ym', strtotime($row['created_at'])) . str_pad($row['emp_id'], 3, '0', STR_PAD_LEFT),
        csv_safe($row['emp_name']), csv_safe($row['email']), csv_safe($row['phone']), csv_safe($row['dob']), csv_safe($row['gender']),
        csv_safe($row['street']), csv_safe($row['city']), csv_safe($row['state']), csv_safe($row['pincode']), csv_safe($row['country']),
        csv_safe($row['dept_name']), csv_safe($row['designation']), csv_safe($row['employment_type']), csv_safe($row['employment_status']),
        date('d-M-Y', strtotime($row['created_at']))
    ]);
}

logActivity($conn, $_SESSION['user'], "Exported custom CSV report", "employee");
fclose($output);
exit;
