
<?php
require_once 'connect.php';

// Get all courses
$courseStmt = $pdo->prepare("
    SELECT CourseID, CourseName, Description, CourseLevel, DurationWeeks
    FROM Courses
    ORDER BY CourseID ASC
");
$courseStmt->execute();
$featuredCourses = $courseStmt->fetchAll();

// Get beginner courses
$beginnerStmt = $pdo->prepare("
    SELECT CourseID, CourseName, Description, CourseLevel, DurationWeeks
    FROM Courses
    WHERE CourseLevel = :level
    ORDER BY CourseID ASC
");
$beginnerStmt->execute(['level' => 'Beginner']);
$beginnerCourses = $beginnerStmt->fetchAll();

// Search and filter resources
$search = trim($_GET['search'] ?? '');
$courseFilter = $_GET['course'] ?? '';

// Pagination
$limit = 10;
$page = max(1, filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT) ?: 1);
$offset = ($page - 1) * $limit;

// Build resource query
$sql = "
    SELECT
        r.ResourceID,
        r.ResourceTitle,
        r.ResourceType,
        r.ResourceLink,
        r.ThumbnailFile,
        c.CourseID,
        c.CourseName,
        c.CourseLevel,
        c.DurationWeeks
    FROM Resources r
    INNER JOIN Courses c
        ON r.CourseID = c.CourseID
    WHERE r.ResourceTitle LIKE :search
";

$params = ['search' => '%' . $search . '%'];

if ($courseFilter !== '') {
    $sql .= " AND r.CourseID = :course";
    $params['course'] = $courseFilter;
}

$sql .= " ORDER BY r.ResourceID DESC LIMIT :limit OFFSET :offset";

$resourceStmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $resourceStmt->bindValue(':' . $key, $value);
}

$resourceStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$resourceStmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$resourceStmt->execute();
$resources = $resourceStmt->fetchAll();

// Count matching resources
$countSql = "
    SELECT COUNT(*)
    FROM Resources r
    WHERE r.ResourceTitle LIKE :search
";

$countParams = ['search' => '%' . $search . '%'];

if ($courseFilter !== '') {
    $countSql .= " AND r.CourseID = :course";
    $countParams['course'] = $courseFilter;
}

$countStmt = $pdo->prepare($countSql);
$countStmt->execute($countParams);

$totalResources = $countStmt->fetchColumn();
$totalPages = (int) ceil($totalResources / $limit);

