<?php

require_once 'db.php'; 

$admin_id = 1; 


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $target_loan_id = intval($_POST['target_loan_id']);
    $new_status = $_POST['update_status'] === 'approve' ? 'approved' : 'rejected';
    
  
    $update_stmt = mysqli_prepare($conn, "UPDATE loans SET status = ?, reviewed_by = ?, review_date = NOW() WHERE loan_id = ?");
    mysqli_stmt_bind_param($update_stmt, "sii", $new_status, $admin_id, $target_loan_id);
    mysqli_stmt_execute($update_stmt);
    
   
    header("Location: risk-assessment.php");
    exit();
}


$selected_loan = null;
$selected_id = isset($_GET['review_id']) ? intval($_GET['review_id']) : null;

if ($selected_id) {
 
    $query = "SELECT l.*, u.full_name, u.email FROM loans l JOIN users u ON l.user_id = u.id WHERE l.loan_id = $selected_id";
    $result = mysqli_query($conn, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        $selected_loan = mysqli_fetch_assoc($result);
    }
}


$income           = isset($selected_loan['monthly_income']) ? $selected_loan['monthly_income'] : 65000;
$emp_status       = isset($selected_loan['employment_status']) ? $selected_loan['employment_status'] : 'Salaried';
$years_employed   = 4; 
$existing_emi     = isset($selected_loan['existing_debt']) ? $selected_loan['existing_debt'] : 15000;
$loan_amount      = isset($selected_loan['amount']) ? $selected_loan['amount'] : 120000;
$term_months      = isset($selected_loan['term_months']) ? $selected_loan['term_months'] : 12;

$priority_score   = isset($selected_loan['priority_score']) ? intval($selected_loan['priority_score']) : 0;
$crib_score       = $priority_score > 0 ? ($priority_score * 8) : 680; 


$dti_ratio = $income > 0 ? round(($existing_emi / $income) * 100) : 0;

$credit_history_score = $crib_score >= 700 ? 90 : ($crib_score >= 600 ? 75 : 45);
$income_sufficiency_score = $income >= 100000 ? 95 : ($income >= 50000 ? 80 : 55);
$debt_load_score = 100 - $dti_ratio; 
$employment_stability_score = $emp_status == 'Salaried' ? 90 : 70;
$loan_to_income_score = $income > 0 ? round(100 - (($loan_amount / $income) * 5)) : 50;


$loan_to_income_score = max(0, min($loan_to_income_score, 100));
$debt_load_score = max(0, min($debt_load_score, 100));


$final_ai_score = round(($credit_history_score + $income_sufficiency_score + $debt_load_score + $employment_stability_score + $loan_to_income_score) / 5);


