<?php
session_start();
require_once 'db.php';


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

/* 
   1.Data Calculation for Stats Cards"
 */
// Total Loans, Active (Approved) Loans & Total Borrowed
$stats_query = $conn->query("SELECT 
    COUNT(*) as total_loans,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as active_loans,
    SUM(amount) as total_borrowed
    FROM loans WHERE user_id = '$user_id'");

$stats = $stats_query->fetch_assoc();
$total_loans = $stats['total_loans'] ?? 0;
$active_loans = $stats['active_loans'] ?? 0;
$total_borrowed = $stats['total_borrowed'] ?? 0;


$repaid_query = $conn->query("SELECT SUM(amount_paid) as total_repaid 
    FROM repayments r 
    JOIN loans l ON r.loan_id = l.loan_id 
    WHERE l.user_id = '$user_id' AND r.status = 'paid'");
$repaid_data = $repaid_query->fetch_assoc();
$total_repaid = $repaid_data['total_repaid'] ?? 0;


/*2. Retrieving All Loans for the Table*/
$loans_res = $conn->query("SELECT * FROM loans WHERE user_id = '$user_id' ORDER BY loan_id DESC");

$active_loan_for_progress = null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - My Loans</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    
    <style>
        
        @media print {
  
            .exact-header, .db-sidebar-left, .top-action-tabs, .page-main-title, 
            .stats-cards-grid, .table-data-container, button, .section-title { 
                display: none !important; 
            }
            
            body { background: #fff !important; color: #000 !important; }
            .db-main-content { width: 100% !important; padding: 0 !important; margin: 0 !important; }
            
  
            .repayment-prog-box, .orange-card-wrapper { 
                border: 1px solid #ccc !important; 
                padding: 15px !important; 
                margin-bottom: 20px !important;
                box-shadow: none !important;
                background: #fff !important;
            }
        }
    </style>
</head>
<body>

    <header class="exact-header">
        <div class="logo" onclick="location.href='dashboard.php'" style="cursor:pointer;">LoanPro</div>
        
        <div class="header-center-title">
            <h2>My Loans</h2>
            <p>Loan List & Status Tracker</p>
        </div>

        <div class="search-wrapper">
            <input type="text" placeholder="Search...">
            <i class="fa-solid fa-magnifying-glass"></i>
        </div>
    </header>

    <div class="db-layout-container">
        
        <div class="db-sidebar-left">
            <ul>
                <li class="sidebar-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="sidebar-item active"><a href="my-loans.php">My Loans</a></li>
                <li class="sidebar-item"><a href="apply-loan.php">Apply For Loan</a></li>
                <li class="sidebar-item"><a href="repayment-schedule.php">Repayment Schedule</a></li>
                <li class="sidebar-item"><a href="payment-history.php">Payment History</a></li>
                <li class="sidebar-item"><a href="notifications.php">Notifications</a></li>
                <li class="sidebar-item"><a href="wallet.php">Wallet</a></li>
                <li class="sidebar-item"><a href="profile.php">Profile</a></li>
                <li class="sidebar-item"><a href="#" onclick="logoutUser()">Help & Support</a></li>
            </ul>
        </div>

        <div class="db-main-content">
            
            <div class="top-action-tabs">
                <button class="tab-btn active-tab">All Loans</button>
                <button class="tab-btn">Active</button>
                <button class="tab-btn">Complete</button>
                <button class="tab-btn" onclick="location.href='apply-loan.php'" style.color="white"style="color: #2563eb; border-color: #2563eb; margin-left: auto; font-weight: 600; cursor: pointer;">+ Apply New Loan</button>
            </div>

            <h1 class="page-main-title">My Loans</h1>

            <div class="stats-cards-grid">
                <div class="stat-card-box">
                    <div class="lbl">Total Loans</div>
                    <div class="val"><?php echo $total_loans; ?></div>
                </div>
                <div class="stat-card-box">
                    <div class="lbl">Active Loans</div>
                    <div class="val"><?php echo $active_loans; ?></div>
                </div>
                <div class="stat-card-box">
                    <div class="lbl">Total Borrowed</div>
                    <div class="val" style="font-size: 22px;">LKR <?php echo number_format($total_borrowed, 2); ?></div>
                </div>
                <div class="stat-card-box">
                    <div class="lbl">Total Repaid</div>
                    <div class="val" style="font-size: 22px;">LKR <?php echo number_format($total_repaid, 2); ?></div>
                </div>
            </div>

            <h2 class="page-main-title" style="font-size: 16px; margin-top: 25px;">All Loans Account</h2>

            <div class="table-data-container">
                <table class="exact-table">
                    <thead>
                        <tr>
                            <th>Loan Id</th>
                            <th>Type</th>
                            <th>Principle(LKR)</th>
                            <th>Rate</th>
                            <th>Tenure</th>
                            <th>EMI LKR</th>
                            <th>Paid Status</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($loans_res && $loans_res->num_rows > 0): 
                            while($row = $loans_res->fetch_assoc()):
                                $loan_id = $row['loan_id'];

                       
                                $rep_counts = $conn->query("SELECT 
                                    COUNT(*) as total_installments,
                                    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_installments,
                                    MIN(CASE WHEN status = 'unpaid' THEN amount_due ELSE NULL END) as current_emi
                                    FROM repayments WHERE loan_id = '$loan_id'")->fetch_assoc();

                                $total_inst = $rep_counts['total_installments'] ?? $row['term_months'];
                                $paid_inst = $rep_counts['paid_installments'] ?? 0;
                                
                               
                                $flat_emi = ($row['amount'] + ($row['amount'] * ($row['interest_rate']/100))) / $row['term_months'];
                                $emi_to_display = $rep_counts['current_emi'] ?? $flat_emi;

                                if (($row['status'] === 'approved' || $row['status'] === 'pending') && $active_loan_for_progress === null) {
                                    $active_loan_for_progress = $row;
                                    $active_loan_for_progress['paid_inst'] = $paid_inst;
                                    $active_loan_for_progress['total_inst'] = $total_inst;
                                    $active_loan_for_progress['emi_amt'] = $emi_to_display;
                                }
                                
                                
                                $status_text = ucfirst($row['status']);
                                if ($row['status'] === 'approved') {
                                    $badge_style = 'background-color: #e0f2fe; color: #2563eb;';
                                    $status_text = 'Active';
                                } elseif ($row['status'] === 'pending') {
                                    $badge_style = 'background-color: #fef3c7; color: #d97706;';
                                } elseif ($row['status'] === 'fully_paid') {
                                    $badge_style = 'background-color: #dcfce7; color: #16a34a;';
                                    $status_text = 'Complete';
                                } else {
                                    $badge_style = 'background-color: #fee2e2; color: #dc2626;';
                                }
                        ?>
                            <tr>
                                <td style="font-weight: 500; color: #000;">#L-2026-<?php echo sprintf('%03d', $row['loan_id']); ?></td>
                                <td><?php echo htmlspecialchars($row['loan_type']); ?></td>
                                <td><?php echo number_format($row['amount']); ?></td>
                                <td><?php echo $row['interest_rate']; ?>%</td>
                                <td><?php echo $row['term_months']; ?>Mo</td>
                                <td><?php echo number_format($emi_to_display, 2); ?></td>
                                <td><?php echo $paid_inst . '/' . $total_inst; ?></td>
                                <td><span class="badge-upcoming" style="<?php echo $badge_style; ?>"><?php echo $status_text; ?></span></td>
                            </tr>
                        <?php 
                            endwhile; 
                        else: 
                        ?>
                            <tr>
                                <td colspan="8" style="text-align: center; color: #94a3b8;">No loans found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="myloans-bottom-flex">
                
                <?php 
                if ($active_loan_for_progress !== null):
                    $p_loan = $active_loan_for_progress;
                    
                    // Progress calculations
                    $progress_pct = ($p_loan['total_inst'] > 0) ? round(($p_loan['paid_inst'] / $p_loan['total_inst']) * 100) : 0;
                    $total_payable = $p_loan['emi_amt'] * $p_loan['total_inst'];
                    $amount_paid_so_far = $p_loan['emi_amt'] * $p_loan['paid_inst'];
                    $total_interest = $total_payable - $p_loan['amount'];
                    
                    // Next payment details (repayments ටේබල් එකෙන් ඊළඟට ගෙවන්න තියෙන එක ගැනීම)
                    $next_rep = $conn->query("SELECT due_date, amount_due FROM repayments WHERE loan_id = '{$p_loan['loan_id']}' AND status = 'unpaid' ORDER BY due_date ASC LIMIT 1")->fetch_assoc();
                    $next_due_date = isset($next_rep['due_date']) ? date('M d, Y', strtotime($next_rep['due_date'])) : 'No pending due';
                    $next_amount = $next_rep['amount_due'] ?? $p_loan['emi_amt'];
                ?>
                
                <div class="repayment-prog-box">
                    <div class="progress-header-flex">
                        <span class="title">Repayment Progress (#L-2026-<?php echo sprintf('%03d', $p_loan['loan_id']); ?>)</span>
                        <span class="percentage"><?php echo $progress_pct; ?>% Complete</span>
                    </div>
                    <div style="font-size: 12px; color: #94a3b8; font-weight: 400; margin-bottom: 8px;">
                        <?php echo $p_loan['paid_inst']; ?> of <?php echo $p_loan['total_inst']; ?> EMI paid · LKR <?php echo number_format($amount_paid_so_far); ?> of LKR <?php echo number_format($total_payable); ?>
                    </div>
                    
                    <div class="progress-bg-bar">
                        <div class="progress-fill-bar" style="width: <?php echo $progress_pct; ?>%;"></div>
                    </div>
                    
                    <div class="meta-grid-2col" style="margin-top: 15px;">
                        <div class="meta-item">
                            <span>Principle(LKR)</span>
                            <p>LKR <?php echo number_format($p_loan['amount']); ?></p>
                        </div>
                        <div class="meta-item">
                            <span>Interest Rate</span>
                            <p><?php echo $p_loan['interest_rate']; ?>%</p>
                        </div>
                        <div class="meta-item">
                            <span>Monthly EMI</span>
                            <p>LKR <?php echo number_format($p_loan['emi_amt'], 2); ?></p>
                        </div>
                        <div class="meta-item">
                            <span>Tenure</span>
                            <p><?php echo $p_loan['term_months']; ?> Mo</p>
                        </div>
                        <div class="meta-item">
                            <span>Total Payable</span>
                            <p>LKR <?php echo number_format($total_payable); ?></p>
                        </div>
                        <div class="meta-item">
                            <span>Total Interest</span>
                            <p>LKR <?php echo number_format($total_interest); ?></p>
                        </div>
                        <div class="meta-item">
                            <span>Start Date</span>
                            <p><?php echo date('M d, Y', strtotime($p_loan['applied_date'] ?? 'now')); ?></p>
                        </div>
                        <div class="meta-item">
                            <span>End Date</span>
                            <p><?php echo date('M d, Y', strtotime(($p_loan['applied_date'] ?? 'now') . " +".$p_loan['term_months']." months")); ?></p>
                        </div>
                    </div>
                </div>

                <div class="orange-card-wrapper">
                    <span class="section-title">Next Payment</span>
                    
                    <div class="next-payment-orange-box">
                        <div class="lbl-top">NEXT EMI AMOUNT</div>
                        <div class="val-amount">LKR <?php echo number_format($next_amount, 2); ?></div>
                        <div class="lbl-due-date">Due : <?php echo $next_due_date; ?></div>
                        <div class="meta-breakdown">
                            Status: <?php echo ucfirst($p_loan['status']); ?>
                        </div>
                    </div>
                    
                    <button class="btn-download-statement" onclick="window.print()">Download Statement</button>
                </div>

                <?php else: ?>
                    <div class="repayment-prog-box" style="text-align: center; padding: 40px; width: 100%;">
                        <i class="fa-solid fa-circle-check" style="font-size: 40px; color: #16a34a; margin-bottom: 10px;"></i>
                        <p style="font-weight: 500;">No loans currently active. Apply for a new loan above!</p>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <script>
        function logoutUser() {
            if(confirm("Are you sure you want to log out?")) {
                fetch('auth_process.php?action=logout')
                .then(res => res.json())
                .then(data => { window.location.href = 'login.php'; });
            }
        }
    </script>
</body>
</html>