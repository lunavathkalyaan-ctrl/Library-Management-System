
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$sql = "SELECT * FROM Students ORDER BY student_id DESC";
$result = $conn->query($sql);

if (!$result) {
    die("Error: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Students - Library Management System</title>

    <link rel="stylesheet" href="style.css">
</head>

<body class="has-sidebar">

<?php include 'sidebar.php'; ?>

<div class="container">

    <h2>Registered Students</h2>

    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Department</th>
            <th>Created At</th>
            <th>Action</th>
        </tr>

        <?php if ($result->num_rows > 0) { ?>

            <?php while ($row = $result->fetch_assoc()) { ?>

                <tr>
                    <td><?php echo htmlspecialchars($row['student_id']); ?></td>

                    <td><?php echo htmlspecialchars($row['student_name']); ?></td>

                    <td><?php echo htmlspecialchars($row['email'] ?? ''); ?></td>

                    <td><?php echo htmlspecialchars($row['phone'] ?? ''); ?></td>

                    <td><?php echo htmlspecialchars($row['department'] ?? ''); ?></td>

                    <td><?php echo htmlspecialchars($row['created_at'] ?? ''); ?></td>

                    <td>
                        <form method="POST"
                              action="delete_student.php"
                              onsubmit="return confirm('Are you sure you want to delete this student?');">

                            <input type="hidden"
                                   name="student_id"
                                   value="<?php echo (int)$row['student_id']; ?>">

                            <button type="submit"
                                    style="background:red;color:white;padding:8px;border:0;cursor:pointer;">
                                Delete
                            </button>

                        </form>
                    </td>
                </tr>

            <?php } ?>

        <?php } else { ?>

            <tr>
                <td colspan="7" class="empty">
                    No students found.
                </td>
            </tr>

        <?php } ?>

    </table>

</div>

</body>
</html>