if ($final_ai_score >= 70) {
    $risk_class = "text-success-risk";
    $risk_label = "LOW RISK";
    $recommendation = "APPROVE";
    $confidence = "88%";
} elseif ($final_ai_score >= 50) {
    $risk_class = "text-warning";
    $risk_label = "MEDIUM RISK";
    $recommendation = "MANUAL REVIEW";
    $confidence = "74%";
} else {
    $risk_class = "text-danger";
    $risk_label = "HIGH RISK";
    $recommendation = "REJECT";
    $confidence = "91%";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - Risk Assessment Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header class="navbar-global-top">
        <div class="brand-zone">LoanPro</div>
        <div class="flow-header-title">
            <h2>Risk Assessment</h2>
            <p>AI-Powered Credit Risk Evaluation</p>
        </div>
        <div class="search-wrapper-zone">
            <div class="navbar-search-relative">
                <input type="text" placeholder="Search...">
                <span class="search-icon-svg">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                </span>
            </div>
        </div>
    </header>

    <div class="app-view-wrapper">
        
        <aside class="sidebar-navigation-panel">
            <ul>
                <li><a href="admin-dashboard.php">Dashboard</a></li>
                <li><a href="loan-application.php">Loan Application</a></li>
                <li><a href="user-management.php">User Management</a></li>
                <li><a href="repayment-monitor.php">Repayment Monitor</a></li>
                <li><a href="reports-analytics.php">Reports & Analytics</a></li>
                <li class="active"><a href="risk-assessment.php">Risk Assessment</a></li>
                <li><a href="#">System Settings</a></li>
            </ul>
        </aside>

        <main class="content-viewport-panel risk-engine-layout">
            
            <div class="row g-4 mb-4">
                
                <div class="col-xl-7 col-lg-6">
                    <div class="risk-card-panel evaluation-input-box">
                        <h5 class="panel-main-title">Risk Evaluation Input</h5>
                        <p class="panel-sub-title mb-4">
                            <?php echo $selected_loan ? "Loaded Data For: <b class='text-primary'>".htmlspecialchars($selected_loan['full_name'])."</b>" : "Enter Details Or Load From Application"; ?>
                        </p>
                        
                        <form class="row g-3" method="GET" action="risk-assessment.php">
                            <input type="hidden" name="review_id" value="<?php echo $selected_id; ?>">

                            <div class="col-md-6">
                                <label class="form-label-custom">Monthly Income (LKR)</label>
                                <input type="number" name="income" class="form-control-custom" value="<?php echo $income; ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label-custom">Employment Status</label>
                                <input type="text" name="emp_status" class="form-control-custom" value="<?php echo htmlspecialchars($emp_status); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label-custom">Years Employed</label>
                                <input type="number" class="form-control-custom" value="<?php echo $years_employed; ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label-custom">Existing EMI/Mo (LKR)</label>
                                <input type="number" name="existing_emi" class="form-control-custom" value="<?php echo $existing_emi; ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label-custom">Credit Score (CRIB)</label>
                                <input type="number" name="crib_score" class="form-control-custom" value="<?php echo $crib_score; ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label-custom">Loan Amount (LKR)</label>
                                <input type="number" name="loan_amount" class="form-control-custom" value="<?php echo $loan_amount; ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label-custom">Loan Tenure (Months)</label>
                                <input type="number" name="term_months" class="form-control-custom" value="<?php echo $term_months; ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label-custom">Collateral/Security</label>
                                <input type="text" class="form-control-custom" value="<?php echo $selected_loan ? 'Property Matrix/ID-Guarantor' : 'None'; ?>">
                            </div>
                            
                            <div class="col-12 mt-4">
                                <button type="submit" class="btn-generate-score">Generate Risk Score</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-xl-5 col-lg-6">
                    <div class="risk-card-panel evaluation-result-box d-flex flex-column justify-content-between">
                        <div>
                            <h5 class="panel-main-title mb-3">Risk Score Result</h5>
                            
                            <div class="digital-score-display text-center my-3">
                                <h1 class="score-val"><?php echo $final_ai_score; ?></h1>
                                <p class="score-lbl">/ 100 · <span class="<?php echo $risk_class; ?>"><?php echo $risk_label; ?></span></p>
                                <p class="ai-recommendation-txt">Recommendation: <span class="<?php echo $risk_class; ?> fw-bold"><?php echo $recommendation; ?></span> · AI Confidence: <?php echo $confidence; ?></p>
                            </div>

                            <div class="risk-metrics-list mt-4">
                                <div class="metric-progress-item">
                                    <div class="metric-meta d-flex justify-content-between">
                                        <span class="m-title">Credit History (CRIB)</span>
                                        <span class="m-val"><?php echo $credit_history_score; ?>/100</span>
                                    </div>
                                    <div class="progress progress-custom"><div class="progress-bar bg-success-bar" style="width: <?php echo $credit_history_score; ?>%"></div></div>
                                </div>
                                <div class="metric-progress-item">
                                    <div class="metric-meta d-flex justify-content-between">
                                        <span class="m-title">Income Sufficiency</span>
                                        <span class="m-val"><?php echo $income_sufficiency_score; ?>/100</span>
                                    </div>
                                    <div class="progress progress-custom"><div class="progress-bar bg-success-bar" style="width: <?php echo $income_sufficiency_score; ?>%"></div></div>
                                </div>
                                <div class="metric-progress-item">
                                    <div class="metric-meta d-flex justify-content-between">
                                        <span class="m-title">Debt Load (DTI: <?php echo $dti_ratio; ?>%)</span>
                                        <span class="m-val"><?php echo $debt_load_score; ?>/100</span>
                                    </div>
                                    <div class="progress progress-custom"><div class="progress-bar <?php echo $dti_ratio > 40 ? 'bg-danger-bar' : 'bg-success-bar'; ?>" style="width: <?php echo $debt_load_score; ?>%"></div></div>
                                </div>
                                <div class="metric-progress-item">
                                    <div class="metric-meta d-flex justify-content-between">
                                        <span class="m-title">Employment Stability</span>
                                        <span class="m-val"><?php echo $employment_stability_score; ?>/100</span>
                                    </div>
                                    <div class="progress progress-custom"><div class="progress-bar bg-success-bar" style="width: <?php echo $employment_stability_score; ?>%"></div></div>
                                </div>
                                <div class="metric-progress-item">
                                    <div class="metric-meta d-flex justify-content-between">
                                        <span class="m-title">Loan-to-Income Index</span>
                                        <span class="m-val"><?php echo $loan_to_income_score; ?>/100</span>
                                    </div>
                                    <div class="progress progress-custom"><div class="progress-bar bg-blue-bar" style="width: <?php echo $loan_to_income_score; ?>%"></div></div>
                                </div>
                            </div>
                        </div>

                        <form method="POST" action="risk-assessment.php" class="decision-action-row d-flex gap-3 mt-4">
                            <input type="hidden" name="target_loan_id" value="<?php echo $selected_id ?? 0; ?>">
                            <button type="submit" name="update_status" value="approve" class="btn btn-success flex-grow-1" <?php echo !$selected_id ? 'disabled' : ''; ?>>Approve Loan</button>
                            <button type="submit" name="update_status" value="reject" class="btn btn-danger flex-grow-1" <?php echo !$selected_id ? 'disabled' : ''; ?>>Reject Loan</button>
                        </form>
                    </div>
                </div>

            </div>

            <div class="risk-matrix-table-card">
                <div class="table-responsive">
                    <table class="table table-borderless risk-summary-grid align-middle text-center">
                        <thead>
                            <tr>
                                <th>App ID</th>
                                <th>Applicant</th>
                                <th>Loan Type</th>
                                <th>Loan Amount</th>
                                <th>Risk Level</th>
                                <th>Current Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            
                            $table_query = "SELECT l.*, u.full_name FROM loans l JOIN users u ON l.user_id = u.id ORDER BY l.applied_date DESC LIMIT 10";
                            $table_result = mysqli_query($conn, $table_query);
                            
                            if ($table_result && mysqli_num_rows($table_result) > 0) {
                                while ($row = mysqli_fetch_assoc($table_result)) {
                           
                                    $app_id = "#L-" . str_pad($row['loan_id'], 4, '0', STR_PAD_LEFT);
                                    $applicant = htmlspecialchars($row['full_name']);
                                    $amount_disp = "LKR " . number_format($row['amount']);
                                    $risk_lvl = ucfirst($row['risk_level'] ?? 'Medium');
                                    $status_lbl = strtoupper($row['status']);
                                    
                          
                                    $badge_class = "badge-neutral-pill";
                                    if($risk_lvl == 'Low') $badge_class = "bg-light text-success border border-success";
                                    if($risk_lvl == 'High') $badge_class = "bg-light text-danger border border-danger";
                                    ?>
                                    <tr>
                                        <td class="text-secondary-lbl"><?php echo $app_id; ?></td>
                                        <td class="text-secondary-lbl fw-semibold"><?php echo $applicant; ?></td>
                                        <td class="text-secondary-lbl"><?php echo htmlspecialchars($row['loan_type']); ?></td>
                                        <td class="text-secondary-lbl"><?php echo $amount_disp; ?></td>
                                        <td><span class="pill-badge p-2 <?php echo $badge_class; ?>"><?php echo $risk_lvl; ?></span></td>
                                        <td><span class="badge <?php echo $status_lbl == 'PENDING' ? 'bg-warning text-dark' : ($status_lbl == 'APPROVED' ? 'bg-success' : 'bg-danger'); ?>"><?php echo $status_lbl; ?></span></td>
                                        <td>
                                            <a href="risk-assessment.php?review_id=<?php echo $row['loan_id']; ?>" class="btn btn-sm btn-outline-primary px-3">Review</a>
                                        </td>
                                    </tr>
                                    <?php
                                }
                            } else {
                                echo "<tr><td colspan='7' class='p-3 text-muted'>No loan applications found in database.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>