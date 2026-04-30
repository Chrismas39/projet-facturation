<?php
require_once __DIR__ . '/config/config.php';

if (is_logged_in()) {
    header('Location: ' . base_url(role_home_path(current_user()['role'])));
    exit;
}

header('Location: ' . base_url('auth/login.php'));
exit;
