<?php
include "layout.php";
include "../backend/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$employees = [];
$empQuery = "
SELECT emp_id, emp_name, department, designation, employment_type, created_at, basic_salary, hra, medical, transport, phone_bill, internet,
       pf, tax, insurance, life_insurance
FROM employee
WHERE employment_status != 'Resigned'
ORDER BY emp_name
";
$empResult = mysqli_query($conn, $empQuery);

if ($empResult) {
    while ($empRow = mysqli_fetch_assoc($empResult)) {
        $employees[] = $empRow;
    }
}

$currentMonth = date('F');
$currentYear = (int) date('Y');
$today = date('Y-m-d');
?>

<div class="page-header">
    <div class="page-header-content">
        <h1><i class="fas fa-file-invoice-dollar"></i> Generate Salary</h1>
        <p>Create or update monthly salary records for employees</p>
    </div>
    <div class="page-header-actions">
        <button type="button" class="header-search-toggle" onclick="toggleEmployeeSearchPanel()">
            <i class="fas fa-search"></i>
            Search
        </button>
    </div>
</div>

<div class="employee-search-drawer is-hidden" id="employee_search_drawer">
    <div class="search-panel search-panel-drawer">
        <div class="search-panel-input-wrap">
            <input
                type="text"
                id="employee_search"
                placeholder="Search employee code, ID, department, designation, type, or name"
                autocomplete="off"
                oninput="onEmployeeSearchInput(false)"
                onkeydown="onEmployeeSearchKeydown(event)"
            >
            <button type="button" class="search-action-btn" onclick="performEmployeeSearch()">
                <i class="fas fa-search"></i>
                Search
            </button>
            <button type="button" class="search-clear-btn" onclick="clearEmployeeSearch()">Clear</button>
        </div>
    </div>
</div>

