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


$success_state = false;
$withdrawn_amount = 0.00;
$error_message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'process_withdrawal') {
    $withdrawn_amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0.00;
    $account_number = isset($_POST['account_number']) ? trim($_POST['account_number']) : '';
    $bank_name = isset($_POST['bank_name']) ? trim($_POST['bank_name']) : '';
    $remark = isset($_POST['remark']) ? trim($_POST['remark']) : 'Savings transfer';

  
    if ($withdrawn_amount <= 0 || empty($account_number) || empty($bank_name)) {
        $error_message = "All core fields are required. Please check your form variables.";
    } elseif ($withdrawn_amount > $wallet_balance) {
        $error_message = "Requested withdrawal amount exceeds your live wallet balance.";
    } else {
      
        $conn->begin_transaction();
        try {
           
            $new_balance = $wallet_balance - $withdrawn_amount;
            $conn->query("UPDATE wallets SET balance = $new_balance WHERE wallet_id = $wallet_id");

            
            $desc = "Withdrawal to Bank: " . $bank_name . " (Acc: " . $account_number . ")";
            $conn->query("INSERT INTO wallet_transactions (wallet_id, type, amount, reference_id, description, status) 
                          VALUES ($wallet_id, 'withdrawal', $withdrawn_amount, 0, '$desc', 'pending')");

            
            $notif_title = "Withdrawal Initiated";
            $notif_msg = "LKR " . number_format($withdrawn_amount, 2) . " has been submitted for verification processing.";
            $conn->query("INSERT INTO notifications (user_id, title, message, is_read) 
                          VALUES ($user_id, '$notif_title', '$notif_msg', 0)");

            $conn->commit();
            
            
            $wallet_balance = $new_balance;
            $success_state = true;
        } catch (Exception $e) {
            $conn->rollback();
            $error_message = "System pipeline failure: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdraw</title>
    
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
            <input type="text" class="ln-pr-search-field" placeholder="Search...">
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

            <div class="row g-4">
                <div class="col-xl-8">
                    <div class="card ln-pr-white-card-block" style="position: relative;">
                        <h5 class="ln-pr-card-header-title">Withdraw From Wallet</h5>
                        
                        <div class="ln-pr-amount-status-bar mb-4">
                            <div>
                                <div class="text-secondary" style="font-size: 11px;">Available to withdraw</div>
                                <div class="fw-bold text-success" style="font-size: 20px;">LKR <?php echo number_format($wallet_balance, 2); ?></div>
                            </div>
                            <i class="bi bi-credit-card-2-back text-success" style="font-size: 24px;"></i>
                        </div>

                        <?php if(!empty($error_message)): ?>
                            <div class="alert alert-danger font-monospace py-2" style="font-size: 13px;"><?php echo $error_message; ?></div>
                        <?php endif; ?>

                        <div id="withdraw-fields-container" style="<?php echo $success_state ? 'display: none;' : ''; ?>">
                            <form action="withdrawal.php" method="POST">
                                <input type="hidden" name="action" value="process_withdrawal">

                                <div class="ln-pr-form-group">
                                    <label>Withdraw Amount (LKR)</label>
                                    <input type="number" step="0.01" name="amount" class="ln-pr-form-input" placeholder="0.00" required max="<?php echo $wallet_balance; ?>">
                                </div>
                                <div class="ln-pr-form-group">
                                    <label>Withdraw To</label>
                                    <input type="text" name="account_number" class="ln-pr-form-input" placeholder="Enter Account Number" required>
                                </div>
                                <div class="ln-pr-form-group">
                                    <label>Bank Name</label>
                                    <input type="text" name="bank_name" class="ln-pr-form-input" placeholder="Bank Of Ceylon (BOC)" required>
                                </div>
                                <div class="ln-pr-form-group mb-4">
                                    <label>Remark (Optional)</label>
                                    <input type="text" name="remark" class="ln-pr-form-input" placeholder="Savings transfer">
                                </div>

                                <div class="d-flex gap-3 justify-content-center">
                                    <a href="wallet-emi.php" class="btn btn-light px-5 py-2" style="border: 1px solid #cbd5e1; font-size:13px; text-decoration: none; color: #000;">Cancel</a>
                                    <button type="submit" class="btn btn-primary px-5 py-2" style="background-color:#3b59ff; border:none; font-size:13px;">Withdraw</button>
                                </div>
                            </form>
                        </div>

                        <div id="withdraw-success-container" class="ln-pr-success-status-box" style="<?php echo $success_state ? 'display: block;' : 'display: none;'; ?> margin-top: 40px;">
                            <div class="ln-pr-success-icon-circle">
                                <i class="bi bi-check-lg"></i>
                            </div>
                            <h4 class="fw-bold text-success mb-1" style="font-size:18px;">Withdraw Initiated!</h4>
                            <p class="text-secondary mb-4" style="font-size:12px;">LKR <?php echo number_format($withdrawn_amount, 2); ?> will be credited to your bank within 1 - 2 business Days</p>
                            <a href="wallet-emi.php" class="btn btn-primary btn-sm px-4 py-2" style="background-color:#3b59ff; border:none; text-decoration:none; color: #fff; font-size:13px;">Back to Wallet</a>
                        </div>

                    </div>
                </div>

                <div class="col-xl-4">
                    <div class="card ln-pr-white-card-block">
                        <h5 class="ln-pr-card-header-title">Withdraw Info</h5>
                        
                        <div class="p-3 rounded-3 mb-3" style="background-color:#f8fafc; border:1px solid #e2e8f0;">
                            <div class="fw-bold text-dark mb-1" style="font-size:12px;">Processing Time</div>
                            <div class="text-secondary" style="font-size:11px;">1-2 business days to reflect in your bank.</div>
                        </div>

                        <div class="p-3 rounded-3 mb-3" style="background-color:#f8fafc; border:1px solid #e2e8f0;">
                            <div class="fw-bold text-dark mb-1" style="font-size:12px;">Processing Fee</div>
                            <div class="text-secondary" style="font-size:11px;">0.5% fee applies. Minimum fee: LKR 25.</div>
                        </div>

                        <div class="p-3 rounded-3" style="background-color:#f8fafc; border:1px solid #e2e8f0;">
                            <div class="fw-bold text-dark mb-1" style="font-size:12px;">Daily Limit</div>
                            <div class="text-secondary" style="font-size:11px;">Max LKR 200,000 per day. Monthly: LKR 1,000,000.</div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>