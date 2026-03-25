<?php
session_start();

$conn = new mysqli("localhost", "root", "", "nis_connect");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$isMentor   = isset($_SESSION['role']) && $_SESSION['role'] === 'mentor';
$isLoggedIn = isset($_SESSION['user_id']);
$userId     = $isLoggedIn ? (int)$_SESSION['user_id'] : 0;

// Load current mentor's own profile
$myProfile = null;
if ($isMentor) {
    $stmt = $conn->prepare("SELECT * FROM mentors WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $myProfile = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Filters
$search    = trim($_GET['search']    ?? '');
$expertise = trim($_GET['expertise'] ?? '');
$sortBy    = trim($_GET['sort']      ?? 'newest');

$where  = "m.verification_status = 'approved'";
$params = [];
$types  = "";

if (!empty($search)) {
    $where  .= " AND (u.full_name LIKE ? OR m.field_of_activity LIKE ?)";
    $term    = "%" . $search . "%";
    $params  = [$term, $term];
    $types  .= "ss";
}

if (!empty($expertise)) {
    $where  .= " AND m.field_of_activity = ?";
    $params[] = $expertise;
    $types   .= "s";
}

$order = match($sortBy) {
    'oldest'      => "m.mentor_id ASC",
    'experience'  => "m.experience_years DESC",
    default       => "m.mentor_id DESC",
};

$sql = "
    SELECT m.mentor_id, m.field_of_activity, m.experience_years,
           m.available_time, m.contact_email, m.verification_status,
           u.full_name
    FROM mentors m
    JOIN users u ON m.user_id = u.user_id
    WHERE $where
    ORDER BY $order
";

$stmt    = $conn->prepare($sql);
$mentors = [];

if ($stmt) {
    if (!empty($params)) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) $mentors[] = $row;
    $stmt->close();
}

$conn->close();

$saved   = isset($_GET['saved']);
$errCode = $_GET['error'] ?? '';
$errMsg  = match($errCode) {
    'missing_fields' => 'Please fill in all required fields.',
    'save_failed'    => 'Something went wrong saving your profile. Please try again.',
    default          => '',
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <title>NIS Connect - Mentors</title>
    <link rel="stylesheet" href="../styles.css">
</head>

<header>
    <span>NIS Connect</span>
    <div>
        <button class="nav-toggle" onclick="document.querySelector('nav').classList.toggle('open')" aria-label="Toggle menu">
            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <line x1="3" y1="6" x2="21" y2="6"/>
                <line x1="3" y1="12" x2="21" y2="12"/>
                <line x1="3" y1="18" x2="21" y2="18"/>
            </svg>
        </button>
        <nav>
            <a href="../index.php">HOME</a>
            <a href="projects.php">PROJECTS</a>
            <a href="mentors.php" class="active">MENTORS</a>
            <a href="help.php">HELP</a>
            <?php if ($isLoggedIn): ?>
                <a href="profile.php">PROFILE</a>
                <a href="logout.php">LOG OUT</a>
            <?php else: ?>
                <button onclick="location.href='registration.php'">Sign Up</button>
            <?php endif; ?>
        </nav>
    </div>
</header>

<body>
<div class="mentorsBlock">

    <!-- ============================================================
         MENTOR PROFILE FORM — only shown to users with role = mentor
         ============================================================ -->
    <?php if ($isMentor): ?>
    <div class="mentorFormSection">

        <div class="mentorFormHeader" onclick="toggleMentorForm()">
            <div>
                <h2><?php echo $myProfile ? 'Your Mentor Profile' : 'Set Up Your Mentor Profile'; ?></h2>
                <p class="mentorFormSubtitle">
                    <?php if ($myProfile): ?>
                            Your profile is <strong>live</strong> and visible to students. Click to edit.
                    <?php else: ?>
                        Complete your profile so students can find and contact you.
                    <?php endif; ?>
                </p>
            </div>
            <span class="toggleIcon" id="toggleIcon">▼</span>
        </div>

        <?php if ($saved): ?>
            <div class="alertSuccess">✓ Your mentor profile is live and visible to students!</div>
        <?php endif; ?>
        <?php if ($errMsg): ?>
            <div class="alertError">✗ <?php echo htmlspecialchars($errMsg); ?></div>
        <?php endif; ?>

        <div class="mentorFormBody <?php echo ($saved || $errMsg || !$myProfile) ? 'open' : ''; ?>" id="mentorFormBody">
            <form method="POST" action="mentor_handler.php" class="mentorProfileForm">

                <div class="mentorFormGrid">
                    <div class="formGroup">
                        <label for="field_of_activity">Field of Activity <span class="required">*</span></label>
                        <select id="field_of_activity" name="field_of_activity" required>
                            <option value="">Select your field</option>
                            <?php
                            $fields = ['IT', 'Design', 'Project Management', 'Marketing', 'Science', 'Education', 'Arts', 'Other'];
                            foreach ($fields as $f) {
                                $sel = ($myProfile['field_of_activity'] ?? '') === $f ? 'selected' : '';
                                echo "<option value=\"$f\" $sel>$f</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="formGroup">
                        <label for="experience_years">Years of Experience <span class="required">*</span></label>
                        <input type="number" id="experience_years" name="experience_years"
                               min="0" max="80" placeholder="0"
                               value="<?php echo htmlspecialchars($myProfile['experience_years'] ?? ''); ?>" required>
                    </div>

                    <div class="formGroup">
                        <label for="available_time">Availability <span class="required">*</span></label>
                        <select id="available_time" name="available_time" required>
                            <option value="">Choose an option</option>
                            <?php
                            $times = ['Weekdays', 'Weekends', 'Evenings', 'Flexible'];
                            foreach ($times as $t) {
                                $sel = ($myProfile['available_time'] ?? '') === $t ? 'selected' : '';
                                echo "<option value=\"$t\" $sel>$t</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="formGroup">
                        <label for="contact_email">Contact Email <span class="required">*</span></label>
                        <input type="email" id="contact_email" name="contact_email"
                               placeholder="you@example.com"
                               value="<?php echo htmlspecialchars($myProfile['contact_email'] ?? $_SESSION['email'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="mentorFormActions">
                    <button type="submit"><?php echo $myProfile ? 'Update Profile' : 'Submit Profile'; ?></button>
                </div>
            </form>
        </div>
    </div>

    <hr class="sectionDivider">
    <?php endif; ?>

    <!-- ============================================================
         MENTOR LISTING — visible to everyone
         ============================================================ -->
    <div class="mentorsListSection">
        <h1 class="heading1">Find a Mentor</h1>

        <form id="mentorFilterForm" class="filterForm">
            <div class="inputBlock">
                <div class="searchInput">
                    <input type="text" id="mentorSearch" name="search"
                           placeholder="Search by name or field..."
                           value="<?php echo htmlspecialchars($search); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0"/>
                    </svg>
                </div>
                <select id="expertiseFilter" name="expertise">
                    <option value="">All Fields</option>
                    <?php
                    foreach ($fields as $f) {
                        $sel = $expertise === $f ? 'selected' : '';
                        echo "<option value=\"$f\" $sel>$f</option>";
                    }
                    ?>
                </select>
                <select id="sortFilter" name="sort">
                    <option value="newest"     <?php echo $sortBy === 'newest'     ? 'selected' : ''; ?>>Newest</option>
                    <option value="oldest"     <?php echo $sortBy === 'oldest'     ? 'selected' : ''; ?>>Oldest</option>
                    <option value="experience" <?php echo $sortBy === 'experience' ? 'selected' : ''; ?>>Most Experienced</option>
                </select>
            </div>
        </form>

        <p class="resultCount" id="mentorCount">
            <?php echo count($mentors) . ' mentor' . (count($mentors) !== 1 ? 's' : '') . ' available'; ?>
        </p>

        <?php if (!empty($mentors)): ?>
        <div class="mentorsGrid" id="mentorsGrid">
            <?php foreach ($mentors as $m): ?>
            <div class="mentorCard"
                 data-name="<?php echo strtolower(htmlspecialchars($m['full_name'])); ?>"
                 data-field="<?php echo strtolower(htmlspecialchars($m['field_of_activity'])); ?>">

                <div class="mentorCardHeader">
                    <div class="mentorAvatar">
                        <?php echo strtoupper(substr($m['full_name'], 0, 1)); ?>
                    </div>
                    <div class="mentorInfo">
                        <h3><?php echo htmlspecialchars($m['full_name']); ?></h3>
                        <span class="mentorField"><?php echo htmlspecialchars($m['field_of_activity']); ?></span>
                    </div>
                </div>

                <div class="mentorMeta">
                    <span class="metaItem">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                        </svg>
                        <?php echo (int)$m['experience_years']; ?> yr<?php echo $m['experience_years'] != 1 ? 's' : ''; ?> experience
                    </span>
                    <span class="metaItem">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                        </svg>
                        <?php echo htmlspecialchars($m['available_time']); ?>
                    </span>
                </div>

                <a class="contactBtn" href="mailto:<?php echo htmlspecialchars($m['contact_email']); ?>">
                    Contact Mentor
                </a>
            </div>
            <?php endforeach; ?>
        </div>

        <?php else: ?>
        <div class="noMentors">
            <p>No approved mentors found<?php echo $search || $expertise ? ' matching your filters' : ' yet'; ?>.</p>
            <?php if (!$isMentor && !$isLoggedIn): ?>
                <p>Are you a mentor? <a href="registration.php">Sign up</a> and create your profile!</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

</div>

<script>
function toggleMentorForm() {
    const body = document.getElementById('mentorFormBody');
    const icon = document.getElementById('toggleIcon');
    body.classList.toggle('open');
    icon.textContent = body.classList.contains('open') ? '▲' : '▼';
}

const searchInput     = document.getElementById('mentorSearch');
const expertiseFilter = document.getElementById('expertiseFilter');
const sortFilter      = document.getElementById('sortFilter');
const grid            = document.getElementById('mentorsGrid');
const countEl         = document.getElementById('mentorCount');

if (searchInput) {
    searchInput.addEventListener('input', applyFilters);
    expertiseFilter.addEventListener('change', applyFilters);
    document.getElementById('mentorFilterForm').addEventListener('submit', e => e.preventDefault());
}

function applyFilters() {
    if (!grid) return;
    const searchVal    = searchInput.value.toLowerCase().trim();
    const expertiseVal = expertiseFilter.value.toLowerCase();
    let cards   = Array.from(grid.querySelectorAll('.mentorCard'));
    let visible = [];

    cards.forEach(card => {
        const ok = (!searchVal    || card.dataset.name.includes(searchVal) || card.dataset.field.includes(searchVal))
                && (!expertiseVal || card.dataset.field === expertiseVal);
        card.style.display = ok ? '' : 'none';
        if (ok) visible.push(card);
    });

    if (countEl) countEl.textContent = visible.length + ' mentor' + (visible.length !== 1 ? 's' : '') + ' available';
}
</script>
</body>
</html>
