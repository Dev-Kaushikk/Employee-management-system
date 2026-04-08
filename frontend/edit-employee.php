<?php
include "layout.php";
include "../backend/db.php";

$id = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM employee WHERE emp_id = ? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$row = mysqli_fetch_assoc($result);

if (!$row) {
    header("Location: view-employee.php");
    exit;
}
?>

<!-- PAGE HEADER -->
<div class="page-header">
    <div class="page-header-content">
        <h1><i class="fas fa-user-edit"></i> Update Employee</h1>
        <p>Edit employee profile with complete information</p>
    </div>
</div>

<!-- FORM -->
<div class="form-container">
    <form action="../backend/update-employee.php" method="POST">
        <?php csrf_input(); ?>
        <input type="hidden" name="emp_id" value="<?php echo $row['emp_id']; ?>">

        <!-- PERSONAL INFORMATION -->
        <div class="form-section">
            <h3><i class="fas fa-user"></i> Personal Information</h3>
            <div class="form-grid">
                <div class="form-group">
                    <label>Full Name <span class="required-star">*</span></label>
                    <input type="text" name="emp_name" value="<?php echo $row['emp_name']; ?>" required>
                </div>

                <div class="form-group">
                    <label>Email <span class="required-star">*</span></label>
                    <input type="email" name="email" value="<?php echo $row['email']; ?>" required pattern="[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}" title="Please enter a valid email address (e.g., example@company.com)" placeholder="example@company.com">
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" value="<?php echo $row['phone']; ?>" pattern="[0-9]{10}" title="Phone number must be exactly 10 digits (e.g., 9876543210)" placeholder="10-digit phone number">
                </div>

                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="dob" value="<?php echo $row['dob']; ?>">
                </div>

                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender">
                        <option value="">Select Gender</option>
                        <option value="Male" <?php echo ($row['gender']=='Male')?'selected':''; ?>>Male</option>
                        <option value="Female" <?php echo ($row['gender']=='Female')?'selected':''; ?>>Female</option>
                        <option value="Other" <?php echo ($row['gender']=='Other')?'selected':''; ?>>Other</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- ADDRESS INFORMATION -->
        <div class="form-section">
            <h3><i class="fas fa-map-marker-alt"></i> Address Information</h3>
            <div class="form-grid">
                <div class="form-group form-group-full-width">
                    <label>Street Address</label>
                    <input type="text" name="house" value="<?php echo htmlspecialchars($row['street'] ?? $row['house'] ?? ''); ?>" placeholder="House No., Street Name">
                </div>

                <div class="form-group">
                    <label>City</label>
                    <input type="text" name="city" value="<?php echo $row['city']; ?>" placeholder="City">
                </div>

                <div class="form-group">
                    <label>State</label>
                    <input type="text" name="state" value="<?php echo $row['state']; ?>" placeholder="State">
                </div>

                <div class="form-group">
                    <label>Postal Code</label>
                    <input type="text" name="pincode" value="<?php echo $row['pincode']; ?>" placeholder="Pincode">
                </div>

                <div class="form-group">
                    <label>Country</label>
                    <input type="text" name="country" value="<?php echo $row['country']; ?>" placeholder="Country">
                </div>
            </div>
        </div>

        <!-- ORGANIZATION INFORMATION -->
        <div class="form-section">
            <h3><i class="fas fa-building"></i> Organization Information</h3>
            <div class="form-grid">
                <div class="form-group">
                    <label>Department <span class="required-star">*</span></label>
                    <select name="dept_id" required onchange="calculateSalary()">
                        <option value="">Select Department</option>
                        <?php
                        $dept = mysqli_query($conn,"SELECT * FROM department ORDER BY dept_name");
                        while($deptRow=mysqli_fetch_assoc($dept)){
                        ?>
                        <option value="<?php echo $deptRow['dept_id']; ?>" <?php echo ($row['dept_id']==$deptRow['dept_id'])?'selected':''; ?>><?php echo $deptRow['dept_name']; ?></option>
                        <?php } ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Designation <span class="required-star">*</span></label>
                    <select name="designation" id="designation" required onchange="calculateSalary()">
                        <option value="">Select Designation</option>
                        <option value="75000" <?php echo ($row['basic_salary']==75000)?'selected':''; ?>>Manager</option>
                        <option value="70000" <?php echo ($row['basic_salary']==70000)?'selected':''; ?>>Senior Manager</option>
                        <option value="65000" <?php echo ($row['basic_salary']==65000)?'selected':''; ?>>Lead Developer</option>
                        <option value="60000" <?php echo ($row['basic_salary']==60000)?'selected':''; ?>>Senior Engineer</option>
                        <option value="55000" <?php echo ($row['basic_salary']==55000)?'selected':''; ?>>Sales Manager</option>
                        <option value="50000" <?php echo ($row['basic_salary']==50000)?'selected':''; ?>>Software Engineer</option>
                        <option value="45000" <?php echo ($row['basic_salary']==45000)?'selected':''; ?>>Finance Executive</option>
                        <option value="40000" <?php echo ($row['basic_salary']==40000)?'selected':''; ?>>HR Executive</option>
                        <option value="38000" <?php echo ($row['basic_salary']==38000)?'selected':''; ?>>Marketing Executive</option>
                        <option value="35000" <?php echo ($row['basic_salary']==35000)?'selected':''; ?>>Support Executive</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Employment Type <span class="required-star">*</span></label>
                    <select name="employment_type" id="employment_type" required onchange="calculateSalary()">
                        <option value="">Select Employment Type</option>
                        <option value="Full-time" <?php echo ($row['employment_type']=='Full-time')?'selected':''; ?>>Full-time</option>
                        <option value="Intern" <?php echo ($row['employment_type']=='Intern')?'selected':''; ?>>Intern</option>
                        <option value="Contract" <?php echo ($row['employment_type']=='Contract')?'selected':''; ?>>Contract</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Employment Status <span class="required-star">*</span></label>
                    <select name="employment_status" required>
                        <option value="">Select Employment Status</option>
                        <option value="Active" <?php echo ($row['employment_status']=='Active')?'selected':''; ?>>Active</option>
                        <option value="On Leave" <?php echo ($row['employment_status']=='On Leave')?'selected':''; ?>>On Leave</option>
                        <option value="Resigned" <?php echo ($row['employment_status']=='Resigned')?'selected':''; ?>>Resigned</option>
                        <option value="Probation" <?php echo ($row['employment_status']=='Probation')?'selected':''; ?>>Probation</option>
                    </select>
                </div>

                <div class="form-group form-group-full-width">
                    <label>Basic Salary</label>
                    <input type="text" id="basic_salary" name="basic_salary" value="₹<?php echo number_format($row['basic_salary']); ?>" readonly>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3><i class="fas fa-money-bill-wave"></i> Salary Structure</h3>
            <div class="salary-grid">
                <!-- ALLOWANCES -->
                <div class="salary-column allowances">
                    <h4><i class="fas fa-plus-circle"></i> Allowances</h4>
                    <div class="salary-item">
                        <span class="salary-label">HRA (20%)</span>
                        <span class="salary-value" id="hra_display">₹<?php echo number_format($row['hra']); ?></span>
                        <input type="hidden" id="hra" name="hra" value="<?php echo $row['hra']; ?>">
                    </div>
                    <div class="salary-item">
                        <span class="salary-label">Medical (10%)</span>
                        <span class="salary-value" id="medical_display">₹<?php echo number_format($row['medical']); ?></span>
                        <input type="hidden" id="medical" name="medical" value="<?php echo $row['medical']; ?>">
                    </div>
                    <div class="salary-item">
                        <span class="salary-label">Transport (8%)</span>
                        <span class="salary-value" id="transport_display">₹<?php echo number_format($row['transport']); ?></span>
                        <input type="hidden" id="transport" name="transport" value="<?php echo $row['transport']; ?>">
                    </div>
                    <div class="salary-item">
                        <span class="salary-label">Phone Bill (3%)</span>
                        <span class="salary-value" id="phone_bill_display">₹<?php echo number_format($row['phone_bill']); ?></span>
                        <input type="hidden" id="phone_bill" name="phone_bill" value="<?php echo $row['phone_bill']; ?>">
                    </div>
                    <div class="salary-item">
                        <span class="salary-label">Internet (2%)</span>
                        <span class="salary-value" id="internet_display">₹<?php echo number_format($row['internet']); ?></span>
                        <input type="hidden" id="internet" name="internet" value="<?php echo $row['internet']; ?>">
                    </div>
                </div>

                <!-- DEDUCTIONS -->
                <div class="salary-column deductions">
                    <h4><i class="fas fa-minus-circle"></i> Deductions</h4>
                    <div class="salary-item">
                        <span class="salary-label">PF (12%)</span>
                        <span class="salary-value" id="pf_display">₹<?php echo number_format($row['pf']); ?></span>
                        <input type="hidden" id="pf" name="pf" value="<?php echo $row['pf']; ?>">
                    </div>
                    <div class="salary-item">
                        <span class="salary-label">Tax (8%)</span>
                        <span class="salary-value" id="tax_display">₹<?php echo number_format($row['tax']); ?></span>
                        <input type="hidden" id="tax" name="tax" value="<?php echo $row['tax']; ?>">
                    </div>
                    <div class="salary-item">
                        <span class="salary-label">Insurance (5%)</span>
                        <span class="salary-value" id="insurance_display">₹<?php echo number_format($row['insurance']); ?></span>
                        <input type="hidden" id="insurance" name="insurance" value="<?php echo $row['insurance']; ?>">
                    </div>
                    <div class="salary-item">
                        <span class="salary-label">Life Insurance (3%)</span>
                        <span class="salary-value" id="life_display">₹<?php echo number_format($row['life_insurance']); ?></span>
                        <input type="hidden" id="life" name="life_insurance" value="<?php echo $row['life_insurance']; ?>">
                    </div>
                </div>
            </div>

            <!-- TOTAL SALARY -->
            <div class="total-salary">
                <span class="label">Net Monthly Salary</span>
                <span class="value" id="final_salary_display">₹<?php echo number_format($row['basic_salary'] + $row['hra'] + $row['medical'] + $row['transport'] + $row['phone_bill'] + $row['internet'] - $row['pf'] - $row['tax'] - $row['insurance'] - $row['life_insurance']); ?></span>
                <input type="hidden" id="final_salary" name="final_salary" value="<?php echo $row['basic_salary'] + $row['hra'] + $row['medical'] + $row['transport'] + $row['phone_bill'] + $row['internet'] - $row['pf'] - $row['tax'] - $row['insurance'] - $row['life_insurance']; ?>">
            </div>
        </div>

        <!-- BUTTONS -->
        <div class="button-group">
            <a href="view-employee.php" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
            <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update Employee</button>
        </div>

    </form>
