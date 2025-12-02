<?php
session_start();
$conn = mysqli_connect("localhost", "root", "", "fruitables_shop");
if (!$conn) die("Connection failed! " . mysqli_connect_error());
mysqli_set_charset($conn, "utf8");

// 1. Kiểm tra đăng nhập
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// 2. Lấy thông tin khách hàng (Lấy username từ users, phone/address từ customers)
// *Sửa đổi: Lấy username từ bảng users để làm Tên Khách hàng theo yêu cầu*
$stmt = $conn->prepare("SELECT c.id, c.phone, c.address, u.email, u.username AS name FROM customers c JOIN users u ON c.user_id = u.id WHERE c.user_id = ? LIMIT 1");
if (!$stmt) die("Prepare failed: " . $conn->error);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) die("Không tìm thấy thông tin khách hàng.");
$customer = $result->fetch_assoc();
$stmt->close(); // Đóng statement sau khi dùng

// 3. Lấy Cart ID
$stmt = $conn->prepare("SELECT id FROM carts WHERE customer_id = ? LIMIT 1");
if (!$stmt) die("Prepare failed: " . $conn->error);
$stmt->bind_param("i", $customer['id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: cart.php");
    exit();
}
$cart_id = $result->fetch_assoc()['id'];
$stmt->close(); // Đóng statement sau khi dùng

// 4. Lấy chi tiết Cart Items
$stmt = $conn->prepare("
    SELECT p.id, p.name, p.price, p.image, ci.quantity 
    FROM cart_items ci 
    JOIN products p ON ci.product_id = p.id 
    WHERE ci.cart_id = ?
");
if (!$stmt) die("Prepare failed: " . $conn->error);
$stmt->bind_param("i", $cart_id);
$stmt->execute();
$cart_items = $stmt->get_result();

if ($cart_items->num_rows == 0) {
    header("Location: cart.php");
    exit();
}

// 5. Tính toán Subtotal và Total
$subtotal = 0;
$temp_items = [];
while ($item = $cart_items->fetch_assoc()) {
    $subtotal += $item['price'] * $item['quantity'];
    $temp_items[] = $item;
}
$stmt->close(); // Đóng statement sau khi dùng

$shipping = 30000;
$total = $subtotal + $shipping;
$order_success = false;
$order_id = null;

// 6. Xử lý khi POST form (Xác nhận đặt hàng)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Lấy dữ liệu từ form
    $name    = trim($_POST['name']);
    $address = trim($_POST['address']);
    $phone   = trim($_POST['phone']);
    $email   = trim($_POST['email']); // Không dùng, chỉ để hiển thị
    $notes   = trim($_POST['notes'] ?? '');
    $payment = ($_POST['payment'] === 'Transfer') ? 'Transfer' : 'Cash';

    // Cập nhật thông tin địa chỉ và SĐT trong bảng customers (và username nếu cần)
    // Lưu ý: Nếu muốn cập nhật username thì phải JOIN và UPDATE bảng users
    // Ở đây, chỉ update phone và address theo yêu cầu (customer['id'] là id trong bảng customers)
    $stmt = $conn->prepare("UPDATE customers SET phone = ?, address = ? WHERE id = ?");
    if (!$stmt) die("Prepare failed: " . $conn->error);
    $stmt->bind_param("ssi", $phone, $address, $customer['id']);
    $stmt->execute();
    $stmt->close();

    // Cập nhật tên trong bảng users (dùng user_id)
    $stmt_user_update = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
    if (!$stmt_user_update) die("Prepare failed: " . $conn->error);
    $stmt_user_update->bind_param("si", $name, $user_id);
    $stmt_user_update->execute();
    $stmt_user_update->close();

    // Khởi tạo giao dịch (Optional nhưng nên có cho các thao tác INSERT/UPDATE liên quan)
    $conn->begin_transaction();

    try {
        // 6.1. Tạo Order mới
        $stmt = $conn->prepare("INSERT INTO orders (customer_id, cart_id, subtotal, shipping_cost, total, payment_method, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Processing')");
        if (!$stmt) throw new Exception("Prepare INSERT orders failed: " . $conn->error);
        $stmt->bind_param("iididss", $customer['id'], $cart_id, $subtotal, $shipping, $total, $payment, $notes);

        if ($stmt->execute()) {
            $order_id = $conn->insert_id;
            $stmt->close();

            // 6.2. Thêm Order Items và Cập nhật Stock
            $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt_stock = $conn->prepare("UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ?");

            if (!$stmt_item || !$stmt_stock) {
                throw new Exception("Prepare INSERT order_items or UPDATE products failed: " . $conn->error);
            }

            foreach ($temp_items as $item) {
                // Sửa lỗi ở đây: $item_item thành $stmt_item
                $stmt_item->bind_param("iiid", $order_id, $item['id'], $item['quantity'], $item['price']);
                if (!$stmt_item->execute()) throw new Exception("Execute INSERT order_items failed: " . $stmt_item->error);

                $stmt_stock->bind_param("ii", $item['quantity'], $item['id']);
                if (!$stmt_stock->execute()) throw new Exception("Execute UPDATE products failed: " . $stmt_stock->error);
            }
            $stmt_item->close();
            $stmt_stock->close();

            // 6.3. Xóa Cart Items
            if (!$conn->query("DELETE FROM cart_items WHERE cart_id = $cart_id")) {
                throw new Exception("DELETE cart_items failed: " . $conn->error);
            }

            $conn->commit(); // Commit giao dịch nếu tất cả thành công
            $order_success = true;
        } else {
            throw new Exception("Execute INSERT orders failed: " . $stmt->error);
        }
    } catch (Exception $e) {
        $conn->rollback(); // Rollback nếu có lỗi
        error_log("Order placement failed: " . $e->getMessage()); // Ghi log lỗi chi tiết
        // Có thể thêm thông báo lỗi thân thiện với người dùng ở đây
    }
}
// Sau khi POST, cập nhật lại biến $customer để hiển thị thông tin mới nhất trên form nếu order chưa thành công
if (!$order_success) {
    $stmt = $conn->prepare("SELECT c.id, c.phone, c.address, u.email, u.username AS name FROM customers c JOIN users u ON c.user_id = u.id WHERE c.user_id = ? LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $customer = $result->fetch_assoc();
    $stmt->close();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <title>Thanh toán - Fruitables Shop</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/all.css" />
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <style>
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            font-size: 1.1rem;
        }

        .order-id {
            font-size: 1.8rem;
            font-weight: bold;
            color: #2d6a4f;
        }
    </style>
</head>

<body>
    <div id="header"></div>
    <div class="container-fluid page-header py-5">
        <h1 class="text-center text-white display-6">Thanh toán đơn hàng</h1>
    </div>
    <div class="container-fluid py-5">
        <div class="container py-5">
            <?php if ($order_success): ?>
                <div class="alert-success">
                    <h3>Cảm ơn quý khách!</h3>
                    <p>Đơn hàng của bạn đã được đặt thành công.</p>
                    <p class="order-id">#<?= str_pad($order_id, 6, '0', STR_PAD_LEFT) ?></p>
                    <div class="mt-4">
                        <a href="order_history.php" class="btn btn-primary rounded-pill px-5 py-3">Xem đơn hàng của tôi</a>
                        <a href="index.php" class="btn btn-outline-primary rounded-pill px-5 py-3 ms-3">Về trang chủ</a>
                    </div>
                </div>
            <?php else: ?>
                <h2 class="mb-5 text-center text-primary">Thông tin thanh toán & giao hàng</h2>
                <form method="POST" action="">
                    <div class="row g-5">
                        <div class="col-lg-7">
                            <div class="bg-light p-4 rounded">
                                <div class="row g-4">
                                    <div class="col-12">
                                        <label class="form-label">Họ và tên <span class="text-danger">*</span></label>
                                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($customer['name'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Địa chỉ giao hàng <span class="text-danger">*</span></label>
                                        <input type="text" name="address" class="form-control" placeholder="Số nhà, đường, phường/xã..."
                                            value="<?= htmlspecialchars($customer['address'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Số điện thoại <span class="text-danger">*</span></label>
                                        <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($customer['phone'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Email <span class="text-danger">*</span></label>
                                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($customer['email']) ?>" required readonly>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Ghi chú đơn hàng (không bắt buộc)</label>
                                        <textarea name="notes" class="form-control" rows="3" placeholder="Ví dụ: Giao giờ hành chính, để trước cửa..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <div class="bg-light p-4 rounded">
                                <h4 class="mb-4">Đơn hàng của bạn</h4>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Sản phẩm</th>
                                                <th>Giá</th>
                                                <th>SL</th>
                                                <th>Tổng</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($temp_items as $item): ?>
                                                <tr>
                                                    <td>
                                                        <img src="../img/<?= $item['image'] ?: 'no-image.jpg' ?>" class="rounded" style="width:60px;height:60px;object-fit:cover;">
                                                        <span class="ms-2"><?= htmlspecialchars($item['name']) ?></span>
                                                    </td>
                                                    <td><?= number_format($item['price']) ?>đ</td>
                                                    <td class="text-center"><?= $item['quantity'] ?></td>
                                                    <td><?= number_format($item['price'] * $item['quantity']) ?>đ</td>
                                                </tr>
                                            <?php endforeach; ?>
                                            <tr>
                                                <td colspan="3" class="text-end">Tạm tính:</td>
                                                <td><strong><?= number_format($subtotal) ?>đ</strong></td>
                                            </tr>
                                            <tr>
                                                <td colspan="3" class="text-end">Phí vận chuyển:</td>
                                                <td><strong><?= number_format($shipping) ?>đ</strong></td>
                                            </tr>
                                            <tr class="table-primary">
                                                <td colspan="3" class="text-end fw-bold fs-5">TỔNG CỘNG:</td>
                                                <td class="fs-5 fw-bold text-primary"><?= number_format($total) ?>đ</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="mt-4">
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="radio" name="payment" id="transfer" value="Transfer" checked>
                                        <label class="form-check-label fw-bold" for="transfer">Chuyển khoản ngân hàng</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="payment" id="cash" value="Cash">
                                        <label class="form-check-label fw-bold" for="cash">Thanh toán khi nhận hàng (COD)</label>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 py-3 mt-4 rounded-pill fw-bold">
                                    XÁC NHẬN ĐẶT HÀNG
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <div id="footer"></div>
    <a href="#" class="btn btn-primary back-to-top rounded-circle"><i class="fa fa-arrow-up"></i></a>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/head_foot.js"></script>
</body>

</html>