<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION['role'] !== 'mentor') {
    header("Location: mentors.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: mentors.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "nis_connect");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$user_id        = (int)$_SESSION['user_id'];
$field          = trim($_POST['field_of_activity'] ?? '');
$years          = (int)($_POST['experience_years'] ?? 0);
$available_time = trim($_POST['available_time'] ?? '');
$contact_email  = trim($_POST['contact_email'] ?? '');

if (empty($field) || empty($available_time) || empty($contact_email)) {
    header("Location: mentors.php?error=missing_fields");
    exit();
}

// Check if this user already has a mentor profile
$check = $conn->prepare("SELECT mentor_id FROM mentors WHERE user_id = ?");
$check->bind_param("i", $user_id);
$check->execute();
$existing = $check->get_result()->fetch_assoc();
$check->close();

if ($existing) {
    // Update
    $stmt = $conn->prepare("
        UPDATE mentors
        SET field_of_activity = ?, experience_years = ?, available_time = ?, contact_email = ?, verification_status = 'approved'
        WHERE user_id = ?
    ");
    $stmt->bind_param("sissi", $field, $years, $available_time, $contact_email, $user_id);
} else {
    // Insert — auto-approve so mentor shows up immediately
    $stmt = $conn->prepare("
        INSERT INTO mentors (user_id, field_of_activity, experience_years, available_time, contact_email, verification_status)
        VALUES (?, ?, ?, ?, ?, 'approved')
    ");
    $stmt->bind_param("isiss", $user_id, $field, $years, $available_time, $contact_email);
}

if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

if ($stmt->execute()) {
    header("Location: mentors.php?saved=1");
} else {
    header("Location: mentors.php?error=save_failed");
}

$stmt->close();
$conn->close();
exit();
?>
