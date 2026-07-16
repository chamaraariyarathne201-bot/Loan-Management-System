<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php'; 


$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 1;


$current_balance = 0.00;
$wallet_db_id = 0;

$wallet_query = "SELECT wallet_id, balance FROM wallets WHERE user_id = $user_id LIMIT 1";
$wallet_result = mysqli_query($conn, $wallet_query);

if ($wallet_result && mysqli_num_rows($wallet_result) > 0) {
    $wallet_data = mysqli_fetch_assoc($wallet_result);
    $wallet_db_id = intval($wallet_data['wallet_id']);
    $current_balance = floatval($wallet_data['balance']);
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'process_topup') {
    header('Content-Type: application/json');
    
    
    $input_data = json_decode(file_get_contents('php://input'), true);
    $amount = isset($input_data['amount']) ? floatval($input_data['amount']) : 0;
    $bank = isset($input_data['bank']) ? mysqli_real_escape_string($conn, $input_data['bank']) : 'Unknown';
    $acc_num = isset($input_data['account_number']) ? mysqli_real_escape_string($conn, $input_data['account_number']) : '';

    if ($amount <= 0 || $wallet_db_id === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid amount or wallet configuration.']);
        exit;
    }

   
    mysqli_begin_transaction($conn);

    try {
    
        $new_balance = $current_balance + $amount;
        $update_wallet_sql = "UPDATE wallets SET balance = $new_balance WHERE wallet_id = $wallet_db_id";
        mysqli_query($conn, $update_wallet_sql);

        
        $description = "Top-Up via $bank (" . (!empty($acc_num) ? substr($acc_num, -4) : "xxxx") . ")";
        $insert_tx_sql = "INSERT INTO wallet_transactions (wallet_id, type, amount, reference_id, description, status) 
                          VALUES ($wallet_db_id, 'topup', $amount, NULL, '$description', 'completed')";
        mysqli_query($conn, $insert_tx_sql);

      
        mysqli_commit($conn);

        echo json_encode([
            'success' => true, 
            'new_balance' => $new_balance,
            'message' => 'Wallet topped up successfully.'
        ]);
    } catch (Exception $e) {
        
        mysqli_rollback($conn);
        echo json_encode(['success' => false, 'message' => 'Transaction failed: ' . $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TOP-UP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header class="navbar-global-top">
        <div class="brand-zone">LoanPro</div>
        <div class="flow-header-title">
            <h2>My Wallet</h2>
            <p>Balance , Transfers & Top-up</p>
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
                <li><a href="support.php">Help & Support</a></li>
            </ul>
        </aside>

        <main class="content-viewport-panel loan-flow-layout">
            <div class="wallet-sub-tabs d-flex flex-nowrap gap-2 mb-4 w-100">
                <a href="wallet.php" class="tab-btn active text-decoration-none flex-fill text-center">Wallet Overview</a>
                <a href="topup.php" class="tab-btn text-decoration-none flex-fill text-center">Top-Up Wallet</a>
                <a href="Transfer-found.php" class="tab-btn text-decoration-none flex-fill text-center">Transfer Funds</a>
                <a href="pay-emi.php" class="tab-btn text-decoration-none flex-fill text-center">Pay EMI</a>
                <a href="withdrawal.php" class="tab-btn text-decoration-none flex-fill text-center">Withdraw</a>
                <a href="transaction-history.php" class="tab-btn text-decoration-none flex-fill text-center">Transaction History</a>
            </div>

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="wallet-card-panel">
                        
                        <div class="wizard-process-bar">
                            <span id="badge-step1" class="wizard-step-node active">1. Amount</span>
                            <span id="badge-step2" class="wizard-step-node">2. Bank</span>
                            <span id="badge-step3" class="wizard-step-node">3. Confirm</span>
                        </div>

                        <div id="screen-step1" class="wallet-flow-screen">
                            <div class="amount-display-box">
                                <div class="amount-title">Enter Top-Up Amount</div>
                                <div id="dynamic-amount-text" class="amount-value">LKR 10,000</div>
                            </div>
                            <div class="quick-amt-grid">
                                <button type="button" class="quick-amt-btn" onclick="selectAmount(5000, event)">LKR 5,000</button>
                                <button type="button" class="quick-amt-btn active" onclick="selectAmount(10000, event)">LKR 10,000</button>
                                <button type="button" class="quick-amt-btn" onclick="selectAmount(25000, event)">LKR 25,000</button>
                                <button type="button" class="quick-amt-btn" onclick="selectAmount(50000, event)">LKR 50,000</button>
                            </div>
                            <button type="button" class="btn-primary-flow" onclick="navigateToStep(2)">Continue</button>
                        </div>

                        <div id="screen-step2" class="wallet-flow-screen d-none">
                            <div class="bank-option-item selected" onclick="selectBank('Bank Of Ceylon', this)">
                                <div class="bank-icon-frame">🏛️</div>
                                <div class="bank-name-text">Bank Of Ceylon</div>
                            </div>
                            <div class="bank-option-item" onclick="selectBank('HNB Bank', this)">
                                <div class="bank-icon-frame">🏛️</div>
                                <div class="bank-name-text">HNB Bank</div>
                            </div>
                            <div class="bank-option-item" onclick="selectBank('Commercial Bank', this)">
                                <div class="bank-icon-frame">🏛️</div>
                                <div class="bank-name-text">Commercial Bank</div>
                            </div>
                            <div class="bank-option-item" onclick="selectBank('Credit/Debit Card', this)">
                                <div class="bank-icon-frame">💳</div>
                                <div class="bank-name-text">Debit / Credit Card</div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label text-secondary font-12 fw-medium mb-1">Account Number / Card Number</label>
                                <input type="text" id="account-number-field" class="form-control font-12" style="height: 42px;" placeholder="Enter your details">
                            </div>

                            <div class="action-btn-group-half">
                                <button type="button" class="btn-back-flow" onclick="navigateToStep(1)">Back</button>
                                <button type="button" class="btn-primary-flow" onclick="navigateToStep(3)">Continue</button>
                            </div>
                        </div>

                        <div id="screen-step3" class="wallet-flow-screen d-none">
                            <h6 class="text-primary font-14 fw-bold mb-3">Confirm Top-Up</h6>
                            <div class="confirm-data-sheet">
                                <div class="confirm-row">
                                    <span class="confirm-label">Top-Up Amount</span>
                                    <span id="summary-amount" class="confirm-value">LKR 10,000</span>
                                </div>
                                <div class="confirm-row">
                                    <span class="confirm-label">Payment Method</span>
                                    <span id="summary-bank" class="confirm-value">Bank Of Ceylon</span>
                                </div>
                                <div class="confirm-row">
                                    <span class="confirm-label">Processing Fee</span>
                                    <span class="confirm-value">LKR 0.00</span>
                                </div>
                                <div class="confirm-row">
                                    <span class="confirm-label">New Wallet Balance</span>
                                    <span id="summary-balance" class="confirm-value">LKR 34,500</span>
                                </div>
                            </div>

                            <div class="action-btn-group-half">
                                <button type="button" class="btn-back-flow" onclick="navigateToStep(2)">Back</button>
                                <button type="button" id="btn-submit-topup" class="btn-success-flow" onclick="submitTopUpToDB()">Confirm Top-Up</button>
                            </div>
                        </div>

                        <div id="screen-step4" class="wallet-flow-screen d-none">
                            <div class="success-message-panel mb-4">
                                <div class="success-icon-badge">✓</div>
                                <div class="success-main-title">Top-Up Successful !</div>
                                <p class="success-sub-text"><span id="success-amount">LKR 10,000.00</span> has been added to your wallet.</p>
                                <p class="success-sub-text fw-bold">New Balance : <span id="success-balance">LKR 34,500.00</span></p>
                            </div>

                            <div class="action-btn-group-half">
                                <button type="button" class="btn-back-flow" style="color: #10b981;" onclick="resetFlow()">Back To Wallet</button>
                                <a href="wallet.php" class="btn-success-flow text-decoration-none d-inline-flex align-items-center justify-content-center">View Wallet Overview</a>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="info-sidebar-panel-right">
                        <div class="info-header-title">Top-Up Information</div>
                        <div class="info-bullet-card">
                            <div class="info-bullet-title">Instant Credit</div>
                            <div class="info-bullet-desc">Funds are credited instantly for online bank transfers.</div>
                        </div>
                        <div class="info-bullet-card">
                            <div class="info-bullet-title">Bank-Grade Security</div>
                            <div class="info-bullet-desc">All transactions are secured with TLS 1.2+ encryption.</div>
                        </div>
                        <div class="info-bullet-card">
                            <div class="info-bullet-title">Zero Processing Fee</div>
                            <div class="info-bullet-desc">No fees for wallet top-ups via linked bank accounts.</div>
                        </div>
                        <div class="info-bullet-card">
                            <div class="info-bullet-title">Daily Limit</div>
                            <div class="info-bullet-desc">Maximum top-up: LKR 500,000 per day.</div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        
        let walletState = {
            selectedAmount: 10000,
            selectedBank: 'Bank Of Ceylon',
            currentBalance: <?php echo $current_balance; ?> 
        };

     
        function selectAmount(amount, event) {
            walletState.selectedAmount = amount;
            
         
            document.getElementById('dynamic-amount-text').innerText = 'LKR ' + amount.toLocaleString();
            

            const buttons = document.querySelectorAll('.quick-amt-grid .quick-amt-btn');
            buttons.forEach(btn => btn.classList.remove('active'));
            
            
            event.currentTarget.classList.add('active');
        }

       
        function selectBank(bankCode, element) {
            walletState.selectedBank = bankCode;
            
            const rows = document.querySelectorAll('.bank-option-item');
            rows.forEach(row => row.classList.remove('selected'));
            
            element.classList.add('selected');
        }

    
        function navigateToStep(stepNumber) {
            
            const screens = document.querySelectorAll('.wallet-flow-screen');
            screens.forEach(screen => screen.classList.add('d-none'));
            
           
            if(stepNumber === 3) {
                let computedNewBalance = walletState.currentBalance + walletState.selectedAmount;
                
             
                document.getElementById('summary-amount').innerText = 'LKR ' + walletState.selectedAmount.toLocaleString();
                document.getElementById('summary-bank').innerText = walletState.selectedBank;
                document.getElementById('summary-balance').innerText = 'LKR ' + computedNewBalance.toLocaleString();
            }

      
            document.getElementById('screen-step' + stepNumber).classList.remove('d-none');
            
            
            updateWizardStatusBadges(stepNumber);
        }

      
        function submitTopUpToDB() {
            const btn = document.getElementById('btn-submit-topup');
            const accountNum = document.getElementById('account-number-field').value;
            
            btn.disabled = true;
            btn.innerText = "Processing...";

            
            fetch('wallet-topup.php?action=process_topup', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    amount: walletState.selectedAmount,
                    bank: walletState.selectedBank,
                    account_number: accountNum
                })
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                   
                    document.getElementById('success-amount').innerText = 'LKR ' + walletState.selectedAmount.toLocaleString() + '.00';
                    document.getElementById('success-balance').innerText = 'LKR ' + data.new_balance.toLocaleString() + '.00';
                    
                   
                    walletState.currentBalance = data.new_balance;
                    
                    navigateToStep(4);
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Something went wrong during processing.');
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerText = "Confirm Top-Up";
            });
        }

       
        function updateWizardStatusBadges(currentStep) {
            const b1 = document.getElementById('badge-step1');
            const b2 = document.getElementById('badge-step2');
            const b3 = document.getElementById('badge-step3');

            [b1, b2, b3].forEach(b => b.className = 'wizard-step-node');

            if (currentStep === 1) {
                b1.classList.add('active');
            } else if (currentStep === 2) {
                b1.classList.add('completed');
                b2.classList.add('active');
            } else if (currentStep === 3 || currentStep === 4) {
                b1.classList.add('completed');
                b2.classList.add('completed');
                b3.classList.add('active');
            }
        }


        function resetFlow() {
            walletState.selectedAmount = 10000;
            walletState.selectedBank = 'Bank Of Ceylon';
            document.getElementById('account-number-field').value = '';
            
            const buttons = document.querySelectorAll('.quick-amt-grid .quick-amt-btn');
            buttons.forEach(btn => btn.classList.remove('active'));
            buttons[1].classList.add('active'); 
            document.getElementById('dynamic-amount-text').innerText = 'LKR 10,000';

            navigateToStep(1);
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>