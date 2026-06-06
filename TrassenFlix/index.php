<?php
require_once __DIR__ . '/includes/db.php';
session_start();

if (isset($_SESSION['user_id'])) {
    if (!empty($_SESSION['is_admin']) && $_SESSION['is_admin']) {
        header('Location: /admin/index.php');
    } elseif (!empty($_SESSION['is_planner']) && $_SESSION['is_planner']) {
        header('Location: /planner/index.php');
    } else {
        header('Location: /shop/index.php');
    }
    exit;
}

header('Location: /auth/login.php');
exit;
