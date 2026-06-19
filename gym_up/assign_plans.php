<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/auth.php';
require_login(['admin', 'trainer']);

$success = '';
$error   = '';

// --- HANDLE BULK TEMPLATE ASSIGNMENT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'bulk_assign') {
    if (!empty($_POST['selected_users'])) {
        $selected_users = $_POST['selected_users']; // Array of user IDs
        $workout_id     = !empty($_POST['workout_template_id']) ? intval($_POST['workout_template_id']) : null;
        $diet_id        = !empty($_POST['diet_template_id']) ? intval($_POST['diet_template_id']) : null;
        $assign_type    = $_POST['assign_type']; // 'workout', 'diet', or 'both'

        $conn->begin_transaction();
        try {
            foreach ($selected_users as $uid) {
                $uid = intval($uid);
                if ($assign_type === 'workout') {
                    // Linking to template turns off custom override flag
                    $stmt = $conn->prepare("UPDATE users SET workout_template_id = ?, is_custom_workout = 0 WHERE user_id = ?");
                    $stmt->bind_param("ii", $workout_id, $uid);
                } elseif ($assign_type === 'diet') {
                    $stmt = $conn->prepare("UPDATE users SET diet_template_id = ? WHERE user_id = ?");
                    $stmt->bind_param("ii", $diet_id, $uid);
                } else {
                    $stmt = $conn->prepare("UPDATE users SET workout_template_id = ?, diet_template_id = ?, is_custom_workout = 0 WHERE user_id = ?");
                    $stmt->bind_param("iii", $workout_id, $diet_id, $uid);
                }
                $stmt->execute();
                $stmt->close();
            }
            $conn->commit();
            $success = "Successfully updated assignments for selected gym members!";
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Bulk assignment failed: " . $e->getMessage();
        }
    } else {
        $error = "Please select at least one gym member using the checkboxes.";
    }
}

// Fetch Workout & Diet Templates for drop-down menus
$workouts_list = $conn->query("SELECT template_id, template_name FROM workout_templates ORDER BY template_name ASC");
$diets_list    = $conn->query("SELECT template_id, template_name FROM diet_templates ORDER BY template_name ASC");

// Fetch Gym Users with their linked templates
$users_query = "
    SELECT u.user_id, u.full_name, u.email, u.is_custom_workout,
           wt.template_name AS active_workout_template, 
           dt.template_name AS active_diet_template
    FROM users u
    LEFT JOIN workout_templates wt ON u.workout_template_id = wt.template_id
    LEFT JOIN diet_templates dt ON u.diet_template_id = dt.template_id
    WHERE u.role = 'user'
    ORDER BY u.full_name ASC";
