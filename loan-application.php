<?php

require_once 'db.php'; 

// 1. Pending Review Count
$pending_query = $conn->query("SELECT COUNT(*) AS total FROM loans WHERE LOWER(status) = 'pending'");
$pending_count = $pending_query->fetch_assoc()['total'] ?? 0;

// 2. Under Review Count 
$review_query = $conn->query("SELECT COUNT(*) AS total FROM loans WHERE LOWER(status) = 'under_review' OR LOWER(status) = 'review'");
$review_count = $review_query->fetch_assoc()['total'] ?? 0;

// 3. Approved Today Count 
$approved_today_query = $conn->query("SELECT COUNT(*) AS total FROM loans WHERE LOWER(status) = 'approved' AND DATE(review_date) = CURDATE()");
$approved_today_count = $approved_today_query->fetch_assoc()['total'] ?? 0;

// 4. Rejected Today Count 
$rejected_today_query = $conn->query("SELECT COUNT(*) AS total FROM loans WHERE LOWER(status) = 'rejected' AND DATE(review_date) = CURDATE()");
$rejected_today_count = $rejected_today_query->fetch_assoc()['total'] ?? 0;


// Retrieving Data for the Main Table
$matrix_sql = "SELECT l.*, u.full_name 
               FROM loans l 
               JOIN users u ON l.user_id = u.id 
               ORDER BY l.applied_date DESC";
$matrix_result = $conn->query($matrix_sql);



$queue_sql = "SELECT l.loan_id, l.priority_score, l.risk_level, u.full_name 
              FROM loans l 
              JOIN users u ON l.user_id = u.id 
              WHERE LOWER(l.status) = 'pending' 
              ORDER BY l.priority_score DESC LIMIT 3";
