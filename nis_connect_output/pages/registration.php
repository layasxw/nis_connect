<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <title>NIS Connect - Registration</title>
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
    <div class="registrationBlock">
        <form class="registrationForm" method="POST" action="./register_handler.php" onsubmit="return validatePassword()">
            <h2>Create Account</h2>
            <p>Join NIS Connect and find your team</p>

            <div class="formGroup">
                <label for="fullname">Full Name</label>
                <input type="text" id="fullname" name="fullname" placeholder="Enter your full name" required>
            </div>

            <div class="formGroup">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter your email" required>
            </div>

            <div class="formGroup">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Create a password" required>
            </div>

            <div class="formGroup">
                <label for="confirmPassword">Confirm Password</label>
                <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Confirm your password" required>
            </div>

            <div class="formGroup">
                <label for="role">I am a...</label>
                <select id="role" name="role" required>
                    <option value="">Select your role</option>
                    <option value="student">Student</option>
                    <option value="mentor">Mentor</option>
                    <option value="admin">Admin</option>
                </select>
            </div>

            <button type="submit">Sign Up</button>

            <div class="loginLink">
                Already have an account? <a href="./login.php">Log in</a>
            </div>
        </form>
    </div>
</body>
<script>
function validatePassword() {
    const password = document.getElementById('password').value;
    const confirm = document.getElementById('confirmPassword').value;

    if (password.length < 8) { alert('Password must be at least 8 characters long.'); return false; }
    if (!/[A-Z]/.test(password)) { alert('Password must contain at least one uppercase letter.'); return false; }
    if (!/[a-z]/.test(password)) { alert('Password must contain at least one lowercase letter.'); return false; }
    if (!/[0-9]/.test(password)) { alert('Password must contain at least one number.'); return false; }
    if (!/[\W_]/.test(password)) { alert('Password must contain at least one special character.'); return false; }
    if (password !== confirm) { alert('Passwords do not match.'); return false; }
    return true;
}
</script>
</html>
