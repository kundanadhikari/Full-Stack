
<?php
require_once 'connect.php';

$id = filter_var($_GET['id'] ?? $_POST['id'] ?? '', FILTER_VALIDATE_INT);

if ($id === false || $id < 1) {
    exit('Invalid resource ID.');
}

// Get the resource details, including its picture
$stmt = $pdo->prepare("
    SELECT ResourceID, ResourceTitle, ThumbnailFile
    FROM Resources
    WHERE ResourceID = :id
");
$stmt->execute(['id' => $id]);
$resource = $stmt->fetch();

if (!$resource) {
    exit('Resource not found.');
}

// Delete after confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $deleteStmt = $pdo->prepare("
        DELETE FROM Resources
        WHERE ResourceID = :id
    ");

    $deleteStmt->execute(['id' => $id]);

    // Delete the picture file after deleting the resource
    if (!empty($resource['ThumbnailFile'])) {
        $imagePath = __DIR__ . '/uploads/' . basename($resource['ThumbnailFile']);

        if (is_file($imagePath)) {
            unlink($imagePath);
        }
    }

    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Resource - StudyHub</title>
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
            <h2>Delete Resource</h2>

            <p>
                Are you sure you want to delete:
                <strong><?= htmlspecialchars($resource['ResourceTitle']) ?></strong>?
            </p>

            <form method="POST">
                <input type="hidden" name="id" value="<?= (int) $id ?>">

                <button type="submit">Yes, Delete Resource</button>
            </form>

            <p><a href="index.php">Cancel and Go Back</a></p>
        </section>
    </main>
</div>

</body>
</html>
