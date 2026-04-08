<?php
include "db.php";

require_role_or_die('admin');
require_post_or_redirect("../frontend/view-employee.php");
verify_csrf_or_die();

$id = intval($_POST['id'] ?? 0);
if ($id <= 0) {
    header("Location: ../frontend/view-employee.php?error=invalid_id");
    exit;
}

/* DELETE QUERY */
$stmt = $conn->prepare("DELETE FROM employee WHERE emp_id=?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    logActivity($conn, $_SESSION['user'], "Deleted Employee ID: $id", "employee");
    
    header("Location: ../frontend/view-employee.php?deleted=1");
    exit;
} else {
    echo "Error deleting employee.";
}
?>