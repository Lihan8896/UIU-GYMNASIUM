<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/auth.php';
require_login(['admin', 'trainer']);

$success = '';
$error   = '';

if (!isset($_GET['id'])) {
    header("Location: manage_templates.php");
    exit;
}

$id = intval($_GET['id']);

// Fetch existing template records
$stmt = $conn->prepare("SELECT * FROM diet_templates WHERE template_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    header("Location: manage_templates.php");
    exit;
}
$t = $res->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $template_name = trim($_POST['template_name']);
    $diet_details  = trim($_POST['diet_details']);

    if (empty($template_name) || empty($diet_details)) {
        $error = "All structural input fields are required.";
    } else {
        $upd = $conn->prepare("UPDATE diet_templates SET template_name = ?, diet_details = ? WHERE template_id = ?");
        $upd->bind_param("ssi", $template_name, $diet_details, $id);
        
        if ($upd->execute()) {
            $success = "Diet structure template updated successfully!";
            $t['template_name'] = $template_name;
            $t['diet_details']  = $diet_details;
        } else {
            $error = "Failed to update record fields inside database execution.";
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
    <title>UIU GYM | Edit Diet Template</title>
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
            <h1 class="page-title">Edit Diet Template</h1>

            <?php if ($success): ?>
                <div class="alert alert-success"><i class="fa-solid fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="glass-panel" style="padding: 30px;">
                <form method="POST" class="profile-form">
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label><i class="fa-solid fa-tag"></i> Diet Plan Name</label>
                        <input type="text" name="template_name" class="form-control" value="<?= htmlspecialchars($t['template_name']) ?>" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 25px;">
                        <label><i class="fa-solid fa-apple-whole"></i> Nutritional Guidelines & Structure Menu</label>
                        <textarea name="diet_details" class="form-control" rows="10" required style="resize: vertical; line-height: 1.6;"><?= htmlspecialchars($t['diet_details']) ?></textarea>
                    </div>

                    <div class="form-actions" style="display: flex; gap: 15px;">
                        <button type="submit" class="primary-btn" style="background: #10b981;"><i class="fa-solid fa-floppy-disk"></i> Update Diet Template</button>
                        <a href="manage_templates.php" class="primary-btn" style="background: rgba(255,77,77,1); border: 1px solid rgba(255,255,255,0.1); color: #fff; text-align:center; line-height:35px; text-decoration:none;">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
<script src="assets/theme.js"></script>
</body>
</html>