<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request!");
}

if (
    !isset($_POST['student_id']) ||
    !filter_var($_POST['student_id'], FILTER_VALIDATE_INT)
) {
    die("Invalid student ID!");
}

$student_id = (int) $_POST['student_id'];

// Check whether the student has book issue records
$check = $conn->prepare(
    "SELECT issue_id FROM Book_Issues WHERE student_id = ? LIMIT 1"
);

$check->bind_param("i", $student_id);
$check->execute();

$result = $check->get_result();

if ($result->num_rows > 0) {
    $check->close();
    die("Cannot delete this student because book issue records exist. Preserve the student record for library history.");
}

$check->close();

// Delete student
$sql = "DELETE FROM Students WHERE student_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);

if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {
        header("Location: view_students.php");
        exit();
    } else {
        echo "Student not found!";
    }

} else {
    echo "Error deleting student: " .
         htmlspecialchars($stmt->error);
}

$stmt->close();
?>