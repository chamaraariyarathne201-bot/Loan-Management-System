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


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'process_transfer') {
    header('Content-Type: application/json');
    

    $input_data = json_decode(file_get_contents('php://input'), true);
    $amount = isset($input_data['amount']) ? floatval($input_data['amount']) : 0;
    $transfer_type = isset($input_data['transfer_type']) ? mysqli_real_escape_string($conn, $input_data['transfer_type']) : 'bank_transfer';
    $recipient_acc = isset($input_data['recipient_account']) ? mysqli_real_escape_string($conn, $input_data['recipient_account']) : '';
    $bank_name = isset($input_data['bank_name']) ? mysqli_real_escape_string($conn, $input_data['bank_name']) : '';
    $remark = isset($input_data['remark']) ? mysqli_real_escape_string($conn, $input_data['remark']) : '';

    
    if ($amount <= 0 || $wallet_db_id === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid transfer amount or wallet setup.']);
        exit;
    }

    if ($amount > $current_balance) {
        echo json_encode(['success' => false, 'message' => 'Insufficient wallet balance for this transfer.']);
        exit;
    }

    
    mysqli_begin_transaction($conn);

    try {
       
        $new_balance = $current_balance - $amount;
        $update_wallet_sql = "UPDATE wallets SET balance = $new_balance WHERE wallet_id = $wallet_db_id";
        mysqli_query($conn, $update_wallet_sql);

       
        $reference_code = "TXN-" . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6)); // Unique TXN Code
        $description = "Transfer to $transfer_type: Acc No. $recipient_acc ($bank_name)" . (!empty($remark) ? " - $remark" : "");
        
        $insert_tx_sql = "INSERT INTO wallet_transactions (wallet_id, type, amount, reference_id, description, status) 
                          VALUES ($wallet_db_id, 'transfer', $amount, '$reference_code', '$description', 'completed')";
        mysqli_query($conn, $insert_tx_sql);

        
        mysqli_commit($conn);

        echo json_encode([
            'success' => true, 
            'new_balance' => $new_balance,
            'reference' => $reference_code,
            'message' => 'Funds transferred successfully.'
        ]);
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode(['success' => false, 'message' => 'Transfer failed: ' . $e->getMessage()]);
    }
    exit;
}


