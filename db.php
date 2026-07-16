<?php
$host = 'localhost';
$user = 'root';
$pass = ''; // XAMPP default
$dbname = 'loan_management_db';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>