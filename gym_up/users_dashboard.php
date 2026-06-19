<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/auth.php';
require_login(['user']); // Restrict access to logged-in regular gym users only

// Get the logged-in user ID from the session set during login
$user_id = $_SESSION['user_id'];

// Fetch the user's data directly from the unified 'users' table
$query = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();

if ($result && $result->num_rows > 0) {
    $user = $result->fetch_assoc();
} else {
    echo "User profile data not found.";
    exit;
}

// --- Dynamic DB Column Mapping & Fallbacks ---
$name         = htmlspecialchars($user['full_name']);                             // db: full_name
$email        = htmlspecialchars($user['email']);                                 // db: email
$shift        = !empty($user['shift']) ? htmlspecialchars($user['shift']) : 'Not Assigned'; // db: shift
$height       = !empty($user['height']) ? htmlspecialchars($user['height']) : '--';       // db: height
$weight       = !empty($user['weight']) ? htmlspecialchars($user['weight']) : '--';       // db: weight
$workout_plan = !empty($user['workout_plan']) ? htmlspecialchars($user['workout_plan']) : 'Your trainer hasn\'t assigned a workout routine yet.'; // db: workout_plan

// Profile Photo Logic (db: picture)
$pic_file     = !empty($user['picture']) ? $user['picture'] : 'default.png';
$pic_path     = file_exists('uploads/' . $pic_file) ? 'uploads/' . $pic_file : 'uploads/default.png';

// Dynamic Age Calculation Logic (db: dob)
$age = '--';
if (!empty($user['dob']) && $user['dob'] !== '0000-00-00') {
    $birthDate = new DateTime($user['dob']);
    $currentDate = new DateTime();
    $age = $currentDate->diff($birthDate)->y . ' Years';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>if(localStorage.getItem("gym_theme")==="light"){document.documentElement.classList.add("light-mode");}</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UIU GYM | Member Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css"> <style>
        @media(max-width:768px){

    .workout-list{
        grid-template-columns:1fr;
    }

}
        /* Extra custom styling to match your beautiful dark/glass panel setup */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 25px;
            margin-top: 20px;
        }
        @media (max-width: 768px) {
            .dashboard-grid { grid-template-columns: 1fr; }
        }
        .metrics-strip {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 20px;
        }
        .metric-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 15px;
            text-align: center;
        }
        .metric-card i {
            font-size: 1.5rem;
            color: #ff4d4d;
            margin-bottom: 8px;
        }
        .metric-card h3 { font-size: 0.9rem; opacity: 0.7; margin: 0; font-weight: 400; }
        .metric-card p { font-size: 1.3rem; font-weight: 600; margin: 5px 0 0 0; }
        .workout-box {
            background: rgba(255, 77, 77, 0.03);
            border-left: 4px solid #ff4d4d;
            padding: 20px;
            border-radius: 4px 12px 12px 4px;
            white-space: pre-line; /* Keeps linebreaks formatting from textareas intact */
            margin-top: 15px;
            font-size: 1.05rem;
            line-height: 1.6;
        }

        /* Workout List */
/* Workout Grid */
.workout-list{
    display:grid;

    grid-template-columns:repeat(2,1fr);

    gap:20px;

    margin-top:20px;
}

/* Main Card */
.workout-item{
    display:flex;
    justify-content:space-between;
    align-items:center;

    padding:22px;

    border-radius:24px;

    background:rgba(255,255,255,.03);

    border:1px solid rgba(255,255,255,.08);

    position:relative;

    overflow:hidden;

    transition:.3s ease;
}

/* Hover */
.workout-item:hover{
    transform:translateY(-5px);

    border-color:rgba(59,130,246,.35);

    box-shadow:0 10px 30px rgba(0,0,0,.25);
}

/* Glow */
.workout-item::before{
    content:'';

    position:absolute;

    width:160px;
    height:160px;

    background:rgba(59,130,246,.08);

    border-radius:50%;

    right:-70px;
    top:-70px;
}

/* Left Side */
.workout-left{
    display:flex;
    align-items:center;
    gap:18px;
    z-index:2;
}

/* Left Icon Box */
.left-icon{
    width:72px;
    height:72px;

    border-radius:22px;

    display:flex;
    align-items:center;
    justify-content:center;

    font-size:1.5rem;

    color:#fff;
}

