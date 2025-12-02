<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$conn = mysqli_connect("localhost", "root", "", "fruitables_shop");
if (!$conn) die("Connection failed");
mysqli_set_charset($conn, "utf8mb4");

$customer_stmt = mysqli_prepare($conn, "SELECT id FROM customers WHERE user_id = ?");
mysqli_stmt_bind_param($customer_stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($customer_stmt);
$cust_result = mysqli_stmt_get_result($customer_stmt);
if (!mysqli_num_rows($cust_result)) die("Customer not found");
$customer = mysqli_fetch_assoc($cust_result);
$customer_id = $customer['id'];

$product_id = (int)$_POST['product_id'];
$rating     = (int)$_POST['rating'];
$message    = trim($_POST['message'] ?? '');
$image      = '';

$target_dir = "../img/reviews/";
if (!is_dir($target_dir)) mkdir($target_dir, 0755, true);

if (!empty($_FILES['image']['name'])) {
    $orig_name = basename($_FILES["image"]["name"]);  // Tên file gốc
    $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));

    // Kiểm tra có phải ảnh không?
    $check = getimagesize($_FILES["image"]["tmp_name"]);
    if ($check !== false) {

        // Đường dẫn file lưu trữ
        $target_file = $target_dir . $orig_name;

        // Nếu file đã tồn tại → từ chối upload (hoặc đổi tên)
        if (file_exists($target_file)) {
            die("Tên file đã tồn tại. Vui lòng đổi tên file và upload lại.");
        }

        // Upload file
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image = $orig_name; // Lưu tên gốc vào DB
        } else {
            $image = '';
        }
    } else {
        $image = '';
    }
}


$sql = "INSERT INTO review (customer_id, product_id, rating, message, image, created_at) 
        VALUES (?, ?, ?, ?, ?, NOW())";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iiiss", $customer_id, $product_id, $rating, $message, $image);
mysqli_stmt_execute($stmt);

mysqli_close($conn);
header("Location: shop-detail.php?id=$product_id");
exit;
