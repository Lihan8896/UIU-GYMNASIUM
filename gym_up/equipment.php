<?php
require_once 'config.php';
require_once 'includes/auth.php';
require_login(['admin','trainer']);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_equipment') {
    $name = $conn->real_escape_string($_POST['name']);
    $qty = (int)$_POST['qty'];
    $status = $conn->real_escape_string($_POST['status']);
    
    $conn->query("INSERT INTO equipment (eq_name, eq_qnt, eq_stat) VALUES ('$name', $qty, '$status')");
    header("Location: equipment.php");
    exit;
}
$edit_data = null;

$edit_data = null;

if(isset($_GET['edit'])){
    $edit_id = (int)$_GET['edit'];

    $result = $conn->query("SELECT * FROM equipment WHERE eq_id = $edit_id");

    if($result && $result->num_rows > 0){
        $edit_data = $result->fetch_assoc();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST'
    && isset($_POST['action'])
    && $_POST['action'] == 'update_equipment') {

    $id = (int)$_POST['eq_id'];
    $name = $conn->real_escape_string($_POST['name']);
    $qty = (int)$_POST['qty'];
    $status = $conn->real_escape_string($_POST['status']);

    $conn->query("
        UPDATE equipment
        SET
        eq_name='$name',
        eq_qnt=$qty,
        eq_stat='$status'
        WHERE eq_id=$id
    ");

    header("Location: equipment.php");
    exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM equipment WHERE eq_id = $id");
    header("Location: equipment.php");
    exit;
}

$equipment = $conn->query("SELECT * FROM equipment ORDER BY eq_id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>if(localStorage.getItem("gym_theme")==="light"){document.documentElement.classList.add("light-mode");}</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UIU GYM | Equipment</title>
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
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <h1 class="page-title" style="margin: 0;">Manage Equipment</h1>
                    <button class="primary-btn" onclick="document.getElementById('addForm').classList.toggle('active')"><i class="fa-solid fa-plus"></i> Add Equipment</button>
                </div>

                <div id="addForm" class="glass-panel form-panel <?= $edit_data ? 'active' : '' ?>">
                    <h2><?= $edit_data ? 'Edit Equipment' : 'Add New Equipment' ?></h2>

<form method="POST">

<?php if($edit_data): ?>
<input type="hidden" name="action" value="update_equipment">
<input type="hidden" name="eq_id" value="<?= $edit_data['eq_id'] ?>">
<?php else: ?>
<input type="hidden" name="action" value="add_equipment">
<?php endif; ?>

<div class="form-grid">

<div class="form-group">
<label>Equipment Name</label>
<input type="text"
       name="name"
       class="form-control"
       value="<?= $edit_data['eq_name'] ?? '' ?>"
       required>
</div>

<div class="form-group">
<label>Quantity</label>
<input type="number"
       name="qty"
       class="form-control"
       value="<?= $edit_data['eq_qnt'] ?? 1 ?>"
       min="1"
       required>
</div>

<div class="form-group">
<label>Status</label>

<select name="status" class="form-control">

<option value="Good"
<?= (($edit_data['eq_stat'] ?? '')=='Good')?'selected':'' ?>>
Good Condition
</option>

<option value="Needs Repair"
<?= (($edit_data['eq_stat'] ?? '')=='Needs Repair')?'selected':'' ?>>
Needs Repair
</option>

<option value="Out of Order"
<?= (($edit_data['eq_stat'] ?? '')=='Out of Order')?'selected':'' ?>>
Out of Order
</option>

</select>

</div>

<div class="action-row" style="grid-column: span 2;">
<button type="submit" class="primary-btn">
<?= $edit_data ? 'Update Equipment' : 'Save Equipment' ?>
</button>
</div>

</div>
</form>
                </div>

                <div class="glass-panel" style="margin-top: 2rem;">
                    <table class="data-table">
                        <thead><tr><th>ID</th><th>Equipment Name</th><th>Quantity</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php if($equipment && $equipment->num_rows > 0): ?>
                                <?php while($row = $equipment->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?= $row['eq_id'] ?></td>
                                    <td><i class="fa-solid fa-dumbbell" style="color:var(--primary); margin-right:10px;"></i> <?= htmlspecialchars($row['eq_name']) ?></td>
                                    <td><?= (int)$row['eq_qnt'] ?></td>
                                    <td>
                                        <?php if($row['eq_stat'] == 'Good'): ?>
                                            <span class="badge active"><?= htmlspecialchars($row['eq_stat']) ?></span>
                                        <?php else: ?>
                                            <span class="badge pending"><?= htmlspecialchars($row['eq_stat']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                   <td>

<a href="equipment.php?edit=<?= $row['eq_id'] ?>"
   style="
   display:inline-block;
   background:#3b82f6;
   color:white;
   padding:8px 12px;
   border-radius:6px;
   text-decoration:none;
   margin-right:5px;">
   <i class="fa-solid fa-pen"></i>
</a>

<a href="equipment.php?delete=<?= $row['eq_id'] ?>"
   style="
   display:inline-block;
   background:#ef4444;
   color:white;
   padding:8px 12px;
   border-radius:6px;
   text-decoration:none;"
   onclick="return confirm('Are you sure?')">
   <i class="fa-solid fa-trash"></i>
</a>

</td>
</tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5">No equipment found. Add some above!</td></tr>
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
