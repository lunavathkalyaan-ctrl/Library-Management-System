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

// Update a fine's payment status.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($posted_token) ||
        !hash_equals($_SESSION['csrf_token'], $posted_token)
    ) {
        $message = "Invalid request. Please refresh the page and try again.";
        $message_type = "error";
    } else {
        $fine_id = filter_var(
            $_POST['fine_id'] ?? '',
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $new_status = $_POST['new_status'] ?? '';

        if (
            $fine_id === false ||
            !in_array($new_status, ['Paid', 'Unpaid'], true)
        ) {
            $message = "Invalid fine details.";
            $message_type = "error";
        } else {
            $sql = "UPDATE Fine
                    SET payment_status = ?
                    WHERE fine_id = ?";

            $stmt = mysqli_prepare($conn, $sql);

            if (!$stmt) {
                $message = "Could not update the payment status.";
                $message_type = "error";
            } else {
                mysqli_stmt_bind_param($stmt, "si", $new_status, $fine_id);

                if (
                    mysqli_stmt_execute($stmt) &&
                    mysqli_stmt_affected_rows($stmt) === 1
                ) {
                    $message = "Payment status updated successfully.";
                    $message_type = "success";
                } else {
                    $message = "No fine record was changed. Please refresh and try again.";
                    $message_type = "error";
                }

                mysqli_stmt_close($stmt);
            }
        }
    }
}

// Load fine records.
$sql = "SELECT
            f.fine_id,
            f.issue_id,
            s.student_name,
            b.title,
            f.fine_amount,
            f.fine_date,
            f.payment_status
        FROM Fine f
        INNER JOIN Book_Issues bi ON f.issue_id = bi.issue_id
        INNER JOIN Students s ON bi.student_id = s.student_id
        INNER JOIN Books b ON bi.book_id = b.book_id
        ORDER BY f.fine_id DESC";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fine Management - Library Management System</title>
    <link rel="stylesheet" href="style.css">

    <style>
        .fine-status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 8px;
            font-weight: bold;
        }

        .fine-status.paid {
            background: #123522;
            color: #86efac;
        }

        .fine-status.unpaid {
            background: #451a1a;
            color: #fca5a5;
        }

        .table-card {
            overflow-x: auto;
        }
    </style>
</head>

<body class="has-sidebar">

<?php include 'sidebar.php'; ?>

<div class="container">
    <h2>Fine Management</h2>

    <div class="card">
        <?php if ($message !== ""): ?>
            <p class="<?php echo htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </p>
        <?php endif; ?>

        <?php if (!$result): ?>
            <p class="error">Fine records could not be loaded.</p>
        <?php else: ?>
            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Fine ID</th>
                            <th>Issue ID</th>
                            <th>Student</th>
                            <th>Book</th>
                            <th>Fine Amount</th>
                            <th>Fine Date</th>
                            <th>Payment Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <?php
                                $is_paid = $row['payment_status'] === 'Paid';
                                $status_class = $is_paid ? 'paid' : 'unpaid';
                                $next_status = $is_paid ? 'Unpaid' : 'Paid';
                                $button_text = $is_paid ? 'Mark Unpaid' : 'Mark Paid';
                                ?>

                                <tr>
                                    <td>
                                        <?php echo (int) $row['fine_id']; ?>
                                    </td>
                                    <td>
                                        <?php echo (int) $row['issue_id']; ?>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($row['student_name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                    <td>
                                        Rs. <?php echo number_format((float) $row['fine_amount'], 2); ?>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($row['fine_date'], ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                    <td>
                                        <span class="fine-status <?php echo $status_class; ?>">
                                            <?php echo htmlspecialchars($row['payment_status'], ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" action="">
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
                                            >
                                            <input
                                                type="hidden"
                                                name="fine_id"
                                                value="<?php echo (int) $row['fine_id']; ?>"
                                            >
                                            <input
                                                type="hidden"
                                                name="new_status"
                                                value="<?php echo htmlspecialchars($next_status, ENT_QUOTES, 'UTF-8'); ?>"
                                            >
                                            <button type="submit">
                                                <?php echo htmlspecialchars($button_text, ENT_QUOTES, 'UTF-8'); ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8">No fine records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>

<?php
if ($result) {
    mysqli_free_result($result);
}
?>