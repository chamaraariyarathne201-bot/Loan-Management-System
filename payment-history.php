<?php
session_start();
require_once 'db.php'; 


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$current_user_id = $_SESSION['user_id'];


// 1. Total Paid - Total amount paid so far (sum of amount_paid and penalty_fee)
$total_paid_query = $conn->query("SELECT SUM(amount_paid + penalty_fee) as total_paid_amt 
                                  FROM repayments r
                                  JOIN loans l ON r.loan_id = l.loan_id
                                  WHERE l.user_id = '$current_user_id' AND r.status = 'paid'");
$total_paid_data = $total_paid_query->fetch_assoc();
$total_paid = $total_paid_data['total_paid_amt'] ?? 0;

// 2. Payment Made - Total number of successfully completed payments
$payments_count_query = $conn->query("SELECT COUNT(*) as txn_count 
                                      FROM repayments r
                                      JOIN loans l ON r.loan_id = l.loan_id
                                      WHERE l.user_id = '$current_user_id' AND r.status = 'paid'");
$payments_count_data = $payments_count_query->fetch_assoc();
$payments_count = $payments_count_data['txn_count'] ?? 0;

// 3. Overdue - Total overdue penalty/installment amount (due but not yet paid)
$overdue_query = $conn->query("SELECT SUM(amount_due + penalty_fee) as total_overdue 
                               FROM repayments r
                               JOIN loans l ON r.loan_id = l.loan_id
                               WHERE l.user_id = '$current_user_id' AND r.status = 'overdue'");
$overdue_data = $overdue_query->fetch_assoc();
$total_overdue = $overdue_data['total_overdue'] ?? 0;

// 4. Remaining - Total remaining amount to be paid (unpaid balance)
$remaining_query = $conn->query("SELECT SUM(amount_due) as total_remaining 
                                 FROM repayments r
                                 JOIN loans l ON r.loan_id = l.loan_id
                                 WHERE l.user_id = '$current_user_id' AND r.status = 'unpaid'");
$remaining_data = $remaining_query->fetch_assoc();
$total_remaining = $remaining_data['total_remaining'] ?? 0;


/* ==========================================================================
   2. TRANSACTION LEDGER TABLE (Retrieving Payment History)
   ========================================================================== */
// Here, statuses such as 'paid', 'overdue', or 'unpaid' can also be displayed (but paid records will appear first by default)
$ledger_sql = "SELECT r.*, l.loan_type 
               FROM repayments r
               JOIN loans l ON r.loan_id = l.loan_id
               WHERE l.user_id = '$current_user_id'
               ORDER BY r.status DESC, r.paid_date DESC, r.due_date DESC";

$ledger_result = $conn->query($ledger_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - Payment History</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header class="navbar-global-top">
        <div class="brand-zone" onclick="location.href='dashboard.php'" style="cursor:pointer;">LoanPro</div>
        <div class="flow-header-title">
            <h2>Payment History</h2>
        </div>
        <div class="search-wrapper-zone">
            <div class="navbar-search-relative">
                <input type="text" placeholder="Search...">
                <span class="search-icon-svg">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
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
                <li class="active"><a href="payment-history.php">Payment History</a></li>
                <li><a href="notifications.php">Notifications</a></li>
                <li><a href="wallet.php">Wallet</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="support.php">Help & Support</a></li>
            </ul>
        </aside>

        <main class="content-viewport-panel payment-history-layout">
            <h2 class="page-main-title">Payment History</h2>

            <div class="filter-flex-row">
                <div class="search-input-box">
                    <input type="text" class="form-control" placeholder="Search Transactions.......">
                </div>
                <div class="filter-dropdowns-wrapper">
                    <div class="custom-dropdown-select">
                        <select class="form-select">
                            <option>All Loans</option>
                        </select>
                    </div>
                    <div class="custom-dropdown-select">
                        <select class="form-select">
                            <option>All Status</option>
                        </select>
                    </div>
                    <div class="custom-dropdown-select">
                        <select class="form-select">
                            <option>Date Range</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row g-4 metric-cards-grid">
                <div class="col-md-3">
                    <div class="metric-single-card">
                        <h6>Total Paid</h6>
                        <h5>LKR <?php echo number_format($total_paid, 2); ?></h5>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="metric-single-card">
                        <h6>Payment Made</h6>
                        <h5><?php echo $payments_count; ?></h5>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="metric-single-card">
                        <h6>Overdue</h6>
                        <h5>LKR <?php echo number_format($total_overdue, 2); ?></h5>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="metric-single-card">
                        <h6>Remaining</h6>
                        <h5>LKR <?php echo number_format($total_remaining, 2); ?></h5>
                    </div>
                </div>
            </div>

            <div class="table-container-card">
                <table class="table custom-data-matrix align-middle">
                    <thead>
                        <tr>
                            <th class="text-start">TXN ID</th>
                            <th>Date</th>
                            <th>Loan</th>
                            <th>Amount (LKR)</th>
                            <th>Penalty (LKR)</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($ledger_result && $ledger_result->num_rows > 0):
                            while($row = $ledger_result->fetch_assoc()):
                                
                              // Changing Badge Classes Based on Status
                                $status = $row['status'];
                                if ($status === 'paid') {
                                    $badge_class = "success";
                                    $status_text = "Success";
                                    $display_date = date("M d, Y", strtotime($row['paid_date']));
                                    $amount_to_show = $row['amount_paid'];
                                } elseif ($status === 'overdue') {
                                    $badge_class = "failed"; // Failed/Red style
                                    $status_text = "Overdue";
                                    $display_date = date("M d, Y", strtotime($row['due_date']));
                                    $amount_to_show = $row['amount_due'];
                                } else {
                                    $badge_class = "retried"; // Warning/Yellow style
                                    $status_text = "Unpaid";
                                    $display_date = date("M d, Y", strtotime($row['due_date']));
                                    $amount_to_show = $row['amount_due'];
                                }
                        ?>
                                <tr>
                                    <td class="text-start font-muted">#RP-<?php echo str_pad($row['repayment_id'], 4, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo $display_date; ?></td>
                                    <td><?php echo htmlspecialchars(ucfirst($row['loan_type'])); ?></td>
                                    <td style="font-weight: 500;"><?php echo number_format($amount_to_show, 2); ?></td>
                                    <td class="text-danger"><?php echo number_format($row['penalty_fee'], 2); ?></td>
                                    <td class="text-center"><span class="badge-pill-outline <?php echo $badge_class; ?>"><?php echo $status_text; ?></span></td>
                                    <td class="text-center">
                                        <?php if($status === 'paid'): ?>
                                            <a href="download-receipt.php?id=<?php echo $row['repayment_id']; ?>" class="receipt-download-icon">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size: 12px;">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                        <?php 
                            endwhile;
                        else: 
                        ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No transaction records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

</body>
</html>