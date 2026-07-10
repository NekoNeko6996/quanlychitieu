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
    $month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        $month = date('Y-m');
    }
    
    $data = $storage->getMonthData($month);
    sendJsonResponse('success', 'Tải dữ liệu tháng thành công', $data);
    
} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }
    
    if (empty($input)) {
        sendJsonResponse('error', 'Dữ liệu yêu cầu không hợp lệ', null, 400);
    }
    
    $input = sanitizeInput($input);
    
    // Trường hợp 1: Cập nhật hạn mức ngân sách tháng cụ thể
    if (isset($input['action']) && $input['action'] === 'update_budget') {
        $month = isset($input['month']) ? $input['month'] : date('Y-m');
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            sendJsonResponse('error', 'Tháng không hợp lệ', null, 400);
        }
        
        $budget = isset($input['budget']) ? floatval($input['budget']) : 0;
        if ($budget < 0) {
            sendJsonResponse('error', 'Ngân sách không được phép âm', null, 400);
        }
        
        if ($storage->updateBudget($month, $budget)) {
            sendJsonResponse('success', 'Cập nhật ngân sách thành công', ['budget' => $budget]);
        } else {
            sendJsonResponse('error', 'Cập nhật ngân sách thất bại', null, 500);
        }
    }
    
    // Trường hợp 2: Thêm mới hoặc Cập nhật giao dịch
    $title = isset($input['title']) ? $input['title'] : '';
    $amount = isset($input['amount']) ? floatval($input['amount']) : 0;
    $type = isset($input['type']) ? $input['type'] : 'expense';
    $category = isset($input['category']) ? $input['category'] : 'other';
    $date = isset($input['date']) ? $input['date'] : date('Y-m-d');
    $notes = isset($input['notes']) ? $input['notes'] : '';
    $payment_source = isset($input['payment_source']) ? $input['payment_source'] : 'cash';
    $id = isset($input['id']) ? $input['id'] : null;
    
    // Xác định tháng đích từ ngày giao dịch
    if (empty($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        sendJsonResponse('error', 'Ngày giao dịch không hợp lệ', null, 400);
    }
    $targetMonth = substr($date, 0, 7);
    
    if (empty($title)) {
        sendJsonResponse('error', 'Tiêu đề giao dịch không được để trống', null, 400);
    }
    if ($amount <= 0) {
        sendJsonResponse('error', 'Số tiền phải lớn hơn 0', null, 400);
    }
    if (!in_array($type, ['expense', 'income'])) {
        sendJsonResponse('error', 'Loại giao dịch không hợp lệ', null, 400);
    }
    
    $txData = [
        'type' => $type,
        'title' => $title,
        'amount' => $amount,
        'category' => $category,
        'date' => $date,
        'notes' => $notes,
        'payment_source' => $payment_source
    ];
    
    if ($id) {
        // Cập nhật giao dịch đã tồn tại
        // Nếu người dùng thay đổi ngày dẫn đến chuyển sang tháng khác:
        // Cần xóa giao dịch ở tháng cũ và tạo giao dịch đó ở tháng mới
        $oldMonth = isset($input['old_month']) ? $input['old_month'] : $targetMonth;
        
        if ($oldMonth !== $targetMonth) {
            $storage->deleteTransaction($oldMonth, $id);
            // Thêm mới ở tháng mới
            $resultTx = $storage->addTransaction($targetMonth, $txData);
        } else {
            // Cập nhật trong cùng tháng
            if ($storage->updateTransaction($targetMonth, $id, $txData)) {
                $txData['id'] = $id;
                $resultTx = $txData;
            } else {
                sendJsonResponse('error', 'Không tìm thấy giao dịch để cập nhật', null, 404);
            }
        }
        sendJsonResponse('success', 'Cập nhật giao dịch thành công', $resultTx);
    } else {
        // Thêm mới giao dịch
        $resultTx = $storage->addTransaction($targetMonth, $txData);
        sendJsonResponse('success', 'Thêm giao dịch thành công', $resultTx);
    }
    
} elseif ($method === 'DELETE') {
    // Hỗ trợ cả query string và request body JSON
    $id = isset($_GET['id']) ? $_GET['id'] : null;
    $month = isset($_GET['month']) ? $_GET['month'] : null;
    
    if (!$id || !$month) {
        $input = json_decode(file_get_contents('php://input'), true);
        if ($input) {
            $id = isset($input['id']) ? $input['id'] : $id;
            $month = isset($input['month']) ? $input['month'] : $month;
        }
    }
    
    if (!$id || !$month) {
        sendJsonResponse('error', 'Thiếu thông tin ID giao dịch hoặc tháng để thực hiện xóa', null, 400);
    }
    
    if ($storage->deleteTransaction($month, $id)) {
        sendJsonResponse('success', 'Xóa giao dịch thành công');
    } else {
        sendJsonResponse('error', 'Xóa giao dịch thất bại hoặc giao dịch không tồn tại', null, 404);
    }
} else {
    sendJsonResponse('error', 'Phương thức không được hỗ trợ', null, 405);
}
