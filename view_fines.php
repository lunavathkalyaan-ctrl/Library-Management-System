<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";

// Update payment status
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_status'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request. Please refresh the page.");
    }

    $fine_id = intval($_POST['fine_id']);
    $new_status = $_POST['new_status'];

    if ($fine_id <= 0 || !in_array($new_status, ['Paid', 'Unpaid'], true)) {
        $message = "Invalid fine details.";
    } else {

        $sql = "UPDATE Fine
                SET payment_status = ?
                WHERE fine_id = ?";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "si",
            $new_status,
            $fine_id
        );

        if (mysqli_stmt_execute($stmt)) {
            $message = "Payment status updated successfully!";
        } else {
            $message = "Unable to update payment status.";
        }

        mysqli_stmt_close($stmt);
    }
}

// Fetch fine details
$sql = "SELECT
            f.fine_id,
            f.issue_id,
            s.student_name,
            b.title,
            f.fine_amount,
            f.fine_date,
            f.payment_status
        FROM Fine f
        JOIN Book_Issues bi ON f.issue_id = bi.issue_id
        JOIN Students s ON bi.student_id = s.student_id
        JOIN Books b ON bi.book_id = b.book_id
        ORDER BY f.fine_id DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Database Error: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Fine Payment Management</title>

<style>

body {
    font-family: Arial, sans-serif;
    background: #f2f4f8;
    margin: 0;
    padding: 25px;
}

.container {
    background: white;
    padding: 20px;
    border-radius: 10px;
    overflow-x: auto;
}

h2 {
    text-align: center;
    color: #263b5e;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

th, td {
    padding: 12px;
    border: 1px solid #ddd;
    text-align: center;
}

th {
    background: #1769aa;
    color: white;
}

tr:nth-child(even) {
    background: #f2f2f2;
}

.paid {
    color: green;
    font-weight: bold;
}

.unpaid {
    color: red;
    font-weight: bold;
}

button {
    padding: 8px 12px;
    border: none;
    border-radius: 5px;
    color: white;
    cursor: pointer;
}

.paid-button {
    background: #dc3545;
}

.unpaid-button {
    background: #198754;
}

.message {
    text-align: center;
    padding: 12px;
    background: #d4edda;
    color: #155724;
    border-radius: 5px;
}

.back {
    display: inline-block;
    margin-top: 20px;
    padding: 10px 18px;
    background: #1769aa;
    color: white;
    text-decoration: none;
    border-radius: 5px;
}

</style>

</head>

<body>

<div class="container">

<h2>Fine Payment Management</h2>

<?php if ($message != ""): ?>
    <p class="message">
        <?php echo htmlspecialchars($message); ?>
    </p>
<?php endif; ?>

<table>

<tr>
    <th>Fine ID</th>
    <th>Issue ID</th>
    <th>Student Name</th>
    <th>Book Title</th>
    <th>Fine Amount</th>
    <th>Fine Date</th>
    <th>Payment Status</th>
    <th>Action</th>
</tr>

<?php if (mysqli_num_rows($result) > 0): ?>

<?php while ($row = mysqli_fetch_assoc($result)): ?>

<tr>

<td><?php echo htmlspecialchars($row['fine_id']); ?></td>

<td><?php echo htmlspecialchars($row['issue_id']); ?></td>

<td><?php echo htmlspecialchars($row['student_name']); ?></td>

<td><?php echo htmlspecialchars($row['title']); ?></td>

<td>
₹<?php echo number_format((float)$row['fine_amount'], 2); ?>
</td>

<td><?php echo htmlspecialchars($row['fine_date']); ?></td>

<td class="<?php echo $row['payment_status'] === 'Paid' ? 'paid' : 'unpaid'; ?>">
<?php echo htmlspecialchars($row['payment_status']); ?>
</td>

<td>

<form method="POST">

<input type="hidden" name="csrf_token"
value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

<input type="hidden" name="fine_id"
value="<?php echo (int)$row['fine_id']; ?>">

<?php if ($row['payment_status'] === 'Unpaid'): ?>

    <input type="hidden" name="new_status" value="Paid">

    <button type="submit" name="update_status"
    class="unpaid-button">
        Mark Paid
    </button>

<?php else: ?>

    <input type="hidden" name="new_status" value="Unpaid">

    <button type="submit" name="update_status"
    class="paid-button">
        Mark Unpaid
    </button>

<?php endif; ?>

</form>

</td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
<td colspan="8">No fine records found.</td>
</tr>

<?php endif; ?>

</table>

<a href="dashboard.php" class="back">
Back to Dashboard
</a>

</div>

</body>
</html>

<?php
mysqli_free_result($result);
?>