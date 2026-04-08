<?php
include "layout.php";
include "../backend/db.php";

$search = trim($_GET['search'] ?? '');
$deptFilter = trim($_GET['dept'] ?? '');

$deptRows = [];
$deptResult = $conn->query("SELECT dept_id, dept_name FROM department ORDER BY dept_name ASC");
while ($deptResult && ($deptRow = $deptResult->fetch_assoc())) {
    $deptRows[] = $deptRow;
}

$query = "SELECT e.emp_id,e.emp_name,e.email,e.phone,e.gender,e.dob,e.created_at,
                 e.street,e.city,e.state,e.country,e.pincode,e.employment_type,
                 d.dept_name,e.employment_status,e.designation
          FROM employee e
          LEFT JOIN department d ON e.dept_id=d.dept_id
          WHERE (e.emp_name LIKE CONCAT('%', ?, '%') OR e.email LIKE CONCAT('%', ?, '%'))";

if ($deptFilter !== '' && ctype_digit($deptFilter)) {
    $query .= " AND e.dept_id = ?";
}

$query .= " ORDER BY e.emp_name ASC";
try {
    $stmt = $conn->prepare($query);
    if ($deptFilter !== '' && ctype_digit($deptFilter)) {
        $deptId = (int) $deptFilter;
        $stmt->bind_param("ssi", $search, $search, $deptId);
    } else {
        $stmt->bind_param("ss", $search, $search);
    }
    $stmt->execute();
    $result = $stmt->get_result();
} catch (Throwable $e) {
    $fallbackQuery = "SELECT e.emp_id,e.emp_name,e.email,e.phone,
                             NULL AS gender, NULL AS dob, e.created_at,
                             NULL AS street, NULL AS city, NULL AS state, NULL AS country, NULL AS pincode, NULL AS employment_type,
                             d.dept_name,e.employment_status,e.designation
                      FROM employee e
                      LEFT JOIN department d ON e.dept_id=d.dept_id
                      WHERE (e.emp_name LIKE CONCAT('%', ?, '%') OR e.email LIKE CONCAT('%', ?, '%'))";

    if ($deptFilter !== '' && ctype_digit($deptFilter)) {
        $fallbackQuery .= " AND e.dept_id = ?";
    }
    $fallbackQuery .= " ORDER BY e.emp_name ASC";

    $stmt = $conn->prepare($fallbackQuery);
    if ($deptFilter !== '' && ctype_digit($deptFilter)) {
        $deptId = (int) $deptFilter;
        $stmt->bind_param("ssi", $search, $search, $deptId);
    } else {
        $stmt->bind_param("ss", $search, $search);
    }
    $stmt->execute();
    $result = $stmt->get_result();
}
?>

