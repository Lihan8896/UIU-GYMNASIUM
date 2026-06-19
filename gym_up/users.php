<?php
require_once 'config.php';
require_once 'includes/auth.php';
require_login(['admin']);

$msg = '';

// ── ADD OR EDIT USER ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action  = $_POST['action'];
    $name    = $conn->real_escape_string(trim($_POST['name']));
    $gender  = $conn->real_escape_string($_POST['gen']);
    $contact = $conn->real_escape_string($_POST['num']);
    $dob     = $conn->real_escape_string($_POST['bd']);
    $shift   = $conn->real_escape_string($_POST['shift']);
    $join_d  = $conn->real_escape_string($_POST['join_date']);
    $address = $conn->real_escape_string($_POST['address']);
    $email   = $conn->real_escape_string(trim($_POST['email']));

    if ($action === 'add_user') {
        $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);

        // Check overall unique email matching your strict sign-up logic
        $chk = $conn->query("SELECT user_id FROM users WHERE email='$email'");
        if ($chk && $chk->num_rows > 0) {
            $msg = 'error:That email already has an account.';
        } else {
            // Save everything cleanly to the unified users table
            $sql = "INSERT INTO users (full_name, email, password, gender, contact, dob, shift, join_date, address, role) 
                    VALUES ('$name', '$email', '$pass', '$gender', '$contact', '$dob', '$shift', '$join_d', '$address', 'user')";
            if ($conn->query($sql)) {
                $msg = 'success:User added and account created successfully!';
            } else {
                $msg = 'error:Database insert error: ' . $conn->error;
            }
        }
    }

    if ($action === 'edit_user') {
        $u_id = (int)$_POST['user_id'];
        
        // Ensure email isn't stolen by another user account
        $chk = $conn->query("SELECT user_id FROM users WHERE email='$email' AND user_id != $u_id");
        if ($chk && $chk->num_rows > 0) {
            $msg = 'error:That email is already in use by another account.';
        } else {
            $sql = "UPDATE users SET 
                    full_name='$name', email='$email', gender='$gender', 
                    contact='$contact', dob='$dob', shift='$shift', 
                    join_date='$join_d', address='$address'";
            
            // Update password only if a new password value was provided
            if (!empty($_POST['password'])) {
                $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $sql .= ", password='$pass'";
            }
            
            $sql .= " WHERE user_id=$u_id AND role='user'";
            
            if ($conn->query($sql)) {
                $msg = 'success:User account updated successfully!';
            } else {
                $msg = 'error:Database update error: ' . $conn->error;
            }
        }
    }
}

// ── DELETE USER ───────────────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Delete target user record from the unified users table directly
    $conn->query("DELETE FROM users WHERE user_id=$id AND role='user'");
    header('Location: users.php');
    exit;
}

