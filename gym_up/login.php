<?php
// Start output buffering immediately to prevent silent redirect failures
ob_start();
session_start();
require_once 'config.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $conn->real_escape_string(trim($_POST['email']));
    $password = $_POST['password'];
    $role = $_POST['role'];

    // 1. ADMIN LOGIN
    if ($role == 'admin') {
        $result = $conn->query("SELECT * FROM admins WHERE admin_email='$email'");
        if ($result && $result->num_rows > 0) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['admin_password'])) {
                $_SESSION['admin'] = $admin['admin_name']; 
                $_SESSION['admin_picture'] = $admin['profile_picture'] ?? 'uploads/default.png';
                header('Location: dashboard.php'); 
                exit; 
            } 
        }
        $error = 'Invalid Admin Login'; 
    }

    // 2. USER LOGIN
    if ($role == 'user') {
        $result = $conn->query("SELECT * FROM users WHERE email='$email'");
        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['user_name'] = $user['full_name']; 
                $_SESSION['user_picture'] = 'uploads/' . ($user['picture'] ?? 'default.png');
                header('Location: users_dashboard.php'); 
                exit; 
            } 
        }
        $error = 'Invalid User Login'; 
    }

    // 3. TRAINER LOGIN
    if ($role == 'trainer') {
        $result = $conn->query("SELECT * FROM trainer WHERE t_email='$email'");
        
        if ($result && $result->num_rows > 0) {
            $trainer = $result->fetch_assoc();
            
            // Verifying securely against 't_password'
            if (password_verify($password, $trainer['t_password'])) {
                // Unified Session Keys used directly inside trainer_page.php
                $_SESSION['trainer_id'] = $trainer['t_id'];
                $_SESSION['trainer_name'] = $trainer['t_name']; 
                $_SESSION['trainer_picture'] = 'uploads/' . (!empty($trainer['t_picture']) ? $trainer['t_picture'] : 'default.png');
                
                header('Location: trainer_page.php'); 
                exit; 
            } else {
                $error = 'Invalid Trainer Password.';
            }
        } else {
            $error = 'No Trainer account found with that Email address.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <script>if(localStorage.getItem("gym_theme")==="light"){document.documentElement.classList.add("light-mode");}</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Form</title>
    <link rel="stylesheet" href="assets/loginsignup.css">
</head>
<body>
    <div class="login-container">
        <form method="POST" class="glass-panel login-form">
            <div class="logo">
                <img src="1.png" alt="Logo">
            </div>

            <h2>Log In</h2>
            
            <div class="input-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="Enter your email" class="form-control" required>
            </div>

            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter password" class="form-control" required>
            </div>

            <div class="input-group">
                <label>Select Role</label>
                <select name="role" class="form-control" required>
                    <option value="">Choose Role</option>
                    <option value="admin">Admin</option>
                    <option value="user">User</option>
                    <option value="trainer">Trainer</option>
                </select>
            </div>

            <button type="submit" class="btn">Log In</button>
            
            <?php if (!empty($error)): ?>
                <p style="color: #ff4d4d; text-align: center; margin-top: 15px; font-weight: 600; background: rgba(255, 77, 77, 0.1); padding: 8px; border-radius: 4px; border: 1px solid rgba(255, 77, 77, 0.2);"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>
            
            <div class="footer">
                Don't have an account? <a href="signup.php">Sign Up</a>
            </div>
        </form>
    </div>

    <script src="assets/theme.js"></script>
</body>
</html>
<?php 
ob_end_flush(); 
?>