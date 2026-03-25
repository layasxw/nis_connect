<?php
session_start();

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "nis_connect";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (empty($_POST['email']) || empty($_POST['password'])) {
        $error = "Email and password are required";
    } else {
        $email = trim($_POST['email']);
        $pass = $_POST['password'];

        $sql = "SELECT user_id, full_name, email, password, role, registration_date AS created_at 
                FROM users 
                WHERE email = ?";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }

        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();

            if (password_verify($pass, $row['password'])) {
                $_SESSION['user_id'] = $row['user_id'];
                $_SESSION['email'] = $row['email'];
                $_SESSION['full_name'] = $row['full_name'];
                $_SESSION['role'] = $row['role'];
                $_SESSION['created_at'] = $row['created_at'];
                header("Location: profile.php");
                exit();
            } else {
                $error = "Invalid email or password";
            }
        } else {
            $error = "Invalid email or password";
        }

        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <title>NIS Connect - Login</title>
    <link rel="stylesheet" href="../styles.css">
</head>
<header>
    <span>NIS Connect</span>
    <div>
        <button class="nav-toggle" onclick="document.querySelector('nav').classList.toggle('open')" aria-label="Toggle menu">
            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
            </svg>
        </button>
        <nav>
            <a href="../index.php">HOME</a>
            <a href="projects.php">PROJECTS</a>
            <a href="mentors.php">MENTORS</a>
            <a href="help.php">HELP</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="profile.php">PROFILE</a>
                <a href="logout.php">LOG OUT</a>
            <?php else: ?>
                <button onclick="location.href='registration.php'">Sign Up</button>
            <?php endif; ?>
        </nav>
    </div>
</header>
<body>
    <div class="loginBlock">
        <form class="loginForm" method="post" action="">
            <h2>Welcome Back</h2>
            <p>Log in to your NIS Connect account</p>

            <?php if ($error): ?>
                <p style="color: red; margin-bottom: 12px;"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>

            <div class="formGroup">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter your email" required>
            </div>

            <div class="formGroup">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>

            <div class="rememberForgot">
                <div class="checkboxGroup">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">Remember me</label>
                </div>
            </div>

            <button type="submit">Log In</button>

            <div class="signupLink">
                Don't have an account? <a href="./registration.php">Sign up</a>
            </div>
        </form>
    </div>
</body>
</html>
