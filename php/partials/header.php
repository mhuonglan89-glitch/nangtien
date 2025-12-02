<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$conn = mysqli_connect("localhost", "root", "", "fruitables_shop");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");

$cart_count = 0;
$is_logged_in = false;
$is_admin = false;
$username = 'Khách';

if (isset($_SESSION['user_id']) && is_numeric($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    $is_logged_in = true;

    $stmt = mysqli_prepare($conn, "SELECT username, role FROM users WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        $username = htmlspecialchars($row['username']);
        $is_admin = ($row['role'] === 'admin');
    }

    if (!$is_admin) {
        $stmt = mysqli_prepare($conn, "
            SELECT SUM(ci.quantity) as total 
            FROM cart_items ci
            JOIN carts c ON ci.cart_id = c.id
            JOIN customers cust ON c.customer_id = cust.id
            WHERE cust.user_id = ?
        ");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if ($row = mysqli_fetch_assoc($result)) {
            $cart_count = (int)($row['total'] ?? 0);
        }
    }
}
?>

<div class="container-fluid fixed-top">
    <div class="container topbar bg-primary d-none d-lg-block">
        <div class="d-flex justify-content-between">
            <div class="top-info ps-2">
                <small class="me-3"><i class="fas fa-map-marker-alt me-2 text-secondary"></i><a href="#" class="text-white">470 Trần Đại Nghĩa, Ngũ Hành Sơn, Đà Nẵng</a></small>
                <small class="me-3"><i class="fas fa-envelope me-2 text-secondary"></i><a href="mailto:fruitables@gmail.com" class="text-white">fruitables@gmail.com</a></small>
            </div>
            <div class="top-link pe-2">
                <small class="text-white mx-2"><i class="fas fa-apple-alt me-2"></i>Ăn tươi – Sống khỏe</small>
            </div>
        </div>
    </div>

    <div class="container px-0">
        <nav class="navbar navbar-light bg-white navbar-expand-xl">
            <a href="index.php" class="navbar-brand">
                <h1 class="text-primary display-6">Fruitables</h1>
            </a>
            <button class="navbar-toggler py-2 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
                <span class="fa fa-bars text-primary"></span>
            </button>

            <div class="collapse navbar-collapse bg-white" id="navbarCollapse">
                <div class="navbar-nav mx-auto">
                    <a href="index.php" class="nav-item nav-link">
                        <i class="fas fa-home me-2"></i>Trang chủ
                    </a>
                    <a href="shop.php" class="nav-item nav-link">
                        <i class="fas fa-store me-2"></i>Cửa hàng
                    </a>
                    <a href="contact.php" class="nav-item nav-link">
                        <i class="fas fa-envelope me-2"></i>Liên hệ
                    </a>

                    <?php if ($is_admin): ?>
                        <a href="category-management.php" class="nav-item nav-link text-danger fw-bold">
                            <i class="fas fa-cog me-2"></i>Quản trị
                        </a>
                    <?php endif; ?>
                </div>

                <div class="d-flex m-3 me-0 align-items-center">
                    <?php if ($is_logged_in && !$is_admin): ?>
                        <a href="cart.php" class="position-relative me-4 my-auto text-dark">
                            <i class="fas fa-shopping-bag fa-2x"></i>
                            <?php if ($cart_count > 0): ?>
                                <span class="position-absolute bg-secondary rounded-circle d-flex align-items-center justify-content-center text-dark px-1"
                                    style="top: -5px; left: 20px; height: 20px; min-width: 20px; font-size: 12px;">
                                    <?= $cart_count ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>

                    <?php if ($is_logged_in): ?>
                        <div class="dropdown">
                            <a href="#" class="dropdown-toggle text-dark d-flex align-items-center" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle fa-2x"></i>
                                <span class="ms-2 d-none d-lg-inline"><?= $username ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <?php if ($is_admin): ?>
                                    <li><a class="dropdown-item" href="category-management.php"><i class="fas fa-tachometer-alt me-2"></i>Bảng quản trị</a></li>
                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                <?php else: ?>
                                    <li><a class="dropdown-item" href="user.php"><i class="fas fa-user me-2"></i>Thông tin cá nhân</a></li>
                                    <li><a class="dropdown-item" href="order_history.php"><i class="fas fa-clipboard-list me-2"></i>Đơn hàng của tôi</a></li>
                                    <li><a class="dropdown-item" href="cart.php"><i class="fas fa-shopping-cart me-2"></i>Giỏ hàng</a></li>
                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                <?php endif; ?>
                                <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Đăng xuất</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="login.php" class="my-auto text-decoration-none text-dark">
                            <i class="fas fa-sign-in-alt fa-2x"></i>
                            <span class="ms-2 d-none d-lg-inline">Đăng nhập</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </div>
</div>