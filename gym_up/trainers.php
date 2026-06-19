<?php
require_once 'config.php';
require_once 'includes/auth.php';
require_login(['admin']);

$msg = '';

// Handle Add or Edit Trainer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $name   = $_POST['name'];
    $email  = $_POST['email'];
    $gen    = $_POST['gen'];
    $join   = $_POST['join_date'];
    $num    = $_POST['num'];
    $add    = $_POST['address'];
    $shift  = $_POST['shift'];
    $bd     = $_POST['bd'];
    $salary = !empty($_POST['salary']) ? (double)$_POST['salary'] : 0.00; // Capture salary input cleanly

    if ($action === 'add_trainer') {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // Secure password hashing
        
        // Check for duplicate emails
        $check_email = $conn->prepare("SELECT t_id FROM trainer WHERE t_email = ?");
        $check_email->bind_param("s", $email);
        $check_email->execute();
        $check_email->store_result();
        
        if ($check_email->num_rows > 0) {
            $msg = 'error:Email is already assigned to another trainer.';
            $check_email->close();
        } else {
            $check_email->close();
            // Added t_salary column to the query mapping
            $stmt = $conn->prepare("INSERT INTO trainer (t_name, t_email, t_password, t_gen, t_join, t_num, t_add, t_shift, t_bd, t_salary) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssssd", $name, $email, $password, $gen, $join, $num, $add, $shift, $bd, $salary);
            if ($stmt->execute()) {
                $msg = 'success:Trainer added cleanly with salary settings successfully!';
            } else {
                $msg = 'error:Could not save profile: ' . $conn->error;
            }
            $stmt->close();
        }
    }

    if ($action === 'edit_trainer') {
        $id = (int)$_POST['trainer_id'];

        if (!empty($_POST['password'])) {
            // Updating password along with the updated salary value
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE trainer SET t_name=?, t_email=?, t_password=?, t_gen=?, t_join=?, t_num=?, t_add=?, t_shift=?, t_bd=?, t_salary=? WHERE t_id=?");
            $stmt->bind_param("sssssssssdi", $name, $email, $password, $gen, $join, $num, $add, $shift, $bd, $salary, $id);
        } else {
            // Updating metrics without changing the current password strings
            $stmt = $conn->prepare("UPDATE trainer SET t_name=?, t_email=?, t_gen=?, t_join=?, t_num=?, t_add=?, t_shift=?, t_bd=?, t_salary=? WHERE t_id=?");
            $stmt->bind_param("ssssssssdi", $name, $email, $gen, $join, $num, $add, $shift, $bd, $salary, $id);
        }

        if ($stmt->execute()) {
            $msg = 'success:Trainer profile updated successfully!';
        } else {
            $msg = 'error:Could not update profile: ' . $conn->error;
        }
        $stmt->close();
    }
}

// Handle Delete Trainer
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM trainer WHERE t_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: trainers.php");
    exit;
}

