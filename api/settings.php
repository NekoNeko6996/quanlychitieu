<?php
error_reporting(0);
ini_set('display_errors', 0);

require_once dirname(__DIR__) . '/includes/Storage.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

// Bảo vệ API endpoint
checkAuth(true);

$storage = new Storage();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $settings = $storage->getSettings();
    sendJsonResponse('success', 'Tải cài đặt thành công', $settings);
} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }
    
    if (empty($input)) {
        sendJsonResponse('error', 'Dữ liệu yêu cầu không hợp lệ', null, 400);
    }

    $input = sanitizeInput($input);
    $settings = $storage->getSettings();
    
    // Cập nhật ngân sách mặc định
    if (isset($input['default_budget'])) {
        $val = floatval($input['default_budget']);
        if ($val < 0) {
            sendJsonResponse('error', 'Ngân sách không được phép nhỏ hơn 0', null, 400);
        }
        $settings['default_budget'] = $val;
    }
    
    // Cập nhật đơn vị tiền tệ
    if (isset($input['currency'])) {
        $settings['currency'] = empty($input['currency']) ? 'VND' : $input['currency'];
    }
    
    // Cập nhật danh mục
    if (isset($input['categories']) && is_array($input['categories'])) {
        // Kiểm tra tính hợp lệ của từng danh mục
        $validCategories = [];
        foreach ($input['categories'] as $cat) {
            if (empty($cat['id']) || empty($cat['name']) || empty($cat['color']) || empty($cat['icon'])) {
                continue; // bỏ qua danh mục không hợp lệ
            }
            $validCategories[] = [
                'id' => preg_replace('/[^a-zA-Z0-9_-]/', '', $cat['id']),
                'name' => $cat['name'],
                'icon' => $cat['icon'],
                'color' => $cat['color'],
                'type' => isset($cat['type']) && $cat['type'] === 'income' ? 'income' : 'expense'
            ];
        }
        if (!empty($validCategories)) {
            $settings['categories'] = $validCategories;
        }
    }
    
    if ($storage->saveSettings($settings)) {
        sendJsonResponse('success', 'Lưu cài đặt thành công', $settings);
    } else {
        sendJsonResponse('error', 'Lưu cài đặt thất bại', null, 500);
    }
} else {
    sendJsonResponse('error', 'Phương thức không được hỗ trợ', null, 405);
}
