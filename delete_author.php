```php
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

// Function to display error messages
function showError($title, $message) {
    ?>
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Delete Author - Library Management System</title>
        <link rel="stylesheet" href="style.css">
    </head>

    <body class="has-sidebar">

    <?php include 'sidebar.php'; ?>

    <div class="container">

        <h2><?php echo htmlspecialchars($title); ?></h2>

        <p class="error">
            <?php echo htmlspecialchars($message); ?>
        </p>

        <a href="view_authors.php" class="back-button">
            Back to Authors
        </a>

    </div>

    </body>
    </html>
    <?php
    exit();
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    showError(
        "Invalid Request!",
        "Please use the Authors page to delete an author."
    );
}

// Validate author ID
if (
    !isset($_POST['author_id']) ||
    !filter_var($_POST['author_id'], FILTER_VALIDATE_INT) ||
    (int)$_POST['author_id'] <= 0
) {

    showError(
        "Invalid Author ID!",
        "The author ID provided is invalid."
    );
}

$author_id = (int) $_POST['author_id'];

// Check whether books are linked to this author
$check = $conn->prepare(
    "SELECT book_id FROM Books WHERE author_id = ? LIMIT 1"
);

if (!$check) {
    showError("Database Error!", "Unable to check linked books.");
}

$check->bind_param("i", $author_id);
$check->execute();

$result = $check->get_result();

if ($result->num_rows > 0) {

    $check->close();

    showError(
        "Cannot Delete Author!",
        "Books are linked to this author. Please preserve the author record."
    );
}

$check->close();

// Delete author
$sql = "DELETE FROM Authors WHERE author_id = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    showError("Database Error!", "Unable to prepare the deletion query.");
}

$stmt->bind_param("i", $author_id);

if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {

        $stmt->close();

        header("Location: view_authors.php");
        exit();

    } else {

        $stmt->close();

        showError(
            "Author Not Found!",
            "This author does not exist."
        );
    }

} else {

    $stmt->close();

    showError(
        "Deletion Failed!",
        "Unable to delete the author. Please try again."
    );
}

$stmt->close();
?>
```