<?php
session_start();

$conn = mysqli_connect("localhost", "root", "", "fruitables_shop");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

$product_id = (int)($_GET['product_id'] ?? 0);
$quantity = max(1, (int)($_GET['quantity'] ?? 1));

if ($product_id <= 0) {
    header("Location: shop.php");
    exit();
}

$stmt = mysqli_prepare($conn, "SELECT stock, price FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);

if (!$product || $product['stock'] < 1) {
    header("Location: shop.php?error=out_of_stock");
    exit();
}

if ($quantity > $product['stock']) {
    header("Location: shop.php?error=not_enough_stock&max=" . $product['stock']);
    exit();
}

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $cust = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM customers WHERE user_id = '$user_id'"));
    $cart = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM carts WHERE customer_id = '{$cust['id']}'"));

    if (!$cart) {
        mysqli_query($conn, "INSERT INTO carts (customer_id) VALUES ('{$cust['id']}')");
        $cart_id = mysqli_insert_id($conn);
    } else {
        $cart_id = $cart['id'];
    }

    $check = mysqli_query($conn, "SELECT quantity FROM cart_items WHERE cart_id = '$cart_id' AND product_id = '$product_id'");

    if (mysqli_num_rows($check) > 0) {
        $current = mysqli_fetch_assoc($check)['quantity'];
        $new_qty = $current + $quantity;

        if ($new_qty > $product['stock']) {
            header("Location: shop.php?error=not_enough_stock_cart&max=" . $product['stock']);
            exit();
        }

        mysqli_query($conn, "UPDATE cart_items SET quantity = '$new_qty' WHERE cart_id = '$cart_id' AND product_id = '$product_id'");
    } else {
        mysqli_query($conn, "INSERT INTO cart_items (cart_id, product_id, quantity) VALUES ('$cart_id', '$product_id', '$quantity')");
    }
} else {
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

    $current_qty = $_SESSION['cart'][$product_id]['quantity'] ?? 0;
    $new_qty = $current_qty + $quantity;

    if ($new_qty > $product['stock']) {
        header("Location: shop.php?error=not_enough_stock&max=" . $product['stock']);
        exit();
    }

    $_SESSION['cart'][$product_id] = ['quantity' => $new_qty];
}

header("Location: cart.php?added=1");
exit();