$trainers = $conn->query("SELECT * FROM trainer ORDER BY t_id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>if(localStorage.getItem("gym_theme")==="light"){document.documentElement.classList.add("light-mode");}</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UIU GYM | Trainers</title>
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
                
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h1 class="page-title" style="margin: 0;">Manage Trainers</h1>
                    <button class="primary-btn" onclick="openAddModal()"><i class="fa-solid fa-plus"></i> Add New Trainer</button>
                </div>

                <?php
                if ($msg) {
                    [$type, $text] = explode(':', $msg, 2);
                    $cls = $type === 'success' ? 'alert-success' : 'alert-error';
                    $ico = $type === 'success' ? 'fa-check-circle' : 'fa-triangle-exclamation';
                    echo "<div class='alert $cls' style='margin-bottom: 1.5rem;'><i class='fa-solid $ico'></i> " . htmlspecialchars($text) . "</div>";
                }
                ?>

                <div id="trainerFormPanel" class="glass-panel form-panel" style="margin-bottom: 2rem; display: none;">
                    <div class="panel-header"><h2 id="formTitle"><i class="fa-solid fa-user-plus"></i> Hire New Trainer</h2></div>
                    <form method="POST">
                        <input type="hidden" name="action" id="formAction" value="add_trainer">
                        <input type="hidden" name="trainer_id" id="formTrainerId" value="">
                        
                        <div class="form-grid">
                            <div class="form-group"><label>Full Name</label><input type="text" name="name" id="valName" class="form-control" required></div>
                            <div class="form-group"><label>Email Address</label><input type="email" name="email" id="valEmail" class="form-control" required></div>
                            <div class="form-group"><label>Gender</label>
                                <select name="gen" id="valGender" class="form-control" required>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>
                            <div class="form-group"><label>Contact</label><input type="text" name="num" id="valContact" class="form-control" required></div>
                            <div class="form-group"><label>Birth Date</label><input type="date" name="bd" id="valDob" class="form-control" required></div>
                            <div class="form-group"><label>Shift</label>
                                <select name="shift" id="valShift" class="form-control" required>
                                    <option value="Morning">Morning</option>
                                    <option value="Evening">Evening</option>
                                </select>
                            </div>
                            <div class="form-group"><label>Hire Date</label><input type="date" name="join_date" id="valJoinDate" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                            <div class="form-group"><label>Base Monthly Salary</label><input type="number" step="0.01" min="0" name="salary" id="valSalary" class="form-control" placeholder="0.00" required></div>
                            <div class="form-group" style="grid-column: span 2;"><label>Address</label><input type="text" name="address" id="valAddress" class="form-control"></div>
                        </div>

                        <div class="form-section-divider" style="margin: 1.5rem 0 1rem 0; border-top: 1px dashed rgba(255,255,255,0.1); padding-top: 1rem;">
                            <span><i class="fa-solid fa-key"></i> Security Settings</span>
                        </div>

                        <div class="form-grid">
                            <div class="form-group" style="grid-column: span 2;">
                                <label id="passLabel">Login Password</label>
                                <input type="password" name="password" id="trainerPass" class="form-control" placeholder="Create secure password">
                                <small id="passNote" style="display: none; opacity: 0.6; margin-top: 4px; display: block;">Leave blank to preserve current password.</small>
                            </div>
                        </div>

                        <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 1.5rem;">
                            <button type="button" class="action-btn" onclick="closeForm()" style="padding: 10px 20px;">Cancel</button>
                            <button type="submit" class="primary-btn"><i class="fa-solid fa-floppy-disk"></i> Save Trainer</button>
                        </div>
                    </form>
                </div>

                <div class="glass-panel">
                    <div class="panel-header"><h2><i class="fa-solid fa-users"></i> Registered Trainers</h2></div>
                    <table class="data-table">
                        <thead><tr><th>ID</th><th>Trainer Name</th><th>Email</th><th>Contact</th><th>Shift</th><th>Salary</th><th>Join Date</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php if($trainers && $trainers->num_rows > 0): ?>
                                <?php while($row = $trainers->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?= $row['t_id'] ?></td>
                                    <td>
                                        <div class="cell-user">
                                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($row['t_name']) ?>&background=6366f1&color=fff" alt="">
                                            <span><?= htmlspecialchars($row['t_name']) ?></span>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($row['t_email']) ?></td>
                                    <td><?= htmlspecialchars($row['t_num']) ?></td>
                                    <td><span class="badge active"><?= htmlspecialchars($row['t_shift']) ?></span></td>
                                    <td><strong><?= number_format($row['t_salary'] ?? 0, 2) ?></strong></td>
                                    <td><?= date('M d, Y', strtotime($row['t_join'])) ?></td>
                                    <td>
                                        <div style="display:flex; gap:8px;">
                                            <button type="button" class="btn-primary" style="background:var(--primary-color, #3b82f6); color:white; border:none; padding:5px 8px; border-radius:4px; cursor:pointer;" onclick='openEditModal(<?= json_encode($row) ?>)'>
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                            <a href="?delete=<?= $row['t_id'] ?>" class="btn-danger" style="padding: 5px 8px;" onclick="return confirm('Are you sure you want to completely remove this trainer account?')">
                                                <i class="fa-solid fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="8" style="text-align:center; padding:2rem; opacity:0.6;">No trainers found. Add one above!</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </main>
    </div>

    <script src="assets/theme.js"></script>
    <script>
    function openAddModal() {
        document.getElementById('formAction').value = "add_trainer";
        document.getElementById('formTrainerId').value = "";
        document.getElementById('formTitle').innerHTML = '<i class="fa-solid fa-user-plus"></i> Hire New Trainer';
        
        // Reset Inputs
        document.getElementById('valName').value = "";
        document.getElementById('valEmail').value = "";
        document.getElementById('valGender').value = "Male";
        document.getElementById('valContact').value = "";
        document.getElementById('valDob').value = "";
        document.getElementById('valShift').value = "Morning";
        document.getElementById('valSalary').value = "";
        document.getElementById('valAddress').value = "";
        
        document.getElementById('trainerPass').required = true;
        document.getElementById('trainerPass').placeholder = "Create secure password";
        document.getElementById('passNote').style.display = "none";
        
        var panel = document.getElementById('trainerFormPanel');
        panel.style.display = "block";
        panel.classList.add('active');
    }

    function openEditModal(trainer) {
        document.getElementById('formAction').value = "edit_trainer";
        document.getElementById('formTrainerId').value = trainer.t_id;
        document.getElementById('formTitle').innerHTML = '<i class="fa-solid fa-user-gear"></i> Modify Trainer Information';
        
        // Map elements safely
        document.getElementById('valName').value = trainer.t_name;
        document.getElementById('valEmail').value = trainer.t_email;
        document.getElementById('valGender').value = trainer.t_gen || "Male";
        document.getElementById('valContact').value = trainer.t_num || "";
        document.getElementById('valDob').value = trainer.t_bd || "";
        document.getElementById('valShift').value = trainer.t_shift || "Morning";
        document.getElementById('valJoinDate').value = trainer.t_join;
        document.getElementById('valSalary').value = trainer.t_salary || "0.00";
        document.getElementById('valAddress').value = trainer.t_add || "";
        
        document.getElementById('trainerPass').required = false;
        document.getElementById('trainerPass').placeholder = "••••••••";
        document.getElementById('passNote').style.display = "block";
        
        var panel = document.getElementById('trainerFormPanel');
        panel.style.display = "block";
        panel.classList.add('active');
    }

    function closeForm() {
        var panel = document.getElementById('trainerFormPanel');
        panel.classList.remove('active');
        panel.style.display = "none";
    }

    <?php if ($msg && strpos($msg, 'error:') === 0): ?>
        document.getElementById('trainerFormPanel').style.display = "block";
        document.getElementById('trainerFormPanel').classList.add('active');
    <?php endif; ?>
    </script>
</body>
</html>