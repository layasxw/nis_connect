<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'includes/head.php'; ?>
    <title>NIS Connect</title>
    <link rel="stylesheet" href="styles.css">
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
            <a href="./index.php" class="active">HOME</a>
            <a href="./pages/projects.php">PROJECTS</a>
            <a href="./pages/mentors.php">MENTORS</a>
            <a href="./pages/help.php">HELP</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="pages/profile.php">PROFILE</a>
                <a href="pages/logout.php">LOG OUT</a>
            <?php else: ?>
                <button onclick="location.href='./pages/registration.php'">Sign Up</button>
            <?php endif; ?>
        </nav>
    </div>
</header>
<body>
    <div class="block1">
        <div>
            <h6 class="grayText">NIS CONNECT</h6>
            <h1 class="heading1">Assemble your own team</h1>
            <p>Have your own projects, but need a mentor to help you with it? Can't find a student who can code? Or maybe you want to find a project to join? We can help you with that!</p>
            <button onclick="location.href='./pages/login.php'">Log in</button>
        </div>
        <img src="./images/groupImg.png" alt="groupImg">
    </div>

    <div class="block2">
        <h6 class="grayText">WHAT DO WE DO</h6>
        <h5 class="heading2">Our Service</h5>
        <div class="serviceContainer">
            <div class="serviceCard">
                <h4 class="heading3">Find a team to join</h4>
                <p>Join an existing team, project.</p>
                <button onclick="location.href='./pages/projects.php'">Find project</button>
            </div>
            <div class="serviceCard">
                <h4 class="heading3">Find a teammate</h4>
                <p>Publish your projects for others to join.</p>
                <button onclick="location.href='./pages/projectForm.html'">Publish project</button>
            </div>
            <div class="serviceCard">
                <h4 class="heading3">Find a mentor</h4>
                <p>Find a mentor that will monitor your work and help.</p>
                <button onclick="location.href='./pages/mentors.php'">Search mentor</button>
            </div>
        </div>
    </div>
</body>
<script>
    console.log("1000");
</script>
</html>