$queue_result = $conn->query($queue_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - Loan Application</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header class="navbar-global-top">
        <div class="brand-zone">LoanPro</div>
        <div class="flow-header-title">
            <h2>Loan Application</h2>
            <p>Review Queue With Priority Scoring</p>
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

        <main class="content-viewport-panel loan-app-layout">
            
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="summary-metric-box">
                        <span class="box-lbl">Pending Review</span>
                        <h3 class="box-val"><?php echo $pending_count; ?></h3>
                        <span class="box-trend color-blue">Awaiting Action</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="summary-metric-box">
                        <span class="box-lbl">Under Review</span>
                        <h3 class="box-val"><?php echo $review_count; ?></h3>
                        <span class="box-trend color-green">Being Evaluated</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="summary-metric-box">
                        <span class="box-lbl">Approved Today</span>
                        <h3 class="box-val"><?php echo $approved_today_count; ?></h3>
                        <span class="box-trend color-orange">Live tracking</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="summary-metric-box">
                        <span class="box-lbl">Reject Today</span>
                        <h3 class="box-val"><?php echo $rejected_today_count; ?></h3>
                        <span class="box-trend color-red">Updated just now</span>
                    </div>
                </div>
            </div>

            <div class="table-holder-card mb-4">
                <table class="table loan-matrix-table align-middle">
                    <thead>
                        <tr>
                            <th>App ID</th>
                            <th>Applicant</th>
                            <th>Type</th>
                            <th>Amount (LKR)</th>
                            <th>Income/Mo</th>
                            <th>DTI</th>
                            <th>Score</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($matrix_result && $matrix_result->num_rows > 0) {
                            while ($row = $matrix_result->fetch_assoc()) {
                                $monthly_income = (float)$row['monthly_income'];
                                $loan_amount = (float)$row['amount'];
                                $term_months = (int)($row['term_months'] ?? 12);
                                
                                $estimated_emi = ($term_months > 0) ? ($loan_amount / $term_months) : 0;
                                $dti_percentage = ($monthly_income > 0) ? round(($estimated_emi / $monthly_income) * 100) : 0;

                                $score = (int)$row['priority_score'];
                                if ($score > 100) { 
                                    $score_class = ($score >= 720) ? 'color-green' : (($score >= 680) ? 'color-orange' : 'color-red');
                                } else {
                                    $score_class = ($score >= 75) ? 'color-green' : (($score >= 40) ? 'color-orange' : 'color-red');
                                }

                                $status_text = ucfirst($row['status']);
                                $action_button = '<a href="review-application.php?id='.$row['loan_id'].'" class="btn-action-primary">Review</a>';
                                
                                switch (strtolower($row['status'])) {
                                    case 'approved':
                                        $badge_class = 'status-approved';
                                        $action_button = '<a href="#" class="btn-action-disabled">view</a>';
                                        break;
                                    case 'rejected':
                                        $badge_class = 'status-rejected';
                                        $action_button = '<a href="#" class="btn-action-disabled">view</a>';
                                        break;
                                    case 'under_review':
                                        $badge_class = 'status-pending'; 
                                        $status_text = "Under Review";
                                        break;
                                    default:
                                        $badge_class = 'status-pending';
                                        break;
                                }
                                ?>
                                <tr>
                                    <td class="font-muted">#A-<?php echo str_pad($row['loan_id'], 4, '0', STR_PAD_LEFT); ?></td>
                                    <td class="fw-medium"><?php echo htmlspecialchars($row['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars(ucfirst($row['loan_type'])); ?></td>
                                    <td><?php echo number_format($loan_amount, 2); ?></td>
                                    <td><?php echo number_format($monthly_income, 0); ?></td>
                                    <td><?php echo $dti_percentage; ?>%</td>
                                    <td><strong class="<?php echo $score_class; ?>"><?php echo $score; ?></strong></td>
                                    <td class="text-center"><span class="badge-pill-outline <?php echo $badge_class; ?>"><?php echo $status_text; ?></span></td>
                                    <td class="text-center"><?php echo $action_button; ?></td>
                                </tr>
                                <?php
                            }
                        } else {
                            echo "<tr><td colspan='9' class='text-center text-muted py-4'>No loan applications found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <div class="row">
                <div class="col-lg-5">
                    <div class="priority-queue-card">
                        <h5 class="queue-title">Approval Priority Queue</h5>
                        <div class="queue-list-container">
                            <?php 
                            if ($queue_result && $queue_result->num_rows > 0) {
                                $index = 1;
                                while ($q_row = $queue_result->fetch_assoc()) {
                                    $q_score = (int)$q_row['priority_score'];
                                    
                                    if ($q_score > 100) {
                                        $lbl_class = ($q_score >= 720) ? 'color-green' : (($q_score >= 680) ? 'color-orange' : 'color-red');
                                        $lbl_txt = ($q_score >= 720) ? 'Low Risk' : (($q_score >= 680) ? 'Medium Risk' : 'High Risk');
                                    } else {
                                        $lbl_class = ($q_score >= 75) ? 'color-green' : (($q_score >= 40) ? 'color-orange' : 'color-red');
                                        $lbl_txt = htmlspecialchars($q_row['risk_level'] ?? 'Evaluated');
                                    }
                                    ?>
                                    <div class="queue-single-item">
                                        <div class="item-index"><?php echo str_pad($index++, 2, '0', STR_PAD_LEFT); ?>.</div>
                                        <div class="item-meta">
                                            <span class="meta-name">#A-<?php echo str_pad($q_row['loan_id'], 4, '0', STR_PAD_LEFT); ?> . <?php echo htmlspecialchars($q_row['full_name']); ?></span>
                                        </div>
                                        <div class="item-score text-end">
                                            <span class="score-val <?php echo $lbl_class; ?>"><?php echo $q_score; ?></span>
                                            <span class="score-lbl <?php echo $lbl_class; ?>"><?php echo $lbl_txt; ?></span>
                                        </div>
                                    </div>
                                    <?php
                                }
                            } else {
                                echo "<p class='text-muted ps-3 py-2'>No pending applications in queue.</p>";
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>

</body>
</html>