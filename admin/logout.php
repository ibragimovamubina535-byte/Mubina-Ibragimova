<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

Auth::logout();
header('Location: ' . url('admin/login.php'));
exit;
