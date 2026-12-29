<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');

// Get all categories
$category_sql = "SELECT DISTINCT category
                 FROM Books
                 WHERE category IS NOT NULL
                 AND category != ''
                 ORDER BY category";

$category_result = mysqli_query($conn, $category_sql);

if (!$category_result) {
    die("Database error: " . mysqli_error($conn));
}

// Search and filter books
$sql = "SELECT b.book_id, b.title, b.isbn,
               b.category, b.total_copies,
               b.available_copies, a.author_name
        FROM Books b
        LEFT JOIN Authors a ON b.author_id = a.author_id
        WHERE 1=1";

$types = "";
$params = [];

if ($search !== '') {
    $sql .= " AND (b.title LIKE ? OR b.isbn LIKE ?
                   OR a.author_name LIKE ?)";
    $keyword = "%" . $search . "%";

    $types .= "sss";
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

if ($category !== '') {
    $sql .= " AND b.category = ?";
    $types .= "s";
    $params[] = $category;
}

$sql .= " ORDER BY b.title ASC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database error: " . mysqli_error($conn));
}

if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Search Books</title>

<style>

body {
    font-family: Arial, sans-serif;
    background: #f2f4f8;
    padding: 25px;
}

.container {
    max-width: 1100px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
}

h2 {
    text-align: center;
    color: #263b5e;
}

form {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin: 25px 0;
}

input, select {
    padding: 11px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

input {
    flex: 2;
    min-width: 180px;
}

select {
    flex: 1;
    min-width: 150px;
}

button {
    padding: 11px 20px;
    background: #1769aa;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

table {
    width: 100%;
    border-collapse: collapse;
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

.back {
    display: inline-block;
    margin-top: 20px;
    padding: 10px 18px;
    background: #263b5e;
    color: white;
    text-decoration: none;
    border-radius: 5px;
}

</style>

</head>

<body>

<div class="container">

<h2>Search and Filter Books</h2>

<form method="GET">

<input
    type="text"
    name="search"
    placeholder="Search title, ISBN or author"
    value="<?php echo htmlspecialchars($search); ?>"
>

<select name="category">

<option value="">All Categories</option>

<?php while ($cat = mysqli_fetch_assoc($category_result)): ?>

<option
    value="<?php echo htmlspecialchars($cat['category']); ?>"
    <?php echo $category === $cat['category'] ? 'selected' : ''; ?>
>
<?php echo htmlspecialchars($cat['category']); ?>
</option>

<?php endwhile; ?>

</select>

<button type="submit">Search</button>

<a href="search_books.php">
<button type="button">Reset</button>
</a>

</form>

<h3>Book Search Results</h3>

<div style="overflow-x:auto;">

<table>

<tr>
    <th>Book ID</th>
    <th>Book Title</th>
    <th>ISBN</th>
    <th>Category</th>
    <th>Author</th>
    <th>Total Copies</th>
    <th>Available Copies</th>
</tr>

<?php if (mysqli_num_rows($result) > 0): ?>

<?php while ($row = mysqli_fetch_assoc($result)): ?>

<tr>

<td><?php echo htmlspecialchars($row['book_id']); ?></td>

<td><?php echo htmlspecialchars($row['title']); ?></td>

<td><?php echo htmlspecialchars($row['isbn']); ?></td>

<td><?php echo htmlspecialchars($row['category']); ?></td>

<td><?php echo htmlspecialchars($row['author_name'] ?? 'Not assigned'); ?></td>

<td><?php echo htmlspecialchars($row['total_copies']); ?></td>

<td><?php echo htmlspecialchars($row['available_copies']); ?></td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
    <td colspan="7">No books found.</td>
</tr>

<?php endif; ?>

</table>

</div>

<a href="dashboard.php" class="back">
Back to Dashboard
</a>

</div>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
mysqli_free_result($result);
mysqli_free_result($category_result);
?>