<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/auth.php';
require_login(['user']); // Accessible by standard members

$user_id = $_SESSION['user_id'];

// Fetch the user's plan state and template links
$query = "
    SELECT u.is_custom_workout, u.workout_plan,
           wt.template_name, wt.chest, wt.back, wt.bicep, wt.triceps, wt.abs, wt.shoulder, wt.legs, wt.rest
    FROM users u
    LEFT JOIN workout_templates wt ON u.workout_template_id = wt.template_id
    WHERE u.user_id = ?";
    
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Build unified array containers for dashboard rendering
$workout_title = "No Active Workout Routine";
$routines = [
    'chest' => 'No exercise logged.', 'back' => 'No exercise logged.', 
    'bicep' => 'No exercise logged.', 'triceps' => 'No exercise logged.',
    'abs' => 'No exercise logged.', 'shoulder' => 'No exercise logged.', 
    'legs' => 'No exercise logged.', 'rest' => 'Active Recovery.'
];

if ($res) {
    if ($res['is_custom_workout'] == 1 && !empty($res['workout_plan'])) {
        $workout_title = "My Custom Standalone Program";
        $decoded = json_decode($res['workout_plan'], true);
        if (is_array($decoded)) {
            $routines = array_merge($routines, $decoded);
        }
    } elseif (!empty($res['template_name'])) {
        $workout_title = $res['template_name'];
        foreach ($routines as $day => $val) {
            if (!empty($res[$day])) {
                $routines[$day] = $res[$day];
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
    <title>UIU GYM | My Workout Schedule</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .tabs-nav { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 25px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 15px; }
        .tab-btn { background: rgba(255,255,255,0.05); color: #fff; border: 1px solid rgba(255,255,255,0.1); padding: 10px 18px; border-radius: 6px; cursor: pointer; font-weight: 600; font-family: inherit; font-size: 0.9rem; transition: all 0.2s ease; }
        .tab-btn:hover { background: rgba(255, 77, 77, 0.1); color: #ff4d4d; }
        .tab-btn.active { background: #ff4d4d; color: #fff; border-color: #ff4d4d; }
        .tab-content { display: none; animation: fadeIn 0.3s ease; }
        .tab-content.active { display: block; }
        .routine-display-card { padding: 30px; border-radius: 12px; line-height: 1.7; font-size: 1.05rem; white-space: pre-line; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
<div class="app-container">
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        <div class="dashboard-content">
            <h1 class="page-title">My Workout Routine Split</h1>

            <div class="glass-panel" style="padding: 20px; margin-bottom: 25px; display: flex; align-items: center; gap: 15px;">
                <div style="background: rgba(255, 77, 77, 0.1); width: 50px; height: 50px; border-radius: 50px; display: flex; align-items: center; justify-content: center; color: #ff4d4d; font-size: 1.4rem;">
                    <i class="fa-solid fa-dumbbell"></i>
                </div>
                <div>
                    <span style="font-size: 0.8rem; opacity: 0.6; text-transform: uppercase; letter-spacing: 1px;">Current Active Track</span>
                    <h2 style="margin: 0; font-size: 1.3rem; color: #fff;"><?= htmlspecialchars($workout_title) ?></h2>
                </div>
            </div>

            <div class="tabs-nav">
                <button class="tab-btn active" onclick="switchTab(event, 'chest')">Chest</button>
                <button class="tab-btn" onclick="switchTab(event, 'back')">Back</button>
                <button class="tab-btn" onclick="switchTab(event, 'bicep')">Bicep</button>
                <button class="tab-btn" onclick="switchTab(event, 'triceps')">Triceps</button>
                <button class="tab-btn" onclick="switchTab(event, 'abs')">ABS</button>
                <button class="tab-btn" onclick="switchTab(event, 'shoulder')">Shoulder</button>
                <button class="tab-btn" onclick="switchTab(event, 'legs')">Legs</button>
                <button class="tab-btn" onclick="switchTab(event, 'rest')"><i class="fa-solid fa-mug-hot"></i> Rest Day</button>
            </div>

            <?php foreach ($routines as $day => $content): ?>
                <div id="<?= $day ?>" class="tab-content <?= $day === 'chest' ? 'active' : '' ?>">
                    <div class="glass-panel routine-display-card">
                        <h3 style="margin-top: 0; color: #ff4d4d; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px; margin-bottom: 15px; text-transform: capitalize;">
                            <?= $day ?> Focus Guidelines
                        </h3>
                        <p style="margin: 0; opacity: 0.95; font-weight: 300;"><?= htmlspecialchars($content) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>

        </div>
    </main>
</div>
<script src="assets/theme.js"></script>
<script>
function switchTab(evt, dayId) {
    var contents = document.getElementsByClassName("tab-content");
    for (var i = 0; i < contents.length; i++) {
        contents[i].classList.remove("active");
    }
    var buttons = document.getElementsByClassName("tab-btn");
    for (var i = 0; i < buttons.length; i++) {
        buttons[i].classList.remove("active");
    }
    document.getElementById(dayId).classList.add("active");
    evt.currentTarget.classList.add("active");
}
</script>
</body>
</html>