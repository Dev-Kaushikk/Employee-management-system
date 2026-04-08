<?php
include "layout.php";
include "../backend/db.php";

if (function_exists('mysqli_report')) {
    mysqli_report(MYSQLI_REPORT_OFF);
}

function holidays_table_exists($conn, $table) {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
        return false;
    }
    $sql = "SHOW TABLES LIKE '" . $conn->real_escape_string($table) . "'";
    $res = $conn->query($sql);
    return $res && $res->num_rows > 0;
}

function holidays_has_column($conn, $table, $column) {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table) || !preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
        return false;
    }
    $col = $conn->real_escape_string($column);
    $sql = "SHOW COLUMNS FROM `$table` LIKE '$col'";
    $res = $conn->query($sql);
    return $res && $res->num_rows > 0;
}

function holidays_bind_dynamic($stmt, $types, &$params) {
    $refs = [];
    $refs[] = &$types;
    foreach ($params as $k => $v) {
        $refs[] = &$params[$k];
    }
    call_user_func_array([$stmt, 'bind_param'], $refs);
}

$isAdmin = (($_SESSION['role'] ?? '') === 'admin');
$pageMessage = '';
$pageError = '';

$holidaysTableExists = holidays_table_exists($conn, 'holidays');

$hasDescription = false;
$hasTypeHolidayType = false;
$hasTypeType = false;
$hasDeptId = false;
$hasDepartment = false;
$hasCountry = false;
$hasCreatedAt = false;

if ($holidaysTableExists) {
    $hasDescription = holidays_has_column($conn, 'holidays', 'description');
    $hasTypeHolidayType = holidays_has_column($conn, 'holidays', 'holiday_type');
    $hasTypeType = holidays_has_column($conn, 'holidays', 'type');
    $hasDeptId = holidays_has_column($conn, 'holidays', 'dept_id');
    $hasDepartment = holidays_has_column($conn, 'holidays', 'department');
    $hasCountry = holidays_has_column($conn, 'holidays', 'country');
    $hasCreatedAt = holidays_has_column($conn, 'holidays', 'created_at');
} else {
    $pageError = 'Holidays table is missing in the database. Create it in your live XAMPP MySQL database to enable this page.';
}

$typeColumn = $hasTypeHolidayType ? 'holiday_type' : ($hasTypeType ? 'type' : '');

$deptRows = [];
try {
    $deptResult = $conn->query("SELECT dept_id, dept_name FROM department ORDER BY dept_name ASC");
    while ($deptResult && ($d = $deptResult->fetch_assoc())) {
        $deptRows[] = $d;
    }
} catch (Throwable $e) {
    $deptRows = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_holiday'])) {
    verify_csrf_or_die();
    if (!$holidaysTableExists) {
        $pageError = 'Cannot add holiday because holidays table is missing.';
    } elseif (!$isAdmin) {
        $pageError = 'Only admins can add holidays.';
    } else {
        $name = trim($_POST['holiday_name'] ?? '');
        $date = trim($_POST['holiday_date'] ?? '');
        $type = trim($_POST['holiday_type'] ?? 'National');
        $description = trim($_POST['description'] ?? '');
        $deptId = trim($_POST['dept_id'] ?? '');
        $country = trim($_POST['country'] ?? 'India');

        $validTypes = ['National', 'Festival', 'Optional'];
        if ($name === '' || $date === '') {
            $pageError = 'Holiday name and date are required.';
        } elseif (!in_array($type, $validTypes, true)) {
            $pageError = 'Invalid holiday type selected.';
        } else {
            $columns = ['holiday_name', 'holiday_date'];
            $values = [$name, $date];
            $types = "ss";

            if ($hasDescription) {
                $columns[] = 'description';
                $values[] = $description;
                $types .= "s";
            }

            if ($typeColumn !== '') {
                $columns[] = $typeColumn;
                $values[] = $type;
                $types .= "s";
            }

            if ($hasDeptId) {
                $deptVal = (ctype_digit($deptId) && (int) $deptId > 0) ? (int) $deptId : null;
                $columns[] = 'dept_id';
                $values[] = $deptVal;
                $types .= "i";
            } elseif ($hasDepartment) {
                $deptNameValue = '';
                if (ctype_digit($deptId) && (int) $deptId > 0) {
                    foreach ($deptRows as $dr) {
                        if ((int) $dr['dept_id'] === (int) $deptId) {
                            $deptNameValue = (string) $dr['dept_name'];
                            break;
                        }
                    }
                }
                $columns[] = 'department';
                $values[] = $deptNameValue;
                $types .= "s";
            }

            if ($hasCountry) {
                $columns[] = 'country';
                $values[] = ($country !== '' ? $country : 'India');
                $types .= "s";
            }

            if ($hasCreatedAt) {
                $columns[] = 'created_at';
                $values[] = date('Y-m-d H:i:s');
                $types .= "s";
            }

            $placeholders = implode(',', array_fill(0, count($columns), '?'));
            $insertSql = "INSERT INTO holidays (" . implode(',', $columns) . ") VALUES ($placeholders)";
            $stmt = $conn->prepare($insertSql);
            if ($stmt) {
                holidays_bind_dynamic($stmt, $types, $values);
                if ($stmt->execute()) {
                    $pageMessage = 'Holiday added successfully.';
                    if (function_exists('logActivity')) {
                        logActivity($conn, (string) ($_SESSION['user'] ?? 'system'), "Added holiday: $name", "holidays");
                    }
                } else {
                    $pageError = 'Could not add holiday. Please try again.';
                }
                $stmt->close();
            } else {
                $pageError = 'Could not prepare holiday insert.';
            }
        }
    }
}

