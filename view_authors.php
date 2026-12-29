```php
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$sql = "SELECT * FROM Authors ORDER BY author_id DESC";

$result = $conn->query($sql);

if (!$result) {
    die("Database Error: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View Authors - Library Management System</title>

    <link rel="stylesheet" href="style.css">
</head>

<body class="has-sidebar">

<?php include 'sidebar.php'; ?>

<div class="container">

    <h2>Registered Authors</h2>

    <table>

        <tr>
            <th>Author ID</th>
            <th>Author Name</th>
            <th>Email</th>
            <th>Country</th>
            <th>Action</th>
        </tr>

        <?php if ($result->num_rows > 0) { ?>

            <?php while ($row = $result->fetch_assoc()) { ?>

                <tr>

                    <td>
                        <?php echo htmlspecialchars($row['author_id']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['author_name']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['email'] ?? ''); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['country'] ?? ''); ?>
                    </td>

                    <td>

                        <a href="edit_author.php?id=<?php echo (int)$row['author_id']; ?>">
                            <button type="button">Edit</button>
                        </a>

                        <form method="POST"
                              action="delete_author.php"
                              style="display:inline;"
                              onsubmit="return confirm('Are you sure you want to delete this author?');">

                            <input type="hidden"
                                   name="author_id"
                                   value="<?php echo (int)$row['author_id']; ?>">

                            <button type="submit"
                                    style="background-color:#dc2626;">
                                Delete
                            </button>

                        </form>

                    </td>

                </tr>

            <?php } ?>

        <?php } else { ?>

            <tr>
                <td colspan="5" class="empty">
                    No authors found.
                </td>
            </tr>

        <?php } ?>

    </table>

</div>

</body>
</html>
```