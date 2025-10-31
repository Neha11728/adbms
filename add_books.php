<?php
session_start();
$conn = new mysqli("localhost", "root", "", "library_db");

// ✅ Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ✅ Normalize role (case-insensitive)
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$user = $_SESSION['user'];
$role = strtolower($user['role']); // convert to lowercase
$name = $user['name'];

// ✅ Only admin, teacher, or librarian can access
if (!in_array($role, ['admin', 'teacher', 'librarian'])) {
    echo "<h2 style='color:red;text-align:center;margin-top:20%;'>Access Denied! Only Admin, Teacher, or Librarian can manage books.</h2>";
    exit;
}

// ✅ Add Book
if (isset($_POST['add'])) {
    $title = $_POST['title'];
    $author = $_POST['author'];
    $quantity = $_POST['quantity'];
    $price = $_POST['price'];

    $stmt = $conn->prepare("INSERT INTO books (title, author, quantity, price, added_by) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssids", $title, $author, $quantity, $price, $name);
    $stmt->execute();
    $stmt->close();

    header("Location: add_books.php");
    exit;
}

// ✅ Update Book
if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $title = $_POST['title'];
    $author = $_POST['author'];
    $quantity = $_POST['quantity'];
    $price = $_POST['price'];

    $stmt = $conn->prepare("UPDATE books SET title=?, author=?, quantity=?, price=? WHERE id=?");
    $stmt->bind_param("ssidi", $title, $author, $quantity, $price, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: add_books.php");
    exit;
}

// ✅ Delete Book
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM books WHERE id=$id");
    header("Location: add_books.php");
    exit;
}

// ✅ Fetch Books
$result = $conn->query("SELECT * FROM books ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Library Book Management</title>
    <style>
        body {
            font-family: "Segoe UI", sans-serif;
            background: linear-gradient(135deg, #a8edea, #fed6e3);
            color: #333;
            text-align: center;
            padding: 30px;
            animation: fadeIn 1s ease;
        }

        h2 {
            color: #222;
            margin-bottom: 20px;
            text-shadow: 1px 1px 3px #fff;
        }

        form {
            background: white;
            padding: 20px;
            width: 55%;
            margin: auto;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            animation: slideIn 0.8s ease;
        }

        input[type="text"], input[type="number"] {
            width: 90%;
            padding: 10px;
            margin: 10px 0;
            border-radius: 8px;
            border: 1px solid #ccc;
        }

        button {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.3s;
        }
        button:hover {
            background: #0056b3;
            transform: scale(1.05);
        }

        table {
            width: 90%;
            margin: 30px auto;
            border-collapse: collapse;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            animation: fadeUp 1s ease;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: center;
        }

        th {
            background: #007bff;
            color: white;
            text-transform: uppercase;
        }

        tr:hover {
            background: #f1f1f1;
            transition: 0.3s;
        }

        .edit-btn {
            background: #28a745;
        }
        .delete-btn {
            background: #dc3545;
        }
        .edit-btn:hover {
            background: #218838;
        }
        .delete-btn:hover {
            background: #c82333;
        }

        @keyframes fadeIn {
            from {opacity: 0;}
            to {opacity: 1;}
        }
        @keyframes slideIn {
            from {transform: translateY(-30px); opacity: 0;}
            to {transform: translateY(0); opacity: 1;}
        }
        @keyframes fadeUp {
            from {transform: translateY(30px); opacity: 0;}
            to {transform: translateY(0); opacity: 1;}
        }

        .logout {
            position: absolute;
            top: 20px;
            right: 30px;
            color: #fff;
            background: #ff6b6b;
            padding: 8px 15px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
        }
        .logout:hover {
            background: #e63946;
        }
    </style>
</head>
<body>

<a href="dashboard.php" class="logout">⬅ Back</a>

<h2>📚 Add New Book</h2>
<form method="POST">
    <input type="text" name="title" placeholder="Book Title" required><br>
    <input type="text" name="author" placeholder="Author Name" required><br>
    <input type="number" name="quantity" placeholder="Quantity" required><br>
    <input type="number" step="0.01" name="price" placeholder="Price (₹)" required><br>
    <button type="submit" name="add">➕ Add Book</button>
</form>

<h2>📖 All Books</h2>
<table>
    <tr>
        <th>ID</th>
        <th>Title</th>
        <th>Author</th>
        <th>Quantity</th>
        <th>Price</th>
        <th>Added By</th>
        <th>Created At</th>
        <th>Actions</th>
    </tr>

    <?php while ($row = $result->fetch_assoc()): ?>
    <tr>
        <form method="POST">
            <td><?= $row['id']; ?></td>
            <td><input type="text" name="title" value="<?= htmlspecialchars($row['title']); ?>" required></td>
            <td><input type="text" name="author" value="<?= htmlspecialchars($row['author']); ?>" required></td>
            <td><input type="number" name="quantity" value="<?= $row['quantity']; ?>" required></td>
            <td><input type="number" step="0.01" name="price" value="<?= $row['price']; ?>" required></td>
            <td><?= htmlspecialchars($row['added_by']); ?></td>
            <td><?= $row['created_at']; ?></td>
            <td>
                <input type="hidden" name="id" value="<?= $row['id']; ?>">
                <button type="submit" name="update" class="edit-btn">Edit</button>
                <a href="?delete=<?= $row['id']; ?>" class="delete-btn" onclick="return confirm('Delete this book?');">Delete</a>
            </td>
        </form>
    </tr>
    <?php endwhile; ?>
</table>

</body>
</html>