</div>

<script>
// Form validation with custom messages
document.querySelector('form').addEventListener('submit', function(e) {
    const email = document.querySelector('input[name="email"]').value.trim();
    const phone = document.querySelector('input[name="phone"]').value.trim();
    const empName = document.querySelector('input[name="emp_name"]').value.trim();
    const dept = document.querySelector('select[name="dept_id"]').value;
    const designation = document.querySelector('#designation').value;

    // Validate Employee Name
    if (!empName) {
        e.preventDefault();
        alert('❌ Please enter employee name');
        return;
    }

    // Validate Email
    if (email) {
        const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
        if (!emailRegex.test(email)) {
            e.preventDefault();
            alert('❌ Invalid Email!\n\nPlease enter a valid email address.\nExample: employee@company.com');
            return;
        }
    }

    // Validate Phone Number
    if (phone) {
        if (phone.length !== 10 || !/^[0-9]{10}$/.test(phone)) {
            e.preventDefault();
            alert('❌ Invalid Phone Number!\n\nPhone number must be exactly 10 digits.\nExample: 9876543210');
            return;
        }
    }

    // Validate Department
    if (!dept) {
        e.preventDefault();
        alert('❌ Please select a department');
        return;
    }

    // Validate Designation
    if (!designation) {
        e.preventDefault();
        alert('❌ Please select a designation');
        return;
    }
});

