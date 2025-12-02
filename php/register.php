<?php
session_start();

$host = 'localhost';
$dbname = 'fruitables_shop';
$username = 'root';
$password = '';

try {
  $conn = new mysqli($host, $username, $password, $dbname);
  $conn->set_charset("utf8mb4");
} catch (Exception $e) {
  die("Kết nối cơ sở dữ liệu thất bại: " . $e->getMessage());
}

$message = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $email    = trim($_POST['email'] ?? '');
  $phone    = trim($_POST['phone'] ?? '');
  $pass     = $_POST['password'] ?? '';

  if (empty($username) || empty($email) || empty($phone) || empty($pass)) {
    $error = "Vui lòng điền đầy đủ tất cả các trường!";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = "Email không hợp lệ!";
  } elseif (strlen($pass) < 6) {
    $error = "Mật khẩu phải có ít nhất 6 ký tự!";
  } else {
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
      $error = "Tên đăng nhập hoặc email đã được sử dụng!";
    } else {
      $hashed_password = password_hash($pass, PASSWORD_DEFAULT);

      $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'customer')");
      $stmt->bind_param("sss", $username, $email, $hashed_password);

      if ($stmt->execute()) {
        $user_id = $conn->insert_id;

        $stmt2 = $conn->prepare("INSERT INTO customers (user_id, phone) VALUES (?, ?)");
        $stmt2->bind_param("is", $user_id, $phone);
        $stmt2->execute();

        $message = "Đăng ký thành công! Đang chuyển đến trang đăng nhập...";
        echo '<script>
                        setTimeout(() => window.location.href = "login.php", 2000);
                      </script>';
      } else {
        $error = "Đăng ký thất bại. Vui lòng thử lại!";
      }
    }
    $stmt->close();
  }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Đăng ký - FRUITABLES</title>
  <link rel="stylesheet" href="../css/login.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@2.1.0/css/boxicons.min.css" />
  <style>
    .alert {
      padding: 12px 15px;
      margin: 15px 0;
      border-radius: 6px;
      font-size: 14px;
      text-align: center;
    }

    .alert-success {
      background: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }

    .alert-danger {
      background: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }
  </style>
</head>

<body>
  <div class="container">
    <div class="card">
      <div class="logo">FRUITABLES</div>
      <p class="tagline">Ăn tươi, sống khỏe</p>

      <?php if ($message): ?>
        <div class="alert alert-success"><?= $message ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
      <?php endif; ?>

      <form method="POST">
        <div class="form-group">
          <label>Tên đăng nhập</label>
          <input type="text" name="username" placeholder="Nhập tên đăng nhập"
            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required />
        </div>

        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" placeholder="Nhập địa chỉ email"
            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required />
        </div>

        <div class="form-group">
          <label>Số điện thoại</label>
          <input type="text" name="phone" placeholder="Ví dụ: 0123456789"
            value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required />
        </div>

        <div class="form-group">
          <label>Mật khẩu</label>
          <div class="input-group">
            <input type="password" name="password" placeholder="Nhập mật khẩu (tối thiểu 6 ký tự)" required />
            <i class="bx bx-hide toggle-password" onclick="togglePass(this)"></i>
          </div>
        </div>

        <button type="submit" class="btn">Đăng ký</button>
      </form>

      <div class="links">
        Đã có tài khoản? <a href="login.php">Đăng nhập ngay</a>
      </div>
    </div>
  </div>

  <script>
    function togglePass(icon) {
      const input = icon.previousElementSibling;
      if (input.type === "password") {
        input.type = "text";
        icon.classList.replace("bx-hide", "bx-show");
      } else {
        input.type = "password";
        icon.classList.replace("bx-show", "bx-hide");
      }
    }
  </script>
</body>

</html>