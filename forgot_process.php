<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once 'db.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

/* STEP 1: VERIFY EMAIL  */
if ($action === 'verify_email') {
    $email = $conn->real_escape_string(trim($_POST['email'] ?? ''));

    if ($email === '') {
        echo json_encode(["status" => "error", "message" => "Please enter your email address."]);
        exit;
    }

    // Check if email exists in the database
    $result = $conn->query("SELECT id FROM users WHERE email = '$email' LIMIT 1");

    if ($result && $result->num_rows > 0) {
        echo json_encode(["status" => "success", "message" => "Email verified successfully! Please set your new password."]);
    } else {
        echo json_encode(["status" => "error", "message" => "This email is not registered in our system."]);
    }
    exit;
}

/*  STEP 2: RESET PASSWORD  */
if ($action === 'reset_password') {
    $email           = $conn->real_escape_string(trim($_POST['verified_email'] ?? ''));
    $new_password    = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($email === '' || $new_password === '' || $confirm_password === '') {
        echo json_encode(["status" => "error", "message" => "All fields are required."]);
        exit;
    }

    if ($new_password !== $confirm_password) {
        echo json_encode(["status" => "error", "message" => "Passwords do not match!"]);
        exit;
    }


    $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);

    // password update
    $sql = "UPDATE users SET password = '$hashed_password' WHERE email = '$email'";

    if ($conn->query($sql)) {
        echo json_encode(["status" => "success", "message" => "Password updated successfully! You can log in now."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to update password. Internal error."]);
    }
    exit;
}

echo json_encode(["status" => "error", "message" => "Invalid action."]);
exit;