$selectedMonth = trim($_GET['month'] ?? '');
$selectedType = trim($_GET['type'] ?? '');
$selectedDept = trim($_GET['dept'] ?? '');
$viewMode = trim($_GET['view'] ?? 'cards');
if ($viewMode !== 'calendar') {
    $viewMode = 'cards';
}

$currentYear = (int) date('Y');
$calendarMonth = ctype_digit($selectedMonth) ? (int) $selectedMonth : (int) date('n');
if ($calendarMonth < 1 || $calendarMonth > 12) {
    $calendarMonth = (int) date('n');
}

$resultRows = [];
if ($holidaysTableExists) {
    $sql = "SELECT h.*";
    if ($hasDeptId) {
        $sql .= ", d.dept_name AS holiday_dept_name";
    }
    $sql .= " FROM holidays h";
    if ($hasDeptId) {
        $sql .= " LEFT JOIN department d ON h.dept_id = d.dept_id";
    }
    $sql .= " WHERE 1=1";

    $bindTypes = '';
    $bindValues = [];

    if (ctype_digit($selectedMonth) && (int) $selectedMonth >= 1 && (int) $selectedMonth <= 12) {
        $sql .= " AND MONTH(h.holiday_date) = ?";
        $bindTypes .= 'i';
        $bindValues[] = (int) $selectedMonth;
    }

    if ($typeColumn !== '' && in_array($selectedType, ['National', 'Festival', 'Optional'], true)) {
        $sql .= " AND h.`$typeColumn` = ?";
        $bindTypes .= 's';
        $bindValues[] = $selectedType;
    }

    if (ctype_digit($selectedDept) && (int) $selectedDept > 0) {
        if ($hasDeptId) {
            $sql .= " AND h.dept_id = ?";
            $bindTypes .= 'i';
            $bindValues[] = (int) $selectedDept;
        } elseif ($hasDepartment) {
            $selectedDeptName = '';
            foreach ($deptRows as $dr) {
                if ((int) $dr['dept_id'] === (int) $selectedDept) {
                    $selectedDeptName = (string) $dr['dept_name'];
                    break;
                }
            }
            if ($selectedDeptName !== '') {
                $sql .= " AND h.department = ?";
                $bindTypes .= 's';
                $bindValues[] = $selectedDeptName;
            }
        }
    }

    $sql .= " ORDER BY h.holiday_date ASC";

    try {
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            if ($bindTypes !== '') {
                holidays_bind_dynamic($stmt, $bindTypes, $bindValues);
            }
            $stmt->execute();
            $rs = $stmt->get_result();
            while ($rs && ($row = $rs->fetch_assoc())) {
                $resultRows[] = $row;
            }
            $stmt->close();
        }
    } catch (Throwable $e) {
        $resultRows = [];
        if ($pageError === '') {
            $pageError = 'Could not load holidays due to a database configuration issue.';
        }
    }
}

$today = new DateTime('today');
$totalHolidays = count($resultRows);
$upcomingHoliday = null;
$daysUntilNext = null;
$thisMonthCount = 0;
$calendarMap = [];

