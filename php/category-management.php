<?php
session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$host = 'localhost';
$dbname = 'fruitables_shop';
$username = 'root';
$password = '';

try {
    $conn = new mysqli($host, $username, $password, $dbname);
    if ($conn->connect_error) {
        die("Kết nối CSDL thất bại: " . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    die("Lỗi kết nối CSDL: " . $e->getMessage());
}

$message = '';

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $search_param = isset($_GET['search']) ? $_GET['search'] : '';
    $check = $conn->query("SELECT COUNT(*) FROM products WHERE category_id = $id")->fetch_row()[0];
    if ($check > 0) {
        $_SESSION['message'] = '<div class="alert alert-danger">Không thể xóa! Danh mục đang có sản phẩm.</div>';
    } else {
        $conn->query("DELETE FROM categories WHERE id = $id");
        $_SESSION['message'] = '<div class="alert alert-success">Xóa danh mục thành công!</div>';
    }
    header("Location: category-management.php" . (!empty($search_param) ? "?search=" . urlencode($search_param) : ""));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $name = trim($_POST['name']);
    $search_param = isset($_POST['search_param']) ? $_POST['search_param'] : '';
    if (empty($name)) {
        $_SESSION['message'] = '<div class="alert alert-danger">Tên danh mục không được để trống!</div>';
    } else {
        $name = $conn->real_escape_string($name);
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE categories SET name = ? WHERE id = ?");
            $stmt->bind_param("si", $name, $id);
            $stmt->execute();
            $_SESSION['message'] = '<div class="alert alert-success">Cập nhật danh mục thành công!</div>';
        } else {
            $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->bind_param("s", $name);
            $stmt->execute();
            $_SESSION['message'] = '<div class="alert alert-success">Thêm danh mục thành công!</div>';
        }
    }
    header("Location: category-management.php" . (!empty($search_param) ? "?search=" . urlencode($search_param) : ""));
    exit();
}

if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_query_part = '';
if ($search !== '') {
    $search_escaped = $conn->real_escape_string($search);
    $search_query_part = " WHERE name LIKE '%$search_escaped%'";
}

$sql = "SELECT * FROM categories" . $search_query_part . " ORDER BY id DESC";
$categories_result = $conn->query($sql);

