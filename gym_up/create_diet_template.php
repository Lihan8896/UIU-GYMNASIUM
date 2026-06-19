<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/auth.php';
require_login(['admin', 'trainer']);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $template_name = trim($_POST['template_name']);
    $diet_details  = trim($_POST['diet_details']);
    
    // Track creator identity
    $created_by = $_SESSION['user_id'] ?? ($_SESSION['trainer_id'] ?? 1);

    if (empty($template_name) || empty($diet_details)) {
        $error = "Both template name and diet details fields are required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO diet_templates (template_name, diet_details, created_by) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $template_name, $diet_details, $created_by);
        
        if ($stmt->execute()) {
            header("Location: manage_templates.php");
            exit;
        } else {
            $error = "Failed to create diet template. Please try again.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>if(localStorage.getItem("gym_theme")==="light"){document.documentElement.classList.add("light-mode");}</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UIU GYM | Create Diet Template</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app-container">
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        <div class="dashboard-content">
            <h1 class="page-title">New Diet Template</h1>

            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="glass-panel" style="padding: 30px;">
                <form method="POST" class="profile-form">
                    <div class="form-group" style="margin-bottom: 25px;">
                        <label style="font-weight: 600; font-size: 1rem;"><i class="fa-solid fa-tag"></i> Template Name</label>
                        <input type="text" name="template_name" class="form-control" placeholder="e.g., Weight Loss / Low Carb Plan" required style="margin-top: 5px;">
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; font-size: 1rem;"><i class="fa-solid fa-apple-whole"></i> Diet & Food Guidelines</label>
                        <textarea name="diet_details" class="form-control" rows="10" placeholder="Break down meal targets here (e.g., Breakfast, Lunch, Pre-workout snack, Dinner)..." required style="margin-top: 5px; resize: vertical; line-height: 1.6; font-family: inherit;"></textarea>
                    </div>

                    <div class="form-actions" style="margin-top: 30px; display: flex; gap: 15px;">
                        <button type="submit" class="primary-btn"><i class="fa-solid fa-floppy-disk"></i> Save Diet Template</button>
                        <a href="manage_templates.php" class="primary-btn" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: #fff; text-align:center; line-height:35px; text-decoration:none;">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
<script src="assets/theme.js"></script>
</body>
</html>