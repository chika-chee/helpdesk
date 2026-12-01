<?php
require_once __DIR__ . '/komponen/auth.php';

if (sudah_login()) {
    alihkan(dashboard_url($_SESSION['user']['role']));
}
alihkan('login.php');