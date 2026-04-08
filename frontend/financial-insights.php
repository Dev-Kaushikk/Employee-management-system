<?php
include "layout.php";
include "../backend/db.php";

if ($_SESSION['role'] !== 'admin') { header("Location: dashboard.php"); exit; }

// --- DBMS AGGREGATES ---
$currentYear = (int) date('Y');
$annual_expense = $conn->query("SELECT SUM(net_salary) as total FROM salary WHERE year = {$currentYear}")->fetch_assoc()['total'] ?? 0;
$avg_salary = $conn->query("SELECT AVG(basic_salary) as average FROM employee")->fetch_assoc()['average'] ?? 0;

// NEW: Salary Extremes
$max_salary = $conn->query("SELECT MAX(basic_salary) as max_s FROM employee")->fetch_assoc()['max_s'] ?? 0;
$min_salary = $conn->query("SELECT MIN(basic_salary) as min_s FROM employee")->fetch_assoc()['min_s'] ?? 0;

// Relational Aggregation: Dept Name, Total Cost, and Headcount
$dept_stats = $conn->query("SELECT d.dept_name, SUM(e.basic_salary) as cost, COUNT(e.emp_id) as headcount 
                            FROM employee e 
                            JOIN department d ON e.dept_id = d.dept_id 
                            GROUP BY d.dept_name 
                            ORDER BY cost DESC");

$trends = $conn->query("SELECT month, year, SUM(net_salary) as m_total FROM salary GROUP BY year, month ORDER BY year DESC, month DESC LIMIT 6");

$deptRows = [];
if ($dept_stats) {
    while ($row = $dept_stats->fetch_assoc()) {
        $deptRows[] = $row;
    }
}

$trendRows = [];
if ($trends) {
    while ($row = $trends->fetch_assoc()) {
        $trendRows[] = $row;
    }
}

$totalDepartments = count($deptRows);
?>

<div class="page-container holiday-page-wrap activity-wrapper financial-wrapper">
    <div class="activity-hero-full u-inline-22b41f0e">
        <div class="hero-left hero-left-activity u-inline-bf7c4907">
            <div class="hero-text-group">
                <h1 class="u-inline-be99a393"><i class="fas fa-chart-pie"></i> Financial Insights</h1>
                <p class="u-inline-6deeb00d">Simple view of company salary and cost data.</p>
            </div>
        </div>
        <div class="u-inline-d2f77295">Annual Expense <?= (int) $currentYear ?>: ₹<?= number_format((float) $annual_expense, 2) ?></div>
    </div>

    <div class="activity-summary-grid">
        <div class="activity-summary-card">
            <span class="activity-summary-label">Average Salary</span>
            <span class="activity-summary-value">₹<?= number_format($avg_salary, 0) ?></span>
        </div>
        <div class="activity-summary-card">
            <span class="activity-summary-label">Highest Package</span>
            <span class="activity-summary-value">₹<?= number_format($max_salary, 0) ?></span>
        </div>
        <div class="activity-summary-card">
            <span class="activity-summary-label">Lowest Package</span>
            <span class="activity-summary-value">₹<?= number_format($min_salary, 0) ?></span>
        </div>
        <div class="activity-summary-card">
            <span class="activity-summary-label">Total Departments</span>
            <span class="activity-summary-value"><?= (int) $totalDepartments ?></span>
        </div>
    </div>

    <div class="financial-layout-grid">
        <div class="stream-container u-inline-95cfbdc7">
            <div class="financial-card-head">
                <span>Departmental Budget Allocation</span>
                <span class="financial-card-chip">Real-time Data</span>
            </div>
            <table class="financial-table">
                <thead>
                    <tr>
                        <th>DEPARTMENT</th>
                        <th class="is-center">HEADCOUNT</th>
                        <th class="is-right">MONTHLY COST</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($deptRows)): ?>
                        <?php foreach ($deptRows as $d): ?>
                            <tr>
                                <td><?= htmlspecialchars((string) $d['dept_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-center"><span class="headcount-pill"><?= (int) $d['headcount'] ?></span></td>
                                <td class="is-right">₹<?= number_format((float) $d['cost'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="financial-empty">No department salary data available.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="stream-container u-inline-95cfbdc7 financial-timeline-card">
            <h3><i class="fas fa-chart-line"></i> Payout Timeline</h3>
            <?php if (!empty($trendRows)): ?>
                <?php foreach ($trendRows as $t): ?>
                <div class="timeline-item">
                    <div>
                        <div class="timeline-month"><?= htmlspecialchars((string) $t['month'], ENT_QUOTES, 'UTF-8') ?> <?= (int) $t['year'] ?></div>
                        <div class="timeline-status">Paid</div>
                    </div>
                    <div class="timeline-amount">₹<?= number_format((float) $t['m_total'], 2) ?></div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="financial-empty">No payout records available.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>
