
<?php
require_once 'connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if ($id === false || $id < 1) {
    exit('Invalid resource ID.');
}

// Get the existing resource
$stmt = $pdo->prepare("
    SELECT ResourceID, CourseID, ResourceTitle,
           ResourceType, ResourceLink, ThumbnailFile
    FROM Resources
    WHERE ResourceID = :id
");
$stmt->execute(['id' => $id]);
$resource = $stmt->fetch();

if (!$resource) {
    exit('Resource not found.');
}

// Get courses for the dropdown
$courseStmt = $pdo->prepare("
    SELECT CourseID, CourseName
    FROM Courses
    ORDER BY CourseName ASC
");
$courseStmt->execute();
$courses = $courseStmt->fetchAll();

$errors = [];

$title = $resource['ResourceTitle'];
$type = $resource['ResourceType'] ?? '';
$link = $resource['ResourceLink'] ?? '';
$courseId = (int) $resource['CourseID'];

$oldThumbnail = $resource['ThumbnailFile'];
$newThumbnail = null;
$uploadTmpPath = null;
$uploadExtension = null;

// Update resource when the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $type = trim($_POST['type'] ?? '');
    $link = trim($_POST['link'] ?? '');

    $courseId = filter_var(
        $_POST['course_id'] ?? '',
        FILTER_VALIDATE_INT
    );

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
    if ($courseId === false || $courseId < 1) {
        $errors[] = 'Please choose a valid course.';
    } else {
        $checkStmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM Courses
            WHERE CourseID = :id
        ");

        $checkStmt->execute(['id' => $courseId]);

        if (!$checkStmt->fetchColumn()) {
            $errors[] = 'Please choose an existing course.';
        }
    }

    // Check whether a new image was selected
    if (isset($_FILES['file']) &&
        $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {

        $file = $_FILES['file'];

        // Check upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'There was a problem uploading the image.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Image must not exceed 2 MB.';
        } elseif ($file['size'] <= 0 || !is_uploaded_file($file['tmp_name'])) {
            $errors[] = 'Invalid image upload.';
        } else {

            // Check actual image MIME type
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG and WEBP images are allowed.';
            } else {
                $uploadTmpPath = $file['tmp_name'];
                $uploadExtension = $allowed[$mime];
            }
        }
    }

    // Save the new image and update the resource
    if (empty($errors)) {

        if ($uploadTmpPath !== null) {

            $uploadsDir = __DIR__ . '/uploads';

            if (!is_dir($uploadsDir) || !is_writable($uploadsDir)) {
                $errors[] = 'The uploads folder is missing or not writable.';
            } else {
                $newThumbnail = bin2hex(random_bytes(16))
                    . '.' . $uploadExtension;

                $newPath = $uploadsDir . '/' . $newThumbnail;

                if (!move_uploaded_file($uploadTmpPath, $newPath)) {
                    $errors[] = 'Could not save the uploaded image.';
                    $newThumbnail = null;
                }
            }
        }

        if (empty($errors)) {

            // Use the old image if no new image was selected
            $thumbnailToSave = $newThumbnail ?? $oldThumbnail;

            try {
                $updateStmt = $pdo->prepare("
                    UPDATE Resources
                    SET CourseID = :course,
                        ResourceTitle = :title,
                        ResourceType = :type,
                        ResourceLink = :link,
                        ThumbnailFile = :thumbnail
                    WHERE ResourceID = :id
                ");

                $updateStmt->execute([
                    'course' => $courseId,
                    'title' => $title,
                    'type' => $type !== '' ? $type : null,
                    'link' => $link !== '' ? $link : null,
                    'thumbnail' => $thumbnailToSave,
                    'id' => $id
                ]);

                // Delete the old image only after successful database update
                if ($newThumbnail !== null && !empty($oldThumbnail)) {
                    $oldPath = __DIR__ . '/uploads/' . basename($oldThumbnail);

                    if (is_file($oldPath)) {
                        unlink($oldPath);
                    }
                }

                header('Location: index.php');
                exit;

            } catch (PDOException $e) {

                // Remove the new file if database update fails
                if ($newThumbnail !== null) {
                    $newPath = __DIR__ . '/uploads/' . $newThumbnail;

                    if (is_file($newPath)) {
                        unlink($newPath);
                    }
                }

                error_log($e->getMessage());
                $errors[] = 'Could not update the resource. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Resource - StudyHub</title>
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
            <h2>Edit Resource</h2>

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
                    <?php foreach ($courses as $course): ?>
                        <option
                            value="<?= (int) $course['CourseID'] ?>"
                            <?= (int) $course['CourseID'] === (int) $courseId ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($course['CourseName']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="file">
                    Choose a new image (JPG, PNG or WEBP, maximum 2 MB)
                </label>
                <input
                    type="file"
                    id="file"
                    name="file"
                    accept="image/jpeg,image/png,image/webp"
                >

                <button type="submit">Save Changes</button>

            </form>

            <p><a href="index.php">Back to StudyHub</a></p>
        </section>
    </main>
</div>

</body>
</html>
