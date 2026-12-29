<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$message_type = "";
$book_id_value = "";
$student_id_value = "";
$due_date_value = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $book_id_value = trim($_POST['book_id'] ?? '');
    $student_id_value = trim($_POST['student_id'] ?? '');
    $due_date_value = trim($_POST['due_date'] ?? '');
    $posted_token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($posted_token) ||
        !hash_equals($_SESSION['csrf_token'], $posted_token)
    ) {
        $message = "Invalid request. Please refresh the page and try again.";
        $message_type = "error";
    } else {
        $book_id = filter_var(
            $book_id_value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $student_id = filter_var(
            $student_id_value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $due_date = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $due_date_value
        );

        if ($book_id === false || $student_id === false) {
            $message = "Please enter valid Book ID and Student ID numbers.";
            $message_type = "error";
        } elseif (
            $due_date === false ||
            $due_date->format('Y-m-d') !== $due_date_value
        ) {
            $message = "Please enter a valid due date.";
            $message_type = "error";
        } elseif ($due_date < new DateTimeImmutable(date('Y-m-d'))) {
            $message = "The due date cannot be earlier than today.";
            $message_type = "error";
        } else {
            $transaction_started = false;

            try {
                if (!mysqli_begin_transaction($conn)) {
                    throw new RuntimeException("Could not start the issue process.");
                }

                $transaction_started = true;

                // Check that the student exists.
                $sql = "SELECT student_id
                        FROM Students
                        WHERE student_id = ?";

                $stmt = mysqli_prepare($conn, $sql);

                if (!$stmt) {
                    throw new RuntimeException("Could not check the student record.");
                }

                mysqli_stmt_bind_param($stmt, "i", $student_id);

                if (!mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    throw new RuntimeException("Could not check the student record.");
                }

                $student_result = mysqli_stmt_get_result($stmt);

                if ($student_result === false) {
                    mysqli_stmt_close($stmt);
                    throw new RuntimeException("Could not read the student record.");
                }

                $student = mysqli_fetch_assoc($student_result);
                mysqli_free_result($student_result);
                mysqli_stmt_close($stmt);

                if (!$student) {
                    throw new DomainException("Student ID not found.");
                }

                // Lock the book record while checking available copies.
                $sql = "SELECT available_copies
                        FROM Books
                        WHERE book_id = ?
                        FOR UPDATE";

                $stmt = mysqli_prepare($conn, $sql);

                if (!$stmt) {
                    throw new RuntimeException("Could not check the book record.");
                }

                mysqli_stmt_bind_param($stmt, "i", $book_id);

                if (!mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    throw new RuntimeException("Could not check the book record.");
                }

                $book_result = mysqli_stmt_get_result($stmt);

                if ($book_result === false) {
                    mysqli_stmt_close($stmt);
                    throw new RuntimeException("Could not read the book record.");
                }

                $book = mysqli_fetch_assoc($book_result);
                mysqli_free_result($book_result);
                mysqli_stmt_close($stmt);

                if (!$book) {
                    throw new DomainException("Book ID not found.");
                }

                if ((int) $book['available_copies'] < 1) {
                    throw new DomainException("This book is not currently available.");
                }

                $issue_date = date('Y-m-d');
                $due_date_string = $due_date->format('Y-m-d');

                // Add the issue record.
                $sql = "INSERT INTO Book_Issues
                            (book_id, student_id, issue_date, due_date, status)
                        VALUES (?, ?, ?, ?, 'Issued')";

                $stmt = mysqli_prepare($conn, $sql);

                if (!$stmt) {
                    throw new RuntimeException("Could not create the issue record.");
                }

                mysqli_stmt_bind_param(
                    $stmt,
                    "iiss",
                    $book_id,
                    $student_id,
                    $issue_date,
                    $due_date_string
                );

                if (!mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    throw new RuntimeException("Could not create the issue record.");
                }

                $new_issue_id = (int) mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);

                // Reduce available copies in the same transaction.
                $sql = "UPDATE Books
                        SET available_copies = available_copies - 1
                        WHERE book_id = ?
                        AND available_copies > 0";

                $stmt = mysqli_prepare($conn, $sql);

                if (!$stmt) {
                    throw new RuntimeException("Could not update book availability.");
                }

                mysqli_stmt_bind_param($stmt, "i", $book_id);

                if (!mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    throw new RuntimeException("Could not update book availability.");
                }

                if (mysqli_stmt_affected_rows($stmt) !== 1) {
                    mysqli_stmt_close($stmt);
                    throw new RuntimeException("Could not update book availability.");
                }

                mysqli_stmt_close($stmt);

                if (!mysqli_commit($conn)) {
                    throw new RuntimeException("Could not save the issue.");
                }

                $transaction_started = false;
                $message = "Book issued successfully! Issue ID: " . $new_issue_id;
                $message_type = "success";

                $book_id_value = "";
                $student_id_value = "";
                $due_date_value = "";
            } catch (Throwable $e) {
                if ($transaction_started) {
                    try {
                        mysqli_rollback($conn);
                    } catch (Throwable $rollback_error) {
                        error_log("Issue rollback error: " . $rollback_error->getMessage());
                    }
                }

                if ($e instanceof DomainException) {
                    $message = $e->getMessage();
                } else {
                    error_log("Issue book error: " . $e->getMessage());
                    $message = "The book could not be issued. No changes were saved.";
                }

                $message_type = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Issue Book - Library Management System</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="has-sidebar">

<?php include 'sidebar.php'; ?>

<div class="container">
    <h2>Issue Book</h2>

    <div class="card">
        <?php if ($message !== ""): ?>
            <p class="<?php echo htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </p>
        <?php endif; ?>

        <form method="POST" action="">
            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
            >

            <label for="book_id">Book ID</label>
            <input
                type="number"
                id="book_id"
                name="book_id"
                min="1"
                value="<?php echo htmlspecialchars($book_id_value, ENT_QUOTES, 'UTF-8'); ?>"
                required
            >

            <label for="student_id">Student ID</label>
            <input
                type="number"
                id="student_id"
                name="student_id"
                min="1"
                value="<?php echo htmlspecialchars($student_id_value, ENT_QUOTES, 'UTF-8'); ?>"
                required
            >

            <label for="due_date">Due Date</label>
            <input
                type="date"
                id="due_date"
                name="due_date"
                min="<?php echo date('Y-m-d'); ?>"
                value="<?php echo htmlspecialchars($due_date_value, ENT_QUOTES, 'UTF-8'); ?>"
                required
            >

            <button type="submit">Issue Book</button>
        </form>
    </div>
</div>

</body>
</html>