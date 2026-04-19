<?php
include "layout.php";
include "../backend/db.php";

$emp_id = (int) ($_SESSION['emp_id'] ?? 0);
$stmt = $conn->prepare("SELECT e.*, d.dept_name FROM employee e LEFT JOIN department d ON e.dept_id = d.dept_id WHERE e.emp_id = ? LIMIT 1");
$stmt->bind_param("i", $emp_id);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();

if (!$employee) {
    header("Location: employee-dashboard.php");
    exit;
}

$employeeCodeDate = !empty($employee['created_at']) ? strtotime((string) $employee['created_at']) : time();
$employeeDisplayCode = 'EMP' . date('ym', $employeeCodeDate) . str_pad((string) ((int) ($employee['emp_id'] ?? 0)), 4, '0', STR_PAD_LEFT);
$employeeName = trim((string) ($employee['emp_name'] ?? 'Employee'));
$nameParts = preg_split('/\s+/', $employeeName) ?: [];
$firstInitial = !empty($nameParts[0]) ? strtoupper(substr((string) $nameParts[0], 0, 1)) : 'E';
$secondInitial = !empty($nameParts[1]) ? strtoupper(substr((string) $nameParts[1], 0, 1)) : '';
$employeeInitials = $firstInitial . $secondInitial;
$profileImageRel = '../assets/profile/emp_' . (int) $employee['emp_id'] . '.jpg';
$profileImagePath = dirname(__DIR__) . '/' . ltrim($profileImageRel, '/');
$hasProfileImage = file_exists($profileImagePath);
?>

