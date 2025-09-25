<?php
session_start();
require_once 'models/UserModel.php';
$userModel = new UserModel();

// ✅ Chỉ chấp nhận xóa qua POST (không dùng GET nữa)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['message'] = "CSRF Toeken  không hợp lệ!";
    header("Location: list_users.php");
    exit;
}

// ✅ Kiểm tra CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
    $_SESSION['message'] = "CSRF token không hợp lệ hoặc đã hết hạn!";
    header("Location: list_users.php");
    exit;
}

// ✅ Lấy id và xóa
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
if ($id > 0) {
    if ($userModel->deleteUserById($id)) {
        $_SESSION['message'] = "Xóa user thành công!";
    } else {
        $_SESSION['message'] = "Không thể xóa user (có thể không tồn tại).";
    }
} else {
    $_SESSION['message'] = "ID user không hợp lệ!";
}

// 🔄 Sinh token mới sau khi thao tác để chống reuse
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

header("Location: list_users.php");
exit;
?>
