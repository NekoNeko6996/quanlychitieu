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
    $action = isset($input['action']) ? $input['action'] : '';

    if (!empty($action)) {
        if ($action === 'adjust_cash') {
            $amount = isset($input['amount']) ? floatval($input['amount']) : 0;
            if ($storage->adjustCashBalance($amount)) {
                sendJsonResponse('success', 'Điều chỉnh số dư tiền mặt thành công', $storage->getSettings());
            } else {
                sendJsonResponse('error', 'Điều chỉnh số dư tiền mặt thất bại', null, 500);
            }
        } elseif ($action === 'add_account') {
            $name = isset($input['name']) ? trim($input['name']) : '';
            $accNum = isset($input['account_number']) ? trim($input['account_number']) : '';
            $balance = isset($input['balance']) ? floatval($input['balance']) : 0;
            if (empty($name)) {
                sendJsonResponse('error', 'Tên tài khoản không được để trống', null, 400);
            }
            $acc = $storage->addBankAccount($name, $accNum, $balance);
            if ($acc) {
                sendJsonResponse('success', 'Thêm tài khoản ngân hàng thành công', $storage->getSettings());
            } else {
                sendJsonResponse('error', 'Thêm tài khoản ngân hàng thất bại', null, 500);
            }
        } elseif ($action === 'delete_account') {
            $accId = isset($input['id']) ? $input['id'] : '';
            if (empty($accId)) {
                sendJsonResponse('error', 'Mã tài khoản không hợp lệ', null, 400);
            }
            if ($storage->deleteBankAccount($accId)) {
                sendJsonResponse('success', 'Xóa tài khoản ngân hàng thành công', $storage->getSettings());
            } else {
                sendJsonResponse('error', 'Xóa tài khoản ngân hàng thất bại', null, 500);
            }
        } elseif ($action === 'upload_qr') {
            $accId = isset($input['account_id']) ? $input['account_id'] : '';
            if (empty($accId)) {
                sendJsonResponse('error', 'Mã tài khoản không hợp lệ', null, 400);
            }
            
            if (!isset($_FILES['qr_code']) || $_FILES['qr_code']['error'] !== UPLOAD_ERR_OK) {
                sendJsonResponse('error', 'Lỗi tải tệp lên hoặc không có tệp nào được chọn', null, 400);
            }
            
            $file = $_FILES['qr_code'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($file['type'], $allowedTypes)) {
                sendJsonResponse('error', 'Chỉ chấp nhận các định dạng ảnh JPEG, PNG, GIF, WEBP', null, 400);
            }
            
            $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'qrcodes';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'acc_' . $accId . '_' . time() . '.' . $ext;
            $destPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $destPath)) {
                $settings = $storage->getSettings();
                $found = false;
                foreach ($settings['accounts'] as &$acc) {
                    if ($acc['id'] === $accId) {
                        if (!empty($acc['qr_code_path'])) {
                            $oldFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . $acc['qr_code_path'];
                            if (file_exists($oldFile)) {
                                @unlink($oldFile);
                            }
                        }
                        $acc['qr_code_path'] = 'uploads/qrcodes/' . $filename;
                        $found = true;
                        break;
                    }
                }
                if ($found) {
                    $storage->saveSettings($settings);
                    sendJsonResponse('success', 'Tải lên mã QR thành công', $settings);
                } else {
                    @unlink($destPath);
                    sendJsonResponse('error', 'Không tìm thấy tài khoản ngân hàng tương ứng', null, 404);
                }
            } else {
                sendJsonResponse('error', 'Không thể lưu tệp ảnh lên máy chủ', null, 500);
            }
        } elseif ($action === 'delete_qr') {
            $accId = isset($input['id']) ? $input['id'] : '';
            if (empty($accId)) {
                sendJsonResponse('error', 'Mã tài khoản không hợp lệ', null, 400);
            }
            
            $settings = $storage->getSettings();
            $found = false;
            foreach ($settings['accounts'] as &$acc) {
                if ($acc['id'] === $accId) {
                    if (!empty($acc['qr_code_path'])) {
                        $oldFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . $acc['qr_code_path'];
                        if (file_exists($oldFile)) {
                            @unlink($oldFile);
                        }
                        $acc['qr_code_path'] = null;
                        $found = true;
                    }
                    break;
                }
            }
            if ($found) {
                $storage->saveSettings($settings);
                sendJsonResponse('success', 'Xóa mã QR thành công', $settings);
            } else {
                sendJsonResponse('error', 'Không tìm thấy mã QR hoặc tài khoản', null, 404);
            }
        } elseif ($action === 'transfer_funds') {
            $sourceType = isset($input['source_type']) ? $input['source_type'] : '';
            $sourceId = isset($input['source_id']) ? $input['source_id'] : '';
            $targetType = isset($input['target_type']) ? $input['target_type'] : '';
            $targetId = isset($input['target_id']) ? $input['target_id'] : '';
            $amount = isset($input['amount']) ? floatval($input['amount']) : 0;
            $date = isset($input['date']) ? $input['date'] : date('Y-m-d');
            $notes = isset($input['notes']) ? trim($input['notes']) : '';

            if (empty($sourceType) || empty($targetType) || $amount <= 0) {
                sendJsonResponse('error', 'Thông tin chuyển tiền không hợp lệ', null, 400);
            }

            if ($storage->transferFunds($sourceType, $sourceId, $targetType, $targetId, $amount, $date, $notes)) {
                sendJsonResponse('success', 'Chuyển tiền nội bộ thành công', $storage->getSettings());
            } else {
                sendJsonResponse('error', 'Chuyển tiền thất bại (kiểm tra lại số dư tài khoản nguồn)', null, 400);
            }
        } elseif ($action === 'open_savings') {
            $name = isset($input['name']) ? trim($input['name']) : '';
            $bankName = isset($input['bank_name']) ? trim($input['bank_name']) : '';
            $termMonths = isset($input['term_months']) ? intval($input['term_months']) : 3;
            $rate = isset($input['interest_rate']) ? floatval($input['interest_rate']) : 0;
            $startDate = isset($input['start_date']) ? $input['start_date'] : date('Y-m-d');
            $amount = isset($input['amount']) ? floatval($input['amount']) : 0;
            $sourceAccountId = isset($input['source_account_id']) ? $input['source_account_id'] : '';

            if (empty($name) || $amount <= 0 || empty($sourceAccountId)) {
                sendJsonResponse('error', 'Thông tin mở sổ tiết kiệm không đầy đủ', null, 400);
            }

            $sav = $storage->openSavingsBook($name, $bankName, $termMonths, $rate, $startDate, $amount, $sourceAccountId);
            if ($sav) {
                sendJsonResponse('success', 'Mở sổ tiết kiệm thành công', $storage->getSettings());
            } else {
                sendJsonResponse('error', 'Mở sổ tiết kiệm thất bại (kiểm tra lại số dư tài khoản nguồn)', null, 400);
            }
        } elseif ($action === 'deposit_savings') {
            $savId = isset($input['savings_id']) ? $input['savings_id'] : '';
            $amount = isset($input['amount']) ? floatval($input['amount']) : 0;
            $date = isset($input['date']) ? $input['date'] : date('Y-m-d');
            $sourceAccountId = isset($input['source_account_id']) ? $input['source_account_id'] : '';

            if (empty($savId) || $amount <= 0 || empty($sourceAccountId)) {
                sendJsonResponse('error', 'Thông tin nộp thêm tiền không đầy đủ', null, 400);
            }

            $res = $storage->depositToSavings($savId, $amount, $date, $sourceAccountId);
            if ($res['status'] === 'success') {
                sendJsonResponse('success', $res['message'], $storage->getSettings());
            } else {
                sendJsonResponse('error', $res['message'], null, 400);
            }
        } elseif ($action === 'settle_savings') {
            $savId = isset($input['savings_id']) ? $input['savings_id'] : '';
            $targetAccountId = isset($input['target_account_id']) ? $input['target_account_id'] : '';
            $date = isset($input['date']) ? $input['date'] : date('Y-m-d');

            if (empty($savId) || empty($targetAccountId)) {
                sendJsonResponse('error', 'Thông tin tất toán không đầy đủ', null, 400);
            }

            $res = $storage->settleSavingsBook($savId, $targetAccountId, $date);
            if ($res['status'] === 'success') {
                sendJsonResponse('success', $res['message'], [
                    'payout_data' => $res['data'],
                    'settings' => $storage->getSettings()
                ]);
            } else {
                sendJsonResponse('error', $res['message'], null, 400);
            }
        } else {
            sendJsonResponse('error', 'Hành động không hợp lệ', null, 400);
        }
    } else {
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
            $validCategories = [];
            foreach ($input['categories'] as $cat) {
                if (empty($cat['id']) || empty($cat['name']) || empty($cat['color']) || empty($cat['icon'])) {
                    continue;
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
    }
} else {
    sendJsonResponse('error', 'Phương thức không được hỗ trợ', null, 405);
}