/* Colors */
.blue{
    background:linear-gradient(135deg,#3b82f6,#2563eb);
}

.green{
    background:linear-gradient(135deg,#22c55e,#16a34a);
}

.orange{
    background:linear-gradient(135deg,#f59e0b,#ea580c);
}

.purple{
    background:linear-gradient(135deg,#8b5cf6,#7c3aed);
}

.pink{
    background:linear-gradient(135deg,#ec4899,#db2777);
}

.red{
    background:linear-gradient(135deg,#ef4444,#dc2626);
}

.cyan{
    background:linear-gradient(135deg,#06b6d4,#0891b2);
}

/* Text */
.workout-text h3{
    color:#fff;
    font-size:1.8rem;
    margin-bottom:5px;
    font-weight:700;
}

.workout-text p{
    color:#cbd5e1;
    font-size:1.05rem;
}

/* Right Side */
.right-image{
    font-size:4rem;

    opacity:.25;

    z-index:2;
}
    </style>
</head>
<body>
<div class="app-container">
    <?php include 'includes/sidebar.php'; ?>
    
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="dashboard-content">
            <h1 class="page-title">Welcome Back, <?= $name ?>!</h1>
            
            <div class="dashboard-grid">
                <div class="profile-avatar-card glass-panel">
                    <div class="avatar-wrap">
                        <img src="<?= $pic_path ?>" alt="Profile Photo"> 
                    </div>
                    <h2><?= $name ?></h2> 
                    <span class="role-badge role-user">Gym Member</span>
                    <p class="avatar-email" style="margin-bottom: 20px;"><i class="fa-solid fa-envelope"></i> <?= $email ?></p>
                    
                    <div class="metrics-strip">
                        <div class="metric-card">
                            <i class="fa-solid fa-cake-candles"></i>
                            <h3>Age</h3>
                            <p><?= $age ?></p>
                        </div>
                        <div class="metric-card">
                            <i class="fa-solid fa-ruler-vertical"></i>
                            <h3>Height (Inch)</h3>
                            <p><?= $height ?></p>
                        </div>
                        <div class="metric-card">
                            <i class="fa-solid fa-weight-scale"></i>
                            <h3>Weight (KG)</h3>
                            <p><?= $weight ?></p>
                        </div>
                    </div>
                </div>

                <div class="profile-form-card glass-panel" style="padding: 25px;">
                    <div class="panel-header" style="margin-bottom: 20px;">
                        <h2><i class="fa-solid fa-heart-pulse"></i> My Active Routine</h2>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 25px;">
                        <label style="font-weight: 600; font-size: 0.95rem; opacity: 0.8; display: block; margin-bottom: 5px;">
                            <i class="fa-solid fa-clock" style="color: #ff4d4d; margin-right: 5px;"></i> Assigned Shift
                        </label>
                        <p style="font-size: 1.1rem; font-weight: 600; margin: 0; padding-left: 22px;"><?= $shift ?></p>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; font-size: 0.95rem; opacity: 0.8; display: block;">
                            <i class="fa-solid fa-dumbbell" style="color: #ff4d4d; margin-right: 5px;"></i> My Custom Workout Plan
                        </label>
                        <div class="workout-list">

<?php
$plan = json_decode(htmlspecialchars_decode($workout_plan), true);

/* LEFT ICON COLORS */
$colors = [
    "chest" => "blue",
    "back" => "green",
    "bicep" => "orange",
    "triceps" => "purple",
    "abs" => "pink",
    "legs" => "red",
    "shoulder" => "cyan"
];

/* RIGHT SIDE BODY ICONS */
$bodyIcons = [
    "chest" => "🫀",
    "back" => "🏋️",
    "bicep" => "💪",
    "triceps" => "🔥",
    "abs" => "⚡",
    "legs" => "🦵",
    "shoulder" => "🏆"
];

if($plan && is_array($plan)){

foreach($plan as $bodyPart => $exercise){

$part = strtolower($bodyPart);

$color = isset($colors[$part]) ? $colors[$part] : "blue";
$bodyIcon = isset($bodyIcons[$part]) ? $bodyIcons[$part] : "💪";
?>

<div class="workout-item">

    <!-- LEFT -->
    <div class="workout-left">

        <div class="left-icon <?= $color ?>">
            <i class="fa-solid fa-dumbbell"></i>
        </div>

        <div class="workout-text">
    <h3><?= ucfirst($bodyPart) ?></h3>

    <?php
    if(is_array($exercise)){
        echo "<ul style='margin:0;padding-left:18px;'>";
        foreach($exercise as $item){
            echo "<li>" . htmlspecialchars($item) . "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>" . htmlspecialchars($exercise) . "</p>";
    }
    ?>
</div>

    </div>

    <!-- RIGHT -->
    <div class="right-image">
        <?= $bodyIcon ?>
    </div>

</div>

<?php
}
}
?>

</div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<script src="assets/theme.js"></script>
</body>
</html>