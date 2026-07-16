<?php
session_start();
require_once 'db.php';

// Redirect to the login page if no user is logged in.
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = intval($_SESSION['user_id']); // For SQL security and correct data types



// Active Loans (Approved) 
$loans_stats_stmt = $conn->prepare("SELECT COUNT(*) as active_loans_count, SUM(amount) as total_borrowed FROM loans WHERE user_id = ? AND status = 'approved'");
$loans_stats_stmt->bind_param("i", $user_id);
$loans_stats_stmt->execute();
$loan_stats = $loans_stats_stmt->get_result()->fetch_assoc();

$active_loans_count = $loan_stats['active_loans_count'] ?? 0;
$total_borrowed = $loan_stats['total_borrowed'] ?? 0;

// Outstanding Balance (Total of unpaid and overdue installments)
$outstanding_stmt = $conn->prepare("SELECT SUM(r.amount_due) as total_outstanding FROM repayments r JOIN loans l ON r.loan_id = l.loan_id WHERE l.user_id = ? AND r.status IN ('unpaid', 'overdue')");
$outstanding_stmt->bind_param("i", $user_id);
$outstanding_stmt->execute();
$total_outstanding = $outstanding_stmt->get_result()->fetch_assoc()['total_outstanding'] ?? 0;

// Next EMI Due (The nearest upcoming installment to be paid next)
$next_emi_stmt = $conn->prepare("SELECT r.amount_due FROM repayments r JOIN loans l ON r.loan_id = l.loan_id WHERE l.user_id = ? AND r.status IN ('unpaid', 'overdue') ORDER BY r.due_date ASC LIMIT 1");
$next_emi_stmt->bind_param("i", $user_id);
$next_emi_stmt->execute();
$next_emi_data = $next_emi_stmt->get_result()->fetch_assoc();
$next_emi_due = $next_emi_data['amount_due'] ?? 0;



$active_loans_stmt = $conn->prepare("SELECT * FROM loans WHERE user_id = ? AND status = 'approved' ORDER BY loan_id DESC");
$active_loans_stmt->bind_param("i", $user_id);
$active_loans_stmt->execute();
$active_loans_list = $active_loans_stmt->get_result();


   /*UPCOMING REPAYMENTS TABLE */