foreach ($resultRows as $row) {
    $dateRaw = (string) ($row['holiday_date'] ?? '');
    if ($dateRaw === '') {
        continue;
    }
    $holidayDate = DateTime::createFromFormat('Y-m-d', $dateRaw) ?: new DateTime($dateRaw);
    if ((int) $holidayDate->format('n') === (int) date('n') && (int) $holidayDate->format('Y') === $currentYear) {
        $thisMonthCount++;
    }
    if ($holidayDate >= $today && $upcomingHoliday === null) {
        $upcomingHoliday = $row;
        $daysUntilNext = (int) $today->diff($holidayDate)->format('%a');
    }

    if ((int) $holidayDate->format('Y') === $currentYear && (int) $holidayDate->format('n') === $calendarMonth) {
        $dayKey = (int) $holidayDate->format('j');
        if (!isset($calendarMap[$dayKey])) {
            $calendarMap[$dayKey] = [];
        }
        $calendarMap[$dayKey][] = $row;
    }
}

$insightLineA = $thisMonthCount . ' holiday' . ($thisMonthCount === 1 ? '' : 'ies') . ' this month';
$insightLineB = $upcomingHoliday ? ('Next holiday in ' . $daysUntilNext . ' day' . ($daysUntilNext === 1 ? '' : 's')) : 'No upcoming holidays scheduled';

$startOfCalendar = new DateTime(sprintf('%04d-%02d-01', $currentYear, $calendarMonth));
$startWeekday = (int) $startOfCalendar->format('N');
$daysInMonth = (int) $startOfCalendar->format('t');
?>