$users_result = $conn->query($users_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>if(localStorage.getItem("gym_theme")==="light"){document.documentElement.classList.add("light-mode");}</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UIU GYM | Assign Plans</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .split-layout { display: grid; grid-template-columns: 1fr 3fr; gap: 25px; align-items: start; }
        @media(max-width: 992px) { .split-layout { grid-template-columns: 1fr; } }
        .action-link { text-decoration: none; font-weight: 600; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 4px; padding: 5px 10px; border-radius: 4px; margin-right: 5px; }
        .link-custom { background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2); }
        .link-diet { background: rgba(245, 158, 11, 0.15); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.2); }
        .badge-custom { background: #10b981; color: #fff; padding: 2px 6px; border-radius: 4px; font-size: 0.75rem; font-weight: 600; }
        .table-responsive { overflow-x: auto; width: 100%; }
    </style>
</head>
<body>
<div class="app-container">
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        <div class="dashboard-content">
            <h1 class="page-title">Manage & Assign Member Programs</h1>

            <?php if ($success): ?>
                <div class="alert alert-success"><i class="fa-solid fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="split-layout">
                <div class="glass-panel" style="padding: 20px;">
                    <h3 style="margin-top: 0; color: #ff4d4d; font-size: 1.1rem; margin-bottom: 15px;"><i class="fa-solid fa-layer-group"></i> Bulk Assignment</h3>
                    <form method="POST" id="bulkForm">
                        <input type="hidden" name="action" value="bulk_assign">
                        
                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="font-size: 0.85rem; opacity: 0.8;">Assignment Scope</label>
                            <select name="assign_type" id="assign_type" class="form-control" onchange="toggleBulkFields()" style="margin-top: 5px;">
                                <option value="workout">Assign Workout Template Only</option>
                                <option value="diet">Assign Diet Template Only</option>
                                <option value="both">Assign Both Templates</option>
                            </select>
                        </div>

                        <div class="form-group" id="workout_box" style="margin-bottom: 15px;">
                            <label style="font-size: 0.85rem; opacity: 0.8;">Select Workout Template</label>
                            <select name="workout_template_id" class="form-control" style="margin-top: 5px;">
                                <option value="">-- Remove/No Template --</option>
                                <?php while($w = $workouts_list->fetch_assoc()): ?>
                                    <option value="<?= $w['template_id'] ?>"><?= htmlspecialchars($w['template_name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group" id="diet_box" style="margin-bottom: 20px; display: none;">
                            <label style="font-size: 0.85rem; opacity: 0.8;">Select Diet Template</label>
                            <select name="diet_template_id" class="form-control" style="margin-top: 5px;">
                                <option value="">-- Remove/No Template --</option>
                                <?php while($d = $diets_list->fetch_assoc()): ?>
                                    <option value="<?= $d['template_id'] ?>"><?= htmlspecialchars($d['template_name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <button type="submit" class="primary-btn" style="width: 100%; font-size: 0.85rem;"><i class="fa-solid fa-user-check"></i> Apply to Selected</button>
                    </form>
                </div>

                <div class="glass-panel" style="padding: 25px;">
                    <h3 style="margin-top: 0; margin-bottom: 20px;"><i class="fa-solid fa-users"></i> Gym Members Roster</h3>
                    <div class="table-responsive">
                        <table class="data-table" style="width: 100%; border-collapse: collapse; text-align: left;">
                            <thead>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.1); opacity: 0.7; font-size: 0.9rem;">
                                    <th style="padding: 10px; width: 40px;"><input type="checkbox" id="selectAll" onclick="toggleCheckboxes(this)"></th>
                                    <th style="padding: 10px;">Member Info</th>
                                    <th style="padding: 10px;">Workout Program</th>
                                    <th style="padding: 10px;">Diet Program</th>
                                    <th style="padding: 10px; text-align: right;">Single Overrides</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($users_result->num_rows === 0): ?>
                                    <tr><td colspan="5" style="padding: 20px; text-align: center; opacity: 0.5;">No active gym members found.</td></tr>
                                <?php else: ?>
                                    <?php while($row = $users_result->fetch_assoc()): ?>
                                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.95rem;">
                                        <td style="padding: 12px;"><input type="checkbox" name="selected_users[]" value="<?= $row['user_id'] ?>" form="bulkForm"></td>
                                        <td style="padding: 12px;">
                                            <div style="font-weight: 600; color: #fff;"><?= htmlspecialchars($row['full_name']) ?></div>
                                            <div style="font-size: 0.8rem; opacity: 0.6;"><?= htmlspecialchars($row['email']) ?></div>
                                        </td>
                                        <td style="padding: 12px;">
                                            <?php if ($row['is_custom_workout']): ?>
                                                <span class="badge-custom"><i class="fa-solid fa-user-gear"></i> Standalone Custom</span>
                                            <?php else: ?>
                                                <span style="opacity: 0.9; color: #ff4d4d;"><?= htmlspecialchars($row['active_workout_template'] ?? 'Not Assigned') ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="padding: 12px; opacity: 0.9;">
                                            <?= htmlspecialchars($row['active_diet_template'] ?? 'Not Assigned') ?>
                                        </td>
                                        <td style="padding: 12px; text-align: right;">
                                            <a href="custom_workout.php?user_id=<?= $row['user_id'] ?>" class="action-link link-custom" title="Build direct custom routine split"><i class="fa-solid fa-dumbbell"></i> Custom Workout</a>
                                            <a href="custom_diet.php?user_id=<?= $row['user_id'] ?>" class="action-link link-diet" title="Build single-user meal chart"><i class="fa-solid fa-apple-whole"></i> Custom Diet</a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>
<script src="assets/theme.js"></script>
<script>
function toggleBulkFields() {
    var type = document.getElementById('assign_type').value;
    document.getElementById('workout_box').style.display = (type === 'workout' || type === 'both') ? 'block' : 'none';
    document.getElementById('diet_box').style.display = (type === 'diet' || type === 'both') ? 'block' : 'none';
}
function toggleCheckboxes(master) {
    var checkboxes = document.getElementsByName('selected_users[]');
    for (var i = 0; i < checkboxes.length; i++) {
        checkboxes[i].checked = master.checked;
    }
}
</script>
</body>
</html>