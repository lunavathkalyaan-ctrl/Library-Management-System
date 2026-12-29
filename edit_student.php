<?php
include 'db.php';

$message = "";

// Get student ID from URL
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    die("Invalid student ID!");
}

$student_id = (int) $_GET['id'];

// Update student details
if (isset($_POST['update_student'])) {

    $student_name = trim($_POST['student_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $department = trim($_POST['department']);

    if ($student_name === '') {
        $message = "Student name is required!";
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email!";
    } else {

        $sql = "UPDATE Students
                SET student_name = ?,
                    email = ?,
                    phone = ?,
                    department = ?
                WHERE student_id = ?";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "ssssi",
            $student_name,
            $email,
            $phone,
            $department,
            $student_id
        );

        if ($stmt->execute()) {
            header("Location: view_students.php");
            exit();
        } else {
            $message = "Error updating student: " . $stmt->error;
        }

        $stmt->close();
    }
}

// Get existing student details
$sql = "SELECT * FROM Students WHERE student_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Student not found!");
}

$student = $result->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Student</title>

    <style>
        body {
            font-family: Arial;
            background: #f2f2f2;
            padding: 30px;
        }

        .container {
            background: white;
            width: 400px;
            margin: auto;
            padding: 25px;
            border-radius: 10px;
        }

        h2 {
            text-align: center;
        }

        input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            box-sizing: border-box;
        }

        button {
            width: 100%;
            padding: 12px;
            background: green;
            color: white;
            border: none;
            cursor: pointer;
        }

        .message {
            color: red;
            text-align: center;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Edit Student Details</h2>

    <p class="message">
        <?php echo htmlspecialchars($message); ?>
    </p>

    <form method="POST">

        <input type="text"
               name="student_name"
               value="<?php echo htmlspecialchars($student['student_name']); ?>"
               placeholder="Student Name"
               required>

        <input type="email"
               name="email"
               value="<?php echo htmlspecialchars($student['email'] ?? ''); ?>"
               placeholder="Email">

        <input type="text"
               name="phone"
               value="<?php echo htmlspecialchars($student['phone'] ?? ''); ?>"
               placeholder="Phone">

        <input type="text"
               name="department"
               value="<?php echo htmlspecialchars($student['department'] ?? ''); ?>"
               placeholder="Department">

        <button type="submit" name="update_student">
            Update Student
        </button>

    </form>

</div>

</body>
</html>