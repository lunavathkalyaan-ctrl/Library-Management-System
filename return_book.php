<?php
session_start();
include 'db.php';

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";

if (isset($_POST['return_book'])) {

    $issue_id = intval($_POST['issue_id']);

    if ($issue_id <= 0) {
        $message = "Please enter a valid Issue ID.";
        $message_type = "error";
    } else {

        // Start transaction
        mysqli_begin_transaction($conn);

        try {

            // Find issued book and lock the record
            $sql = "SELECT issue_id, book_id, due_date, status
                    FROM Book_Issues
                    WHERE issue_id = ?
                    FOR UPDATE";

            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $issue_id);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $issue = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if (!$issue) {
                throw new Exception("Issue ID not found.");
            }

            if ($issue['status'] !== 'Issued') {
                throw new Exception("This book has already been returned.");
            }

            // Get current date
            $return_date = date('Y-m-d');
            $due_date = $issue['due_date'];

            // Calculate late days
            $late_days = 0;

            if ($return_date > $due_date) {
                $date1 = new DateTime($due_date);
                $date2 = new DateTime($return_date);

                $late_days = $date1->diff($date2)->days;
            }

            // Fine: Rs. 5 per late day
            $fine_amount = $late_days * 5;

            // Update book issue record
            $sql = "UPDATE Book_Issues
                    SET return_date = ?, status = 'Returned'
                    WHERE issue_id = ? AND status = 'Issued'";

            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "si", $return_date, $issue_id);
            mysqli_stmt_execute($stmt);

            if (mysqli_stmt_affected_rows($stmt) !== 1) {
                throw new Exception("Unable to update return record.");
            }

            mysqli_stmt_close($stmt);

            // Increase available copies
            $book_id = $issue['book_id'];

            $sql = "UPDATE Books
                    SET available_copies = available_copies + 1
                    WHERE book_id = ?
                    AND available_copies < total_copies";

            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $book_id);
            mysqli_stmt_execute($stmt);

            if (mysqli_stmt_affected_rows($stmt) !== 1) {
                throw new Exception("Unable to update book availability.");
            }

            mysqli_stmt_close($stmt);

            // Insert fine only if late
            if ($fine_amount > 0) {

                $fine_date = $return_date;
                $payment_status = "Unpaid";

                $sql = "INSERT INTO Fine
                        (issue_id, fine_amount, fine_date, payment_status)
                        VALUES (?, ?, ?, ?)";

                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param(
                    $stmt,
                    "idss",
                    $issue_id,
                    $fine_amount,
                    $fine_date,
                    $payment_status
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }

            // Save all changes
            mysqli_commit($conn);

            $message = "Book returned successfully! ";

            if ($fine_amount > 0) {
                $message .= "Late days: " . $late_days .
                            ". Fine amount: Rs. " . number_format($fine_amount, 2);
            } else {
                $message .= "No fine. Book returned on time.";
            }

            $message_type = "success";

        } catch (Exception $e) {

            mysqli_rollback($conn);

            $message = $e->getMessage();
            $message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Return Book - Library Management System</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f4f8;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 500px;
            margin: 50px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            color: #263b5e;
        }

        label {
            display: block;
            margin-top: 20px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            width: 100%;
            padding: 12px;
            margin-top: 25px;
            background: #1769aa;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background: #104d80;
        }

        .message {
            padding: 12px;
            margin-top: 15px;
            border-radius: 5px;
            text-align: center;
        }

        .success {
            background: #d4edda;
            color: #155724;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
        }

        a {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #1769aa;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Return Book</h2>

    <?php if ($message != ""): ?>
        <div class="message <?php echo htmlspecialchars($message_type); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Enter Issue ID:</label>

        <input
            type="number"
            name="issue_id"
            placeholder="Enter Issue ID"
            min="1"
            required
        >

        <button type="submit" name="return_book">
            Return Book
        </button>

    </form>

    <a href="view_issued_books.php">View Issued Books</a>

    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>