<?php
include "layout.php";
include "../backend/db.php";
?>

<!-- PAGE HEADER -->
<div class="page-header">
    <div class="page-header-content">
        <h1><i class="fas fa-user-plus"></i> Add New Employee</h1>
        <p>Create a new employee profile with complete information</p>
    </div>
</div>

<!-- FORM -->
<div class="form-container">
    <form action="../backend/add_employee.php" method="POST">
        <?php csrf_input(); ?>

        <!-- PERSONAL INFORMATION -->
        <div class="form-section">
            <h3><i class="fas fa-user"></i> Personal Information</h3>
            <div class="form-grid">
                <div class="form-group">
                    <label>Full Name <span class="required-star">*</span></label>
                    <input type="text" name="emp_name" required>
                </div>

                <div class="form-group">
                    <label>Email <span class="required-star">*</span></label>
                    <input type="email" name="email" required pattern="[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}" title="Please enter a valid email address (e.g., example@company.com)" placeholder="example@company.com">
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" pattern="[0-9]{10}" title="Phone number must be exactly 10 digits (e.g., 9876543210)" placeholder="10-digit phone number">
                </div>

                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="dob">
                </div>

                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender">
                        <option value="">Select Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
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
                    <input type="text" name="house" placeholder="House No., Street Name">
                </div>

                <div class="form-group">
                    <label>City</label>
                    <input type="text" name="city" placeholder="City">
                </div>

                <div class="form-group">
                    <label>State</label>
                    <input type="text" name="state" placeholder="State">
                </div>

                <div class="form-group">
                    <label>Postal Code</label>
                    <input type="text" name="pincode" placeholder="Pincode">
                </div>

                <div class="form-group">
                    <label>Country</label>
                    <input type="text" name="country" placeholder="Country">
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
                        while($row=mysqli_fetch_assoc($dept)){
                        ?>
                        <option value="<?php echo $row['dept_id']; ?>"><?php echo $row['dept_name']; ?></option>
                        <?php } ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Designation <span class="required-star">*</span></label>
                    <select name="designation" id="designation" required onchange="calculateSalary()">
                        <option value="">Select Designation</option>
                        <option value="75000">Manager</option>
                        <option value="70000">Senior Manager</option>
                        <option value="65000">Lead Developer</option>
                        <option value="60000">Senior Engineer</option>
                        <option value="55000">Sales Manager</option>
                        <option value="50000">Software Engineer</option>
                        <option value="45000">Finance Executive</option>
                        <option value="40000">HR Executive</option>
                        <option value="38000">Marketing Executive</option>
                        <option value="35000">Support Executive</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Employment Type <span class="required-star">*</span></label>
                    <select name="employment_type" id="employment_type" required onchange="calculateSalary()">
                        <option value="">Select Employment Type</option>
                        <option value="Full-time">Full-time</option>
                        <option value="Intern">Intern</option>
                        <option value="Contract">Contract</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Employment Status <span class="required-star">*</span></label>
                    <select name="employment_status" required>
                        <option value="">Select Employment Status</option>
                        <option value="Active">Active</option>
                        <option value="On Leave">On Leave</option>
                        <option value="Resigned">Resigned</option>
                        <option value="Probation">Probation</option>
                    </select>
                </div>

                <div class="form-group form-group-full-width">
                    <label>Basic Salary</label>
                    <input type="text" id="basic_salary" name="basic_salary" readonly>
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
                        <span class="salary-value" id="hra_display">₹0</span>
                        <input type="hidden" id="hra" name="hra">
                    </div>
                    <div class="salary-item">
                        <span class="salary-label">Medical (10%)</span>
                        <span class="salary-value" id="medical_display">₹0</span>
                        <input type="hidden" id="medical" name="medical">
                    </div>
                    <div class="salary-item">
                        <span class="salary-label">Transport (8%)</span>
                        <span class="salary-value" id="transport_display">₹0</span>
                        <input type="hidden" id="transport" name="transport">
                    </div>
                    <div class="salary-item">
                        <span class="salary-label">Phone Bill (3%)</span>
                        <span class="salary-value" id="phone_bill_display">₹0</span>
                        <input type="hidden" id="phone_bill" name="phone_bill">
                    </div>
                    <div class="salary-item">
                        <span class="salary-label">Internet (2%)</span>
                        <span class="salary-value" id="internet_display">₹0</span>
                        <input type="hidden" id="internet" name="internet">
                    </div>
                </div>

                <!-- DEDUCTIONS -->
                <div class="salary-column deductions">
                    <h4><i class="fas fa-minus-circle"></i> Deductions</h4>
                    <div class="salary-item">
                        <span class="salary-label">PF (12%)</span>
                        <span class="salary-value" id="pf_display">₹0</span>
                        <input type="hidden" id="pf" name="pf">
                    </div>
                    <div class="salary-item">
                        <span class="salary-label">Tax (8%)</span>
                        <span class="salary-value" id="tax_display">₹0</span>
                        <input type="hidden" id="tax" name="tax">
                    </div>
                    <div class="salary-item">
                        <span class="salary-label">Insurance (5%)</span>
                        <span class="salary-value" id="insurance_display">₹0</span>
                        <input type="hidden" id="insurance" name="insurance">
                    </div>
                    <div class="salary-item">
                        <span class="salary-label">Life Insurance (3%)</span>
                        <span class="salary-value" id="life_display">₹0</span>
                        <input type="hidden" id="life" name="life_insurance">
                    </div>
                </div>
            </div>

            <!-- TOTAL SALARY -->
            <div class="total-salary">
                <span class="label">Net Monthly Salary</span>
                <span class="value" id="final_salary_display">₹0</span>
                <input type="hidden" id="final_salary" name="final_salary">
            </div>
        </div>

        <!-- BUTTONS -->
        <div class="button-group">
            <button
                type="button"
                class="btn-cancel"
                onclick="if (document.referrer && document.referrer.indexOf(window.location.origin) === 0) { window.history.back(); } else { window.location.href='view-employee.php'; }"
            ><i class="fas fa-times"></i> Cancel</button>
            <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Save Employee</button>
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

// Initialize salary calculation with DOMContentLoaded
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        calculateSalary();
    }, 100);
});
</script>

<?php include "footer.php"; ?>
