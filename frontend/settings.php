<?php
include "layout.php";

if (!in_array(($_SESSION['role'] ?? ''), ['admin', 'employee'], true)) {
    header("Location: dashboard.php");
    exit;
}

$settings = load_user_settings($conn);
$prefEmail = (int) ($settings['notify_email'] ?? 1);
$prefSystem = (int) ($settings['notify_system'] ?? 1);
$prefTheme = (string) ($settings['theme_pref'] ?? 'light');
$enabledAlerts = $prefEmail + $prefSystem;
$passwordSaved = isset($_GET['success']) && $_GET['success'] === 'password_updated';
$settingsError = trim((string) ($_GET['error'] ?? ''));

$errorText = '';
if ($settingsError === 'missing_fields') $errorText = 'Please fill all password fields.';
elseif ($settingsError === 'weak_password') $errorText = 'Password must be at least 8 characters.';
elseif ($settingsError === 'mismatch') $errorText = 'New password and confirm password do not match.';
elseif ($settingsError === 'invalid_current') $errorText = 'Current password is incorrect.';
elseif ($settingsError === 'update_failed') $errorText = 'Unable to update password right now. Please retry.';
?>

<style>
.settings-shell {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.settings-hero {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
}
.settings-hero h1 {
    margin: 0;
}
.settings-hero p {
    margin: 6px 0 0;
}
.settings-hero-stats {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    justify-content: flex-end;
}
.settings-hero-chip {
    min-width: 126px;
    border: 1px solid rgba(255, 255, 255, 0.18);
    background: rgba(255, 255, 255, 0.08);
    border-radius: 12px;
    padding: 10px 12px;
    text-align: right;
}
.settings-hero-chip span {
    display: block;
    font-size: .72rem;
    text-transform: uppercase;
    letter-spacing: .45px;
    color: #b5c6ea;
}
.settings-hero-chip strong {
    display: block;
    margin-top: 3px;
    font-size: 1rem;
    color: #ffffff;
}

.settings-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}
.settings-card {
    background: var(--ledger-card);
    border: 1px solid var(--ledger-border);
    border-radius: 16px;
    padding: 18px;
    box-shadow: 0 10px 22px rgba(15, 42, 94, .06);
}
.settings-card h3 {
    margin: 0 0 14px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 1.3rem;
}
.settings-subtitle {
    margin: -6px 0 14px;
    color: var(--ledger-muted);
    font-size: .92rem;
}
.settings-field {
    margin-bottom: 11px;
}
.settings-field label {
    display: block;
    margin-bottom: 6px;
    font-weight: 700;
    color: #556b97;
    font-size: .86rem;
}
.settings-field input[type="password"] {
    width: 100%;
    border: 1px solid #cfdbf2;
    border-radius: 10px;
    background: #f8fbff;
    padding: 11px 12px;
}

.settings-option-grid {
    display: grid;
    gap: 10px;
}
.settings-option-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    border: 1px solid #d5e1f5;
    border-radius: 12px;
    background: #f9fbff;
    padding: 10px 12px;
}
.settings-option-row.is-active {
    border-color: #97b2ea;
    background: #eef4ff;
}
.settings-option-title {
    font-weight: 700;
    color: #304772;
}
.settings-option-caption {
    font-size: .82rem;
    color: #6a7da4;
    margin-top: 2px;
}

.settings-theme-group {
    margin-top: 14px;
}
.settings-theme-group h4 {
    margin: 0 0 10px;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 1rem;
}
.settings-theme-options {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}
.settings-theme-pill {
    border: 1px solid #d5e1f5;
    background: #f9fbff;
    border-radius: 999px;
    padding: 8px 12px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-weight: 700;
    color: #37507f;
    cursor: pointer;
}
.settings-theme-pill.is-active {
    border-color: #8ea9e3;
    background: #eaf1ff;
    color: #1f3d79;
}

