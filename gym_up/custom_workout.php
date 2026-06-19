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

// Fetch user data along with existing custom details if any
$stmt = $conn->prepare("SELECT full_name, email, workout_plan, is_custom_workout FROM users WHERE user_id = ? AND role = 'user'");
$stmt->bind_param("i", $target_user_id);
$stmt->execute();
$user_res = $stmt->get_result();

if ($user_res->num_rows === 0) {
    header("Location: assign_plans.php");
    exit;
}
$user_data = $user_res->fetch_assoc();
$stmt->close();

// Parse existing JSON/text data from workout_plan field if it exists
$routines = [
    'chest' => '', 'back' => '', 'bicep' => '', 'triceps' => '',
    'abs' => '', 'shoulder' => '', 'legs' => '', 'rest' => ''
];

if (!empty($user_data['workout_plan']) && $user_data['is_custom_workout'] == 1) {
    $decoded = json_decode($user_data['workout_plan'], true);
    if (is_array($decoded)) {
        $routines = array_merge($routines, $decoded);
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'save_custom') {
        $custom_data = [
    'chest'    => array_values(array_filter($_POST['chest'] ?? [])),
    'back'     => array_values(array_filter($_POST['back'] ?? [])),
    'bicep'    => array_values(array_filter($_POST['bicep'] ?? [])),
    'triceps'  => array_values(array_filter($_POST['triceps'] ?? [])),
    'abs'      => array_values(array_filter($_POST['abs'] ?? [])),
    'shoulder' => array_values(array_filter($_POST['shoulder'] ?? [])),
    'legs'     => array_values(array_filter($_POST['legs'] ?? [])),
    'rest'     => $_POST['rest'] ?? ''
];
        
        // Encode to JSON string format to store everything inside 'workout_plan' safely
        $json_string = json_encode($custom_data, JSON_UNESCAPED_UNICODE);
        
        // Update user record: set template to null and flip custom flag on
        $upd = $conn->prepare("UPDATE users SET workout_plan = ?, workout_template_id = NULL, is_custom_workout = 1 WHERE user_id = ?");
        $upd->bind_param("si", $json_string, $target_user_id);
        
        if ($upd->execute()) {
            $success = "Custom workout plan saved successfully for " . htmlspecialchars($user_data['full_name']);
            $user_data['is_custom_workout'] = 1;
            $routines = $custom_data;
        } else {
            $error = "Failed to update database record.";
        }
        $upd->close();
    } elseif (isset($_POST['action']) && $_POST['action'] === 'clear_custom') {
        // Revert back to completely clean state
        $upd = $conn->prepare("UPDATE users SET workout_plan = NULL, is_custom_workout = 0 WHERE user_id = ?");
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
    <title>UIU GYM | Custom Workout Override</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
    <style>
.workout-row{
    display:flex;
    gap:10px;
    margin-bottom:10px;
}

.workout-row select{
    flex:1;
}

.add-btn,
.remove-btn{
    width:40px;
    height:40px;
    border:none;
    border-radius:8px;
    cursor:pointer;
    font-size:18px;
}

.add-btn{
    background:#22c55e;
    color:white;
}

.remove-btn{
    background:#ef4444;
    color:white;
}
</style>
</head>
<body>
<div class="app-container">
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        <div class="dashboard-content">
            <h1 class="page-title">Custom Workout Split</h1>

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
                    Writing here overrides any template assigned to this user and locks this schedule to their profile.
                </p>
            </div>

            <div class="glass-panel" style="padding: 30px;">
                <form method="POST" class="profile-form">
                    <input type="hidden" name="action" value="save_custom">
                    
                    <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
    <label><i class="fa-solid fa-dumbbell"></i> Chest Routine</label>

    <div id="chest-container">
        <div class="workout-row">
            <select name="chest[]">
                <option value="">-- Select Chest Workout --</option>
                <option value="Bench Press - 3 Sets x 12 Reps">Bench Press - 3 Sets x 12 Reps</option>
                <option value="Incline Dumbbell Press - 3 Sets x 10 Reps">Incline Dumbbell Press - 3 Sets x 10 Reps</option>
                <option value="Chest Fly - 3 Sets x 15 Reps">Chest Fly - 3 Sets x 15 Reps</option>
                <option value="Push Up - 4 Sets x 20 Reps">Push Up - 4 Sets x 20 Reps</option>
            </select>

            <button type="button" class="add-btn"
                onclick="addWorkout('chest-container', this)">
                +
            </button>
        </div>
    </div>
</div>
<div class="form-group">
    <label><i class="fa-solid fa-dumbbell"></i> Back Routine</label>
                        <div id="back-container">
    <div class="workout-row">
        <select name="back[]">
    <option value="">-- Select Back Workout --</option>
    <option value="Lat Pulldown - 3 Sets x 12 Reps">Lat Pulldown - 3 Sets x 12 Reps</option>
    <option value="Seated Row - 3 Sets x 12 Reps">Seated Row - 3 Sets x 12 Reps</option>
    <option value="Deadlift - 4 Sets x 8 Reps">Deadlift - 4 Sets x 8 Reps</option>
    <option value="Pull Up - 3 Sets x 10 Reps">Pull Up - 3 Sets x 10 Reps</option>
</select>
  <button type="button" class="add-btn"
            onclick="addWorkout('back-container', this)">
            +
        </button>
    </div>
</div>
</div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-dumbbell"></i> Bicep Routine</label>
                            

<div id="bicep-container">
    <div class="workout-row">
        <select name="bicep[]">
    <option value="">-- Select Bicep Workout --</option>
    <option value="Barbell Curl - 3 Sets x 12 Reps">Barbell Curl - 3 Sets x 12 Reps</option>
    <option value="Hammer Curl - 3 Sets x 12 Reps">Hammer Curl - 3 Sets x 12 Reps</option>
    <option value="Preacher Curl - 3 Sets x 10 Reps">Preacher Curl - 3 Sets x 10 Reps</option>
    <option value="Cable Curl - 3 Sets x 15 Reps">Cable Curl - 3 Sets x 15 Reps</option>
</select>
 <button type="button" class="add-btn"
            onclick="addWorkout('bicep-container', this)">
            +
        </button>
    </div>
</div>
</div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-dumbbell"></i> Triceps Routine</label>
                            

<div id="triceps-container">
      <div class="workout-row">
        <select name="triceps[]">
    <option value="">-- Select Triceps Workout --</option>
    <option value="Tricep Pushdown - 3 Sets x 12 Reps">Tricep Pushdown - 3 Sets x 12 Reps</option>
    <option value="Skull Crusher - 3 Sets x 10 Reps">Skull Crusher - 3 Sets x 10 Reps</option>
    <option value="Bench Dip - 3 Sets x 15 Reps">Bench Dip - 3 Sets x 15 Reps</option>
    <option value="Overhead Extension - 3 Sets x 12 Reps">Overhead Extension - 3 Sets x 12 Reps</option>
</select>
    <button type="button" class="add-btn"
            onclick="addWorkout('triceps-container', this)">
            +
        </button>
    </div>
</div>
</div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-dumbbell"></i> ABS Routine</label>
                            

<div id="abs-container">
     <div class="workout-row">
        <select name="abs[]">
    <option value="">-- Select ABS Workout --</option>
    <option value="Crunches - 3 Sets x 20 Reps">Crunches - 3 Sets x 20 Reps</option>
    <option value="Leg Raise - 3 Sets x 15 Reps">Leg Raise - 3 Sets x 15 Reps</option>
    <option value="Russian Twist - 3 Sets x 20 Reps">Russian Twist - 3 Sets x 20 Reps</option>
    <option value="Plank - 3 Sets x 60 Sec">Plank - 3 Sets x 60 Sec</option>
</select>
    <button type="button" class="add-btn"
            onclick="addWorkout('abs-container', this)">
            +
        </button>
    </div>
</div>
</div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-dumbbell"></i> Shoulder Routine</label>
                            

<div id="shoulder-container">
     <div class="workout-row">
        <select name="shoulder[]">

    <option value="">-- Select Shoulder Workout --</option>
    <option value="Shoulder Press - 3 Sets x 12 Reps">Shoulder Press - 3 Sets x 12 Reps</option>
    <option value="Lateral Raise - 3 Sets x 15 Reps">Lateral Raise - 3 Sets x 15 Reps</option>
    <option value="Front Raise - 3 Sets x 12 Reps">Front Raise - 3 Sets x 12 Reps</option>
    <option value="Arnold Press - 3 Sets x 10 Reps">Arnold Press - 3 Sets x 10 Reps</option>
</select>
    <button type="button" class="add-btn"
            onclick="addWorkout('shoulder-container', this)">
            +
        </button>
    </div>
</div>
</div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-dumbbell"></i> Legs Routine</label>
                            

<div id="legs-container">
     <div class="workout-row">
        <select name="legs[]">
    <option value="">-- Select Leg Workout --</option>
    <option value="Squat - 4 Sets x 12 Reps">Squat - 4 Sets x 12 Reps</option>
    <option value="Leg Press - 3 Sets x 12 Reps">Leg Press - 3 Sets x 12 Reps</option>
    <option value="Lunges - 3 Sets x 15 Reps">Lunges - 3 Sets x 15 Reps</option>
    <option value="Leg Extension - 3 Sets x 12 Reps">Leg Extension - 3 Sets x 12 Reps</option>
</select>
    <button type="button" class="add-btn"
            onclick="addWorkout('legs-container', this)">
            +
        </button>
    </div>
</div>
</div>
                        <div class="form-group">
                            <label><i class="fa-solid fa-couch"></i> Rest Day Recommendation</label>
                            

<div id="rest-container">
     <div class="workout-row">
        <select name="rest[]">
    <option value="">-- Select Rest Day --</option>
    <option value="Sunday">Sunday</option>
    <option value="Monday">Monday</option>
    <option value="Tuesday">Tuesday</option>
    <option value="Wednesday">Wednesday</option>
    <option value="Thursday">Thursday</option>
    <option value="Friday">Friday</option>
    <option value="Saturday">Saturday</option>
</select>
    <button type="button" class="add-btn"
            onclick="addWorkout('rest-container', this)">
            +
        </button>
    </div>
</div>
</div>
                    </div>

                    <div class="form-actions" style="margin-top: 30px; display: flex; gap: 15px;">
                        <button type="submit" class="primary-btn"><i class="fa-solid fa-floppy-disk"></i> Update Custom Routine</button>
                        
                        <?php if($user_data['is_custom_workout']): ?>
                            <button type="submit" name="action" value="clear_custom" class="primary-btn" style="background: rgba(239, 68, 68, 0.2); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3);" onclick="return confirm('Remove standalone custom workout and reset mapping?')">
                                <i class="fa-solid fa-trash-can"></i> Clear & Revert to Templates
                            </button>
                        <?php endif; ?>
                        
                        <a href="assign_plans.php" class="primary-btn" style="background: rgba(255,77,77,1); border: 1px solid rgba(255,255,255,0.1); color: #fff; text-align:center; line-height:35px; text-decoration:none;">Back</a>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
<script>
function addWorkout(containerId, btn){

    let row = btn.parentElement.cloneNode(true);

    let select = row.querySelector('select');
    select.selectedIndex = 0;

    let button = row.querySelector('button');

    button.innerHTML = '-';
    button.className = 'remove-btn';

    button.onclick = function(){
        row.remove();
    };

    document.getElementById(containerId).appendChild(row);
}
</script>
<script src="assets/theme.js"></script>
</body>
</html>