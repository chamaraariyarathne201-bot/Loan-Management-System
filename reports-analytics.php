<?php
require_once 'db.php'; 

// 1. Total Disbursed
$total_disbursed_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM loans WHERE status = 'approved' OR status = 'fully_paid'"));
$total_disbursed = $total_disbursed_res['total'] ?? 0.00;

// 2. Monthly Revenue
$monthly_rev_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount_paid) as total FROM repayments WHERE status = 'paid' AND MONTH(paid_date) = MONTH(CURRENT_DATE()) AND YEAR(paid_date) = YEAR(CURRENT_DATE())"));
$monthly_revenue = $monthly_rev_res['total'] ?? 0.00;

// 3. Active Loans
$active_loans_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM loans WHERE status = 'approved'"));
$active_loans_count = $active_loans_res['count'] ?? 0;

// 4. Default Rate
$total_repayments_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM repayments"));
$total_repayments_count = $total_repayments_res['count'] ?? 0;

$overdue_repayments_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM repayments WHERE status = 'overdue'"));
$overdue_repayments_count = $overdue_repayments_res['count'] ?? 0;

$default_rate = ($total_repayments_count > 0) ? ($overdue_repayments_count / $total_repayments_count) * 100 : 0.0;

// 5. Loan Type Distribution (Donut Chart)
$type_counts_res = mysqli_query($conn, "SELECT LOWER(TRIM(loan_type)) as type_clean, COUNT(*) as count FROM loans GROUP BY loan_type");
$total_types_count = 0;
$loan_types_data = ['personal' => 0, 'business' => 0, 'education' => 0, 'land' => 0];

while($row = mysqli_fetch_assoc($type_counts_res)) {
    $type_clean = $row['type_clean'];
    
    if (strpos($type_clean, 'personal') !== false) $loan_types_data['personal'] += $row['count'];
    else if (strpos($type_clean, 'business') !== false) $loan_types_data['business'] += $row['count'];
    else if (strpos($type_clean, 'education') !== false) $loan_types_data['education'] += $row['count'];
    else if (strpos($type_clean, 'land') !== false) $loan_types_data['land'] += $row['count'];
    else $loan_types_data['personal'] += $row['count']; 
    $total_types_count += $row['count'];
}

//If data exists in the database, the percentages are calculated; otherwise, default values are used to display the UI
$p_pct = $total_types_count > 0 ? round(($loan_types_data['personal'] / $total_types_count) * 100) : 42;
$b_pct = $total_types_count > 0 ? round(($loan_types_data['business'] / $total_types_count) * 100) : 28;
$h_pct = $total_types_count > 0 ? round(($loan_types_data['education'] / $total_types_count) * 100) : 18;
$v_pct = $total_types_count > 0 ? round(($loan_types_data['land'] / $total_types_count) * 100) : 12;

// Calculating Chart Angles (Degrees) Accurately
$p_deg = ($p_pct / 100) * 360;
$b_deg = $p_deg + (($b_pct / 100) * 360);
$h_deg = $b_deg + (($h_pct / 100) * 360);

// 6. Period Summary Report 
$months_array = [
    '01' => 'Jan 2026', '02' => 'Feb 2026', '03' => 'Mar 2026', 
    '04' => 'Apr 2026', '05' => 'May 2026', '06' => 'Jun 2026', 
    '07' => 'Jul 2026', '08' => 'Aug 2026', '09' => 'Sep 2026', 
    '10' => 'Oct 2026', '11' => 'Nov 2026', '12' => 'Dec 2026'
];

$monthly_report_matrix = [];

