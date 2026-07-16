<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}

require_once 'db.php';

$active_res = $conn->query("SELECT COUNT(*) AS total FROM loans WHERE status = 'approved'");
$active_loans_count = $active_res->fetch_assoc()['total'] ?? 0;

$disbursed_res = $conn->query("SELECT SUM(amount) AS total FROM loans WHERE status IN ('approved', 'fully_paid')");
$total_disbursed = $disbursed_res->fetch_assoc()['total'] ?? 0.00;

$pending_res = $conn->query("SELECT COUNT(*) AS total FROM loans WHERE status = 'pending'");
$pending_review_count = $pending_res->fetch_assoc()['total'] ?? 0;

$overdue_res = $conn->query("SELECT COUNT(DISTINCT loan_id) AS total FROM repayments WHERE status = 'overdue'");
$overdue_count = $overdue_res->fetch_assoc()['total'] ?? 0;

$risk_amount_res = $conn->query("SELECT SUM(amount_due - amount_paid) AS total_at_risk FROM repayments WHERE status = 'overdue'");
$total_risk_amount = $risk_amount_res->fetch_assoc()['total_at_risk'] ?? 0.00;

// Portfolio mix
$portfolio_res = $conn->query("SELECT loan_type, COUNT(*) as count FROM loans GROUP BY loan_type");
$portfolio_counts = ['Personal' => 0, 'Business' => 0, 'Education' => 0, 'Land' => 0];

while ($p_row = $portfolio_res->fetch_assoc()) {
    $type = ucfirst(trim(strtolower($p_row['loan_type'])));
    $portfolio_counts[$type] = (int)$p_row['count'];
}

// Recent applications
$recent_apps_sql = "SELECT l.*, u.full_name 
                    FROM loans l 
                    JOIN users u ON l.user_id = u.id 
                    ORDER BY l.applied_date DESC LIMIT 5";
