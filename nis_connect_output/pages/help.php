<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <title>NIS Connect - Help</title>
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
            <a href="help.php" class="active">HELP</a>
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
    <div class="container" style="padding:40px 20px;">
        <h1>Need a hand?</h1>
        <p>Welcome to the help page! Here you'll find quick tips on how to make the most of NIS Connect. Whether you're looking to join a project, start your own, or find a mentor, these pointers will guide you in the right direction.</p>

        <div class="row" style="margin-top:30px; gap:20px;">
            <div class="col-md-6">
                <h3>Browse Projects</h3>
                <p>Use the <strong>Projects</strong> page to search for teams and initiatives that match your skillset. Filter by category, skill, or keyword, and sort results to find the perfect fit.</p>
            </div>
            <div class="col-md-6">
                <h3>Sign Up / Log In</h3>
                <p>To interact with projects or mentors you need an account. Click the <strong>Sign Up</strong> button in the header to create one, or log in if you already have an account. Once logged in, you can join discussions and publish your own listings.</p>
            </div>
        </div>

        <div class="row" style="margin-top:30px; gap:20px;">
            <div class="col-md-6">
                <h3>Publish Your Project</h3>
                <p>Have an idea and need collaborators? Head to the <strong>Publish Project</strong> form (accessible from the homepage or projects page) and fill in the details. Make sure to list required skills so interested members can find you.</p>
            </div>
            <div class="col-md-6">
                <h3>Find Mentors & Teammates</h3>
                <p>The <strong>Mentors</strong> page helps you connect with experienced professionals. Use filters to narrow by expertise or availability. You can also search for students looking to join projects.</p>
            </div>
        </div>

        <p style="margin-top:40px;">Still stuck? Reach out via the contact form or post a question in the community forum — we'd love to help you succeed!</p>
    </div>
</body>
</html>