// ── FETCH UNIFIED USERS ───────────────────────────────────────────────────
$users_list = $conn->query("SELECT * FROM users WHERE role='user' ORDER BY user_id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>if(localStorage.getItem("gym_theme")==="light"){document.documentElement.classList.add("light-mode");}</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UIU GYM | Users</title>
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

            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;">
                <h1 class="page-title" style="margin:0;">Manage Users</h1>
                <button class="primary-btn" onclick="openAddModal()">
                    <i class="fa-solid fa-plus"></i> Add New User
                </button>
            </div>

            <?php
            if ($msg) {
                [$type, $text] = explode(':', $msg, 2);
                $cls = $type === 'success' ? 'alert-success' : 'alert-error';
                $ico = $type === 'success' ? 'fa-check-circle' : 'fa-triangle-exclamation';
                echo "<div class='alert $cls'><i class='fa-solid $ico'></i> " . htmlspecialchars($text) . "</div>";
            }
            ?>

            <div id="userFormPanel" class="glass-panel form-panel" style="margin-bottom:2rem; display:none;">
                <div class="panel-header"><h2 id="formTitle"><i class="fa-solid fa-user-plus"></i> Register New User</h2></div>
                <form method="POST" class="profile-form">
                    <input type="hidden" name="action" id="formAction" value="add_user">
                    <input type="hidden" name="user_id" id="formUserId" value="">
                    
                    <div class="form-grid">
                        <div class="form-group"><label>Full Name</label><input type="text" name="name" id="valName" class="form-control" required></div>
                        <div class="form-group"><label>Gender</label>
                            <select name="gen" id="valGender" class="form-control" required>
                                <option value="Male">Male</option><option value="Female">Female</option>
                            </select>
                        </div>
                        <div class="form-group"><label>Contact</label><input type="text" name="num" id="valContact" class="form-control" required></div>
                        <div class="form-group"><label>Date of Birth</label><input type="date" name="bd" id="valDob" class="form-control" required></div>
                        <div class="form-group"><label>Shift</label>
                            <select name="shift" id="valShift" class="form-control" required>
                                <option value="Morning">Morning</option>
                                <option value="Evening">Evening</option>
                                <option value="Night">Night</option>
                            </select>
                        </div>
                        <div class="form-group"><label>Join Date</label><input type="date" name="join_date" id="valJoinDate" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                        <div class="form-group" style="grid-column:span 2;"><label>Address</label><input type="text" name="address" id="valAddress" class="form-control"></div>
                    </div>
                    <div class="form-section-divider"><span><i class="fa-solid fa-key"></i> Login Settings</span></div>
                    <div class="form-grid">
                        <div class="form-group"><label>Email</label><input type="email" name="email" id="valEmail" class="form-control" required placeholder="user@email.com"></div>
                        <div class="form-group"><label>Password</label>
                            <div class="pass-wrap">
                                <input type="password" name="password" id="userPass" class="form-control" placeholder="Set password">
                                <button type="button" class="pass-toggle" onclick="togglePass('userPass',this)"><i class="fa-solid fa-eye"></i></button>
                            </div>
                            <small id="passNote" style="display:none; opacity:0.6;">Leave blank to preserve current password.</small>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="action-btn" onclick="closeForm()" style="padding:10px 20px;">Cancel</button>
                        <button type="submit" class="primary-btn"><i class="fa-solid fa-floppy-disk"></i> Save User</button>
                    </div>
                </form>
            </div>

            <div class="glass-panel">
                <div class="panel-header"><h2><i class="fa-solid fa-users"></i> All Users</h2></div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User Name</th>
                            <th>Contact</th>
                            <th>Email</th>
                            <th>Shift</th>
                            <th>Join Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($users_list && $users_list->num_rows > 0): ?>
                            <?php while ($row = $users_list->fetch_assoc()): ?>
                            <tr>
                                <td>#<?= $row['user_id'] ?></td>
                                <td>
                                    <div class="cell-user">
                                        <?php
                                        $avatar = (!empty($row['picture']) && file_exists('uploads/' . $row['picture']))
                                            ? 'uploads/' . $row['picture']
                                            : 'https://ui-avatars.com/api/?name=' . urlencode($row['full_name']) . '&background=3b82f6&color=fff';
                                        ?>
                                        <img src="<?= $avatar ?>" alt="">
                                        <span><?= htmlspecialchars($row['full_name']) ?></span>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($row['contact'] ?? '—') ?></td>
                                <td>
                                    <span class="badge active"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($row['email']) ?></span>
                                </td>
                                <td><span class="badge active"><?= htmlspecialchars($row['shift'] ?? '—') ?></span></td>
                                <td><?= !empty($row['join_date']) ? date('M d, Y', strtotime($row['join_date'])) : '—' ?></td>
                                <td>
                                    <button class="btn-primary" style="background:var(--primary-color, #3b82f6); color:white; border:none; padding:5px 8px; border-radius:4px; cursor:pointer;"
                                            onclick='openEditModal(<?= json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <a href="?delete=<?= $row['user_id'] ?>" class="btn-danger"
                                       onclick="return confirm('Completely remove this user profile and registration data?')">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" style="text-align:center;padding:2rem;opacity:.6;">No gym users registered yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </main>
</div>
<script src="assets/theme.js"></script>
<script>
function togglePass(id, btn){
    var inp = document.getElementById(id);
    var icon = btn.querySelector('i');
    if(inp.type==='password'){ inp.type='text'; icon.className='fa-solid fa-eye-slash'; }
    else { inp.type='password'; icon.className='fa-solid fa-eye'; }
}

function openAddModal() {
    document.getElementById('formAction').value = "add_user";
    document.getElementById('formUserId').value = "";
    document.getElementById('formTitle').innerHTML = '<i class="fa-solid fa-user-plus"></i> Register New User';
    
    // Clear inputs
    document.getElementById('valName').value = "";
    document.getElementById('valGender').value = "Male";
    document.getElementById('valContact').value = "";
    document.getElementById('valDob').value = "";
    document.getElementById('valShift').value = "Morning";
    document.getElementById('valAddress').value = "";
    document.getElementById('valEmail').value = "";
    
    document.getElementById('userPass').required = true;
    document.getElementById('userPass').placeholder = "Set a password";
    document.getElementById('passNote').style.display = "none";
    
    var panel = document.getElementById('userFormPanel');
    panel.style.display = "block";
    panel.classList.add('active');
}

function openEditModal(data) {
    document.getElementById('formAction').value = "edit_user";
    document.getElementById('formUserId').value = data.user_id;
    document.getElementById('formTitle').innerHTML = '<i class="fa-solid fa-user-gear"></i> Edit User Profile';
    
    // Map values safely
    document.getElementById('valName').value = data.full_name;
    document.getElementById('valGender').value = data.gender || "Male";
    document.getElementById('valContact').value = data.contact || "";
    document.getElementById('valDob').value = data.dob || "";
    document.getElementById('valShift').value = data.shift || "Morning";
    document.getElementById('valJoinDate').value = data.join_date || "<?= date('Y-m-d') ?>";
    document.getElementById('valAddress').value = data.address || "";
    document.getElementById('valEmail').value = data.email;
    
    document.getElementById('userPass').required = false;
    document.getElementById('userPass').placeholder = "Type to update password";
    document.getElementById('passNote').style.display = "block";
    
    var panel = document.getElementById('userFormPanel');
    panel.style.display = "block";
    panel.classList.add('active');
}

function closeForm() {
    var panel = document.getElementById('userFormPanel');
    panel.classList.remove('active');
    panel.style.display = "none";
}

// Persist visibility layer if handled backend errors occurred
<?php if ($msg && strpos($msg,'error:') === 0): ?>
    document.getElementById('userFormPanel').style.display = "block";
    document.getElementById('userFormPanel').classList.add('active');
<?php endif; ?>
</script>
</body>
</html>