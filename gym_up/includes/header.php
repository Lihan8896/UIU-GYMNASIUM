<?php
require_once __DIR__ . '/auth.php';
$u = current_user_data();
$is_admin = strtolower($u['role']) === 'admin';
?>
<header class="top-header">
    <div class="search-bar">
        <i class="fa-solid fa-search"></i>
        <input type="text" placeholder="Search clients, trainers...">
    </div>
</header>
