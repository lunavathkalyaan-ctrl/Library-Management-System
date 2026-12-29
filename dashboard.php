<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$admin_name = $_SESSION['admin_name'] ?? 'Admin';

$sql = "SELECT
            (SELECT COUNT(*) FROM Books) AS total_books,
            (SELECT COALESCE(SUM(available_copies), 0) FROM Books) AS available_copies,
            (SELECT COUNT(*) FROM Students) AS total_students,
            (SELECT COUNT(*) FROM Authors) AS total_authors,
            (SELECT COUNT(*) FROM Book_Issues
             WHERE status = 'Issued') AS issued_books,
            (SELECT COUNT(*) FROM Book_Issues
             WHERE status = 'Returned') AS returned_books,
            (SELECT COUNT(*) FROM Book_Issues
             WHERE status = 'Issued'
             AND due_date >= CURDATE()) AS pending_returns,
            (SELECT COUNT(*) FROM Book_Issues
             WHERE status = 'Issued'
             AND due_date < CURDATE()) AS overdue_returns,
            (SELECT COALESCE(SUM(fine_amount), 0)
             FROM Fine
             WHERE payment_status = 'Unpaid') AS unpaid_fines";

$result = $conn->query($sql);
$dashboard_error = false;

$stats = [
    'total_books' => 0,
    'available_copies' => 0,
    'total_students' => 0,
    'total_authors' => 0,
    'issued_books' => 0,
    'returned_books' => 0,
    'pending_returns' => 0,
    'overdue_returns' => 0,
    'unpaid_fines' => 0
];

if ($result) {
    $stats = $result->fetch_assoc();
    $result->free();
} else {
    $dashboard_error = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Library Management System</title>
    <link rel="stylesheet" href="style.css">

    <style>
        .stat-value {
            color: #a78bfa;
            font-size: 30px;
            margin: 8px 0 0;
        }

        .dashboard-link {
            display: block;
            color: inherit;
            text-decoration: none;
        }

        .dashboard-link p {
            color: #bdbdc8;
            margin-top: 8px;
            line-height: 1.5;
        }

        .dashboard-link h3 {
            color: #c4b5fd;
            margin-bottom: 0;
        }
    </style>
</head>

<body class="has-sidebar">

<?php include 'sidebar.php'; ?>

<div class="container">
    <h2>Admin Dashboard</h2>

    <div class="card">
        <p>
            Welcome,
            <?php echo htmlspecialchars($admin_name, ENT_QUOTES, 'UTF-8'); ?>!
        </p>
    </div>

    <?php if ($dashboard_error): ?>
        <p class="error">Dashboard information could not be loaded.</p>
    <?php else: ?>
        <div class="dashboard-grid">
            <div class="card">
                <h3>Total Books</h3>
                <p class="stat-value"><?php echo (int) $stats['total_books']; ?></p>
            </div>

            <div class="card">
                <h3>Available Copies</h3>
                <p class="stat-value"><?php echo (int) $stats['available_copies']; ?></p>
            </div>

            <div class="card">
                <h3>Total Students</h3>
                <p class="stat-value"><?php echo (int) $stats['total_students']; ?></p>
            </div>

            <div class="card">
                <h3>Total Authors</h3>
                <p class="stat-value"><?php echo (int) $stats['total_authors']; ?></p>
            </div>

            <div class="card">
                <h3>Currently Issued</h3>
                <p class="stat-value"><?php echo (int) $stats['issued_books']; ?></p>
            </div>

            <div class="card">
                <h3>Returned Books</h3>
                <p class="stat-value"><?php echo (int) $stats['returned_books']; ?></p>
            </div>

            <div class="card">
                <h3>Pending Returns</h3>
                <p class="stat-value"><?php echo (int) $stats['pending_returns']; ?></p>
            </div>

            <div class="card">
                <h3>Overdue Returns</h3>
                <p class="stat-value"><?php echo (int) $stats['overdue_returns']; ?></p>
            </div>

            <div class="card">
                <h3>Unpaid Fines</h3>
                <p class="stat-value">
                    ₹<?php echo number_format((float) $stats['unpaid_fines'], 2); ?>
                </p>
            </div>
        </div>
    <?php endif; ?>

    <h2>Management Pages</h2>

    <div class="dashboard-grid">
        <a class="card dashboard-link" href="add_book.php">
            <h3>Add Book</h3>
            <p>Add a new book to the library.</p>
        </a>

        <a class="card dashboard-link" href="view_books.php">
            <h3>View Books</h3>
            <p>View and manage library books.</p>
        </a>

        <a class="card dashboard-link" href="search_books.php">
            <h3>Search Books</h3>
            <p>Search the library book collection.</p>
        </a>

        <a class="card dashboard-link" href="add_student.php">
            <h3>Add Student</h3>
            <p>Register a new student.</p>
        </a>

        <a class="card dashboard-link" href="view_students.php">
            <h3>View Students</h3>
            <p>View registered students.</p>
        </a>

        <a class="card dashboard-link" href="add_author.php">
            <h3>Add Author</h3>
            <p>Add a new author.</p>
        </a>

        <a class="card dashboard-link" href="view_authors.php">
            <h3>View Authors</h3>
            <p>View and manage authors.</p>
        </a>

        <a class="card dashboard-link" href="issue_book.php">
            <h3>Issue Book</h3>
            <p>Issue a book to a student.</p>
        </a>

        <a class="card dashboard-link" href="view_issued_books.php">
            <h3>View Issued Books</h3>
            <p>View issued and returned books.</p>
        </a>

        <a class="card dashboard-link" href="return_book.php">
            <h3>Return Book</h3>
            <p>Record a book return.</p>
        </a>

        <a class="card dashboard-link" href="fine_management.php">
            <h3>Fine Management</h3>
            <p>View fines and update payment status.</p>
        </a>
    </div>
</div>

</body>
</html>