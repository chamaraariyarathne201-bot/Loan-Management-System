<?php

require_once 'db.php';


$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 1;


$total_transactions_count = 0;
$total_credited = 0.00;
$total_overdue_repayments = 0.00;
$overdue_repayments_count = 0;


$count_query = "SELECT COUNT(*) as total_count FROM wallet_transactions wt 
                JOIN wallets w ON wt.wallet_id = w.wallet_id 
                WHERE w.user_id = $user_id";
$count_res = $conn->query($count_query);
if ($count_res) {
    $total_transactions_count = intval($count_res->fetch_assoc()['total_count']);
}


$credit_query = "SELECT SUM(wt.amount) as total_credit FROM wallet_transactions wt 
                 JOIN wallets w ON wt.wallet_id = w.wallet_id 
                 WHERE w.user_id = $user_id AND wt.type IN ('topup', 'transfer_received', 'loan_disbursement') AND wt.status = 'completed'";
$credit_res = $conn->query($credit_query);
if ($credit_res) {
    $total_credited = floatval($credit_res->fetch_assoc()['total_credit']);
}


$overdue_query = "SELECT COUNT(*) as overdue_count, SUM(amount_due - amount_paid + penalty_fee) as overdue_sum FROM repayments r 
                  JOIN loans l ON r.loan_id = l.loan_id 
                  WHERE l.user_id = $user_id AND r.status = 'overdue'";
$overdue_res = $conn->query($overdue_query);
if ($overdue_res) {
    $overdue_data = $overdue_res->fetch_assoc();
    $overdue_repayments_count = intval($overdue_data['overdue_count']);
    $total_overdue_repayments = floatval($overdue_data['overdue_sum']);
}


$transactions_list = [];

$ledger_query = "SELECT wt.transaction_id, wt.type, wt.amount, wt.description, wt.status, wt.created_at 
                 FROM wallet_transactions wt
                 JOIN wallets w ON wt.wallet_id = w.wallet_id
                 WHERE w.user_id = $user_id 
                 ORDER BY wt.created_at DESC";

