<?php
session_start();
$conn = mysqli_connect("localhost", "root", "", "fruitables_shop");
if (!$conn) die("Kết nối thất bại!");

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];
$errors = [];
$success = "";

$stmt = mysqli_prepare($conn, "SELECT password FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!password_verify($current, $user['password'])) {
        $errors[] = "Mật khẩu hiện tại không chính xác.";
    }

    if (strlen($new) < 8) {
        $errors[] = "Mật khẩu mới phải có ít nhất 8 ký tự.";
    } elseif (!preg_match("/[A-Z]/", $new)) {
        $errors[] = "Mật khẩu phải chứa ít nhất một chữ cái in hoa.";
    } elseif (!preg_match("/\d/", $new)) {
        $errors[] = "Mật khẩu phải chứa ít nhất một chữ số.";
    } elseif (!preg_match("/[!@#$%^&*()_+\-=\[\]{};:'\"\\|,.<>\/?]/", $new)) {
        $errors[] = "Mật khẩu phải chứa ít nhất một ký tự đặc biệt.";
    }

    if ($new !== $confirm) {
        $errors[] = "Nhập lại mật khẩu mới không khớp.";
    }

    if (empty($errors)) {
        $new_hashed = password_hash($new, PASSWORD_DEFAULT);
        $update = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
        mysqli_stmt_bind_param($update, "si", $new_hashed, $user_id);
        if (mysqli_stmt_execute($update)) {
            $success = "Đổi mật khẩu thành công!";
        } else {
            $errors[] = "Đã xảy ra lỗi. Vui lòng thử lại.";
        }
    }
}

$checks = [
    'length'   => isset($new) && strlen($new) >= 8,
    'uppercase' => isset($new) && preg_match("/[A-Z]/", $new),
    'number'   => isset($new) && preg_match("/\d/", $new),
    'special'  => isset($new) && preg_match("/[!@#$%^&*()_+\-=\[\]{};:'\"\\|,.<>\/?]/", $new)
];
$strength = array_sum($checks);
$strength_percent = $strength * 25;
$strength_text = $strength <= 1 ? 'Yếu' : ($strength == 2 ? 'Trung bình' : ($strength == 3 ? 'Mạnh' : 'Rất mạnh'));
$strength_color = $strength <= 1 ? '#ff4d4f' : ($strength == 2 ? '#ffa940' : ($strength == 3 ? '#f5a425' : '#52c41a'));
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <title>Đổi mật khẩu - Fruitables</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/all.css" />
    <style>
        .password-wrapper {
            position: relative
        }

        .password-wrapper .form-control {
            padding-right: 45px
        }

        .password-wrapper i {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 1.3rem;
            color: #6c757d
        }

        .strength-bar {
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            transition: all .4s
        }

        .req-item::before {
            content: "X";
            color: #ff4d4f;
            margin-right: 8px;
            font-weight: bold
        }

        .req-item.valid::before {
            content: "Check";
            color: #52c41a
        }

        .req-item.valid {
            color: var(--bs-success)
        }
    </style>
</head>

<body>
    <div id="header"></div>

    <div class="container-fluid page-header py-5">
        <h1 class="text-center text-white display-6">Đổi mật khẩu</h1>
    </div>

    <div class="container-fluid py-5">
        <div class="container py-5">
            <div class="row g-5">
                <div class="col-lg-12">
                    <ul class="nav nav-tabs mb-5">
                        <li class="nav-item"><a class="nav-link" href="user.php"><i class='bx bx-user me-2'></i>Thông tin tài khoản</a></li>
                        <li class="nav-item"><a class="nav-link active" href="setPass.php"><i class='bx bx-lock-alt me-2'></i>Đổi mật khẩu</a></li>
                        <li class="nav-item"><a class="nav-link" href="order_history.php"><i class='bx bx-history me-2'></i>Lịch sử đơn hàng</a></li>
                    </ul>

                    <?php if ($success): ?>
                        <div class="alert alert-success text-center"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-5">
                            <form method="POST">
                                <div class="row g-4">
                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Mật khẩu hiện tại <span class="text-danger">*</span></label>
                                        <div class="password-wrapper">
                                            <input type="password" name="current_password" class="form-control" required>
                                            <i class='bx bx-hide toggle-password' onclick="this.classList.toggle('bx-show');this.previousElementSibling.type=this.previousElementSibling.type==='password'?'text':'password'"></i>
                                        </div>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Mật khẩu mới <span class="text-danger">*</span></label>
                                        <div class="password-wrapper">
                                            <input type="password" name="new_password" class="form-control" required>
                                            <i class='bx bx-hide toggle-password' onclick="this.classList.toggle('bx-show');this.previousElementSibling.type=this.previousElementSibling.type==='password'?'text':'password'"></i>
                                        </div>
                                        <div class="password-strength mt-2 d-flex align-items-center gap-2">
                                            <div class="strength-bar flex-fill" style="width:<?= $strength_percent ?>%;background:<?= $strength_color ?>"></div>
                                            <small class="strength-text"><?= $strength_text ?></small>
                                        </div>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Nhập lại mật khẩu mới <span class="text-danger">*</span></label>
                                        <div class="password-wrapper">
                                            <input type="password" name="confirm_password" class="form-control" required>
                                            <i class='bx bx-hide toggle-password' onclick="this.classList.toggle('bx-show');this.previousElementSibling.type=this.previousElementSibling.type==='password'?'text':'password'"></i>
                                        </div>
                                    </div>
                                </div>

                                <div class="password-requirements bg-light p-4 rounded mt-4">
                                    <p class="mb-2 fw-bold">Yêu cầu mật khẩu:</p>
                                    <ul class="list-unstyled mb-0 ps-3">
                                        <li class="req-item <?= $checks['length'] ? 'valid' : '' ?>" data-req="length">Ít nhất 8 ký tự</li>
                                        <li class="req-item <?= $checks['uppercase'] ? 'valid' : '' ?>" data-req="uppercase">Có ít nhất một chữ cái in hoa (A-Z)</li>
                                        <li class="req-item <?= $checks['number'] ? 'valid' : '' ?>" data-req="number">Có ít nhất một chữ số (0-9)</li>
                                        <li class="req-item <?= $checks['special'] ? 'valid' : '' ?>" data-req="special">Có ít nhất một ký tự đặc biệt (!@#$%^&*...)</li>
                                    </ul>
                                </div>

                                <div class="mt-5 d-flex flex-wrap gap-3">
                                    <button type="submit" class="btn btn-primary rounded-pill py-3 px-5"><i class="fa fa-save me-2"></i> Cập nhật mật khẩu</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="footer"></div>
    <a href="#" class="btn btn-primary border-3 border-primary rounded-circle back-to-top">Up Arrow</a>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/head_foot.js"></script>
</body>

</html>

<?php mysqli_close($conn); ?>