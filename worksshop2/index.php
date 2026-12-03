<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudyHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <?php
    require_once 'functions.php';

    $featuredCourses = [
        [
            "title" => "Web Development",
            "description" => "Learn HTML and CSS.",
            "image" => "https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=600",
            "alt" => "Web development workspace with a computer",
            "link" => "https://www.w3schools.com/html/",
            "category" => [
                "Level" => "Beginner",
                "Length" => "6 weeks"
            ]
        ],
        [
            "title" => "Programming",
            "description" => "Learn programming languages.",
            "image" => "https://images.unsplash.com/photo-1516116216624-53e697fedbea?w=600",
            "alt" => "Programming code on a computer screen",
            "link" => "https://www.w3schools.com/python/",
            "category" => [
                "Level" => "Intermediate",
                "Length" => "8 weeks"
            ]
        ],
        [
            "title" => "Study Skills",
            "description" => "Improve your study habits.",
            "image" => "https://images.unsplash.com/photo-1507842217343-583bb7270b66?w=600",
            "alt" => "Books in a library",
            "link" => "https://www.khanacademy.org/",
            "category" => [
                "Level" => "Beginner",
                "Length" => "5 weeks"
            ]
        ]
    ];

    $beginnerCourses = getCoursesByLevel($featuredCourses, "Beginner");
    $courseSummaries = getCourseSummaries($featuredCourses);
    $totalWeeks = getTotalWeeks($featuredCourses);
    ?>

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
                    <?php foreach ($featuredCourses as $course): ?>
                        <article class="card">
                            <img src="<?= htmlspecialchars($course["image"]) ?>"
                                 alt="<?= htmlspecialchars($course["alt"]) ?>">
                            <h3><?= htmlspecialchars($course["title"]) ?></h3>
                            <p><?= htmlspecialchars($course["description"]) ?></p>
                            <p>Level: <?= htmlspecialchars($course["category"]["Level"]) ?></p>
                            <a href="<?= htmlspecialchars($course["link"]) ?>">Learn More</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Beginner Courses: array_filter -->
            <section id="beginner-courses">
                <h2>Beginner Courses</h2>

                <div class="courses">
                    <?php foreach ($beginnerCourses as $course): ?>
                        <article class="card">
                            <img src="<?= htmlspecialchars($course["image"]) ?>"
                                 alt="<?= htmlspecialchars($course["alt"]) ?>">
                            <h3><?= htmlspecialchars($course["title"]) ?></h3>
                            <p><?= htmlspecialchars($course["description"]) ?></p>
                            <p>Level: <?= htmlspecialchars($course["category"]["Level"]) ?></p>
                            <a href="<?= htmlspecialchars($course["link"]) ?>">Learn More</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Course at a Glance: array_map -->
            <section id="course-glance">
                <h2>Course at a Glance</h2>
                <ul>
                    <?php foreach ($courseSummaries as $summary): ?>
                        <li><?= htmlspecialchars($summary) ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <!-- Total Study Time: array_reduce -->
            <section id="total-study-time">
                <h2>Total Study Time</h2>
                <p>Total study time: <?= $totalWeeks ?> weeks</p>
            </section>

            <!-- Resources -->
            <section id="resources">
                <h2>Learning Resources</h2>

                <figure>
                    <img src="image.jpg " alt="Student studying">
                    <figcaption>
                        Education is the key to success.
                    </figcaption>
                </figure>

                <p>StudyHub provides useful learning materials
                   to help students improve their knowledge.</p>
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

            <section id="tutorials">
                <h2>Video Tutorial</h2>
                <video controls>
                    <source src="vdo.mp4" type="video/mp4">
                </video>
            </section>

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

    <footer id="contact">
        <h2>StudyHub</h2>
        <p>Email: studyhub@example.com</p>
        <p>Copyright © 2026 StudyHub</p>
    </footer>

</body>
</html>