<div class="premium-wrapper">
    <div class="page-header u-inline-82d42c77">
        <div>
            <h1 class="u-inline-e5ed2fb8"><i class="fas fa-users"></i> Employee List</h1>
            <p class="u-inline-5c2da1ad">Manage and view all employees in your organization</p>
        </div>
        <div class="page-header-actions view-emp-header-actions">
            <button onclick="toggleExportDrawer()" class="btn-add view-emp-export-btn u-inline-82cb2ea0">
                <i class="fas fa-file-csv"></i> Export CSV
            </button>
            <a href="add-employee.php" class="btn-add view-emp-add-btn u-inline-440315e3">
                <i class="fas fa-plus"></i> Add Employee
            </a>
        </div>
    </div>

    <div id="exportDrawer" class="u-inline-29289c50">
        <h3 class="u-inline-ecf4c31c"><i class="fas fa-filter"></i> Select Departments to Export</h3>
        <form action="../backend/export_employees.php" method="POST">
            <?php csrf_input(); ?>
            <div class="u-inline-8da67e89">
                <label class="u-inline-bf59d2af">
                    <input type="checkbox" id="selectAllDepts" onclick="toggleAllCheckboxes(this)" class="dept-checkbox u-inline-504d33ee"> Select All
                </label>
                <?php foreach ($deptRows as $d): ?>
                    <label class="u-inline-d890f8e1">
                        <input type="checkbox" name="dept_ids[]" value="<?= (int) $d['dept_id'] ?>" class="dept-checkbox u-inline-504d33ee">
                        <?= htmlspecialchars((string) $d['dept_name'], ENT_QUOTES, 'UTF-8') ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="u-inline-61860508">
                <button type="submit" class="u-inline-b576c629">Download CSV</button>
                <button type="button" onclick="toggleExportDrawer()" class="u-inline-0e09e246">Cancel</button>
            </div>
        </form>
    </div>

    <div class="controls u-inline-80a8c170">
        <form method="GET">
            <div class="u-inline-dc68fa86">
                <div class="form-group">
                    <label class="u-inline-6a893979">Sort By</label>
                    <select name="sort" class="u-inline-381afbbf" onchange="this.form.submit()">
                        <option value="name">Name (A-Z)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="u-inline-6a893979">Department</label>
                    <select name="dept" class="u-inline-381afbbf" onchange="this.form.submit()">
                        <option value="">All Departments</option>
                        <?php foreach ($deptRows as $d): ?>
                            <option value="<?= (int) $d['dept_id'] ?>" <?= $deptFilter == (string) $d['dept_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string) $d['dept_name'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="u-inline-6a893979">Search</label>
                    <input type="text" name="search" placeholder="Search name or email..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" class="u-inline-381afbbf">
                </div>

                <button type="submit" class="u-inline-265315ea">
                    <i class="fas fa-search"></i> Search
                </button>
            </div>
        </form>
    </div>

    <div class="table-wrapper u-inline-49de27e5 employee-directory-shell">
        <table class="u-inline-91f0dac5 employee-directory-table">
            <thead class="u-inline-e63c4d9b">
                <tr>
                    <th class="u-inline-7db2c6b2">ID</th>
                    <th class="u-inline-7db2c6b2">NAME</th>
                    <th class="u-inline-7db2c6b2">EMAIL</th>
                    <th class="u-inline-7db2c6b2">DEPARTMENT</th>
                    <th class="u-inline-7db2c6b2">STATUS</th>
                    <th class="u-inline-d6aee36c">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php $detailsId = 'emp-details-' . (int) $row['emp_id']; ?>
                    <?php
                        $locationParts = [];
                        $employeeCodeDate = !empty($row['created_at']) ? strtotime((string) $row['created_at']) : time();
                        $employeeDisplayCode = 'EMP' . date('ym', $employeeCodeDate) . str_pad((string) ((int) ($row['emp_id'] ?? 0)), 4, '0', STR_PAD_LEFT);
                        if (!empty($row['city'])) { $locationParts[] = $row['city']; }
                        if (!empty($row['state'])) { $locationParts[] = $row['state']; }
                        if (!empty($row['country'])) { $locationParts[] = $row['country']; }
                        $locationText = $locationParts ? implode(', ', $locationParts) : 'N/A';
                        $postalText = !empty($row['pincode']) ? (string) $row['pincode'] : 'N/A';
                        $addressText = !empty($row['street']) ? (string) $row['street'] : 'N/A';
                    ?>
                    <tr class="u-inline-fa9ee783 employee-row-summary" data-details-id="<?= htmlspecialchars($detailsId, ENT_QUOTES, 'UTF-8') ?>">
                        <td class="u-inline-d87a56e0"><?= htmlspecialchars($employeeDisplayCode, ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="u-inline-722d4a78">
                            <div class="u-inline-7f8dc05e">
                                <div class="u-inline-701982a2"><?= htmlspecialchars(strtoupper(substr((string) $row['emp_name'], 0, 1)), ENT_QUOTES, 'UTF-8') ?></div>
                                <span class="u-inline-54e98388"><?= htmlspecialchars((string) $row['emp_name'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </td>
                        <td class="u-inline-b6f01d5f"><?= htmlspecialchars((string) $row['email'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="u-inline-722d4a78"><span class="u-inline-a15e6e6d"><?= htmlspecialchars((string) ($row['dept_name'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td class="u-inline-722d4a78"><span class="u-inline-e1e6a4be"><?= htmlspecialchars((string) $row['employment_status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td class="u-inline-02936d77">
                            <div class="u-inline-006836f6">
                                <button type="button" class="view-emp-expand-btn" data-target="<?= htmlspecialchars($detailsId, ENT_QUOTES, 'UTF-8') ?>" aria-expanded="false" title="Show details">
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                                <a href="edit-employee.php?id=<?= (int) $row['emp_id'] ?>" class="u-inline-6beb46cc"><i class="fas fa-pen"></i></a>
                                <form action="../backend/delete-employee.php" method="POST" onsubmit="return confirm('Delete this employee?');" class="u-inline-fcd7dda4">
                                    <?php csrf_input(); ?>
                                    <input type="hidden" name="id" value="<?= (int) $row['emp_id'] ?>">
                                    <button type="submit" class="u-inline-ed010e10"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <tr id="<?= htmlspecialchars($detailsId, ENT_QUOTES, 'UTF-8') ?>" class="employee-row-details" hidden>
                        <td colspan="6">
                            <div class="employee-details-collapsible">
                            <div class="employee-details-card">
                                <div class="employee-details-head">
                                    <div class="employee-details-head-left">
                                        <div class="employee-details-avatar">
                                            <?= htmlspecialchars(strtoupper(substr((string) $row['emp_name'], 0, 1)), ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                        <div>
                                            <h5 class="employee-details-name"><?= htmlspecialchars((string) $row['emp_name'], ENT_QUOTES, 'UTF-8') ?></h5>
                                            <p class="employee-details-sub"><?= htmlspecialchars((string) ($row['dept_name'] ?: 'N/A'), ENT_QUOTES, 'UTF-8') ?> • <?= htmlspecialchars((string) ($row['designation'] ?: 'N/A'), ENT_QUOTES, 'UTF-8') ?></p>
                                        </div>
                                    </div>
                                    <div class="employee-details-head-right">
                                        <a href="mailto:<?= htmlspecialchars((string) $row['email'], ENT_QUOTES, 'UTF-8') ?>" class="employee-detail-action" title="Email employee">
                                            <i class="fas fa-envelope"></i>
                                        </a>
                                        <a href="<?= !empty($row['phone']) ? 'tel:' . htmlspecialchars((string) $row['phone'], ENT_QUOTES, 'UTF-8') : '#' ?>" class="employee-detail-action <?= empty($row['phone']) ? 'is-disabled' : '' ?>" title="Call employee">
                                            <i class="fas fa-phone"></i>
                                        </a>
                                    </div>
                                </div>
                                <div class="employee-detail-item">
                                    <span class="employee-detail-label"><i class="fas fa-phone"></i> Phone</span>
                                    <span class="employee-detail-value"><?= htmlspecialchars((string) ($row['phone'] ?: 'N/A'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="employee-detail-item">
                                    <span class="employee-detail-label"><i class="fas fa-briefcase"></i> Designation</span>
                                    <span class="employee-detail-value"><?= htmlspecialchars((string) ($row['designation'] ?: 'N/A'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="employee-detail-item">
                                    <span class="employee-detail-label"><i class="fas fa-user"></i> Gender</span>
                                    <span class="employee-detail-value"><?= htmlspecialchars((string) ($row['gender'] ?: 'N/A'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="employee-detail-item">
                                    <span class="employee-detail-label"><i class="fas fa-cake-candles"></i> Date Of Birth</span>
                                    <span class="employee-detail-value">
                                        <?= !empty($row['dob']) ? htmlspecialchars((string) date('d M Y', strtotime((string) $row['dob'])), ENT_QUOTES, 'UTF-8') : 'N/A' ?>
                                    </span>
                                </div>
                                <div class="employee-detail-item">
                                    <span class="employee-detail-label"><i class="fas fa-id-badge"></i> Employment Type</span>
                                    <span class="employee-detail-value"><?= htmlspecialchars((string) ($row['employment_type'] ?: 'N/A'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="employee-detail-item">
                                    <span class="employee-detail-label"><i class="fas fa-calendar-check"></i> Joined On</span>
                                    <span class="employee-detail-value">
                                        <?= !empty($row['created_at']) ? htmlspecialchars((string) date('d M Y, h:i A', strtotime((string) $row['created_at'])), ENT_QUOTES, 'UTF-8') : 'N/A' ?>
                                    </span>
                                </div>
                                <div class="employee-detail-item">
                                    <span class="employee-detail-label"><i class="fas fa-location-dot"></i> Address</span>
                                    <span class="employee-detail-value"><?= htmlspecialchars($addressText, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="employee-detail-item">
                                    <span class="employee-detail-label"><i class="fas fa-map"></i> Location</span>
                                    <span class="employee-detail-value"><?= htmlspecialchars($locationText, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="employee-detail-item">
                                    <span class="employee-detail-label"><i class="fas fa-mail-bulk"></i> Postal Code</span>
                                    <span class="employee-detail-value"><?= htmlspecialchars($postalText, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="employee-detail-item">
                                    <span class="employee-detail-label"><i class="fas fa-envelope-open-text"></i> Email</span>
                                    <span class="employee-detail-value"><?= htmlspecialchars((string) $row['email'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </div>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function toggleExportDrawer() {
    const d = document.getElementById('exportDrawer');
    d.style.display = (d.style.display === 'none' || d.style.display === '') ? 'block' : 'none';
}
function toggleAllCheckboxes(source) {
    const checkboxes = document.querySelectorAll('.dept-checkbox');
    for (let i = 0; i < checkboxes.length; i++) checkboxes[i].checked = source.checked;
}

document.querySelectorAll('.view-emp-expand-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const targetId = btn.getAttribute('data-target');
        const row = document.getElementById(targetId);
        if (!row) return;
        const collapsible = row.querySelector('.employee-details-collapsible');
        if (!collapsible) return;
        const expanded = btn.getAttribute('aria-expanded') === 'true';

        const finishOpen = function (e) {
            if (e.propertyName !== 'height') return;
            collapsible.style.height = 'auto';
            collapsible.removeEventListener('transitionend', finishOpen);
        };

        const finishClose = function (e) {
            if (e.propertyName !== 'height') return;
            row.hidden = true;
            collapsible.removeEventListener('transitionend', finishClose);
        };

        if (expanded) {
            btn.setAttribute('aria-expanded', 'false');
            btn.classList.remove('is-open');
            collapsible.style.height = collapsible.scrollHeight + 'px';
            void collapsible.offsetHeight;
            collapsible.style.height = '0px';
            collapsible.style.opacity = '0';
            collapsible.style.transform = 'translateY(-6px)';
            collapsible.addEventListener('transitionend', finishClose);
        } else {
            row.hidden = false;
            collapsible.style.height = 'auto';
            const targetHeight = collapsible.scrollHeight;
            collapsible.style.height = '0px';
            collapsible.style.opacity = '0';
            collapsible.style.transform = 'translateY(-6px)';
            void collapsible.offsetHeight;
            requestAnimationFrame(function () {
                collapsible.style.height = targetHeight + 'px';
                collapsible.style.opacity = '1';
                collapsible.style.transform = 'translateY(0)';
            });
            collapsible.addEventListener('transitionend', finishOpen);
            btn.setAttribute('aria-expanded', 'true');
            btn.classList.add('is-open');
        }
    });
});
</script>

<?php include "footer.php"; ?>