$edit_category = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $result = $conn->query("SELECT * FROM categories WHERE id = $id");
    if ($result && $result->num_rows > 0) {
        $edit_category = $result->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Admin - Category Management</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/all.css" />
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>

<body>
    <div id="header"></div>
    <div class="container-fluid page-header py-5">
        <h1 class="text-center text-white display-6">Bảng Điều Khiển Admin</h1>
        <ol class="breadcrumb justify-content-center mb-0">
            <li class="breadcrumb-item"><a href="store-management.php">Sản phẩm</a></li>
            <li class="breadcrumb-item"><a href="review-management.php">Đánh giá</a></li>
            <li class="breadcrumb-item active text-white">Danh mục</li>
            <li class="breadcrumb-item"><a href="order-management.php">Đơn hàng</a></li>
        </ol>
    </div>
    <div class="container-fluid py-5">
        <div class="container py-5">
            <?php if (!empty($message)): ?>
                <?= $message ?>
            <?php endif; ?>
            <div class="bg-light rounded p-3 p-md-4 mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                    <div>
                        <h4 class="mb-1">Quản lý</h4>
                        <small class="text-muted">Trang quản trị sản phẩm, đánh giá, danh mục và đơn hàng</small>
                    </div>
                    <div class="mt-3 mt-md-0 d-flex flex-wrap gap-2">
                        <a href="store-management.php" class="btn btn-outline-secondary"><i class="fa fa-box-open me-1"></i> Sản phẩm</a>
                        <a href="review-management.php" class="btn btn-outline-secondary"><i class="fa fa-comments me-1"></i> Đánh giá</a>
                        <a href="category-management.php" class="btn btn-primary"><i class="fa fa-list me-1"></i> Danh mục</a>
                        <a href="order-management.php" class="btn btn-outline-secondary"><i class="fa fa-shopping-cart me-1"></i> Đơn hàng</a>
                    </div>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="mb-4 d-flex justify-content-between align-items-center">
                        <h3 class="mb-0">Quản lý danh mục</h3>
                        <small class="text-muted">Thêm, sửa, xóa các danh mục sản phẩm</small>
                    </div>
                    <div class="bg-light p-3 rounded mb-3">
                        <form method="GET" class="row g-2 align-items-center">
                            <div class="col-md-6">
                                <div class="input-group">
                                    <input type="search" name="search" class="form-control"
                                        placeholder="Tìm kiếm tên danh mục..." value="<?= htmlspecialchars($search) ?>">
                                    <button class="btn btn-secondary" type="submit"><i class="fa fa-search"></i></button>
                                    <?php if ($search): ?>
                                        <a href="category-management.php" class="btn btn-outline-secondary" title="Xóa tìm kiếm">
                                            <i class="fa fa-times"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead class="table-secondary">
                                <tr>
                                    <th>Mã</th>
                                    <th>Tên danh mục</th>
                                    <th class="text-center">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($categories_result && $categories_result->num_rows > 0): ?>
                                    <?php while ($cat = $categories_result->fetch_assoc()): ?>
                                        <tr>
                                            <td>CAT<?= str_pad($cat['id'], 3, '0', STR_PAD_LEFT) ?></td>
                                            <td><?= htmlspecialchars($cat['name']) ?></td>
                                            <td class="text-center" style="min-width: 120px;">
                                                <a href="?edit=<?= $cat['id'] ?><?= $search ? '&search=' . urlencode($search) : '' ?>"
                                                    class="btn btn-sm btn-outline-primary me-1" title="Sửa">
                                                    <i class="fa fa-edit"></i>
                                                </a>
                                                <a href="?delete=<?= $cat['id'] ?><?= $search ? '&search=' . urlencode($search) : '' ?>"
                                                    onclick="return confirm('Bạn có chắc muốn xóa danh mục này?');"
                                                    class="btn btn-sm btn-outline-danger" title="Xóa">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">
                                            <?= $search ? 'Không tìm thấy danh mục nào với từ khóa "<strong>' . htmlspecialchars($search) . '</strong>"' : 'Chưa có danh mục nào' ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card border-secondary">
                        <div class="card-header bg-secondary text-white">
                            <?= $edit_category ? 'Sửa danh mục' : 'Thêm danh mục mới' ?>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="search_param" value="<?= htmlspecialchars($search) ?>">
                                <?php if ($edit_category): ?>
                                    <input type="hidden" name="id" value="<?= $edit_category['id'] ?>">
                                <?php endif; ?>
                                <div class="mb-3">
                                    <label class="form-label">Tên danh mục <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" required
                                        value="<?= $edit_category ? htmlspecialchars($edit_category['name']) : '' ?>"
                                        placeholder="VD: Trái cây nhập khẩu">
                                </div>
                                <div class="d-flex justify-content-end gap-2">
                                    <?php if ($edit_category): ?>
                                        <a href="category-management.php<?= $search ? '?search=' . urlencode($search) : '' ?>"
                                            class="btn btn-outline-secondary">Hủy</a>
                                    <?php else: ?>
                                        <button type="reset" class="btn btn-outline-secondary">Reset</button>
                                    <?php endif; ?>
                                    <button type="submit" class="btn btn-primary">
                                        <?= $edit_category ? 'Cập nhật' : 'Thêm danh mục' ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div id="footer"></div>
    <a href="#" class="btn btn-primary border-3 border-primary rounded-circle back-to-top">
        <i class="fa fa-arrow-up"></i>
    </a>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/head_foot.js"></script>
</body>

</html>