$ledger_res = $conn->query($ledger_query);
if ($ledger_res && $ledger_res->num_rows > 0) {
    while ($row = $ledger_res->fetch_assoc()) {
        $transactions_list[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Transaction History</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="ln-pr-dashboard-root">

    <header class="ln-pr-top-blue-bar">
        <div class="d-flex align-items-center gap-5">
            <div class="ln-pr-logo-text">LoanPro</div>
            <div class="ln-pr-title-block">
                <h1>My Wallet</h1>
                <p>Balance , Transfers & Top-up</p>
            </div>
        </div>
        <div class="ln-pr-search-box-wrap">
            <input type="text" class="ln-pr-search-field" placeholder="">
            <i class="bi bi-search ln-pr-search-icon"></i>
        </div>
    </header>

    <div class="ln-pr-body-split-container">
        
        <div class="ln-pr-left-sidebar-panel">
            <ul class="ln-pr-sidebar-ul">
                <li><a href="dashboard.php" class="ln-pr-sidebar-link">Dashboard</a></li>
                <li><a href="my-loans.php" class="ln-pr-sidebar-link">My Loans</a></li>
                <li><a href="apply-loan.php" class="ln-pr-sidebar-link">Apply For Loan</a></li>
                <li><a href="repayment-schedule.php" class="ln-pr-sidebar-link">Repayment Schedule</a></li>
                <li><a href="payment-history.php" class="ln-pr-sidebar-link">Payment History</a></li>
                <li><a href="notifications.php" class="ln-pr-sidebar-link">Notifications</a></li>
                <li><a href="wallet.php" class="ln-pr-sidebar-link active-item">Wallet</a></li>
                <li><a href="profile.php" class="ln-pr-sidebar-link">Profile</a></li>
                <li><a href="support.php" class="ln-pr-sidebar-link">Help & Support</a></li>
            </ul>
        </div>

        <div class="ln-pr-right-content-panel">
            
          <div class="wallet-sub-tabs d-flex flex-nowrap gap-2 mb-4 w-100">
                <a href="wallet.php" class="tab-btn active text-decoration-none flex-fill text-center">Wallet Overview</a>
                <a href="topup.php" class="tab-btn text-decoration-none flex-fill text-center">Top-Up Wallet</a>
                <a href="Transfer-found.php" class="tab-btn text-decoration-none flex-fill text-center">Transfer Funds</a>
                <a href="pay-emi.php" class="tab-btn text-decoration-none flex-fill text-center">Pay EMI</a>
                <a href="withdrawal.php" class="tab-btn text-decoration-none flex-fill text-center">Withdraw</a>
                <a href="transaction-history.php" class="tab-btn text-decoration-none flex-fill text-center">Transaction History</a>
            </div>

            <div class="card ln-pr-white-card-block">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="ln-pr-txn-title">All Transactions</h5>
                    <div class="d-flex gap-2 align-items-center">
                        <input type="text" class="ln-pr-txn-search-bar" placeholder="Search ...">
                        <button class="ln-pr-btn-export" onclick="window.print()">Export PDF</button>
                        <button class="ln-pr-btn-export" onclick="exportTableToCSV('transactions.csv')">Export CSV</button>
                    </div>
                </div>

                <div class="row g-3 mb-5">
                    <div class="col-md-3">
                        <div class="ln-pr-summary-card border-blue">
                            <span class="card-label text-primary-label" style="font-size: 11px; font-weight: 600; text-transform: uppercase; color: #3b59ff;">TOTAL ENTRIES</span>
                            <span class="card-value"><?php echo $total_transactions_count; ?> Txns</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="ln-pr-summary-card border-green">
                            <span class="card-label text-green-label">TOTAL CREDITED</span>
                            <span class="card-value text-green-val">LKR <?php echo number_format($total_credited, 2); ?></span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="ln-pr-summary-card border-red">
                            <span class="card-label text-red-label">OVERDUE AMOUNT</span>
                            <span class="card-value text-red-val">LKR <?php echo number_format($total_overdue_repayments, 2); ?></span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="ln-pr-summary-card border-orange">
                            <span class="card-label text-orange-label">OVERDUE COUNT</span>
                            <span class="card-value text-orange-val"><?php echo $overdue_repayments_count; ?></span>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle ln-pr-txn-table mb-0">
                        <thead>
                            <tr>
                                <th>TXN ID</th>
                                <th>DESCRIPTION</th>
                                <th>DATE</th>
                                <th>AMOUNT(LKR)</th>
                                <th>METHOD</th>
                                <th>TYPE</th>
                                <th>STATUS</th>
                                <th class="text-center">RECEIPT</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(!empty($transactions_list)): ?>
                                <?php foreach($transactions_list as $txn): 
                                    
                                    $is_credit = in_array($txn['type'], ['topup', 'transfer_received', 'loan_disbursement']);
                                    
                                    $amount_class = $is_credit ? 'amt-credit' : 'amt-debit';
                                    $amount_prefix = $is_credit ? '+ ' : '- ';
                                    
                                    $type_badge = $is_credit ? 'badge-credit' : 'badge-debit';
                                    $type_label = $is_credit ? 'Credit' : 'Debit';
                                    
                               
                                    $status_state = strtolower($txn['status']);
                                    if ($status_state === 'completed' || $status_state === 'success') {
                                        $status_badge = 'badge-success-state';
                                        $status_label = 'Success';
                                    } elseif ($status_state === 'pending') {
                                        $status_badge = 'badge-pending-state';
                                        $status_label = 'Pending';
                                    } else {
                                        $status_badge = 'badge-failed-state';
                                        $status_label = 'Failed';
                                    }

                                   
                                    if ($txn['type'] === 'topup' || $txn['type'] === 'withdrawal') {
                                        $payment_method = 'Bank/Card';
                                    } elseif ($txn['type'] === 'emi_payment') {
                                        $payment_method = 'Wallet (EMI)';
                                    } else {
                                        $payment_method = 'Online';
                                    }
                                ?>
                                <tr>
                                    <td class="txn-id">TXN-<?php echo str_pad($txn['transaction_id'], 4, '0', STR_PAD_LEFT); ?></td>
                                    <td class="text-dark"><?php echo htmlspecialchars($txn['description']); ?></td>
                                    <td class="text-secondary"><?php echo date('M d, Y', strtotime($txn['created_at'])); ?></td>
                                    <td class="<?php echo $amount_class; ?>"><?php echo $amount_prefix . number_format($txn['amount'], 2); ?></td>
                                    <td class="text-dark"><?php echo $payment_method; ?></td>
                                    <td><span class="<?php echo $type_badge; ?>"><?php echo $type_label; ?></span></td>
                                    <td><span class="<?php echo $status_badge; ?>"><?php echo $status_label; ?></span></td>
                                    <td class="text-center">
                                        <button class="btn-receipt-pdf" onclick="window.print()">
                                            <i class="bi bi-download me-1"></i> PDF
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-secondary">No transaction history found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>

    <script>
      
        document.querySelector('.ln-pr-txn-search-bar').addEventListener('keyup', function(e) {
            let value = e.target.value.toLowerCase();
            let rows = document.querySelectorAll('.ln-pr-txn-table tbody tr');
            rows.forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(value) ? '' : 'none';
            });
        });

      
        function exportTableToCSV(filename) {
            let csv = [];
            let rows = document.querySelectorAll(".ln-pr-txn-table tr");
            
            for (let i = 0; i < rows.length; i++) {
                let row = [], cols = rows[i].querySelectorAll("td, th");
            
                for (let j = 0; j < cols.length - 1; j++) {
                    row.push('"' + cols[j].innerText.replace(/"/g, '""') + '"');
                }
                csv.push(row.join(","));        
            }

            let csvFile = new Blob([csv.join("\n")], {type: "text/csv"});
            let downloadLink = document.createElement("a");
            downloadLink.download = filename;
            downloadLink.href = window.URL.createObjectURL(csvFile);
            downloadLink.style.display = "none";
            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);
        }
    </script>
</body>
</html>