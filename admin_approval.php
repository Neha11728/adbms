<?php
session_start();

// ✅ Database connection
$conn = new mysqli("localhost", "root", "", "library_db");
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// ✅ (Optional) Temporary admin session for demo — remove once integrated
if (!isset($_SESSION['user'])) {
    $_SESSION['user'] = ['role' => 'admin'];
}

// ✅ Only admin can access this page
if (strtolower($_SESSION['user']['role']) !== 'admin') {
    header("Location: login.php");
    exit();
}

// ✅ Approve / Disapprove / Delete actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];

    // Prevent editing or deleting admin users
    $check = $conn->query("SELECT role FROM users WHERE id=$id");
    $data = $check->fetch_assoc();
    if ($data && strtolower($data['role']) === 'admin') {
        echo "<script>alert('❌ Cannot modify Admin accounts!'); window.location='admin_approval.php';</script>";
        exit();
    }

    if ($action == 'approve') {
        $conn->query("UPDATE users SET status='approved' WHERE id=$id");
    } elseif ($action == 'disapprove') {
        $conn->query("UPDATE users SET status='pending' WHERE id=$id");
    } elseif ($action == 'delete') {
        $conn->query("DELETE FROM users WHERE id=$id");
    }
    echo "<script>window.location='admin_approval.php';</script>";
    exit();
}

// ✅ Update user info
if (isset($_POST['update_user'])) {
    $id = intval($_POST['id']);
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $role = $conn->real_escape_string($_POST['role']);
    $status = $conn->real_escape_string($_POST['status']);

    $check = $conn->query("SELECT role FROM users WHERE id=$id");
    $info = $check->fetch_assoc();

    if ($info && strtolower($info['role']) === 'admin') {
        echo "<script>alert('❌ Cannot edit Admin accounts!');</script>";
    } else {
        $conn->query("UPDATE users SET name='$name', email='$email', role='$role', status='$status' WHERE id=$id");
        echo "<script>alert('✅ User Updated Successfully!'); window.location='admin_approval.php';</script>";
        exit();
    }
}

