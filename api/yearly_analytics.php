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
    $year = isset($_GET['year']) ? $_GET['year'] : date('Y');
    if (!preg_match('/^\d{4}$/', $year)) {
        $year = date('Y');
    }
    
    $data = $storage->getYearlyData($year);
    sendJsonResponse('success', 'Tải dữ liệu năm thành công', [
        'year' => $year,
        'months' => $data
    ]);
} else {
    sendJsonResponse('error', 'Phương thức không được hỗ trợ', null, 405);
}
