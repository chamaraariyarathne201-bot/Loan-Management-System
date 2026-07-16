<?php
// auth_process.php
session_start();
require_once 'db.php'; 

header('Content-Type: application/json');

if (isset($_GET['action']) && $_GET['action'] === 'login') {
    
    // Get data submitted from the form
    $full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $password  = isset($_POST['password']) ? trim($_POST['password']) : '';
    $role      = isset($_POST['role']) ? trim($_POST['role']) : 'customer';

    //  Check whether the fields are empty
    if (empty($full_name) || empty($password)) {
        echo json_encode(['status' => 'error', 'message' => 'Please fill in all fields.']);
        exit;
    }

    
    $sql = "SELECT * FROM users WHERE (full_name = ? OR email = ?) AND role = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("sss", $full_name, $full_name, $role);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            
            if ($password === $user['password']) {
                
                
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role']      = $user['role'];

                
                $redirect_url = ($user['role'] === 'admin') ? 'admin-dashboard.php' : 'dashboard.php';

                echo json_encode([
                    'status' => 'success',
                    'redirect' => $redirect_url
                ]);
                exit;

            } else {
                echo json_encode(['status' => 'error', 'message' => 'Incorrect password. Please try again.']);
                exit;
            }

        } else {
            echo json_encode([
                'status' => 'error', 
                'message' => 'No ' . ucfirst($role) . ' account found with that name.'
            ]);
            exit;
        }

    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database query error.']);
        exit;
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid action request.']);
    exit;
}