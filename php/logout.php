<?php
session_start();

$_SESSION = array();
if (isset($_COOKIE['remember_user'])) {
    setcookie('remember_user', '', time() - 3600, "/");
}

session_destroy();
header("Location: index.php?logout=success");
exit();
