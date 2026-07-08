<?php

class Storage {
    private $dataDir;
    private $settingsFile;

    public function __construct() {
        $this->dataDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data';
        $this->settingsFile = $this->dataDir . DIRECTORY_SEPARATOR . 'settings.json';

        // Tạo thư mục data nếu chưa tồn tại
        if (!file_exists($this->dataDir)) {
            mkdir($this->dataDir, 0755, true);
        }

        // Tạo file settings mặc định nếu chưa tồn tại
        if (!file_exists($this->settingsFile)) {
            $this->initDefaultSettings();
        }
    }

    private function initDefaultSettings() {
        $defaultSettings = [
            'currency' => 'VND',
            'default_budget' => 10000000, // 10,000,000 VND
            'password_hash' => password_hash('123456', PASSWORD_DEFAULT), // Mật khẩu mặc định là 123456
            'categories' => [
                ['id' => 'eating', 'name' => 'Ăn uống', 'icon' => 'bi-egg-fried', 'color' => '#ff6b6b', 'type' => 'expense'],
                ['id' => 'transport', 'name' => 'Di chuyển', 'icon' => 'bi-car-front', 'color' => '#4dadf7', 'type' => 'expense'],
                ['id' => 'rent', 'name' => 'Nhà cửa', 'icon' => 'bi-house-door', 'color' => '#51cf66', 'type' => 'expense'],
                ['id' => 'entertainment', 'name' => 'Giải trí', 'icon' => 'bi-controller', 'color' => '#cc5de8', 'type' => 'expense'],
                ['id' => 'shopping', 'name' => 'Mua sắm', 'icon' => 'bi-bag', 'color' => '#fcc419', 'type' => 'expense'],
                ['id' => 'education', 'name' => 'Học tập', 'icon' => 'bi-book', 'color' => '#339af0', 'type' => 'expense'],
                ['id' => 'health', 'name' => 'Sức khỏe', 'icon' => 'bi-heart-pulse', 'color' => '#20c997', 'type' => 'expense'],
                ['id' => 'salary', 'name' => 'Tiền lương', 'icon' => 'bi-cash-coin', 'color' => '#2b8a3e', 'type' => 'income'],
                ['id' => 'bonus', 'name' => 'Thưởng / Phụ thu', 'icon' => 'bi-gift', 'color' => '#f76707', 'type' => 'income'],
                ['id' => 'other', 'name' => 'Khác', 'icon' => 'bi-three-dots', 'color' => '#868e96', 'type' => 'expense']
            ]
        ];
        $this->saveSettings($defaultSettings);
    }

    /**
     * Đọc cài đặt chung
     */
    public function getSettings() {
        if (!file_exists($this->settingsFile)) {
            $this->initDefaultSettings();
        }
        if (!file_exists($this->settingsFile) || !is_readable($this->settingsFile)) {
            return [
                'currency' => 'VND',
                'default_budget' => 10000000,
                'password_hash' => password_hash('123456', PASSWORD_DEFAULT),
                'categories' => []
            ];
        }
        $content = @file_get_contents($this->settingsFile);
        $settings = json_decode($content, true) ?: [];

        // Khởi tạo mật khẩu mặc định nếu settings cũ chưa có
        if (!isset($settings['password_hash'])) {
            $settings['password_hash'] = password_hash('123456', PASSWORD_DEFAULT);
            $this->saveSettings($settings);
        }
        return $settings;
    }

