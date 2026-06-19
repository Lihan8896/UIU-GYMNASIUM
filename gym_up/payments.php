<?php
require_once 'config.php';
require_once 'includes/auth.php';
require_login(['admin','user']);

$msg = '';

// Handle Add Payment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_payment') {
    $user_id = (int)$_POST['client_id']; 
    $amount = (float)$_POST['amount'];
    $date = $_POST['date'];
    
  if ($user_id <= 0) {
    $msg = 'error:Please select a valid user.';
}
elseif ($amount < 0) {
    $msg = 'error:Amount can not be negative.';
}
else {
        // Safe insertion with Prepared Statements
        $stmt = $conn->prepare("INSERT INTO payment (user_id, p_amou, p_date) VALUES (?, ?, ?)");
        $stmt->bind_param("ids", $user_id, $amount, $date);
        
        if ($stmt->execute()) {
            header("Location: payments.php");
            exit;
        } else {
            $msg = 'error:Database issue: ' . $stmt->error;
        }
        $stmt->close();
    }
}

// Handle Delete Payment
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM payment WHERE p_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: payments.php");
    exit;
}

// Fetch clients for dropdown selector
$clients = $conn->query("SELECT user_id, full_name FROM users WHERE role='user' ORDER BY full_name ASC");

// Fetch payments with client names mapping seamlessly from the unified users table
$payments = $conn->query("
    SELECT p.p_id, p.p_amou, p.p_date, u.full_name 
    FROM payment p 
    INNER JOIN users u ON p.user_id = u.user_id 
    ORDER BY p.p_id DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>if(localStorage.getItem("gym_theme")==="light"){document.documentElement.classList.add("light-mode");}</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UIU GYM | Payments</title>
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
                    <h1 class="page-title" style="margin: 0;">Manage Payments</h1>
                    <button class="primary-btn" onclick="document.getElementById('addForm').classList.toggle('active')"><i class="fa-solid fa-plus"></i> Record Payment</button>
                </div>

                <?php if ($msg): ?>
                    <div class="alert alert-error" style="margin-bottom: 1.5rem; color: #ef4444;"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars(explode(':', $msg)[1]) ?></div>
                <?php endif; ?>

                <div id="addForm" class="glass-panel form-panel">
                    <h2>Record New Payment</h2>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_payment">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Select User</label>
                                <select name="client_id" class="form-control" required>
                                    <option value="">-- Choose User --</option>
                                    <?php if($clients) while($c = $clients->fetch_assoc()): ?>
                                        <option value="<?= $c['user_id'] ?>"><?= htmlspecialchars($c['full_name']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group"><label>Amount (৳)</label><input type="number" step="0.01" name="amount" class="form-control" required></div>
                            <div class="form-group"><label>Date</label><input type="date" name="date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                            <div class="action-row" style="grid-column: span 2; display: flex; gap: 10px; margin-top: 1rem;">
                                <button type="button" class="action-btn" onclick="document.getElementById('addForm').classList.remove('active')" style="width: auto; padding: 10px 20px;">Cancel</button>
                                <button type="submit" class="primary-btn">Save Payment</button>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="glass-panel" style="margin-top: 2rem;">
                    <table class="data-table">
                        <thead><tr><th>Payment ID</th><th>User Name</th><th>Amount</th><th>Date</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php if($payments && $payments->num_rows > 0): ?>
                                <?php while($row = $payments->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?= $row['p_id'] ?></td>
                                    <td>
                                        <div class="cell-user">
                                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($row['full_name']) ?>&background=3b82f6&color=fff" alt="">
                                            <span><?= htmlspecialchars($row['full_name']) ?></span>
                                        </div>
                                    </td>
                                    <td style="font-weight:bold; color:var(--accent, #10b981);">৳<?= number_format($row['p_amou'], 2) ?></td>
                                    <td><?= date('M d, Y', strtotime($row['p_date'])) ?></td>
                                    <td><a href="?delete=<?= $row['p_id'] ?>" class="btn-danger" onclick="return confirm('Are you sure you want to delete this payment record?')"><i class="fa-solid fa-trash"></i></a></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" style="text-align:center; padding: 2rem; opacity: 0.6;">No payments found. Record one above!</td></tr>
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