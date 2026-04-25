<?php
// index.php — Root redirect
require_once 'config/db.php';

if (!empty($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    redirect(SITE_URL . "/$role/dashboard.php");
} else {
    redirect(SITE_URL . '/auth/login.php');
}
