<?php

require_once 'db.php';

$message = "";
$message_class = "";


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_user'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $role = mysqli_real_escape_string($conn, $_POST['role']); 
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $password = $_POST['password'];
    

    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    

    $check_email = "SELECT id FROM users WHERE email = '$email'";
    $run_check = mysqli_query($conn, $check_email);
    
    if (mysqli_num_rows($run_check) > 0) {
        $message = "Error: This email address is already registered!";
        $message_class = "alert-danger";
    } else {
        $insert_sql = "INSERT INTO users (full_name, email, password, role, phone, address) 
                       VALUES ('$full_name', '$email', '$hashed_password', '$role', '$phone', '$address')";
                       
        if (mysqli_query($conn, $insert_sql)) {
            
            $new_user_id = mysqli_insert_id($conn);
            mysqli_query($conn, "INSERT INTO wallets (user_id, balance) VALUES ('$new_user_id', 0.0000)");
            
            $message = "Success: New user account and digital wallet created successfully!";
            $message_class = "alert-success";
        } else {
            $message = "Error: Something went wrong. " . mysqli_error($conn);
            $message_class = "alert-danger";
        }
    }
}


$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users"))['count'];
$customer_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'customer'"))['count'];
$admin_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'admin'"))['count'];
$pending_loans = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM loans WHERE status = 'pending'"))['count'];


$users_query = "SELECT u.*, COUNT(l.loan_id) AS loan_count 
                FROM users u 
                LEFT JOIN loans l ON u.id = l.user_id 
                GROUP BY u.id 
                ORDER BY u.created_at DESC";
$users_result = mysqli_query($conn, $users_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - User Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header class="navbar-global-top">
        <div class="brand-zone">LoanPro</div>
        <div class="flow-header-title">
            <h2>User Management</h2>
            <p>Manage All Customer And Admin Accounts</p>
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
                <li><a href="admin-dashboard.php">Dashboard</a></li>
                <li><a href="loan-application.php">Loan Application</a></li>
                <li class="active"><a href="user-management.php">User Management</a></li>
                <li><a href="repayment-monitor.php">Repayment Monitor</a></li>
                <li><a href="reports-analytics.php">Reports & Analytics</a></li>
                <li><a href="risk-assessment.php">Risk Assessment</a></li>
                <li><a href="#">System Settings</a></li>
            </ul>
        </aside>

        <main class="content-viewport-panel user-management-engine">
            
            <?php if (!empty($message)): ?>
                <div class="alert <?php echo $message_class; ?> alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="stat-counter-card">
                        <span class="card-lbl">Total Users</span>
                        <h3 class="card-count-val"><?php echo number_format($total_users); ?></h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-counter-card">
                        <span class="card-lbl">Customers</span>
                        <h3 class="card-count-val"><?php echo number_format($customer_count); ?></h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-counter-card">
                        <span class="card-lbl">Administrators</span>
                        <h3 class="card-count-val"><?php echo number_format($admin_count); ?></h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-counter-card">
                        <span class="card-lbl">Pending Loans</span>
                        <h3 class="card-count-val"><?php echo number_format($pending_loans); ?></h3>
                    </div>
                </div>
            </div>

            <div class="all-users-matrix-card mb-4">
                <div class="table-header-action-row d-flex align-items-center mb-3">
                    <h5 class="table-main-title">All Users</h5>
                </div>

                <div class="table-responsive">
                    <table class="table user-data-table-grid align-middle">
                        <thead>
                            <tr>
                                <th style="width: 40px;"><input type="checkbox" class="form-check-input custom-table-checkbox"></th>
                                <th>Applicant</th>
                                <th>Email</th>
                                <th>Phone No</th>
                                <th>Role</th>
                                <th>Loans Applied</th>
                                <th>Joined</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($users_result) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($users_result)): ?>
                                <tr>
                                    <td><input type="checkbox" class="form-check-input custom-table-checkbox"></td>
                                    <td class="fw-bold-name"><?php echo htmlspecialchars($row['full_name']); ?></td>
                                    <td><a href="mailto:<?php echo $row['email']; ?>" class="table-email-link"><?php echo htmlspecialchars($row['email']); ?></a></td>
                                    <td class="text-secondary-data"><?php echo htmlspecialchars($row['phone'] ?? 'N/A'); ?></td>
                                    <td class="text-secondary-data"><span class="badge bg-light text-dark"><?php echo ucfirst($row['role']); ?></span></td>
                                    <td class="fw-bold-name"><?php echo $row['loan_count']; ?></td>
                                    <td class="text-secondary-data"><?php echo date('M Y', strtotime($row['created_at'])); ?></td>
                                    <td><a href="edit-user.php?id=<?php echo $row['id']; ?>" class="action-edit-link">Edit</a></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="8" class="text-center text-muted">No users found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="add-user-creation-card">
                <h5 class="form-panel-main-title mb-4">Add New User Matrix</h5>
                <form method="POST" action="user-management.php">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="custom-management-label">Full Name</label>
                            <input type="text" name="full_name" class="form-control custom-management-input" required placeholder="Nimal Perera">
                        </div>
                        <div class="col-md-4">
                            <label class="custom-management-label">Email Address</label>
                            <input type="email" name="email" class="form-control custom-management-input" required placeholder="nimal@gmail.com">
                        </div>
                        <div class="col-md-4">
                            <label class="custom-management-label">Phone No</label>
                            <input type="text" name="phone" class="form-control custom-management-input" placeholder="+94 7x xxx xxxx">
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="custom-management-label">Role</label>
                            <select name="role" class="form-select custom-management-input" required>
                                <option value="customer">Customer</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="custom-management-label">Address</label>
                            <input type="text" name="address" class="form-control custom-management-input" placeholder="Colombo, Sri Lanka">
                        </div>
                        <div class="col-md-4">
                            <label class="custom-management-label">Initial Password</label>
                            <input type="password" name="password" class="form-control custom-management-input" required placeholder="••••••••">
                        </div>
                    </div>

                    <div class="form-action-controls-row">
                        <button type="submit" name="save_user" class="btn-action-primary-save">Save User</button>
                        <button type="reset" class="btn-action-secondary-cancel">Cancel</button>
                    </div>
                </form>
            </div>

        </main>
    </div>
</body>
</html>