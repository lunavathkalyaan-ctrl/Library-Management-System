<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once "db.php";

$message = "";

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid Book ID");
}

$book_id = (int) $_GET['id'];

// Get existing book details
$stmt = $conn->prepare(
    "SELECT * FROM Books WHERE book_id = ?"
);
$stmt->bind_param("i", $book_id);
$stmt->execute();

$result = $stmt->get_result();
$book = $result->fetch_assoc();
$stmt->close();

if (!$book) {
    die("Book not found");
}

// Get authors for dropdown
$authors = $conn->query(
    "SELECT author_id, author_name FROM Authors ORDER BY author_name"
);

// Update book
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = trim($_POST['title']);
    $isbn = trim($_POST['isbn']);
    $category = trim($_POST['category']);
    $total_copies = (int) $_POST['total_copies'];
    $author_id = (int) $_POST['author_id'];

    if ($title == "" || $isbn == "" || $category == ""
        || $total_copies < 1 || $author_id < 1) {

        $message = "Please enter valid book details.";

    } else {

        // Calculate borrowed copies
        $borrowed = $book['total_copies']
                  - $book['available_copies'];

        if ($total_copies < $borrowed) {

            $message = "Total copies cannot be less than borrowed copies.";

        } else {

            $available_copies = $total_copies - $borrowed;

            $update = $conn->prepare(
                "UPDATE Books
                 SET title = ?, isbn = ?, category = ?,
                     total_copies = ?, available_copies = ?,
                     author_id = ?
                 WHERE book_id = ?"
            );

            $update->bind_param(
                "sssiiii",
                $title,
                $isbn,
                $category,
                $total_copies,
                $available_copies,
                $author_id,
                $book_id
            );

            if ($update->execute()) {
                header("Location: view_books.php");
                exit();
            } else {
                $message = "Error updating book: " . $update->error;
            }

            $update->close();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Book</title>

    <style>
        body {
            font-family: Arial;
            background: #f2f2f2;
            padding: 30px;
        }

        .container {
            width: 400px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
        }

        input, select {
            width: 100%;
            padding: 10px;
            margin: 8px 0 15px;
            box-sizing: border-box;
        }

        button {
            background: #007bff;
            color: white;
            padding: 12px;
            border: none;
            width: 100%;
            cursor: pointer;
        }

        .message {
            color: red;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Edit Book</h2>

    <p class="message">
        <?php echo htmlspecialchars($message); ?>
    </p>

    <form method="POST">

        <label>Book Title:</label>
        <input type="text" name="title"
        value="<?php echo htmlspecialchars($book['title']); ?>"
        required>

        <label>ISBN:</label>
        <input type="text" name="isbn"
        value="<?php echo htmlspecialchars($book['isbn']); ?>"
        required>

        <label>Category:</label>
        <input type="text" name="category"
        value="<?php echo htmlspecialchars($book['category']); ?>"
        required>

        <label>Total Copies:</label>
        <input type="number" name="total_copies"
        min="1"
        value="<?php echo (int)$book['total_copies']; ?>"
        required>

        <label>Select Author:</label>
        <select name="author_id" required>

            <?php while ($author = $authors->fetch_assoc()) { ?>

                <option value="<?php echo $author['author_id']; ?>"
                <?php
                echo ($author['author_id'] == $book['author_id'])
                    ? 'selected' : '';
                ?>>

                    <?php echo htmlspecialchars($author['author_name']); ?>

                </option>

            <?php } ?>

        </select>

        <button type="submit">Update Book</button>

    </form>

    <p>
        <a href="view_books.php">Back to Books</a>
    </p>

</div>

</body>
</html>