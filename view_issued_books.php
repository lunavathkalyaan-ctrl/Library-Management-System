<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once "db.php";

// Fetch issued book records
$sql = "SELECT
            bi.issue_id,
            bi.book_id,
            bi.student_id,
            b.title,
            s.student_name,
            bi.issue_date,
            bi.due_date,
            bi.return_date,
            bi.status
        FROM Book_Issues bi
        INNER JOIN Books b ON bi.book_id = b.book_id
        INNER JOIN Students s ON bi.student_id = s.student_id
        ORDER BY bi.issue_id DESC";

$result = $conn->query($sql);

if (!$result) {
    die("Database error: " . htmlspecialchars($conn->error));
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Issued Books</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f2f2;
            padding: 20px;
        }

        h2 {
            text-align: center;
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: center;
        }

        th {
            background: #333;
            color: white;
        }

        tr:nth-child(even) {
            background: #f9f9f9;
        }

        a {
            display: inline-block;
            margin-top: 20px;
            text-decoration: none;
            background: #333;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
        }
    </style>
</head>

<body>

<h2>Library Management System</h2>
<h2>View Issued Books</h2>

<table>
    <tr>
        <th>Issue ID</th>
        <th>Book ID</th>
        <th>Book Title</th>
        <th>Student ID</th>
        <th>Student Name</th>
        <th>Issue Date</th>
        <th>Due Date</th>
        <th>Return Date</th>
        <th>Status</th>
    </tr>

    <?php if ($result->num_rows > 0) { ?>

        <?php while ($row = $result->fetch_assoc()) { ?>

            <tr>
                <td><?php echo htmlspecialchars($row['issue_id']); ?></td>
                <td><?php echo htmlspecialchars($row['book_id']); ?></td>
                <td><?php echo htmlspecialchars($row['title']); ?></td>
                <td><?php echo htmlspecialchars($row['student_id']); ?></td>
                <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                <td><?php echo htmlspecialchars($row['issue_date']); ?></td>
                <td><?php echo htmlspecialchars($row['due_date']); ?></td>
                <td>
                    <?php
                    echo $row['return_date']
                        ? htmlspecialchars($row['return_date'])
                        : "Not Returned";
                    ?>
                </td>
                <td><?php echo htmlspecialchars($row['status']); ?></td>
            </tr>

        <?php } ?>

    <?php } else { ?>

        <tr>
            <td colspan="9">No issued books found.</td>
        </tr>

    <?php } ?>

</table>

<a href="dashboard.php">Back to Dashboard</a>

</body>
</html>