    /**
     * Lưu cài đặt chung
     */
    public function saveSettings($settings) {
        $fp = @fopen($this->settingsFile, 'w');
        if ($fp) {
            if (flock($fp, LOCK_EX)) {
                fwrite($fp, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                flock($fp, LOCK_UN);
            }
            fclose($fp);
            return true;
        }
        return false;
    }

    /**
     * Cập nhật mật khẩu bảo mật mới
     */
    public function updatePassword($currentPassword, $newPassword) {
        $settings = $this->getSettings();
        $hash = isset($settings['password_hash']) ? $settings['password_hash'] : password_hash('123456', PASSWORD_DEFAULT);

        if (!password_verify($currentPassword, $hash)) {
            return false; // Mật khẩu cũ không chính xác
        }

        $settings['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        return $this->saveSettings($settings);
    }

    /**
     * Lấy đường dẫn file dữ liệu tháng
     */
    private function getMonthFilePath($month) {
        // Kiểm tra định dạng YYYY-MM
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
        }
        return $this->dataDir . DIRECTORY_SEPARATOR . $month . '.json';
    }

    /**
     * Lọc và lấy dữ liệu của một tháng
     */
    public function getMonthData($month) {
        $filePath = $this->getMonthFilePath($month);
        if (!file_exists($filePath)) {
            $settings = $this->getSettings();
            $defaultBudget = isset($settings['default_budget']) ? $settings['default_budget'] : 10000000;
            
            $newData = [
                'budget' => $defaultBudget,
                'transactions' => []
            ];
            $this->saveMonthData($month, $newData);
            return $newData;
        }

        if (!is_readable($filePath)) {
            $settings = $this->getSettings();
            $defaultBudget = isset($settings['default_budget']) ? $settings['default_budget'] : 10000000;
            return [
                'budget' => $defaultBudget,
                'transactions' => []
            ];
        }

        $content = @file_get_contents($filePath);
        $data = json_decode($content, true) ?: [];

        // Đảm bảo cấu trúc dữ liệu chuẩn
        if (!isset($data['budget'])) {
            $settings = $this->getSettings();
            $data['budget'] = isset($settings['default_budget']) ? $settings['default_budget'] : 10000000;
        }
        if (!isset($data['transactions'])) {
            $data['transactions'] = [];
        }

        return $data;
    }

    /**
     * Lưu dữ liệu tháng xuống file JSON
     */
    public function saveMonthData($month, $data) {
        $filePath = $this->getMonthFilePath($month);
        $fp = @fopen($filePath, 'w');
        if ($fp) {
            if (flock($fp, LOCK_EX)) {
                fwrite($fp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                flock($fp, LOCK_UN);
            }
            fclose($fp);
            return true;
        }
        return false;
    }

    /**
     * Thêm giao dịch mới vào tháng tương ứng
     */
    public function addTransaction($month, $tx) {
        $data = $this->getMonthData($month);
        
        // Tạo ID duy nhất cho giao dịch
        $tx['id'] = 'tx_' . round(microtime(true) * 1000);
        $tx['created_at'] = date('c'); // Định dạng ISO 8601
        
        // Chuyển đổi định dạng số tiền
        $tx['amount'] = floatval($tx['amount']);
        
        $data['transactions'][] = $tx;
        
        // Sắp xếp các giao dịch theo ngày giảm dần (ngày mới nhất lên đầu)
        usort($data['transactions'], function($a, $b) {
            return strcmp($b['date'], $a['date']);
        });

        $this->saveMonthData($month, $data);
        return $tx;
    }

    /**
     * Cập nhật một giao dịch đã tồn tại
     */
    public function updateTransaction($month, $txId, $updatedTx) {
        $data = $this->getMonthData($month);
        $found = false;

        foreach ($data['transactions'] as &$tx) {
            if ($tx['id'] === $txId) {
                // Giữ nguyên ID và ngày tạo gốc
                $updatedTx['id'] = $txId;
                $updatedTx['created_at'] = isset($tx['created_at']) ? $tx['created_at'] : date('c');
                $updatedTx['amount'] = floatval($updatedTx['amount']);
                
                $tx = $updatedTx;
                $found = true;
                break;
            }
        }

        if ($found) {
            // Sắp xếp lại giao dịch theo ngày giảm dần
            usort($data['transactions'], function($a, $b) {
                return strcmp($b['date'], $a['date']);
            });
            $this->saveMonthData($month, $data);
            return true;
        }

        return false;
    }

    /**
     * Xóa một giao dịch theo ID
     */
    public function deleteTransaction($month, $txId) {
        $data = $this->getMonthData($month);
        $initialCount = count($data['transactions']);

        $data['transactions'] = array_filter($data['transactions'], function($tx) use ($txId) {
            return $tx['id'] !== $txId;
        });

        // Đưa mảng về dạng index tuần tự từ 0
        $data['transactions'] = array_values($data['transactions']);

        if (count($data['transactions']) < $initialCount) {
            $this->saveMonthData($month, $data);
            return true;
        }

        return false;
    }

    /**
     * Cập nhật hạn mức ngân sách của một tháng cụ thể
     */
    public function updateBudget($month, $budgetAmount) {
        $data = $this->getMonthData($month);
        $data['budget'] = floatval($budgetAmount);
        return $this->saveMonthData($month, $data);
    }

    /**
     * Lọc và tổng hợp dữ liệu của toàn bộ 12 tháng trong một năm
     */
    public function getYearlyData($year) {
        if (!preg_match('/^\d{4}$/', $year)) {
            $year = date('Y');
        }

        $yearlyData = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthStr = $year . '-' . str_pad($m, 2, '0', STR_PAD_LEFT);
            $filePath = $this->dataDir . DIRECTORY_SEPARATOR . $monthStr . '.json';
            
            $monthBudget = 0;
            $monthIncome = 0;
            $monthExpense = 0;
            
            if (file_exists($filePath)) {
                $content = file_get_contents($filePath);
                $data = json_decode($content, true) ?: [];
                
                $monthBudget = isset($data['budget']) ? floatval($data['budget']) : 0;
                $transactions = isset($data['transactions']) ? $data['transactions'] : [];
                
                foreach ($transactions as $tx) {
                    $amt = floatval($tx['amount']);
                    if ($tx['type'] === 'income') {
                        $monthIncome += $amt;
                    } else {
                        $monthExpense += $amt;
                    }
                }
            }
            
            $yearlyData[$m] = [
                'month' => $monthStr,
                'budget' => $monthBudget,
                'income' => $monthIncome,
                'expense' => $monthExpense
            ];
        }
        
        return $yearlyData;
    }
}