$repayments_stmt = $conn->prepare("SELECT r.*, l.loan_type, l.interest_rate FROM repayments r JOIN loans l ON r.loan_id = l.loan_id WHERE l.user_id = ? ORDER BY FIELD(r.status, 'overdue', 'unpaid', 'paid'), r.due_date ASC LIMIT 5");
$repayments_stmt->bind_param("i", $user_id);
$repayments_stmt->execute();
$repayments_table = $repayments_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - Customer Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header class="exact-header">
        <div class="logo" onclick="location.href='dashboard.php'" style="cursor:pointer;">LoanPro</div>
        
        <div class="header-center-title">
            <h2>Customer Dashboard</h2>
            <p>Overview & Quick Actions</p>
        </div>

        <div class="search-wrapper">
            <input type="text" placeholder="Search...">
            <i class="fa-solid fa-magnifying-glass"></i>
        </div>
    </header>

    <div class="db-layout-container">
        
        <div class="db-sidebar-left">
            <ul>
                <li class="sidebar-item active"><a href="dashboard.php">Dashboard</a></li>
                <li class="sidebar-item"><a href="my-loans.php">My Loans</a></li>
                <li class="sidebar-item"><a href="apply-loan.php">Apply For Loan</a></li>
                <li class="sidebar-item"><a href="repayment-schedule.php">Repayment Schedule</a></li>
                <li class="sidebar-item"><a href="payment-history.php">Payment History</a></li>
                <li class="sidebar-item"><a href="notifications.php">Notifications</a></li>
                <li class="sidebar-item"><a href="wallet.php">Wallet</a></li>
                <li class="sidebar-item"><a href="profile.php">Profile</a></li>
                <li class="sidebar-item"><a href="support.php">Help & Support</a></li>
            </ul>
        </div>

        <div class="db-main-content">
            
            <!-- ⚡ Quick Actions බටන්ස් ටික එකම රේඛාවකට (flex-nowrap) සහ සමාන පළලකට (flex-fill) මෙතනින් සකසා ඇත -->
            <div class="top-action-tabs d-flex flex-nowrap gap-2 mb-4 w-100" style="display: flex !important; flex-wrap: nowrap !important;">
                <button class="tab-btn flex-fill text-center" style="flex: 1;" onclick="location.href='apply-loan.php'">Apply For Loan</button>
                <button class="tab-btn flex-fill text-center" style="flex: 1;" onclick="location.href='pay-emi.php'">Pay EMI</button>
                <button class="tab-btn flex-fill text-center" style="flex: 1;" onclick="location.href='repayment-schedule.php'">View Schedule</button>
                <button class="tab-btn flex-fill text-center" style="flex: 1;" onclick="location.href='my-loans.php'">Download Statement</button>
                <button class="tab-btn flex-fill text-center" style="flex: 1;" onclick="location.href='support.php'">Support</button>
            </div>

            <h2 class="page-main-title">Dashboard</h2>

            <!-- Stats Cards Grid -->
            <div class="stats-cards-grid">
                <div class="stat-card-box line-blue">
                    <div class="lbl">Active Loans</div>
                    <div class="val"><?php echo $active_loans_count; ?></div>
                </div>
                <div class="stat-card-box line-green">
                    <div class="lbl">Total Borrowed</div>
                    <div class="val">LKR <?php echo number_format($total_borrowed, 2); ?></div>
                </div>
                <div class="stat-card-box line-red">
                    <div class="lbl">Outstanding</div>
                    <div class="val" id="liveOutstandingBox">LKR <?php echo number_format($total_outstanding, 2); ?></div>
                </div>
                <div class="stat-card-box line-brown">
                    <div class="lbl">Next EMI Due</div>
                    <div class="val">LKR <?php echo number_format($next_emi_due, 2); ?></div>
                </div>
            </div>

            <h2 class="page-main-title" style="font-size: 16px; margin-top: 30px;">My Active Loans</h2>

            <!-- Active Loan Cards Container -->
            <div class="loans-split-container">
                <?php 
                if ($active_loans_list && $active_loans_list->num_rows > 0):
                    while($loan = $active_loans_list->fetch_assoc()):
                        $l_id = $loan['loan_id'];
                        
                        // වාරික ප්‍රගතිය ගණනය කිරීම
                        $p_stmt = $conn->prepare("SELECT COUNT(*) as total_installments, SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_installments, MIN(CASE WHEN status = 'unpaid' THEN amount_due ELSE NULL END) as current_emi FROM repayments WHERE loan_id = ?");
                        $p_stmt->bind_param("i", $l_id);
                        $p_stmt->execute();
                        $progress_query = $p_stmt->get_result()->fetch_assoc();
                            
                        $total_inst = $progress_query['total_installments'] ?? $loan['term_months'];
                        $paid_inst = $progress_query['paid_installments'] ?? 0;
                        $progress_pct = ($total_inst > 0) ? round(($paid_inst / $total_inst) * 100) : 0;
                        
                        $flat_emi = ($loan['amount'] + ($loan['amount'] * ($loan['interest_rate']/100))) / $loan['term_months'];
                        $emi_amt = $progress_query['current_emi'] ?? $flat_emi;
                        $end_date = date('M Y', strtotime($loan['applied_date'] . " +".$loan['term_months']." months"));
                ?>
                    <div class="loan-info-card" onclick="location.href='my-loans.php'" style="cursor:pointer;">
                        <div class="card-top-flex">
                            <h4><?php echo htmlspecialchars($loan['loan_type']); ?></h4>
                            <span class="badge-active-tag">Active</span>
                        </div>
                        <div class="loan-id-lbl">#L-2026-<?php echo sprintf('%03d', $loan['loan_id']); ?></div>
                        <div class="loan-main-price">LKR <?php echo number_format($loan['amount'], 2); ?></div>
                        <div class="loan-sub-details">EMI : LKR <?php echo number_format($emi_amt, 2); ?>/mo &nbsp;|&nbsp; Rate : <?php echo $loan['interest_rate']; ?>% &nbsp;|&nbsp; Ends : <?php echo $end_date; ?></div>
                        <div class="progress-bg-bar">
                            <div class="progress-fill-bar" style="width: <?php echo $progress_pct; ?>%;"></div>
                        </div>
                        <div class="progress-label-right"><?php echo $progress_pct; ?>%</div>
                    </div>
                <?php 
                    endwhile;
                else: 
                ?>
                    <div class="loan-info-card" style="width: 100%; text-align: center; color: #94a3b8; padding: 30px;">
                        <h4>No Active Loans</h4>
                        <p style="font-size: 13px;">Click "Apply For Loan" to start your application.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Repayments Schedule Table -->
            <h2 class="page-main-title" style="font-size: 16px; margin-top: 30px;">Upcoming Payments Schedule</h2>
            <div class="table-data-container">
                <table class="exact-table">
                    <thead>
                        <tr>
                            <th>Loan Type</th>
                            <th>Due Date</th>
                            <th>EMI Amount</th>
                            <th>Penalty Fee</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($repayments_table && $repayments_table->num_rows > 0):
                            while($rep = $repayments_table->fetch_assoc()):
                                $badge_class = ($rep['status'] === 'paid') ? 'badge-upcoming' : (($rep['status'] === 'overdue') ? 'badge-due' : 'badge-upcoming');
                                $badge_style = ($rep['status'] === 'paid') ? 'background-color: #dcfce7; color: #16a34a;' : (($rep['status'] === 'overdue') ? 'background-color: #fee2e2; color: #dc2626;' : 'background-color: #fef3c7; color: #d97706;');
                        ?>
                            <tr>
                                <td style="font-weight: 500; color: #000;"><?php echo htmlspecialchars($rep['loan_type']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($rep['due_date'])); ?></td>
                                <td>LKR <?php echo number_format($rep['amount_due'], 2); ?></td>
                                <td>LKR <?php echo number_format($rep['penalty_fee'], 2); ?></td>
                                <td><span class="<?php echo $badge_class; ?>" style="<?php echo $badge_style; ?>"><?php echo ucfirst($rep['status']); ?></span></td>
                                <td>
                                    <?php if($rep['status'] !== 'paid'): ?>
                                        <button class="btn-pay-now" onclick="location.href='pay-emi.php'">Pay Now</button>
                                    <?php else: ?>
                                        <i class="fa-solid fa-circle-check" style="color: #16a34a; font-size: 18px; margin-left: 20px;"></i>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php 
                            endwhile;
                        else:
                        ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: #94a3b8; padding: 20px;">No schedules found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

</body>
</html>