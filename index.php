<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Root redirect
if (isAdminLoggedIn()) {
    redirect(BASE_URL . '/admin/dashboard.php');
}
redirect(BASE_URL . '/admin/login.php');
