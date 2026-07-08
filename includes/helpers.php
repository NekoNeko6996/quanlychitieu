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
