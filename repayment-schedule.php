<?php
session_start();
require_once 'db.php'; 

// 1. Redirecting the user to the login page if they are not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$current_user_id = $_SESSION['user_id'];

// 2. Retrieving all loans belonging to the user (for the dropdown)
$all_loans_query = "SELECT loan_id, loan_type FROM loans WHERE user_id = ?";
$stmt_all = $conn->prepare($all_loans_query);
$stmt_all->bind_param("i", $current_user_id);
$stmt_all->execute();
$all_loans_result = $stmt_all->get_result();


$selected_loan_id = isset($_GET['loan_id']) ? intval($_GET['loan_id']) : 0;

if ($selected_loan_id === 0 && $all_loans_result->num_rows > 0) {
    $first_loan = $all_loans_result->fetch_assoc();
    $selected_loan_id = $first_loan['loan_id'];
    $all_loans_result->data_seek(0); // Pointer එක නැවත මුලට ගැනීම
}


$monthly_emi = 0.00;
$loan_type = "No Active Loan";
$emis_remaining = 0;
$amount_remaining = 0.00;
$loan_end_date = 'N/A';
$table_data = null;

if ($selected_loan_id > 0) {
   
    $loan_query = "SELECT loan_type FROM loans WHERE loan_id = ? AND user_id = ? LIMIT 1";
    $stmt_loan = $conn->prepare($loan_query);
    $stmt_loan->bind_param("ii", $selected_loan_id, $current_user_id);
    $stmt_loan->execute();
    $loan_result = $stmt_loan->get_result();

    if ($loan_result && $loan_result->num_rows > 0) {
        $loan_row = $loan_result->fetch_assoc();
        $loan_type = $loan_row['loan_type'];
    }


    $emi_query = "SELECT amount_due FROM repayments WHERE loan_id = ? LIMIT 1";
    $stmt_emi = $conn->prepare($emi_query);
    $stmt_emi->bind_param("i", $selected_loan_id);
    $stmt_emi->execute();
    $emi_result = $stmt_emi->get_result();
    if ($emi_result && $emi_result->num_rows > 0) {
        $monthly_emi = $emi_result->fetch_assoc()['amount_due'];
    }


    $remaining_query = "SELECT COUNT(*) as remaining_count FROM repayments WHERE loan_id = ? AND status != 'paid'";
    $stmt_rem = $conn->prepare($remaining_query);
    $stmt_rem->bind_param("i", $selected_loan_id);
    $stmt_rem->execute();
    $rem_res = $stmt_rem->get_result()->fetch_assoc();
    $emis_remaining = $rem_res['remaining_count'] ?? 0;

  
    $interest_query = "SELECT SUM(amount_due + penalty_fee - amount_paid) as total_remaining FROM repayments WHERE loan_id = ? AND status != 'paid'";
    $stmt_int = $conn->prepare($interest_query);
    $stmt_int->bind_param("i", $selected_loan_id);
    $stmt_int->execute();
    $int_res = $stmt_int->get_result()->fetch_assoc();
    $amount_remaining = $int_res['total_remaining'] ?? 0.00;

   
    $date_query = "SELECT MAX(due_date) as end_date FROM repayments WHERE loan_id = ?";
    $stmt_dt = $conn->prepare($date_query);
    $stmt_dt->bind_param("i", $selected_loan_id);
    $stmt_dt->execute();
    $raw_date = $stmt_dt->get_result()->fetch_assoc()['end_date'] ?? '';
    $loan_end_date = (!empty($raw_date)) ? date("M Y", strtotime($raw_date)) : 'N/A';

    
    $table_sql = "SELECT * FROM repayments WHERE loan_id = ? ORDER BY due_date ASC";
    $stmt_tbl = $conn->prepare($table_sql);
    $stmt_tbl->bind_param("i", $selected_loan_id);
    $stmt_tbl->execute();
    $table_data = $stmt_tbl->get_result();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - Repayment Schedule</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Status Pill Modifier Classes */
        .status-pill { padding: 4px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; display: inline-block; text-transform: capitalize; }
        .status-pill.paid { background-color: #d1e7dd; color: #0f5132; }
        .status-pill.unpaid { background-color: #fff3cd; color: #664d03; }
        .status-pill.overdue { background-color: #f8d7da; color: #842029; }
        
        /* Print Style Sheet - PDF එක ලස්සනට ප්‍රින්ට් වීමට */
        @media print {
            .navbar-global-top, .sidebar-navigation-panel, .filter-container-box, .btn { display: none !important; }
            .content-viewport-panel { width: 100% !important; margin: 0 !important; padding: 0 !important; }
            .metric-card-box { border: 1px solid #ccc !important; }
        }
    </style>
</head>
<body>

    <header class="navbar-global-top">
        <div class="brand-zone" onclick="location.href='dashboard.php'" style="cursor:pointer;">LoanPro</div>
        <div class="flow-header-title">
            <h2>Repayment Schedule</h2>
        </div>
        <div class="search-wrapper-zone">
            <input type="text" placeholder="Search...">
        </div>
    </header>

    <div class="app-view-wrapper">
        
        <aside class="sidebar-navigation-panel">
            <ul>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="my-loans.php">My Loans</a></li>
                <li><a href="apply-loan.php">Apply For Loan</a></li>
                <li class="active"><a href="repayment-schedule.php">Repayment Schedule</a></li>
                <li><a href="payment-history.php">Payment History</a></li>
                <li><a href="notifications.php">Notifications</a></li>
                <li><a href="wallet.php">Wallet</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="#">Help & Support</a></li>
            </ul>
        </aside>

        <main class="content-viewport-panel">
            <h2 class="page-main-title">Repayment Schedule</h2>

            <div class="filter-container-box d-flex justify-content-between align-items-center mb-4">

                <select class="form-select" style="min-width: 250px; padding-right: 35px; width: auto;" onchange="location.href='repayment-schedule.php?loan_id=' + this.value;">
                    <?php if ($all_loans_result && $all_loans_result->num_rows > 0): ?>
                        <?php while($l_row = $all_loans_result->fetch_assoc()): ?>
                            <option value="<?php echo $l_row['loan_id']; ?>" <?php echo ($l_row['loan_id'] == $selected_loan_id) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($l_row['loan_type']); ?> #L-00<?php echo $l_row['loan_id']; ?>
                            </option>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <option>No Active Loans</option>
                    <?php endif; ?>
                </select>
                <div>
                    <button class="btn btn-success me-2 px-4" onclick="window.print()">Export PDF</button>
                    <button class="btn btn-outline-secondary px-4" onclick="exportCSV()">Export CSV</button>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="metric-card-box p-3 border rounded bg-white">
                        <h6 class="text-muted">Monthly EMI</h6>
                        <h5 class="fw-bold">LKR <?php echo number_format($monthly_emi, 2); ?></h5>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="metric-card-box p-3 border rounded bg-white">
                        <h6 class="text-muted">EMIs Remaining</h6>
                        <h5 class="fw-bold"><?php echo $emis_remaining; ?></h5>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="metric-card-box p-3 border rounded bg-white">
                        <h6 class="text-muted">Total Remaining</h6>
                        <h5 class="fw-bold">LKR <?php echo number_format($amount_remaining, 2); ?></h5>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="metric-card-box p-3 border rounded bg-white">
                        <h6 class="text-muted">Loan End Date</h6>
                        <h5 class="fw-bold"><?php echo $loan_end_date; ?></h5>
                    </div>
                </div>
            </div>

            <div class="repayment-table-wrapper bg-white p-3 border rounded">
                <table id="scheduleTable" class="table custom-repayment-table align-middle">
                    <thead>
                        <tr>
                            <th>EMI No</th>
                            <th>Due Date</th>
                            <th>Amount Due</th>
                            <th>Amount Paid</th>
                            <th>Penalty Fee</th>
                            <th>Paid Date</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if (isset($table_data) && $table_data->num_rows > 0) {
                            $counter = 1;
                            while($row = $table_data->fetch_assoc()) {
                                $formatted_due_date = date("M d, Y", strtotime($row['due_date']));
                                $formatted_paid_date = (!empty($row['paid_date'])) ? date("M d, Y", strtotime($row['paid_date'])) : "-";
                                ?>
                                <tr>
                                    <td><?php echo $counter++; ?></td>
                                    <td><?php echo $formatted_due_date; ?></td>
                                    <td>LKR <?php echo number_format($row['amount_due'], 2); ?></td>
                                    <td>LKR <?php echo number_format($row['amount_paid'], 2); ?></td>
                                    <td class="text-danger">LKR <?php echo number_format($row['penalty_fee'], 2); ?></td>
                                    <td><?php echo $formatted_paid_date; ?></td>
                                    <td class="text-center">
                                        <span class="status-pill <?php echo htmlspecialchars($row['status']); ?>">
                                            <?php echo htmlspecialchars($row['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center text-muted py-3'>No repayment schedule records found for this active loan.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
    function exportCSV() {
        let csv = [];
        let rows = document.querySelectorAll("#scheduleTable tr");
        
        for (let i = 0; i < rows.length; i++) {
            let row = [], cols = rows[i].querySelectorAll("td, th");
            for (let j = 0; j < cols.length; j++) {
                row.push('"' + cols[j].innerText.trim() + '"');
            }
            csv.push(row.join(","));        
        }
        
        let csvContent = "data:text/csv;charset=utf-8," + csv.join("\n");
        let encodedUri = encodeURI(csvContent);
        let link = document.createElement("a");
        link.setAttribute("href", encodedUri);
        link.setAttribute("download", "Repayment_Schedule_L-00<?php echo $selected_loan_id; ?>.csv");
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
    </script>
</body>
</html>
<?php 
$conn->close(); 
?>