<?php
include "db.php";

if (!isset($_SESSION['user']) || !in_array(($_SESSION['role'] ?? ''), ['admin', 'employee'], true)) {
    http_response_code(403);
    exit('Unauthorized');
}
require_post_or_redirect("../frontend/settings.php");
verify_csrf_or_die();

$_SESSION['notify_email'] = isset($_POST['notify_email']) ? 1 : 0;
$_SESSION['notify_system'] = isset($_POST['notify_system']) ? 1 : 0;

$theme = trim($_POST['theme_pref'] ?? 'light');
if (!in_array($theme, ['light', 'dark'], true)) {
    $theme = 'light';
}

save_user_settings($conn, isset($_POST['notify_email']), isset($_POST['notify_system']), $theme);

$_SESSION['notify_email'] = isset($_POST['notify_email']) ? 1 : 0;
$_SESSION['notify_system'] = isset($_POST['notify_system']) ? 1 : 0;
$_SESSION['theme_pref'] = $theme;

$isAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
    || strpos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false;

if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode([
        'ok' => true,
        'theme' => $theme,
        'notify_email' => (int) $_SESSION['notify_email'],
        'notify_system' => (int) $_SESSION['notify_system']
    ]);
    exit;
}

header("Location: ../frontend/settings.php?success=1");
exit;
