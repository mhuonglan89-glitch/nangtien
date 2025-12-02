<?php
session_start();

$conn = mysqli_connect("localhost", "root", "", "fruitables_shop");
if (!$conn) die("Connection failed: " . mysqli_connect_error());
mysqli_set_charset($conn, "utf8");

function setFlash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash()
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return '<div class="alert alert-' . $flash['type'] . ' alert-dismissible fade show mt-3">
                    ' . $flash['message'] . '
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';
    }
    return '';
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("SELECT id FROM customers WHERE user_id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows == 0) die("Customer not found.");
$customer_id = $res->fetch_assoc()['id'];

$stmt = $conn->prepare("SELECT id FROM carts WHERE customer_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows > 0) {
    $cart_id = $res->fetch_assoc()['id'];
} else {
    $stmt = $conn->prepare("INSERT INTO carts (customer_id) VALUES (?)");
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $cart_id = $conn->insert_id;
}

if ($_POST && isset($_POST['product_id'], $_POST['quantity'])) {
    $product_id = (int)$_POST['product_id'];
    $new_qty    = (int)$_POST['quantity'];

    $stmt = $conn->prepare("SELECT name, stock FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $prod = $stmt->get_result()->fetch_assoc();

    if (!$prod) {
        setFlash('danger', 'Sản phẩm không tồn tại!');
    } else {
        $stock = (int)$prod['stock'];
        $name  = $prod['name'];

        if ($new_qty <= 0) {
            $stmt = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?");
            $stmt->bind_param("ii", $cart_id, $product_id);
            $stmt->execute();
            setFlash('warning', "<strong>$name</strong> đã được xóa khỏi giỏ hàng.");
        } elseif ($new_qty > $stock) {
            if ($stock == 0) {
                $stmt = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?");
                $stmt->bind_param("ii", $cart_id, $product_id);
                $stmt->execute();
                setFlash('danger', "Rất tiếc! <strong>$name</strong> đã <strong>hết hàng</strong> và bị xóa khỏi giỏ.");
            } else {
                $stmt = $conn->prepare("INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?) 
                                        ON DUPLICATE KEY UPDATE quantity = ?");
                $stmt->bind_param("iiii", $cart_id, $product_id, $stock, $stock);
                $stmt->execute();
                setFlash('warning', "Chỉ còn $stock sản phẩm <strong>$name</strong>. Đã điều chỉnh số lượng cho bạn.");
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO cart_items (cart_id, product_id, quantity) 
                                    VALUES (?, ?, ?) 
                                    ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)");
            $stmt->bind_param("iii", $cart_id, $product_id, $new_qty);
            $stmt->execute();
            setFlash('success', "Đã cập nhật <strong>$name</strong> × $new_qty");
        }
    }

    header("Location: cart.php");
    exit();
}

$coupon_msg = "";
$discount = 0;
$shipping = 30000;

if (isset($_POST['coupon_code']) && trim($_POST['coupon_code']) !== '') {
    $code = trim($_POST['coupon_code']);
    $stmt = $conn->prepare("SELECT * FROM coupons WHERE code = ? AND active = 1 AND (expires_at IS NULL OR expires_at > NOW()) LIMIT 1");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($coupon = $res->fetch_assoc()) {
        $_SESSION['applied_coupon'] = $coupon;
        setFlash('success', "Áp dụng mã <strong>$code</strong> thành công!");
    } else {
        unset($_SESSION['applied_coupon']);
        setFlash('danger', "Mã giảm giá không hợp lệ hoặc đã hết hạn!");
    }
}

if (isset($_GET['remove_coupon'])) {
    unset($_SESSION['applied_coupon']);
    setFlash('info', "Đã xóa mã giảm giá.");
    header("Location: cart.php");
    exit();
}

$stmt = $conn->prepare("
    SELECT ci.product_id, ci.quantity, p.name, p.price, p.image, p.stock 
    FROM cart_items ci 
    JOIN products p ON ci.product_id = p.id 
    WHERE ci.cart_id = ?
    ORDER BY ci.id DESC
");
$stmt->bind_param("i", $cart_id);
$stmt->execute();
$cart_items = $stmt->get_result();

$subtotal = 0;
while ($item = $cart_items->fetch_assoc()) {
    if ($item['stock'] == 0) {
        $stmt2 = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?");
        $stmt2->bind_param("ii", $cart_id, $item['product_id']);
        $stmt2->execute();
        setFlash('danger', "Sản phẩm <strong>{$item['name']}</strong> đã hết hàng và bị xóa khỏi giỏ.");
        continue;
    }
    if ($item['quantity'] > $item['stock']) {
        $new_qty = $item['stock'];
        $stmt2 = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND product_id = ?");
        $stmt2->bind_param("iii", $new_qty, $cart_id, $item['product_id']);
        $stmt2->execute();
        $item['quantity'] = $new_qty;
        setFlash('warning', "Chỉ còn {$item['stock']} <strong>{$item['name']}</strong> trong kho. Đã điều chỉnh số lượng.");
    }
    $subtotal += $item['price'] * $item['quantity'];
}
$cart_items->data_seek(0);

$total = $subtotal + $shipping;

if (isset($_SESSION['applied_coupon'])) {
    $coupon = $_SESSION['applied_coupon'];
    if ($coupon['discount_type'] == 'percent') {
        $discount = $subtotal * ($coupon['discount_value'] / 100);
    } else {
        $discount = $coupon['discount_value'];
    }
}
$final_total = max(0, $total - $discount);
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <title>Giỏ hàng - Fruitables Shop</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/all.css" />
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <style>
        .quantity-btn {
            width: 38px;
            height: 38px;
        }

        .empty-cart {
            text-align: center;
            padding: 100px 20px;
        }

        .stock-warning {
            color: #d4a017;
            font-size: 0.9em;
        }
    </style>
</head>

<body>

    <div id="header"></div>

    <div class="container-fluid page-header py-5">
        <h1 class="text-center text-white display-6">Giỏ hàng của bạn</h1>
    </div>

    <div class="container-fluid py-5">
        <div class="container py-5">

            <?= getFlash() ?>

            <?php if ($cart_items->num_rows == 0): ?>
                <div class="empty-cart">
                    <i class="fa fa-shopping-cart fa-5x text-secondary mb-4"></i>
                    <h3>Giỏ hàng trống</h3>
                    <p>Bạn chưa có sản phẩm nào trong giỏ hàng.</p>
                    <a href="shop.php" class="btn btn-primary rounded-pill py-3 px-5">Tiếp tục mua sắm</a>
                </div>
            <?php else: ?>

                <div class="table-responsive mb-5">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Hình ảnh</th>
                                <th>Sản phẩm</th>
                                <th>Giá</th>
                                <th>Số lượng</th>
                                <th>Tổng</th>
                                <th>Xóa</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($item = $cart_items->fetch_assoc()):
                                $item_total = $item['price'] * $item['quantity'];
                                $out_of_stock = $item['stock'] == 0;
                                $low_stock = $item['stock'] > 0 && $item['quantity'] >= $item['stock'];
                            ?>
                                <tr class="<?= $out_of_stock ? 'table-danger' : '' ?>">
                                    <td>
                                        <a href="shop-detail.php?id=<?= $item['product_id'] ?>">
                                            <img src="../img/<?= $item['image'] ?: 'no-image.jpg' ?>" class="rounded-circle"
                                                style="width: 80px; height: 80px; object-fit: cover;"
                                                alt="<?= htmlspecialchars($item['name']) ?>">
                                        </a>
                                    </td>
                                    <td>
                                        <a href="shop-detail.php?id=<?= $item['product_id'] ?>" class="text-dark text-decoration-none fw-bold">
                                            <?= htmlspecialchars($item['name']) ?>
                                        </a>
                                        <?php if ($out_of_stock): ?>
                                            <br><span class="text-danger fw-bold">Hết hàng</span>
                                        <?php elseif ($low_stock): ?>
                                            <br><small class="stock-warning">Chỉ còn <?= $item['stock'] ?> sản phẩm</small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= number_format($item['price']) ?>đ</td>

                                    <td>
                                        <form method="post" class="d-flex align-items-center">
                                            <div class="input-group" style="width: 140px;">
                                                <button type="submit" name="quantity" value="<?= $item['quantity'] - 1 ?>"
                                                    class="btn btn-sm btn-outline-secondary quantity-btn" <?= $out_of_stock ? 'disabled' : '' ?>>–</button>
                                                <input type="text" class="form-control text-center border-0 bg-light"
                                                    value="<?= $item['quantity'] ?>" readonly>
                                                <button type="submit" name="quantity" value="<?= $item['quantity'] + 1 ?>"
                                                    class="btn btn-sm btn-outline-secondary quantity-btn" <?= $out_of_stock || $item['quantity'] >= $item['stock'] ? 'disabled' : '' ?>>+</button>
                                                <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                            </div>
                                        </form>
                                    </td>

                                    <td><?= number_format($item_total) ?>đ</td>

                                    <td>
                                        <form method="post">
                                            <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                            <button type="submit" name="quantity" value="0" class="btn btn-sm btn-danger">
                                                <i class="fa fa-times"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mb-4">
                    <form method="post" class="d-inline">
                        <input type="text" name="coupon_code" class="form-control d-inline-block" style="width: 250px;"
                            placeholder="Nhập mã giảm giá" required>
                        <button class="btn btn-outline-primary rounded-pill ms-2">Áp dụng</button>
                    </form>

                    <?php if (isset($_SESSION['applied_coupon'])): ?>
                        <span class="ms-3 text-success fw-bold">
                            Đã áp dụng: <?= htmlspecialchars($_SESSION['applied_coupon']['code']) ?>
                            <a href="cart.php?remove_coupon=1" class="text-danger ms-2">[Xóa]</a>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="row justify-content-end">
                    <div class="col-12 col-md-6 col-lg-5 col-xl-4">
                        <div class="bg-light rounded p-4">
                            <h5 class="mb-4">Tổng thanh toán</h5>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Tạm tính:</span>
                                <strong><?= number_format($subtotal) ?>đ</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Phí vận chuyển:</span>
                                <strong><?= number_format($shipping) ?>đ</strong>
                            </div>
                            <?php if ($discount > 0): ?>
                                <div class="d-flex justify-content-between text-success mb-2">
                                    <span>Giảm giá:</span>
                                    <strong>-<?= number_format($discount) ?>đ</strong>
                                </div>
                            <?php endif; ?>
                            <hr>
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="fs-5">Tổng cộng:</h5>
                                <h5 class="text-primary fs-4"><?= number_format($final_total) ?>đ</h5>
                            </div>
                            <a href="checkout.php" class="btn btn-primary rounded-pill w-100 py-3 mt-3">
                                Tiến hành thanh toán
                            </a>
                        </div>
                    </div>
                </div>

            <?php endif; ?>
        </div>
    </div>

    <div id="footer"></div>
    <a href="#" class="btn btn-primary rounded-circle back-to-top"><i class="fa fa-arrow-up"></i></a>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/head_foot.js"></script>
</body>

</html>