// ✅ Get users (Pending first, then Approved)
$result = $conn->query("SELECT * FROM users ORDER BY 
    CASE WHEN LOWER(status)='pending' THEN 0 ELSE 1 END, created_at DESC");

// ✅ Edit form handling
$editUser = null;
if (isset($_GET['edit'])) {
    $eid = intval($_GET['edit']);
    $editUser = $conn->query("SELECT * FROM users WHERE id=$eid")->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Approval Panel</title>
<style>
body {
  font-family: "Poppins", sans-serif;
  background: linear-gradient(135deg, #232526, #414345);
  color: #222;
  margin: 0;
  padding: 0;
}
.container {
  width: 90%;
  margin: 50px auto;
  background: #fff;
  border-radius: 15px;
  box-shadow: 0 5px 20px rgba(0,0,0,0.2);
  padding: 30px;
  animation: fadeIn 0.8s ease;
}
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(20px); }
  to { opacity: 1; transform: translateY(0); }
}
h1 {
  text-align: center;
  color: #333;
}
table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 20px;
}
th, td {
  text-align: center;
  padding: 12px;
  border-bottom: 1px solid #ddd;
}
th {
  background: #222;
  color: #fff;
}
tr:hover {
  background: #f3f3f3;
  transition: 0.3s;
}
.btn {
  border: none;
  padding: 7px 14px;
  border-radius: 6px;
  cursor: pointer;
  color: white;
  font-weight: 600;
  margin: 2px;
  transition: 0.3s;
}
.approve { background: #28a745; }
.approve:hover { background: #218838; }
.disapprove { background: #ffc107; color: #111; }
.disapprove:hover { background: #e0a800; }
.delete { background: #dc3545; }
.delete:hover { background: #c82333; }
.edit { background: #007bff; }
.edit:hover { background: #0056b3; }
.status {
  padding: 6px 10px;
  border-radius: 5px;
  font-weight: bold;
  color: #fff;
}
.approved { background: #28a745; }
.pending { background: #ffc107; color: #111; }
.form-box {
  background: #f7f9fa;
  padding: 20px;
  border-radius: 10px;
  margin-bottom: 20px;
  box-shadow: 0 3px 10px rgba(0,0,0,0.1);
  animation: fadeIn 0.6s ease;
}
input, select {
  width: 90%;
  padding: 10px;
  margin: 6px 0;
  border: 1px solid #ccc;
  border-radius: 6px;
}
button {
  background: #28a745;
  color: #fff;
  border: none;
  padding: 8px 20px;
  border-radius: 6px;
  cursor: pointer;
  margin-right: 10px;
}
button:hover { background: #218838; }
a.cancel-btn {
  background: #6c757d;
  color: #fff;
  padding: 8px 16px;
  border-radius: 6px;
  text-decoration: none;
}
a.cancel-btn:hover { background: #555; }
</style>
</head>
<body>

<div class="container">
<h1>👨‍💼 Admin User Approval Panel</h1>

<?php if ($editUser) { ?>
<div class="form-box">
<h2>✏️ Edit User (ID: <?= $editUser['id'] ?>)</h2>
<form method="POST">
  <input type="hidden" name="id" value="<?= $editUser['id'] ?>">
  <input type="text" name="name" value="<?= htmlspecialchars($editUser['name']) ?>" required>
  <input type="email" name="email" value="<?= htmlspecialchars($editUser['email']) ?>" required>
  <select name="role" required>
    <option value="student" <?= $editUser['role'] == 'student' ? 'selected' : '' ?>>Student</option>
    <option value="teacher" <?= $editUser['role'] == 'teacher' ? 'selected' : '' ?>>Teacher</option>
    <option value="librarian" <?= $editUser['role'] == 'librarian' ? 'selected' : '' ?>>Librarian</option>
  </select>
  <select name="status" required>
    <option value="pending" <?= strtolower($editUser['status']) == 'pending' ? 'selected' : '' ?>>Pending</option>
    <option value="approved" <?= strtolower($editUser['status']) == 'approved' ? 'selected' : '' ?>>Approved</option>
  </select>
  <button type="submit" name="update_user">💾 Update</button>
  <a href="admin_approval.php" class="cancel-btn">Cancel</a>
</form>
</div>
<?php } ?>

<table>
  <tr>
    <th>ID</th>
    <th>Name</th>
    <th>Email</th>
    <th>Role</th>
    <th>Status</th>
    <th>Created At</th>
    <th>Actions</th>
  </tr>

<?php while ($row = $result->fetch_assoc()) { ?>
<tr>
  <td><?= $row['id'] ?></td>
  <td><?= htmlspecialchars($row['name']) ?></td>
  <td><?= htmlspecialchars($row['email']) ?></td>
  <td><?= ucfirst($row['role']) ?></td>
  <td><span class="status <?= strtolower($row['status']) == 'approved' ? 'approved' : 'pending' ?>">
    <?= ucfirst($row['status']) ?></span>
  </td>
  <td><?= $row['created_at'] ?></td>
  <td>
    <?php if (strtolower($row['role']) !== 'admin') { ?>
      <?php if (strtolower($row['status']) == 'pending') { ?>
        <a href="?action=approve&id=<?= $row['id'] ?>" class="btn approve">Approve</a>
      <?php } else { ?>
        <a href="?action=disapprove&id=<?= $row['id'] ?>" class="btn disapprove">Disapprove</a>
      <?php } ?>
      <a href="?edit=<?= $row['id'] ?>" class="btn edit">Edit</a>
      <a href="?action=delete&id=<?= $row['id'] ?>" class="btn delete" onclick="return confirm('Delete this user?')">Delete</a>
    <?php } else { ?>
      <b>🔒 Admin</b>
    <?php } ?>
  </td>
</tr>
<?php } ?>
</table>
</div>

</body>
</html>
