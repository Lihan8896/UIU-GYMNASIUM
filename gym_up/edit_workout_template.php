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

// Fetch existing data
$stmt = $conn->prepare("SELECT * FROM workout_templates WHERE template_id = ?");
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
    $chest         = trim($_POST['chest']);
    $back          = trim($_POST['back']);
    $bicep         = trim($_POST['bicep']);
    $triceps       = trim($_POST['triceps']);
    $abs           = trim($_POST['abs']);
    $shoulder      = trim($_POST['shoulder']);
    $legs          = trim($_POST['legs']);
    $rest          = trim($_POST['rest']);

    if (empty($template_name)) {
        $error = "Template name is required.";
    } else {
        $upd = $conn->prepare("UPDATE workout_templates SET template_name=?, chest=?, back=?, bicep=?, triceps=?, abs=?, shoulder=?, legs=?, rest=? WHERE template_id=?");
        $upd->bind_param("sssssssssi", $template_name, $chest, $back, $bicep, $triceps, $abs, $shoulder, $legs, $rest, $id);
        
        if ($upd->execute()) {
            $success = "Workout template updated successfully!";
            // Refresh local variable state
            $t['template_name'] = $template_name;
            $t['chest']         = $chest;
            $t['back']          = $back;
            $t['bicep']         = $bicep;
            $t['triceps']       = $triceps;
            $t['abs']           = $abs;
            $t['shoulder']      = $shoulder;
            $t['legs']          = $legs;
            $t['rest']          = $rest;
        } else {
            $error = "Failed to update template records.";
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
    <title>UIU GYM | Edit Workout Template</title>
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
            <h1 class="page-title">Edit Workout Template</h1>

            <?php if ($success): ?>
                <div class="alert alert-success"><i class="fa-solid fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="glass-panel" style="padding: 30px;">
                <form method="POST" class="profile-form">
                    <div class="form-group" style="margin-bottom: 25px;">
                        <label><i class="fa-solid fa-tag"></i> Template Name / Track Label</label>
                        <input type="text" name="template_name" class="form-control" value="<?= htmlspecialchars($t['template_name']) ?>" required>
                    </div>

                    <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label>Chest Focus Sets</label>
                            <textarea name="chest" class="form-control" rows="3"><?= htmlspecialchars($t['chest']) ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Back Focus Sets</label>
                            <textarea name="back" class="form-control" rows="3"><?= htmlspecialchars($t['back']) ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Bicep Routine</label>
                            <textarea name="bicep" class="form-control" rows="3"><?= htmlspecialchars($t['bicep']) ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Triceps Routine</label>
                            <textarea name="triceps" class="form-control" rows="3"><?= htmlspecialchars($t['triceps']) ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Core / ABS Track</label>
                            <textarea name="abs" class="form-control" rows="3"><?= htmlspecialchars($t['abs']) ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Shoulder Focus Sets</label>
                            <textarea name="shoulder" class="form-control" rows="3"><?= htmlspecialchars($t['shoulder']) ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Legs Routine</label>
                            <textarea name="legs" class="form-control" rows="3"><?= htmlspecialchars($t['legs']) ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Rest / Recovery Strategy</label>
                            <textarea name="rest" class="form-control" rows="3"><?= htmlspecialchars($t['rest']) ?></textarea>
                        </div>
                    </div>

                    <div class="form-actions" style="margin-top: 30px; display: flex; gap: 15px;">
                        <button type="submit" class="primary-btn"><i class="fa-solid fa-floppy-disk"></i> Save Updates</button>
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