// Real-time email validation feedback
document.querySelector('input[name="email"]').addEventListener('blur', function() {
    const email = this.value.trim();
    if (email && !email.includes('@')) {
        this.style.borderColor = '#ef4444';
        this.style.boxShadow = '0 0 0 3px rgba(239, 68, 68, 0.2)';
    } else if (email) {
        this.style.borderColor = '#10b981';
        this.style.boxShadow = '0 0 0 3px rgba(16, 185, 129, 0.2)';
    }
});

// Real-time phone validation feedback
document.querySelector('input[name="phone"]').addEventListener('input', function() {
    this.value = this.value.replace(/[^0-9]/g, '');
}).addEventListener('blur', function() {
    const phone = this.value.trim();
    if (phone && phone.length !== 10) {
        this.style.borderColor = '#ef4444';
        this.style.boxShadow = '0 0 0 3px rgba(239, 68, 68, 0.2)';
    } else if (phone) {
        this.style.borderColor = '#10b981';
        this.style.boxShadow = '0 0 0 3px rgba(16, 185, 129, 0.2)';
    }
});

function calculateSalary() {
    let designationValue = document.getElementById("designation").value;
    let employmentType = document.getElementById("employment_type").value;
    let deptId = document.querySelector('select[name="dept_id"]').value;
    
    // Return early if nothing is selected
    if (!designationValue || !employmentType || !deptId) {
        return;
    }
    
    let baseSalary = parseInt(designationValue);
    
    // Department-wise salary adjustments
    const deptAdjustments = {
        1: 1.00,  // Human Resources - baseline
        2: 1.15,  // Information Technology - 15% higher
        3: 1.10,  // Finance - 10% higher
        4: 1.08,  // Marketing - 8% higher
        5: 1.12,  // Operations - 12% higher
        6: 1.05,  // Sales - 5% higher
        7: 1.06,  // Legal - 6% higher
        8: 0.95,  // Customer Support - 5% lower
        9: 1.07,  // Product Management - 7% higher
        10: 1.09  // Research & Development - 9% higher
    };
    
    // Apply department adjustment
    let deptMultiplier = deptAdjustments[deptId] || 1.0;
    baseSalary = baseSalary * deptMultiplier;
    
    // Apply employment type multiplier
    let employmentMultiplier = 1.0; // Full-time is 100%
    if (employmentType === 'Contract') employmentMultiplier = 0.85; // Contract is 85%
    if (employmentType === 'Intern') employmentMultiplier = 0.50; // Intern is 50%
    
    let salary = baseSalary * employmentMultiplier;
    
    // Update basic salary
    document.getElementById("basic_salary").value = '₹' + Math.round(salary).toLocaleString();
    
    // Calculate allowances
    let hra = salary * 0.20;
    let medical = salary * 0.10;
    let transport = salary * 0.08;
    let phone_bill = salary * 0.03;
    let internet = salary * 0.02;
    
    // Calculate deductions
    let pf = salary * 0.12;
    let tax = salary * 0.08;
    let insurance = salary * 0.05;
    let life_insurance = salary * 0.03;
    
    // Update display values
    document.getElementById("hra_display").textContent = '₹' + Math.round(hra).toLocaleString();
    document.getElementById("medical_display").textContent = '₹' + Math.round(medical).toLocaleString();
    document.getElementById("transport_display").textContent = '₹' + Math.round(transport).toLocaleString();
    document.getElementById("phone_bill_display").textContent = '₹' + Math.round(phone_bill).toLocaleString();
    document.getElementById("internet_display").textContent = '₹' + Math.round(internet).toLocaleString();
    
    document.getElementById("pf_display").textContent = '₹' + Math.round(pf).toLocaleString();
    document.getElementById("tax_display").textContent = '₹' + Math.round(tax).toLocaleString();
    document.getElementById("insurance_display").textContent = '₹' + Math.round(insurance).toLocaleString();
    document.getElementById("life_display").textContent = '₹' + Math.round(life_insurance).toLocaleString();
    
    // Store in hidden inputs
    document.getElementById("hra").value = hra;
    document.getElementById("medical").value = medical;
    document.getElementById("transport").value = transport;
    document.getElementById("phone_bill").value = phone_bill;
    document.getElementById("internet").value = internet;
    
    document.getElementById("pf").value = pf;
    document.getElementById("tax").value = tax;
    document.getElementById("insurance").value = insurance;
    document.getElementById("life").value = life_insurance;
    
    // Calculate final salary
    let totalAllowances = hra + medical + transport + phone_bill + internet;
    let totalDeductions = pf + tax + insurance + life_insurance;
    let final_salary = salary + totalAllowances - totalDeductions;
    
    document.getElementById("final_salary_display").textContent = '₹' + Math.round(final_salary).toLocaleString();
    document.getElementById("final_salary").value = final_salary;
}

