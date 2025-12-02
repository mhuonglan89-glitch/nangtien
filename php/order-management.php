<?php
session_start();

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
    die("Kết nối CSDL thất bại: " . $e->getMessage());
}

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Hàm xây dựng URL phân trang + lọc
function get_order_pagination_url(string $search, string $status, string $from_date, string $to_date, int $page_num): string {
    $params = ['page' => $page_num];
    if (!empty($search)) $params['search'] = $search;
    if (!empty($status)) $params['status'] = $status;
    if (!empty($from_date)) $params['from_date'] = $from_date;
    if (!empty($to_date)) $params['to_date'] = $to_date;
   
    return 'order-management.php?' . http_build_query($params);
}

// Lấy chi tiết sản phẩm trong đơn hàng
function getOrderItems(mysqli $conn, int $order_id) {
    $items = [];
    $sql = "
        SELECT oi.quantity, p.name, p.price, p.unit
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ";
   
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
        $stmt->close();
    }
    return $items;
}

// Xử lý cập nhật trạng thái
if (isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['status'];
    
    $page = (int)($_POST['page'] ?? 1);
    $search = $_POST['search'] ?? '';
    $status_filter = $_POST['status_filter'] ?? '';
    $from_date = $_POST['from_date'] ?? '';
    $to_date = $_POST['to_date'] ?? '';
   
    $valid_statuses = ['Processing', 'Shipped', 'Delivered', 'Cancelled'];
    if (in_array($new_status, $valid_statuses)) {
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $order_id);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Cập nhật trạng thái đơn hàng #".str_pad($order_id, 5, '0', STR_PAD_LEFT)." thành công!";
        } else {
            $_SESSION['error'] = "Có lỗi xảy ra khi cập nhật!";
        }
        $stmt->close();
    }
    
    $redirect_url = get_order_pagination_url($search, $status_filter, $from_date, $to_date, $page);
    header("Location: " . $redirect_url);
    exit();
}

// === Phân trang & lọc ===
$limit = 7;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$from_date = $_GET['from_date'] ?? '';
$to_date = $_GET['to_date'] ?? '';

// Đếm tổng (cho phân trang)
$count_sql = "SELECT COUNT(*) as total FROM orders o
              LEFT JOIN customers cus ON o.customer_id = cus.id
              LEFT JOIN users u ON cus.user_id = u.id
              WHERE 1=1";
$count_params = [];
$count_types = "";

if ($search !== '') {
    $count_sql .= " AND (o.id LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
    $like = "%$search%";
    array_push($count_params, $like, $like, $like);
    $count_types .= "sss";
}
if ($status_filter !== '') {
    $count_sql .= " AND o.status = ?";
    $count_params[] = $status_filter;
    $count_types .= "s";
}
if ($from_date !== '') {
    $count_sql .= " AND DATE(o.created_at) >= ?";
    $count_params[] = $from_date;
    $count_types .= "s";
}
if ($to_date !== '') {
    $count_sql .= " AND DATE(o.created_at) <= ?";
    $count_params[] = $to_date;
    $count_types .= "s";
}

$stmt_count = $conn->prepare($count_sql);
if (!empty($count_params)) {
    $stmt_count->bind_param($count_types, ...$count_params);
}
$stmt_count->execute();
$total_orders = $stmt_count->get_result()->fetch_assoc()['total'];
$stmt_count->close();

$total_pages = ceil($total_orders / $limit);

// Query chính
$sql = "SELECT o.id, o.created_at, o.total, o.status, o.payment_method,
               cus.id AS customer_id, u.username, u.email,
               cus.phone, cus.address
        FROM orders o
        LEFT JOIN customers cus ON o.customer_id = cus.id
        LEFT JOIN users u ON cus.user_id = u.id
        WHERE 1=1";

$params = [];
$types = "";

