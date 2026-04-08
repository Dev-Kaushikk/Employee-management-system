<?php
include "layout.php";
include "../backend/db.php";

if (($_SESSION['role'] ?? '') !== 'employee') {
    header("Location: dashboard.php");
    exit;
}

$priorityFilter = strtoupper(trim($_GET['priority'] ?? 'ALL'));
$dateFrom = trim($_GET['from'] ?? '');
$dateTo = trim($_GET['to'] ?? '');
$searchTerm = trim($_GET['q'] ?? '');

$where = [];
$params = [];
$types = '';

if ($dateFrom !== '') {
    $where[] = 'DATE(created_at) >= ?';
    $types .= 's';
    $params[] = $dateFrom;
}
if ($dateTo !== '') {
    $where[] = 'DATE(created_at) <= ?';
    $types .= 's';
    $params[] = $dateTo;
}

$priorityCase = "CASE
    WHEN LOWER(CONCAT(title, ' ', content)) REGEXP 'urgent|critical|immediate' THEN 'HIGH'
    WHEN LOWER(CONCAT(title, ' ', content)) REGEXP 'important|attention|soon' THEN 'MEDIUM'
    ELSE 'LOW'
END";

if (in_array($priorityFilter, ['HIGH', 'MEDIUM', 'LOW'], true)) {
    $where[] = "$priorityCase = ?";
    $types .= 's';
    $params[] = $priorityFilter;
}

if ($searchTerm !== '') {
    $where[] = '(title LIKE ? OR content LIKE ? OR posted_by LIKE ?)';
    $types .= 'sss';
    $searchLike = '%' . $searchTerm . '%';
    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchLike;
}

$sql = "SELECT id, title, content, posted_by, created_at, $priorityCase AS priority_level FROM notices";
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY created_at DESC';

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$notices = $stmt->get_result();

$noticeRows = [];
$highCount = 0;
$mediumCount = 0;
$lowCount = 0;
while ($row = $notices->fetch_assoc()) {
    $priority = strtoupper((string) ($row['priority_level'] ?? 'LOW'));
    if ($priority === 'HIGH') {
        $highCount++;
    } elseif ($priority === 'MEDIUM') {
        $mediumCount++;
    } else {
        $lowCount++;
    }
    $noticeRows[] = $row;
}
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&display=swap');

