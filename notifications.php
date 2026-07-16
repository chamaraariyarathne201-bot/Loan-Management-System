<?php

require_once 'db.php'; 


$current_user_id = 1; 


$unread_query = "SELECT COUNT(*) as unread_total FROM notifications WHERE user_id = $current_user_id AND is_read = 0";
$unread_result = $conn->query($unread_query);
$unread_count = $unread_result->fetch_assoc()['unread_total'] ?? 0;


$noti_sql = "SELECT * FROM notifications WHERE user_id = $current_user_id ORDER BY created_at DESC";
$noti_data = $conn->query($noti_sql);


function get_time_ago($timestamp) {
    $time_difference = time() - strtotime($timestamp);
    
    $minutes = round($time_difference / 60);
    $hours   = round($time_difference / 3600);
    $days    = round($time_difference / 86400);
    $weeks   = round($time_difference / 604800);
    $months  = round($time_difference / 2629440);
    
    if($time_difference <= 60) return "Just now";
    else if($minutes <= 60) return $minutes."m ago";
    else if($hours <= 24) return $hours."h ago";
    else if($days <= 7) return ($days == 1) ? "Yesterday" : $days."d ago";
    else if($weeks <= 4.3) return $weeks."w ago";
    else return $months."mon ago";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - Notifications</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="ln-pr-dashboard-root">

    <header class="navbar px-4 position-fixed top-0 start-0 end-0" style="background-color: #032b88; height: 75px; z-index: 100;">
        <div class="logo text-white fw-bold fs-4">LoanPro</div>
        <div class="nav-title text-center text-white">
            <h2 class="fs-6 m-0 fw-semibold">Notifications</h2>
            <p class="m-0" style="font-size: 11px; opacity: 0.8;">Alerts & Messages</p>
        </div>
        <div class="search-container d-none d-md-block position-relative" style="width: 280px;">
            <input type="text" class="form-control bg-white bg-opacity-15 border-0 text-white" placeholder="Search..." style="padding-right: 35px;">
            <i class="fa-solid fa-magnifying-glass text-white position-absolute end-0 top-50 translate-middle-y me-3" style="opacity: 0.7;"></i>
        </div>
    </header>

    <div class="wrapper" style="display: flex; margin-top: 75px; min-height: calc(100vh - 75px);">
        
        <aside class="sidebar d-none d-lg-block" style="width: 260px; background-color: #eef4fc; flex-shrink: 0;">
            <ul class="list-unstyled pt-4 m-0">
                <li><a href="dashboard.html" class="ln-pr-sidebar-link">Dashboard</a></li>
                <li><a href="my-loans.html" class="ln-pr-sidebar-link">My Loans</a></li>
                <li><a href="apply-loan.html" class="ln-pr-sidebar-link">Apply For Loan</a></li>
                <li><a href="repayment-schedule.php" class="ln-pr-sidebar-link">Repayment Schedule</a></li>
                <li><a href="payment-history.php" class="ln-pr-sidebar-link">Payment History</a></li>
                <li><a href="notifications.php" class="ln-pr-sidebar-link active-item">Notifications</a></li>
                <li><a href="wallet.php" class="ln-pr-sidebar-link">Wallet</a></li>
                <li><a href="profile.php" class="ln-pr-sidebar-link">Profile</a></li>
                <li><a href="#" class="ln-pr-sidebar-link">Help & Support</a></li>
            </ul>
        </aside>

        <main class="ln-pr-right-content-panel">
            
            <div class="ln-pr-noti-head-section">
                <h1>Notifications</h1>
                <p><?php echo $unread_count; ?> Unread notifications</p>
            </div>

            <div class="ln-pr-noti-grid-container">
                
                <div class="ln-pr-noti-stack">
                    
                    <?php 
                    if ($noti_data && $noti_data->num_rows > 0) {
                        while($row = $noti_data->fetch_assoc()) {
                            
                            $is_unread = ($row['is_read'] == 0);
                            $card_class = $is_unread ? 'ln-pr-noti-node-card unread-node' : 'ln-pr-noti-node-card';
                            
                            $title_style = !$is_unread ? 'style="color: #475569;"' : '';
                            $desc_style = !$is_unread ? 'style="color: #64748b;"' : '';
                            $time_text = get_time_ago($row['created_at']);
                            ?>
                            
                            <div class="<?php echo $card_class; ?>">
                                <div class="ln-pr-noti-card-row">
                                    <h3 <?php echo $title_style; ?>><?php echo htmlspecialchars($row['title']); ?></h3>
                                    <span class="node-timestamp"><?php echo $time_text; ?></span>
                                </div>
                                <p class="node-desc-text" <?php echo $desc_style; ?>>
                                    <?php echo htmlspecialchars($row['message']); ?>
                                </p>
                                
                                <?php if ($is_unread): ?>
                                    <button class="ln-pr-badge-new-action">New</button>
                                <?php endif; ?>
                            </div>

                            <?php
                        }
                    } else {
                        echo "<div class='text-center text-muted py-4'>No notifications found.</div>";
                    }
                    ?>

                </div>

                <div class="ln-pr-noti-sidebar-panel">
                    <div class="panel-center-title">Notification Preferences</div>
                    
                    <div class="ln-pr-pref-flex-row">
                        <span>Email Alerts</span>
                        <label class="ln-pr-ios-switch-holder">
                            <input type="checkbox" checked>
                            <span class="ln-pr-switch-slider-track"></span>
                        </label>
                    </div>

                    <div class="ln-pr-pref-flex-row">
                        <span>SMS Alerts</span>
                        <label class="ln-pr-ios-switch-holder">
                            <input type="checkbox" checked>
                            <span class="ln-pr-switch-slider-track"></span>
                        </label>
                    </div>

                    <div class="ln-pr-pref-flex-row">
                        <span>EMI Reminder</span>
                        <label class="ln-pr-ios-switch-holder">
                            <input type="checkbox" checked>
                            <span class="ln-pr-switch-slider-track"></span>
                        </label>
                    </div>

                    <div class="ln-pr-pref-flex-row">
                        <span>Loan Updates</span>
                        <label class="ln-pr-ios-switch-holder">
                            <input type="checkbox" checked>
                            <span class="ln-pr-switch-slider-track"></span>
                        </label>
                    </div>

                    <div class="ln-pr-pref-flex-row">
                        <span>Security Alerts</span>
                        <label class="ln-pr-ios-switch-holder">
                            <input type="checkbox" checked>
                            <span class="ln-pr-switch-slider-track"></span>
                        </label>
                    </div>

                    <div class="ln-pr-pref-flex-row">
                        <span>Marketing</span>
                        <label class="ln-pr-ios-switch-holder">
                            <input type="checkbox" checked>
                            <span class="ln-pr-switch-slider-track"></span>
                        </label>
                    </div>
                </div>

            </div>

        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bundle.min.js"></script>
</body>
</html>