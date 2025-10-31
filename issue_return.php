<?php
session_start();
$conn = new mysqli("localhost", "root", "", "library_db");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check login and role
if (!isset($_SESSION['user'])) {
    die("<div style='color:red;text-align:center;'>❌ Access Denied! Please log in first.</div>");
}

$user = $_SESSION['user'];
$role = strtolower($user['role']);

if (!in_array($role, ['librarian', 'student'])) {
    die("<div style='color:red;text-align:center;'>❌ Access Denied! Only Librarian or Student can access this page.</div>");
}

// Handle book issue
if (isset($_POST['issue_book'])) {
    $user_id = intval($_POST['user_id']);
    $book_id = intval($_POST['book_id']);

    $check = $conn->query("SELECT quantity FROM books WHERE id=$book_id");
    $book = $check->fetch_assoc();

    if ($book && $book['quantity'] > 0) {
        $conn->query("INSERT INTO issued_books (user_id, book_id, status) VALUES ($user_id, $book_id, 'Issued')");
        $conn->query("UPDATE books SET quantity = quantity - 1 WHERE id=$book_id");
        $msg = "✅ Book issued successfully!";
    } else {
        $msg = "❌ Book not available!";
    }
}

// Handle return
if (isset($_POST['return_book'])) {
    $issue_id = intval($_POST['issue_id']);
    $book_id = intval($_POST['book_id']);
    $conn->query("UPDATE issued_books SET status='Returned', return_date=NOW() WHERE id=$issue_id");
    $conn->query("UPDATE books SET quantity = quantity + 1 WHERE id=$book_id");
    $msg = "✅ Book returned successfully!";
}

// Fetch approved users for librarian
$users = null;
if ($role == 'librarian') {
    $users = $conn->query("SELECT id, name, role FROM users WHERE status='approved'");
}

// For student, auto select their user id
$selected_user_id = ($role == 'student') ? $user['id'] : null;
$selected_user = null;
$available_books = [];
$issued_records = [];

// Search user (Librarian only)
if (isset($_POST['search_user']) && $role == 'librarian') {
    $selected_user_id = intval($_POST['user_id']);
}

// Fetch selected user
if ($selected_user_id) {
    $selected_user = $conn->query("SELECT * FROM users WHERE id=$selected_user_id")->fetch_assoc();
    $available_books = $conn->query("SELECT * FROM books WHERE quantity > 0 ORDER BY title ASC");

    $query = "SELECT i.id, b.title AS btitle, i.issue_date, i.return_date, i.status, i.book_id 
              FROM issued_books i 
              JOIN books b ON i.book_id=b.id 
              WHERE i.user_id=$selected_user_id 
              ORDER BY i.issue_date DESC";
    $issued_records = $conn->query($query);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>📘 Issue & Return Books</title>
<style>
body{
    font-family:'Poppins',sans-serif;
    background:linear-gradient(to right,#283E51,#485563);
    margin:0;padding:0;color:#333;
}
.container{
    width:90%;margin:40px auto;background:#fff;border-radius:10px;
    padding:25px;box-shadow:0 0 20px rgba(0,0,0,.2);
    animation:fadeIn 0.8s ease-in-out;
}
@keyframes fadeIn{
    from{opacity:0;transform:translateY(20px);}
    to{opacity:1;transform:translateY(0);}
}
h1{text-align:center;color:#111;}
form{display:flex;justify-content:center;align-items:center;gap:10px;margin-bottom:20px;}
select,button{
    padding:10px;border-radius:5px;border:1px solid #ccc;font-size:15px;
}
button{
    background:#007bff;color:#fff;cursor:pointer;transition:0.3s;
}
button:hover{background:#0056b3;}
.table-container{overflow-x:auto;margin-top:20px;}
table{width:100%;border-collapse:collapse;}
th,td{border:1px solid #ccc;padding:10px;text-align:center;}
th{background:#007bff;color:#fff;}
tr:nth-child(even){background:#f9f9f9;}
.msg{text-align:center;padding:10px;font-weight:bold;background:#e8f5e9;color:#2e7d32;border-radius:5px;margin-bottom:10px;}
.logout{float:right;padding:8px 15px;background:red;color:white;text-decoration:none;border-radius:6px;}
.logout:hover{background:darkred;}
</style>
</head>
<body>
<div class="container">
<a href="dashboard.php" class="logout">🏠 Back</a>
<h1>📚 Issue & Return Books</h1>
<p style="text-align:center;">Logged in as: <b><?= ucfirst($role) ?></b></p>

<?php if(isset($msg)) echo "<div class='msg'>$msg</div>"; ?>

<!-- Search User (Librarian Only) -->
<?php if($role == 'librarian') { ?>
<form method="POST">
    <select name="user_id" required>
        <option value="">-- Select User --</option>
        <?php while($row = $users->fetch_assoc()) { ?>
            <option value="<?= $row['id'] ?>" <?= ($selected_user_id == $row['id']) ? 'selected' : '' ?>>
                <?= $row['name'] ?> (<?= ucfirst($row['role']) ?>)
            </option>
        <?php } ?>
    </select>
    <button type="submit" name="search_user">🔍 Search</button>
</form>
<?php } ?>

<!-- Show Selected User -->
<?php if($selected_user) { ?>
    <h3>👤 User: <?= $selected_user['name'] ?> (<?= ucfirst($selected_user['role']) ?>)</h3>

    <!-- Librarian can issue books -->
    <?php if($role == 'librarian') { ?>
    <form method="POST" style="margin-top:10px;">
        <input type="hidden" name="user_id" value="<?= $selected_user['id'] ?>">
        <select name="book_id" required>
            <option value="">-- Select Book --</option>
            <?php while($b = $available_books->fetch_assoc()) { ?>
                <option value="<?= $b['id'] ?>"><?= $b['title'] ?> (<?= $b['author'] ?>)</option>
            <?php } ?>
        </select>
        <button type="submit" name="issue_book">📘 Issue Book</button>
    </form>
    <?php } ?>

    <!-- Issued Books for this user -->
    <div class="table-container">
        <h2 style="text-align:center;">📄 Issued Books Record</h2>
        <table>
            <tr>
                <th>ID</th>
                <th>Book</th>
                <th>Issue Date</th>
                <th>Return Date</th>
                <th>Status</th>
                <?php if($role == 'librarian') echo "<th>Action</th>"; ?>
            </tr>
            <?php if($issued_records && $issued_records->num_rows > 0) { 
                while($i = $issued_records->fetch_assoc()) { ?>
                <tr>
                    <td><?= $i['id'] ?></td>
                    <td><?= $i['btitle'] ?></td>
                    <td><?= $i['issue_date'] ?></td>
                    <td><?= $i['return_date'] ? $i['return_date'] : 'Not Returned' ?></td>
                    <td><?= $i['status'] ?></td>
                    <?php if($role == 'librarian') { ?>
                    <td>
                        <?php if($i['status'] == 'Issued') { ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="issue_id" value="<?= $i['id'] ?>">
                                <input type="hidden" name="book_id" value="<?= $i['book_id'] ?>">
                                <button type="submit" name="return_book">🔄 Return</button>
                            </form>
                        <?php } else { echo "✅ Returned"; } ?>
                    </td>
                    <?php } ?>
                </tr>
            <?php } } else { ?>
                <tr><td colspan="<?= ($role == 'librarian') ? 6 : 5 ?>">No records found.</td></tr>
            <?php } ?>
        </table>
    </div>
<?php } ?>
</div>
</body>
</html>
