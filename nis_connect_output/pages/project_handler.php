<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "nis_connect");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = trim($_POST['projectName'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $skills = $_POST['skills'] ?? [];
    $user_id = $_SESSION['user_id'];

    // Validate all required fields
    if (empty($title) || empty($desc) || empty($category) || empty($skills)) {
        die("Fill all required fields");
    }

    // Insert project
    $stmt = $conn->prepare("INSERT INTO projects (title, description, field_of_activity, user_id) VALUES (?, ?, ?, ?)");
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("sssi", $title, $desc, $category, $user_id);

    if (!$stmt->execute()) {
        die("Project insert failed: " . $conn->error);
    }
    
    $project_id = $conn->insert_id;
    $stmt->close();

    // Insert skills
    $skillStmt = $conn->prepare("INSERT INTO project_skills (project_id, skill_id) VALUES (?, ?)");
    if (!$skillStmt) {
        die("Prepare failed: " . $conn->error);
    }

    foreach ($skills as $skill_id) {
        $skill_id = (int)$skill_id;
        $skillStmt->bind_param("ii", $project_id, $skill_id);

        if (!$skillStmt->execute()) {
            die("Skill insert failed: " . $conn->error);
        }
    }
    
    $skillStmt->close();
    $conn->close();

    header("Location: projects.php?success=1");
    exit();

} else {
    header("Location: projectForm.html");
    exit();
}
?>