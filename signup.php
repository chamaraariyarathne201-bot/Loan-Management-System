<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanPro - Create Your Account</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2=family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header>
        <div class="logo" onclick="location.href='landing.html'">LoanPro</div>
        <nav>
            <ul>
                <li><a href="landing.html">Home</a></li>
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
        <div class="form-window signup-split-layout">
            <div class="signup-form-side">
                <div class="form-header-box">
                    <h2>Create Your Account</h2>
                    <p>Start Your loan Journey Today - Free & Secure</p>
                </div>

                <div class="step-progress-container">
                    <div class="step-node step-current" id="step1">
                        1
                        <span class="step-label">Personal Info</span>
                    </div>
                    <div class="step-node" id="step2">
                        2
                        <span class="step-label">Contact</span>
                    </div>
                    <div class="step-node" id="step3">
                        3
                        <span class="step-label">Security</span>
                    </div>
                </div>

                <form id="signupForm">
                    <input type="hidden" name="role" value="customer">

                    <div class="input-group-grid">
                        <div class="input-field-wrapper">
                            <label>Full Name</label>
                            <input type="text" id="fullName" name="full_name" placeholder="Enter your Full Name" required>
                        </div>
                        <div class="input-field-wrapper">
                            <label>National ID/Passport</label>
                            <input type="text" id="nic" name="nic" placeholder="Enter your ID No" required>
                        </div>
                    </div>

                    <div class="input-group-grid">
                        <div class="input-field-wrapper">
                            <label>E-mail Address</label>
                            <input type="email" id="email" name="email" placeholder="Enter your Email Address" required>
                        </div>
                        <div class="input-field-wrapper">
                            <label>Phone Number</label>
                            <input type="text" id="phone" name="phone" placeholder="Enter your Phone no" required>
                        </div>
                    </div>

                    <div class="input-group-grid">
                        <div class="input-field-wrapper">
                            <label>Password</label>
                            <input type="password" id="password" name="password" placeholder="••••••••••••" required>
                        </div>
                        <div class="input-field-wrapper">
                            <label>Confirm Password</label>
                            <input type="password" id="confirmPassword" placeholder="••••••••••••" required>
                        </div>
                    </div>

                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="terms" required>
                        <label for="terms">I agree to the term of service and privacy policy</label>
                    </div>

                    <button type="submit" class="submit-btn">Create Account &nbsp; <i class="fa-solid fa-arrow-right"></i></button>
                </form>

                <div class="bottom-redirect">Already have an account? <span onclick="location.href='login.php'">Login</span></div>
            </div>

            <div class="signup-info-side">
                <h3 class="info-side-title">Why LoanPro?</h3>
                <ul class="benefit-list">
                    <li class="benefit-item"><div class="benefit-dot"></div> Instant Loan Approval In 24 Hours</li>
                    <li class="benefit-item"><div class="benefit-dot"></div> Competitive interest rates from 8% p.a.</li>
                    <li class="benefit-item"><div class="benefit-dot"></div> 100% Online - No Branch Visits Needed</li>
                    <li class="benefit-item"><div class="benefit-dot"></div> Flexible Repayment From 6-60 Months</li>
                    <li class="benefit-item"><div class="benefit-dot"></div> Real - Time Tracking On Any Device</li>
                    <li class="benefit-item"><div class="benefit-dot"></div> Dedicated Customer Support 24/7</li>
                </ul>
            </div>
        </div>
    </div>

    <script>
        const signupForm = document.getElementById('signupForm');
        const fields = {
            step1: ['fullName', 'nic'],
            step2: ['email', 'phone'],
            step3: ['password', 'confirmPassword']
        };

        function updateSteps() {
            const step1Done = fields.step1.every(id => document.getElementById(id).value.trim() !== '');
            const step2Done = fields.step2.every(id => document.getElementById(id).value.trim() !== '');
            const step3Done = fields.step3.every(id => document.getElementById(id).value.trim() !== '');

            const n1 = document.getElementById('step1');
            const n2 = document.getElementById('step2');
            const n3 = document.getElementById('step3');

            if (step1Done) {
                n1.className = 'step-node step-done';
                n1.innerHTML = '<i class="fa-solid fa-check"></i><span class="step-label" style="color:#22c55e">Personal Info</span>';
                n2.className = 'step-node step-current';
            } else {
                n1.className = 'step-node step-current';
                n1.innerHTML = '1<span class="step-label">Personal Info</span>';
                n2.className = 'step-node';
            }

            if (step1Done && step2Done) {
                n2.className = 'step-node step-done';
                n2.innerHTML = '<i class="fa-solid fa-check"></i><span class="step-label" style="color:#22c55e">Contact</span>';
                n3.className = 'step-node step-current';
            } else if (step1Done && !step2Done) {
                n2.className = 'step-node step-current';
                n2.innerHTML = '2<span class="step-label">Contact</span>';
                n3.className = 'step-node';
            } else {
                n2.innerHTML = '2<span class="step-label">Contact</span>';
            }

            if (step1Done && step2Done && step3Done) {
                n3.className = 'step-node step-done';
                n3.innerHTML = '<i class="fa-solid fa-check"></i><span class="step-label" style="color:#22c55e">Security</span>';
            } else if (step1Done && step2Done && !step3Done) {
                n3.className = 'step-node step-current';
                n3.innerHTML = '3<span class="step-label">Security</span>';
            } else {
                n3.innerHTML = '3<span class="step-label">Security</span>';
            }
        }

        document.querySelectorAll('#signupForm input').forEach(input => {
            input.addEventListener('input', updateSteps);
        });

        
        signupForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const pass = document.getElementById('password').value;
            const confirmPass = document.getElementById('confirmPassword').value;

      
            if (pass !== confirmPass) {
                alert("Passwords do not match !");
                return;
            }

            let formData = new FormData(this);

            fetch('auth_process.php?action=register', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    alert(data.message);
                    window.location.href = 'login.php'; 
                } else {
                    alert(data.message);
                }
            })
            .catch(err => console.error('Error:', err));
        });
    </script>
</body>
</html>