.settings-actions {
    margin-top: 14px;
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.settings-live-status {
    margin-top: 12px;
    font-size: .84rem;
    font-weight: 700;
    color: #5d739f;
}
.settings-live-status.saving { color: #8a640f; }
.settings-live-status.saved { color: #1f6843; }
.settings-live-status.error { color: #8d2833; }

.settings-alert {
    border-radius: 12px;
    padding: 11px 13px;
    font-weight: 700;
    font-size: .9rem;
    border: 1px solid;
}
.settings-alert-success {
    color: #1f6843;
    background: #eaf9ef;
    border-color: #b9e4c8;
}
.settings-alert-error {
    color: #8d2833;
    background: #ffeff2;
    border-color: #f0bcc5;
}

.settings-switch {
    -webkit-appearance: none;
    appearance: none;
    width: 50px;
    height: 28px;
    border-radius: 999px;
    background: #c7d2ea;
    border: 1px solid #b7c6e5;
    position: relative;
    cursor: pointer;
    transition: all .2s ease;
}
.settings-switch::before {
    content: '';
    width: 20px;
    height: 20px;
    border-radius: 50%;
    position: absolute;
    top: 3px;
    left: 3px;
    background: #ffffff;
    box-shadow: 0 2px 6px rgba(0,0,0,.18);
    transition: transform .2s ease;
}
.settings-switch:checked {
    background: linear-gradient(135deg, var(--ledger-accent) 0%, var(--ledger-accent-strong) 100%);
    border-color: transparent;
}
.settings-switch:checked::before {
    transform: translateX(22px);
}

.settings-theme-pill input[type="radio"] {
    accent-color: var(--ledger-accent);
}

@media (max-width: 980px) {
    .settings-hero {
        flex-direction: column;
        align-items: flex-start;
    }
    .settings-hero-stats {
        justify-content: flex-start;
    }
    .settings-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="premium-wrapper settings-shell">
    <?php if ($passwordSaved): ?>
        <div class="settings-alert settings-alert-success"><i class="fas fa-check-circle"></i> Password updated and stored in database successfully.</div>
    <?php endif; ?>
    <?php if ($errorText !== ''): ?>
        <div class="settings-alert settings-alert-error"><i class="fas fa-triangle-exclamation"></i> <?= htmlspecialchars($errorText, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="activity-hero-full settings-hero">
        <div>
            <h1><i class="fas fa-gear"></i> Settings</h1>
            <p>Manage account security, notifications and theme preferences.</p>
        </div>
        <div class="settings-hero-stats">
            <div class="settings-hero-chip">
                <span>Alerts Enabled</span>
                <strong id="alertsEnabledCount"><?= (int) $enabledAlerts ?>/2</strong>
            </div>
            <div class="settings-hero-chip">
                <span>Theme</span>
                <strong id="themePrefText"><?= htmlspecialchars(ucfirst($prefTheme), ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
        </div>
    </div>

    <div class="settings-grid">
        <div class="settings-card">
            <h3><i class="fas fa-lock"></i> Change Password</h3>
            <p class="settings-subtitle">Use a strong password with at least 8 characters to keep your account secure.</p>
            <form action="../backend/update_pass.php" method="POST">
                <?php csrf_input(); ?>
                <input type="hidden" name="return_to" value="settings.php">
                <div class="settings-field">
                    <label>Current Password</label>
                    <input type="password" name="current_pass" required>
                </div>
                <div class="settings-field">
                    <label>New Password</label>
                    <input type="password" name="new_pass" minlength="8" required>
                </div>
                <div class="settings-field">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_pass" required>
                </div>
                <div class="settings-actions">
                    <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update Password</button>
                </div>
            </form>
        </div>

        <div class="settings-card">
            <h3><i class="fas fa-bell"></i> Notification Preferences</h3>
            <p class="settings-subtitle">Control where you receive updates about notices, salary, and account activity.</p>
            <form action="../backend/update_settings.php" method="POST" id="settingsPrefsForm">
                <?php csrf_input(); ?>
                <div class="settings-option-grid">
                    <label class="settings-option-row settings-live-row">
                        <div>
                            <div class="settings-option-title">Email Notifications</div>
                            <div class="settings-option-caption">Receive updates in your registered mailbox.</div>
                        </div>
                        <input class="settings-switch" type="checkbox" name="notify_email" value="1" <?= $prefEmail ? 'checked' : '' ?>>
                    </label>
                    <label class="settings-option-row settings-live-row">
                        <div>
                            <div class="settings-option-title">System Notifications</div>
                            <div class="settings-option-caption">Show alerts inside the EMS dashboard.</div>
                        </div>
                        <input class="settings-switch" type="checkbox" name="notify_system" value="1" <?= $prefSystem ? 'checked' : '' ?>>
                    </label>
                </div>

                <div class="settings-theme-group">
                    <h4><i class="fas fa-circle-half-stroke"></i> Theme</h4>
                    <div class="settings-theme-options">
                        <label class="settings-theme-pill settings-live-row"><input type="radio" name="theme_pref" value="light" <?= $prefTheme === 'light' ? 'checked' : '' ?>> Light</label>
                        <label class="settings-theme-pill settings-live-row"><input type="radio" name="theme_pref" value="dark" <?= $prefTheme === 'dark' ? 'checked' : '' ?>> Dark</label>
                    </div>
                </div>

                <div class="settings-live-status" id="prefsLiveStatus" aria-live="polite">Live sync is on. Changes are saved automatically.</div>
                <noscript>
                    <div class="settings-actions">
                        <button type="submit" class="btn-submit"><i class="fas fa-floppy-disk"></i> Save Preferences</button>
                    </div>
                </noscript>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    const form = document.getElementById('settingsPrefsForm');
    const status = document.getElementById('prefsLiveStatus');
    const alertsCount = document.getElementById('alertsEnabledCount');
    const themeText = document.getElementById('themePrefText');
    if (!form || !status) return;

    const watchedInputs = form.querySelectorAll('input[name="notify_email"], input[name="notify_system"], input[name="theme_pref"]');
    let timer = null;

    function refreshActiveStates() {
        form.querySelectorAll('.settings-option-row').forEach((row) => {
            const toggle = row.querySelector('input[type="checkbox"]');
            row.classList.toggle('is-active', Boolean(toggle && toggle.checked));
        });
        form.querySelectorAll('.settings-theme-pill').forEach((pill) => {
            const radio = pill.querySelector('input[type="radio"]');
            pill.classList.toggle('is-active', Boolean(radio && radio.checked));
        });
    }

    function setTheme(theme) {
        if (theme === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        } else {
            document.documentElement.removeAttribute('data-theme');
        }
        if (themeText) {
            themeText.textContent = theme.charAt(0).toUpperCase() + theme.slice(1);
        }
    }

    function updateEnabledCount() {
        const enabled = (form.querySelector('input[name="notify_email"]')?.checked ? 1 : 0) +
            (form.querySelector('input[name="notify_system"]')?.checked ? 1 : 0);
        if (alertsCount) alertsCount.textContent = enabled + '/2';
    }

    function setStatus(message, className) {
        status.textContent = message;
        status.classList.remove('saving', 'saved', 'error');
        if (className) status.classList.add(className);
    }

    async function saveLive() {
        const formData = new FormData(form);
        setStatus('Saving changes...', 'saving');
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            const payload = await response.json();
            if (!response.ok || !payload || payload.ok !== true) {
                throw new Error('save_failed');
            }
            setStatus('Live sync is on. Changes are saved automatically.', 'saved');
        } catch (e) {
            setStatus('Could not save. Please retry.', 'error');
        }
    }

    watchedInputs.forEach((input) => {
        input.addEventListener('change', function () {
            if (this.name === 'theme_pref') {
                setTheme(this.value === 'dark' ? 'dark' : 'light');
            }
            updateEnabledCount();
            refreshActiveStates();
            window.clearTimeout(timer);
            timer = window.setTimeout(saveLive, 180);
        });
    });

    updateEnabledCount();
    refreshActiveStates();
})();
</script>

<?php include "footer.php"; ?>
