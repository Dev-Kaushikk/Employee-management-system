<?php
include "../backend/db.php";

if (isset($_SESSION['user'])) {
    if (($_SESSION['role'] ?? '') === 'employee') {
        header("Location: employee-dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EMS Login</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css?v=<?php echo urlencode((string) filemtime(dirname(__DIR__) . '/css/style.css')); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="login-aura-page">

<div class="aura-page-wrap">
<div class="aura-bg-shape aura-bg-shape-one"></div>
<div class="aura-bg-shape aura-bg-shape-two"></div>

<section class="aura-login-shell">
<div class="aura-left-pane">
<p class="aura-kicker">Employee Management System</p>
<h1>Login</h1>
<p class="aura-subtext"><i class="fas fa-circle-check" aria-hidden="true"></i> Welcome back. Sign in to continue to your dashboard.</p>

<?php if (isset($_GET['error'])) { ?>
<p class="error"><i class="fas fa-exclamation-triangle"></i> Invalid username or password</p>
<?php } ?>
<?php if (isset($_GET['debug'])) { ?>
<p class="debug">Debug: <?php echo htmlspecialchars($_GET['debug']); ?></p>
<?php } ?>

<form action="../backend/login.php" method="POST">
<?php csrf_input(); ?>

<div class="aura-form-group">
<label class="aura-role-label"><i class="fas fa-user-tag role-icon"></i>Select Role</label>
<div class="aura-role-picker">
<input type="radio" name="role" id="role-admin" value="admin" required>
<label for="role-admin" class="aura-role-card">
Admin
</label>
<input type="radio" name="role" id="role-employee" value="employee" required>
<label for="role-employee" class="aura-role-card">
Employee
</label>
</div>
</div>

<div class="aura-form-group">
<label for="username"><i class="fas fa-user role-icon"></i>Username</label>
<input type="text" name="username" id="username" placeholder="Enter your username" required>
</div>

<div class="aura-form-group">
<label for="password"><i class="fas fa-lock role-icon"></i>Password</label>
<div class="aura-password-wrap">
<input type="password" name="password" id="password" placeholder="Enter your password" required>
<button type="button" class="aura-pass-toggle" id="togglePassword" aria-label="Show password" aria-pressed="false">
<i class="fa-regular fa-eye"></i>
</button>
</div>
</div>

<button type="submit" class="aura-submit"><i class="fas fa-right-to-bracket"></i> Login</button>

</form>

<div class="aura-footer-note">
<i class="fas fa-shield-alt"></i> Protected login session
</div>
</div>

<div class="aura-right-pane">
<img src="../assets/login-soft-visual.svg" alt="Dashboard analytics illustration" class="aura-illustration">
</div>
</section>
</div>

<script>
(function () {
    var passwordInput = document.getElementById('password');
    var toggleButton = document.getElementById('togglePassword');
    if (!passwordInput || !toggleButton) return;

    toggleButton.addEventListener('click', function () {
        var isHidden = passwordInput.type === 'password';
        passwordInput.type = isHidden ? 'text' : 'password';
        toggleButton.setAttribute('aria-pressed', String(isHidden));
        toggleButton.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
        toggleButton.innerHTML = isHidden
            ? '<i class="fa-regular fa-eye-slash"></i>'
            : '<i class="fa-regular fa-eye"></i>';
    });
})();
</script>

</body>
</html>
