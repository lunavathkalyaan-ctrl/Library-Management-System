
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once "db.php";

$message = "";
$message_type = "";

$authors = $conn->query("SELECT author_id, author_name FROM Authors");

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = trim($_POST['title']);
    $isbn = trim($_POST['isbn']);
    $category = trim($_POST['category']);
    $total_copies = intval($_POST['total_copies']);
    $author_id = intval($_POST['author_id']);

    if ($title == "" || $isbn == "" || $category == "" ||
        $total_copies <= 0 || $author_id <= 0) {

        $message = "Please fill all fields correctly.";
        $message_type = "error";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO Books
            (title, isbn, category, total_copies, available_copies, author_id)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "sssiii",
            $title,
            $isbn,
            $category,
            $total_copies,
            $total_copies,
            $author_id
        );

        if ($stmt->execute()) {
            $message = "Book added successfully!";
            $message_type = "success";
        } else {
            $message = "Error adding book. ISBN may already exist.";
            $message_type = "error";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Book - Library Management System</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="has-sidebar">

<?php include 'sidebar.php'; ?>

<div class="container">

    <h2>Add New Book</h2>

    <?php if ($message != ""): ?>
        <p class="<?php echo htmlspecialchars($message_type); ?>">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <label>Book Title</label>
        <input type="text" name="title" required>

        <label>ISBN</label>
        <input type="text" name="isbn" required>

        <label>Category</label>
        <input type="text" name="category" required>

        <label>Total Copies</label>
        <input type="number" name="total_copies" min="1" required>

        <label>Select Author</label>
        <select name="author_id" required>
            <option value="">Choose Author</option>

            <?php while ($author = $authors->fetch_assoc()): ?>
                <option value="<?php echo $author['author_id']; ?>">
                    <?php echo htmlspecialchars($author['author_name']); ?>
                </option>
            <?php endwhile; ?>

        </select>

        <button type="submit">Add Book</button>

    </form>

</div>

</body>
</html>
