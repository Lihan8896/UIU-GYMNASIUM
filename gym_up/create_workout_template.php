<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/auth.php';
require_login(['admin', 'trainer']);

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $template_name = trim($_POST['template_name']);
    $chest    = trim($_POST['chest']);
    $back     = trim($_POST['back']);
    $bicep    = trim($_POST['bicep']);
    $triceps  = trim($_POST['triceps']);
    $abs      = trim($_POST['abs']);
    $shoulder = trim($_POST['shoulder']);
    $legs     = trim($_POST['legs']);
    $rest     = trim($_POST['rest']);
    
    // Fallback ID tracker tracking creator identity
    $created_by = $_SESSION['user_id'] ?? ($_SESSION['trainer_id'] ?? 1);

    if (empty($template_name)) {
        $error = "Template name field is required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO workout_templates (template_name, chest, back, bicep, triceps, abs, shoulder, legs, rest, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssssi", $template_name, $chest, $back, $bicep, $triceps, $abs, $shoulder, $legs, $rest, $created_by);
        
        if ($stmt->execute()) {
            header("Location: manage_templates.php");
            exit;
        } else {
            $error = "Failed to create workout plan template. Please try again.";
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
    <title>UIU GYM | Create Workout Template</title>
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
            <h1 class="page-title">New Workout Template</h1>

            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="glass-panel" style="padding: 30px;">
                <form method="POST" class="profile-form">
                    <div class="form-group" style="margin-bottom: 25px;">
                        <label style="font-weight: 600; font-size: 1rem;"><i class="fa-solid fa-tag"></i> Template Name</label>
                        <input type="text" name="template_name" class="form-control" placeholder="e.g., Advanced Muscle Building Split" required style="margin-top: 5px;">
                    </div>

                    <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label><i class="fa-solid fa-circle-dot"></i> Chest Routine</label>
                            <textarea name="chest" class="form-control" rows="3" placeholder="Exercises, sets, and reps..."></textarea>
                        </div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-circle-dot"></i> Back Routine</label>
                            <textarea name="back" class="form-control" rows="3" placeholder="Exercises, sets, and reps..."></textarea>
                        </div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-circle-dot"></i> Bicep Routine</label>
                            <textarea name="bicep" class="form-control" rows="3" placeholder="Exercises, sets, and reps..."></textarea>
                        </div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-circle-dot"></i> Triceps Routine</label>
                            <textarea name="triceps" class="form-control" rows="3" placeholder="Exercises, sets, and reps..."></textarea>
                        </div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-circle-dot"></i> ABS Routine</label>
                            <textarea name="abs" class="form-control" rows="3" placeholder="Exercises, sets, and reps..."></textarea>
                        </div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-circle-dot"></i> Shoulder Routine</label>
                            <textarea name="shoulder" class="form-control" rows="3" placeholder="Exercises, sets, and reps..."></textarea>
                        </div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-circle-dot"></i> Legs Routine</label>
                            <textarea name="legs" class="form-control" rows="3" placeholder="Exercises, sets, and reps..."></textarea>
                        </div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-couch"></i> Rest Day Recommendations</label>
                            <textarea name="rest" class="form-control" rows="3" placeholder="Active recovery instructions..."></textarea>
                        </div>
                    </div>

                    <div class="form-actions" style="margin-top: 30px; display: flex; gap: 15px;">
                        <button type="submit" class="primary-btn"><i class="fa-solid fa-floppy-disk"></i> Save Template</button>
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