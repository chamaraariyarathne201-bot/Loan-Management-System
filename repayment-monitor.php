<?php
require_once 'db.php'; 

// 1. Collected (Total)
$collected_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount_paid) as total FROM repayments WHERE status = 'paid'"));
$total_collected = $collected_res['total'] ?? 0.00;

// 2. Overdue Amount & Accounts
$overdue_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT loan_id) as acc_count, SUM(amount_due - amount_paid) as total_amt FROM repayments WHERE status = 'overdue'"));
$overdue_count = $overdue_res['acc_count'] ?? 0;
$overdue_amt = $overdue_res['total_amt'] ?? 0.00;

// 3. On-Time Rate Calculation
$total_repayments_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM repayments"));
$total_repayments_count = $total_repayments_res['count'] ?? 0;

$paid_repayments_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM repayments WHERE status = 'paid'"));
$paid_repayments_count = $paid_repayments_res['count'] ?? 0;

$on_time_rate = ($total_repayments_count > 0) ? ($paid_repayments_count / $total_repayments_count) * 100 : 100;

// 4. Defaulted Loans (Overdue by more than 30 days)
$defaulted_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT loan_id) as count FROM repayments WHERE status = 'overdue' AND due_date < DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)"));
$defaulted_loans_count = $defaulted_res['count'] ?? 0;

// 5. Overdue Accounts Query
$overdue_query = "SELECT r.*, l.loan_id, l.loan_type, u.full_name, u.phone 
                  FROM repayments r 
                  JOIN loans l ON r.loan_id = l.loan_id 
                  JOIN users u ON l.user_id = u.id 
                  WHERE r.status = 'overdue' 
                  ORDER BY r.due_date ASC";
$overdue_result = mysqli_query($conn, $overdue_query);

// 6. Recent Wallet Transactions History
$history_query = "SELECT wt.*, w.user_id, u.full_name 
                  FROM wallet_transactions wt
                  JOIN wallets w ON wt.wallet_id = w.wallet_id
                  JOIN users u ON w.user_id = u.id
                  ORDER BY wt.created_at DESC LIMIT 10";
