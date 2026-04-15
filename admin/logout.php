<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

session_destroy();
redirect(BASE_URL . '/admin/login.php');
?>