$recent_apps_result = $conn->query($recent_apps_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /*  Layout & Footer fixes to snap to bottom */
        .content-viewport-panel {
            display: flex;
            flex-direction: column;
            min-height: calc(100vh - 70px); /* Adjust based on navbar height */
        }
        .dashboard-content-area {
            flex: 1;
        }
        .admin-footer-zone {
            background-color: #ffffff;
            border-top: 1px solid #e2e8f0;
            padding: 15px 20px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.85rem;
            color: #64748b;
            margin-top: 30px;
            border-radius: 6px;
        }
    </style>
</head>
<body>

<header class="navbar-global-top">
    <div class="brand-zone">LoanPro</div>
    <div class="flow-header-title">
        <h2>Admin Dashboard</h2>
        <p>System Analytics & Overview</p>
    </div>
    <div class="search-wrapper-zone">
        <div class="navbar-search-relative">
            <input type="text" placeholder="Search...">
            <span class="search-icon-svg">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
            </span>
        </div>
    </div>
</header>

<div class="app-view-wrapper">
    <aside class="sidebar-navigation-panel">
        <ul>
            <li class="active"><a href="admin-dashboard.php">Dashboard</a></li>
            <li><a href="loan-application.php">Loan Applications</a></li>
            <li><a href="user-management.php">User Management</a></li>
            <li><a href="repayment-monitor.php">Repayment Monitor</a></li>
            <li><a href="reports-analytics.php">Reports & Analytics</a></li>
            <li><a href="risk-assessment.php">Risk Assessment</a></li>
            <li><a href="#">System Settings</a></li>
        </ul>
    </aside>

    <main class="content-viewport-panel admin-engine-layout">
        <div class="dashboard-content-area">
            <!-- Top Metrics Row -->
            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <div class="stat-metric-card border-blue">
                        <span class="card-title">Active Loans</span>
                        <h3 class="card-value"><?php echo number_format($active_loans_count); ?></h3>
                        <span class="card-trend trend-up">+8% this month</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-metric-card border-green">
                        <span class="card-title">Total Disbursed</span>
                        <h3 class="card-value">LKR <?php echo number_format($total_disbursed, 0); ?></h3>
                        <span class="card-trend trend-up">+18% YTD</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-metric-card border-yellow">
                        <span class="card-title">Pending Review</span>
                        <h3 class="card-value"><?php echo $pending_review_count; ?></h3>
                        <span class="card-trend trend-warning">
                            <?php echo ($pending_review_count > 0) ? 'Needs Attention' : 'All Cleared'; ?>
                        </span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-metric-card border-red">
                        <span class="card-title">Default Rate</span>
                        <h3 class="card-value">0.8%</h3>
                        <span class="card-trend trend-down-good">-0.2% improved</span>
                    </div>
                </div>
            </div>

            <!-- Sub Metrics Row -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="stat-metric-card">
                        <span class="card-title-grey">Monthly Revenue</span>
                        <h4 class="card-value-sub">LKR 14.2M</h4>
                        <span class="card-trend trend-up">+12% vs last</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-metric-card">
                        <span class="card-title-grey">New Loans (This Month)</span>
                        <h4 class="card-value-sub"><?php echo $active_loans_count; ?></h4>
                        <span class="card-trend trend-down">Live dynamic sync</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-metric-card">
                        <span class="card-title-grey">Overdue Accounts</span>
                        <h4 class="card-value-sub"><?php echo $overdue_count; ?></h4>
                        <span class="card-trend trend-down" style="color: #ef4444 !important;">
                            LKR <?php echo number_format($total_risk_amount, 0); ?> at Risk
                        </span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-metric-card">
                        <span class="card-title-grey">Avg Loan Size</span>
                        <h4 class="card-value-sub">LKR 52,400</h4>
                        <span class="card-trend trend-up">+3% vs last qtr</span>
                    </div>
                </div>
            </div>

            <!-- Graphs Section -->
            <div class="row g-4 mb-4">
                <div class="col-lg-7">
                    <div class="chart-container-box">
                        <h5 class="chart-box-title">Monthly Loan Disbursements & Collections</h5>
                        <div class="chart-canvas-relative" style="height: 230px;">
                            <canvas id="disbursementsBarChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="chart-container-box">
                        <h5 class="chart-box-title">Loan Portfolio Mix</h5>
                        <div class="chart-canvas-relative" style="height: 230px; position: relative;">
                            <canvas id="portfolioDonutChart"></canvas>
                            <div class="donut-center-total-value" style="position: absolute; top: 45%; left: 50%; transform: translate(-50%, -50%); font-family: 'Poppins'; font-weight: 700; font-size: 24px; color: #1e293b; text-align: center;">
                                <?php echo array_sum($portfolio_counts); ?>
                                <div style="font-size: 11px; font-weight: 500; color: #64748b; text-transform: uppercase; margin-top: -3px;">Total</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Dynamic Tables Section -->
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="data-table-container-card">
                        <h5 class="table-box-title">Recent Applications</h5>
                        <table class="table admin-custom-matrix align-middle">
                            <thead>
                                <tr>
                                    <th>Applicant</th>
                                    <th>Type</th>
                                    <th>Amount</th>
                                    <th>AI Score</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($recent_apps_result && $recent_apps_result->num_rows > 0) {
                                    while ($app = $recent_apps_result->fetch_assoc()) {
                                        $status_class = 'pill-pending';
                                        $status_text = ucfirst($app['status']);

                                        if ($app['status'] == 'approved') {
                                            $status_class = 'pill-approved';
                                        } elseif ($app['status'] == 'rejected') {
                                            $status_class = 'pill-review';
                                            $status_text = 'Rejected';
                                        }
                                        ?>
                                        <tr>
                                            <td class="fw-medium"><?php echo htmlspecialchars($app['full_name']); ?></td>
                                            <td><?php echo htmlspecialchars($app['loan_type']); ?></td>
                                            <td>LKR <?php echo number_format($app['amount'], 2); ?></td>
                                            <td><b style="color: #2563eb;"><?php echo $app['priority_score']; ?></b>/100</td>
                                            <td><span class="admin-pill-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                                        </tr>
                                        <?php
                                    }
                                } else {
                                    echo "<tr><td colspan='5' class='text-center text-muted py-3'>No recent loan applications registered.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- System Health Monitoring -->
                <div class="col-lg-4">
                    <div class="data-table-container-card">
                        <h5 class="table-box-title text-center">System Health</h5>
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="health-mini-tile">
                                    <span class="tile-lbl">API Response</span>
                                    <span class="tile-val val-green">42ms</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="health-mini-tile">
                                    <span class="tile-lbl">Server Uptime</span>
                                    <span class="tile-val val-green">99.8%</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="health-mini-tile">
                                    <span class="tile-lbl">DB Load</span>
                                    <span class="tile-val val-blue">34%</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="health-mini-tile">
                                    <span class="tile-lbl">Error Rate</span>
                                    <span class="tile-val val-green">0.02%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ADDED: Dynamic Alignment Matching Footer -->
        <footer class="admin-footer-zone d-flex justify-content-between align-items-center">
            <div>
                &copy; <?php echo date('Y'); ?> <strong>LoanPro</strong>. All rights reserved.
            </div>
            <div class="fw-medium text-dark text-end">
                Powered by <span style="color: #2563eb;">EgoTechWorld (PVT) LTD</span>
            </div>
        </footer>

    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Bar chart
    const ctxBar = document.getElementById('disbursementsBarChart').getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: ['Oct', 'Nov', 'Dec', 'Jan', 'Feb', 'Mar', 'Apr'],
            datasets: [
                {
                    label: 'Disbursed',
                    data: [320, 410, 380, 510, 490, 610, 390],
                    backgroundColor: '#5893ff',
                    borderRadius: 4
                },
                {
                    label: 'Collected',
                    data: [290, 350, 320, 450, 430, 540, 360],
                    backgroundColor: '#10b981',
                    borderRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { family: 'Poppins', size: 11 } } } },
            scales: {
                x: { grid: { display: false }, ticks: { font: { family: 'Poppins', size: 11 } } },
                y: { border: { dash: [4, 4] }, ticks: { font: { family: 'Poppins', size: 11 } } }
            }
        }
    });

    // Donut chart
    const ctxDonut = document.getElementById('portfolioDonutChart').getContext('2d');
    const portfolioDataFromPHP = <?php echo json_encode(array_values($portfolio_counts)); ?>;
    const portfolioLabelsFromPHP = <?php echo json_encode(array_keys($portfolio_counts)); ?>;

    new Chart(ctxDonut, {
        type: 'doughnut',
        data: {
            labels: portfolioLabelsFromPHP,
            datasets: [{
                data: portfolioDataFromPHP,
                backgroundColor: ['#3b66f5', '#10b981', '#a855f7', '#f97316', '#ec4899', '#64748b'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: { 
                legend: { 
                    position: 'bottom', 
                    labels: { 
                        boxWidth: 12, 
                        font: { family: 'Poppins', size: 11 },
                        padding: 15
                    } 
                } 
            }
        }
    });
</script>
</body>
</html>