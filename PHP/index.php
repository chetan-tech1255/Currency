<?php
session_start();

include 'db.php';
require_once __DIR__ . '/auth_helpers.php';

app_auth_ensure_tables($conn);
app_auth_bootstrap_remembered_session($conn);

if (!empty($_SESSION['user'])) {
    header('Location: home.php');
} else {
    header('Location: login.php');
}

exit();
