<?php

require_once 'db.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['loan_id'])) {
    die("Access denied!");
}

$user_id = $_SESSION['user_id'];
$loan_id = intval($_GET['loan_id']);


$loanQuery = $conn->query("
    SELECT l.*, u.full_name, u.email, u.phone 
    FROM loans l 
    INNER JOIN users u ON l.user_id = u.id 
    WHERE l.loan_id = '$loan_id' AND l.user_id = '$user_id'
");

if ($loanQuery->num_rows === 0) {
    die("Loan account not found!");
}

$loan = $loanQuery->fetch_assoc();


$repaymentsQuery = $conn->query("SELECT * FROM repayments WHERE loan_id = '$loan_id' ORDER BY due_date ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>LoanPro_Statement_#LP-<?php echo $loan['loan_id']; ?></title>
    <style>
        body { font-family: 'Poppins', sans-serif, Arial; color: #333; padding: 30px; }
        .invoice-box { max-width: 800px; margin: auto; border: 1px solid #eee; padding: 30px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.05); }
        .header-table { width: 100%; border-bottom: 2px solid #2563eb; padding-bottom: 20px; margin-bottom: 20px; }
        .title { font-size: 28px; color: #2563eb; font-weight: bold; }
        .meta-table { width: 100%; margin-bottom: 30px; }
        .meta-td { width: 50%; vertical-align: top; font-size: 14px; line-height: 1.6; }
        .statement-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .statement-table th { background-color: #f8fafc; color: #1e293b; text-align: left; padding: 10px; border-bottom: 2px solid #cbd5e1; font-size: 13px; }
        .statement-table td { padding: 12px 10px; border-bottom: 1px solid #e2e8f0; font-size: 13px; }
        .status-paid { color: #16a34a; font-weight: 600; }
        .status-unpaid { color: #d97706; font-weight: 600; }
        .no-print-btn { background-color: #2563eb; color: white; border: none; padding: 10px 20px; font-size: 14px; border-radius: 5px; cursor: pointer; font-weight: 600; margin-bottom: 20px; }
        

        @media print {
            .no-print-btn { display: none; }
            body { padding: 0; }
            .invoice-box { border: none; box-shadow: none; padding: 0; }
        }
    </style>
</head>
<body>

    <div style="text-align: right;">
        <button class="no-print-btn" onclick="window.print()">📥 Download Official PDF</button>
    </div>

    <div class="invoice-box">
        <table class="header-table">
            <tr>
                <td>
                    <span class="title">LoanPro</span><br>
                    <small style="color:#64748b;">Digital Infrastructure Infrastructure Ledger</small>
                </td>
                <td style="text-align: right; font-size: 14px; color:#64748b;">
                    <strong>Statement Date:</strong> <?php echo date('Y-m-d'); ?><br>
                    <strong>Statement ID:</strong> #ST-<?php echo time(); ?>
                </td>
            </tr>
        </table>

        <table class="meta-table">
            <tr>
                <td class="meta-td">
                    <strong style="color:#2563eb; font-size:16px;">Customer Details:</strong><br>
                    Name: <?php echo htmlspecialchars($loan['full_name']); ?><br>
                    Email: <?php echo htmlspecialchars($loan['email']); ?><br>
                    Phone: <?php echo htmlspecialchars($loan['phone'] ?? 'N/A'); ?>
                </td>
                <td class="meta-td" style="text-align: right;">
                    <strong style="color:#2563eb; font-size:16px;">Loan Account Summary:</strong><br>
                    Account Number: <strong>#LP-<?php echo str_pad($loan['loan_id'], 4, '0', STR_PAD_LEFT); ?></strong><br>
                    Loan Type: <?php echo htmlspecialchars($loan['loan_type']); ?><br>
                    Principal Amount: <strong>LKR <?php echo number_format($loan['amount'], 2); ?></strong><br>
                    Interest Rate: <?php echo htmlspecialchars($loan['interest_rate']); ?>% (Fixed)<br>
                    Duration: <?php echo htmlspecialchars($loan['term_months']); ?> Months
                </td>
            </tr>
        </table>

        <h3 style="color:#1e293b; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px;">Repayment Amortization Schedule</h3>
        
        <table class="statement-table">
            <thead>
                <tr>
                    <th>Installment</th>
                    <th>Due Date</th>
                    <th>Amount Due</th>
                    <th>Amount Paid</th>
                    <th>Penalty</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $count = 1;
                while ($rep = $repaymentsQuery->fetch_assoc()): 
                ?>
                    <tr>
                        <td>Installment #<?php echo $count++; ?></td>
                        <td><?php echo date('M d, Y', strtotime($rep['due_date'])); ?></td>
                        <td>LKR <?php echo number_format($rep['amount_due'], 2); ?></td>
                        <td>LKR <?php echo number_format($rep['amount_paid'], 2); ?></td>
                        <td>LKR <?php echo number_format($rep['penalty_fee'], 2); ?></td>
                        <td>
                            <span class="<?php echo ($rep['status'] === 'paid') ? 'status-paid' : 'status-unpaid'; ?>">
                                <?php echo strtoupper($rep['status']); ?>
                            </span>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div style="margin-top: 50px; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #eee; padding-top: 15px;">
            This is a system-generated official loan statement from LoanPro. No signature required.
        </div>
    </div>

</body>
</html>