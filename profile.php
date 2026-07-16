<?php
session_start();

// 1. Redirecting the user to login.php if they are not logged in as a security measure
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'db.php'; 

// 2. Retrieving the ID of the currently logged-in user from the session
$current_user_id = $_SESSION['user_id']; 

// 3. Retrieving the relevant user's data from the database
$user_query = "SELECT * FROM users WHERE id = $current_user_id LIMIT 1";
$user_result = $conn->query($user_query);

if ($user_result && $user_result->num_rows > 0) {
    $user = $user_result->fetch_assoc();
} else {
    die("User core profile metadata entry not found in database.");
}

// 4. Count of active loan applications (Active Loans)
$active_loans_query = "SELECT COUNT(*) as active_count FROM loans WHERE user_id = $current_user_id AND status = 'approved'";
$active_loans_result = $conn->query($active_loans_query);
$active_loans = $active_loans_result->fetch_assoc()['active_count'] ?? 0;

// 5. Total borrowed loan amount (Total Borrowed)
$total_borrowed_query = "SELECT SUM(amount) as total_amount FROM loans WHERE user_id = $current_user_id AND status = 'approved'";
$total_borrowed_result = $conn->query($total_borrowed_query);
$total_borrowed = $total_borrowed_result->fetch_assoc()['total_amount'] ?? 0.00;

// 6. Generating initials from the user's name for the avatar
$name_parts = explode(' ', $user['full_name']);
$avatar_initials = '';
if (count($name_parts) >= 2) {
    $avatar_initials = strtoupper(substr($name_parts[0], 0, 1) . substr($name_parts[1], 0, 1));
} else {
    $avatar_initials = strtoupper(substr($user['full_name'], 0, 2));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - My Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
      
        .profile-alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 6px;
            font-size: 14px;
            display: none;
        }
        .alert-success { background-color: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-error { background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
    </style>
</head>
<body>

    <header class="exact-header">
        <div class="logo" onclick="location.href='dashboard.php'" style="cursor:pointer;">LoanPro</div>
        <div class="header-center-title">
            <h2>My Profile</h2>
            <p>Personal Information</p>
        </div>
        <div class="search-wrapper">
            <input type="text" placeholder="Search...">
            <i class="fa-solid fa-magnifying-glass"></i>
        </div>
    </header>

    <div class="db-layout-container">
        <div class="db-sidebar-left">
            <ul>
                <li class="sidebar-item"><a href="<?php echo ($_SESSION['role'] === 'admin') ? 'admin-dashboard.php' : 'dashboard.php'; ?>">Dashboard</a></li>
                <li class="sidebar-item"><a href="my-loans.php">My Loans</a></li>
                <li class="sidebar-item"><a href="apply-loan.php">Apply For Loan</a></li>
                <li class="sidebar-item"><a href="repayment-schedule.php">Repayment Schedule</a></li>
                <li class="sidebar-item"><a href="payment-history.php">Payment History</a></li>
                <li class="sidebar-item"><a href="notifications.php">Notifications</a></li>
                <li class="sidebar-item"><a href="wallet.php">Wallet</a></li>
                <li class="sidebar-item active"><a href="profile.php">Profile</a></li>
                <li class="sidebar-item"><a href="#" onclick="logoutUser()">Logout</a></li>
            </ul>
        </div>

        <div class="db-main-content">
            
            <h1 class="page-main-title">Profile Settings</h1>

            <div class="profile-card">
                <div class="profile-avatar-big" id="avatar-display"><?php echo $avatar_initials; ?></div>
                <div class="profile-info-top">
                    <h2 id="top-display-name"><?php echo htmlspecialchars($user['full_name']); ?></h2>
                    <p style="color:#64748b; font-size:13px;">
                        <span id="top-display-email"><?php echo htmlspecialchars($user['email']); ?></span> &nbsp;|&nbsp; <span id="top-display-phone"><?php echo htmlspecialchars($user['phone'] ?? 'No Phone'); ?></span>
                    </p>
                    <div class="profile-meta-row">
                        <span>AI Priority Score: <b>Dynamic Node</b></span>
                        <span>Active Loans: <b><?php echo $active_loans; ?></b></span>
                        <span>Total Borrowed: <b>LKR <?php echo number_format($total_borrowed, 2); ?></b></span>
                    </div>
                </div>
            </div>

            <div id="status-alert" class="profile-alert"></div>

            <form id="profileUpdateForm" class="table-data-container" style="padding: 30px; margin-bottom: 0; border:none; background:white; display:block;">
                <h3 class="page-main-title" style="font-size: 15px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 25px;">Personal Details</h3>
                
                <div class="meta-grid-2col">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" id="input-full-name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <input type="text" value="<?php echo htmlspecialchars(ucfirst($user['role'])); ?>" readonly style="background:#f1f5f9; cursor:not-allowed;">
                    </div>
                    <div class="form-group">
                        <label>Account Created At</label>
                        <input type="text" value="<?php echo isset($user['created_at']) ? date("d / m / Y", strtotime($user['created_at'])) : date("d / m / Y"); ?>" readonly style="background:#f1f5f9; cursor:not-allowed;">
                    </div>
                    <div class="form-group">
                        <label>User Status</label>
                        <input type="text" value="Active Verified <?php echo htmlspecialchars(ucfirst($user['role'])); ?>" readonly style="background:#f1f5f9; cursor:not-allowed;">
                    </div>
                </div>

                <h3 class="page-main-title" style="font-size: 15px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; margin-top: 30px; margin-bottom: 25px;">Contact Information</h3>
                
                <div class="meta-grid-2col">
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" id="input-email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Mobile Number</label>
                        <input type="text" name="phone" id="input-phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label>Permanent Address</label>
                        <input type="text" name="address" id="input-address" value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-footer-btns">
                    <button type="submit" class="btn-next">Save Changes</button>
                    <button type="button" class="btn-back" onclick="location.reload()">Cancel</button>
                </div>
            </form>

        </div>
    </div>

<script>
   
    document.getElementById('profileUpdateForm').addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(this);
        const alertBox = document.getElementById('status-alert');
        
        alertBox.style.display = 'none';

       
        fetch('update_profile.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                alertBox.className = "profile-alert alert-success";
                alertBox.innerText = data.message;
                alertBox.style.display = 'block';

                // Automatically updating the displayed name, email, and phone number with the latest values
                const newName = document.getElementById('input-full-name').value;
                const newEmail = document.getElementById('input-email').value;
                const newPhone = document.getElementById('input-phone').value;

                document.getElementById('top-display-name').innerText = newName;
                document.getElementById('top-display-email').innerText = newEmail;
                document.getElementById('top-display-phone').innerText = newPhone ? newPhone : 'No Phone';

                // Updating the name initials (Avatar) according to the new name
                const nameParts = newName.trim().split(' ');
                let initials = '';
                if(nameParts.length >= 2) {
                    initials = nameParts[0].charAt(0) + nameParts[1].charAt(0);
                } else {
                    initials = newName.substring(0, 2);
                }
                document.getElementById('avatar-display').innerText = initials.toUpperCase();

            } else {
                alertBox.className = "profile-alert alert-error";
                alertBox.innerText = data.message;
                alertBox.style.display = 'block';
            }
        })
        .catch(err => {
            console.error('Error:', err);
            alertBox.className = "profile-alert alert-error";
            alertBox.innerText = "An error occurred while updating the configuration logic.";
            alertBox.style.display = 'block';
        });
    });

    // Logout Function 
    function logoutUser() {
        fetch('auth_process.php?action=logout')
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {
                window.location.href = data.redirect;
            }
        });
    }
</script>
</body>
</html>