<?php

require_once 'db.php'; 

$loan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_decision'])) {
    $current_loan_id = (int)$_POST['loan_id'];
    $decision = $_POST['action_decision']; 
    
   
    $approved_amount = (float)str_replace(['LKR', ',', ' '], '', $_POST['approved_amount']);
    $interest_rate = (float)str_replace(['%', ' '], '', $_POST['interest_rate']);
    $term_months = (int)str_replace(['Month', 'Months', ' ', 's'], '', $_POST['term_months']);
    $remarks = isset($_POST['remarks']) ? $_POST['remarks'] : '';

    
    $update_sql = "UPDATE loans SET 
                    status = ?, 
                    amount = ?, 
                    interest_rate = ?, 
                    term_months = ?, 
                    remarks = ?, 
                    review_date = NOW() 
                   WHERE loan_id = ?";
                   
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("sddisi", $decision, $approved_amount, $interest_rate, $term_months, $remarks, $current_loan_id);
    
    if ($stmt->execute()) {
       
        header("Location: review-application.php?id=" . $current_loan_id . "&status=updated");
        exit;
    }
}


if ($loan_id > 0) {
    $query_sql = "SELECT l.*, u.full_name, u.email, u.phone, u.created_at AS customer_since 
                  FROM loans l 
                  JOIN users u ON l.user_id = u.id 
                  WHERE l.loan_id = ?";
    $stmt = $conn->prepare($query_sql);
    $stmt->bind_param("i", $loan_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $loan = $result->fetch_assoc();
    
    if (!$loan) {
        die("<div class='container mt-5 text-center'><h3>Loan application not found!</h3><a href='loan-application.php'>Go Back</a></div>");
    }
} else {
    die("<div class='container mt-5 text-center'><h3>Invalid Loan ID!</h3><a href='loan-application.php'>Go Back</a></div>");
}


$words = explode(" ", $loan['full_name']);
$initials = "";
foreach ($words as $w) {
    $initials .= strtoupper($w[0] ?? '');
}
$initials = substr($initials, 0, 2);


$monthly_income = (float)$loan['monthly_income'];
$loan_amount = (float)$loan['amount'];
$term_months = (int)($loan['term_months'] ?? 12);
$estimated_emi = ($term_months > 0) ? ($loan_amount / $term_months) : 0;
$dti_percentage = ($monthly_income > 0) ? round(($estimated_emi / $monthly_income) * 100) : 0;


$score = (int)$loan['priority_score'];
$score_class = ($score >= 700 || ($score <= 100 && $score >= 75)) ? 'bg-success' : (($score >= 500 || ($score <= 100 && $score >= 40)) ? 'bg-warning' : 'bg-danger');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - Review Application</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header class="navbar-global-top">
        <div class="brand-zone">LoanPro</div>
        <div class="flow-header-title">
            <h2>Review Application #A-<?php echo str_pad($loan['loan_id'], 4, '0', STR_PAD_LEFT); ?></h2>
            <p>Approve or Reject Loan</p>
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
                <li class="active"><a href="loan-application.php">Loan Application</a></li>
                <li><a href="user-management.php">User Management</a></li>
                <li><a href="repayment-monitor.php">Repayment Monitor</a></li>
                <li><a href="reports-analytics.php">Reports & Analytics</a></li>
                <li><a href="risk-assessment.php">Risk Assessment</a></li>
                <li><a href="#">System Settings</a></li>
            </ul>
        </aside>

        <main class="content-viewport-panel review-engine-layout">
            
            <?php if (isset($_GET['status']) && $_GET['status'] == 'updated'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Application decisions updated successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Applicant Hero Card -->
            <div class="applicant-hero-card mb-4">
                <div class="d-flex align-items-center align-content-center">
                    <div class="avatar-circle-blue"><?php echo $initials; ?></div>
                    <div class="profile-meta-data ms-4">
                        <h3><?php echo htmlspecialchars($loan['full_name']); ?></h3>
                        <p class="contact-line"><?php echo htmlspecialchars($loan['email']); ?> &nbsp;|&nbsp; <?php echo htmlspecialchars($loan['phone']); ?> &nbsp;|&nbsp; Customer Since <?php echo date('M Y', strtotime($loan['customer_since'])); ?></p>
                        <p class="submission-line">App ID : #A-<?php echo str_pad($loan['loan_id'], 4, '0', STR_PAD_LEFT); ?> &nbsp;|&nbsp; Submitted : <?php echo date('M d, Y \a\t h.i a', strtotime($loan['applied_date'])); ?></p>
                    </div>
                    <div class="ms-auto">
                        <span class="hero-status-pill text-capitalize"><?php echo str_replace('_', ' ', $loan['status']); ?></span>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                
                <!-- Application Details Card -->
                <div class="col-lg-4">
                    <div class="review-data-card">
                        <h5 class="card-segment-title">Application Details</h5>
                        <hr class="segment-divider">
                        
                        <div class="data-group-unit">
                            <label>Loan Type</label>
                            <span class="text-capitalize"><?php echo htmlspecialchars($loan['loan_type']); ?> Loan</span>
                        </div>
                        <div class="data-group-unit">
                            <label>Amount Requested</label>
                            <span>LKR <?php echo number_format($loan['amount'], 2); ?></span>
                        </div>
                        <div class="data-group-unit">
                            <label>Purpose</label>
                            <span class="text-capitalize"><?php echo htmlspecialchars($loan['purpose'] ?? 'N/A'); ?></span>
                        </div>
                        <div class="data-group-unit">
                            <label>Tenure</label>
                            <span><?php echo $term_months; ?> Months</span>
                        </div>
                        <div class="data-group-unit">
                            <label>Interest Rate</label>
                            <span><?php echo number_format($loan['interest_rate'], 1); ?>% p.a.</span>
                        </div>
                        <div class="data-group-unit">
                            <label>Monthly EMI</label>
                            <span>LKR <?php echo number_format($estimated_emi, 2); ?></span>
                        </div>
                        <div class="data-group-unit">
                            <label>Monthly Income</label>
                            <span>LKR <?php echo number_format($monthly_income, 2); ?></span>
                        </div>
                        <div class="data-group-unit">
                            <label>DTI Ratio</label>
                            <span><?php echo $dti_percentage; ?>%</span>
                        </div>
                        <div class="data-group-unit">
                            <label>Risk/Priority Score</label>
                            <span><?php echo $score; ?></span>
                        </div>
                    </div>
                </div>

                <!-- Documents & Risk Bars Card -->
                <div class="col-lg-4">
                    <div class="review-data-card combined-assessment-box">
                        
                        <h5 class="card-segment-title">Submitted Document</h5>
                        <hr class="segment-divider">
                        
                        <ul class="document-check-list mb-4">
                            <li class="checked"><span class="icon-indicator">✓</span> NIC/Passport Copy</li>
                            <li class="checked"><span class="icon-indicator">✓</span> Bank Statement (3 Month)</li>
                            <li class="checked"><span class="icon-indicator">✓</span> Salary Certificate</li>
                            <li class="failed"><span class="icon-indicator">×</span> Tax Return (Optional)</li>
                        </ul>

                        <h5 class="card-segment-title mt-4">Risk Assessment</h5>
                        <hr class="segment-divider">
                        
                        <div class="risk-bar-group">
                            <div class="bar-meta-lbl">
                                <span>Income Stability</span>
                                <span class="val-pct color-green">80%</span>
                            </div>
                            <div class="progress custom-risk-progress">
                                <div class="progress-bar bg-success" style="width: 80%"></div>
                            </div>
                        </div>

                        <div class="risk-bar-group">
                            <div class="bar-meta-lbl">
                                <span>Debt-To-Income</span>
                                <span class="val-pct color-darkred"><?php echo $dti_percentage; ?>%</span>
                            </div>
                            <div class="progress custom-risk-progress">
                                <div class="progress-bar <?php echo $dti_percentage > 50 ? 'bg-danger' : 'bg-warning'; ?>" style="width: <?php echo min($dti_percentage, 100); ?>%"></div>
                            </div>
                        </div>

                        <div class="risk-bar-group">
                            <div class="bar-meta-lbl">
                                <span>Credit Score Weight</span>
                                <span class="val-pct"><?php echo $score > 100 ? round(($score/850)*100) : $score; ?>%</span>
                            </div>
                            <div class="progress custom-risk-progress">
                                <div class="progress-bar <?php echo $score_class; ?>" style="width: <?php echo $score > 100 ? round(($score/850)*100) : $score; ?>%"></div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Admin Decision Interactive Box -->
                <div class="col-lg-4">
                    <div class="review-data-card text-center-inputs">
                        <h5 class="card-segment-title">Admin Decision</h5>
                        <hr class="segment-divider">
                        
                        <form method="POST" action="review-application.php?id=<?php echo $loan_id; ?>">
                            <!-- Hidden input to carry loan identity -->
                            <input type="hidden" name="loan_id" value="<?php echo $loan['loan_id']; ?>">

                            <div class="mb-3 text-start">
                                <label class="admin-input-label">Approved Amount (LKR)</label>
                                <input type="text" name="approved_amount" class="form-control admin-form-field" value="<?php echo number_format($loan['amount']); ?>">
                            </div>

                            <div class="row g-2 mb-3 text-start">
                                <div class="col-6">
                                    <label class="admin-input-label">Interest Rate(%)</label>
                                    <input type="text" name="interest_rate" class="form-control admin-form-field text-center" value="<?php echo number_format($loan['interest_rate'], 1); ?>%">
                                </div>
                                <div class="col-6">
                                    <label class="admin-input-label">Tenure</label>
                                    <input type="text" name="term_months" class="form-control admin-form-field text-center" value="<?php echo $term_months; ?> Months">
                                </div>
                            </div>

                            <div class="mb-4 text-start">
                                <label class="admin-input-label">Remark / Note</label>
                                <textarea name="remarks" class="form-control admin-textarea-field" rows="3" placeholder="Add Notes........"><?php echo htmlspecialchars($loan['remarks'] ?? ''); ?></textarea>
                            </div>

                            <!-- Action Buttons System -->
                            <div class="admin-action-btn-stack">
                                <button type="submit" name="action_decision" value="approved" class="btn-decision-action decision-approve">Approve Application</button>
                                <button type="submit" name="action_decision" value="rejected" class="btn-decision-action decision-reject">Reject Application</button>
                                <button type="submit" name="action_decision" value="pending" class="btn-decision-action decision-pending">Set Back to Pending</button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>

        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>