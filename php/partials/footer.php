<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($conn)) {
    $conn = mysqli_connect("localhost", "root", "", "fruitables_shop");
    mysqli_set_charset($conn, "utf8mb4");
}

$is_logged_in = isset($_SESSION['user_id']);
$is_admin = $is_logged_in && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$username = $is_logged_in ? htmlspecialchars($_SESSION['username'] ?? 'User') : 'Guest';
?>

<div class="container-fluid bg-dark text-white-50 footer pt-5 mt-5">
    <div class="container py-5">
        <div class="pb-4 mb-4" style="border-bottom: 1px solid rgba(226, 175, 24, 0.5);">
            <div class="row g-4">
                <div class="col-lg-3">
                    <a href="index.php">
                        <h1 class="text-primary mb-0">Fruitables</h1>
                        <p class="text-secondary mb-0">Trái cây tươi ngon mỗi ngày</p>
                    </a>
                </div>
                <div class="col-lg-9">
                    <div class="d-flex justify-content-end pt-3">
                        <a class="btn btn-outline-secondary me-2 btn-md-square rounded-circle" href="#"><i class="fab fa-twitter"></i></a>
                        <a class="btn btn-outline-secondary me-2 btn-md-square rounded-circle" href="#"><i class="fab fa-facebook-f"></i></a>
                        <a class="btn btn-outline-secondary me-2 btn-md-square rounded-circle" href="#"><i class="fab fa-youtube"></i></a>
                        <a class="btn btn-outline-secondary btn-md-square rounded-circle" href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-5">
            <div class="col-lg-3 col-md-6">
                <h4 class="text-light mb-3">Tại sao khách hàng yêu thích chúng tôi!</h4>
                <p class="mb-4 text-white-50">Từ vườn nhà đến bàn ăn của bạn,<br>giao trái cây tươi ngon và giàu dinh dưỡng</p>
            </div>

            <div class="col-lg-3 col-md-6">
                <h4 class="text-light mb-3">Thông tin cửa hàng</h4>
                <a class="btn-link text-white-50" href="index.php">Giới thiệu</a><br>
                <a class="btn-link text-white-50" href="shop.php">Cửa hàng</a><br>
                <a class="btn-link text-white-50" href="contact.php">Liên hệ</a><br>
            </div>

            <div class="col-lg-3 col-md-6">
                <h4 class="text-light mb-3">Tài khoản</h4>
                <?php if ($is_logged_in): ?>
                    <?php if ($is_admin): ?>
                        <a class="btn-link text-white-50" href="category-management.php">Quản lý danh mục</a><br>
                        <a class="btn-link text-white-50" href="order-management.php">Quản lý đơn hàng</a><br>
                        <a class="btn-link text-white-50" href="review-management.php">Quản lý đánh giá</a><br>
                        <a class="btn-link text-white-50" href="store-management.php">Quản lý cửa hàng</a><br>
                    <?php else: ?>
                        <a class="btn-link text-white-50" href="user.php">Tài khoản của tôi</a><br>
                        <a class="btn-link text-white-50" href="cart.php">Giỏ hàng</a><br>
                        <a class="btn-link text-white-50" href="order_history.php">Đơn hàng của tôi</a><br>
                    <?php endif; ?>
                    <a class="btn-link text-white-50" href="logout.php">Đăng xuất</a>
                <?php else: ?>
                    <a class="btn-link text-white-50" href="login.php">Đăng nhập</a><br>
                    <a class="btn-link text-white-50" href="register.php">Đăng ký</a>
                <?php endif; ?>
            </div>

            <div class="col-lg-3 col-md-6">
                <h4 class="text-light mb-3">Liên hệ</h4>
                <p class="mb-2"><i class="fa fa-map-marker-alt me-3"></i>470 Trần Đại Nghĩa, Ngũ Hành Sơn, Đà Nẵng</p>
                <p class="mb-2"><i class="fa fa-envelope me-3"></i>fruitables@gmail.com</p>
                <p class="mb-2"><i class="fa fa-phone-alt me-3"></i>0123 456 7890</p>
                <p class="mb-3">Phương thức thanh toán</p>
                <img src="../img/payment.png" class="img-fluid rounded" alt="Phương thức thanh toán" style="max-width: 220px;">
            </div>
        </div>
    </div>
</div>

<div class="container-fluid copyright bg-dark py-4">
    <div class="container">
        <div class="row">
            <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                <span class="text-light">
                    <a href="#" class="text-primary text-decoration-none"><i class="fas fa-copyright text-light me-2"></i>Fruitables</a> - Bản quyền thuộc về chúng tôi.
                </span>
            </div>
        </div>
    </div>
</div>