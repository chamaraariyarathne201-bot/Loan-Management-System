<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php'; 

$active_loans_count = 0;
$repaid_percentage = 100.0; 
$total_disbursed = 0.00;

$active_loans_query = "SELECT COUNT(*) as active_count FROM loans WHERE status = 'approved'";
$active_res = mysqli_query($conn, $active_loans_query);
if ($active_res) {
    $active_loans_count = intval(mysqli_fetch_assoc($active_res)['active_count']);
}

$disbursed_query = "SELECT SUM(amount) as total_disbursed FROM wallet_transactions 
                   WHERE type = 'loan_disbursement' AND status = 'completed'";
$disbursed_res = mysqli_query($conn, $disbursed_query);
if ($disbursed_res) {
    $disbursed_amt = mysqli_fetch_assoc($disbursed_res)['total_disbursed'];
    if (!empty($disbursed_amt)) {
        $total_disbursed = floatval($disbursed_amt);
    }
}

$repayment_stats_query = "SELECT 
                            COUNT(*) as total_repayments,
                            SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_repayments
                          FROM repayments";
$repayment_res = mysqli_query($conn, $repayment_stats_query);
if ($repayment_res) {
    $rep_data = mysqli_fetch_assoc($repayment_res);
    $total_rep = intval($rep_data['total_repayments']);
    $paid_rep = intval($rep_data['paid_repayments']);
    
    if ($total_rep > 0) {
        $repaid_percentage = ($paid_rep / $total_rep) * 100;
    }
}

if ($total_disbursed >= 1000000) {
    $disbursed_display = "LKR " . number_format(($total_disbursed / 1000000), 1) . "M";
} else {
    $disbursed_display = "LKR " . number_format($total_disbursed, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - Smart Loan Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Align the footer to the bottom of the page using Flexbox */
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
        }
        .page-container {
            flex: 1;
        }
        /*  EgoTechWorld Footer Custom Styles */
        .site-footer-zone {
            background-color: #ffffff;
            border-top: 1px solid #e2e8f0;
            padding: 20px 40px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.9rem;
            color: #64748b;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 50px;
        }
        .footer-brand strong {
            color: #1e293b;
        }
        .footer-credits span {
            color: #2563eb;
            font-weight: 600;
        }
        @media (max-width: 768px) {
            .site-footer-zone {
                flex-direction: column;
                gap: 10px;
                text-align: center;
                padding: 20px;
            }
        }
    </style>
</head>
<body>

    <header>
        <div class="logo" onclick="location.href='index.php'">LoanPro</div>
        <nav>
            <ul>
                <li><a href="index.php" class="active">Home</a></li>
                <li><a href="#">About</a></li>
                <li><a href="#">Product</a></li>
                <li><a href="#">Features</a></li>
                <li><a href="#">Contact</a></li>
            </ul>
        </nav>
        <div class="nav-buttons">
            <button class="btn-login" onclick="location.href='login.php'">Login</button>
            <button class="btn-register" onclick="location.href='signup.php'">Register</button>
        </div>
    </header>

    <div class="page-container">
        <div class="hero-section">
            <div class="hero-left">
                <div class="tagline">Trusted by 500+ Financial Institutions</div>
                <h1>Smart Loan Management<br><span>System</span></h1>
                <p>Manage your loans smarter, faster, and with complete transparency.</p>
            </div>
            <div class="hero-right">
                <div class="stat-card">
                    <h2><?php echo $active_loans_count; ?></h2>
                    <p>Active Loan</p>
                </div>
                <div class="stat-card">
                    <h2><?php echo number_format($repaid_percentage, 1); ?>%</h2>
                    <p>Repaid On-Time</p>
                </div>
                <div class="stat-card">
                    <h2><?php echo $disbursed_display; ?></h2>
                    <p>Disbursed</p>
                </div>
            </div>
        </div>

        <div class="features-title-box">
            <h2>Everything You Need to Manage Loan</h2>
            <p>A Complete Platform For Modern Financial Institutions</p>
        </div>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon-box"><i class="fa-solid fa-bolt"></i></div>
                <div class="feature-info">
                    <h3>Fast Approvals</h3>
                    <p>AI-powered review in minutes</p>
                </div>
            </div>
            <div class="feature-card">
                <div class="feature-icon-box"><i class="fa-solid fa-shield-halved"></i></div>
                <div class="feature-info">
                    <h3>Bank-Grade Security</h3>
                    <p>TLS 1.2 + & bcrypt encryption</p>
                </div>
            </div>
            <div class="feature-card">
                <div class="feature-icon-box"><i class="fa-solid fa-chart-line"></i></div>
                <div class="feature-info">
                    <h3>Real-Time Analytics</h3>
                    <p>Live Dashboard & reports</p>
                </div>
            </div>
            <div class="feature-card">
                <div class="feature-icon-box"><i class="fa-solid fa-mobile-screen-button"></i></div>
                <div class="feature-info">
                    <h3>Mobile Ready</h3>
                    <p>Fully responsive Design</p>
                </div>
            </div>
            <div class="feature-card">
                <div class="feature-icon-box"><i class="fa-solid fa-bell"></i></div>
                <div class="feature-info">
                    <h3>Smart Alerts</h3>
                    <p>Email & SMS Notification</p>
                </div>
            </div>
            <div class="feature-card">
                <div class="feature-icon-box"><i class="fa-solid fa-circle-nodes"></i></div>
                <div class="feature-info">
                    <h3>Easy Integration</h3>
                    <p>Reset API For Any System</p>
                </div>
            </div>
        </div>
    </div>

    <footer class="site-footer-zone">
        <div class="footer-brand">
            &copy; <?php echo date('Y'); ?> <strong>LoanPro</strong>. All rights reserved.
        </div>
        <div class="footer-credits">
            Powered by <span>EgoTechWorld (PVT) LTD</span>
        </div>
    </footer>

</body>
</html>