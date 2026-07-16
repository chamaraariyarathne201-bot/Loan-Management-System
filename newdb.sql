CREATE DATABASE IF NOT EXISTS loan_management_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE loan_management_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    phone VARCHAR(30) NULL,
    address TEXT NULL,
    profile_pic VARCHAR(255) DEFAULT 'default.png',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wallets (
    wallet_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    balance DECIMAL(15, 4) NOT NULL DEFAULT 0.0000,
    currency VARCHAR(10) DEFAULT 'USD',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS loans (
    loan_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    loan_type VARCHAR(100) NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    term_months INT NOT NULL,
    interest_rate DECIMAL(5, 2) NOT NULL,
    employment_status VARCHAR(100) NULL,
    monthly_income DECIMAL(15, 2) NULL,
    existing_debt DECIMAL(15, 2) DEFAULT 0.00,
    purpose_of_loan TEXT NULL,
    priority_score INT DEFAULT 0,
    risk_level ENUM('Low', 'Medium', 'High') DEFAULT 'Medium',
    status ENUM('pending', 'approved', 'rejected', 'fully_paid') DEFAULT 'pending',
    applied_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_by INT NULL,
    review_date DATETIME NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS loan_documents (
    doc_id INT AUTO_INCREMENT PRIMARY KEY,
    loan_id INT NOT NULL,
    document_type VARCHAR(150) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (loan_id) REFERENCES loans(loan_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS repayments (
    repayment_id INT AUTO_INCREMENT PRIMARY KEY,
    loan_id INT NOT NULL,
    due_date DATE NOT NULL,
    amount_due DECIMAL(15, 2) NOT NULL,
    amount_paid DECIMAL(15, 2) DEFAULT 0.00,
    penalty_fee DECIMAL(15, 2) DEFAULT 0.00,
    status ENUM('unpaid', 'paid', 'overdue') DEFAULT 'unpaid',
    paid_date DATETIME NULL,
    FOREIGN KEY (loan_id) REFERENCES loans(loan_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wallet_transactions (
    transaction_id INT AUTO_INCREMENT PRIMARY KEY,
    wallet_id INT NOT NULL,
    type ENUM('topup', 'withdrawal', 'transfer_sent', 'transfer_received', 'loan_disbursement', 'emi_payment') NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    reference_id INT NULL,
    description VARCHAR(255) NULL,
    status ENUM('pending', 'completed', 'failed') DEFAULT 'completed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (wallet_id) REFERENCES wallets(wallet_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;



INSERT INTO wallets (user_id, balance, currency) 
VALUES (2, 50000.0000, 'LKR');




-- clear all data (Truncate/Delete tables)
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE wallets;
TRUNCATE TABLE users;
SET FOREIGN_KEY_CHECKS = 1;

--admin
INSERT INTO users (full_name, email, password, role, phone, address) 
VALUES (
    'Nimal Silva', 
    'nimal.admin@loanpro.com', 
    '$2y$10$mC3Bv8x7P8zF2k8S5JqOe.O.i7BEx3Nf46Z369i6Nf7E6G8Q9j7Wm', -- password is admin123 
    'admin', 
    '+94711234567', 
    'Kandy, Sri Lanka'
);

customer
INSERT INTO users (full_name, email, password, role, phone, address) 
VALUES (
    'Amara Perera', 
    'amara@gmail.com', 
    '$2y$10$7XJaGKT9GgE27/CvneS13uSZPxOoIMuiPp6bOxPSmqNndNN07q14W', -- password is customer123 
    'customer', 
    '+94777654321', 
    'Colombo, Sri Lanka'
);

-- 4.  Creating a wallet correctly for the new customer (Amara)
INSERT INTO wallets (user_id, balance, currency) 
SELECT id, 75000.0000, 'LKR' FROM users WHERE email = 'amara@gmail.com' LIMIT 1;

 ALTER TABLE loans ADD remarks TEXT NULL AFTER status;