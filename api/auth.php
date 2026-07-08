<?php
error_reporting(0);
ini_set('display_errors', 0);

require_once dirname(__DIR__) . '/includes/Storage.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

// Bảo vệ API endpoint - Chỉ cho phép người dùng đã đăng nhập đổi mật khẩu
checkAuth(true);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }

    $action = isset($input['action']) ? $input['action'] : '';

    if ($action === 'change_password') {
        $currentPassword = isset($input['current_password']) ? $input['current_password'] : '';
        $newPassword = isset($input['new_password']) ? $input['new_password'] : '';

        if (empty($currentPassword) || empty($newPassword)) {
            sendJsonResponse('error', 'Vui lòng nhập đầy đủ mật khẩu hiện tại và mật khẩu mới.', null, 400);
        }

        if (strlen($newPassword) < 6) {
            sendJsonResponse('error', 'Mật khẩu mới phải từ 6 ký tự trở lên.', null, 400);
        }

        $storage = new Storage();
        if ($storage->updatePassword($currentPassword, $newPassword)) {
            sendJsonResponse('success', 'Đổi mật khẩu thành công!');
        } else {
            sendJsonResponse('error', 'Mật khẩu hiện tại không chính xác.', null, 400);
        }
    } else {
        sendJsonResponse('error', 'Yêu cầu không hợp lệ.', null, 400);
    }
} else {
    sendJsonResponse('error', 'Phương thức không được hỗ trợ.', null, 405);
}
