<?php
// Keep production-safe defaults; opt in to verbose errors with EMS_DEBUG=1.
$emsDebug = getenv('EMS_DEBUG') === '1';
ini_set('display_errors', $emsDebug ? '1' : '0');
ini_set('display_startup_errors', $emsDebug ? '1' : '0');
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$appEnv = getenv('EMS_APP_ENV') ?: 'local';
$host = getenv('EMS_DB_HOST') ?: 'localhost';
$user = getenv('EMS_DB_USER') ?: 'root';
$pass = getenv('EMS_DB_PASS');
$pass = ($pass === false) ? '' : $pass;
$db   = getenv('EMS_DB_NAME') ?: 'employee_management';

// Block insecure fallback credentials outside local/dev environments.
$isUnsafeFallback = ($host === 'localhost' && $user === 'root' && $pass === '');
if ($isUnsafeFallback && !in_array($appEnv, ['local', 'development'], true)) {
    http_response_code(500);
    exit('Database configuration error. Set EMS_DB_* environment variables.');
}

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

/* FEATURE 6: ACTIVITY LOGGING FUNCTION */
if (!function_exists('logActivity')) {
    function logActivity($conn, $username, $action, $table) {
        $stmt = $conn->prepare("INSERT INTO activity_logs (username, action, affected_table) VALUES (?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("sss", $username, $action, $table);
            $stmt->execute();
            $stmt->close();
        }
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_input')) {
    function csrf_input() {
        $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
        echo '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }
}

if (!function_exists('verify_csrf_or_die')) {
    function verify_csrf_or_die() {
        $token = $_POST['csrf_token'] ?? '';
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            exit('Invalid request token. Please refresh and try again.');
        }
    }
}

if (!function_exists('require_post_or_redirect')) {
    function require_post_or_redirect($redirectPath) {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . $redirectPath);
            exit;
        }
    }
}

if (!function_exists('require_role_or_die')) {
    function require_role_or_die($role) {
        if (!isset($_SESSION['user']) || (($_SESSION['role'] ?? '') !== $role)) {
            http_response_code(403);
            exit('Unauthorized');
        }
    }
}

if (!function_exists('ensure_user_settings_table')) {
    function ensure_user_settings_table($conn) {
        static $initialized = false;
        if ($initialized) {
            return;
        }

        $conn->query("CREATE TABLE IF NOT EXISTS user_settings (
            settings_id INT AUTO_INCREMENT PRIMARY KEY,
            user_type ENUM('admin', 'employee') NOT NULL,
            user_key VARCHAR(64) NOT NULL,
            notify_email TINYINT(1) NOT NULL DEFAULT 1,
            notify_system TINYINT(1) NOT NULL DEFAULT 1,
            theme_pref ENUM('light', 'dark') NOT NULL DEFAULT 'light',
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_user_settings (user_type, user_key)
        )");

        $initialized = true;
    }
}

if (!function_exists('current_user_settings_identity')) {
    function current_user_settings_identity() {
        $role = (string) ($_SESSION['role'] ?? '');

        if ($role === 'admin' && isset($_SESSION['admin_id'])) {
            return ['role' => 'admin', 'user_key' => (string) $_SESSION['admin_id']];
        }

        if ($role === 'employee' && isset($_SESSION['emp_id'])) {
            return ['role' => 'employee', 'user_key' => (string) $_SESSION['emp_id']];
        }

        return ['role' => '', 'user_key' => ''];
    }
}

if (!function_exists('load_user_settings')) {
    function load_user_settings($conn) {
        ensure_user_settings_table($conn);

        $defaults = [
            'notify_email' => 1,
            'notify_system' => 1,
            'theme_pref' => 'light'
        ];

        $identity = current_user_settings_identity();
        if ($identity['role'] === '' || $identity['user_key'] === '') {
            return $defaults;
        }

        $stmt = $conn->prepare("SELECT notify_email, notify_system, theme_pref FROM user_settings WHERE user_type = ? AND user_key = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('ss', $identity['role'], $identity['user_key']);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            if ($row) {
                return [
                    'notify_email' => (int) ($row['notify_email'] ?? 1),
                    'notify_system' => (int) ($row['notify_system'] ?? 1),
                    'theme_pref' => in_array(($row['theme_pref'] ?? 'light'), ['light', 'dark'], true) ? $row['theme_pref'] : 'light'
                ];
            }
        }

        $insertStmt = $conn->prepare("INSERT INTO user_settings (user_type, user_key, notify_email, notify_system, theme_pref) VALUES (?, ?, 1, 1, 'light')");
        if ($insertStmt) {
            $insertStmt->bind_param('ss', $identity['role'], $identity['user_key']);
            $insertStmt->execute();
        }

        return $defaults;
    }
}

if (!function_exists('save_user_settings')) {
    function save_user_settings($conn, $notifyEmail, $notifySystem, $themePref) {
        ensure_user_settings_table($conn);

        $identity = current_user_settings_identity();
        if ($identity['role'] === '' || $identity['user_key'] === '') {
            return false;
        }

        $notifyEmail = $notifyEmail ? 1 : 0;
        $notifySystem = $notifySystem ? 1 : 0;
        $themePref = in_array($themePref, ['light', 'dark'], true) ? $themePref : 'light';

        $stmt = $conn->prepare("INSERT INTO user_settings (user_type, user_key, notify_email, notify_system, theme_pref)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                notify_email = VALUES(notify_email),
                notify_system = VALUES(notify_system),
                theme_pref = VALUES(theme_pref)");

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param('ssiis', $identity['role'], $identity['user_key'], $notifyEmail, $notifySystem, $themePref);
        return (bool) $stmt->execute();
    }
}

if (!function_exists('ensure_attendance_single_row_per_day')) {
    function ensure_attendance_single_row_per_day($conn) {
        $checkSql = "
            SELECT 1
            FROM information_schema.statistics
            WHERE table_schema = DATABASE()
              AND table_name = 'attendance'
              AND index_name = 'uq_attendance_emp_date'
            LIMIT 1
        ";
        $check = $conn->query($checkSql);

        if ($check && $check->num_rows === 0) {
            $dupCheck = $conn->query(
                "SELECT emp_id, attendance_date, COUNT(*) AS c
                 FROM attendance
                 GROUP BY emp_id, attendance_date
                 HAVING c > 1
                 LIMIT 1"
            );

            if ($dupCheck && $dupCheck->num_rows === 0) {
                $conn->query(
                    "ALTER TABLE attendance
                     ADD UNIQUE KEY uq_attendance_emp_date (emp_id, attendance_date)"
                );
            }
        }
    }
}

// Opt-in schema hygiene to avoid running migration-like logic on every web request.
if (getenv('EMS_AUTO_MIGRATE_ATTENDANCE') === '1') {
    ensure_attendance_single_row_per_day($conn);
}
?>
