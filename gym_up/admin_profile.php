<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/auth.php';
require_login(['admin']);

// We need admin_id in session; fetch it from DB if not set
if (!isset($_SESSION['admin_id'])) {
    $an  = $conn->real_escape_string($_SESSION['admin']);
    $res = $conn->query("SELECT admin_id FROM admins WHERE admin_name='$an' LIMIT 1");
    if ($res && $r = $res->fetch_assoc()) {
        $_SESSION['admin_id'] = $r['admin_id'];
    }
}
$admin_id = $_SESSION['admin_id'];
$success  = '';
$error    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $admin_name = $conn->real_escape_string(trim($_POST['admin_name']));
    $email      = $conn->real_escape_string(trim($_POST['email']));
    $new_pass   = trim($_POST['new_password'] ?? '');
    $confirm    = trim($_POST['confirm_password'] ?? '');

    $chk = $conn->query("SELECT admin_id FROM admins WHERE admin_email='$email' AND admin_id != $admin_id");
    if ($chk && $chk->num_rows > 0) {
        $error = 'That email is already in use.';
    } else {
        $pic_sql = '';
        if (!empty($_FILES['picture']['name'])) {
            $ext     = strtolower(pathinfo($_FILES['picture']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif','webp'];
            if (!in_array($ext, $allowed)) {
                $error = 'Only image files are allowed.';
            } elseif ($_FILES['picture']['size'] > 2 * 1024 * 1024) {
                $error = 'Image must be under 2 MB.';
            } else {
                $filename = 'admin_' . $admin_id . '_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['picture']['tmp_name'], 'uploads/' . $filename);
                $pic_sql = ", profile_picture='uploads/$filename'";
                $_SESSION['admin_picture'] = 'uploads/' . $filename;
            }
        }

        if (!$error) {
            $pass_sql = '';
            if ($new_pass !== '') {
                if ($new_pass !== $confirm) {
                    $error = 'Passwords do not match.';
                } else {
                    $hash     = password_hash($new_pass, PASSWORD_DEFAULT);
                    $pass_sql = ", admin_password='$hash'";
                }
            }
            if (!$error) {
                $conn->query("UPDATE admins SET admin_name='$admin_name', admin_email='$email'$pass_sql$pic_sql WHERE admin_id=$admin_id");
                $_SESSION['admin'] = $admin_name;
                $success = 'Profile updated successfully!';
            }
        }
    }
}

$row       = $conn->query("SELECT * FROM admins WHERE admin_id=$admin_id")->fetch_assoc();
$name      = htmlspecialchars($row['admin_name']);
$email_val = htmlspecialchars($row['admin_email']);
$pic_raw   = $row['profile_picture'] ?? 'uploads/default.png';
$pic       = file_exists($pic_raw) ? $pic_raw : 'uploads/default.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>if(localStorage.getItem("gym_theme")==="light"){document.documentElement.classList.add("light-mode");}</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UIU GYM | Admin Profile</title>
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
            <h1 class="page-title">Admin Profile</h1>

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
                    <span class="role-badge role-admin">Admin</span>
                    <p class="avatar-email"><?= $email_val ?></p>
                </div>

                <div class="profile-form-card glass-panel">
                    <div class="panel-header">
                        <h2><i class="fa-solid fa-pen-to-square"></i> Edit Profile</h2>
                    </div>
                    <form method="POST" enctype="multipart/form-data" class="profile-form">
                        <input type="hidden" name="action" value="update_profile">
                        <input type="file" id="pictureInput" name="picture" accept="image/*" style="display:none">
                        <div class="form-grid">
                            <div class="form-group">
                                <label><i class="fa-solid fa-user-shield"></i> Admin Name</label>
                                <input type="text" name="admin_name" class="form-control" value="<?= $name ?>" required>
                            </div>
                            <div class="form-group">
                                <label><i class="fa-solid fa-envelope"></i> Email</label>
                                <input type="email" name="email" class="form-control" value="<?= $email_val ?>" required>
                            </div>
                        </div>
                        <div class="form-section-divider"><span>Change Password <span style="font-weight:400;opacity:.6">(leave blank to keep current)</span></span></div>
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
                        <div class="form-actions">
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
