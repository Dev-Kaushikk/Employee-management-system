<?php
include "db.php";

require_role_or_die('admin');
require_post_or_redirect("../frontend/performance-reviews.php");
verify_csrf_or_die();

$emp_id = intval($_POST['emp_id'] ?? 0);
$rating = floatval($_POST['rating'] ?? 0);
$comments = trim($_POST['comments'] ?? '');
$date = date('Y-m-d');
$reviewer_id = $_SESSION['admin_id'] ?? 1;

if ($emp_id <= 0 || $rating < 1 || $rating > 5 || $comments === '') {
    header("Location: ../frontend/performance-reviews.php?error=invalid_input");
    exit;
}

$stmt = $conn->prepare("INSERT INTO performance_reviews (emp_id, review_date, reviewer_id, rating, comments) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("isids", $emp_id, $date, $reviewer_id, $rating, $comments);

if ($stmt->execute()) {
    logActivity($conn, $_SESSION['user'], "Submitted Performance Review for EMP#$emp_id", "performance_reviews");
    header("Location: ../frontend/performance-reviews.php?success=1");
    exit;
} else {
    echo "Error: " . $conn->error;
}