<div class="form-container">
    <?php if (isset($_GET['success'])): ?>
        <div class="status-message success-message">Salary record generated successfully.</div>
    <?php elseif (isset($_GET['updated'])): ?>
        <div class="status-message success-message">Salary record already existed and was updated.</div>
    <?php elseif (isset($_GET['error'])): ?>
        <div class="status-message error-message"><?php echo htmlspecialchars($_GET['error']); ?></div>
    <?php endif; ?>

    <form action="../backend/generate_salary.php" method="POST">
        <?php csrf_input(); ?>
        <div class="form-section">
            <div class="employee-search-results is-hidden" id="employee_search_results">
                <div class="employee-search-head">Matching Employees</div>
                <div class="employee-search-cards" id="employee_search_cards"></div>
            </div>

            <div class="salary-details-body" id="salary_details_body">
                <div class="section-head-with-search">
                    <div class="section-head-title">
                        <h3><i class="fas fa-user-tie"></i> Salary Details</h3>
                        <span>Choose filters or find an employee instantly</span>
                    </div>
                </div>

                <div class="form-grid" id="salary_filters_block">
                    <div class="form-group">
                        <label>Department <span class="required-star">*</span></label>
                        <select id="filter_department" required onchange="onDepartmentChange()">
                            <option value="">Select Department</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Designation <span class="required-star">*</span></label>
                        <select id="filter_designation" required disabled onchange="onDesignationChange()">
                            <option value="">Select Designation</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Type <span class="required-star">*</span></label>
                        <select id="filter_type" required disabled onchange="onTypeChange()">
                            <option value="">Select Type</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Employee Name <span class="required-star">*</span></label>
                        <select name="emp_id" id="emp_id" required disabled onchange="updatePreview()">
                            <option value="">Select Employee</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Month <span class="required-star">*</span></label>
                        <select name="month" required>
                            <?php
                            $months = [
                                'January', 'February', 'March', 'April', 'May', 'June',
                                'July', 'August', 'September', 'October', 'November', 'December'
                            ];
                            foreach ($months as $month) {
                                $selected = ($month === $currentMonth) ? 'selected' : '';
                                echo '<option value="' . $month . '" ' . $selected . '>' . $month . '</option>';
                            }
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Year <span class="required-star">*</span></label>
                        <input type="number" name="year" min="2000" max="2100" value="<?php echo $currentYear; ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Payment Date <span class="required-star">*</span></label>
                        <input type="date" name="payment_date" value="<?php echo $today; ?>" required>
                    </div>

                    <div class="form-group form-group-full-width">
                        <label>Status <span class="required-star">*</span></label>
                        <select name="status" required>
                            <option value="Pending">Pending</option>
                            <option value="Paid">Paid</option>
                            <option value="Overdue">Overdue</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-section" id="salary_preview_section">
            <h3><i class="fas fa-calculator"></i> Salary Preview</h3>
            <div class="salary-grid">
                <div class="salary-column allowances">
                    <h4><i class="fas fa-plus-circle"></i> Earnings</h4>
                    <div class="salary-item"><span class="salary-label">Basic</span><span class="salary-value" id="pv_basic">₹0.00</span></div>
                    <div class="salary-item"><span class="salary-label">HRA</span><span class="salary-value" id="pv_hra">₹0.00</span></div>
                    <div class="salary-item"><span class="salary-label">Medical</span><span class="salary-value" id="pv_medical">₹0.00</span></div>
                    <div class="salary-item"><span class="salary-label">Transport</span><span class="salary-value" id="pv_transport">₹0.00</span></div>
                    <div class="salary-item"><span class="salary-label">Phone Bill</span><span class="salary-value" id="pv_phone">₹0.00</span></div>
                    <div class="salary-item"><span class="salary-label">Internet</span><span class="salary-value" id="pv_internet">₹0.00</span></div>
                    <div class="salary-item emphasis"><span class="salary-label">Total Allowances</span><span class="salary-value" id="pv_allowances">₹0.00</span></div>
                    <div class="salary-item emphasis"><span class="salary-label">Gross Earnings</span><span class="salary-value" id="pv_gross">₹0.00</span></div>
                </div>

                <div class="salary-column deductions">
                    <h4><i class="fas fa-minus-circle"></i> Deductions</h4>
                    <div class="salary-item"><span class="salary-label">Provident Fund (PF)</span><span class="salary-value" id="pv_pf">₹0.00</span></div>
                    <div class="salary-item"><span class="salary-label">Tax</span><span class="salary-value" id="pv_tax">₹0.00</span></div>
                    <div class="salary-item"><span class="salary-label">Insurance</span><span class="salary-value" id="pv_insurance">₹0.00</span></div>
                    <div class="salary-item"><span class="salary-label">Life Insurance</span><span class="salary-value" id="pv_life">₹0.00</span></div>
                    <div class="salary-item emphasis"><span class="salary-label">Total Deductions</span><span class="salary-value" id="pv_deductions">₹0.00</span></div>
                    <div class="salary-item"><span class="salary-label">Deduction %</span><span class="salary-value" id="pv_deduction_percent">0.00%</span></div>
                </div>
            </div>

            <div class="salary-insights">
                <div class="insight-card">
                    <span class="insight-title">Gross Monthly</span>
                    <span class="insight-value" id="pv_gross_insight">₹0.00</span>
                </div>
                <div class="insight-card">
                    <span class="insight-title">Total Deductions</span>
                    <span class="insight-value" id="pv_deductions_insight">₹0.00</span>
                </div>
                <div class="insight-card">
                    <span class="insight-title">Net Annual Projection</span>
                    <span class="insight-value" id="pv_annual">₹0.00</span>
                </div>
            </div>

            <div class="total-salary">
                <span class="label">Net Monthly Salary</span>
                <span class="value" id="pv_net">₹0.00</span>
            </div>
        </div>

        <div class="button-group" id="salary_action_group">
            <button type="submit" class="btn-submit"><i class="fas fa-file-invoice-dollar"></i> Generate Salary</button>
        </div>
    </form>
</div>

