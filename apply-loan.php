<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_loan') {
    header('Content-Type: application/json');

    // Use output buffering to ensure that, even if an error occurs, the JSON response remains valid and is returned in a well-formed format
    ob_start();
    
    try {
        // If user_id is not available in the session, the system will use the default user ID 2 (Amara Perera's ID)
        $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 2; 

        // Sanitization
        $loan_type          = isset($_POST['loan_type']) ? trim($_POST['loan_type']) : 'Personal Loan';
        $amount             = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
        $term_months        = isset($_POST['term_months']) ? intval($_POST['term_months']) : 24;
        $interest_rate      = 8.5; // Fixed Rate p.a.

        $full_name          = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
        $nic_number         = isset($_POST['nic_number']) ? trim($_POST['nic_number']) : '';
        $dob                = isset($_POST['dob']) ? trim($_POST['dob']) : '';
        $current_address    = isset($_POST['current_address']) ? trim($_POST['current_address']) : '';
        
        
        $employment_status  = 'Employed'; 
        $net_income         = isset($_POST['net_income']) ? floatval($_POST['net_income']) : 0;
        $existing_liability = isset($_POST['existing_liability']) ? floatval($_POST['existing_liability']) : 0;
        $employer_name      = isset($_POST['employer_name']) ? trim($_POST['employer_name']) : '';
        $purpose_of_loan    = "Applied for " . $loan_type . " via web portal.";

        // Math Calculations (EMI & DTI)
        $monthly_rate = ($interest_rate / 100) / 12;
        $emi = 0;
        if ($monthly_rate > 0 && $term_months > 0) {
            $emi = ($amount * $monthly_rate * pow(1 + $monthly_rate, $term_months)) / (pow(1 + $monthly_rate, $term_months) - 1);
        }

        $total_monthly_commitment = $existing_liability + $emi;
        $dti_ratio = $net_income > 0 ? ($total_monthly_commitment / $net_income) * 100 : 100;

        // Risk and Scoring Framework
        $priority_score = 100 - intval($dti_ratio);
        if ($priority_score < 0) $priority_score = 0;
        if ($priority_score > 100) $priority_score = 100;

        $risk_level = 'Medium';
        if ($dti_ratio < 35) {
            $risk_level = 'Low';
        } elseif ($dti_ratio > 60) {
            $risk_level = 'High';
        }

        require_once 'db.php';
        
        if (!$conn) {
            throw new Exception("Database Connection Failed.");
        }


        $sql = "INSERT INTO loans (user_id, loan_type, amount, term_months, interest_rate, employment_status, monthly_income, existing_debt, purpose_of_loan, priority_score, risk_level, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("SQL Prepare Failed: " . $conn->error);
        }

        // bind_param Types: 
        // user_id (i), loan_type (s), amount (d), term_months (i), interest_rate (d), employment_status (s), monthly_income (d), existing_debt (d), purpose_of_loan (s), priority_score (i), risk_level (s)
   
        $stmt->bind_param("isdidsddsis", $user_id, $loan_type, $amount, $term_months, $interest_rate, $employment_status, $net_income, $existing_liability, $purpose_of_loan, $priority_score, $risk_level);
        
        if ($stmt->execute()) {
            $loan_id = $conn->insert_id;
            
            // File Upload Core Logic
            $upload_dir = './uploads/';
            if (!is_dir($upload_dir)) { 
                @mkdir($upload_dir, 0777, true); 
            }

            // A mapping that matches the `document_type` values in your `loan_documents` table.
            $required_docs = [
                'nic_doc' => 'National ID / Passport', 
                'salary_doc' => 'Proof of Income', 
                'bank_doc' => 'Bank Statements', 
                'address_doc' => 'Proof of Address'
            ];
            
            foreach ($required_docs as $file_key => $doc_type) {
                if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES[$file_key]['name'], PATHINFO_EXTENSION));
                    $new_name = "L-" . $loan_id . "-" . $file_key . "." . $ext;
                    $dest_path = $upload_dir . $new_name;
                    
                    if (@move_uploaded_file($_FILES[$file_key]['tmp_name'], $dest_path)) {
                        // loan_documents Table එකටත් record එකක් දාමු
                        $doc_stmt = $conn->prepare("INSERT INTO loan_documents (loan_id, document_type, file_path) VALUES (?, ?, ?)");
                        if ($doc_stmt) {
                            $doc_stmt->bind_param("iss", $loan_id, $doc_type, $dest_path);
                            $doc_stmt->execute();
                            $doc_stmt->close();
                        }
                    }
                }
            }

            ob_end_clean(); // Clears any unnecessary warnings.
            echo json_encode([
                'status' => 'success', 
                'message' => 'Application submitted successfully!', 
                'priority_score' => round($priority_score),
                'risk_level' => $risk_level
            ]);
            exit;
        } else {
            throw new Exception("Execution Failed: " . $stmt->error);
        }

    } catch (Exception $e) {
        ob_end_clean();
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - Apply For Loan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="style.css">
    
    <style>
        .step-content-panel { display: none; }
        .step-content-panel.active-panel { display: block; }
        .pipeline-node.completed .node-circle { background-color: #10b981; color: white; }
    </style>
</head>
<body>

    <nav class="navbar-global-top">
        <div class="brand-zone">LoanPro</div>
        <div class="flow-header-title">
            <h2>Apply For Loan</h2>
            <p>Select Your Loan Type & Amount</p>
        </div>
        <div class="search-wrapper-zone">
            <input type="text" placeholder="Search...">
        </div>
    </nav>

    <div class="app-view-wrapper">
        
        <aside class="sidebar-navigation-panel">
            <ul>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="my-loans.php">My Loans</a></li>
                <li class="active"><a href="apply-loan.php">Apply For Loan</a></li>
                <li><a href="repayment-schedule.php">Repayment Schedule</a></li>
                <li><a href="payment-history.php">Payment History</a></li>
                <li><a href="notifications.php">Notifications</a></li>
                <li><a href="wallet.php">Wallet</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="">Help & Support</a></li>
            </ul>
        </aside>

        <main class="content-viewport-panel loanPro-core-engine">
            
            <h1 class="core-main-heading">Apply For Loan</h1>
            <p class="core-sub-heading">Complete all 5 steps to submit your loan application</p>

            <div class="timeline-pipeline-row">
                <div class="timeline-track-line"></div>
                
                <div class="pipeline-node active" id="node-1">
                    <div class="node-circle">1</div>
                    <div class="node-label">Loan Type</div>
                </div>
                <div class="pipeline-node" id="node-2">
                    <div class="node-circle">2</div>
                    <div class="node-label">Personal Info</div>
                </div>
                <div class="pipeline-node" id="node-3">
                    <div class="node-circle">3</div>
                    <div class="node-label">Financial Info</div>
                </div>
                <div class="pipeline-node" id="node-4">
                    <div class="node-circle">4</div>
                    <div class="node-label">Document</div>
                </div>
                <div class="pipeline-node" id="node-5">
                    <div class="node-circle">5</div>
                    <div class="node-label">Review & Submit</div>
                </div>
            </div>

            <div class="row g-4">
                
                <div class="col-lg-8" id="form-steps-column">
                    
                    <div class="step-content-panel active-panel" id="step-panel-1">
                        <div class="form-card-box">
                            <h3 class="inner-step-indicator-title">Step 1 of 5 : Select Loan Type</h3>
                            
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="loan-selection-card selected" onclick="selectLoanCard(this, 'Personal Loan', 500000)">
                                        <h4>Personal Loan</h4>
                                        <p>Up to LKR 500,000<br>For Personal expenses ,medical ,educational</p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="loan-selection-card" onclick="selectLoanCard(this, 'Business Loan', 2000000)">
                                        <h4>Business Loan</h4>
                                        <p>Up to LKR 2,000,000<br>For Business Growth</p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="loan-selection-card" onclick="selectLoanCard(this, 'Home Loan', 5000000)">
                                        <h4>Home Loan</h4>
                                        <p>Up to LKR 5,000,000<br>For Home purchase or renovation</p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="loan-selection-card" onclick="selectLoanCard(this, 'Vehicle Loan', 800000)">
                                        <h4>Vehicle Loan</h4>
                                        <p>Up to LKR 800,000<br>For vehicle</p>
                                    </div>
                                </div>
                            </div>

                            <div class="range-slider-group-container">
                                <div class="slider-labels-row">
                                    <label>Loan Amount</label>
                                    <span class="live-counter-preview" id="amount-val-display">LKR 100,000</span>
                                </div>
                                <input type="range" class="form-range custom-slider-input" id="loan-amount-slider" min="10000" max="500000" value="100000" step="5000">
                            </div>

                            <div class="range-slider-group-container mb-4">
                                <div class="slider-labels-row">
                                    <label>Loan Tenure</label>
                                    <span class="live-counter-preview" id="tenure-val-display">24 Month</span>
                                </div>
                                <input type="range" class="form-range custom-slider-input" id="loan-tenure-slider" min="6" max="60" value="24" step="6">
                            </div>

                            <h4 class="section-nested-label">Interest Rate Type</h4>
                            <div class="row g-3">
                                <div class="col-6">
                                    <div class="interest-toggle-box active" onclick="toggleInterest(this, 'Fixed')">Fixed Rate 8.5% p.a.</div>
                                </div>
                                <div class="col-6">
                                    <div class="interest-toggle-box" onclick="toggleInterest(this, 'Floating')">Floating Rate</div>
                                </div>
                            </div>
                        </div>

                        <div class="navigation-action-footer-panel text-center">
                            <button type="button" class="btn-primary-flow-action" onclick="changeStep(2)">Continue to personal details</button>
                        </div>
                    </div>

                    <div class="step-content-panel" id="step-panel-2">
                        <div class="form-card-box">
                            <h3 class="inner-step-indicator-title">Step 2 of 5 : Personal Details</h3>
                            <div class="row g-3">
                                <div class="col-md-6 input-field-wrapper">
                                    <label>Full Name</label>
                                    <input type="text" class="form-control unique-input-box" id="input-full-name" value="Amal De Silva">
                                </div>
                                <div class="col-md-6 input-field-wrapper">
                                    <label>National ID/Passport</label>
                                    <input type="text" class="form-control unique-input-box" id="input-nic" value="1990123456789">
                                </div>
                                <div class="col-md-6 input-field-wrapper">
                                    <label>Date of Birth</label>
                                    <input type="text" class="form-control unique-input-box" id="input-dob" value="1990-01-15">
                                </div>
                                <div class="col-md-6 input-field-wrapper">
                                    <label>Gender</label>
                                    <input type="text" class="form-control unique-input-box" value="Male" id="input-gender">
                                </div>
                                <div class="col-12 input-field-wrapper">
                                    <label>Address</label>
                                    <input type="text" class="form-control unique-input-box" id="input-address" value="123 Galle Rd , Colombo 03">
                                </div>
                                <div class="col-md-6 input-field-wrapper">
                                    <label>Marital Status</label>
                                    <input type="text" class="form-control unique-input-box" value="Single">
                                </div>
                                <div class="col-md-6 input-field-wrapper">
                                    <label>City</label>
                                    <input type="text" class="form-control unique-input-box" value="Colombo">
                                </div>
                                <div class="col-md-6 input-field-wrapper">
                                    <label>Postal Code</label>
                                    <input type="text" class="form-control unique-input-box" value="00300">
                                </div>
                                <div class="col-md-6 input-field-wrapper">
                                    <label>Email Address</label>
                                    <input type="email" class="form-control unique-input-box" value="amal@example.com">
                                </div>
                                <div class="col-md-6 input-field-wrapper">
                                    <label>Phone Number</label>
                                    <input type="text" class="form-control unique-input-box" value="0771234567">
                                </div>
                            </div>
                        </div>

                        <div class="navigation-action-footer-panel text-center">
                            <button type="button" class="btn-primary-flow-action mb-2" onclick="changeStep(3)">Continue to Financial Information</button>
                            <button type="button" class="btn-secondary-back-link d-block mx-auto" onclick="changeStep(1)">Back</button>
                        </div>
                    </div>

                    <div class="step-content-panel" id="step-panel-3">
                        <div class="form-card-box">
                            <h3 class="inner-step-indicator-title mb-4">Step 3 of 5 : Financial Information</h3>
                            
                            <h4 class="form-inner-sub-heading-blue">Employment Details</h4>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6 input-field-wrapper"><label>Employment Status</label><input type="text" class="form-control unique-input-box" value="Employed"></div>
                                <div class="col-md-6 input-field-wrapper"><label>Employer Name</label><input type="text" class="form-control unique-input-box" id="input-emp-name" value="ABC Technologies"></div>
                                <div class="col-md-6 input-field-wrapper"><label>Job Title</label><input type="text" class="form-control unique-input-box" value="Software Engineer"></div>
                                <div class="col-md-6 input-field-wrapper"><label>Years Employed</label><input type="text" class="form-control unique-input-box" value="3"></div>
                                <div class="col-12 input-field-wrapper"><label>Address</label><input type="text" class="form-control unique-input-box" value="456 Kandy Rd, Kelaniya"></div>
                                <div class="col-md-6 input-field-wrapper"><label>Phone Number</label><input type="text" class="form-control unique-input-box" value="0112345678"></div>
                            </div>

                            <h4 class="form-inner-sub-heading-blue">Income Details (LKR)</h4>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6 input-field-wrapper"><label>Gross Month Salary</label><input type="text" class="form-control unique-input-box" value="120,000"></div>
                                <div class="col-md-6 input-field-wrapper"><label>Net Take Home</label><input type="text" class="form-control unique-input-box" id="input-net-income" value="97,000"></div>
                                <div class="col-md-6 input-field-wrapper"><label>Other Monthly Income</label><input type="text" class="form-control unique-input-box" value="0"></div>
                                <div class="col-md-6 input-field-wrapper"><label>Income Sources</label><input type="text" class="form-control unique-input-box" value="N/A"></div>
                            </div>

                            <h4 class="form-inner-sub-heading-blue">Existing Monthly Liabilities (LKR)</h4>
                            <div class="row g-3">
                                <div class="col-md-6 input-field-wrapper"><label>Existing EMIs</label><input type="text" class="form-control unique-input-box" id="input-liability" value="21,500"></div>
                                <div class="col-md-6 input-field-wrapper"><label>Credit Card Payments</label><input type="text" class="form-control unique-input-box" value="0"></div>
                                <div class="col-md-6 input-field-wrapper"><label>Other Loan Repayment</label><input type="text" class="form-control unique-input-box" value="0"></div>
                                <div class="col-md-6 input-field-wrapper"><label>Monthly Fixed Expenses</label><input type="text" class="form-control unique-input-box" value="15,000"></div>
                            </div>
                        </div>

                        <div class="navigation-action-footer-panel text-center">
                            <button type="button" class="btn-primary-flow-action mb-2" onclick="changeStep(4)">Continue to Document</button>
                            <button type="button" class="btn-secondary-back-link d-block mx-auto" onclick="changeStep(2)">Back</button>
                        </div>
                    </div>

                    <div class="step-content-panel" id="step-panel-4">
                        <div class="form-card-box">
                            <h3 class="inner-step-indicator-title mb-4">Step 4 of 5 : Document</h3>
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="document-upload-vault-card required-border-green">
                                        <div class="left-doc-metadata">
                                            <span class="pill-badge required-bg">Required</span>
                                            <h5>National ID / Passport</h5>
                                            <p>Front & back copy of your NIC</p>
                                        </div>
                                        <input type="file" id="file-nic" class="d-none" onchange="fileSelected(this)">
                                        <button type="button" class="inner-vault-upload-btn" onclick="document.getElementById('file-nic').click()">Upload</button>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="document-upload-vault-card required-border-green">
                                        <div class="left-doc-metadata">
                                            <span class="pill-badge required-bg">Required</span>
                                            <h5>Proof Income</h5>
                                            <p>Last 3 Month salary slip</p>
                                        </div>
                                        <input type="file" id="file-salary" class="d-none" onchange="fileSelected(this)">
                                        <button type="button" class="inner-vault-upload-btn" onclick="document.getElementById('file-salary').click()">Upload</button>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="document-upload-vault-card required-border-green">
                                        <div class="left-doc-metadata">
                                            <span class="pill-badge required-bg">Required</span>
                                            <h5>Bank Statements</h5>
                                            <p>3 month bank statements</p>
                                        </div>
                                        <input type="file" id="file-bank" class="d-none" onchange="fileSelected(this)">
                                        <button type="button" class="inner-vault-upload-btn" onclick="document.getElementById('file-bank').click()">Upload</button>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="document-upload-vault-card required-border-blue">
                                        <div class="left-doc-metadata">
                                            <span class="pill-badge required-bg">Required</span>
                                            <h5>Proof Of Address</h5>
                                            <p>bills , bank letters</p>
                                        </div>
                                        <input type="file" id="file-address" class="d-none" onchange="fileSelected(this)">
                                        <button type="button" class="inner-vault-upload-btn" onclick="document.getElementById('file-address').click()">Upload</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="navigation-action-footer-panel text-center">
                            <button type="button" class="btn-primary-flow-action mb-2" onclick="changeStep(5)">Continue to Review</button>
                            <button type="button" class="btn-secondary-back-link d-block mx-auto" onclick="changeStep(3)">Back</button>
                        </div>
                    </div>

                    <div class="step-content-panel" id="step-panel-5">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <div class="form-card-box p-3">
                                    <h4 class="summary-card-block-main-title">Application Summary</h4>
                                    
                                    <h5 class="summary-nested-section-blue-title">Loan Details</h5>
                                    <div class="summary-data-grid-row">
                                        <div><span class="lbl-dim">Loan Type</span><span class="val-bold text-blue" id="summary-loan-type">Personal Loan</span></div>
                                        <div><span class="lbl-dim">Amount Requested</span><span class="val-bold text-blue" id="summary-amount">LKR 100,000</span></div>
                                        <div><span class="lbl-dim">Tenure</span><span class="val-bold text-blue" id="summary-tenure">24 month</span></div>
                                        <div><span class="lbl-dim">Interest Rate</span><span class="val-bold text-blue">8.5% p.a.</span></div>
                                        <div><span class="lbl-dim">Monthly EMI</span><span class="val-bold text-blue" id="summary-emi">LKR 4,675</span></div>
                                        <div><span class="lbl-dim">Total Payable</span><span class="val-bold text-blue" id="summary-total-payable">LKR 112,200</span></div>
                                    </div>

                                    <h5 class="summary-nested-section-blue-title">Personal Details</h5>
                                    <div class="summary-data-grid-row">
                                        <div><span class="lbl-dim">Full Names</span><span class="val-bold text-blue" id="summary-name">Amal De Silva</span></div>
                                        <div><span class="lbl-dim">NIC/Passport</span><span class="val-bold text-blue" id="summary-nic">1990123456789</span></div>
                                        <div><span class="lbl-dim">Date Of Birth</span><span class="val-bold text-blue" id="summary-dob">1990-01-15</span></div>
                                        <div><span class="lbl-dim">Address</span><span class="val-bold text-blue" id="summary-address">123 Galle Rd , Colombo 03</span></div>
                                    </div>

                                    <h5 class="summary-nested-section-blue-title">Financial Details</h5>
                                    <div class="summary-data-grid-row">
                                        <div><span class="lbl-dim">Monthly Income</span><span class="val-bold text-blue" id="summary-net-income">LKR 97,000</span></div>
                                        <div><span class="lbl-dim">Monthly Liabilities</span><span class="val-bold text-blue" id="summary-liability">LKR 21,500</span></div>
                                        <div><span class="lbl-dim">DTI Ratio</span><span class="val-bold text-blue" id="summary-dti">22.2%</span></div>
                                        <div><span class="lbl-dim">Employment</span><span class="val-bold text-blue" id="summary-emp-name">ABC Technologies</span></div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-5">
                                <div class="form-card-box p-3 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <h4 class="summary-card-block-main-title text-center">Before You Submit</h4>
                                        <div class="before-submit-notice-checklist mt-3">
                                            <p><input type="checkbox" checked disabled> All Information provided is accurate.</p>
                                            <p><input type="checkbox" checked disabled> I authorize LoanPro to verify documents.</p>
                                            <p><input type="checkbox" checked disabled> I agree to the Terms & Conditions.</p>
                                        </div>
                                    </div>
                                    <div>
                                        <button type="button" class="btn-primary-flow-action mt-4 w-100" id="submit-btn" onclick="submitLoanApplication()">Submit Application</button>
                                        <button type="button" class="btn-secondary-back-link text-center w-100 mt-2" onclick="changeStep(4)">Back</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="col-lg-4" id="calculator-sidebar-column">
                    <div class="calculator-sticky-vault-card">
                        <div class="blue-banner-header">
                            <h3>EMI Calculator</h3>
                            <p>Live-Updates as you adjust</p>
                        </div>
                        
                        <div class="live-metrics-triple-row">
                            <div class="metric-cell-box">
                                <span>Monthly EMI</span>
                                <p id="calc-monthly-emi">LKR 4,675</p>
                            </div>
                            <div class="metric-cell-box">
                                <span>Total Interest</span>
                                <p id="calc-total-interest">LKR 12,200</p>
                            </div>
                            <div class="metric-cell-box">
                                <span>Total Payment</span>
                                <p id="calc-total-payment">LKR 112,200</p>
                            </div>
                        </div>

                        <div class="amortization-table-wrapper">
                            <h4>Amortization Preview</h4>
                            <table class="preview-matrix-table">
                                <thead>
                                    <tr>
                                        <th>Month</th>
                                        <th>Principle(LKR)</th>
                                        <th>Interest</th>
                                        <th>Balance</th>
                                    </tr>
                                </thead>
                                <tbody id="amortization-table-body">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

<script>
    let currentStep = 1;
    let selectedLoanType = "Personal Loan";
    let selectedInterestType = "Fixed";
    const interestRateYearly = 0.085;

    // STEP FLOW CONTROL ENGINE
    function changeStep(stepNumber) {
        if (stepNumber < 1 || stepNumber > 5) return;

        document.querySelectorAll('.step-content-panel').forEach(panel => panel.classList.remove('active-panel'));
        document.getElementById(`step-panel-${stepNumber}`).classList.add('active-panel');

        document.querySelectorAll('.pipeline-node').forEach((node, index) => {
            const nodeIdx = index + 1;
            node.classList.remove('active', 'completed');
            if (nodeIdx === stepNumber) {
                node.classList.add('active');
            } else if (nodeIdx < stepNumber) {
                node.classList.add('completed');
            }
        });

        currentStep = stepNumber;
        if (stepNumber === 5) compileSummaryData();
    }

    function selectLoanCard(element, loanName, maxLimit) {
        document.querySelectorAll('.loan-selection-card').forEach(card => card.classList.remove('selected'));
        element.classList.add('selected');
        selectedLoanType = loanName;

        const amtSlider = document.getElementById('loan-amount-slider');
        amtSlider.max = maxLimit;
        if (parseInt(amtSlider.value) > maxLimit) amtSlider.value = maxLimit;
        
        calculateLoanEMI();
    }

    function toggleInterest(element, type) {
        document.querySelectorAll('.interest-toggle-box').forEach(box => box.classList.remove('active'));
        element.classList.add('active');
        selectedInterestType = type;
    }

    function fileSelected(inputElement) {
        if(inputElement.files.length > 0) {
            inputElement.nextElementSibling.innerText = "✓ Uploaded";
            inputElement.nextElementSibling.style.backgroundColor = "#10b981";
        }
    }

    function calculateLoanEMI() {
        const principal = parseFloat(document.getElementById('loan-amount-slider').value);
        const totalMonths = parseInt(document.getElementById('loan-tenure-slider').value);
        
        document.getElementById('amount-val-display').innerText = "LKR " + principal.toLocaleString();
        document.getElementById('tenure-val-display').innerText = totalMonths + " Month";

        const monthlyRate = interestRateYearly / 12;
        const emi = (principal * monthlyRate * Math.pow(1 + monthlyRate, totalMonths)) / (Math.pow(1 + monthlyRate, totalMonths) - 1);
        
        const totalPayable = emi * totalMonths;
        const totalInterest = totalPayable - principal;

        document.getElementById('calc-monthly-emi').innerText = "LKR " + Math.round(emi).toLocaleString();
        document.getElementById('calc-total-interest').innerText = "LKR " + Math.round(totalInterest).toLocaleString();
        document.getElementById('calc-total-payment').innerText = "LKR " + Math.round(totalPayable).toLocaleString();

        generateAmortizationRows(principal, monthlyRate, emi, totalMonths);
    }

    function generateAmortizationRows(principal, monthlyRate, emi, totalMonths) {
        const tbody = document.getElementById('amortization-table-body');
        tbody.innerHTML = "";
        let balance = principal;
        const milestones = [1, Math.min(6, totalMonths), Math.min(12, totalMonths), totalMonths];
        const uniqueMilestones = [...new Set(milestones)].sort((a,b) => a-b);

        for (let i = 1; i <= totalMonths; i++) {
            let interestPayment = balance * monthlyRate;
            let principalPayment = emi - interestPayment;
            balance -= principalPayment;

            if (uniqueMilestones.includes(i)) {
                let tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${i}</td>
                    <td>${Math.round(principalPayment).toLocaleString()}</td>
                    <td>LKR ${Math.round(interestPayment).toLocaleString()}</td>
                    <td>LKR ${Math.round(Math.max(0, balance)).toLocaleString()}</td>
                `;
                tbody.appendChild(tr);
            }
        }
    }

    function compileSummaryData() {
        const amount = parseFloat(document.getElementById('loan-amount-slider').value);
        const tenure = document.getElementById('loan-tenure-slider').value;
        const emiText = document.getElementById('calc-monthly-emi').innerText;
        const totalPayableText = document.getElementById('calc-total-payment').innerText;

        document.getElementById('summary-loan-type').innerText = selectedLoanType;
        document.getElementById('summary-amount').innerText = "LKR " + amount.toLocaleString();
        document.getElementById('summary-tenure').innerText = tenure + " month";
        document.getElementById('summary-emi').innerText = emiText;
        document.getElementById('summary-total-payable').innerText = totalPayableText;

        document.getElementById('summary-name').innerText = document.getElementById('input-full-name').value;
        document.getElementById('summary-nic').innerText = document.getElementById('input-nic').value;
        document.getElementById('summary-dob').innerText = document.getElementById('input-dob').value;
        document.getElementById('summary-address').innerText = document.getElementById('input-address').value;
        document.getElementById('summary-emp-name').innerText = document.getElementById('input-emp-name').value;

        const netIncome = parseFloat(document.getElementById('input-net-income').value.replace(/,/g, '')) || 0;
        const liability = parseFloat(document.getElementById('input-liability').value.replace(/,/g, '')) || 0;
        
        document.getElementById('summary-net-income').innerText = "LKR " + netIncome.toLocaleString();
        document.getElementById('summary-liability').innerText = "LKR " + liability.toLocaleString();

        const internalEmi = parseFloat(emiText.replace(/[^0-9.-]+/g,"")) || 0;
        let dti = netIncome > 0 ? (((liability + internalEmi) / netIncome) * 100).toFixed(1) : "0.0";
        document.getElementById('summary-dti').innerText = dti + "%";
    }

    function submitLoanApplication() {
        const formData = new FormData();
        formData.append('action', 'submit_loan');
        formData.append('loan_type', selectedLoanType);
        formData.append('amount', document.getElementById('loan-amount-slider').value);
        formData.append('term_months', document.getElementById('loan-tenure-slider').value);
        
        formData.append('full_name', document.getElementById('input-full-name').value);
        formData.append('nic_number', document.getElementById('input-nic').value);
        formData.append('dob', document.getElementById('input-dob').value);
        formData.append('current_address', document.getElementById('input-address').value);
        formData.append('employer_name', document.getElementById('input-emp-name').value);
        formData.append('net_income', document.getElementById('input-net-income').value.replace(/,/g, ''));
        formData.append('existing_liability', document.getElementById('input-liability').value.replace(/,/g, ''));

        if(document.getElementById('file-nic').files[0]) formData.append('nic_doc', document.getElementById('file-nic').files[0]);
        if(document.getElementById('file-salary').files[0]) formData.append('salary_doc', document.getElementById('file-salary').files[0]);
        if(document.getElementById('file-bank').files[0]) formData.append('bank_doc', document.getElementById('file-bank').files[0]);
        if(document.getElementById('file-address').files[0]) formData.append('address_doc', document.getElementById('file-address').files[0]);

        const sBtn = document.getElementById('submit-btn');
        sBtn.disabled = true;
        sBtn.innerText = "Processing Underwriting Framework...";

        fetch('apply-loan.php', {
            method: 'POST',
            body: formData
        })
        .then(res => {
            return res.text().then(text => {
                try {
                    return JSON.parse(text);
                } catch (err) {
                    console.error("Server raw response:", text);
                    throw new Error("Invalid JSON format from server.");
                }
            });
        })
        .then(data => {
            if(data.status === 'success') {
                alert(` Application Status: Evaluated\n• Analytics Scoring: ${data.priority_score}/100 Risk Framework\n• Underwriting Risk Level: ${data.risk_level}\n\n${data.message}`);
                window.location.href = 'my-loans.php'; // If successful, redirect to the loan listing page.
            } else {
                alert('Submission Error: ' + data.message);
                sBtn.disabled = false;
                sBtn.innerText = "Submit Application";
            }
        })
        .catch(err => {
            console.error(err);
            alert('Server operational error:\n' + err.message + '\n\n Tip: Check the console.');
            sBtn.disabled = false;
            sBtn.innerText = "Submit Application";
        });
    }

    document.getElementById('loan-amount-slider').addEventListener('input', calculateLoanEMI);
    document.getElementById('loan-tenure-slider').addEventListener('input', calculateLoanEMI);
    calculateLoanEMI();
</script>
</body>
</html>