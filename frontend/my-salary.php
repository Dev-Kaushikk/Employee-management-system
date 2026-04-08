<?php
include "layout.php";
include "../backend/db.php";

$emp_id = (int) ($_SESSION['emp_id'] ?? 0);
$salaryStmt = $conn->prepare("SELECT * FROM salary WHERE emp_id = ? ORDER BY year DESC, payment_date DESC");
$salaryStmt->bind_param("i", $emp_id);
$salaryStmt->execute();
$salaries = $salaryStmt->get_result();
?>

<div class="premium-wrapper u-inline-383175f5">
    <div class="activity-hero-full u-inline-38fc9152">
        <div class="hero-left u-inline-bf7c4907">
            <div class="u-inline-bbab7542"><i class="fas fa-file-invoice-dollar"></i></div>
            <div class="hero-text">
                <h1 class="u-inline-2da75ff7">Earnings History</h1>
                <p class="u-inline-77e0d36a">Secure access to your monthly payout statements and summaries.</p>
            </div>
        </div>
        <button onclick="window.print()" class="action-btn-premium u-inline-dd0aa7ed">
            <i class="fas fa-print"></i> PRINT ALL
        </button>
    </div>

    <div class="table-wrapper-premium u-inline-4b139af5">
        <table class="u-inline-91f0dac5">
            <thead class="u-inline-cd532a00">
                <tr>
                    <th class="u-inline-1bb50704">Payment Cycle</th>
                    <th class="u-inline-1bb50704">Status</th>
                    <th class="u-inline-6eca9e72">Amount Received</th>
                    <th class="u-inline-8557e4ef">Payslip</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($s = $salaries->fetch_assoc()): ?>
                    <tr class="u-inline-bd4d1d67">
                        <td class="u-inline-32c16dc4">
                            <div class="u-inline-10814ab2"><?= htmlspecialchars((string) $s['month'], ENT_QUOTES, 'UTF-8') ?> <?= (int) $s['year'] ?></div>
                            <div class="u-inline-173f7ccf">Paid on <?= date('d M, Y', strtotime((string) $s['payment_date'])) ?></div>
                        </td>
                        <td class="u-inline-32c16dc4">
                            <span class="u-inline-8517f853"><?= htmlspecialchars(strtoupper((string) $s['status']), ENT_QUOTES, 'UTF-8') ?></span>
                        </td>
                        <td class="u-inline-cf070eb6">₹<?= number_format((float) ($s['net_salary'] ?? 0), 2) ?></td>
                        <td class="u-inline-ecb23a03">
                            <button onclick="window.print()" class="u-inline-23e23cc1"><i class="fas fa-download"></i></button>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include "footer.php"; ?>