<script>
const employees = <?php echo json_encode($employees, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

function formatCurrency(value) {
    return '₹' + Number(value).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function formatEmployeeDisplayId(emp) {
    const numericId = Number(emp.emp_id || 0);
    const baseDate = emp.created_at ? new Date(emp.created_at) : new Date();
    const validDate = Number.isNaN(baseDate.getTime()) ? new Date() : baseDate;
    const year = String(validDate.getFullYear()).slice(-2);
    const month = String(validDate.getMonth() + 1).padStart(2, '0');
    return 'EMP' + year + month + String(numericId).padStart(4, '0');
}

function resetPreview() {
    document.getElementById('pv_basic').textContent = formatCurrency(0);
    document.getElementById('pv_hra').textContent = formatCurrency(0);
    document.getElementById('pv_medical').textContent = formatCurrency(0);
    document.getElementById('pv_transport').textContent = formatCurrency(0);
    document.getElementById('pv_phone').textContent = formatCurrency(0);
    document.getElementById('pv_internet').textContent = formatCurrency(0);
    document.getElementById('pv_allowances').textContent = formatCurrency(0);
    document.getElementById('pv_gross').textContent = formatCurrency(0);
    document.getElementById('pv_pf').textContent = formatCurrency(0);
    document.getElementById('pv_tax').textContent = formatCurrency(0);
    document.getElementById('pv_insurance').textContent = formatCurrency(0);
    document.getElementById('pv_life').textContent = formatCurrency(0);
    document.getElementById('pv_deductions').textContent = formatCurrency(0);
    document.getElementById('pv_deduction_percent').textContent = '0.00%';
    document.getElementById('pv_gross_insight').textContent = formatCurrency(0);
    document.getElementById('pv_deductions_insight').textContent = formatCurrency(0);
    document.getElementById('pv_annual').textContent = formatCurrency(0);
    document.getElementById('pv_net').textContent = formatCurrency(0);
}

function setSelectOptions(selectId, values, placeholder) {
    const select = document.getElementById(selectId);
    select.innerHTML = '';

    const defaultOption = document.createElement('option');
    defaultOption.value = '';
    defaultOption.textContent = placeholder;
    select.appendChild(defaultOption);

    values.forEach(function (value) {
        const option = document.createElement('option');
        option.value = value;
        option.textContent = value;
        select.appendChild(option);
    });
}

function uniqueSorted(values) {
    return Array.from(new Set(values.filter(function (v) {
        return v && v.trim() !== '';
    }))).sort(function (a, b) {
        return a.localeCompare(b);
    });
}

function initFilters() {
    const departments = uniqueSorted(employees.map(function (emp) {
        return emp.department || '';
    }));
    setSelectOptions('filter_department', departments, 'Select Department');
}

function onDepartmentChange() {
    const department = document.getElementById('filter_department').value;
    const designationSelect = document.getElementById('filter_designation');
    const typeSelect = document.getElementById('filter_type');
    const employeeSelect = document.getElementById('emp_id');

    setSelectOptions('filter_designation', [], 'Select Designation');
    setSelectOptions('filter_type', [], 'Select Type');
    setSelectOptions('emp_id', [], 'Select Employee');

    designationSelect.disabled = !department;
    typeSelect.disabled = true;
    employeeSelect.disabled = true;
    resetPreview();

    if (!department) {
        return;
    }

    const designations = uniqueSorted(
        employees
            .filter(function (emp) {
                return (emp.department || '') === department;
            })
            .map(function (emp) {
                return emp.designation || '';
            })
    );
    setSelectOptions('filter_designation', designations, 'Select Designation');
}

function onDesignationChange() {
    const department = document.getElementById('filter_department').value;
    const designation = document.getElementById('filter_designation').value;
    const typeSelect = document.getElementById('filter_type');
    const employeeSelect = document.getElementById('emp_id');

    setSelectOptions('filter_type', [], 'Select Type');
    setSelectOptions('emp_id', [], 'Select Employee');

    typeSelect.disabled = !designation;
    employeeSelect.disabled = true;
    resetPreview();

    if (!department || !designation) {
        return;
    }

    const types = uniqueSorted(
        employees
            .filter(function (emp) {
                return (emp.department || '') === department && (emp.designation || '') === designation;
            })
            .map(function (emp) {
                return emp.employment_type || '';
            })
    );
    setSelectOptions('filter_type', types, 'Select Type');
}

function onTypeChange() {
    const department = document.getElementById('filter_department').value;
    const designation = document.getElementById('filter_designation').value;
    const type = document.getElementById('filter_type').value;
    const employeeSelect = document.getElementById('emp_id');

    setSelectOptions('emp_id', [], 'Select Employee');
    employeeSelect.disabled = !type;
    resetPreview();

    if (!department || !designation || !type) {
        return;
    }

    const filteredEmployees = employees.filter(function (emp) {
        return (emp.department || '') === department
            && (emp.designation || '') === designation
            && (emp.employment_type || '') === type;
    });

    filteredEmployees.forEach(function (emp) {
        const option = document.createElement('option');
        option.value = Number(emp.emp_id);
        option.textContent = emp.emp_name;
        option.dataset.basic = parseFloat(emp.basic_salary || 0);
        option.dataset.hra = parseFloat(emp.hra || 0);
        option.dataset.medical = parseFloat(emp.medical || 0);
        option.dataset.transport = parseFloat(emp.transport || 0);
        option.dataset.phone = parseFloat(emp.phone_bill || 0);
        option.dataset.internet = parseFloat(emp.internet || 0);
        option.dataset.pf = parseFloat(emp.pf || 0);
        option.dataset.tax = parseFloat(emp.tax || 0);
        option.dataset.insurance = parseFloat(emp.insurance || 0);
        option.dataset.life = parseFloat(emp.life_insurance || 0);
        employeeSelect.appendChild(option);
    });
}

function updatePreview() {
    const employeeSelect = document.getElementById('emp_id');
    const selected = employeeSelect.options[employeeSelect.selectedIndex];

    if (!selected || !selected.value) {
        resetPreview();
        return;
    }

    const basic = parseFloat(selected.dataset.basic || 0);
    const hra = parseFloat(selected.dataset.hra || 0);
    const medical = parseFloat(selected.dataset.medical || 0);
    const transport = parseFloat(selected.dataset.transport || 0);
    const phone = parseFloat(selected.dataset.phone || 0);
    const internet = parseFloat(selected.dataset.internet || 0);
    const allowances = hra + medical + transport + phone + internet;

    const pf = parseFloat(selected.dataset.pf || 0);
    const tax = parseFloat(selected.dataset.tax || 0);
    const insurance = parseFloat(selected.dataset.insurance || 0);
    const life = parseFloat(selected.dataset.life || 0);
    const deductions = pf + tax + insurance + life;

    const gross = basic + allowances;
    const net = gross - deductions;
    const annualNet = net * 12;
    const deductionPercent = gross > 0 ? ((deductions / gross) * 100) : 0;

    document.getElementById('pv_basic').textContent = formatCurrency(basic);
    document.getElementById('pv_hra').textContent = formatCurrency(hra);
    document.getElementById('pv_medical').textContent = formatCurrency(medical);
    document.getElementById('pv_transport').textContent = formatCurrency(transport);
    document.getElementById('pv_phone').textContent = formatCurrency(phone);
    document.getElementById('pv_internet').textContent = formatCurrency(internet);
    document.getElementById('pv_allowances').textContent = formatCurrency(allowances);
    document.getElementById('pv_gross').textContent = formatCurrency(gross);
    document.getElementById('pv_pf').textContent = formatCurrency(pf);
    document.getElementById('pv_tax').textContent = formatCurrency(tax);
    document.getElementById('pv_insurance').textContent = formatCurrency(insurance);
    document.getElementById('pv_life').textContent = formatCurrency(life);
    document.getElementById('pv_deductions').textContent = formatCurrency(deductions);
    document.getElementById('pv_deduction_percent').textContent = deductionPercent.toFixed(2) + '%';
    document.getElementById('pv_gross_insight').textContent = formatCurrency(gross);
    document.getElementById('pv_deductions_insight').textContent = formatCurrency(deductions);
    document.getElementById('pv_annual').textContent = formatCurrency(annualNet);
    document.getElementById('pv_net').textContent = formatCurrency(net);
}

function selectEmployeeFromSearch(empId) {
    const selectedEmployee = employees.find(function (emp) {
        return Number(emp.emp_id) === Number(empId);
    });

    if (!selectedEmployee) {
        return;
    }

    const departmentSelect = document.getElementById('filter_department');
    const designationSelect = document.getElementById('filter_designation');
    const typeSelect = document.getElementById('filter_type');
    const employeeSelect = document.getElementById('emp_id');

    departmentSelect.value = selectedEmployee.department || '';
    onDepartmentChange();

    designationSelect.value = selectedEmployee.designation || '';
    onDesignationChange();

    typeSelect.value = selectedEmployee.employment_type || '';
    onTypeChange();

    employeeSelect.value = String(selectedEmployee.emp_id);
    updatePreview();

    document.getElementById('employee_search').value = selectedEmployee.emp_name || '';
    document.getElementById('employee_search_results').style.display = 'none';
    setSearchMode(false);
}

function clearEmployeeSearch() {
    document.getElementById('employee_search').value = '';
    document.getElementById('employee_search_results').style.display = 'none';
    document.getElementById('employee_search_cards').innerHTML = '';
    setSearchMode(false);
}

function toggleEmployeeSearchPanel(forceOpen) {
    const drawer = document.getElementById('employee_search_drawer');
    if (!drawer) {
        return;
    }

    const shouldOpen = typeof forceOpen === 'boolean' ? forceOpen : true;

    drawer.style.display = shouldOpen ? 'block' : 'none';

    if (shouldOpen) {
        const input = document.getElementById('employee_search');
        if (input) {
            input.focus();
        }
    }
}

function onEmployeeSearchKeydown(event) {
    if (event.key === 'Enter') {
        event.preventDefault();
        performEmployeeSearch();
    }
}

function performEmployeeSearch() {
    const query = document.getElementById('employee_search').value.trim();
    if (!query) {
        clearEmployeeSearch();
        return;
    }

    toggleEmployeeSearchPanel(true);
    setSearchMode(true);
    renderEmployeeSearchResults(query, true);
}

function onEmployeeSearchInput(autoShowResults) {
    const query = document.getElementById('employee_search').value.trim();
    const resultsContainer = document.getElementById('employee_search_results');
    const resultsCards = document.getElementById('employee_search_cards');

    if (!query) {
        resultsContainer.style.display = 'none';
        resultsCards.innerHTML = '';
        setSearchMode(false);
        return;
    }

    toggleEmployeeSearchPanel(true);
    setSearchMode(true);

    renderEmployeeSearchResults(query, autoShowResults !== false);
}

function renderEmployeeSearchResults(query, forceShow) {
    const resultsContainer = document.getElementById('employee_search_results');
    const resultsCards = document.getElementById('employee_search_cards');
    const tokens = String(query).trim().toLowerCase().split(/\s+/).filter(function (token) {
        return token !== '';
    });

    const matches = employees.filter(function (emp) {
        const displayId = formatEmployeeDisplayId(emp).toLowerCase();
        const searchableText = [
            String(emp.emp_id || ''),
            displayId,
            emp.department || '',
            emp.designation || '',
            emp.employment_type || '',
            emp.emp_name || ''
        ].join(' ').toLowerCase();

        return tokens.every(function (token) {
            return searchableText.includes(token);
        });
    }).slice(0, 20);

    if (matches.length === 0) {
        resultsCards.innerHTML = '<div class="search-empty">No matching employees found.</div>';
        resultsContainer.style.display = 'block';
        setSearchMode(true);
        return;
    }

    resultsCards.innerHTML = '';
    matches.forEach(function (emp) {
        const formattedId = formatEmployeeDisplayId(emp);
        const initials = getEmployeeInitials(emp.emp_name || '');
        const card = document.createElement('div');
        card.className = 'employee-match-card';
        card.innerHTML = ''
            + '<div class="employee-match-avatar">' + escapeHtml(initials) + '</div>'
            + '<div class="employee-match-top">'
            + '<span class="employee-chip chip-primary">' + escapeHtml(formattedId) + '</span>'
            + '<span class="employee-chip">' + escapeHtml(emp.employment_type || '-') + '</span>'
            + '</div>'
            + '<div class="employee-match-name">' + escapeHtml(emp.emp_name || '-') + '</div>'
            + '<div class="employee-match-meta">'
            + '<span><strong>Department:</strong> ' + escapeHtml(emp.department || '-') + '</span>'
            + '<span><strong>Designation:</strong> ' + escapeHtml(emp.designation || '-') + '</span>'
            + '<span><strong>Type:</strong> ' + escapeHtml(emp.employment_type || '-') + '</span>'
            + '</div>'
            + '<button type="button" class="search-select-btn" onclick="selectEmployeeFromSearch(' + Number(emp.emp_id) + ')">Select</button>';

        resultsCards.appendChild(card);
    });

    resultsContainer.style.display = 'block';
    if (forceShow !== false) {
        setSearchMode(true);
    }
}

function setSearchMode(active) {
    document.body.classList.toggle('search-mode-active', Boolean(active));
    const detailsBody = document.getElementById('salary_details_body');
    const previewSection = document.getElementById('salary_preview_section');
    const actionGroup = document.getElementById('salary_action_group');

    if (detailsBody) {
        detailsBody.style.display = active ? 'none' : 'block';
    }
    if (previewSection) {
        previewSection.style.display = active ? 'none' : 'block';
    }
    if (actionGroup) {
        actionGroup.style.display = active ? 'none' : 'flex';
    }
}

function getEmployeeInitials(name) {
    const parts = String(name).trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) {
        return 'E';
    }
    if (parts.length === 1) {
        return parts[0].charAt(0).toUpperCase();
    }
    return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
}

function escapeHtml(value) {
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

initFilters();
resetPreview();
</script>

<?php include "footer.php"; ?>