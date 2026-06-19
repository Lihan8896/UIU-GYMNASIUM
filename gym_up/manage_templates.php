<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/auth.php';
require_login(['admin', 'trainer']);

$success_msg = '';
$error_msg   = '';

// --- HANDLE WORKOUT TEMPLATE DELETION ---
if (isset($_GET['delete_workout'])) {
    $del_id = intval($_GET['delete_workout']);
    $stmt = $conn->prepare("DELETE FROM workout_templates WHERE template_id = ?");
    $stmt->bind_param("i", $del_id);
    if ($stmt->execute()) {
        $success_msg = "Workout template removed successfully.";
    } else {
        $error_msg = "Failed to remove workout template.";
    }
    $stmt->close();
}

// --- HANDLE DIET TEMPLATE DELETION ---
if (isset($_GET['delete_diet'])) {
    $del_id = intval($_GET['delete_diet']);
    $stmt = $conn->prepare("DELETE FROM diet_templates WHERE template_id = ?");
    $stmt->bind_param("i", $del_id);
    if ($stmt->execute()) {
        $success_msg = "Diet template removed successfully.";
    } else {
        $error_msg = "Failed to remove diet template.";
    }
    $stmt->close();
}

// Fetch lists
$workouts = $conn->query("SELECT * FROM workout_templates ORDER BY template_id DESC");
$diets    = $conn->query("SELECT * FROM diet_templates ORDER BY template_id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>if(localStorage.getItem("gym_theme")==="light"){document.documentElement.classList.add("light-mode");}</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UIU GYM | Program Templates</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .template-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; margin-top: 30px; }
        .template-header:first-of-type { margin-top: 0; }
        .btn-create { display: inline-flex; align-items: center; gap: 8px; background: #ff4d4d; color: #fff; padding: 10px 16px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 0.9rem; transition: background 0.2s; }
        .btn-create:hover { background: #e04343; }
        .btn-action { padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 0.85rem; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; margin-left: 5px; transition: all 0.2s ease; }
        .btn-edit { color: #3b82f6; background: rgba(59, 130, 246, 0.1); border: 1px solid rgba(59, 130, 246, 0.2); }
        .btn-edit:hover { background: rgba(59, 130, 246, 0.2); }
        .btn-delete { color: #f87171; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); }
        .btn-delete:hover { background: rgba(239, 68, 68, 0.2); }
        .table-container { margin-bottom: 40px; }
    </style>
</head>
<body>
<div class="app-container">
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        <div class="dashboard-content">
            <h1 class="page-title">Program Templates Management</h1>

            <?php if (!empty($success_msg)): ?>
                <div class="alert alert-success"><i class="fa-solid fa-check-circle"></i> <?= htmlspecialchars($success_msg) ?></div>
            <?php endif; ?>
            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error_msg) ?></div>
            <?php endif; ?>

            <div class="template-header">
                <h2><i class="fa-solid fa-dumbbell"></i> Workout Plan Templates</h2>
                <a href="create_workout_template.php" class="btn-create"><i class="fa-solid fa-plus"></i> New Workout Template</a>
            </div>

            <div class="glass-panel table-container" style="padding: 20px;">
                <table class="data-table" style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.1); opacity: 0.7; font-size: 0.9rem;">
                            <th style="padding: 12px;">Template Name</th>
                            <th style="padding: 12px; text-align: right; width: 200px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($workouts && $workouts->num_rows > 0): ?>
                            <?php while ($row = $workouts->fetch_assoc()): ?>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                    <td style="padding: 12px; font-weight: 600; color: #fff;"><?= htmlspecialchars($row['template_name']) ?></td>
                                    <td style="padding: 12px; text-align: right;">
                                        <a href="edit_workout_template.php?id=<?= $row['template_id'] ?>" class="btn-action btn-edit"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                                        <a href="manage_templates.php?delete_workout=<?= $row['template_id'] ?>" class="btn-action btn-delete" onclick="return confirm('Delete this workout template?')"><i class="fa-solid fa-trash-can"></i> Delete</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="2" style="padding: 20px; text-align: center; opacity: 0.5;">No workout templates found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="template-header">
                <h2><i class="fa-solid fa-apple-whole"></i> Diet & Nutrition Templates</h2>
                <a href="create_diet_template.php" class="btn-create" style="background: #10b981;"><i class="fa-solid fa-plus"></i> New Diet Template</a>
            </div>

            <div class="glass-panel table-container" style="padding: 20px;">
                <table class="data-table" style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.1); opacity: 0.7; font-size: 0.9rem;">
                            <th style="padding: 12px;">Template Name</th>
                            <th style="padding: 12px; text-align: right; width: 200px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($diets && $diets->num_rows > 0): ?>
                            <?php while ($row = $diets->fetch_assoc()): ?>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                    <td style="padding: 12px; font-weight: 600; color: #fff;"><?= htmlspecialchars($row['template_name']) ?></td>
                                    <td style="padding: 12px; text-align: right;">
                                        <a href="edit_diet_template.php?id=<?= $row['template_id'] ?>" class="btn-action btn-edit"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                                        <a href="manage_templates.php?delete_diet=<?= $row['template_id'] ?>" class="btn-action btn-delete" onclick="return confirm('Delete this diet template?')"><i class="fa-solid fa-trash-can"></i> Delete</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="2" style="padding: 20px; text-align: center; opacity: 0.5;">No diet templates found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </main>
</div>
<script src="assets/theme.js"></script>
</body>
</html>