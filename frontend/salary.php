<?php
include "layout.php";
include "../backend/db.php";

$selectedMonth = trim($_GET['month'] ?? "");
$selectedYear = trim($_GET['year'] ?? "");
$selectedEmpId = (int) ($_GET['emp_id'] ?? 0);
$validMonths = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
];
$hasMonth = in_array($selectedMonth, $validMonths, true);
$hasYear = ctype_digit($selectedYear) && strlen($selectedYear) === 4;
$isCycleSelected = $hasMonth && $hasYear;

$isEmployee = (($_SESSION['role'] ?? '') === 'employee');
$employeeId = (int) ($_SESSION['emp_id'] ?? 0);
if ($isEmployee && $employeeId <= 0) {
    header('Location: employee-dashboard.php');
    exit;
}

$showPayslipView = $isCycleSelected && ($isEmployee || $selectedEmpId > 0);
$backHref = 'salary.php';
if ($isCycleSelected && !$isEmployee && $selectedEmpId > 0) {
    $backHref = 'salary.php?month=' . urlencode($selectedMonth) . '&year=' . (int) $selectedYear;
}

if ($isEmployee) {
    $cyclesStmt = $conn->prepare("
        SELECT month, year, COUNT(*) AS total_employees, SUM(net_salary) AS total_disbursed
        FROM salary
        WHERE emp_id = ?
        GROUP BY year, month
        ORDER BY year DESC, month DESC
    ");
    $cyclesStmt->bind_param("i", $employeeId);
    $cyclesStmt->execute();
    $cyclesQuery = $cyclesStmt->get_result();

    $latestSalaryStmt = $conn->prepare("SELECT net_salary, payment_date FROM salary WHERE emp_id = ? ORDER BY year DESC, payment_date DESC LIMIT 1");
    $latestSalaryStmt->bind_param("i", $employeeId);
    $latestSalaryStmt->execute();
    $latestSalary = $latestSalaryStmt->get_result()->fetch_assoc();
} else {
    $cyclesQuery = $conn->query("
        SELECT month, year, COUNT(*) AS total_employees, SUM(net_salary) AS total_disbursed
        FROM salary
        GROUP BY year, month
        ORDER BY year DESC, month DESC
    ");
}
?>

<style>
.salary-summary-cards {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
    margin: 0 0 16px;
}
.salary-summary-card {
    background: #fff;
    border: 1px solid #dce5f7;
    border-radius: 14px;
    padding: 14px;
    box-shadow: 0 8px 20px rgba(16, 42, 104, 0.06);
}
.salary-summary-card .label {
    font-size: 0.8rem;
    text-transform: uppercase;
    color: #61759d;
}
.salary-summary-card .value {
    margin-top: 6px;
    font-size: 1.2rem;
    font-weight: 800;
    color: #163a75;
}
[data-theme="dark"] .salary-summary-card {
    background: var(--ledger-card);
    border-color: var(--ledger-border);
    box-shadow: none;
}
[data-theme="dark"] .salary-summary-card .label {
    color: var(--ledger-muted);
}
[data-theme="dark"] .salary-summary-card .value {
    color: var(--ledger-text);
}
.payslip-print-area {
    background:
        radial-gradient(1200px 400px at 110% -20%, rgba(80, 136, 255, 0.18), transparent 55%),
        radial-gradient(800px 300px at -10% 120%, rgba(24, 78, 169, 0.14), transparent 50%),
        #ffffff;
    border-radius: 20px;
    border: 1px solid #d8deec;
    box-shadow: 0 20px 40px rgba(14, 30, 77, 0.12);
    overflow: hidden;
}
.payslip-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 22px;
    padding: 24px;
    background:
        radial-gradient(1000px 260px at -5% -80%, rgba(255, 255, 255, 0.22), transparent 55%),
        linear-gradient(125deg, #0e2a67, #1d4fae 58%, #3873dc);
    color: #ffffff;
}
.payslip-brand {
    display: flex;
    align-items: center;
    gap: 14px;
}
.payslip-brand-content {
    padding: 0;
    background: transparent;
    border: 0;
}
.payslip-brand-badge {
    width: 46px;
    height: 46px;
    border-radius: 13px;
    display: grid;
    place-items: center;
    background: rgba(255, 255, 255, 0.16);
    border: 1px solid rgba(255, 255, 255, 0.32);
    font-size: 1.05rem;
}
.payslip-brand h2 {
    margin: 0;
    font-size: 1.32rem;
    letter-spacing: 0.2px;
    color: #ffffff !important;
    text-shadow: 0 1px 2px rgba(0, 0, 0, 0.22);
    font-weight: 800;
    line-height: 1.2;
}
.payslip-brand p {
    margin: 0;
    font-size: 0.93rem;
    color: #f5f9ff !important;
    text-shadow: 0 1px 2px rgba(0, 0, 0, 0.18);
    line-height: 1.35;
}
.payslip-brand-tag {
    opacity: 1;
    font-weight: 700;
    margin-top: 2px !important;
}
.payslip-brand-sub {
    opacity: 1;
    color: #eaf1ff !important;
    margin-top: 4px !important;
}
.payslip-meta {
    display: grid;
    gap: 8px;
    min-width: 320px;
}
.meta-chip {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 8px 10px;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.13);
    border: 1px solid rgba(255, 255, 255, 0.22);
    font-size: 0.88rem;
}
.meta-chip span {
    opacity: 0.9;
}
.meta-chip strong {
    font-weight: 700;
    text-align: right;
}
.payslip-body {
    padding: 22px;
}
.payslip-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 16px;
    margin-bottom: 16px;
}
.payslip-card {
    border: 1px solid #dfe6f6;
    border-radius: 14px;
    overflow: hidden;
    background: #ffffff;
    box-shadow: 0 8px 18px rgba(16, 42, 104, 0.05);
}
.payslip-card h3 {
    margin: 0;
    padding: 11px 14px;
    background: linear-gradient(180deg, #f5f8ff, #eef3ff);
    color: #1a356c;
    font-size: 0.96rem;
    letter-spacing: 0.2px;
}
.payslip-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 9px 14px;
    border-top: 1px solid #edf2fb;
    font-size: 0.93rem;
    color: #243554;
}
.payslip-row strong {
    color: #102b5e;
}
.payslip-row.total {
    background: #f7faff;
    font-weight: 700;
}
.payslip-net {
    margin-top: 18px;
    border: 1px solid #c8d7f6;
    border-radius: 14px;
    padding: 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: #10295b;
    background: linear-gradient(135deg, #eef4ff, #f8fbff);
}
.payslip-net .amount {
    font-size: 1.42rem;
    font-weight: 800;
    color: #0e3174;
}
.payslip-signature {
    margin-top: 28px;
    display: grid;
    grid-template-columns: 1fr;
    gap: 24px;
}
.sig-box {
    padding-top: 22px;
    border-top: 1px dashed #b9c7e3;
    color: #2e436d;
    font-size: 0.9rem;
}
.payslip-actions {
    display: flex;
    justify-content: center;
    margin-top: 20px;
    padding-top: 8px;
    border-top: 1px dashed #c5d2ea;
    gap: 10px;
}
.payslip-actions .action-btn-premium {
    min-width: 180px;
    justify-content: center;
}
[data-theme="dark"] .payslip-print-area {
    background: var(--ledger-card);
    border-color: var(--ledger-border);
}
[data-theme="dark"] .payslip-card,
[data-theme="dark"] .payslip-net {
    background: var(--ledger-card-alt);
    border-color: var(--ledger-border);
    box-shadow: none;
}
[data-theme="dark"] .payslip-card h3,
[data-theme="dark"] .payslip-row.total {
    background: color-mix(in srgb, var(--ledger-card-alt) 88%, #0a1222 12%);
    color: var(--ledger-text);
}
[data-theme="dark"] .payslip-row,
[data-theme="dark"] .payslip-row strong,
[data-theme="dark"] .payslip-net,
[data-theme="dark"] .payslip-net .amount,
[data-theme="dark"] .sig-box {
    color: var(--ledger-text);
    border-color: var(--ledger-border);
}

@media (max-width: 900px) {
    .salary-summary-cards {
        grid-template-columns: 1fr;
    }
    .payslip-header {
        flex-direction: column;
        align-items: flex-start;
    }
    .payslip-meta {
        width: 100%;
        min-width: 0;
    }
    .payslip-actions {
        justify-content: stretch;
    }
    .payslip-actions .action-btn-premium {
        width: 100%;
    }
}

@media print {
    body * {
        visibility: hidden;
    }
    .payslip-print-area,
    .payslip-print-area * {
        visibility: visible;
    }
    .payslip-print-area {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        border: 0;
        box-shadow: none;
    }
    .no-print {
        display: none !important;
    }
    .payslip-body {
        padding: 14px;
    }
    .payslip-card {
        box-shadow: none;
    }
}
</style>

<div class="page-container holiday-page-wrap salary-container salary-history-wrap">
    <div class="activity-hero-full u-inline-2b13a8d8">
        <div class="hero-left hero-left-activity u-inline-bf7c4907">
            <div class="hero-text">
                <h1 class="u-inline-b71d2496"><i class="fas fa-vault"></i> Salary History</h1>
                <p class="u-inline-f5ea0b80">View monthly salary records.</p>
            </div>
        </div>
        <?php if ($isCycleSelected): ?>
            <a href="<?= htmlspecialchars($backHref, ENT_QUOTES, 'UTF-8') ?>" class="action-btn-premium u-inline-4028425d">
                <i class="fas fa-arrow-left"></i> Back to Months
            </a>
        <?php endif; ?>
    </div>

    <?php if (!$isCycleSelected): ?>
        <?php if ($isEmployee): ?>
            <div class="salary-summary-cards">
                <div class="salary-summary-card">
                    <div class="label">Current Salary</div>
                    <div class="value">₹<?= number_format((float) ($latestSalary['net_salary'] ?? 0), 2) ?></div>
                </div>
                <div class="salary-summary-card">
                    <div class="label">Last Paid Date</div>
                    <div class="value"><?= !empty($latestSalary['payment_date']) ? htmlspecialchars(date('d M Y', strtotime((string) $latestSalary['payment_date'])), ENT_QUOTES, 'UTF-8') : 'N/A' ?></div>
                </div>
            </div>
        <?php endif; ?>
        <div class="u-inline-834f9c1c salary-cycle-grid">
            <?php while ($cycle = $cyclesQuery->fetch_assoc()): ?>
                <a href="salary.php?month=<?= urlencode((string) $cycle['month']) ?>&year=<?= (int) $cycle['year'] ?>" class="u-inline-8354e9b3">
                    <div class="folder-card u-inline-d7cc3fd3 salary-cycle-card">
                        <div class="u-inline-b1e994b6"><i class="fas fa-folder-closed"></i></div>
                        <div class="u-inline-107dad9b"><?= htmlspecialchars((string) $cycle['month'], ENT_QUOTES, 'UTF-8') ?> <?= (int) $cycle['year'] ?></div>
                        <div class="u-inline-6c5ef328">Processed for <?= (int) $cycle['total_employees'] ?> Employees</div>
                        <div class="u-inline-98e04e97">
                            <span class="u-inline-37428813">₹<?= number_format((float) ($cycle['total_disbursed'] ?? 0), 2) ?></span>
                            <span class="u-inline-6fa5882c"><?= $isEmployee ? 'View Payslip' : 'View List' ?> <i class="fas fa-arrow-right"></i></span>
                        </div>
                    </div>
                </a>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <?php
        $yearValue = (int) $selectedYear;
        if ($showPayslipView):
            $targetEmpId = $isEmployee ? $employeeId : $selectedEmpId;
            $payslipStmt = $conn->prepare("
                SELECT
                    s.*, e.emp_name, e.email, e.department, e.designation,
                    e.created_at,
                    e.hra, e.medical, e.transport, e.phone_bill, e.internet,
                    e.pf, e.tax, e.insurance, e.life_insurance
                FROM salary s
                JOIN employee e ON s.emp_id = e.emp_id
                WHERE s.month = ? AND s.year = ? AND s.emp_id = ?
                ORDER BY s.payment_date DESC
                LIMIT 1
            ");
            $payslipStmt->bind_param("sii", $selectedMonth, $yearValue, $targetEmpId);
            $payslipStmt->execute();
            $payslip = $payslipStmt->get_result()->fetch_assoc();
        ?>
            <?php if ($payslip): ?>
                <?php
                $basicSalary = (float) ($payslip['basic_salary'] ?? 0);
                $hra = (float) ($payslip['hra'] ?? 0);
                $medical = (float) ($payslip['medical'] ?? 0);
                $transport = (float) ($payslip['transport'] ?? 0);
                $phoneBill = (float) ($payslip['phone_bill'] ?? 0);
                $internet = (float) ($payslip['internet'] ?? 0);
                $pf = (float) ($payslip['pf'] ?? 0);
                $tax = (float) ($payslip['tax'] ?? 0);
                $insurance = (float) ($payslip['insurance'] ?? 0);
                $lifeInsurance = (float) ($payslip['life_insurance'] ?? 0);
                $totalAllowances = (float) ($payslip['total_allowances'] ?? 0);
                $totalDeductions = (float) ($payslip['total_deductions'] ?? 0);
                $netSalary = (float) ($payslip['net_salary'] ?? 0);
                $grossSalary = $basicSalary + $totalAllowances;
                $employeeCodeDate = !empty($payslip['created_at']) ? strtotime((string) $payslip['created_at']) : time();
                $employeeCode = 'EMP' . date('ym', $employeeCodeDate) . str_pad((string) ((int) ($payslip['emp_id'] ?? 0)), 4, '0', STR_PAD_LEFT);
                $payslipNumber = 'PS-' . $employeeCode . '-' . strtoupper(substr((string) $payslip['month'], 0, 3)) . '-' . (int) $payslip['year'];
                ?>

                <div class="payslip-print-area">
                    <div class="payslip-header">
                        <div class="payslip-brand">
                            <div class="payslip-brand-badge"><i class="fas fa-file-signature"></i></div>
                            <div class="payslip-brand-content">
                                <h2>EMS Payroll</h2>
                                <p class="payslip-brand-tag">Official Salary Payslip</p>
                                <p class="payslip-brand-sub">Cycle: <?= htmlspecialchars((string) $payslip['month'], ENT_QUOTES, 'UTF-8') ?> <?= (int) $payslip['year'] ?></p>
                            </div>
                        </div>
                        <div class="payslip-meta">
                            <div class="meta-chip">
                                <span>Payslip No</span>
                                <strong><?= htmlspecialchars($payslipNumber, ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                            <div class="meta-chip">
                                <span>Payment Date</span>
                                <strong><?= htmlspecialchars((string) $payslip['payment_date'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                            <div class="meta-chip">
                                <span>Status</span>
                                <strong><?= htmlspecialchars((string) $payslip['status'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="payslip-body">
                        <div class="payslip-grid">
                            <div class="payslip-card">
                                <h3>Employee Details</h3>
                                <div class="payslip-row"><span>Employee ID</span><strong><?= htmlspecialchars($employeeCode, ENT_QUOTES, 'UTF-8') ?></strong></div>
                                <div class="payslip-row"><span>Name</span><strong><?= htmlspecialchars((string) $payslip['emp_name'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                                <div class="payslip-row"><span>Email</span><strong><?= htmlspecialchars((string) $payslip['email'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                                <div class="payslip-row"><span>Department</span><strong><?= htmlspecialchars((string) $payslip['department'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                                <div class="payslip-row"><span>Designation</span><strong><?= htmlspecialchars((string) $payslip['designation'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                            </div>

                            <div class="payslip-card">
                                <h3>Earnings Breakdown</h3>
                                <div class="payslip-row"><span>Basic Salary</span><strong>₹<?= number_format($basicSalary, 2) ?></strong></div>
                                <div class="payslip-row"><span>House Rent Allowance (HRA)</span><strong>₹<?= number_format($hra, 2) ?></strong></div>
                                <div class="payslip-row"><span>Medical Allowance</span><strong>₹<?= number_format($medical, 2) ?></strong></div>
                                <div class="payslip-row"><span>Transport Allowance</span><strong>₹<?= number_format($transport, 2) ?></strong></div>
                                <div class="payslip-row"><span>Phone Bill Allowance</span><strong>₹<?= number_format($phoneBill, 2) ?></strong></div>
                                <div class="payslip-row"><span>Internet Allowance</span><strong>₹<?= number_format($internet, 2) ?></strong></div>
                                <div class="payslip-row total"><span>Total Allowances</span><strong>₹<?= number_format($totalAllowances, 2) ?></strong></div>
                                <div class="payslip-row total"><span>Gross Salary</span><strong>₹<?= number_format($grossSalary, 2) ?></strong></div>
                            </div>
                        </div>

                        <div class="payslip-grid">
                            <div class="payslip-card">
                                <h3>Deductions Breakdown</h3>
                                <div class="payslip-row"><span>Provident Fund (PF)</span><strong>₹<?= number_format($pf, 2) ?></strong></div>
                                <div class="payslip-row"><span>Tax</span><strong>₹<?= number_format($tax, 2) ?></strong></div>
                                <div class="payslip-row"><span>Insurance</span><strong>₹<?= number_format($insurance, 2) ?></strong></div>
                                <div class="payslip-row"><span>Life Insurance</span><strong>₹<?= number_format($lifeInsurance, 2) ?></strong></div>
                                <div class="payslip-row total"><span>Total Deductions</span><strong>₹<?= number_format($totalDeductions, 2) ?></strong></div>
                            </div>

                            <div class="payslip-card">
                                <h3>Payment Summary</h3>
                                <div class="payslip-row"><span>Pay Period</span><strong><?= htmlspecialchars((string) $payslip['month'], ENT_QUOTES, 'UTF-8') ?> <?= (int) $payslip['year'] ?></strong></div>
                                <div class="payslip-row"><span>Payment Date</span><strong><?= htmlspecialchars((string) $payslip['payment_date'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                                <div class="payslip-row"><span>Payroll Status</span><strong><?= htmlspecialchars((string) $payslip['status'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                                <div class="payslip-row"><span>Total Earnings</span><strong>₹<?= number_format($grossSalary, 2) ?></strong></div>
                                <div class="payslip-row"><span>Total Deductions</span><strong>₹<?= number_format($totalDeductions, 2) ?></strong></div>
                                <div class="payslip-row total"><span>Net Pay</span><strong>₹<?= number_format($netSalary, 2) ?></strong></div>
                            </div>
                        </div>

                        <div class="payslip-net">
                            <span>Final Net Salary Credited</span>
                            <span class="amount">₹<?= number_format($netSalary, 2) ?></span>
                        </div>

                        <div class="payslip-signature">
                            <div class="sig-box">Employee Signature</div>
                            <div class="sig-box">Authorized Signatory (HR/Finance)</div>
                        </div>

                        <div class="payslip-actions no-print">
                            <button type="button" onclick="downloadPayslipPdf()" class="action-btn-premium" id="downloadPayslipBtn">
                                <i class="fas fa-download"></i> Download Payslip
                            </button>
                            <button type="button" onclick="window.print()" class="action-btn-premium">
                                <i class="fas fa-print"></i> Print Payslip
                            </button>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="table-wrapper-premium u-inline-90d97246">
                    <table class="u-inline-91f0dac5">
                        <tbody>
                            <tr class="u-inline-bd4d1d67">
                                <td class="u-inline-4176aecb">No payslip found for <?= htmlspecialchars($selectedMonth . ' ' . $selectedYear, ENT_QUOTES, 'UTF-8') ?>.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="table-wrapper-premium u-inline-90d97246">
                <table class="u-inline-91f0dac5">
                    <thead class="u-inline-e63c4d9b">
                        <tr>
                            <th class="u-inline-dbd935be">Employee</th>
                            <th class="u-inline-dbd935be">Payment Date</th>
                            <th class="u-inline-946effb1">Net Amount</th>
                            <th class="u-inline-946effb1">Payslip</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $listStmt = $conn->prepare("
                        SELECT s.*, e.emp_name
                        FROM salary s
                        JOIN employee e ON s.emp_id = e.emp_id
                        WHERE s.month = ? AND s.year = ?
                        ORDER BY e.emp_name ASC
                    ");
                    $listStmt->bind_param("si", $selectedMonth, $yearValue);
                    $listStmt->execute();
                    $list = $listStmt->get_result();

                    while ($row = $list->fetch_assoc()):
                    ?>
                        <tr class="u-inline-bd4d1d67">
                            <td class="u-inline-59dfeef0"><div class="u-inline-65807fd6"><?= htmlspecialchars((string) $row['emp_name'], ENT_QUOTES, 'UTF-8') ?></div></td>
                            <td class="u-inline-4176aecb"><?= htmlspecialchars((string) $row['payment_date'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="u-inline-4159b68d">₹<?= number_format((float) ($row['net_salary'] ?? 0), 2) ?></td>
                            <td class="u-inline-4176aecb">
                                <a href="salary.php?month=<?= urlencode($selectedMonth) ?>&year=<?= $yearValue ?>&emp_id=<?= (int) $row['emp_id'] ?>" class="u-inline-6fa5882c">View Payslip</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script>
async function downloadPayslipPdf() {
    const payslipNode = document.querySelector('.payslip-print-area');
    const downloadBtn = document.getElementById('downloadPayslipBtn');
    if (!payslipNode || !window.jspdf || !window.html2canvas) {
        return;
    }

    const originalText = downloadBtn ? downloadBtn.innerHTML : '';
    if (downloadBtn) {
        downloadBtn.disabled = true;
        downloadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Preparing...';
    }

    try {
        const cloned = payslipNode.cloneNode(true);
        cloned.style.width = payslipNode.offsetWidth + 'px';
        cloned.style.background = '#ffffff';
        cloned.querySelectorAll('.no-print').forEach(function (el) { el.remove(); });

        const tempWrapper = document.createElement('div');
        tempWrapper.style.position = 'fixed';
        tempWrapper.style.left = '-10000px';
        tempWrapper.style.top = '0';
        tempWrapper.style.zIndex = '-1';
        tempWrapper.appendChild(cloned);
        document.body.appendChild(tempWrapper);

        const canvas = await window.html2canvas(cloned, {
            scale: 2,
            useCORS: true,
            backgroundColor: '#ffffff'
        });

        document.body.removeChild(tempWrapper);

        const imgData = canvas.toDataURL('image/png');
        const pdf = new window.jspdf.jsPDF('p', 'pt', 'a4');
        const pageWidth = pdf.internal.pageSize.getWidth();
        const pageHeight = pdf.internal.pageSize.getHeight();
        const imgWidth = pageWidth - 24;
        const imgHeight = (canvas.height * imgWidth) / canvas.width;

        let yPosition = 12;
        if (imgHeight <= pageHeight - 24) {
            pdf.addImage(imgData, 'PNG', 12, yPosition, imgWidth, imgHeight);
        } else {
            let remainingHeight = imgHeight;
            let sourceY = 0;
            const scaleFactor = canvas.width / imgWidth;
            const pageContentHeight = pageHeight - 24;

            while (remainingHeight > 0) {
                const sliceHeight = Math.min(pageContentHeight, remainingHeight);
                const sliceCanvas = document.createElement('canvas');
                sliceCanvas.width = canvas.width;
                sliceCanvas.height = Math.floor(sliceHeight * scaleFactor);
                const ctx = sliceCanvas.getContext('2d');
                ctx.drawImage(
                    canvas,
                    0,
                    Math.floor(sourceY * scaleFactor),
                    canvas.width,
                    sliceCanvas.height,
                    0,
                    0,
                    canvas.width,
                    sliceCanvas.height
                );
                const sliceData = sliceCanvas.toDataURL('image/png');
                pdf.addImage(sliceData, 'PNG', 12, 12, imgWidth, sliceHeight);
                remainingHeight -= sliceHeight;
                sourceY += sliceHeight;
                if (remainingHeight > 0) {
                    pdf.addPage();
                }
            }
        }

        const payslipNoNode = document.querySelector('.meta-chip strong');
        const safeName = payslipNoNode ? payslipNoNode.textContent.replace(/[^A-Za-z0-9\-]/g, '_') : 'payslip';
        pdf.save(safeName + '.pdf');
    } catch (error) {
        console.error(error);
        alert('Unable to download payslip right now. Please try again.');
    } finally {
        if (downloadBtn) {
            downloadBtn.disabled = false;
            downloadBtn.innerHTML = originalText;
        }
    }
}
</script>

<?php include "footer.php"; ?>