$history_result = mysqli_query($conn, $history_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - Repayment Monitor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Table dynamic badge fixes */
        .badge-repay-success { background-color: #d1e7dd; color: #0f5132; padding: 5px 10px; border-radius: 20px; font-size: 0.85rem; font-weight: 500; }
        .badge-repay-failed { background-color: #f8d7da; color: #842029; padding: 5px 10px; border-radius: 20px; font-size: 0.85rem; font-weight: 500; }
        .btn-pill-orange { background-color: #f97316; color: white; border: none; padding: 4px 12px; border-radius: 20px; font-size: 0.85rem; }
        .btn-pill-red { background-color: #ef4444; color: white; border: none; padding: 4px 12px; border-radius: 20px; font-size: 0.85rem; }
    </style>
</head>
<body>

    <header class="navbar-global-top">
        <div class="brand-zone">LoanPro</div>
        <div class="flow-header-title">
            <h2>Repayment Monitor</h2>
            <p>RealTime Repayment tracking</p>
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
                <li class="active"><a href="repayment-monitor.php">Repayment Monitor</a></li>
                <li><a href="reports-analytics.php">Reports & Analytics</a></li>
                <li><a href="risk-assessment.php">Risk Assessment</a></li>
                <li><a href="#">System Settings</a></li>
            </ul>
        </aside>

        <main class="content-viewport-panel repayment-engine-layout p-4">
            
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="stat-counter-card bg-white p-3 rounded shadow-sm">
                        <span class="card-lbl text-muted d-block mb-1 fs-7">Collected (Total)</span>
                        <h3 class="card-count-val fw-bold m-0">
                            LKR <?php echo $total_collected >= 1000000 ? number_format($total_collected / 1000000, 1) . 'M' : number_format($total_collected, 2); ?>
                        </h3>
                        <span class="text-primary fs-7">Live Earnings</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-counter-card bg-white p-3 rounded shadow-sm">
                        <span class="card-lbl text-muted d-block mb-1 fs-7">Overdue Amount</span>
                        <h3 class="card-count-val fw-bold m-0 text-danger">
                            LKR <?php echo $overdue_amt >= 100000 ? number_format($overdue_amt / 1000, 0) . 'K' : number_format($overdue_amt, 2); ?>
                        </h3>
                        <span class="text-danger fs-7"><?php echo $overdue_count; ?> Accounts</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-counter-card bg-white p-3 rounded shadow-sm">
                        <span class="card-lbl text-muted d-block mb-1 fs-7">On-Time Rate</span>
                        <h3 class="card-count-val fw-bold m-0 text-success"><?php echo round($on_time_rate, 1); ?>%</h3>
                        <span class="text-success fs-7">Overall Rate</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-counter-card bg-white p-3 rounded shadow-sm">
                        <span class="card-lbl text-muted d-block mb-1 fs-7">Defaulted Loans</span>
                        <h3 class="card-count-val fw-bold m-0 text-warning"><?php echo $defaulted_loans_count; ?></h3>
                        <span class="text-warning fs-7">Action Needed</span>
                    </div>
                </div>
            </div>

            <div class="overdue-alert-container bg-white p-4 rounded shadow-sm mb-4">
                <h5 class="section-alert-title fw-bold text-danger mb-3">Overdue Accounts — Immediate Action Required</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Customer</th>
                                <th>Loan ID</th>
                                <th>EMI (LKR)</th>
                                <th>Days Overdue</th>
                                <th>Total Due</th>
                                <th>Contact</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($overdue_result) > 0): ?>
                                <?php while($overdue = mysqli_fetch_assoc($overdue_result)): 
                                    $days_overdue = (strtotime(date('Y-m-d')) - strtotime($overdue['due_date'])) / (60 * 60 * 24);
                                    $days_display = ($days_overdue > 0) ? round($days_overdue) : 0;
                                    
                                 
                                    $penalty = $overdue['penalty_fee'] ?? 0;
                                    $total_due = ($overdue['amount_due'] - $overdue['amount_paid']) + $penalty;
                                ?>
                                <tr>
                                    <td class="fw-semibold"><?php echo htmlspecialchars($overdue['full_name']); ?></td>
                                    <td><span class="badge bg-secondary">LN-<?php echo $overdue['loan_id']; ?></span></td>
                                    <td><?php echo number_format($overdue['amount_due'], 2); ?></td>
                                    <td class="text-danger fw-bold"><?php echo $days_display; ?> Days</td>
                                    <td class="fw-bold text-dark"><?php echo number_format($total_due, 2); ?></td>
                                    <td><?php echo htmlspecialchars($overdue['phone'] ?? 'N/A'); ?></td>
                                    <td class="text-center">
                                        <?php if($days_display > 10): ?>
                                            <button class="btn-pill-red" onclick="alert('Reminder Sent to <?php echo htmlspecialchars($overdue['full_name']); ?>')">Send Reminder</button>
                                        <?php else: ?>
                                            <button class="btn-pill-orange" onclick="alert('Triggering Auto Debit Process...')">Auto Debit</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No overdue accounts records found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="transaction-history-matrix-card bg-white p-4 rounded shadow-sm">
                <h5 class="fw-bold mb-3">Recent Wallet Transactions</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>TXN ID</th>
                                <th>Customer</th>
                                <th>Loan ID / Ref</th>
                                <th>Type</th>
                                <th>Amount (LKR)</th>
                                <th>Date</th>
                                <th>Method</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($history_result) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($history_result)): 
                                    $formatted_type = ucwords(str_replace('_', ' ', $row['type'] ?? 'Transaction'));
                                    
                            
                                    $status_check = strtolower($row['status'] ?? '');
                                    $status_class = ($status_check == 'completed' || $status_check == 'success') ? 'badge-repay-success' : 'badge-repay-failed';
                                    $status_label = ($status_check == 'completed' || $status_check == 'success') ? 'Success' : 'Failed';
                                    
                                    $ref_id = $row['reference_id'] ?? null;
                                ?>
                                <tr>
                                    <td class="text-muted">#TXN-<?php echo $row['transaction_id']; ?></td>
                                    <td class="fw-semibold"><?php echo htmlspecialchars($row['full_name']); ?></td>
                                    <td><?php echo $ref_id ? 'LN-'.$ref_id : '-'; ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo $formatted_type; ?></span></td>
                                    <td class="fw-bold"><?php echo number_format($row['amount'], 2); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                    <td><span class="text-muted">Wallet Engine</span></td>
                                    <td><span class="<?php echo $status_class; ?>"><?php echo $status_label; ?></span></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">No transaction history found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>