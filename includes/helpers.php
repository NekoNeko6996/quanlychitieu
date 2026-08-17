<?php

/**
 * Định dạng tiền tệ
 */
function formatCurrency($amount, $currency = 'VND') {
    if ($currency === 'VND') {
        return number_format($amount, 0, ',', '.') . ' ₫';
    }
    return number_format($amount, 2, '.', ',') . ' ' . $currency;
}

/**
 * Định dạng ngày hiển thị (từ YYYY-MM-DD sang DD/MM/YYYY)
 */
function formatDate($dateStr) {
    if (empty($dateStr)) return '';
    $timestamp = strtotime($dateStr);
    return date('d/m/Y', $timestamp);
}

/**
 * Làm sạch dữ liệu đầu vào
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = sanitizeInput($value);
        }
    } else {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    }
    return $data;
}

/**
 * Trả về phản hồi JSON
 */
function sendJsonResponse($status, $message, $data = null, $httpCode = 200) {
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Kiểm tra quyền đăng nhập session
 */
function checkAuth($isApi = false) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) {
        if ($isApi) {
            sendJsonResponse('error', 'Chưa đăng nhập. Vui lòng đăng nhập lại.', null, 401);
        } else {
            header('Location: login.php');
            exit;
        }
    }
}

/**
 * Phân tích và trả về số tiền thu nhập thật / chi tiêu thật của một giao dịch (PHP)
 * Bỏ qua các giao dịch luân chuyển tiền nội bộ, nộp/rút tiết kiệm, điều chỉnh số dư
 */
function getRealTxAmounts($tx) {
    if (!$tx) return ['realIncome' => 0.0, 'realExpense' => 0.0, 'isInternal' => false];

    if (!empty($tx['is_internal']) || !empty($tx['is_transfer']) || !empty($tx['is_system'])) {
        return ['realIncome' => 0.0, 'realExpense' => 0.0, 'isInternal' => true];
    }

    $cat = isset($tx['category']) ? $tx['category'] : '';
    if ($cat === 'cat_1783500589227' || $cat === 'transfer' || $cat === 'internal') {
        return ['realIncome' => 0.0, 'realExpense' => 0.0, 'isInternal' => true];
    }

    $title = isset($tx['title']) ? mb_strtolower($tx['title'], 'UTF-8') : '';
    $notes = isset($tx['notes']) ? mb_strtolower($tx['notes'], 'UTF-8') : '';

    // Xử lý giao dịch tất toán sổ tiết kiệm cũ
    if (mb_strpos($title, 'tất toán sổ tiết kiệm', 0, 'UTF-8') !== false) {
        $interest = 0.0;
        if (preg_match('/lãi:\s*([\d\.,]+)/i', $notes, $matches)) {
            $raw = str_replace(['.', ','], '', $matches[1]);
            $interest = floatval($raw);
        }
        return ['realIncome' => $interest, 'realExpense' => 0.0, 'isInternal' => true];
    }

    $internalTitleKeywords = [
        'chuyển tiền sang',
        'nhận tiền từ',
        'mở sổ tiết kiệm',
        'nộp thêm tiền vào sổ',
        'tiền cân bằng thu chi',
        'số tiền thực tế lúc khởi tạo',
        'rút gốc tất toán'
    ];
    foreach ($internalTitleKeywords as $kw) {
        if (mb_strpos($title, $kw, 0, 'UTF-8') !== false) {
            return ['realIncome' => 0.0, 'realExpense' => 0.0, 'isInternal' => true];
        }
    }

    $internalNoteKeywords = [
        'chuyển khoản nội bộ',
        'trích tiền gửi tiết kiệm',
        'gửi tích lũy thêm vào sổ',
        'số tiền được thêm vào để cân bằng'
    ];
    foreach ($internalNoteKeywords as $kw) {
        if (mb_strpos($notes, $kw, 0, 'UTF-8') !== false) {
            return ['realIncome' => 0.0, 'realExpense' => 0.0, 'isInternal' => true];
        }
    }

    $amt = floatval(isset($tx['amount']) ? $tx['amount'] : 0);
    if (isset($tx['type']) && $tx['type'] === 'income') {
        return ['realIncome' => $amt, 'realExpense' => 0.0, 'isInternal' => false];
    } else {
        return ['realIncome' => 0.0, 'realExpense' => $amt, 'isInternal' => false];
    }
}

