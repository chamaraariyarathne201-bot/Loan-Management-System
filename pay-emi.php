<?php
require_once 'db.php'; 

$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 1;


$wallet_balance = 0.00; 
$wallet_id = 0;


$wallet_query = "SELECT wallet_id, balance FROM wallets WHERE user_id = $user_id LIMIT 1";
$wallet_result = $conn->query($wallet_query);

if ($wallet_result && $wallet_result->num_rows > 0) {
    $wallet_data = $wallet_result->fetch_assoc();
    $wallet_id = intval($wallet_data['wallet_id']);
    $wallet_balance = floatval($wallet_data['balance']);
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'pay_emi') {
    header('Content-Type: application/json');
    
    $input_data = json_decode(file_get_contents('php://input'), true);
    $repayment_id = isset($input_data['repayment_id']) ? intval($input_data['repayment_id']) : 0;
    $emi_amount = isset($input_data['amount']) ? floatval($input_data['amount']) : 0;
    $loan_id = isset($input_data['loan_id']) ? intval($input_data['loan_id']) : 0;

    if ($repayment_id <= 0 || $emi_amount <= 0 || $loan_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid data parameters passed.']);
        exit;
    }

    if ($emi_amount > $wallet_balance) {
        echo json_encode(['success' => false, 'message' => 'Insufficient wallet balance to process this EMI payment.']);
        exit;
    }

    
    $conn->begin_transaction();
    try {
        
        $new_balance = $wallet_balance - $emi_amount;
        $conn->query("UPDATE wallets SET balance = $new_balance WHERE wallet_id = $wallet_id");

        
        $conn->query("UPDATE repayments SET status = 'paid', amount_paid = $emi_amount, paid_date = NOW() WHERE repayment_id = $repayment_id");

        $desc = "EMI Paid for Loan ID: #" . $loan_id;
        $conn->query("INSERT INTO wallet_transactions (wallet_id, type, amount, reference_id, description, status) 
                      VALUES ($wallet_id, 'emi_payment', $emi_amount, $loan_id, '$desc', 'completed')");


        $notif_title = "EMI Payment Successful";
        $notif_msg = "LKR " . number_format($emi_amount, 2) . " has been deducted for Loan ID #" . $loan_id;
        $conn->query("INSERT INTO notifications (user_id, title, message, is_read) 
                      VALUES ($user_id, '$notif_title', '$notif_msg', 0)");

        $conn->commit();
        echo json_encode(['success' => true, 'new_balance' => $new_balance]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Transaction failed execution: ' . $e->getMessage()]);
    }
    exit;
}

$repayments_list = [];
$total_due_this_month = 0.00;
$paid_this_month = 0.00;


$query = "SELECT r.repayment_id, r.loan_id, r.due_date, r.amount_due, r.status, l.loan_type 
          FROM repayments r
          JOIN loans l ON r.loan_id = l.loan_id
          WHERE l.user_id = $user_id AND r.status != 'paid' 
          ORDER BY r.due_date ASC";
          
$result = $conn->query($query);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $repayments_list[] = $row;
        $total_due_this_month += floatval($row['amount_due']);
    }
}


$paid_query = "SELECT SUM(amount_paid) as total_paid FROM repayments r 
               JOIN loans l ON r.loan_id = l.loan_id 
               WHERE l.user_id = $user_id AND r.status = 'paid' AND MONTH(r.paid_date) = MONTH(NOW()) AND YEAR(r.paid_date) = YEAR(NOW())";
$paid_res = $conn->query($paid_query);
if ($paid_res) {
    $paid_row = $paid_res->fetch_assoc();
    $paid_this_month = floatval($paid_row['total_paid']);
}

$after_all_paid = $wallet_balance - $total_due_this_month;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>pay EMI</title>
    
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
                <li><a href="payment-history.php" class="nav-item ln-pr-sidebar-link">Payment History</a></li>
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

            <div class="row g-4">
                
                <div class="col-xl-8">
                    <div class="card ln-pr-white-card-block">
                        <h5 class="ln-pr-card-header-title">Select Loan to Pay EMI</h5>
                        <div class="table-responsive">
                            <table class="table align-middle ln-pr-table-data-sheet mb-0">
                                <thead>
                                    <tr>
                                        <th>Loan ID</th>
                                        <th>Type</th>
                                        <th>EMI Amount</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($repayments_list)): ?>
                                        <?php foreach ($repayments_list as $row): 
                 
                                            $type_class = "text-dark";
                                            $custom_style = "";
                                            if ($row['loan_type'] === 'Personal') {
                                                $type_class = "text-danger";
                                            } elseif ($row['loan_type'] === 'Business') {
                                                $type_class = "text-success";
                                            } elseif ($row['loan_type'] === 'Education' || $row['loan_type'] === 'Land') {
                                                $custom_style = 'style="color: #ea580c !important;"';
                                            }

                                    
                                            $is_overdue = ($row['status'] === 'overdue');
                                            $status_label = $is_overdue ? 'Due' : 'Upcoming';
                                            $btn_class = $is_overdue ? 'ln-pr-btn-paynow' : 'ln-pr-btn-payearly';
                                            $btn_label = $is_overdue ? 'Pay now' : 'pay early';
                                            
                             
                                            $row_html_id = 'repay-row-' . $row['repayment_id'];
                                        ?>
                                        <tr id="<?php echo $row_html_id; ?>">
                                            <td class="text-secondary">#L-<?php echo htmlspecialchars($row['loan_id']); ?></td>
                                            <td class="fw-semibold <?php echo $type_class; ?>" <?php echo $custom_style; ?>>
                                                <?php echo htmlspecialchars($row['loan_type']); ?>
                                            </td>
                                            <td class="fw-medium text-dark">LKR <?php echo number_format($row['amount_due'], 2); ?></td>
                                            <td class="text-secondary text-nowrap"><?php echo htmlspecialchars(date('M d, Y', strtotime($row['due_date']))); ?></td>
                                            <td><span class="ln-pr-status-due"><?php echo $status_label; ?></span></td>
                                            <td>
                                                <button class="btn <?php echo $btn_class; ?>" 
                                                        onclick="executeEMIPayment(<?php echo $row['repayment_id']; ?>, <?php echo $row['amount_due']; ?>, <?php echo $row['loan_id']; ?>, '<?php echo $row_html_id; ?>')">
                                                    <?php echo $btn_label; ?>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-secondary">No pending loan installments found due for collection.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4">
                    <div class="card ln-pr-white-card-block d-flex flex-column justify-content-between">
                        <div>
                            <h5 class="ln-pr-card-header-title">Select Loan to Pay EMI</h5>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-secondary" style="font-size:13px;">Total Due This Month</span>
                                <span class="fw-semibold text-danger" style="font-size:13px;">LKR <?php echo number_format($total_due_this_month, 2); ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-secondary" style="font-size:13px;">Paid This Month</span>
                                <span class="fw-semibold text-success" style="font-size:13px;">LKR <?php echo number_format($paid_this_month, 2); ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-secondary" style="font-size:13px;">Wallet Balance</span>
                                <span class="fw-semibold text-dark" style="font-size:13px;" id="ui-wallet-balance">LKR <?php echo number_format($wallet_balance, 2); ?></span>
                            </div>
                            <hr class="ln-pr-dashed-divider my-3">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <span class="text-secondary" style="font-size:13px;">After All EMIs Paid</span>
                                <span class="fw-semibold" style="font-size:13px; color: #3b59ff;" id="ui-after-paid">LKR <?php echo number_format($after_all_paid, 2); ?></span>
                            </div>
                        </div>
                        <button class="btn ln-pr-btn-submit-autopay w-100 py-2.5 rounded-3 fw-medium mt-auto">
                            Enable Auto- Pay All
                        </button>
                    </div>
                </div>
                
            </div>
        </div>

    </div>

    <script>
        let currentWalletBalance = <?php echo $wallet_balance; ?>;

        function executeEMIPayment(repaymentId, amount, loanId, rowId) {
            if (amount > currentWalletBalance) {
                alert("You have insufficient balance in your wallet. Please top up your wallet to continue.");
                return;
            }

            if (!confirm(`Are you sure you want to process payment for Loan #${loanId} totaling LKR ${amount.toLocaleString('en-US', {minimumFractionDigits: 2})}?`)) {
                return;
            }

            
            fetch('wallet-emi.php?action=pay_emi', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ repayment_id: repaymentId, amount: amount, loan_id: loanId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert("EMI payment has been processed successfully!");
                    
                    
                    currentWalletBalance = data.new_balance;
                    document.getElementById('ui-wallet-balance').innerText = "LKR " + currentWalletBalance.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    
                    
                    const targetRow = document.getElementById(rowId);
                    if (targetRow) {
                        targetRow.style.transition = "all 0.4s ease";
                        targetRow.style.opacity = "0";
                        targetRow.style.transform = "translateX(-20px)";
                        setTimeout(() => {
                            targetRow.remove();
                            window.location.reload(); 
                        }, 400);
                    }
                } else {
                    alert("Payment execution encountered an error: " + data.message);
                }
            })
            .catch(error => {
                console.error("Critical System Exception:", error);
                alert("A communication error occurred with the system server matrix. Please try again.");
            });
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>