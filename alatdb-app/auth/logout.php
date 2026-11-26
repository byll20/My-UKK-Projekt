<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if ($u = current_user()) {
    catat_log($db, $u['id'], 'Logout');
}
$_SESSION = [];
session_destroy();
redirect('auth/login.php');
