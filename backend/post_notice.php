<?php
include "db.php";
require_role_or_die('admin');
require_post_or_redirect("../frontend/manage-notices.php");
verify_csrf_or_die();

$title = trim($_POST['title'] ?? '');
$content = trim($_POST['content'] ?? '');
$user = $_SESSION['user'] ?? 'admin';

if ($title === '' || $content === '') {
    header("Location: ../frontend/manage-notices.php?error=missing_fields");
    exit;
}

$stmt = $conn->prepare("INSERT INTO notices (title, content, posted_by) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $title, $content, $user);

if ($stmt->execute()) {
    logActivity($conn, $user, "Posted Announcement: $title", "notices");
    header("Location: ../frontend/manage-notices.php?success=1");
    exit;
}

header("Location: ../frontend/manage-notices.php?error=save_failed");
exit;