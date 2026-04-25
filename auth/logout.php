<?php
// auth/logout.php — Destroy session and redirect to login
require_once '../config/db.php';
session_destroy();
redirect(SITE_URL . '/auth/login.php');