<style>
.profile-hero-banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
}
.profile-hero-left {
    display: flex;
    align-items: center;
    gap: 12px;
}
.profile-hero-logo {
    width: 54px;
    height: 54px;
    border-radius: 14px;
    display: grid;
    place-items: center;
    border: 1px solid rgba(255, 255, 255, 0.28);
    background: linear-gradient(135deg, var(--ledger-accent) 0%, var(--ledger-accent-strong) 100%);
    color: #ffffff;
    box-shadow: 0 10px 24px rgba(48, 66, 158, 0.28);
    font-size: 1.02rem;
    font-weight: 900;
    letter-spacing: .9px;
}
.profile-hero-banner h1 {
    margin: 0 !important;
}
.profile-hero-banner p {
    margin: 4px 0 0 !important;
}
.profile-hero-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    justify-content: flex-end;
}
.profile-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.18);
    background: rgba(255, 255, 255, 0.08);
    color: #e7eeff;
    font-size: .82rem;
    font-weight: 700;
    letter-spacing: .4px;
    text-transform: uppercase;
    padding: 8px 12px;
}
.profile-actions { margin-top: 14px; display:flex; gap:10px; flex-wrap:wrap; }
.profile-edit-card { margin-top: 16px; background:#fff; border:1px solid #dce5f7; border-radius:14px; padding:14px; }
.profile-edit-card.is-collapsed { display: none; }
.profile-edit-grid { display:grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap:12px; }
.profile-edit-grid .full { grid-column: 1 / -1; }
.profile-image-wrap { margin-top:12px; display:flex; align-items:center; gap:12px; flex-wrap:wrap; }
.profile-image-wrap img { width:74px; height:74px; border-radius:50%; object-fit:cover; border:2px solid #dbe5f7; }
.profile-top-actions { margin-top: 10px; display:flex; gap:10px; flex-wrap:wrap; }
[data-theme="dark"] .profile-edit-card,
[data-theme="dark"] .u-inline-4e9514fc {
    background: var(--ledger-card);
    border-color: var(--ledger-border);
}
[data-theme="dark"] .u-inline-f6d96d2c,
[data-theme="dark"] .u-inline-e8c7c32d,
[data-theme="dark"] .u-inline-287b80e4,
[data-theme="dark"] .profile-edit-card h3,
[data-theme="dark"] .profile-edit-card label {
    color: var(--ledger-text) !important;
}
[data-theme="dark"] .u-inline-b537fa33 {
    color: var(--ledger-muted) !important;
}
[data-theme="dark"] .profile-image-wrap img {
    border-color: var(--ledger-border);
}
@media (max-width:980px){
    .profile-hero-banner { flex-direction: column; align-items: flex-start; }
    .profile-hero-actions { justify-content: flex-start; }
    .profile-hero-left { width: 100%; }
}
@media (max-width:800px){ .profile-edit-grid { grid-template-columns:1fr; } }
</style>

<div class="activity-wrapper u-inline-6ae40a32">
    <div class="activity-hero-full profile-hero-banner">
        <div class="profile-hero-left">
            <span class="profile-hero-logo"><?= htmlspecialchars($employeeInitials, ENT_QUOTES, 'UTF-8') ?></span>
            <div>
                <h1>My Profile</h1>
                <p><?= htmlspecialchars((string) $employee['emp_name'], ENT_QUOTES, 'UTF-8') ?> • <?= htmlspecialchars((string) ($employee['designation'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?> • <?= htmlspecialchars((string) ($employee['dept_name'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
        <div class="profile-hero-actions">
            <span class="profile-status-pill"><i class="fas fa-circle-check"></i> <?= htmlspecialchars(strtoupper((string) $employee['employment_status']), ENT_QUOTES, 'UTF-8') ?></span>
            <button type="button" class="btn-add" id="toggleProfileEditBtn" aria-expanded="false" aria-controls="profileEditCard">
                <i class="fas fa-pen"></i> Edit Profile
            </button>
            <a href="settings.php" class="btn-submit"><i class="fas fa-gear"></i> Settings</a>
        </div>
    </div>

    <!-- PROFILE DATA GRID -->
    <div class="u-inline-b04b0a9e">
        <!-- PERSONAL -->
        <div class="u-inline-4e9514fc">
            <h3 class="u-inline-f6d96d2c"><i class="fas fa-user-circle u-inline-67e7b118"></i> Personal Information</h3>
            <div class="u-inline-5a34f987">
                <div><label class="u-inline-b537fa33">Registered Email</label><p class="u-inline-287b80e4"><?= htmlspecialchars((string) ($employee['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p></div>
                <div><label class="u-inline-b537fa33">Contact Number</label><p class="u-inline-287b80e4"><?= htmlspecialchars((string) ($employee['phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p></div>
                <div><label class="u-inline-b537fa33">Current Residence</label><p class="u-inline-287b80e4"><?= htmlspecialchars(trim((string) (($employee['street'] ?? '') . ', ' . ($employee['city'] ?? '') . ', ' . ($employee['state'] ?? ''))), ENT_QUOTES, 'UTF-8') ?></p></div>
            </div>
        </div>
        <!-- PROFESSIONAL -->
        <div class="u-inline-4e9514fc">
            <h3 class="u-inline-f6d96d2c"><i class="fas fa-shield-halved u-inline-67e7b118"></i> Employment Profile</h3>
            <div class="u-inline-5a34f987">
                <div><label class="u-inline-b537fa33">Employee Identifier</label><p class="u-inline-e8c7c32d"><?= htmlspecialchars($employeeDisplayCode, ENT_QUOTES, 'UTF-8') ?></p></div>
                <div><label class="u-inline-b537fa33">Joining Date</label><p class="u-inline-287b80e4"><?= date('d M, Y', strtotime($employee['created_at'])) ?></p></div>
                <div><label class="u-inline-b537fa33">Agreement Type</label><p class="u-inline-287b80e4"><?= htmlspecialchars((string) ($employee['employment_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p></div>
            </div>
        </div>
    </div>

    <div class="profile-edit-card is-collapsed" id="profileEditCard">
        <h3><i class="fas fa-pen"></i> Edit Profile</h3>
        <form action="../backend/update_profile.php" method="POST">
            <?php csrf_input(); ?>
            <div class="profile-edit-grid">
                <div>
                    <label>Phone</label>
                    <input type="text" name="phone" value="<?= htmlspecialchars((string) ($employee['phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div>
                    <label>Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars((string) ($employee['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="full">
                    <label>Street Address</label>
                    <input type="text" name="street" value="<?= htmlspecialchars((string) ($employee['street'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div>
                    <label>City</label>
                    <input type="text" name="city" value="<?= htmlspecialchars((string) ($employee['city'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div>
                    <label>State</label>
                    <input type="text" name="state" value="<?= htmlspecialchars((string) ($employee['state'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div>
                    <label>Pincode</label>
                    <input type="text" name="pincode" value="<?= htmlspecialchars((string) ($employee['pincode'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div>
                    <label>Country</label>
                    <input type="text" name="country" value="<?= htmlspecialchars((string) ($employee['country'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>
            <div class="profile-actions">
                <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Save Changes</button>
                <a href="settings.php" class="btn-add"><i class="fas fa-gear"></i> Settings</a>
                <button type="button" class="btn-delete" id="closeProfileEditBtn"><i class="fas fa-xmark"></i> Close</button>
            </div>
        </form>

        <form action="../backend/upload_profile_image.php" method="POST" enctype="multipart/form-data" class="profile-image-wrap">
            <?php csrf_input(); ?>
            <?php if ($hasProfileImage): ?>
                <img src="<?= htmlspecialchars($profileImageRel . '?v=' . filemtime($profileImagePath), ENT_QUOTES, 'UTF-8') ?>" alt="Profile Preview">
            <?php endif; ?>
            <input type="file" name="profile_image" accept="image/jpeg,image/png,image/webp" required>
            <button type="submit" class="btn-add"><i class="fas fa-upload"></i> Upload Profile Image</button>
        </form>
    </div>
</div>

<script>
(function () {
    const editCard = document.getElementById('profileEditCard');
    const toggleBtn = document.getElementById('toggleProfileEditBtn');
    const closeBtn = document.getElementById('closeProfileEditBtn');

    if (!editCard || !toggleBtn) {
        return;
    }

    function setOpen(isOpen) {
        editCard.classList.toggle('is-collapsed', !isOpen);
        toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        if (isOpen) {
            editCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    toggleBtn.addEventListener('click', function () {
        const isCollapsed = editCard.classList.contains('is-collapsed');
        setOpen(isCollapsed);
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            setOpen(false);
        });
    }
})();
</script>

<?php include "footer.php"; ?>