.notice-page-grid { display: grid; gap: 8px; }
.notice-page-grid .activity-hero-full {
    background: linear-gradient(135deg, #0b2155, #163f93);
    margin-bottom: 8px !important;
}
.notice-page-grid .activity-hero-full h1,
.notice-page-grid .activity-hero-full p {
    color: #ffffff;
}
.notice-page-grid .activity-hero-full p {
    opacity: 0.92;
}
.notice-filter-card {
    background: #ffffff;
    border: 1px solid #dbe5f6;
    border-radius: 12px;
    padding: 14px;
}
.notice-filter-grid {
    display: grid;
    grid-template-columns: 1.35fr 1fr 1fr 1fr auto auto;
    gap: 10px;
    align-items: end;
}
.notice-filter-field {
    display: flex;
    flex-direction: column;
}
.notice-filter-card label {
    display: block;
    margin-bottom: 6px;
    color: #5d729a;
    font-size: 0.82rem;
    font-weight: 600;
    font-family: 'Space Grotesk', 'Inter', sans-serif;
}
.notice-filter-card input,
.notice-filter-card select {
    font-family: 'Space Grotesk', 'Inter', sans-serif;
    font-size: 0.92rem;
    letter-spacing: 0.2px;
    background: #f8fbff;
    border: 1px solid #d6e2f5;
    height: 44px;
}
.notice-filter-card input:focus,
.notice-filter-card select:focus {
    border-color: #6f84e5;
    box-shadow: 0 0 0 2px rgba(85, 110, 230, 0.15);
}
.notice-reset-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 44px;
    border-radius: 8px;
    border: 1px solid #d6deee;
    background: #f6f8fc;
    color: #274880;
    padding: 0 14px;
    text-decoration: none;
    font-weight: 700;
    font-family: 'Space Grotesk', 'Inter', sans-serif;
}
.notice-filter-action {
    display: flex;
    align-items: flex-start;
    height: 100%;
    padding-top: 28px;
}
.notice-filter-card .btn-submit {
    height: 44px;
    font-family: 'Space Grotesk', 'Inter', sans-serif;
    font-weight: 700;
    letter-spacing: 0.2px;
    margin: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.notice-stream {
    display: grid;
    gap: 12px;
}
.notice-card {
    background: #fff;
    border: 1px solid #dbe5f6;
    border-left-width: 5px;
    border-radius: 12px;
    padding: 14px;
}
.notice-card.high { border-left-color: #dc3545; }
.notice-card.medium { border-left-color: #e4a019; }
.notice-card.low { border-left-color: #2da56a; }

.notice-card-top {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    align-items: flex-start;
}
.notice-title {
    margin: 0;
    color: #1b3567;
    font-size: 1.02rem;
    line-height: 1.3;
}
.notice-content {
    margin: 8px 0 0;
    color: #2f456f;
    line-height: 1.5;
}
.notice-priority {
    display: inline-flex;
    align-items: center;
    padding: 4px 9px;
    border-radius: 999px;
    font-weight: 800;
    font-size: .72rem;
    letter-spacing: 0.4px;
}
.notice-priority.high { background: #ffe9ec; color: #91263a; }
.notice-priority.medium { background: #fff5e5; color: #8d5f09; }
.notice-priority.low { background: #e9f8ef; color: #1f6a35; }
.notice-meta {
    margin-top: 10px;
    color: #62769c;
    font-size: .83rem;
}
.notice-summary-strip {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 2px;
}
.notice-summary-pill {
    background: #f8fbff;
    border: 1px solid #dbe5f6;
    border-radius: 999px;
    padding: 6px 12px;
    font-size: 0.8rem;
    color: #2d4f89;
    font-weight: 700;
}
.notice-empty {
    background: #fff;
    border: 1px dashed #cdd9f0;
    border-radius: 14px;
    padding: 18px;
    color: #4a628f;
}

/* Keep row rhythm close to leave-management stream cards */
.notice-row {
    border-radius: 12px;
    padding: 14px;
}
[data-theme="dark"] .notice-filter-card,
[data-theme="dark"] .notice-card,
[data-theme="dark"] .notice-empty,
[data-theme="dark"] .notice-summary-pill {
    background: var(--ledger-card);
    border-color: var(--ledger-border);
}
[data-theme="dark"] .notice-filter-card label,
[data-theme="dark"] .notice-meta,
[data-theme="dark"] .notice-content,
[data-theme="dark"] .notice-empty { color: var(--ledger-muted); }
[data-theme="dark"] .notice-title,
[data-theme="dark"] .notice-summary-pill,
[data-theme="dark"] .notice-priority,
[data-theme="dark"] .notice-reset-btn { color: var(--ledger-text); }
[data-theme="dark"] .notice-filter-card input,
[data-theme="dark"] .notice-filter-card select,
[data-theme="dark"] .notice-reset-btn {
    background: var(--ledger-card-alt);
    border-color: var(--ledger-border);
}
[data-theme="dark"] .notice-priority.high { background: color-mix(in srgb, #dc3545 26%, transparent); color: #ffb8c2; }
[data-theme="dark"] .notice-priority.medium { background: color-mix(in srgb, #e4a019 28%, transparent); color: #ffd88f; }
[data-theme="dark"] .notice-priority.low { background: color-mix(in srgb, #2da56a 26%, transparent); color: #97e7bd; }

@media (max-width: 1020px) {
    .notice-filter-grid { grid-template-columns: 1fr 1fr; }
    .notice-filter-action { padding-top: 0; }
}
@media (max-width: 700px) {
    .notice-filter-grid { grid-template-columns: 1fr; }
    .notice-filter-action { padding-top: 0; }
}
</style>

<div class="page-container holiday-page-wrap premium-wrapper notice-page-grid">
    <div class="activity-hero-full">
        <div class="hero-left hero-left-activity">
            <div class="hero-text-group">
                <h1><i class="fas fa-bullhorn"></i> Notices & Announcements</h1>
                <p>All company updates in one place with date and importance filters.</p>
            </div>
        </div>
        <div class="hero-right">
            <span class="total-pill">Live Board</span>
        </div>
    </div>

    <div class="notice-summary-strip">
        <span class="notice-summary-pill">Total: <?= count($noticeRows) ?></span>
        <span class="notice-summary-pill">High: <?= $highCount ?></span>
        <span class="notice-summary-pill">Medium: <?= $mediumCount ?></span>
        <span class="notice-summary-pill">Low: <?= $lowCount ?></span>
    </div>

    <form class="notice-filter-card" method="GET">
        <div class="notice-filter-grid">
            <div class="notice-filter-field">
                <label>Search</label>
                <input type="text" id="noticeSearchInput" name="q" value="<?= htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8') ?>" placeholder="Search title, content, poster..." autocomplete="off">
            </div>
            <div class="notice-filter-field">
                <label>Priority</label>
                <select name="priority" id="noticePriorityInput">
                    <option value="ALL" <?= $priorityFilter === 'ALL' ? 'selected' : '' ?>>All</option>
                    <option value="HIGH" <?= $priorityFilter === 'HIGH' ? 'selected' : '' ?>>High</option>
                    <option value="MEDIUM" <?= $priorityFilter === 'MEDIUM' ? 'selected' : '' ?>>Medium</option>
                    <option value="LOW" <?= $priorityFilter === 'LOW' ? 'selected' : '' ?>>Low</option>
                </select>
            </div>
            <div class="notice-filter-field">
                <label>From Date</label>
                <input type="date" name="from" id="noticeFromInput" value="<?= htmlspecialchars($dateFrom, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="notice-filter-field">
                <label>To Date</label>
                <input type="date" name="to" id="noticeToInput" value="<?= htmlspecialchars($dateTo, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="notice-filter-action">
                <button type="submit" class="btn-submit"><i class="fas fa-filter"></i> Apply Filters</button>
            </div>
            <div class="notice-filter-action">
                <a href="notices.php" class="notice-reset-btn"><i class="fas fa-rotate-left"></i>&nbsp;Reset</a>
            </div>
        </div>
    </form>

    <?php if (empty($noticeRows)): ?>
        <div class="notice-empty">
            <strong>No announcements found.</strong><br>
            Try changing the date range or priority filter.
        </div>
    <?php else: ?>
        <div class="modern-stream notice-stream">
        <div class="stream-header-info">
            <span>All Notices</span>
            <span>Newest First</span>
        </div>
        <?php foreach ($noticeRows as $n): ?>
            <?php $priority = strtolower((string) ($n['priority_level'] ?? 'low')); ?>
            <?php
                $searchBlob = strtolower(trim(
                    (string) ($n['title'] ?? '') . ' ' .
                    (string) ($n['content'] ?? '') . ' ' .
                    (string) ($n['posted_by'] ?? '')
                ));
                $noticeDate = date('Y-m-d', strtotime((string) ($n['created_at'] ?? 'now')));
            ?>
            <div
                class="notice-card notice-row <?= htmlspecialchars($priority, ENT_QUOTES, 'UTF-8') ?>"
                data-priority="<?= htmlspecialchars(strtoupper($priority), ENT_QUOTES, 'UTF-8') ?>"
                data-date="<?= htmlspecialchars($noticeDate, ENT_QUOTES, 'UTF-8') ?>"
                data-search="<?= htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8') ?>"
            >
                <div class="notice-card-top">
                    <h3 class="notice-title"><?= htmlspecialchars((string) $n['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <span class="notice-priority <?= htmlspecialchars($priority, ENT_QUOTES, 'UTF-8') ?>">
                        <?= strtoupper($priority) ?>
                    </span>
                </div>
                <p class="notice-content"><?= nl2br(htmlspecialchars((string) ($n['content'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></p>
                <div class="notice-meta">
                    Posted by <?= htmlspecialchars((string) ($n['posted_by'] ?? 'admin'), ENT_QUOTES, 'UTF-8') ?> on <?= date('d M Y, h:i A', strtotime((string) ($n['created_at'] ?? 'now'))) ?>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
(function () {
    const searchInput = document.getElementById('noticeSearchInput');
    const priorityInput = document.getElementById('noticePriorityInput');
    const fromInput = document.getElementById('noticeFromInput');
    const toInput = document.getElementById('noticeToInput');
    const rows = Array.from(document.querySelectorAll('.notice-row'));
    const emptyState = document.querySelector('.notice-empty');

    if (!rows.length || !searchInput || !priorityInput || !fromInput || !toInput) {
        return;
    }

    function passDateRange(itemDate, fromDate, toDate) {
        if (fromDate && itemDate < fromDate) return false;
        if (toDate && itemDate > toDate) return false;
        return true;
    }

    function applyLiveFilter() {
        const query = searchInput.value.trim().toLowerCase();
        const priority = priorityInput.value.toUpperCase();
        const fromDate = fromInput.value;
        const toDate = toInput.value;
        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowPriority = (row.dataset.priority || '').toUpperCase();
            const rowDate = row.dataset.date || '';
            const rowSearch = (row.dataset.search || '').toLowerCase();

            const matchesQuery = query === '' || rowSearch.includes(query);
            const matchesPriority = priority === 'ALL' || rowPriority === priority;
            const matchesDate = passDateRange(rowDate, fromDate, toDate);

            const isVisible = matchesQuery && matchesPriority && matchesDate;
            row.style.display = isVisible ? '' : 'none';
            if (isVisible) visibleCount++;
        });

        if (emptyState) {
            emptyState.style.display = visibleCount === 0 ? '' : 'none';
        }
    }

    searchInput.addEventListener('input', applyLiveFilter);
    priorityInput.addEventListener('change', applyLiveFilter);
    fromInput.addEventListener('change', applyLiveFilter);
    toInput.addEventListener('change', applyLiveFilter);
})();
</script>

<?php include "footer.php"; ?>
