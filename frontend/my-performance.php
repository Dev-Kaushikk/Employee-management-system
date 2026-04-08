<?php
include "layout.php";
include "../backend/db.php";

$emp_id = (int) ($_SESSION['emp_id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM performance_reviews WHERE emp_id = ? ORDER BY review_date DESC");
$stmt->bind_param("i", $emp_id);
$stmt->execute();
$reviews = $stmt->get_result();

$reviewRows = [];
$ratingSum = 0.0;
$ratingCount = 0;
while ($r = $reviews->fetch_assoc()) {
    $reviewRows[] = $r;
    $rating = (float) ($r['rating'] ?? 0);
    if ($rating > 0) {
        $ratingSum += $rating;
        $ratingCount++;
    }
}

$avgRating = $ratingCount > 0 ? round($ratingSum / $ratingCount, 2) : 0;
$latestRating = isset($reviewRows[0]) ? (float) ($reviewRows[0]['rating'] ?? 0) : 0;

$chartLabels = [];
$chartValues = [];
foreach (array_reverse($reviewRows) as $item) {
    $chartLabels[] = date('M Y', strtotime((string) $item['review_date']));
    $chartValues[] = (float) ($item['rating'] ?? 0);
}
?>

<style>
.perf-page {
    display: grid;
    gap: 10px;
}
.perf-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}
.perf-card {
    background: #fff;
    border: 1px solid #dbe6f8;
    border-radius: 14px;
    padding: 14px;
    box-shadow: 0 8px 18px rgba(16, 42, 104, 0.05);
}
.perf-label {
    font-size: .76rem;
    color: #60749a;
    text-transform: uppercase;
    letter-spacing: .45px;
    margin-bottom: 5px;
    display: block;
}
.perf-value {
    font-size: 1.42rem;
    color: #153973;
    font-weight: 800;
    line-height: 1.1;
}

.perf-chart-shell {
    background: #fff;
    border: 1px solid #dce6f8;
    border-radius: 14px;
    padding: 12px;
}
.perf-chart-wrap {
    height: 230px;
}
.perf-chart-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
}
.perf-chart-head h3 {
    margin: 0;
}
.perf-pill {
    background: #eef4ff;
    color: #2c4f88;
    border: 1px solid #d6e2f8;
    padding: 5px 10px;
    border-radius: 999px;
    font-size: .74rem;
    font-weight: 700;
}

.perf-reviews {
    margin-top: 0;
    display: grid;
    gap: 10px;
}
.perf-reviews-head {
    background: #fff;
    border: 1px solid #dce5f7;
    border-radius: 12px;
    padding: 10px 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.perf-reviews-head strong {
    color: #234272;
}

.perf-review-list {
    display: grid;
    gap: 10px;
}

.perf-review-item {
    background: #ffffff;
    border: 1px solid #dce6f8;
    border-radius: 14px;
    padding: 12px;
    box-shadow: 0 8px 18px rgba(16, 42, 104, 0.05);
}

.perf-review-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
}

.perf-review-cycle {
    color: #1e3e74;
    font-size: 1rem;
    font-weight: 800;
}

.perf-score-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #f0f5ff;
    border: 1px solid #d6e2f8;
    border-radius: 999px;
    padding: 6px 10px;
    color: #234a88;
    font-weight: 800;
    font-size: 0.82rem;
}

.perf-review-comment {
    margin: 0;
    background: #f8fbff;
    border: 1px solid #e1ebfb;
    border-radius: 10px;
    padding: 10px;
    color: #32476f;
    font-style: italic;
}

.perf-review-meta {
    margin-top: 8px;
    font-size: .79rem;
    color: #60749d;
    font-weight: 700;
}

.perf-empty {
    background: #ffffff;
    border: 1px dashed #ccdaf4;
    border-radius: 14px;
    padding: 18px;
    color: #4f678f;
    text-align: center;
}
[data-theme="dark"] .perf-card,
[data-theme="dark"] .perf-chart-shell,
[data-theme="dark"] .perf-reviews-head,
[data-theme="dark"] .perf-review-item,
[data-theme="dark"] .perf-empty {
    background: var(--ledger-card);
    border-color: var(--ledger-border);
    box-shadow: none;
}
[data-theme="dark"] .perf-label,
[data-theme="dark"] .perf-review-meta { color: var(--ledger-muted); }
[data-theme="dark"] .perf-value,
[data-theme="dark"] .perf-reviews-head strong,
[data-theme="dark"] .perf-review-cycle,
[data-theme="dark"] .perf-empty h3,
[data-theme="dark"] .perf-empty p,
[data-theme="dark"] .perf-chart-head h3 { color: var(--ledger-text); }
[data-theme="dark"] .perf-pill,
[data-theme="dark"] .perf-score-chip,
[data-theme="dark"] .perf-review-comment {
    background: var(--ledger-card-alt);
    border-color: var(--ledger-border);
    color: var(--ledger-text);
}