$recent_transfers = [];
if ($wallet_db_id > 0) {
   
    $tx_query = "SELECT description, amount, created_at, status, type 
                 FROM wallet_transactions 
                 WHERE wallet_id = $wallet_db_id AND (type = 'transfer' OR type = 'withdraw')
                 ORDER BY transaction_id DESC LIMIT 5";
    $tx_result = mysqli_query($conn, $tx_query);
    if ($tx_result) {
        while ($row = mysqli_fetch_assoc($tx_result)) {
            $recent_transfers[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Funds </title>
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
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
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

        <main class="main-content-layout">
            
            <div class="wallet-sub-tabs d-flex flex-nowrap gap-2 mb-4 w-100">
                <a href="wallet.php" class="tab-btn active text-decoration-none flex-fill text-center">Wallet Overview</a>
                <a href="topup.php" class="tab-btn text-decoration-none flex-fill text-center">Top-Up Wallet</a>
                <a href="Transfer-found.php" class="tab-btn text-decoration-none flex-fill text-center">Transfer Funds</a>
                <a href="pay-emi.php" class="tab-btn text-decoration-none flex-fill text-center">Pay EMI</a>
                <a href="withdrawal.php" class="tab-btn text-decoration-none flex-fill text-center">Withdraw</a>
                <a href="transaction-history.php" class="tab-btn text-decoration-none flex-fill text-center">Transaction History</a>
            </div>

            <div class="row g-4">
                
                <div class="col-xl-7 col-lg-6">
                    <div class="wallet-central-card">
                        <h5 class="card-main-title mb-3">Transfer Funds</h5>
                        
                        <div class="balance-display-banner mb-4">
                            <div>
                                <div class="balance-label">Wallet Balance</div>
                                <div class="balance-amount" id="displayWalletBalance">LKR <?php echo number_format($current_balance, 2); ?></div>
                            </div>
                            <div class="wallet-icon-visual">
                                <svg width="32" height="32" fill="currentColor" viewBox="0 0 24 24"><path d="M20 7H4c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V9c0-1.1-.9-2-2-2zm0 12H4V9h16v10zm-3-5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/></svg>
                            </div>
                        </div>

                        <div id="transferFormContainer">
                            <form id="fundTransferForm" onsubmit="executeWalletTransfer(event)">
                                <div class="mb-3">
                                    <label class="custom-label-node d-block mb-2">Transfer Type</label>
                                    <div class="d-flex flex-wrap gap-4 font-13 text-secondary">
                                        <div class="form-check">
                                            <input class="form-check-input custom-checkbox-style" type="radio" name="transferType" id="typeBank" value="Bank Account" checked>
                                            <label class="form-check-label text-dark fw-medium" for="typeBank">Bank Account</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input custom-checkbox-style" type="radio" name="transferType" id="typeLoan" value="Loan Account">
                                            <label class="form-check-label" for="typeLoan">Loan Account</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input custom-checkbox-style" type="radio" name="transferType" id="typeWallet" value="Another Wallet">
                                            <label class="form-check-label" for="typeWallet">Another Wallet</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="custom-label-node">Amount (LKR)</label>
                                    <input type="number" step="0.01" id="inputAmount" class="form-control custom-input-field" placeholder="0.00" required>
                                </div>

                                <div class="mb-3">
                                    <label class="custom-label-node">Recipient Account No</label>
                                    <input type="text" id="inputAccount" class="form-control custom-input-field" placeholder="Enter Account Number" required>
                                </div>

                                <div class="mb-3">
                                    <label class="custom-label-node">Bank Name / Wallet Platform</label>
                                    <input type="text" id="inputBankName" class="form-control custom-input-field" placeholder="e.g. Bank Of Ceylon(BOC)" required>
                                </div>

                                <div class="mb-4">
                                    <label class="custom-label-node">Remark (Optional)</label>
                                    <input type="text" id="inputRemark" class="form-control custom-input-field" placeholder="e.g. Savings transfer">
                                </div>

                                <div class="d-flex justify-content-center gap-3 mt-4" id="formActionsRow">
                                    <button type="button" class="btn-action-cancel" onclick="resetTransferForm()">Cancel</button>
                                    <button type="submit" id="btn-submit-transfer" class="btn-action-trigger">Transfer Now</button>
                                </div>
                            </form>
                        </div>

                        <div id="successStatusWrapper" class="success-message-wrapper d-none">
                            <div class="success-icon-container">
                                <svg width="30" height="30" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                            </div>
                            <div class="success-main-title">Transfer Successful !</div>
                            <div class="success-body-desc">
                                LKR <span id="successFormattedAmount">0.00</span> Transferred Successfully<br>
                                <span class="fw-bold text-dark opacity-75">References: <span id="successReferenceCode">TXN-0000</span></span>
                            </div>
                            <button type="button" class="btn-success-back" onclick="restoreFormState()">Back to Wallet</button>
                        </div>

                    </div>
                </div>

                <div class="col-xl-5 col-lg-6">
                    <div class="recent-transfers-card">
                        <h5 class="card-main-title mb-4">Recent Transfers</h5>
                        
                        <div class="table-responsive">
                            <table class="table transfer-table align-middle table-borderless mb-0">
                                <thead>
                                    <tr>
                                        <th>To</th>
                                        <th>Amount</th>
                                        <th>Date</th>
                                        <th class="text-end">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="recentTransfersTableBody">
                                    <?php if(empty($recent_transfers)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted font-13 py-3">No recent transfers found.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach($recent_transfers as $tx): 
                                           
                                            $display_to = "Funds Out";
                                            if (strpos($tx['description'], 'Bank Account') !== false) $display_to = "Bank Account";
                                            elseif (strpos($tx['description'], 'Loan Account') !== false) $display_to = "Loan Account";
                                            elseif (strpos($tx['description'], 'Another Wallet') !== false) $display_to = "Another Wallet";
                                            
                                            $date_formatted = date('M d', strtotime($tx['created_at']));
                                        ?>
                                            <tr>
                                                <td class="fw-medium text-dark"><?php echo $display_to; ?></td>
                                                <td class="amount-negative">-LKR <?php echo number_format($tx['amount'], 2); ?></td>
                                                <td><?php echo $date_formatted; ?></td>
                                                <td class="text-end"><span class="status-done-pill"><?php echo ucfirst($tx['status']); ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <script>
       
        let walletState = {
            currentBalance: <?php echo $current_balance; ?>
        };

        function executeWalletTransfer(event) {
            event.preventDefault(); // Stop form page refresh

            const inputAmt = document.getElementById('inputAmount').value;
            const floatAmount = parseFloat(inputAmt);
            
         
            if (floatAmount > walletState.currentBalance) {
                alert("Insufficient wallet balance!");
                return;
            }

            const typeChecked = document.querySelector('input[name="transferType"]:checked').value;
            const accountNum = document.getElementById('inputAccount').value;
            const bankName = document.getElementById('inputBankName').value;
            const remarkText = document.getElementById('inputRemark').value;
            const submitBtn = document.getElementById('btn-submit-transfer');

           
            submitBtn.disabled = true;
            submitBtn.innerText = "Processing...";

           
            fetch('wallet-transfer.php?action=process_transfer', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    amount: floatAmount,
                    transfer_type: typeChecked,
                    recipient_account: accountNum,
                    bank_name: bankName,
                    remark: remarkText
                })
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    
                    document.getElementById('successFormattedAmount').innerText = floatAmount.toLocaleString('en-US', {
                        minimumFractionDigits: 2, maximumFractionDigits: 2
                    });
                    document.getElementById('successReferenceCode').innerText = data.reference;

                    
                    walletState.currentBalance = data.new_balance;
                    document.getElementById('displayWalletBalance').innerText = "LKR " + data.new_balance.toLocaleString('en-US', {
                        minimumFractionDigits: 2, maximumFractionDigits: 2
                    });

                   
                    document.querySelectorAll('.custom-input-field').forEach(field => field.disabled = true);
                    document.querySelectorAll('#formActionsRow button').forEach(btn => btn.disabled = true);

                    
                    const successBox = document.getElementById('successStatusWrapper');
                    successBox.classList.remove('d-none');
                    successBox.scrollIntoView({ behavior: 'smooth' });
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Something went wrong during the transfer processing.');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerText = "Transfer Now";
            });
        }

        function restoreFormState() {
            document.getElementById('successStatusWrapper').classList.add('d-none');
            
            document.querySelectorAll('.custom-input-field').forEach(field => field.disabled = false);
            document.querySelectorAll('#formActionsRow button').forEach(btn => btn.disabled = false);

            document.getElementById('fundTransferForm').reset();
            
            window.location.reload();
        }

        function resetTransferForm() {
            document.getElementById('fundTransferForm').reset();
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>