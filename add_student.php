
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$message = "";
$message_type = "";

if (isset($_POST['add_student'])) {

    $student_name = trim($_POST['student_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $department = trim($_POST['department']);

    if ($student_name === '') {
        $message = "Student name is required!";
        $message_type = "error";
    } else {

        $sql = "INSERT INTO Students
                (student_name, email, phone, department)
                VALUES (?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            die("Database error: " . $conn->error);
        }

        $stmt->bind_param(
            "ssss",
            $student_name,
            $email,
            $phone,
            $department
        );

        if ($stmt->execute()) {
            $message = "Student added successfully!";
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

    <title>Add Student - Library Management System</title>

    <link rel="stylesheet" href="style.css">
</head>

<body class="has-sidebar">

<?php include 'sidebar.php'; ?>

<div class="container">

    <h2>Add New Student</h2>

    <?php if ($message !== ""): ?>
        <p class="<?php echo htmlspecialchars($message_type); ?>">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <label>Student Name</label>
        <input type="text"
               name="student_name"
               placeholder="Enter Student Name"
               required>

        <label>Email Address</label>
        <input type="email"
               name="email"
               placeholder="Enter Email Address">

        <label>Phone Number</label>
        <input type="text"
               name="phone"
               placeholder="Enter Phone Number">

        <label>Department</label>
        <input type="text"
               name="department"
               placeholder="Enter Department">

        <button type="submit" name="add_student">
            Add Student
        </button>

    </form>

</div>

</body>
</html>
