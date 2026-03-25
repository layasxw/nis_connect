<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = (int)$_SESSION['user_id'];
$conn = new mysqli("localhost", "root", "", "nis_connect");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$projects = [];
$projSql = "
SELECT 
    p.project_id, p.title, p.description, p.field_of_activity,
    GROUP_CONCAT(s.skill_name SEPARATOR ', ') AS skills
FROM projects p
LEFT JOIN project_skills ps ON p.project_id = ps.project_id
LEFT JOIN skills s ON ps.skill_id = s.skill_id
WHERE p.user_id = ?
GROUP BY p.project_id
ORDER BY p.project_id DESC
";
if ($stmt = $conn->prepare($projSql)) {
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) $projects[] = $row;
    $stmt->close();
}

$applications = [];
$hasApplications = $conn->query("SHOW TABLES LIKE 'project_applications'")->num_rows > 0;
if ($hasApplications) {
    $appSql = "
    SELECT a.application_id, a.project_id, a.status, a.created_at, p.title AS project_title
    FROM project_applications a
    LEFT JOIN projects p ON a.project_id = p.project_id
    WHERE a.user_id = ?
    ORDER BY a.created_at DESC
    ";
    if ($stmt = $conn->prepare($appSql)) {
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) $applications[] = $row;
        $stmt->close();
    }
}

$mentors = [];
$mentorTable = null;
if ($conn->query("SHOW TABLES LIKE 'mentor_contacts'")->num_rows > 0) $mentorTable = 'mentor_contacts';
elseif ($conn->query("SHOW TABLES LIKE 'mentor_requests'")->num_rows > 0) $mentorTable = 'mentor_requests';
if ($mentorTable) {
    $mentSql = "
    SELECT m.id, m.mentor_id, m.message, m.status, m.created_at, u.full_name AS mentor_name
    FROM {$mentorTable} m
    LEFT JOIN users u ON m.mentor_id = u.user_id
    WHERE m.user_id = ?
    ORDER BY m.created_at DESC
    ";
    if ($stmt = $conn->prepare($mentSql)) {
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) $mentors[] = $row;
        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <title>NIS Connect - Profile</title>
    <link rel="stylesheet" href="../styles.css">
</head>
<body>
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
                <a href="profile.php" class="active">PROFILE</a>
            </nav>
            <button onclick="location.href='logout.php'">Log out</button>
        </div>
    </header>

    <main class="profile-container">
        <div class="profile-card">
            <div class="avatar"><?php echo strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)); ?></div>
            <div class="profile-info">
                <h1>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h1>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['email']); ?></p>
                <div class="meta">
                    <div><strong>Member since:</strong> <?php echo isset($_SESSION['created_at']) ? htmlspecialchars($_SESSION['created_at']) : '—'; ?></div>
                    <div><strong>Role:</strong> <?php echo isset($_SESSION['role']) ? htmlspecialchars($_SESSION['role']) : 'Member'; ?></div>
                </div>
                <div class="profile-actions">
                    <a class="btn-logout" href="logout.php">Log Out</a>
                </div>
            </div>
        </div>

        <div class="section">
            <h2>My Projects</h2>
            <?php if (!empty($projects)): ?>
                <div class="cards">
                    <?php foreach ($projects as $p): ?>
                        <div class="card">
                            <h3><?php echo htmlspecialchars($p['title']); ?></h3>
                            <div class="muted"><?php echo htmlspecialchars($p['field_of_activity'] ?? 'General'); ?></div>
                            <p><?php echo htmlspecialchars(mb_strimwidth($p['description'], 0, 140, '...')); ?></p>
                            <?php if (!empty($p['skills'])): ?>
                                <div class="muted">Skills: <?php echo htmlspecialchars($p['skills']); ?></div>
                            <?php endif; ?>
                            <div style="margin-top:8px;">
                                <a href="projects.php?project_id=<?php echo (int)$p['project_id']; ?>">View</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="muted">You haven't published any projects yet.</p>
            <?php endif; ?>
        </div>

        <div class="section">
            <h2>My Applications</h2>
            <?php if ($hasApplications): ?>
                <?php if (!empty($applications)): ?>
                    <div class="cards">
                        <?php foreach ($applications as $a): ?>
                            <div class="card">
                                <h3><?php echo htmlspecialchars($a['project_title'] ?? 'Project #' . (int)$a['project_id']); ?></h3>
                                <div class="muted">Status: <?php echo htmlspecialchars($a['status'] ?? 'pending'); ?></div>
                                <div class="muted">Applied: <?php echo htmlspecialchars($a['created_at'] ?? '—'); ?></div>
                                <div style="margin-top:8px;">
                                    <a href="projects.php?project_id=<?php echo (int)$a['project_id']; ?>">View project</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="muted">No applications found.</p>
                <?php endif; ?>
            <?php else: ?>
                <p class="muted">Applications feature is not available (no database table).</p>
            <?php endif; ?>
        </div>

        <div class="section">
            <h2>Mentors Contacted</h2>
            <?php if ($mentorTable): ?>
                <?php if (!empty($mentors)): ?>
                    <div class="cards">
                        <?php foreach ($mentors as $m): ?>
                            <div class="card">
                                <h3><?php echo htmlspecialchars($m['mentor_name'] ?? 'Mentor #' . (int)$m['mentor_id']); ?></h3>
                                <div class="muted">Status: <?php echo htmlspecialchars($m['status'] ?? '—'); ?></div>
                                <p><?php echo htmlspecialchars(mb_strimwidth($m['message'] ?? '', 0, 120, '...')); ?></p>
                                <div class="muted">Contacted: <?php echo htmlspecialchars($m['created_at'] ?? '—'); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="muted">You haven't contacted any mentors yet.</p>
                <?php endif; ?>
            <?php else: ?>
                <p class="muted">Mentor contact feature is not available (no database table).</p>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
