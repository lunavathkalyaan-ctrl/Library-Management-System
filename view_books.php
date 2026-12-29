<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once "db.php";

$sql = "SELECT
            Books.book_id,
            Books.title,
            Books.isbn,
            Books.category,
            Books.total_copies,
            Books.available_copies,
            Authors.author_name
        FROM Books
        INNER JOIN Authors
        ON Books.author_id = Authors.author_id
        ORDER BY Books.book_id DESC";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html>
<head>

    <title>View All Books</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            padding: 25px;
        }

        h2 {
            text-align: center;
            color: #1e293b;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th {
            background: #2563eb;
            color: white;
            padding: 12px;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: center;
        }

        tr:hover {
            background: #f1f5f9;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            text-decoration: none;
            color: #2563eb;
        }

        .available {
            color: green;
            font-weight: bold;
        }

        .unavailable {
            color: red;
            font-weight: bold;
        }

    </style>
<style>
body {
    background-color: #0f172a;
    color: #f8fafc;
    font-family: Arial, sans-serif;
}

header {
    background-color: #020617;
    color: white;
}

.container {
    background-color: #0f172a;
    color: white;
}

table {
    width: 100%;
    border-collapse: collapse;
    background-color: #1e293b;
    color: white;
}

th {
    background-color: #2563eb;
    color: white;
    padding: 12px;
}

td {
    padding: 12px;
    border: 1px solid #475569;
}

tr:hover {
    background-color: #334155;
}

a {
    color: #38bdf8;
}
</style>
<link rel="stylesheet" href="style.css">
</head>

<body class="has-sidebar">

<?php include 'sidebar.php'; ?>

<div class="container">

    <h2>Library Book Records</h2>

    <a class="back" href="dashboard.php">
        ← Back to Dashboard
    </a>

    <table>

        <tr>
            <th>ID</th>
            <th>Book Title</th>
            <th>ISBN</th>
            <th>Category</th>
            <th>Author</th>
            <th>Total Copies</th>
            <th>Available Copies</th>
            <th>action</th>
        </tr>

        <?php if ($result->num_rows > 0): ?>

            <?php while ($book = $result->fetch_assoc()): ?>

                <tr>

                    <td>
                        <?php echo $book['book_id']; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($book['title']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($book['isbn']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($book['category']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($book['author_name']); ?>
                    </td>

                    <td>
                        <?php echo $book['total_copies']; ?>
                    </td>

                    <td class="<?php echo $book['available_copies'] > 0 ? 'available' : 'unavailable'; ?>">
                        <?php echo $book['available_copies']; ?>
                    </td>
<td>
    <a href="edit_book.php?id=<?php echo $book['book_id']; ?>">Edit</a> |
    <a href="delete_book.php?id=<?php echo $book['book_id']; ?>"
       onclick="return confirm('Are you sure?')">Delete</a>
</td>
                </tr>
                <td>
    <a href="edit_book.php?id=<?php echo $book['book_id']; ?>">Edit</a> |
    <a href="delete_book.php?id=<?php echo $book['book_id']; ?>"
       onclick="return confirm('Delete this book?')">Delete</a>
</td>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="7">No books found.</td>
            </tr>

        <?php endif; ?>

    </table>

</div>
</body>
</html>