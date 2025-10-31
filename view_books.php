<?php
session_start();

// ✅ Redirect if not logged in
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$user = $_SESSION['user'];
$role = strtolower($user['role']);

// ✅ Database connection
$conn = new mysqli("localhost", "root", "", "library_db");
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// ✅ Search Functionality
$search = "";
if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
    $books = $conn->query("SELECT * FROM books WHERE title LIKE '%$search%' OR author LIKE '%$search%' ORDER BY created_at DESC");
} else {
    $books = $conn->query("SELECT * FROM books ORDER BY created_at DESC");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Books | Library</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
body {
    font-family: "Poppins", sans-serif;
    background: linear-gradient(to right, #243B55, #141E30);
    margin: 0;
    color: #fff;
    display: flex;
    flex-direction: column;
    align-items: center;
}
.container {
    background: rgba(255,255,255,0.1);
    width: 90%;
    max-width: 900px;
    margin-top: 40px;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 0 15px rgba(0,0,0,0.4);
    backdrop-filter: blur(8px);
    animation: fadeIn 0.8s ease-in-out;
}
@keyframes fadeIn {
    from {opacity:0; transform:translateY(30px);}
    to {opacity:1; transform:translateY(0);}
}
h2 {
    text-align: center;
    margin-bottom: 15px;
    color: #fff;
}
.search-bar {
    text-align: center;
    margin-bottom: 20px;
}
input[type="text"] {
    width: 70%;
    padding: 10px;
    border-radius: 6px;
    border: none;
    outline: none;
    background: #ffffffcc;
    font-size: 16px;
}
button {
    padding: 10px 16px;
    background: #6e72fc;
    border: none;
    color: white;
    font-size: 15px;
    font-weight: bold;
    border-radius: 6px;
    cursor: pointer;
    transition: 0.3s;
}
button:hover { background: #8690fa; transform: translateY(-3px); }
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    background: #ffffffdd;
    color: #000;
    border-radius: 10px;
    overflow: hidden;
}
th, td {
    padding: 10px;
    border-bottom: 1px solid #ccc;
    text-align: center;
}
th {
    background: #6e72fc;
    color: #fff;
}
tr:hover { background: #e6e6ff; transition: 0.2s; }
.logout {
    position: absolute;
    right: 20px;
    top: 20px;
    background: red;
    color: #fff;
    padding: 8px 16px;
    text-decoration: none;
    border-radius: 6px;
}
.logout:hover { background: #cc0000; }
.no-data {
    text-align: center;
    padding: 15px;
    color: #555;
}
</style>
</head>
<body>

<a href="dashboard.php" class="logout">⬅ Back</a>

<div class="container">
    <h2>📚 All Library Books</h2>

    <div class="search-bar">
        <form method="GET">
            <input type="text" name="search" placeholder="Search by title or author..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit">🔍 Search</button>
        </form>
    </div>

    <table>
        <tr>
            <th>ID</th>
            <th>Book Title</th>
            <th>Author</th>
            <th>Quantity</th>
            <th>Price (₹)</th>
            <th>Added By</th>
            <th>Added On</th>
        </tr>
        <?php if ($books->num_rows > 0): ?>
            <?php while($b = $books->fetch_assoc()): ?>
            <tr>
                <td><?= $b['id'] ?></td>
                <td><?= htmlspecialchars($b['title']) ?></td>
                <td><?= htmlspecialchars($b['author']) ?></td>
                <td><?= $b['quantity'] ?></td>
                <td><?= $b['price'] ?></td>
                <td><?= htmlspecialchars($b['added_by']) ?></td>
                <td><?= $b['created_at'] ?></td>
            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="7" class="no-data">📭 No books found.</td></tr>
        <?php endif; ?>
    </table>
</div>

</body>
</html>
