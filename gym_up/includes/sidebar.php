<?php
require_once __DIR__.'/auth.php';
$current_page = basename($_SERVER['PHP_SELF']);
$user = current_user_data();
$role = strtolower($user['role']);

// Helper: add 'active' class if on current page
function nav_active($page, $current) {
    return $page === $current ? ' active' : '';
}
?>
<aside class="sidebar">
    <div class="logo">
        <i class="fa-solid fa-dumbbell"></i>
        <span>UIU GYM</span>
    </div>

    <div class="theme-switch-wrap">
        <label class="switch">
            <input type="checkbox" id="themeSwitch">
            <span class="slider"></span>
        </label>
        <span class="theme-label">Light Mode</span>
    </div>

    <nav class="nav-menu">
        <?php if($role==='admin'): ?>
            <a href="dashboard.php"    class="nav-item<?= nav_active('dashboard.php',    $current_page) ?>"><i class="fa-solid fa-house"></i> Admin Dashboard</a>
            <a href="admin_profile.php" class="nav-item<?= nav_active('admin_profile.php',$current_page) ?>"><i class="fa-solid fa-user-shield"></i> My Profile</a>
            <a href="users.php"      class="nav-item<?= nav_active('users.php',      $current_page) ?>"><i class="fa-solid fa-users"></i> Users</a>
            <a href="trainers.php"     class="nav-item<?= nav_active('trainers.php',     $current_page) ?>"><i class="fa-solid fa-user-ninja"></i> Trainers</a>
            <a href="equipment.php"    class="nav-item<?= nav_active('equipment.php',    $current_page) ?>"><i class="fa-solid fa-dumbbell"></i> Equipment</a>
            <a href="payments.php"     class="nav-item<?= nav_active('payments.php',     $current_page) ?>"><i class="fa-solid fa-money-bill"></i> Payments</a>
            <a href="manage_templates.php"    class="nav-item<?= nav_active('manage_templates.php',    $current_page) ?>"><i class="fa-solid fa-utensils"></i> Diet & Food</a>
			<a href="assign_plans.php"    class="nav-item<?= nav_active('assign_plans.php',    $current_page) ?>"><i class="fa-solid fa-check"></i> Assign Users</a>
        <?php elseif($role==='user'): ?>
            <a href="users_dashboard.php"    class="nav-item<?= nav_active('users_dashboard.php',    $current_page) ?>"><i class="fa-solid fa-user"></i> Dashboard</a>
			<a href="user_page.php"    class="nav-item<?= nav_active('user_page.php',    $current_page) ?>"><i class="fa-solid fa-user"></i> My Profile</a>
            <a href="payments.php"     class="nav-item<?= nav_active('payments.php',     $current_page) ?>"><i class="fa-solid fa-money-bill"></i> Paid Amount</a>
            <a href="diet_food.php"    class="nav-item<?= nav_active('diet_food.php',    $current_page) ?>"><i class="fa-solid fa-utensils"></i> Diet Chart</a>
        <?php elseif($role==='trainer'): ?>
            <a href="trainer_page.php" class="nav-item<?= nav_active('trainer_page.php', $current_page) ?>"><i class="fa-solid fa-user-ninja"></i> My Profile</a>
            <a href="equipment.php"    class="nav-item<?= nav_active('equipment.php',    $current_page) ?>"><i class="fa-solid fa-dumbbell"></i> Equipment List</a>
            <a href="manage_templates.php"    class="nav-item<?= nav_active('manage_templates.php',    $current_page) ?>"><i class="fa-solid fa-utensils"></i> Diet & Food</a>
			<a href="assign_plans.php"    class="nav-item<?= nav_active('assign_plans.php',    $current_page) ?>"><i class="fa-solid fa-check"></i> Assign Users</a>
        <?php endif; ?>
    </nav>

    <a href="logout.php" class="nav-item logout-item"><i class="fa fa-sign-out"></i> Logout</a>

    <div class="user-profile">
        <img src="<?php echo htmlspecialchars($user['picture']); ?>" alt="Profile" style="width:60px;height:60px;border-radius:50%;object-fit:cover;">
        <div class="user-info">
            <h4><?php echo htmlspecialchars($user['name']); ?></h4>
            <p><?php echo htmlspecialchars($user['role']); ?></p>
        </div>
    </div>
</aside>