foreach($months_array as $m_num => $m_lbl) {
    // New Loans & Disbursed
    $loan_m_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count, SUM(amount) as amt FROM loans WHERE (status = 'approved' OR status = 'fully_paid') AND MONTH(applied_date) = '$m_num' AND YEAR(applied_date) = 2026"));
    $disbursed = $loan_m_res['amt'] ?? 0;
    $new_loans = $loan_m_res['count'] ?? 0;

    // Collected
    $repay_m_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount_paid) as collected FROM repayments WHERE status = 'paid' AND MONTH(paid_date) = '$m_num' AND YEAR(paid_date) = 2026"));
    $collected = $repay_m_res['collected'] ?? 0;
    
    // Interest
    $interest_m_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount_paid - amount_due) as interest FROM repayments WHERE status = 'paid' AND MONTH(paid_date) = '$m_num' AND YEAR(paid_date) = 2026"));
    $interest = $interest_m_res['interest'] ?? 0;
    if($interest <= 0 && $collected > 0) {
        $interest = $collected * 0.08; 
    }

    // Default
    $def_m_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM repayments WHERE status = 'overdue' AND MONTH(due_date) = '$m_num' AND YEAR(due_date) = 2026"));
    $default_count = $def_m_res['count'] ?? 0;

    $monthly_report_matrix[$m_lbl] = [
        'new_loans' => $new_loans,
        'disbursed' => $disbursed,
        'collected' => $collected,
        'interest' => $interest,
        'default' => $default_count,
        'rate' => $disbursed > 0 ? round(($collected / $disbursed) * 100, 1) . '%' : '0.0%'
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - Reports & Analytics</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .donut-ring-wrapper {
            width: 160px;
            height: 160px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            background: conic-gradient(
                #3b82f6 0deg <?php echo $p_deg; ?>deg, 
                #10b981 <?php echo $p_deg; ?>deg <?php echo $b_deg; ?>deg, 
                #8b5cf6 <?php echo $b_deg; ?>deg <?php echo $h_deg; ?>deg, 
                #f97316 <?php echo $h_deg; ?>deg 360deg
            );
        }
        .donut-hole-center {
            width: 110px;
            height: 110px;
            background-color: #ffffff;
            border-radius: 50%;
            position: absolute;
        }
    </style>
</head>
<body>

    <header class="navbar-global-top">
        <div class="brand-zone">LoanPro</div>
        <div class="flow-header-title">
            <h2>Report & Analytics</h2>
            <p>Generate & export financial Reports</p>
        </div>
    </header>

    <div class="app-view-wrapper">
        <aside class="sidebar-navigation-panel">
            <ul>
                <li><a href="admin-dashboard.php">Dashboard</a></li>
                <li><a href="loan-application.php">Loan Application</a></li>
                <li><a href="user-management.php">User Management</a></li>
                <li><a href="repayment-monitor.php">Repayment Monitor</a></li>
                <li class="active"><a href="reports-analytics.php">Reports & Analytics</a></li>
                <li><a href="risk-assessment.php">Risk Assessment</a></li>
                <li><a href="#">System Settings</a></li>
            </ul>
        </aside>

        <main class="content-viewport-panel reports-engine-layout">
            
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="stat-counter-card">
                        <span class="card-lbl text-secondary-lbl">Total Disbursed</span>
                        <h3 class="card-count-val text-dark-val">
                            LKR <?php echo $total_disbursed >= 1000000 ? number_format($total_disbursed / 1000000, 1) . 'M' : number_format($total_disbursed); ?>
                        </h3>
                        <span class="card-sub-trend color-blue-trend">Lifetime Volume</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-counter-card">
                        <span class="card-lbl text-secondary-lbl">Monthly Revenue</span>
                        <h3 class="card-count-val text-dark-val">
                            LKR <?php echo $monthly_revenue >= 1000000 ? number_format($monthly_revenue / 1000000, 1) . 'M' : number_format($monthly_revenue); ?>
                        </h3>
                        <span class="card-sub-trend color-green-trend">This Month</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-counter-card">
                        <span class="card-lbl text-secondary-lbl">Active Loans</span>
                        <h3 class="card-count-val text-dark-val"><?php echo number_format($active_loans_count); ?></h3>
                        <span class="card-sub-trend color-orange-trend">Approved Accounts</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-counter-card">
                        <span class="card-lbl text-secondary-lbl">Default Rate</span>
                        <h3 class="card-count-val text-dark-val"><?php echo round($default_rate, 1); ?>%</h3>
                        <span class="card-sub-trend color-red-trend">Risk Exposure</span>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-lg-6">
                    <div class="chart-visual-card">
                        <h5 class="chart-main-title text-center mb-4">Monthly Disbursements & Collections</h5>
                        <div class="mock-bar-chart-container">
                            <div class="chart-bars-wrapper">
                                <?php 
                                $chart_months = ['Oct' => [55, 48, 320], 'Nov' => [72, 68, 410], 'Dec' => [65, 60, 380], 'Jan' => [85, 75, 510], 'Feb' => [80, 72, 490], 'Mar' => [100, 82, 610], 'Apr' => [68, 62, 390]];
                                foreach($chart_months as $m_name => $vals): 
                                ?>
                                <div class="bar-pair-group">
                                    <div class="bar-double">
                                        <span class="bar-top-value"><?php echo $vals[2]; ?></span>
                                        <div class="bar-segment bar-blue" style="height: <?php echo $vals[0]; ?>%;"></div>
                                        <div class="bar-segment bar-green" style="height: <?php echo $vals[1]; ?>%;"></div>
                                    </div>
                                    <span class="bar-axis-lbl"><?php echo $m_name; ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="chart-visual-card">
                        <h5 class="chart-main-title text-center mb-4">Loan Type Distribution</h5>
                        <div class="donut-chart-flex-container d-flex align-items-center justify-content-around">
                            <div class="donut-ring-wrapper">
                                <div class="donut-hole-center"></div>
                            </div>
                            <div class="donut-legend-stack">
                                <div class="donut-legend-item mb-2">
                                    <span class="dot-box d-inline-block" style="width:12px;height:12px;background:#3b82f6;border-radius:50%;"></span>
                                    <span class="lbl ms-1">Personal:</span>
                                    <span class="pct fw-bold"><?php echo $p_pct; ?>%</span>
                                </div>
                                <div class="donut-legend-item mb-2">
                                    <span class="dot-box d-inline-block" style="width:12px;height:12px;background:#10b981;border-radius:50%;"></span>
                                    <span class="lbl ms-1">Business:</span>
                                    <span class="pct fw-bold"><?php echo $b_pct; ?>%</span>
                                </div>
                                <div class="donut-legend-item mb-2">
                                    <span class="dot-box d-inline-block" style="width:12px;height:12px;background:#8b5cf6;border-radius:50%;"></span>
                                    <span class="lbl ms-1">Education:</span>
                                    <span class="pct fw-bold"><?php echo $h_pct; ?>%</span>
                                </div>
                                <div class="donut-legend-item mb-2">
                                    <span class="dot-box d-inline-block" style="width:12px;height:12px;background:#f97316;border-radius:50%;"></span>
                                    <span class="lbl ms-1">Land:</span>
                                    <span class="pct fw-bold"><?php echo $v_pct; ?>%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="report-summary-matrix-card bg-white p-4 rounded shadow-sm">
                <div class="table-header-action-row d-flex justify-content-between align-items-center mb-3">
                    <h5 class="table-main-title m-0">Period Summary Report (2026)</h5>
                    <button class="btn btn-sm btn-primary" onclick="window.print()">Export PDF</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle text-center table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th class="text-start">Month</th>
                                <th>New Loans</th>
                                <th>Disbursed (LKR)</th>
                                <th>Collected (LKR)</th>
                                <th>Interest (LKR)</th>
                                <th>Default Count</th>
                                <th>Collection Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($monthly_report_matrix as $month_lbl => $data): ?>
                            <?php if($data['new_loans'] > 0 || $data['collected'] > 0): // දත්ත ඇති මාස පමණක් Highlight කිරීමට ?>
                            <tr class="table-primary fw-medium">
                            <?php else: ?>
                            <tr>
                            <?php endif; ?>
                                <td class="text-start fw-semibold"><?php echo $month_lbl; ?></td>
                                <td><?php echo $data['new_loans']; ?></td>
                                <td><?php echo number_format($data['disbursed'], 2); ?></td>
                                <td><?php echo number_format($data['collected'], 2); ?></td>
                                <td><?php echo number_format($data['interest'], 2); ?></td>
                                <td><?php echo $data['default']; ?></td>
                                <td class="fw-bold text-success"><?php echo $data['rate']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</body>
</html>