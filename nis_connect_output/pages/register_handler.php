<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "nis_connect");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Ensure the request method is POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: registration.php");
    exit();
}

// Get and sanitize input
$fullname = trim($_POST['fullname'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');
$confirmPassword = trim($_POST['confirmPassword'] ?? '');
$role = trim($_POST['role'] ?? '');


// Hash password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Check if email already exists
$checkStmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
$checkStmt->bind_param("s", $email);
$checkStmt->execute();
$checkStmt->store_result();

if ($checkStmt->num_rows > 0) {
    die("User with this email already exists.");
}
$checkStmt->close();


// Insert user
$stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $fullname, $email, $hashedPassword, $role);

if ($stmt->execute()) {
    header("Location: login.php?registered=1");
    exit();
} else {
    die("Error: " . $conn->error);
}

$stmt->close();
$conn->close();
?>
