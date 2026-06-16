<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (isAdminLoggedIn()) {
    $adminId   = (int)$_SESSION['admin_id'];
    $adminName = $_SESSION['admin_name'] ?? 'Admin';
    logAudit(getDB(), 'admin_logout', "Admin '{$adminName}' log keluar.", $adminId);
}

clearAdminSession();
redirect(BASE_URL . '/admin/login.php');