if ($search !== '') {
    $sql .= " AND (o.id LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
    $like = "%$search%";
    array_push($params, $like, $like, $like);
    $types .= "sss";
}
if ($status_filter !== '') {
    $sql .= " AND o.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}
if ($from_date !== '') {
    $sql .= " AND DATE(o.created_at) >= ?";
    $params[] = $from_date;
    $types .= "s";
}
if ($to_date !== '') {
    $sql .= " AND DATE(o.created_at) <= ?";
    $params[] = $to_date;
    $types .= "s";
}

$sql .= " ORDER BY o.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$orders_result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <title>Quản trị - Quản lý đơn hàng</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/all.css" />
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <style>
        .status-processing {
            background-color: #ffc107;
            color: #000;
        }

        .status-shipped {
            background-color: #007bff;
        }

        .status-delivered {
            background-color: #28a745;
        }

        .status-cancelled {
            background-color: #dc3545;
        }

        .pagination a {
            margin: 0 4px;
            padding: 8px 12px;
            border-radius: 6px !important;
        }

        .pagination a.active {
            background-color: #007bff;
            color: white;
        }
    </style>
</head>

<body>
    <div id="header"></div>
    <div class="container-fluid page-header py-5">
        <h1 class="text-center text-white display-6">Bảng Điều Khiển Admin</h1>
        <ol class="breadcrumb justify-content-center mb-0">
            <li class="breadcrumb-item"><a href="store-management.php">Sản phẩm</a></li>
            <li class="breadcrumb-item"><a href="review-management.php">Đánh giá</a></li>
            <li class="breadcrumb-item"><a href="category-management.php">Danh mục</a></li>
            <li class="breadcrumb-item active text-white">Đơn hàng</li>
        </ol>
    </div>
    <div class="container-fluid py-5">
        <div class="container py-5">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= htmlspecialchars($_SESSION['success']) ?>
        <?php unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?= htmlspecialchars($_SESSION['error']) ?>
        <?php unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= htmlspecialchars($_SESSION['success']) ?>
        <?php unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?= htmlspecialchars($_SESSION['error']) ?>
        <?php unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="bg-light rounded p-4 mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                    <div>
                        <h4 class="mb-1">Quản lý</h4>
                        <small class="text-muted">Các trang quản trị sản phẩm, đánh giá, danh mục và đơn hàng</small>
                    </div>
                    <div class="mt-3 mt-md-0 d-flex flex-wrap gap-2">
                        <a href="store-management.php" class="btn btn-outline-secondary"><i class="fa fa-box me-1"></i> Sản phẩm</a>
                        <a href="review-management.php" class="btn btn-outline-secondary"><i class="fa fa-comments me-1"></i> Đánh giá</a>
                        <a href="category-management.php" class="btn btn-outline-secondary"><i class="fa fa-list me-1"></i> Danh mục</a>
                        <a href="order-management.php" class="btn btn-primary"><i class="fa fa-shopping-cart me-1"></i> Đơn hàng</a>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <h3 class="mb-4">Danh sách đơn hàng (<?= $total_orders ?> đơn)</h3>

                    <form method="GET" class="bg-light p-4 rounded mb-4">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Tìm kiếm (Mã đơn, tên, email)</label>
                                <input type="text" name="search" class="form-control" placeholder="Nhập từ khóa..." value="<?= htmlspecialchars($search) ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Trạng thái</label>
                                <select name="status" class="form-select">
                                    <option value="">Tất cả</option>
                                    <option value="Processing" <?= $status_filter === 'Processing' ? 'selected' : '' ?>>Đang xử lý</option>
                                    <option value="Shipped" <?= $status_filter === 'Shipped' ? 'selected' : '' ?>>Đã giao vận chuyển</option>
                                    <option value="Delivered" <?= $status_filter === 'Delivered' ? 'selected' : '' ?>>Đã giao hàng</option>
                                    <option value="Cancelled" <?= $status_filter === 'Cancelled' ? 'selected' : '' ?>>Đã hủy</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Từ ngày</label>
                                <input type="date" name="from_date" class="form-control" value="<?= $from_date ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Đến ngày</label>
                                <input type="date" name="to_date" class="form-control" value="<?= $to_date ?>">
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100"><i class="fa fa-search"></i> Lọc</button>
                            </div>
                        </div>
                        <input type="hidden" name="page" value="<?= $page ?>">
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-secondary">
                                <tr>
                                    <th>Mã đơn hàng</th>
                                    <th>Khách hàng</th>
                                    <th>Ngày đặt</th>
                                    <th>Tổng tiền</th>
                                    <th>Thanh toán</th>
                                    <th>Trạng thái</th>
                                    <th class="text-center">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($orders_result && $orders_result->num_rows > 0): ?>
                                    <?php while ($order = $orders_result->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong>#<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
                                            <td>
                                                <?= htmlspecialchars($order['username'] ?? 'Khách vãng lai') ?><br>
                                                <small class="text-muted"><?= htmlspecialchars($order['email'] ?? '') ?></small>
                                            </td>
                                            <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                                            <td><strong><?= number_format($order['total']) ?>₫</strong></td>
                                            <td>
                                                <span class="badge bg-<?= $order['payment_method'] == 'Transfer' ? 'info' : 'secondary' ?>">
                                                    <?= $order['payment_method'] == 'Transfer' ? 'Chuyển khoản' : 'Thanh toán khi nhận hàng' ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge status-<?= strtolower($order['status']) ?>">
                                                    <?= $order['status'] == 'Processing' ? 'Đang xử lý' : ($order['status'] == 'Shipped' ? 'Đã giao vận chuyển' : ($order['status'] == 'Delivered' ? 'Đã giao hàng' : 'Đã hủy')) ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#orderModal<?= $order['id'] ?>">
                                                    <i class="fa fa-eye"></i>
                                                </button>
                                                <?php if ($order['status'] !== 'Delivered' && $order['status'] !== 'Cancelled'): ?>
                                                    <div class="btn-group">
                                                        <button type="button" class="btn btn-sm btn-success dropdown-toggle" data-bs-toggle="dropdown">
                                                            <i class="fa fa-sync"></i>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <?php if ($order['status'] !== 'Shipped'): ?>
                                                                <li>
                                                                    <form method="POST" class="d-inline">
                                                                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                                        <input type="hidden" name="status" value="Shipped">
                                                                       <!-- Giữ lại các tham số lọc cho redirect -->
                                                                       <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                                                                       <input type="hidden" name="status_filter" value="<?= htmlspecialchars($status_filter) ?>">
                                                                       <input type="hidden" name="from_date" value="<?= htmlspecialchars($from_date) ?>">
                                                                       <input type="hidden" name="to_date" value="<?= htmlspecialchars($to_date) ?>">
                                                                       <input type="hidden" name="page" value="<?= $page ?>">
                                                                        <button type="submit" name="update_status" class="dropdown-item">Đã giao vận chuyển</button>
                                                                    </form>
                                                                </li>
                                                            <?php endif; ?>
                                                            <?php if ($order['status'] !== 'Delivered'): ?>
                                                                <li>
                                                                    <form method="POST" class="d-inline">
                                                                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                                        <input type="hidden" name="status" value="Delivered">
                                                                       <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                                                                       <input type="hidden" name="status_filter" value="<?= htmlspecialchars($status_filter) ?>">
                                                                       <input type="hidden" name="from_date" value="<?= htmlspecialchars($from_date) ?>">
                                                                       <input type="hidden" name="to_date" value="<?= htmlspecialchars($to_date) ?>">
                                                                       <input type="hidden" name="page" value="<?= $page ?>">
                                                                        <button type="submit" name="update_status" class="dropdown-item text-success">Đã giao hàng</button>
                                                                    </form>
                                                                </li>
                                                            <?php endif; ?>
                                                            <li>
                                                                <form method="POST" class="d-inline">
                                                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                                    <input type="hidden" name="status" value="Cancelled">
                                                                    <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                                                                    <input type="hidden" name="status_filter" value="<?= htmlspecialchars($status_filter) ?>">
                                                                    <input type="hidden" name="from_date" value="<?= htmlspecialchars($from_date) ?>">
                                                                    <input type="hidden" name="to_date" value="<?= htmlspecialchars($to_date) ?>">
                                                                    <input type="hidden" name="page" value="<?= $page ?>">
                                                                    <button type="submit" name="update_status" class="dropdown-item text-danger">Hủy đơn hàng</button>
                                                                </form>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                        </tr>

                                        <!-- Modal chi tiết đơn hàng -->
                                        <div class="modal fade" id="orderModal<?= $order['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Chi tiết đơn hàng #<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p><strong>Khách hàng:</strong> <?= htmlspecialchars($order['username'] ?? 'Khách vãng lai') ?></p>
                                                        <p><strong>Email:</strong> <?= htmlspecialchars($order['email'] ?? 'Chưa cung cấp') ?></p>
                                                        <p><strong>Số điện thoại:</strong> <?= htmlspecialchars($order['phone'] ?? 'Chưa cung cấp') ?></p>
                                                        <p><strong>Địa chỉ:</strong> <?= htmlspecialchars($order['address'] ?? 'Chưa cung cấp') ?></p>
                                                        <p><strong>Tổng tiền:</strong> <strong class="text-primary"><?= number_format($order['total']) ?>₫</strong></p>
                                                        <p><strong>Phương thức thanh toán:</strong> <?= $order['payment_method'] == 'Transfer' ? 'Chuyển khoản ngân hàng' : 'Thanh toán khi nhận hàng' ?></p>
                                                        <hr>
                                                        <h6>Sản phẩm trong đơn hàng:</h6>
                                                         <!-- Vòng lặp hiển thị chi tiết sản phẩm -->
                                                         <?php $order_items = getOrderItems($conn, $order['id']); ?>
                                                         <?php if (!empty($order_items)): ?>
                                                             <table class="table table-bordered table-sm">
                                                                 <thead>
                                                                     <tr>
                                                                         <th>Tên sản phẩm</th>
                                                                         <th>Giá / Đơn vị</th>
                                                                         <th>SL</th>
                                                                         <th>Thành tiền</th>
                                                                     </tr>
                                                                 </thead>
                                                                 <tbody>
                                                                     <?php foreach ($order_items as $item): ?>
                                                                         <tr>
                                                                             <td><?= htmlspecialchars($item['name']) ?></td>
                                                                             <td><?= number_format($item['price']) ?>₫ / <?= htmlspecialchars($item['unit']) ?></td>
                                                                             <td><?= $item['quantity'] ?></td>
                                                                             <td><?= number_format($item['price'] * $item['quantity']) ?>₫</td>
                                                                         </tr>
                                                                     <?php endforeach; ?>
                                                                 </tbody>
                                                             </table>
                                                         <?php else: ?>
                                                            <p class="text-muted text-center">Không tìm thấy sản phẩm trong đơn hàng này.</p>
                                                         <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="fa fa-inbox fa-3x mb-3"></i><br>
                                            Không tìm thấy đơn hàng nào phù hợp
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>

                        <!-- Phân trang -->
                        <?php if ($total_pages > 1): ?>
                            <div class="d-flex justify-content-between align-items-center mt-4">
                                <small id="product-table-info">
                                    Hiển thị <?= $offset + 1 ?>–<?= min($offset + $limit, $total_orders) ?> trong tổng <?= $total_orders ?> đơn hàng
                                </small>
                                <div class="pagination mb-0">
                                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="rounded <?= $page <= 1 ? 'disabled' : '' ?>">&laquo;</a>
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="rounded <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                                    <?php endfor; ?>
                                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="rounded <?= $page >= $total_pages ? 'disabled' : '' ?>">&raquo;</a>
                                </div>
                            </div>
                        <?php endif; ?>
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
    <script src="/js/head_foot.js"></script>
    </body>
</html>