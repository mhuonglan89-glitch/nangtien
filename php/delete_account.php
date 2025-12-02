<?php
session_start();
if (!isset($_SESSION['logged_in'])) {
    header("Location: login.php");
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "fruitables_shop");
$user_id = $_SESSION['user_id'];

mysqli_query($conn, "DELETE FROM customers WHERE user_id = '$user_id'");
mysqli_query($conn, "DELETE FROM users WHERE id = '$user_id'");

session_destroy();
header("Location: index.php?deleted=1");
exit();