// Calculate total study weeks
$totalStmt = $pdo->prepare("
    SELECT COALESCE(SUM(DurationWeeks), 0) AS TotalWeeks
    FROM Courses
");
$totalStmt->execute();
$totalWeeks = $totalStmt->fetch()['TotalWeeks'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudyHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- Navigation -->
    <header>
        <h1>StudyHub</h1>
        <p>Student Learning Resource Platform</p>
    </header>

    <nav>
        <a href="#home">Home</a>
        <a href="#courses">Courses</a>
        <a href="#resources">Resources</a>
        <a href="#tutorials">Tutorials</a>
        <a href="#contact">Contact</a>
    </nav>

    <!-- Home -->
    <section class="hero" id="home">
        <h2>Welcome to StudyHub</h2>
        <p>Learn new skills and improve your knowledge.</p>
        <a href="#courses">Explore Courses</a>
    </section>

    <!-- Main Content -->
    <div class="container">

        <main>

            <!-- Popular Courses -->
            <section id="courses">
                <h2>Popular Courses</h2>

                <div class="courses">
                    <?php if (count($featuredCourses) > 0): ?>
                        <?php foreach ($featuredCourses as $course): ?>
                            <article class="card">
                                <h3><?= htmlspecialchars($course['CourseName']) ?></h3>
                                <p><?= htmlspecialchars($course['Description'] ?? '') ?></p>
                                <p>Level: <?= htmlspecialchars($course['CourseLevel'] ?? 'Not specified') ?></p>
                                <p>Duration:
                                    <?= $course['DurationWeeks'] !== null
                                        ? htmlspecialchars($course['DurationWeeks']) . ' weeks'
                                        : 'Not specified' ?>
                                </p>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No records found.</p>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Beginner Courses -->
            <section id="beginner-courses">
                <h2>Beginner Courses</h2>

                <div class="courses">
                    <?php if (count($beginnerCourses) > 0): ?>
                        <?php foreach ($beginnerCourses as $course): ?>
                            <article class="card">
                                <h3><?= htmlspecialchars($course['CourseName']) ?></h3>
                                <p><?= htmlspecialchars($course['Description'] ?? '') ?></p>
                                <p>Level: <?= htmlspecialchars($course['CourseLevel'] ?? '') ?></p>
                                <p>Duration:
                                    <?= $course['DurationWeeks'] !== null
                                        ? htmlspecialchars($course['DurationWeeks']) . ' weeks'
                                        : 'Not specified' ?>
                                </p>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No records found.</p>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Course at a Glance -->
            <section id="course-glance">
                <h2>Course at a Glance</h2>
                <ul>
                    <?php if (count($featuredCourses) > 0): ?>
                        <?php foreach ($featuredCourses as $course): ?>
                            <li>
                                <?= htmlspecialchars($course['CourseName']) ?>
                                - <?= htmlspecialchars($course['CourseLevel'] ?? 'Not specified') ?>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li>No records found.</li>
                    <?php endif; ?>
                </ul>
            </section>

            <!-- Total Study Time -->
            <section id="total-study-time">
                <h2>Total Study Time</h2>
                <p>Total study time: <?= htmlspecialchars($totalWeeks) ?> weeks</p>
            </section>

            <!-- Resources -->
            <section id="resources">
                <h2>Learning Resources</h2>

                <figure>
                    <img src="image.jpg" alt="Student studying">
                    <figcaption>
                        Education is the key to success.
                    </figcaption>
                </figure>

                <p>StudyHub provides useful learning materials
                   to help students improve their knowledge.</p>

                <h3>Available Resources</h3>

                <p><a href="add.php">Add New Resource</a></p>

                <!-- Search and Course Filter -->
                <form method="GET" action="index.php">
                    <label for="search">Search Resources:</label>
                    <input
                        type="text"
                        id="search"
                        name="search"
                        placeholder="Enter resource title"
                        value="<?= htmlspecialchars($search) ?>"
                    >

                    <label for="course">Filter by Course:</label>
                    <select name="course" id="course">
                        <option value="">All Courses</option>

                        <?php foreach ($featuredCourses as $course): ?>
                            <option
                                value="<?= (int) $course['CourseID'] ?>"
                                <?= $courseFilter == $course['CourseID'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($course['CourseName']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit">Search</button>
                    <a href="index.php">Clear</a>
                </form>

                <!-- Display Resources -->
                <?php if (count($resources) > 0): ?>
                    <?php foreach ($resources as $resource): ?>
                        <article class="card">
                            <h3><?= htmlspecialchars($resource['ResourceTitle']) ?></h3>

                            <?php if (!empty($resource['ThumbnailFile'])): ?>
                                <img
                                    src="uploads/<?= htmlspecialchars($resource['ThumbnailFile']) ?>"
                                    alt="<?= htmlspecialchars($resource['ResourceTitle']) ?>"
                                    style="max-width: 200px; height: auto;"
                                >
                            <?php endif; ?>

                            <p>Type: <?= htmlspecialchars($resource['ResourceType'] ?? '') ?></p>
                            <p>Course: <?= htmlspecialchars($resource['CourseName']) ?></p>
                            <p>Level: <?= htmlspecialchars($resource['CourseLevel'] ?? '') ?></p>

                            <a href="<?= htmlspecialchars($resource['ResourceLink']) ?>"
                               target="_blank" rel="noopener noreferrer">
                                Open Resource
                            </a>

                            <a href="edit.php?id=<?= (int) $resource['ResourceID'] ?>">
                                Edit
                            </a>

                            <a href="delete.php?id=<?= (int) $resource['ResourceID'] ?>">
                                Delete
                            </a>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No records found.</p>
                <?php endif; ?>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination">

                        <?php if ($page > 1): ?>
                            <a href="?<?= htmlspecialchars(http_build_query([
                                'search' => $search,
                                'course' => $courseFilter,
                                'page' => $page - 1
                            ])) ?>">
                                Previous
                            </a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?<?= htmlspecialchars(http_build_query([
                                'search' => $search,
                                'course' => $courseFilter,
                                'page' => $i
                            ])) ?>"
                            <?= $i == $page ? 'style="font-weight: bold;"' : '' ?>>
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="?<?= htmlspecialchars(http_build_query([
                                'search' => $search,
                                'course' => $courseFilter,
                                'page' => $page + 1
                            ])) ?>">
                                Next
                            </a>
                        <?php endif; ?>

                    </div>
                <?php endif; ?>

            </section>

            <!-- Study Materials -->
            <section>
                <h2>Study Materials</h2>
                <ul>
                    <li>HTML and CSS Notes</li>
                    <li>Python Programming</li>
                    <li>Database Management</li>
                    <li>Computer Networking</li>
                    <li>Mathematics</li>
                </ul>
            </section>

            <!-- Video Tutorial -->
            <section id="tutorials">
                <h2>Video Tutorial</h2>
                <video controls>
                    <source src="vdo.mp4" type="video/mp4">
                </video>
            </section>

            <!-- Audio Learning -->
            <section>
                <h2 class="section-title">Audio Learning</h2>
                <div class="media-box">
                    <h3>Audio Resource</h3>
                    <p>Listen to this sample audio resource.</p>
                    <audio controls>
                        <source src="audio.mp3" type="audio/mpeg">
                        Your browser does not support audio.
                    </audio>
                </div>
            </section>
        </main>

        <!-- Sidebar -->
        <aside>
            <h2>Announcements</h2>
            <p>New learning materials are available.</p>

            <h2>Useful Links</h2>
            <ul>
                <li><a href="https://www.w3schools.com/">W3Schools</a></li>
                <li><a href="https://www.khanacademy.org/">Khan Academy</a></li>
                <li><a href="https://www.coursera.org/">Coursera</a></li>
            </ul>

            <h2>Study Tips</h2>
            <ul>
                <li>Study every day.</li>
                <li>Take notes.</li>
                <li>Practice regularly.</li>
                <li>Manage your time.</li>
            </ul>
        </aside>

    </div>

    <!-- Footer -->
    <footer id="contact">
        <h2>StudyHub</h2>
        <p>Email: studyhub@example.com</p>
        <p>Copyright © 2026 StudyHub</p>
    </footer>

</body>
</html>
