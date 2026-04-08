<?php
include "db.php";

require_role_or_die('employee');
require_post_or_redirect("../frontend/my-profile.php");
verify_csrf_or_die();

$emp_id = (int) ($_SESSION['emp_id'] ?? 0);
if ($emp_id <= 0 || !isset($_FILES['profile_image'])) {
    header("Location: ../frontend/my-profile.php?error=invalid_upload");
    exit;
}

$empStmt = $conn->prepare("SELECT emp_name FROM employee WHERE emp_id = ? LIMIT 1");
$empStmt->bind_param("i", $emp_id);
$empStmt->execute();
$empRow = $empStmt->get_result()->fetch_assoc();
$empName = trim((string) ($empRow['emp_name'] ?? 'Employee'));

$file = $_FILES['profile_image'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    header("Location: ../frontend/my-profile.php?error=upload_failed");
    exit;
}

$allowedMimes = [
    'image/jpeg' => 'jpg',
    'image/png' => 'jpg',
    'image/webp' => 'jpg'
];

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
if (!isset($allowedMimes[$mime])) {
    header("Location: ../frontend/my-profile.php?error=invalid_file_type");
    exit;
}

if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
    header("Location: ../frontend/my-profile.php?error=file_too_large");
    exit;
}

$targetDir = dirname(__DIR__) . '/frontend/assets/profile';
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0755, true);
}

$targetPath = $targetDir . '/emp_' . $emp_id . '.jpg';

$imgData = @file_get_contents($file['tmp_name']);
if ($imgData === false) {
    header("Location: ../frontend/my-profile.php?error=invalid_image");
    exit;
}

$src = @imagecreatefromstring($imgData);
if (!$src) {
    header("Location: ../frontend/my-profile.php?error=invalid_image");
    exit;
}

$width = imagesx($src);
$height = imagesy($src);
$size = min($width, $height);
$srcX = (int) (($width - $size) / 2);
$srcY = (int) (($height - $size) / 2);

$dest = imagecreatetruecolor(320, 320);
imagecopyresampled($dest, $src, 0, 0, $srcX, $srcY, 320, 320, $size, $size);

$ok = imagejpeg($dest, $targetPath, 88);
imagedestroy($src);
imagedestroy($dest);

if (!$ok) {
    header("Location: ../frontend/my-profile.php?error=save_failed");
    exit;
}

$actor = trim((string) ($_SESSION['user'] ?? $empName));
if ($actor === '') {
    $actor = $empName;
}
logActivity($conn, $actor, "Employee profile image updated (ID: {$emp_id}, Name: {$empName})", "employee");
header("Location: ../frontend/my-profile.php?success=image_uploaded");
exit;
