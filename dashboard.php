<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$user = $_SESSION['user'];
$role = strtolower($user['role']); // ✅ Normalize role
?>

<!DOCTYPE html>
<html>
<head>
<title>Dashboard</title>

<style>
body{
    background: linear-gradient(to right, #243B55, #141E30);
    font-family: Arial, sans-serif;
    margin:0;
}
.container{
    width: 85%;
    margin: 50px auto;
    background: #ffffffdd;
    text-align: center;
    padding: 25px;
    border-radius: 15px;
    animation: fadeIn 0.7s ease-in-out;
}
@keyframes fadeIn{
    from{opacity:0; transform:translateY(20px);}
    to{opacity:1; transform:translateY(0);}
}
.role-tag{
    background:#111;
    color:#fff;
    padding:8px 18px;
    border-radius:20px;
    display:inline-block;
    margin:8px 0;
}
.menu{
    margin-top:25px;
    display:flex;
    justify-content:center;
    flex-wrap:wrap;
    gap:15px;
}
.card{
    width:220px;
    padding:20px;
    background:#fff;
    border-radius:10px;
    cursor:pointer;
    box-shadow:0 0 10px rgba(0,0,0,.2);
    transition:0.3s;
    text-decoration:none;
    color:#000;
    font-weight:bold;
    display:flex;
    align-items:center;
    justify-content:center;
}
.card:hover{
    background:#6e72fc;
    color:#fff;
    transform:translateY(-6px);
}
.logout{
    background:red;
    color:#fff;
    padding:10px 20px;
    text-decoration:none;
    border-radius:6px;
    float:right;
}
.logout:hover{ background:#cc0000; }
</style>

</head>
<body>

<div class="container">
    <a href="logout.php" class="logout">Logout</a>
    <h1>📚 Library Dashboard</h1>
    
    <h3>Hello, <?= $user['name'] ?> 👋</h3>
    <p class="role-tag"><?= ucfirst($role) ?> Access</p>

    <div class="menu">

        <?php if ($role == "admin") { ?>
            <a class="card" href="admin_approval.php">✅ Approve Users</a>
            <a class="card" href="view_books.php">📚 View Library Books</a>
            
        <?php } ?>

        <?php if ($role == "librarian") { ?>
            <a class="card" href="add_books.php">➕ Add Books</a>
            <a class="card" href="issue_return.php">📦 Issue / Return Books</a>
        <?php } ?>

        <?php if ($role == "teacher") { ?>
            <a class="card" href="add_books.php">➕ Add Books</a>
            <a class="card" href="view_books.php">📚 View Library Books</a>
        <?php } ?>

        <?php if ($role == "student") { ?>
            <a class="card" href="view_books.php">📚 View Available Books</a>
            <a class="card" href="issue_return.php">📄 My Issued Books</a>
        <?php } ?>

    </div>

</div>
</body>
</html>
