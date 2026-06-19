<?php
if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

/**
 * Call at the TOP of every protected page.
 * - Sends no-cache headers so the browser never serves a stale cached copy.
 * - Redirects to login if no valid session exists.
 * Optionally pass allowed roles: require_login(['admin']), require_login(['user','trainer'])
 */
function require_login(array $allowed_roles = []) {
    // No-cache headers — prevents back-button cache exploit
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Cache-Control: post-check=0, pre-check=0', false);
    header('Pragma: no-cache');
    header('Expires: Sat, 01 Jan 2000 00:00:00 GMT');

    $logged_in = isset($_SESSION['admin'])
              || isset($_SESSION['user_id'])
              || isset($_SESSION['trainer_id']);

    if (!$logged_in) {
        header('Location: login.php');
        exit;
    }

    // Role-based restriction (optional)
    if (!empty($allowed_roles)) {
        $role = '';
        if (isset($_SESSION['admin'])) {
            $role = 'admin';
        } elseif (isset($_SESSION['user_id'])) {
            $role = 'user';
        } elseif (isset($_SESSION['trainer_id'])) {
            $role = 'trainer';
        }

        if (!in_array($role, $allowed_roles)) {
            header('Location: login.php');
            exit;
        }
    }
}

/**
 * Helper function to retrieve name, role, and profile image of the logged in account.
 * Used globally by headers and sidebars.
 */
function current_user_data() {
    $default = [
        'name'    => 'Guest',
        'role'    => 'Guest',
        'picture' => 'uploads/default.png'
    ];

    if (isset($_SESSION['admin'])) {
        return [
            'name'    => $_SESSION['admin'],
            'role'    => 'Admin',
            'picture' => !empty($_SESSION['admin_picture']) ? $_SESSION['admin_picture'] : 'uploads/default.png'
        ];
    }

    if (isset($_SESSION['user_id'])) {
        // Fallback safely to matching pathing styles
        $user_pic = !empty($_SESSION['user_picture']) ? $_SESSION['user_picture'] : 'uploads/default.png';
        
        return [
            'name'    => $_SESSION['user_name'] ?? 'User',
            'role'    => 'User',
            'picture' => $user_pic
        ];
    }

    if (isset($_SESSION['trainer_id'])) {
        $trainer_pic = !empty($_SESSION['trainer_picture']) ? $_SESSION['trainer_picture'] : 'uploads/default.png';
        
        return [
            'name'    => $_SESSION['trainer_name'] ?? 'Trainer',
            'role'    => 'Trainer',
            'picture' => $trainer_pic
        ];
    }

    return $default;
}