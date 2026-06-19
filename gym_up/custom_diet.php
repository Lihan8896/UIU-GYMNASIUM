<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/auth.php';
require_login(['admin', 'trainer']);

$success = '';
$error   = '';

if (!isset($_GET['user_id'])) {
    header("Location: assign_plans.php");
    exit;
}

$target_user_id = intval($_GET['user_id']);

// Fetch user data along with their existing custom diet details (using your exact database column: diet_chart)
$stmt = $conn->prepare("SELECT full_name, email, diet_chart, diet_template_id FROM users WHERE user_id = ? AND role = 'user'");
$stmt->bind_param("i", $target_user_id);
$stmt->execute();
$user_res = $stmt->get_result();

if ($user_res->num_rows === 0) {
    header("Location: assign_plans.php");
    exit;
}
$user_data = $user_res->fetch_assoc();
$stmt->close();

// Set up the default text value if they already have a custom chart stored
$current_diet_plan = $user_data['diet_chart'] ?? '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'save_custom_diet') {
        $custom_diet = trim($_POST['diet_plan']);

        if (empty($custom_diet)) {
            $error = "Diet plan cannot be empty. If you want to remove it, use the clear button.";
        } else {
            // Update user record: save text chart directly into diet_chart and detach from any diet_template_id
            $upd = $conn->prepare("UPDATE users SET diet_chart = ?, diet_template_id = NULL WHERE user_id = ?");
            $upd->bind_param("si", $custom_diet, $target_user_id);
            
            if ($upd->execute()) {
                $success = "Custom diet chart saved successfully for " . htmlspecialchars($user_data['full_name']);
                $current_diet_plan = $custom_diet;
                // Update local tracking variable to display the clear button accurately
                $user_data['diet_template_id'] = null; 
            } else {
                $error = "Failed to update database record.";
            }
            $upd->close();
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'clear_custom_diet') {
        // Clear out the standalone text field
        $upd = $conn->prepare("UPDATE users SET diet_chart = NULL WHERE user_id = ?");
        $upd->bind_param("i", $target_user_id);
        if ($upd->execute()) {
            header("Location: assign_plans.php");
            exit;
        }
        $upd->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>if(localStorage.getItem("gym_theme")==="light"){document.documentElement.classList.add("light-mode");}</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UIU GYM | Custom Diet Override</title>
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
            <h1 class="page-title">Custom Diet Chart</h1>

            <?php if ($success): ?>
                <div class="alert alert-success"><i class="fa-solid fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="glass-panel" style="padding: 25px; margin-bottom: 20px;">
                <h2 style="margin-top: 0; font-size: 1.3rem;">
                    Target Member: <span style="color: #ff4d4d;"><?= htmlspecialchars($user_data['full_name']) ?></span> 
                    <span style="font-size: 0.9rem; opacity: 0.6; font-weight: 400; margin-left: 10px;">(<?= htmlspecialchars($user_data['email']) ?>)</span>
                </h2>
                <p style="margin: 0; font-size: 0.9rem; opacity: 0.8;">
                    Writing here overrides any global diet template assigned to this user and locks this specialized menu plan to their profile.
                </p>
            </div>

            <div class="glass-panel" style="padding: 30px;">
                <form method="POST" class="profile-form">
                    <input type="hidden" name="action" value="save_custom_diet">
                    
                    <div class="form-group">
                        <label style="font-weight: 600; font-size: 1rem; display: block; margin-bottom: 10px;">
                            <i class="fa-solid fa-apple-whole"></i> Tailored Nutrition & Food Routine
                        </label>
                        <textarea name="diet_plan" class="form-control" rows="12" placeholder="Write breakfast, lunch, snacks, and dinner custom instructions for this user..." required style="resize: vertical; line-height: 1.6; font-family: inherit;"><?= htmlspecialchars($current_diet_plan) ?></textarea>
                    </div>

                    <div class="form-actions" style="margin-top: 30px; display: flex; gap: 15px;">
                        <button type="submit" class="primary-btn"><i class="fa-solid fa-floppy-disk"></i> Save Diet Chart</button>
                        
                        <?php if(!empty($current_diet_plan)): ?>
                            <button type="submit" name="action" value="clear_custom_diet" class="primary-btn" style="background: rgba(239, 68, 68, 0.2); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3);" onclick="return confirm('Are you sure you want to completely erase this standalone custom diet chart?')">
                                <i class="fa-solid fa-trash-can"></i> Clear Chart
                            </button>
                        <?php endif; ?>
                        
                        <a href="assign_plans.php" class="primary-btn" style="background: rgba(255,77,77,1); border: 1px solid rgba(255,255,255,0.1); color: #fff; text-align:center; line-height:35px; text-decoration:none;">Back</a>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
<script src="assets/theme.js"></script>
</body>
</html>