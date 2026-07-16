<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - Forgot Password</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <div class="logo" onclick="location.href='index.php'" style="cursor:pointer;">LoanPro</div>
    <nav>
        <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="#">About</a></li>
            <li><a href="#">Product</a></li>
            <li><a href="#">Contact</a></li>
        </ul>
    </nav>
    <div class="nav-buttons">
        <button class="btn-login" onclick="location.href='login.php'">Login</button>
    </div>
</header>

<div class="page-container">
    <div class="form-window auth-small-window center-wrapper">
        <div class="auth-top-badge">Reset Access</div>

        <div class="form-header-box">
            <h2>Forgot Password?</h2>
            <p style="font-size: 13px; color: #64748b; margin-top: 5px;">Enter your registered email to reset password.</p>
        </div>

        <form id="checkEmailForm">
            <div class="input-field-wrapper" style="text-align: left; margin-bottom: 20px;">
                <label>Email Address</label>
                <input type="email" id="userEmail" name="email" placeholder="amara@gmail.com" required>
            </div>
            <button type="submit" class="submit-btn">Verify Email</button>
        </form>

        <form id="resetPasswordForm" style="display: none; margin-top: 20px;">
            <input type="hidden" id="verifiedEmail" name="verified_email">
            
            <div class="single-column-gap" style="text-align: left;">
                <div class="input-field-wrapper" style="margin-bottom: 15px;">
                    <label>New Password</label>
                    <input type="password" name="new_password" placeholder="••••••••" required>
                </div>
                <div class="input-field-wrapper" style="margin-bottom: 20px;">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" placeholder="••••••••" required>
                </div>
            </div>
            <button type="submit" class="submit-btn" style="background-color: #16a34a;">Update Password</button>
        </form>

        <div class="bottom-redirect" style="margin-top: 30px;">
            Remembered password? <span onclick="location.href='login.php'">Sign In</span>
        </div>
    </div>
</div>

<script>
    // 1. Email Verify 
    document.getElementById('checkEmailForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const email = document.getElementById('userEmail').value;

        fetch('forgot_process.php?action=verify_email', {
            method: 'POST',
            headers: { 'Content-Type: 'application/x-www-form-urlencoded' },
            body: 'email=' + encodeURIComponent(email)
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                alert(data.message);
                document.getElementById('verifiedEmail').value = email;
                document.getElementById('checkEmailForm').style.display = 'none'; // hide email form
                document.getElementById('resetPasswordForm').style.display = 'block'; // show password form
            } else {
                alert(data.message);
            }
        })
        .catch(err => alert("Error verifying email."));
    });

    // 2. new password update 
    document.getElementById('resetPasswordForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        fetch('forgot_process.php?action=reset_password', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                alert(data.message);
                window.location.href = 'login.php'; // if success go to logging page 
            } else {
                alert(data.message);
            }
        })
        .catch(err => alert("Error updating password."));
    });
</script>
</body>
</html>