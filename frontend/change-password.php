<?php
include "layout.php";
?>

<div class="premium-wrapper u-inline-9bdb7abb">
    <div class="u-inline-4e9514fc">
        <div class="u-inline-7f5ca660">
            <div class="u-inline-4f24855f">
                <i class="fas fa-lock-open"></i>
            </div>
            <h2 class="u-inline-10814ab2">Update Security</h2>
            <p class="u-inline-e9fd10b6">Protect your account by setting a new strong password.</p>
        </div>

        <form action="../backend/update_pass.php" method="POST">
            <?php csrf_input(); ?>
            <div class="u-inline-7002f9ca">
                <label class="u-inline-67cbe724">Current Password</label>
                <input type="password" class="u-inline-a0be0f48" name="current_pass" required>
            </div>
            <div class="u-inline-7002f9ca">
                <label class="u-inline-67cbe724">New Password</label>
                <input type="password" name="new_pass" minlength="8" required class="u-inline-a0be0f48">
            </div>
            <div class="u-inline-95500a39">
                <label class="u-inline-67cbe724">Confirm New Password</label>
                <input type="password" name="confirm_pass" required class="u-inline-a0be0f48">
            </div>
            <button type="submit" class="u-inline-08686d58">UPDATE PASSWORD</button>
        </form>
    </div>
</div>

<?php include "footer.php"; ?>