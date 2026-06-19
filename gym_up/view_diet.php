<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/auth.php';
require_login(['user']);

$user_id = $_SESSION['user_id'];

// Pull user-specific or group-assigned macro data fields
$query = "
    SELECT u.diet_plan, dt.template_name, dt.diet_details
    FROM users u
    LEFT JOIN diet_templates dt ON u.diet_template_id = dt.template_id
    WHERE u.user_id = ?";
    
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$stmt->close();

$diet_title = "No Active Diet Program Assigned";
$diet_body  = "Please get in touch with your trainer to map your nutritional targets.";

if ($res) {
    if (!empty($res['diet_plan'])) {
        $diet_title = "My Standalone Custom Diet Chart";
        $diet_body  = $res['diet_plan'];
    } elseif (!empty($res['template_name'])) {
        $diet_title = $res['template_name'];
        $diet_body  = $res['diet_details'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>if(localStorage.getItem("gym_theme")==="light"){document.documentElement.classList.add("light-mode");}</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UIU GYM | My Diet Chart</title>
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
            <h1 class="page-title">My Diet & Nutrition Tracker</h1>

            <div class="glass-panel" style="padding: 20px; margin-bottom: 25px; display: flex; align-items: center; gap: 15px;">
                <div style="background: rgba(16, 185, 129, 0.1); width: 50px; height: 50px; border-radius: 50px; display: flex; align-items: center; justify-content: center; color: #10b981; font-size: 1.4rem;">
                    <i class="fa-solid fa-apple-whole"></i>
                </div>
                <div>
                    <span style="font-size: 0.8rem; opacity: 0.6; text-transform: uppercase; letter-spacing: 1px;">Diet Track</span>
                    <h2 style="margin: 0; font-size: 1.3rem; color: #fff;"><?= htmlspecialchars($diet_title) ?></h2>
                </div>
            </div>

            <div class="glass-panel" style="padding: 35px; line-height: 1.8; font-size: 1.05rem; white-space: pre-line; font-weight: 300; letter-spacing: 0.3px;">
                <?= htmlspecialchars($diet_body) ?>
            </div>

        </div>
    </main>
</div>
<script src="assets/theme.js"></script>
</body>
</html>