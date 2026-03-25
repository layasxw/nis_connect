<?php
session_start();

$conn = new mysqli("localhost", "root", "", "nis_connect");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$search   = trim($_GET['search']   ?? '');
$category = trim($_GET['category'] ?? '');
$skill    = trim($_GET['skill']    ?? '');
$sort     = trim($_GET['sort']     ?? 'latest');

$where  = "1=1";
$params = [];
$types  = "";

if (!empty($search)) {
    $where .= " AND (projects.title LIKE ? OR projects.description LIKE ?)";
    $searchTerm = "%" . $search . "%";
    $params = array_merge($params, [$searchTerm, $searchTerm]);
    $types .= "ss";
}

if (!empty($category)) {
    $where .= " AND projects.field_of_activity = ?";
    $params[] = $category;
    $types .= "s";
}

$order = "projects.project_id DESC";
if ($sort === "oldest")   $order = "projects.project_id ASC";
elseif ($sort === "A-Z")  $order = "projects.title ASC";
elseif ($sort === "Z-A")  $order = "projects.title DESC";

$sql = "
SELECT 
    projects.project_id,
    projects.title,
    projects.description,
    projects.field_of_activity,
    projects.user_id,
    users.full_name,
    GROUP_CONCAT(skills.skill_name SEPARATOR ', ') AS skills
FROM projects
LEFT JOIN project_skills ON projects.project_id = project_skills.project_id
LEFT JOIN skills ON project_skills.skill_id = skills.skill_id
LEFT JOIN users ON projects.user_id = users.user_id
WHERE {$where}
GROUP BY projects.project_id
ORDER BY {$order}
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <title>NIS Connect - Projects</title>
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
            <a href="projects.php" class="active">PROJECTS</a>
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
    <div class="projectsBlock">
        <h1 class="heading1">Find a project to join</h1>

        <form class="filterForm" id="filterForm">
            <div class="inputBlock">
                <div class="searchInput">
                    <input type="text" name="search" placeholder="Search projects..." value="<?php echo htmlspecialchars($search); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0"/>
                    </svg>
                </div>
                <select name="category">
                    <option value="">All Categories</option>
                    <option value="IT"         <?php echo $category === 'IT'         ? 'selected' : ''; ?>>IT</option>
                    <option value="Design"     <?php echo $category === 'Design'     ? 'selected' : ''; ?>>Design</option>
                    <option value="PM"         <?php echo $category === 'PM'         ? 'selected' : ''; ?>>Project Management</option>
                    <option value="Marketing"  <?php echo $category === 'Marketing'  ? 'selected' : ''; ?>>Marketing</option>
                </select>
                <select name="sort">
                    <option value="latest" <?php echo $sort === 'latest' ? 'selected' : ''; ?>>Latest</option>
                    <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest</option>
                    <option value="A-Z"    <?php echo $sort === 'A-Z'    ? 'selected' : ''; ?>>A-Z</option>
                    <option value="Z-A"    <?php echo $sort === 'Z-A'    ? 'selected' : ''; ?>>Z-A</option>
                </select>
            </div>
        </form>

        <?php
        if ($result->num_rows > 0) {
            echo "<p class='resultCount'>Found " . $result->num_rows . " project" . ($result->num_rows !== 1 ? "s" : "") . "</p>";
            echo "<div class='projectsGrid'>";

            while ($row = $result->fetch_assoc()) {
                $skills = $row['skills'] ? explode(', ', $row['skills']) : [];

                echo "
                <div class='projectCard'
                    data-id='"    . $row['project_id'] . "'
                    data-title='" . strtolower(htmlspecialchars($row['title'])) . "'
                    data-description='" . strtolower(htmlspecialchars($row['description'] ?? '')) . "'
                    data-category='" . strtolower(htmlspecialchars($row['field_of_activity'] ?? 'general')) . "'
                    data-skills='" . strtolower(htmlspecialchars($row['skills'] ?? '')) . "'>

                    <h3>" . htmlspecialchars($row['title']) . "</h3>
                    <span class='category'>" . htmlspecialchars($row['field_of_activity'] ?? 'General') . "</span>
                    <p class='description'>" . htmlspecialchars($row['description'] ?? 'No description available') . "</p>
                    <p class='author'>By: " . htmlspecialchars($row['full_name'] ?? 'Unknown') . "</p>
                    <div class='skills'>";

                foreach ($skills as $skill) {
                    echo "<span class='skill-tag'>" . htmlspecialchars(trim($skill)) . "</span>";
                }

                echo "
                    </div>
                    <button class='joinBtn' onclick='joinProject(" . $row['project_id'] . ")'>Join Project</button>
                </div>";
            }

            echo "</div>";
        } else {
            echo "<div class='noProjects'><p>No projects found. Try adjusting your filters.</p></div>";
        }

        $stmt->close();
        $conn->close();
        ?>
    </div>

<script>
    const form = document.getElementById("filterForm");
    const searchInput  = form.querySelector("input[name='search']");
    const categorySelect = form.querySelector("select[name='category']");
    const sortSelect   = form.querySelector("select[name='sort']");
    const grid = document.querySelector(".projectsGrid");
    const resultCount  = document.querySelector(".resultCount");

    let projectCards = Array.from(document.querySelectorAll(".projectCard"));

    form.addEventListener("submit", e => { e.preventDefault(); applyFilters(); });
    searchInput.addEventListener("input", applyFilters);
    categorySelect.addEventListener("change", applyFilters);
    sortSelect.addEventListener("change", applyFilters);

    function applyFilters() {
        const searchValue   = searchInput.value.toLowerCase().trim();
        const categoryValue = categorySelect.value.toLowerCase();
        const sortValue     = sortSelect.value;
        let visibleCards    = [];

        projectCards.forEach(card => {
            const matchesSearch = card.dataset.title.includes(searchValue)
                || card.dataset.description.includes(searchValue)
                || card.dataset.skills.includes(searchValue);
            const matchesCategory = !categoryValue || card.dataset.category === categoryValue;

            if (matchesSearch && matchesCategory) {
                card.style.display = "flex";
                visibleCards.push(card);
            } else {
                card.style.display = "none";
            }
        });

        sortProjects(visibleCards, sortValue);

        if (resultCount) {
            resultCount.textContent = "Found " + visibleCards.length + " project" + (visibleCards.length !== 1 ? "s" : "");
        }
    }

    function sortProjects(cards, sortType) {
        let sorted = [...cards];
        if (sortType === "latest") sorted.sort((a, b) => Number(b.dataset.id) - Number(a.dataset.id));
        else if (sortType === "oldest") sorted.sort((a, b) => Number(a.dataset.id) - Number(b.dataset.id));
        else if (sortType === "A-Z") sorted.sort((a, b) => a.dataset.title.localeCompare(b.dataset.title));
        else if (sortType === "Z-A") sorted.sort((a, b) => b.dataset.title.localeCompare(a.dataset.title));
        sorted.forEach(card => grid.appendChild(card));
    }
</script>
</body>
</html>