// Add event listeners to recalculate on designation or employment type change
document.getElementById("designation").addEventListener("change", calculateSalary);
document.getElementById("employment_type").addEventListener("change", calculateSalary);

// Initialize form values and salary calculation on page load
document.addEventListener('DOMContentLoaded', function() {
    const employee = <?php echo json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

    const setValue = (selector, value) => {
        const el = document.querySelector(selector);
        if (el && value !== null && value !== undefined) {
            el.value = value;
        }
    };

    setValue('input[name="emp_name"]', employee.emp_name || '');
    setValue('input[name="email"]', employee.email || '');
    setValue('input[name="phone"]', employee.phone || '');
    setValue('input[name="dob"]', employee.dob || '');
    setValue('select[name="gender"]', employee.gender || '');

    setValue('input[name="house"]', employee.street || employee.house || '');
    setValue('input[name="city"]', employee.city || '');
    setValue('input[name="state"]', employee.state || '');
    setValue('input[name="pincode"]', employee.pincode || '');
    setValue('input[name="country"]', employee.country || '');

    setValue('select[name="dept_id"]', employee.dept_id || employee.department || '');
    setValue('select[name="employment_type"]', employee.employment_type || '');
    setValue('select[name="employment_status"]', employee.employment_status || '');

    const designationMap = {
        'Manager': '75000',
        'Senior Manager': '70000',
        'Lead Developer': '65000',
        'Senior Engineer': '60000',
        'Sales Manager': '55000',
        'Software Engineer': '50000',
        'Finance Executive': '45000',
        'HR Executive': '40000',
        'Marketing Executive': '38000',
        'Support Executive': '35000'
    };

    const designationSelect = document.getElementById('designation');
    let designationValue = '';
    if (employee.designation && designationMap[employee.designation]) {
        designationValue = designationMap[employee.designation];
    } else if (employee.basic_salary) {
        const roundedSalary = String(Math.round(parseFloat(employee.basic_salary)));
        if (Array.from(designationSelect.options).some(o => o.value === roundedSalary)) {
            designationValue = roundedSalary;
        }
    }
    if (designationValue) {
        designationSelect.value = designationValue;
    }

    setTimeout(function() {
        calculateSalary();
    }, 100);
});
</script>

<?php include "footer.php"; ?>
