<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/auth.php';
require_login(['user']);

$user_id = $_SESSION['user_id'];
$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    // Collect and sanitize form field arrays
    $full_name = trim($_POST['full_name']);
    $email     = trim($_POST['email']);
    $contact   = trim($_POST['contact'] ?? '');
    $dob       = trim($_POST['dob'] ?? '');
    $address   = trim($_POST['address'] ?? '');
    $current_date = date('Y-m-d');

if (!empty($dob) && $dob > $current_date) {
    $error = 'Date of Birth cannot be in the future.';
}
    $height    = trim($_POST['height'] ?? '');
    $weight    = trim($_POST['weight'] ?? '');
    $new_pass  = trim($_POST['new_password'] ?? '');
    $confirm   = trim($_POST['confirm_password'] ?? '');

    // 1. Check if email is unique to other accounts
    $stmt_chk = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
    $stmt_chk->bind_param("si", $email, $user_id);
    $stmt_chk->execute();
    $res_chk = $stmt_chk->get_result();
    
    if ($res_chk && $res_chk->num_rows > 0) {
        $error = 'That email is already in use by another account.';
    }
    $stmt_chk->close();

    // 2. Profile Photo Upload Processing Logic
    $filename = '';
    if (!$error && !empty($_FILES['picture']['name'])) {
        $ext     = strtolower(pathinfo($_FILES['picture']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];
        if (!in_array($ext, $allowed)) {
            $error = 'Only image files are allowed.';
        } elseif ($_FILES['picture']['size'] > 2 * 1024 * 1024) {
            $error = 'Image must be under 2 MB.';
        } else {
            $filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['picture']['tmp_name'], 'uploads/' . $filename)) {
                $_SESSION['user_picture'] = 'uploads/' . $filename;
            } else {
                $filename = ''; // Reset if upload fails
            }
        }
    }

    // 3. Process General Context Modifications 
    if (!$error) {
        $pass_hash = null;
        if ($new_pass !== '') {
            if ($new_pass !== $confirm) {
                $error = 'Passwords do not match.';
            } else {
                $pass_hash = password_hash($new_pass, PASSWORD_DEFAULT);
            }
        }

        if (!$error) {
            // Build absolute query depending on updates to image or pass keys
            $sql = "UPDATE users SET full_name = ?, email = ?, contact = ?, dob = ?, address = ?, height = ?, weight = ?";
            
            if ($pass_hash !== null) { $sql .= ", password = '" . $conn->real_escape_string($pass_hash) . "'"; }
            if ($filename !== '') { $sql .= ", picture = '" . $conn->real_escape_string($filename) . "'"; }
            
            $sql .= " WHERE user_id = ?";
            
            $stmt_upd = $conn->prepare($sql);
            // Handle conversions for empty dates safely
            $dob_val = (!empty($dob)) ? $dob : null;
            
            $stmt_upd->bind_param("sssssssi", $full_name, $email, $contact, $dob_val, $address, $height, $weight, $user_id);
            
            if ($stmt_upd->execute()) {
                $_SESSION['user_name'] = $full_name;
                $success = 'Profile updated successfully!';
            } else {
                $error = 'Database error occurred. Could not update record details.';
            }
            $stmt_upd->close();
        }
    }
}

// Fetch complete, real-time up-to-date row records from DB
$stmt_get = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt_get->bind_param("i", $user_id);
$stmt_get->execute();
$row = $stmt_get->get_result()->fetch_assoc();
$stmt_get->close();