@media (max-width: 1050px) {
    .perf-grid { grid-template-columns: 1fr; }
}
</style>

<div class="premium-wrapper u-inline-383175f5 perf-page">
    <div class="activity-hero-full u-inline-2b13a8d8">
        <div class="hero-left">
            <div class="u-inline-7df4b2b0">
                <i class="fas fa-medal"></i>
            </div>
            <div class="hero-text u-inline-60fa28dd">
                <h1 class="u-inline-2da75ff7">Performance Appraisal</h1>
                <p class="u-inline-77e0d36a">Ratings, trend chart, goals and completed tasks overview.</p>
            </div>
        </div>
    </div>

    <div class="perf-grid">
        <div class="perf-card"><span class="perf-label">Performance Rating</span><div class="perf-value"><?= number_format($latestRating, 2) ?>/5</div></div>
        <div class="perf-card"><span class="perf-label">Average Rating</span><div class="perf-value"><?= number_format($avgRating, 2) ?>/5 <span class="perf-pill" style="margin-left:8px;"><?= count($reviewRows) ?> Review(s)</span></div></div>
    </div>

    <div class="perf-chart-shell">
        <div class="perf-chart-head">
            <h3><i class="fas fa-chart-line"></i> Monthly Performance Chart</h3>
            <span class="perf-pill">Scale: 0 to 5</span>
        </div>
        <div class="perf-chart-wrap">
            <canvas id="performanceChart"></canvas>
        </div>
    </div>

    <?php if (!empty($reviewRows)): ?>
        <div class="perf-reviews">
            <div class="perf-reviews-head">
                <strong>Review History</strong>
                <span class="perf-pill"><?= count($reviewRows) ?> Entries</span>
            </div>
            <div class="perf-review-list">
                <?php foreach($reviewRows as $r): ?>
                <div class="perf-review-item">
                    <div class="perf-review-top">
                        <div class="perf-review-cycle"><?= date('F Y', strtotime((string) $r['review_date'])) ?></div>
                        <span class="perf-score-chip">
                            Score
                            <strong><?= htmlspecialchars((string) $r['rating'], ENT_QUOTES, 'UTF-8') ?>/5</strong>
                        </span>
                    </div>

                    <p class="perf-review-comment">"<?= htmlspecialchars((string) ($r['comments'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"</p>

                    <div class="perf-review-meta">
                        Reviewed by Manager
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="perf-empty">
            <h3>No Appraisals Yet</h3>
            <p>Your performance reviews will appear here once submitted by management.</p>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const perfLabels = <?= json_encode($chartLabels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const perfValues = <?= json_encode($chartValues, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const perfCanvas = document.getElementById('performanceChart');
const isDarkTheme = document.documentElement.hasAttribute('data-theme');
if (perfCanvas && perfLabels.length > 0) {
    new Chart(perfCanvas, {
        type: 'line',
        data: {
            labels: perfLabels,
            datasets: [{
                label: 'Rating',
                data: perfValues,
                borderColor: isDarkTheme ? '#73a2ff' : '#2a62d4',
                backgroundColor: isDarkTheme ? 'rgba(115, 162, 255, 0.2)' : 'rgba(42, 98, 212, 0.16)',
                tension: 0.28,
                fill: true,
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    min: 0,
                    max: 5,
                    ticks: { color: isDarkTheme ? '#b8c7e5' : '#516893' },
                    grid: { color: isDarkTheme ? 'rgba(126, 147, 187, 0.26)' : 'rgba(103, 123, 160, 0.2)' }
                },
                x: {
                    ticks: { color: isDarkTheme ? '#b8c7e5' : '#516893' },
                    grid: { color: isDarkTheme ? 'rgba(126, 147, 187, 0.18)' : 'rgba(103, 123, 160, 0.14)' }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: isDarkTheme ? '#172848' : '#ffffff',
                    titleColor: isDarkTheme ? '#f0f6ff' : '#1a2f57',
                    bodyColor: isDarkTheme ? '#d8e5fb' : '#314a78',
                    borderColor: isDarkTheme ? '#304d7d' : '#d9e5fb',
                    borderWidth: 1
                }
            }
        }
    });
}
</script>

<?php include "footer.php"; ?>
