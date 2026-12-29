```php
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$message = "";

// Check author ID
if (
    !isset($_GET['id']) ||
    !filter_var($_GET['id'], FILTER_VALIDATE_INT) ||
    (int)$_GET['id'] <= 0
) {
    die("Invalid Author ID!");
}

$author_id = (int) $_GET['id'];

// Update author details
if (isset($_POST['update_author'])) {

    $author_name = trim($_POST['author_name']);
    $email = trim($_POST['email']);
    $country = trim($_POST['country']);

    if ($author_name === '') {

        $message = "Author name is required!";

    } elseif (
        !empty($email) &&
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $message = "Enter a valid email address!";

    } else {

        $sql = "UPDATE Authors
                SET author_name = ?,
                    email = ?,
                    country = ?
                WHERE author_id = ?";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            die("Database Error: " . $conn->error);
        }

        $stmt->bind_param(
            "sssi",
            $author_name,
            $email,
            $country,
            $author_id
        );

        if ($stmt->execute()) {
            $stmt->close();

            header("Location: view_authors.php");
            exit();

        } else {
            $message = "Unable to update author details.";
        }

        $stmt->close();
    }
}

// Get existing author details
$sql = "SELECT * FROM Authors WHERE author_id = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database Error: " . $conn->error);
}

$stmt->bind_param("i", $author_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Author not found!");
}

$author = $result->fetch_assoc();

$stmt->close();

// Preserve entered values if validation fails
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $author['author_name'] = $_POST['author_name'] ?? $author['author_name'];
    $author['email'] = $_POST['email'] ?? $author['email'];
    $author['country'] = $_POST['country'] ?? $author['country'];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Author - Library Management System</title>

    <link rel="stylesheet" href="style.css">

</head>

<body class="has-sidebar">

<?php include 'sidebar.php'; ?>

<div class="container">

    <h2>Edit Author Details</h2>

    <p style="text-align:center; color:#aaa;">
        Update the author information below
    </p>

    <?php if ($message !== ""): ?>

        <p class="error">
            <?php echo htmlspecialchars($message); ?>
        </p>

    <?php endif; ?>

    <form method="POST">

        <label>Author Name</label>

        <input
            type="text"
            name="author_name"
            value="<?php echo htmlspecialchars($author['author_name']); ?>"
            placeholder="Enter Author Name"
            required
        >

        <label>Email Address</label>

        <input
            type="email"
            name="email"
            value="<?php echo htmlspecialchars($author['email'] ?? ''); ?>"
            placeholder="Enter Email Address"
        >

        <label>Country</label>

        <input
            type="text"
            name="country"
            value="<?php echo htmlspecialchars($author['country'] ?? ''); ?>"
            placeholder="Enter Country"
        >

        <button type="submit" name="update_author">
            Update Author
        </button>

    </form>

    <br>

    <a href="view_authors.php" class="back-button">
        Back to Authors
    </a>

</div>

</body>
</html>
```