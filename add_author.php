
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$message = "";
$message_type = "";

if (isset($_POST['add_author'])) {

    $author_name = trim($_POST['author_name']);
    $email = trim($_POST['email']);
    $country = trim($_POST['country']);

    if ($author_name === '') {
        $message = "Author name is required!";
        $message_type = "error";

    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address!";
        $message_type = "error";

    } else {

        $sql = "INSERT INTO Authors (author_name, email, country)
                VALUES (?, ?, ?)";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            die("Database error: " . $conn->error);
        }

        $stmt->bind_param("sss", $author_name, $email, $country);

        if ($stmt->execute()) {
            $message = "Author added successfully!";
            $message_type = "success";
        } else {
            $message = "Error: " . $stmt->error;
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
    <title>Add Author - Library Management System</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="has-sidebar">

<?php include 'sidebar.php'; ?>

<div class="container">

    <h2>Add New Author</h2>

    <?php if ($message !== ""): ?>
        <p class="<?php echo htmlspecialchars($message_type); ?>">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <label>Author Name</label>
        <input
            type="text"
            name="author_name"
            placeholder="Enter Author Name"
            required
        >

        <label>Email Address</label>
        <input
            type="email"
            name="email"
            placeholder="Enter Email Address"
        >

        <label>Country</label>
        <input
            type="text"
            name="country"
            placeholder="Enter Country"
        >

        <button type="submit" name="add_author">
            Add Author
        </button>

    </form>

</div>

</body>
</html>