$name       = htmlspecialchars($row['full_name'] ?? '');
$email_val  = htmlspecialchars($row['email'] ?? '');
$contact_val= htmlspecialchars($row['contact'] ?? '');
$dob_val    = htmlspecialchars($row['dob'] ?? '');
$address_val= htmlspecialchars($row['address'] ?? '');
$height_val = htmlspecialchars($row['height'] ?? '');
$weight_val = htmlspecialchars($row['weight'] ?? '');
$pic        = !empty($row['picture']) ? 'uploads/' . $row['picture'] : 'uploads/default.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>if(localStorage.getItem("gym_theme")==="light"){document.documentElement.classList.add("light-mode");}</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UIU GYM | My Profile</title>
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
            <h1 class="page-title">My Profile</h1>

            <?php if ($success): ?>
                <div class="alert alert-success"><i class="fa-solid fa-check-circle"></i> <?= $success ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="profile-layout">
                <div class="profile-avatar-card glass-panel">
                    <div class="avatar-wrap">
                        <img id="avatarPreview" src="<?= $pic ?>" alt="Profile Photo">
                        <label class="avatar-edit-btn" for="pictureInput" title="Change photo">
                            <i class="fa-solid fa-camera"></i>
                        </label>
                    </div>
                    <h2><?= $name ?></h2>
                    <span class="role-badge role-user">User</span>
                    <p class="avatar-email"><?= $email_val ?></p>
                </div>

                <div class="profile-form-card glass-panel">
                    <div class="panel-header">
                        <h2><i class="fa-solid fa-pen-to-square"></i> Edit Profile Information</h2>
                    </div>
                    <form method="POST" enctype="multipart/form-data" class="profile-form">
                        <input type="hidden" name="action" value="update_profile">
                        <input type="file" id="pictureInput" name="picture" accept="image/*" style="display:none">
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label><i class="fa-solid fa-user"></i> Full Name</label>
                                <input type="text" name="full_name" class="form-control" value="<?= $name ?>" required>
                            </div>
                            <div class="form-group">
                                <label><i class="fa-solid fa-envelope"></i> Email</label>
                                <input type="email" name="email" class="form-control" value="<?= $email_val ?>" required>
                            </div>
                            <div class="form-group">
                                <label><i class="fa-solid fa-phone"></i> Contact Number</label>
                                <input type="text" name="contact" class="form-control" value="<?= $contact_val ?>" placeholder="e.g. +88017xxxxxxxx">
                            </div>
                            <div class="form-group">
                                <label><i class="fa-solid fa-calendar-days"></i> Date of Birth</label>
                                <input type="date" name="dob" class="form-control" value="<?= $dob_val ?>">
                            </div>
                            <div class="form-group">
                                <label><i class="fa-solid fa-ruler-vertical"></i> Height (Inch)</label>
                                <input type="text" name="height" class="form-control" value="<?= $height_val ?>" placeholder="e.g. 5' 9\" or 175 cm">
                            </div>
                            <div class="form-group">
                                <label><i class="fa-solid fa-weight-scale"></i> Weight (KG)</label>
                                <input type="text" name="weight" class="form-control" value="<?= $weight_val ?>" placeholder="e.g. 72 kg">
                            </div>
                        </div>

                        <div class="form-group" style="margin-top: 15px;">
                            <label><i class="fa-solid fa-location-dot"></i> Home Address</label>
                            <textarea name="address" class="form-control" rows="2" style="resize: vertical;" placeholder="Enter your full address details..."><?= $address_val ?></textarea>
                        </div>

                        <div class="form-section-divider" style="margin-top: 25px;"><span>Change Password <span style="font-weight:400;opacity:.6">(leave blank to keep current)</span></span></div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label><i class="fa-solid fa-lock"></i> New Password</label>
                                <div class="pass-wrap">
                                    <input type="password" name="new_password" id="newPass" class="form-control" placeholder="New password">
                                    <button type="button" class="pass-toggle" onclick="togglePass('newPass',this)"><i class="fa-solid fa-eye"></i></button>
                                </div>
                            </div>
                            <div class="form-group">
                                <label><i class="fa-solid fa-lock"></i> Confirm Password</label>
                                <div class="pass-wrap">
                                    <input type="password" name="confirm_password" id="confPass" class="form-control" placeholder="Confirm password">
                                    <button type="button" class="pass-toggle" onclick="togglePass('confPass',this)"><i class="fa-solid fa-eye"></i></button>
                                </div>
                            </div>
                        </div>

                        <div class="form-actions" style="margin-top: 25px;">
                            <button type="submit" class="primary-btn"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>
<script src="assets/theme.js"></script>
<script>
document.getElementById('pictureInput').addEventListener('change', function(){
    if(this.files && this.files[0]){
        document.getElementById('avatarPreview').src = URL.createObjectURL(this.files[0]);
    }
});
function togglePass(id, btn){
    var inp = document.getElementById(id);
    var icon = btn.querySelector('i');
    if(inp.type==='password'){ inp.type='text'; icon.className='fa-solid fa-eye-slash'; }
    else { inp.type='password'; icon.className='fa-solid fa-eye'; }
}
</script>
</body>
</html>