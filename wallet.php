<?php
session_start();
require_once 'db.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$balance_query = "SELECT balance, wallet_id FROM wallets WHERE user_id = ? LIMIT 1";
$stmt = $conn->prepare($balance_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$balance_result = $stmt->get_result();

$available_balance = "0.00";
$wallet_id_display = "WLT-NOT-FOUND";
$wallet_id_raw = 0;

if ($balance_result->num_rows === 1) {
    $wallet_data = $balance_result->fetch_assoc();
    $available_balance = number_format($wallet_data['balance'], 2);
    $wallet_id_raw = $wallet_data['wallet_id'];
    $wallet_id_display = "WLT-2026-" . str_pad($wallet_id_raw, 4, '0', STR_PAD_LEFT);
}


$credit_query = "SELECT SUM(amount) AS total_credit FROM wallet_transactions WHERE wallet_id = ? AND type IN ('topup', 'transfer_received', 'loan_disbursement') AND status = 'completed'";
$stmt2 = $conn->prepare($credit_query);
$stmt2->bind_param("i", $wallet_id_raw);
$stmt2->execute();
$total_credited = number_format($stmt2->get_result()->fetch_assoc()['total_credit'] ?? 0, 0);


$debit_query = "SELECT SUM(amount) AS total_debit FROM wallet_transactions WHERE wallet_id = ? AND type IN ('withdrawal', 'transfer_sent', 'emi_payment') AND status = 'completed'";
$stmt3 = $conn->prepare($debit_query);
$stmt3->bind_param("i", $wallet_id_raw);
$stmt3->execute();
$total_debited = number_format($stmt3->get_result()->fetch_assoc()['total_debit'] ?? 0, 0);


$pending_query = "SELECT SUM(amount) AS total_pending, COUNT(transaction_id) AS pending_count FROM wallet_transactions WHERE wallet_id = ? AND status = 'pending'";
$stmt4 = $conn->prepare($pending_query);
$stmt4->bind_param("i", $wallet_id_raw);
$stmt4->execute();
$pending_data = $stmt4->get_result()->fetch_assoc();
$pending_amount = number_format($pending_data['total_pending'] ?? 0, 0);
$pending_count = $pending_data['pending_count'] ?? 0;

$txn_query = "SELECT * FROM wallet_transactions WHERE wallet_id = ? ORDER BY created_at DESC LIMIT 5";
$stmt5 = $conn->prepare($txn_query);
$stmt5->bind_param("i", $wallet_id_raw);
$stmt5->execute();
$transactions = $stmt5->get_result();


$breakdown_query = "SELECT 
    SUM(CASE WHEN type = 'emi_payment' THEN amount ELSE 0 END) AS emi_total,
    SUM(CASE WHEN type = 'transfer_sent' THEN amount ELSE 0 END) AS transfer_total,
    SUM(CASE WHEN type = 'withdrawal' THEN amount ELSE 0 END) AS withdrawal_total
    FROM wallet_transactions WHERE wallet_id = ? AND status = 'completed'";

$stmt6 = $conn->prepare($breakdown_query);
$stmt6->bind_param("i", $wallet_id_raw);
$stmt6->execute();
$breakdown_data = $stmt6->get_result()->fetch_assoc();

$emi_val = $breakdown_data['emi_total'] ?? 0;
$transfer_val = $breakdown_data['transfer_total'] ?? 0;
$others_val = $breakdown_data['withdrawal_total'] ?? 0;
$total_expenses = $emi_val + $transfer_val + $others_val; 


$emi_pct = $total_expenses > 0 ? round(($emi_val / $total_expenses) * 100) : 0;
$transfer_pct = $total_expenses > 0 ? round(($transfer_val / $total_expenses) * 100) : 0;
$others_pct = $total_expenses > 0 ? round(($others_val / $total_expenses) * 100) : 0;


if($total_expenses == 0) {
    $emi_pct = 70; $transfer_pct = 20; $others_pct = 10;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - My Wallet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header class="navbar-global-top">
        <div class="brand-zone" onclick="location.href='dashboard.php'">LoanPro</div>
        <div class="flow-header-title">
            <h2>My Wallet</h2>
            <p>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></p>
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
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="my-loans.php">My Loans</a></li>
                <li><a href="apply-loan.php">Apply For Loan</a></li>
                <li><a href="repayment-schedule.php">Repayment Schedule</a></li>
                <li><a href="payment-history.php">Payment History</a></li>
                <li><a href="notifications.php">Notifications</a></li>
                <li class="active"><a href="wallet.php">Wallet</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </aside>

        <main class="content-viewport-panel wallet-module-layout">
            
           <div class="wallet-sub-tabs d-flex flex-nowrap gap-2 mb-4 w-100">
                <a href="wallet.php" class="tab-btn active text-decoration-none flex-fill text-center">Wallet Overview</a>
                <a href="topup.php" class="tab-btn text-decoration-none flex-fill text-center">Top-Up Wallet</a>
                <a href="Transfer-found.php" class="tab-btn text-decoration-none flex-fill text-center">Transfer Funds</a>
                <a href="pay-emi.php" class="tab-btn text-decoration-none flex-fill text-center">Pay EMI</a>
                <a href="withdrawal.php" class="tab-btn text-decoration-none flex-fill text-center">Withdraw</a>
                <a href="transaction-history.php" class="tab-btn text-decoration-none flex-fill text-center">Transaction History</a>
            </div>
            <div class="row g-4 mb-4">
                <div class="col-xl-4 col-md-6">
                    <div class="wallet-stat-card core-balance-card p-4 text-white h-100 d-flex flex-column justify-content-between" style="min-height: 165px;">
                        <div>
                            <span class="card-meta-title text-uppercase">Available Balance</span>
                            <h2 class="main-balance-val my-2">LKR <?php echo $available_balance; ?></h2>
                            <span class="wallet-id-lbl"><?php echo $wallet_id_display; ?></span>
                        </div>
                        <div class="card-action-triggers d-flex gap-2 mt-3">
                            <button class="btn-wallet-action light-btn" onclick="location.href='topup.php'">Top-up</button>
                            <button class="btn-wallet-action border-btn" onclick="location.href='Transfer-found.php'">Transfer</button>
                            <button class="btn-wallet-action border-btn" onclick="location.href='withdrawal.php'">Withdraw</button>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4 col-md-6">
                    <div class="wallet-stat-card border-left-success p-4 h-100 d-flex flex-column justify-content-center" style="min-height: 165px;">
                        <span class="card-meta-title text-muted text-uppercase">Total Credited</span>
                        <h3 class="stat-amount text-success my-2">LKR <?php echo $total_credited; ?></h3>
                        <span class="stat-indicator text-success"><svg width="12" height="12" fill="currentColor" class="bi bi-arrow-up" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M8 15a.5.5 0 0 0 .5-.5V2.707l3.146 3.147a.5.5 0 0 0 .708-.708l-4-4a.5.5 0 0 0-.708 0l-4 4a.5.5 0 1 0 .708.708L7.5 2.707V14.5a.5.5 0 0 0 .5.5z"/></svg> Credit Processed</span>
                    </div>
                </div>

                <div class="col-xl-4 col-md-6">
                    <div class="wallet-stat-card border-left-danger p-4 h-100 d-flex flex-column justify-content-center" style="min-height: 165px;">
                        <span class="card-meta-title text-muted text-uppercase">Total Debited</span>
                        <h3 class="stat-amount text-danger my-2">LKR <?php echo $total_debited; ?></h3>
                        <span class="stat-indicator text-danger"><svg width="12" height="12" fill="currentColor" class="bi bi-arrow-down" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M8 1a.5.5 0 0 1 .5.5v11.793l3.146-3.147a.5.5 0 0 1 .708.708l-4 4a.5.5 0 0 1-.708 0l-4-4a.5.5 0 0 1 .708-.708L7.5 13.293V1.5A.5.5 0 0 1 8 1z"/></svg> Debit Settled</span>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="wallet-stat-card border-left-warning p-4">
                        <span class="card-meta-title text-muted text-uppercase">Pending</span>
                        <h3 class="stat-amount text-warning my-2">LKR <?php echo $pending_amount; ?></h3>
                        <span class="stat-subtext text-muted"><?php echo $pending_count; ?> transaction(s)</span>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="wallet-stat-card border-left-purple p-4">
                        <span class="card-meta-title text-muted text-uppercase">Saved</span>
                        <h3 class="stat-amount text-purple my-2">LKR 15,000</h3>
                        <span class="stat-subtext text-purple">2 active goals</span>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                
                <div class="col-xl-8">
                    <div class="wallet-data-table-card p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="panel-main-title m-0">Recent Transactions</h5>
                            <a href="transaction-history.php" class="view-all-link text-decoration-none fw-semibold">View All &rarr;</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-borderless align-middle text-center data-sheet-table">
                                <thead>
                                    <tr>
                                        <th>TXN ID</th>
                                        <th>Description</th>
                                        <th>Date</th>
                                        <th>Amount (LKR)</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    if ($transactions->num_rows > 0) {
                                        while ($row = $transactions->fetch_assoc()) {
                                            $is_debit = in_array($row['type'], ['withdrawal', 'transfer_sent', 'emi_payment']);
                                            $amount_class = $is_debit ? 'text-danger' : 'text-success';
                                            $amount_sign = $is_debit ? '-LKR ' : '+LKR ';
                                            
                                            $status_pill = 'status-success';
                                            if ($row['status'] === 'pending') $status_pill = 'bg-warning text-dark';
                                            if ($row['status'] === 'failed') $status_pill = 'bg-danger text-white';
                                    ?>
                                    <tr>
                                        <td>TXN-<?php echo str_pad($row['transaction_id'], 4, '0', STR_PAD_LEFT); ?></td>
                                        <td><?php echo htmlspecialchars($row['description'] ?? ucfirst($row['type'])); ?></td>
                                        <td class="text-capitalize"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                        <td class="<?php echo $amount_class; ?> fw-medium"><?php echo $amount_sign . number_format($row['amount'], 2); ?></td>
                                        <td class="text-capitalize"><?php echo $is_debit ? 'Debit' : 'Credit'; ?></td>
                                        <td><span class="status-pill <?php echo $status_pill; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                    </tr>
                                    <?php 
                                        }
                                    } else {
                                        echo '<tr><td colspan="6" class="text-center text-muted p-4">No transactions found for this account.</td></tr>';
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4">
                    <div class="wallet-data-table-card p-4">
                        <h5 class="panel-main-title mb-4">Spending Breakdown</h5>
                        
                        <div class="spending-breakdown-list">
                            <div class="breakdown-item mb-4">
                                <div class="d-flex justify-content-between font-12 fw-medium mb-1">
                                    <span class="text-muted">EMI Payment</span>
                                    <span class="text-dark"><?php echo $emi_pct; ?>%</span>
                                </div>
                                <div class="progress progress-custom"><div class="progress-bar bg-blue-bar" style="width: <?php echo $emi_pct; ?>%"></div></div>
                            </div>
                            
                            <div class="breakdown-item mb-4">
                                <div class="d-flex justify-content-between font-12 fw-medium mb-1">
                                    <span class="text-muted">Transfer</span>
                                    <span class="text-dark"><?php echo $transfer_pct; ?>%</span>
                                </div>
                                <div class="progress progress-custom"><div class="progress-bar bg-orange-bar" style="width: <?php echo $transfer_pct; ?>%"></div></div>
                            </div>
                            
                            <div class="breakdown-item">
                                <div class="d-flex justify-content-between font-12 fw-medium mb-1">
                                    <span class="text-muted">Withdrawals / Others</span>
                                    <span class="text-dark"><?php echo $others_pct; ?>%</span>
                                </div>
                                <div class="progress progress-custom"><div class="progress-bar bg-danger-bar" style="width: <?php echo $others_pct; ?>%"></div></div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

        </main>
    </div>

</body>
</html>