<?php
session_start();
// Redirect to the Dashboard directly if the user is already logged in

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin-dashboard.php");
        exit;
    } else {
        header("Location: dashboard.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .toggle-tab {
            cursor: pointer;
            padding: 10px 20px;
            display: inline-block;
            background: #eee;
            margin: 5px;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        .active-tab {
            background-color: #3b82f6 !important;
            color: white !important;
            font-weight: 600;
        }
        .error-alert-box {
            background-color: #ffeeef;
            color: #ef4444;
            border: 1px solid #fecaca;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
            text-align: left;
            display: none;
        }
    </style>
</head>
<body>

    <header>
        <div class="logo" onclick="location.href='index.php'">LoanPro</div>
        <nav>
            <ul>
                <li><a href="index.php">Home</a></li>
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
        <div class="form-window auth-small-window center-wrapper">
            <div class="auth-top-badge">LoanPro</div>
            
            <div class="form-header-box">
                <h2>Welcome Back</h2>
            </div>

            <div class="usertype-toggle-box" style="text-align: center; margin-bottom: 20px;">
                <div class="toggle-tab active-tab" id="tab-customer" onclick="setRole('customer')">Customer</div>
                <div class="toggle-tab" id="tab-admin" onclick="setRole('admin')">Admin</div>
            </div>

            <div id="error-msg" class="error-alert-box"></div>

            <form id="loginForm">
                <input type="hidden" name="role" id="userRole" value="customer">

                <div class="single-column-gap">
                    <div class="input-field-wrapper" style="text-align: left;">
                        <label>Full Name</label>
                        <input type="text" name="full_name" placeholder="Enter your full name" required>
                    </div>
                    <div class="input-field-wrapper" style="text-align: left;">
                        <label>Password</label>
                        <input type="password" name="password" class="focus-ring-input" placeholder="••••••••" required>
                    </div>
                </div>

                <div style="text-align: left; margin-top: 10px;">
                    <span class="forgot-password-link" onclick="location.href='forgot.php'">Forgot Password?</span>
                </div>

                <button type="submit" class="submit-btn">Sign In</button>
            </form>

            <div class="divider-line">OR CONTINUE WITH</div>

            <div class="social-btn-grid">
                <button class="social-btn"><i class="fa-brands fa-google"></i> GOOGLE</button>
                <button class="social-btn"><i class="fa-brands fa-facebook-f"></i> FACEBOOK</button>
            </div>

            <div class="bottom-redirect" style="margin-top: 30px;">Don't Have An Account? <span onclick="location.href='signup.php'">Create</span></div>
        </div>
    </div>

    <script>
       
        function setRole(role) {
            document.getElementById('userRole').value = role;

            const customerTab = document.getElementById('tab-customer');
            const adminTab = document.getElementById('tab-admin');

            if (role === 'customer') {
                customerTab.classList.add('active-tab');
                adminTab.classList.remove('active-tab');
            } else {
                adminTab.classList.add('active-tab');
                customerTab.classList.remove('active-tab');
            }
        }

        // AJAX Form Submission
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            const errorBox = document.getElementById('error-msg');
            
            errorBox.style.display = 'none';

            fetch('auth_process.php?action=login', {
                method: 'POST',
                body: formData
            })
            .then(res => {
                if (!res.ok) {
                    throw new Error("Network status: " + res.status);
                }
                return res.json();
            })
            .then(data => {
                if (data.status === 'success') {
                    window.location.href = data.redirect;
                } else {
                    errorBox.innerText = data.message;
                    errorBox.style.display = 'block';
                }
            })
            .catch(err => {
                console.error('Error:', err);
                errorBox.innerText = "Something went wrong! Please check your connection.";
                errorBox.style.display = 'block';
            });
        });
    </script>
</body>
</html>