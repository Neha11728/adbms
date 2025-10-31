<?php
session_start();

// Database Connection
$conn = new mysqli("localhost", "root", "", "library_db");
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$msg = "";

// ============================
// USER REGISTRATION
// ============================
if (isset($_POST['register'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    // Check if email already exists
    $check = $conn->query("SELECT * FROM users WHERE email='$email'");
    if ($check->num_rows > 0) {
        $msg = "<div class='error'>⚠️ Email already registered!</div>";
    } else {
        $sql = "INSERT INTO users (name, email, password, role, created_at, status) 
                VALUES ('$name', '$email', '$password', '$role', NOW(), 'pending')";
        if ($conn->query($sql)) {
            $msg = "<div class='success'>✅ Registration successful! Wait for admin approval.</div>";
        } else {
            $msg = "<div class='error'>❌ Error: " . $conn->error . "</div>";
        }
    }
}

// ============================
// USER LOGIN
// ============================
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email='$email'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            if (strtolower($user['status']) == 'approved') {
                $_SESSION['user'] = $user;
                header("Location: dashboard.php");
                exit();
            } else {
                $msg = "<div class='error'>⏳ Your account is not yet approved by the admin.</div>";
            }
        } else {
            $msg = "<div class='error'>❌ Invalid password!</div>";
        }
    } else {
        $msg = "<div class='error'>❌ User not found!</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Library Login & Register</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
body{
    background: linear-gradient(to right, #243B55, #141E30);
    font-family: Arial, sans-serif;
    color: #fff;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    margin:0;
}
.container{
    width: 380px;
    background: rgba(255,255,255,0.1);
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 0 15px rgba(0,0,0,0.4);
    backdrop-filter: blur(8px);
    animation: fadeIn 0.8s ease-in-out;
}
@keyframes fadeIn{
    from{opacity:0; transform:scale(0.9);}
    to{opacity:1; transform:scale(1);}
}
h2{text-align:center;margin-bottom:20px;color:#fff;}
input, select{
    width: 100%;
    padding: 10px;
    margin: 8px 0;
    border-radius: 6px;
    border: none;
    outline: none;
}
button{
    width: 100%;
    padding: 10px;
    background: #6e72fc;
    border: none;
    color: white;
    font-size: 16px;
    font-weight: bold;
    border-radius: 6px;
    cursor: pointer;
    transition: 0.3s;
}
button:hover{background: #8690fa;}
.toggle{
    text-align: center;
    margin-top: 10px;
    color: #eee;
    cursor: pointer;
    text-decoration: underline;
}
.success{background: #4CAF50;padding:8px;border-radius:6px;margin:8px 0;text-align:center;}
.error{background: #f44336;padding:8px;border-radius:6px;margin:8px 0;text-align:center;}
.hidden{display:none;}
</style>
</head>
<body>

<div class="container">
    <h2 id="formTitle">🔐 User Login</h2>
    <?= $msg ?>

    <!-- LOGIN FORM -->
    <form id="loginForm" method="POST">
        <input type="email" name="email" placeholder="Enter Email" required>
        <input type="password" name="password" placeholder="Enter Password" required>
        <button type="submit" name="login">Login</button>
    </form>

    <!-- REGISTER FORM -->
    <form id="registerForm" method="POST" class="hidden">
        <input type="text" name="name" placeholder="Full Name" required>
        <input type="email" name="email" placeholder="Email Address" required>
        <input type="password" name="password" placeholder="Password" required>
        <select name="role" required>
            <option value="">Select Role</option>
            <option value="student">Student</option>
            <option value="teacher">Teacher</option>
            <option value="librarian">Librarian</option>
        </select>
        <button type="submit" name="register">Register</button>
    </form>

    <div class="toggle" onclick="toggleForms()">Don’t have an account? Register</div>
</div>

<script>
function toggleForms(){
    let loginForm = document.getElementById("loginForm");
    let registerForm = document.getElementById("registerForm");
    let formTitle = document.getElementById("formTitle");
    let toggle = document.querySelector(".toggle");

    if (loginForm.classList.contains("hidden")) {
        loginForm.classList.remove("hidden");
        registerForm.classList.add("hidden");
        formTitle.innerHTML = "🔐 User Login";
        toggle.innerHTML = "Don’t have an account? Register";
    } else {
        loginForm.classList.add("hidden");
        registerForm.classList.remove("hidden");
        formTitle.innerHTML = "📝 Register Account";
        toggle.innerHTML = "Already have an account? Login";
    }
}
</script>
</body>
</html>
