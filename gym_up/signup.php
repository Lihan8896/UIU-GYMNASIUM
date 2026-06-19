<?php
require_once 'config.php';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = $conn->real_escape_string(trim($_POST['name']));
    $email    = $conn->real_escape_string(trim($_POST['email']));
    $role     = $_POST['role'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $picture = 'default.png';
    if (isset($_FILES['picture']) && $_FILES['picture']['error'] === 0) {
        $ext     = strtolower(pathinfo($_FILES['picture']['name'], PATHINFO_EXTENSION));
        $picture = time() . '_' . rand(1000, 9999) . '.' . $ext;
        move_uploaded_file($_FILES['picture']['tmp_name'], 'uploads/' . $picture);
    }

    // 1. GLOBAL EMAIL CHECK (Check all relevant tables)
    $email_exists = false;

    // Check users table
    $stmt1 = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt1->bind_param("s", $email);
    $stmt1->execute();
    $res1 = $stmt1->get_result();
    if ($res1->num_rows > 0) { $email_exists = true; }
    $stmt1->close();

    // Check trainer table
    if (!$email_exists) {
        $stmt2 = $conn->prepare("SELECT t_id FROM trainer WHERE t_email = ?");
        $stmt2->bind_param("s", $email);
        $stmt2->execute();
        $res2 = $stmt2->get_result();
        if ($res2->num_rows > 0) { $email_exists = true; }
        $stmt2->close();
    }

    // Check admins table
    if (!$email_exists) {
        $stmt3 = $conn->prepare("SELECT admin_id FROM admins WHERE admin_email = ?");
        $stmt3->bind_param("s", $email);
        $stmt3->execute();
        $res3 = $stmt3->get_result();
        if ($res3->num_rows > 0) { $email_exists = true; }
        $stmt3->close();
    }

    // 2. PROCESS REGISTRATION IF EMAIL IS UNIQUE
    if ($email_exists) {
        $msg = 'Email already registered in our system. Please login.';
    } else {
        // Proceed with registration based on role
        if ($role === 'user') {
            $today = date('Y-m-d');
            
            // Insert everything directly into your unified 'users' table structure
            $stmt_ins = $conn->prepare("INSERT INTO users (full_name, email, password, picture, join_date, role) VALUES (?, ?, ?, ?, ?, 'user')");
            $stmt_ins->bind_param("sssss", $name, $email, $password, $picture, $today);
            
            if ($stmt_ins->execute()) {
                $stmt_ins->close();
                header('Location: login.php'); 
                exit;
            } else {
                $msg = 'Something went wrong during execution. Please try again.';
                $stmt_ins->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>if(localStorage.getItem("gym_theme")==="light"){document.documentElement.classList.add("light-mode");}</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UIU GYM | Sign Up</title>
    <link rel="stylesheet" href="assets/loginsignup.css">
</head>
<body>
<div class="form-container">
    <form method="POST" enctype="multipart/form-data" class="glass-panel login-form">
        <div class="logo"><img src="1.png" alt="Logo"></div>
        <h2>Create Account</h2>
        <?php if ($msg): ?>
            <p style="color:#f87171;text-align:center;margin-bottom:.5rem;"><?= htmlspecialchars($msg) ?></p>
        <?php endif; ?>
        <div class="input-group"><label>Full Name</label>
       <input type="Name" name="Name" placeholder="Enter Name" class="form-control" required>
    </div>
        <div class="input-group">
            <label>Email</label>
            <input type="email" name="email" placeholder="Enter your email" class="form-control" required>
        </div>
        <div class="input-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="Enter password" class="form-control" required>
        </div>
        <div class="input-group">
            <label>Role</label>
            <select name="role" class="form-control">
                <option value="user">User (Gym Member)</option>
            </select>
        </div>
        <div class="input-group">
            <label>Profile Picture</label>
            <input type="file" name="picture" accept="image/*">
        </div>
        <button type="submit" class="btn">Create Account</button>
        <div class="footer">
                Already have an account? <a href="login.php">Log in</a>
            </div>
        
    </form>
</div>
<script src="assets/theme.js"></script>
</body>
</html>