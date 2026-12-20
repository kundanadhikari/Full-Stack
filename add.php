
<?php
require_once 'connect.php';

$errors = [];

$title = '';
$type = '';
$link = '';
$courseId = '';

// Get courses for the dropdown
$courseStmt = $pdo->prepare("
    SELECT CourseID, CourseName
    FROM Courses
    ORDER BY CourseName ASC
");
$courseStmt->execute();
$courses = $courseStmt->fetchAll();

// Check form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $type = trim($_POST['type'] ?? '');
    $link = trim($_POST['link'] ?? '');
    $courseId = $_POST['course_id'] ?? '';

    // Validate resource title
    if ($title === '') {
        $errors[] = 'Resource title is required.';
    } elseif (mb_strlen($title) > 150) {
        $errors[] = 'Resource title must not exceed 150 characters.';
    }

    // Validate resource type
    if (mb_strlen($type) > 50) {
        $errors[] = 'Resource type must not exceed 50 characters.';
    }

    // Validate resource link
    if (mb_strlen($link) > 255) {
        $errors[] = 'Resource link must not exceed 255 characters.';
    }

    // Validate course ID
    $validCourseId = filter_var($courseId, FILTER_VALIDATE_INT);

    if ($validCourseId === false || $validCourseId < 1) {
        $errors[] = 'Please choose a valid course.';
    } else {
        $checkStmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM Courses
            WHERE CourseID = :id
        ");

        $checkStmt->execute(['id' => $validCourseId]);

        if (!$checkStmt->fetchColumn()) {
            $errors[] = 'Please choose an existing course.';
        }
    }

    // Handle image upload
    $thumbnailFile = null;
    $uploadedPath = null;

    if (isset($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed. Please try again.';
        } elseif ($_FILES['file']['size'] <= 0 || $_FILES['file']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Image must be larger than 0 bytes and no more than 2 MB.';
        } elseif (!is_uploaded_file($_FILES['file']['tmp_name'])) {
            $errors[] = 'Invalid uploaded file.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($_FILES['file']['tmp_name']);

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowedTypes[$mimeType])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
            } else {
                $uploadDir = __DIR__ . '/uploads/';

                if (!is_dir($uploadDir)) {
                    $errors[] = 'The uploads folder does not exist.';
                } elseif (!is_writable($uploadDir)) {
                    $errors[] = 'The uploads folder is not writable.';
                } else {
                    $thumbnailFile = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
                    $uploadedPath = $uploadDir . $thumbnailFile;

                    if (!move_uploaded_file($_FILES['file']['tmp_name'], $uploadedPath)) {
                        $errors[] = 'Could not save the uploaded image.';
                        $thumbnailFile = null;
                        $uploadedPath = null;
                    }
                }
            }
        }
    }

    // Insert resource if there are no errors
    if (empty($errors)) {

        try {
            $insertStmt = $pdo->prepare("
                INSERT INTO Resources
                (CourseID, ResourceTitle, ResourceType, ResourceLink, ThumbnailFile)
                VALUES
                (:course, :title, :type, :link, :thumbnail)
            ");

            $insertStmt->execute([
                'course' => $validCourseId,
                'title' => $title,
                'type' => $type !== '' ? $type : null,
                'link' => $link !== '' ? $link : null,
                'thumbnail' => $thumbnailFile
            ]);

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {
            // Remove uploaded image if database insertion fails
            if ($uploadedPath !== null && file_exists($uploadedPath)) {
                unlink($uploadedPath);
            }

            $errors[] = 'Could not save the resource. Please try again.';
        }
    } else {
        // Remove uploaded image if validation fails
        if ($uploadedPath !== null && file_exists($uploadedPath)) {
            unlink($uploadedPath);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Resource - StudyHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1>StudyHub</h1>
    <p>Student Learning Resource Platform</p>
</header>

<nav>
    <a href="index.php">Home</a>
    <a href="index.php#courses">Courses</a>
    <a href="index.php#resources">Resources</a>
</nav>

<div class="container">
    <main>

        <section>
            <h2>Add New Resource</h2>

            <?php if (!empty($errors)): ?>
                <ul class="errors">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <label for="title">Resource Title</label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    maxlength="150"
                    value="<?= htmlspecialchars($title) ?>"
                >

                <label for="type">Resource Type</label>
                <input
                    type="text"
                    id="type"
                    name="type"
                    maxlength="50"
                    value="<?= htmlspecialchars($type) ?>"
                >

                <label for="link">Resource Link</label>
                <input
                    type="text"
                    id="link"
                    name="link"
                    maxlength="255"
                    value="<?= htmlspecialchars($link) ?>"
                >

                <label for="course_id">Choose Course</label>
                <select id="course_id" name="course_id">
                    <option value="">-- Choose a course --</option>

                    <?php foreach ($courses as $course): ?>
                        <option
                            value="<?= (int) $course['CourseID'] ?>"
                            <?= (string) $course['CourseID'] === (string) $courseId ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($course['CourseName']) ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
                <input
                    type="file"
                    id="file"
                    name="file"
                    accept="image/jpeg,image/png,image/webp"
                >

                <button type="submit">Add Resource</button>

            </form>

            <p><a href="index.php">Back to StudyHub</a></p>

        </section>

    </main>
</div>

</body>
</html>
