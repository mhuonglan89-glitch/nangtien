<?php
$conn = mysqli_connect("localhost", "root", "", "fruitables_shop");
if (!$conn) {
  die("Kết nối database thất bại: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");
session_start();

if (isset($_SESSION['user_id'])) {
  header("Location: index.php");
  exit;
}

$errors = [];
$success = "";
$login = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $login = trim($_POST['login'] ?? '');
  $password = $_POST['password'] ?? '';
  $remember = isset($_POST['remember']);

  if (empty($login)) {
    $errors[] = "Vui lòng nhập email hoặc tên đăng nhập.";
  }
  if (empty($password)) {
    $errors[] = "Vui lòng nhập mật khẩu.";
  }

  if (empty($errors)) {
    $stmt = mysqli_prepare($conn, "SELECT id, username, email, password, role FROM users WHERE username = ? OR email = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "ss", $login, $login);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($result && mysqli_num_rows($result) > 0) {
      $user = mysqli_fetch_assoc($result);

      if (password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['logged_in'] = true;

        if ($remember) {
          $token = bin2hex(random_bytes(32));
          $selector = bin2hex(random_bytes(12));
          $expires = time() + (30 * 24 * 60 * 60);
          setcookie('remember_user', $selector . ':' . $token, $expires, "/", "", false, true);
        }

        $success = "Đăng nhập thành công! Đang chuyển hướng...";

        $redirect = ($user['role'] === 'admin') ? 'index.php' : 'index.php';
        echo "<script>
                        setTimeout(() => {
                            window.location.href = '$redirect';
                        }, 1200);
                      </script>";
      } else {
        $errors[] = "Mật khẩu không chính xác.";
      }
    } else {
      $errors[] = "Tài khoản không tồn tại.";
    }
  }
}

if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_user'])) {
  $cookie = explode(':', $_COOKIE['remember_user']);
  if (count($cookie) === 2) {
    $selector = $cookie[0];
  }
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Đăng nhập - Fruitables</title>
  <link rel="stylesheet" href="../css/login.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@2.1.0/css/boxicons.min.css" />
  <style>
    .alert {
      padding: 12px 16px;
      margin: 15px 0;
      border-radius: 8px;
      font-size: 14px;
      font-weight: 500;
    }

    .alert-error {
      background: #fff5f5;
      color: #c53030;
      border: 1px solid #fed7d7;
    }

    .alert-success {
      background: #f0fff4;
      color: #2b8a3e;
      border: 1px solid #9ae6b4;
    }
  </style>
</head>

<body>
  <div class="container">
    <div class="card">
      <div class="logo">FRUITABLES</div>
      <p class="tagline">Ăn tươi, sống khỏe</p>

      <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $err): ?>
          <div class="alert alert-error"><?= htmlspecialchars($err) ?></div>
        <?php endforeach; ?>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
      <?php endif; ?>

      <form method="POST" action="">
        <div class="form-group">
          <label>Email hoặc Tên đăng nhập</label>
          <input type="text" name="login" placeholder="Nhập email hoặc tên đăng nhập" required
            value="<?= htmlspecialchars($login) ?>" autocomplete="username" />
        </div>

        <div class="form-group">
          <div style="display: flex; justify-content: space-between; align-items: center;">
            <label>Mật khẩu</label>
            <a href="forgot.php" class="forgot-link">Quên mật khẩu?</a>
          </div>
          <div class="input-group" style="position: relative;">
            <input type="password" name="password" placeholder="Nhập mật khẩu" required autocomplete="current-password" />
            <i class="bx bx-hide toggle-password" onclick="togglePass(this)" style="position: absolute; right: 12px; top: 14px; cursor: pointer;"></i>
          </div>
        </div>

        <div class="checkbox-group">
          <input type="checkbox" id="remember" name="remember" <?= $remember ?? false ? 'checked' : '' ?> />
          <label for="remember">Ghi nhớ đăng nhập</label>
        </div>

        <button type="submit" class="btn">Đăng nhập</button>
      </form>

      <div class="links">
        Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a>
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
<?php mysqli_close($conn); ?>