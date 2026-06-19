<?php
require_once 'config.php';
require_once 'includes/auth.php';
require_login(['admin']);

// Fetch stats
$client_count = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'] ?? 0;
$trainer_count = $conn->query("SELECT COUNT(*) as count FROM trainer")->fetch_assoc()['count'] ?? 0;
$revenue = $conn->query("SELECT SUM(p_amou) as total FROM payment WHERE MONTH(p_date) = MONTH(CURRENT_DATE())")->fetch_assoc()['total'] ?? 0;
$equipment_count = $conn->query("SELECT SUM(eq_qnt) as total FROM equipment")->fetch_assoc()['total'] ?? 0;

// Fetch recent clients
$recent_clients = $conn->query("SELECT full_name, join_date, shift FROM users ORDER BY user_id DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>if(localStorage.getItem("gym_theme")==="light"){document.documentElement.classList.add("light-mode");}</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UIU GYM | Dashboard</title>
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
                <h1 class="page-title">Overview</h1>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon clients"><i class="fa-solid fa-users"></i></div>
                        <div class="stat-details">
                            <h3>Total Users</h3>
                            <h2><?= number_format($client_count) ?></h2>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon trainers"><i class="fa-solid fa-user-ninja"></i></div>
                        <div class="stat-details">
                            <h3>Active Trainers</h3>
                            <h2><?= number_format($trainer_count) ?></h2>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon revenue"><i class="fa-solid fa-wallet"></i></div>
                        <div class="stat-details">
                            <h3>Monthly Revenue</h3>
                            <h2>৳<?= number_format($revenue, 2) ?></h2>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon equipment"><i class="fa-solid fa-dumbbell"></i></div>
                        <div class="stat-details">
                            <h3>Equipment Items</h3>
                            <h2><?= number_format($equipment_count) ?></h2>
                        </div>
                    </div>
                </div>

                <div class="dashboard-row">
                    <div class="recent-clients glass-panel">
                        <div class="panel-header">
                            <h2>Recent Users</h2>
                            <a href="users.php" class="view-all">View All</a>
                        </div>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>User Name</th>
                                    <th>Join Date</th>
                                    <th>Shift</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($recent_clients && $recent_clients->num_rows > 0): ?>
                                    <?php while($row = $recent_clients->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="cell-user">
                                                <img src="https://ui-avatars.com/api/?name=<?= urlencode($row['full_name']) ?>" alt=""> 
                                                <span><?= htmlspecialchars($row['full_name']) ?></span>
                                            </div>
                                        </td>
                                        <td><?= date('M d, Y', strtotime($row['join_date'])) ?></td>
                                        <td><span class="badge active"><?= htmlspecialchars($row['shift']) ?></span></td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="3">No recent users found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="quick-actions glass-panel">
                        <div class="panel-header">
                            <h2>Quick Actions</h2>
                        </div>
                        <div class="action-buttons">
                            <button class="action-btn" onclick="window.location.href='#'"><i class="fa-solid fa-money-bill-wave"></i> Record Payment</button>
                            <button class="action-btn" onclick="window.location.href='trainers.php'"><i class="fa-solid fa-calendar-check"></i> Assign Trainer</button>
                            <button class="action-btn"><i class="fa-solid fa-lock"></i> Assign Locker</button>
                            <button class="action-btn"><i class="fa-solid fa-wrench"></i> Report Equipment</button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
<script src="assets/theme.js"></script>
</body>
</html>