<div class="page-container holiday-page-wrap">
    <div class="holiday-topbar">
        <div>
            <h1 class="holiday-title"><i class="fas fa-calendar-alt"></i> Holiday Center</h1>
            <p class="holiday-subtitle">Track holidays, plan schedules, and manage observances across your organization.</p>
        </div>
        <?php if ($isAdmin): ?>
            <button type="button" class="holiday-add-btn" id="holidayAddBtn">
                <i class="fas fa-plus"></i> Add Holiday
            </button>
        <?php endif; ?>
    </div>

    <?php if ($pageMessage !== ''): ?>
        <div class="holiday-alert holiday-alert-success"><?= htmlspecialchars($pageMessage, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($pageError !== ''): ?>
        <div class="holiday-alert holiday-alert-error"><?= htmlspecialchars($pageError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="holiday-stats-grid">
        <div class="holiday-stat-card">
            <span class="holiday-stat-label">🎉 Total Holidays</span>
            <span class="holiday-stat-value"><?= (int) $totalHolidays ?></span>
        </div>
        <div class="holiday-stat-card">
            <span class="holiday-stat-label">📅 Upcoming Holiday</span>
            <span class="holiday-stat-value">
                <?php if ($upcomingHoliday): ?>
                    <?= htmlspecialchars((string) ($upcomingHoliday['holiday_name'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?>
                    (<?= date('d M', strtotime((string) $upcomingHoliday['holiday_date'])) ?>)
                <?php else: ?>
                    No upcoming holiday
                <?php endif; ?>
            </span>
        </div>
        <div class="holiday-stat-card">
            <span class="holiday-stat-label">⏳ Days Until Next Holiday</span>
            <span class="holiday-stat-value">
                <?= $daysUntilNext !== null ? ((int) $daysUntilNext . ' days') : 'N/A' ?>
            </span>
        </div>
    </div>

    <div class="holiday-insight-strip">
        <span class="holiday-insight-chip"><i class="fas fa-fire"></i> <?= htmlspecialchars($insightLineA, ENT_QUOTES, 'UTF-8') ?></span>
        <span class="holiday-insight-chip"><i class="fas fa-bolt"></i> <?= htmlspecialchars($insightLineB, ENT_QUOTES, 'UTF-8') ?></span>
    </div>

    <form method="GET" class="holiday-filter-bar">
        <div class="holiday-filter-title">Filter by:</div>
        <div class="holiday-filter-item">
            <label>Month</label>
            <select name="month">
                <option value="">All Months</option>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= ((string) $m === $selectedMonth ? 'selected' : '') ?>>
                        <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="holiday-filter-item">
            <label>Type</label>
            <select name="type">
                <option value="">All Types</option>
                <option value="National" <?= $selectedType === 'National' ? 'selected' : '' ?>>National</option>
                <option value="Festival" <?= $selectedType === 'Festival' ? 'selected' : '' ?>>Festival</option>
                <option value="Optional" <?= $selectedType === 'Optional' ? 'selected' : '' ?>>Optional</option>
            </select>
        </div>
        <div class="holiday-filter-item">
            <label>Department</label>
            <select name="dept">
                <option value="">All Departments</option>
                <?php foreach ($deptRows as $dr): ?>
                    <option value="<?= (int) $dr['dept_id'] ?>" <?= ((string) $dr['dept_id'] === $selectedDept ? 'selected' : '') ?>>
                        <?= htmlspecialchars((string) $dr['dept_name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="holiday-filter-actions">
            <input type="hidden" name="view" value="<?= htmlspecialchars($viewMode, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="holiday-filter-btn"><i class="fas fa-filter"></i> Apply</button>
        </div>
    </form>

    <div class="holiday-view-toggle">
        <span class="holiday-toggle-label">🔘 Toggle:</span>
        <a class="<?= $viewMode === 'cards' ? 'active' : '' ?>" href="?<?= htmlspecialchars(http_build_query(['month' => $selectedMonth, 'type' => $selectedType, 'dept' => $selectedDept, 'view' => 'cards']), ENT_QUOTES, 'UTF-8') ?>">Card View</a>
        <a class="<?= $viewMode === 'calendar' ? 'active' : '' ?>" href="?<?= htmlspecialchars(http_build_query(['month' => $selectedMonth, 'type' => $selectedType, 'dept' => $selectedDept, 'view' => 'calendar']), ENT_QUOTES, 'UTF-8') ?>">Calendar View</a>
    </div>

    <?php if ($viewMode === 'calendar'): ?>
        <div class="holiday-calendar-shell">
            <div class="holiday-calendar-head">
                <h3><?= date('F Y', strtotime(sprintf('%04d-%02d-01', $currentYear, $calendarMonth))) ?></h3>
                <span><?= count($calendarMap) ?> day(s) with holidays</span>
            </div>
            <div class="holiday-calendar-legend">
                <span><i class="dot dot-holiday"></i> Holiday</span>
                <span><i class="dot dot-weekend"></i> Weekend</span>
                <span><i class="dot dot-today"></i> Today</span>
            </div>
            <div class="holiday-calendar-grid holiday-week-header">
                <div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div><div>Sun</div>
            </div>
            <div class="holiday-calendar-grid holiday-days">
                <?php for ($blank = 1; $blank < $startWeekday; $blank++): ?>
                    <div class="holiday-day-cell muted"></div>
                <?php endfor; ?>

                <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
                    <?php
                    $cellDateObj = DateTime::createFromFormat('Y-m-d', sprintf('%04d-%02d-%02d', $currentYear, $calendarMonth, $day));
                    $isTodayCell = $cellDateObj && $cellDateObj->format('Y-m-d') === $today->format('Y-m-d');
                    $isWeekendCell = $cellDateObj && (int) $cellDateObj->format('N') >= 6;
                    $cellClasses = 'holiday-day-cell';
                    if (isset($calendarMap[$day])) {
                        $cellClasses .= ' has-holiday';
                    }
                    if ($isWeekendCell) {
                        $cellClasses .= ' is-weekend';
                    }
                    if ($isTodayCell) {
                        $cellClasses .= ' is-today';
                    }
                    ?>
                    <div class="<?= $cellClasses ?>">
                        <div class="holiday-day-number"><?= $day ?></div>
                        <?php if (isset($calendarMap[$day])): ?>
                            <?php foreach ($calendarMap[$day] as $h): ?>
                                <?php
                                $hType = $typeColumn !== '' ? (string) ($h[$typeColumn] ?? 'National') : 'National';
                                ?>
                                <div class="holiday-day-tag type-<?= strtolower($hType) ?>">
                                    <?= htmlspecialchars((string) ($h['holiday_name'] ?? 'Holiday'), ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="premium-grid holiday-cards-grid">
            <?php foreach ($resultRows as $row): ?>
                <?php
                $hDate = strtotime((string) $row['holiday_date']);
                $holidayDateObj = DateTime::createFromFormat('Y-m-d', (string) $row['holiday_date']) ?: new DateTime((string) $row['holiday_date']);
                $daysRemaining = ($holidayDateObj >= $today) ? (int) $today->diff($holidayDateObj)->format('%a') : null;
                $displayType = $typeColumn !== '' ? (string) ($row[$typeColumn] ?? 'National') : 'National';
                $displayDesc = $hasDescription ? (string) ($row['description'] ?? '') : '';
                if ($displayDesc === '') {
                    $displayDesc = 'Organization holiday schedule update.';
                }

                $deptLabel = 'All Teams';
                if ($hasDeptId && !empty($row['holiday_dept_name'])) {
                    $deptLabel = (string) $row['holiday_dept_name'];
                } elseif ($hasDepartment && !empty($row['department'])) {
                    $deptLabel = (string) $row['department'];
                }

                $countryLabel = $hasCountry && !empty($row['country']) ? (string) $row['country'] : 'India';
                ?>
                <div class="premium-holiday-card holiday-upgraded-card">
                    <div class="p-date-section">
                        <span class="p-month"><?= date('M', $hDate) ?></span>
                        <span class="p-day"><?= date('d', $hDate) ?></span>
                    </div>
                    <div class="p-info-section">
                        <h3><?= htmlspecialchars((string) $row['holiday_name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <div class="holiday-meta-list">
                            <div class="holiday-meta-line">📅 <?= date('d M', $hDate) ?> (<?= date('l', $hDate) ?>)</div>
                            <div class="holiday-meta-line">🏷️ <?= htmlspecialchars($displayType, ENT_QUOTES, 'UTF-8') ?> Holiday</div>
                            <div class="holiday-meta-line">📍 <?= htmlspecialchars($countryLabel, ENT_QUOTES, 'UTF-8') ?></div>
                            <?php if ($deptLabel !== 'All Teams'): ?>
                                <div class="holiday-meta-line">🏢 <?= htmlspecialchars($deptLabel, ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                            <div class="holiday-meta-line">
                                ⏳ <?= $daysRemaining !== null ? ($daysRemaining . ' day' . ($daysRemaining === 1 ? '' : 's') . ' remaining') : 'Already passed' ?>
                            </div>
                            <p class="holiday-card-desc"><?= htmlspecialchars($displayDesc, ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($isAdmin): ?>
<div class="holiday-modal-backdrop" id="holidayModal">
    <div class="holiday-modal-card">
        <div class="holiday-modal-head">
            <h3><i class="fas fa-plus-circle"></i> Add Holiday</h3>
            <button type="button" id="holidayCloseBtn"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="holiday-add-form">
            <?php csrf_input(); ?>
            <input type="hidden" name="add_holiday" value="1">
            <div class="holiday-add-grid">
                <div class="holiday-form-item">
                    <label>Name</label>
                    <input type="text" name="holiday_name" required placeholder="e.g. Independence Day">
                </div>
                <div class="holiday-form-item">
                    <label>Date</label>
                    <input type="date" name="holiday_date" required>
                </div>
                <div class="holiday-form-item">
                    <label>Type</label>
                    <select name="holiday_type" required>
                        <option value="National">National</option>
                        <option value="Festival">Festival</option>
                        <option value="Optional">Optional</option>
                    </select>
                </div>
                <div class="holiday-form-item">
                    <label>Department (Optional)</label>
                    <select name="dept_id">
                        <option value="">All Departments</option>
                        <?php foreach ($deptRows as $dr): ?>
                            <option value="<?= (int) $dr['dept_id'] ?>">
                                <?= htmlspecialchars((string) $dr['dept_name'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="holiday-form-item">
                    <label>Country</label>
                    <input type="text" name="country" placeholder="India" value="India">
                </div>
                <div class="holiday-form-item full">
                    <label>Description</label>
                    <textarea name="description" rows="3" placeholder="Add a short note for this holiday"></textarea>
                </div>
            </div>
            <div class="holiday-form-actions">
                <button type="button" class="secondary" id="holidayCancelBtn">Cancel</button>
                <button type="submit" class="primary"><i class="fas fa-save"></i> Save Holiday</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
(function () {
    const modal = document.getElementById('holidayModal');
    const openBtn = document.getElementById('holidayAddBtn');
    const closeBtn = document.getElementById('holidayCloseBtn');
    const cancelBtn = document.getElementById('holidayCancelBtn');

    if (!modal || !openBtn || !closeBtn || !cancelBtn) return;

    function closeModal() {
        modal.classList.remove('show');
        document.body.classList.remove('holiday-modal-open');
    }
    function openModal() {
        modal.classList.add('show');
        document.body.classList.add('holiday-modal-open');
    }

    openBtn.addEventListener('click', openModal);
    closeBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });
})();
</script>

<?php include "footer.php"; ?>
