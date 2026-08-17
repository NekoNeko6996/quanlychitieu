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
            'cash_balance' => 0.0,
            'accounts' => [],
            'savings' => [],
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
                'cash_balance' => 0.0,
                'accounts' => [],
                'savings' => [],
                'categories' => []
            ];
        }
        $content = @file_get_contents($this->settingsFile);
        $settings = json_decode($content, true) ?: [];

        // Khởi tạo mật khẩu mặc định nếu settings cũ chưa có
        if (!isset($settings['password_hash'])) {
            $settings['password_hash'] = password_hash('123456', PASSWORD_DEFAULT);
        }
        // Khởi tạo các trường tài sản nếu chưa có
        if (!isset($settings['cash_balance'])) {
            $settings['cash_balance'] = 0.0;
        }
        if (!isset($settings['accounts'])) {
            $settings['accounts'] = [];
        }
        if (!isset($settings['savings'])) {
            $settings['savings'] = [];
        }
        
        $this->saveSettings($settings);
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
     * Cập nhật số dư nguồn tiền (Tiền mặt hoặc tài khoản ngân hàng)
     */
    private function updateSourceBalance(&$settings, $source, $amount) {
        if ($source === 'cash') {
            $settings['cash_balance'] = floatval($settings['cash_balance']) + floatval($amount);
        } else {
            foreach ($settings['accounts'] as &$acc) {
                if ($acc['id'] === $source) {
                    $acc['balance'] = floatval($acc['balance']) + floatval($amount);
                    break;
                }
            }
        }
    }

    /**
     * Thêm giao dịch mới vào tháng tương ứng và cập nhật số dư
     */
    public function addTransaction($month, $tx) {
        $data = $this->getMonthData($month);
        
        // Tạo ID duy nhất cho giao dịch
        $tx['id'] = uniqid('tx_');
        $tx['created_at'] = date('c'); // Định dạng ISO 8601
        $tx['amount'] = floatval($tx['amount']);
        
        $data['transactions'][] = $tx;
        
        // Sắp xếp các giao dịch theo ngày giảm dần (ngày mới nhất lên đầu)
        usort($data['transactions'], function($a, $b) {
            return strcmp($b['date'], $a['date']);
        });

        // Cập nhật số dư nguồn tiền
        if (isset($tx['payment_source'])) {
            $settings = $this->getSettings();
            $sign = ($tx['type'] === 'expense') ? -1 : 1;
            $delta = $tx['amount'] * $sign;
            $this->updateSourceBalance($settings, $tx['payment_source'], $delta);
            $this->saveSettings($settings);
        }

        $this->saveMonthData($month, $data);
        return $tx;
    }

    /**
     * Cập nhật một giao dịch đã tồn tại và đồng bộ chênh lệch số dư nguồn tiền
     */
    public function updateTransaction($month, $txId, $updatedTx) {
        $data = $this->getMonthData($month);
        $found = false;

        foreach ($data['transactions'] as &$tx) {
            if ($tx['id'] === $txId) {
                $settings = $this->getSettings();
                
                // 1. Khôi phục số dư cũ
                if (isset($tx['payment_source'])) {
                    $oldSign = ($tx['type'] === 'expense') ? 1 : -1;
                    $oldDelta = $tx['amount'] * $oldSign;
                    $this->updateSourceBalance($settings, $tx['payment_source'], $oldDelta);
                }

                // Giữ nguyên ID và ngày tạo gốc
                $updatedTx['id'] = $txId;
                $updatedTx['created_at'] = isset($tx['created_at']) ? $tx['created_at'] : date('c');
                $updatedTx['amount'] = floatval($updatedTx['amount']);
                
                // 2. Áp dụng số dư mới
                if (isset($updatedTx['payment_source'])) {
                    $newSign = ($updatedTx['type'] === 'expense') ? -1 : 1;
                    $newDelta = $updatedTx['amount'] * $newSign;
                    $this->updateSourceBalance($settings, $updatedTx['payment_source'], $newDelta);
                }

                $tx = $updatedTx;
                $found = true;
                $this->saveSettings($settings);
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
     * Xóa một giao dịch theo ID và hoàn trả số dư nguồn tiền
     */
    public function deleteTransaction($month, $txId) {
        $data = $this->getMonthData($month);
        $initialCount = count($data['transactions']);
        
        $targetTx = null;
        foreach ($data['transactions'] as $tx) {
            if ($tx['id'] === $txId) {
                $targetTx = $tx;
                break;
            }
        }

        $data['transactions'] = array_filter($data['transactions'], function($tx) use ($txId) {
            return $tx['id'] !== $txId;
        });

        // Đưa mảng về dạng index tuần tự từ 0
        $data['transactions'] = array_values($data['transactions']);

        if (count($data['transactions']) < $initialCount) {
            if ($targetTx && isset($targetTx['payment_source'])) {
                $settings = $this->getSettings();
                $sign = ($targetTx['type'] === 'expense') ? 1 : -1;
                $delta = $targetTx['amount'] * $sign;
                $this->updateSourceBalance($settings, $targetTx['payment_source'], $delta);
                $this->saveSettings($settings);
            }
            $this->saveMonthData($month, $data);
            return true;
        }

        return false;
    }

    /**
     * Thêm giao dịch không cập nhật số dư (dành cho đối chiếu dòng tiền nội bộ)
     */
    private function addTransactionOnly($month, $tx) {
        $data = $this->getMonthData($month);
        $tx['id'] = uniqid('tx_');
        $tx['created_at'] = date('c');
        $tx['amount'] = floatval($tx['amount']);
        $data['transactions'][] = $tx;
        
        usort($data['transactions'], function($a, $b) {
            return strcmp($b['date'], $a['date']);
        });
        
        $this->saveMonthData($month, $data);
        return $tx;
    }

    /**
     * Điều chỉnh số dư tiền mặt hiện tại
     */
    public function adjustCashBalance($amount) {
        $settings = $this->getSettings();
        $settings['cash_balance'] = floatval($amount);
        return $this->saveSettings($settings);
    }

    /**
     * Thêm tài khoản ngân hàng mới
     */
    public function addBankAccount($name, $accNum, $initialBalance) {
        $settings = $this->getSettings();
        $acc = [
            'id' => uniqid('acc_'),
            'name' => $name,
            'account_number' => $accNum,
            'balance' => floatval($initialBalance)
        ];
        $settings['accounts'][] = $acc;
        if ($this->saveSettings($settings)) {
            return $acc;
        }
        return false;
    }

    /**
     * Xóa tài khoản ngân hàng theo ID
     */
    public function deleteBankAccount($accId) {
        $settings = $this->getSettings();
        $settings['accounts'] = array_filter($settings['accounts'], function($acc) use ($accId) {
            return $acc['id'] !== $accId;
        });
        $settings['accounts'] = array_values($settings['accounts']);
        return $this->saveSettings($settings);
    }

    /**
     * Chuyển tiền qua lại giữa các nguồn (Rút tiền mặt, Nộp tiền mặt, Chuyển khoản nội bộ)
     */
    public function transferFunds($sourceType, $sourceId, $targetType, $targetId, $amount, $date, $notes = '') {
        $settings = $this->getSettings();
        $amount = floatval($amount);
        if ($amount <= 0) return false;

        // 1. Trừ tiền ở nguồn gửi
        if ($sourceType === 'cash') {
            if (floatval($settings['cash_balance']) < $amount) return false; // Không đủ tiền mặt
            $settings['cash_balance'] = floatval($settings['cash_balance']) - $amount;
            $sourceName = "Tiền mặt";
            $sourcePaySource = "cash";
        } else {
            $found = false;
            foreach ($settings['accounts'] as &$acc) {
                if ($acc['id'] === $sourceId) {
                    if (floatval($acc['balance']) < $amount) return false; // Không đủ số dư
                    $acc['balance'] = floatval($acc['balance']) - $amount;
                    $sourceName = $acc['name'];
                    $sourcePaySource = $acc['id'];
                    $found = true;
                    break;
                }
            }
            if (!$found) return false;
        }

        // 2. Cộng tiền ở nguồn nhận
        if ($targetType === 'cash') {
            $settings['cash_balance'] = floatval($settings['cash_balance']) + $amount;
            $targetName = "Tiền mặt";
            $targetPaySource = "cash";
        } else {
            $found = false;
            foreach ($settings['accounts'] as &$acc) {
                if ($acc['id'] === $targetId) {
                    $acc['balance'] = floatval($acc['balance']) + $amount;
                    $targetName = $acc['name'];
                    $targetPaySource = $acc['id'];
                    $found = true;
                    break;
                }
            }
            if (!$found) return false;
        }

        // Lưu số dư trước
        $this->saveSettings($settings);

        // 3. Tạo 2 giao dịch trong lịch sử để đối chiếu dòng tiền
        $month = substr($date, 0, 7);
        
        // Giao dịch chuyển đi (Expense)
        $txOut = [
            'type' => 'expense',
            'title' => 'Chuyển tiền sang ' . $targetName,
            'amount' => $amount,
            'category' => 'other',
            'date' => $date,
            'notes' => $notes ?: 'Chuyển khoản nội bộ',
            'payment_source' => $sourcePaySource,
            'is_internal' => true
        ];
        $this->addTransactionOnly($month, $txOut);

        // Giao dịch nhận về (Income)
        $txIn = [
            'type' => 'income',
            'title' => 'Nhận tiền từ ' . $sourceName,
            'amount' => $amount,
            'category' => 'bonus', // danh mục thu nhập phụ
            'date' => $date,
            'notes' => $notes ?: 'Chuyển khoản nội bộ',
            'payment_source' => $targetPaySource,
            'is_internal' => true
        ];
        $this->addTransactionOnly($month, $txIn);

        return true;
    }

    /**
     * Mở sổ tiết kiệm mới từ tài khoản nguồn ngân hàng
     */
    public function openSavingsBook($name, $bankName, $termMonths, $rate, $startDate, $amount, $sourceAccountId) {
        $settings = $this->getSettings();
        $amount = floatval($amount);
        if ($amount <= 0) return false;

        // Trừ tiền từ tài khoản nguồn
        $found = false;
        foreach ($settings['accounts'] as &$acc) {
            if ($acc['id'] === $sourceAccountId) {
                if (floatval($acc['balance']) < $amount) return false;
                $acc['balance'] = floatval($acc['balance']) - $amount;
                $found = true;
                break;
            }
        }
        if (!$found) return false;

        // Tính ngày đáo hạn
        try {
            $startDateObj = new DateTime($startDate);
            $maturityDateObj = clone $startDateObj;
            $maturityDateObj->modify("+$termMonths month");
            $maturityDate = $maturityDateObj->format('Y-m-d');
        } catch (Exception $e) {
            return false;
        }

        $sav = [
            'id' => uniqid('sav_'),
            'name' => $name,
            'bank_name' => $bankName,
            'term_months' => intval($termMonths),
            'interest_rate' => floatval($rate),
            'start_date' => $startDate,
            'maturity_date' => $maturityDate,
            'deposits' => [
                [
                    'amount' => $amount,
                    'date' => $startDate
                ]
            ],
            'status' => 'active'
        ];

        $settings['savings'][] = $sav;
        $this->saveSettings($settings);

        // Log giao dịch chi tiêu trích tiền gửi
        $month = substr($startDate, 0, 7);
        $tx = [
            'type' => 'expense',
            'title' => 'Mở sổ tiết kiệm: ' . $name,
            'amount' => $amount,
            'category' => 'other',
            'date' => $startDate,
            'notes' => 'Trích tiền gửi tiết kiệm',
            'payment_source' => $sourceAccountId,
            'is_internal' => true
        ];
        $this->addTransactionOnly($month, $tx);

        return $sav;
    }

    /**
     * Nộp gửi thêm tiền tích lũy vào sổ tiết kiệm (MB Bank style)
     */
    public function depositToSavings($savId, $amount, $date, $sourceAccountId) {
        $settings = $this->getSettings();
        $amount = floatval($amount);
        if ($amount <= 0) return ['status' => 'error', 'message' => 'Số tiền gửi thêm không hợp lệ.'];

        // Trừ tiền từ tài khoản nguồn
        $foundAcc = false;
        foreach ($settings['accounts'] as &$acc) {
            if ($acc['id'] === $sourceAccountId) {
                if (floatval($acc['balance']) < $amount) {
                    return ['status' => 'error', 'message' => 'Tài khoản nguồn không đủ số dư.'];
                }
                $acc['balance'] = floatval($acc['balance']) - $amount;
                $foundAcc = true;
                break;
            }
        }
        if (!$foundAcc) return ['status' => 'error', 'message' => 'Không tìm thấy tài khoản ngân hàng nguồn.'];

        // Tìm sổ tiết kiệm và kiểm tra điều kiện thời gian đáo hạn (>= 30 ngày)
        $foundSav = false;
        $savName = '';
        foreach ($settings['savings'] as &$sav) {
            if ($sav['id'] === $savId && $sav['status'] === 'active') {
                try {
                    $dateObj = new DateTime($date);
                    $maturityObj = new DateTime($sav['maturity_date']);
                } catch (Exception $e) {
                    return ['status' => 'error', 'message' => 'Ngày tháng không hợp lệ.'];
                }

                if ($dateObj >= $maturityObj) {
                    return ['status' => 'error', 'message' => 'Sổ tiết kiệm đã đến hoặc quá ngày đáo hạn.'];
                }

                $interval = $dateObj->diff($maturityObj);
                $remainingDays = $interval->days;

                if ($remainingDays < 30) {
                    return ['status' => 'error', 'message' => 'MB Bank quy định chỉ cho phép gửi thêm tiền tích lũy trước hạn đáo hạn ít nhất 30 ngày (còn lại: ' . $remainingDays . ' ngày).'];
                }

                $sav['deposits'][] = [
                    'amount' => $amount,
                    'date' => $date
                ];
                $foundSav = true;
                $savName = $sav['name'];
                break;
            }
        }

        if (!$foundSav) return ['status' => 'error', 'message' => 'Không tìm thấy sổ tiết kiệm đang hoạt động.'];

        $this->saveSettings($settings);

        // Log giao dịch chi gửi tiền thêm
        $month = substr($date, 0, 7);
        $tx = [
            'type' => 'expense',
            'title' => 'Nộp thêm tiền vào sổ: ' . $savName,
            'amount' => $amount,
            'category' => 'other',
            'date' => $date,
            'notes' => 'Gửi tích lũy thêm vào sổ',
            'payment_source' => $sourceAccountId,
            'is_internal' => true
        ];
        $this->addTransactionOnly($month, $tx);

        return ['status' => 'success', 'message' => 'Nộp thêm tiền tích lũy thành công!'];
    }

    /**
     * Tất toán sổ tiết kiệm (Tính lãi suất kỳ hạn / trước hạn và chuyển tiền về tài khoản ngân hàng)
     */
    public function settleSavingsBook($savId, $targetAccountId, $date) {
        $settings = $this->getSettings();
        
        // Tìm sổ tiết kiệm
        $savKey = -1;
        for ($i = 0; $i < count($settings['savings']); $i++) {
            if ($settings['savings'][$i]['id'] === $savId && $settings['savings'][$i]['status'] === 'active') {
                $savKey = $i;
                break;
            }
        }
        if ($savKey === -1) return ['status' => 'error', 'message' => 'Không tìm thấy sổ tiết kiệm hoạt động.'];
        
        $sav = &$settings['savings'][$savKey];
        
        try {
            $settleDateObj = new DateTime($date);
            $maturityDateObj = new DateTime($sav['maturity_date']);
        } catch (Exception $e) {
            return ['status' => 'error', 'message' => 'Ngày tháng tất toán không hợp lệ.'];
        }
        
        $isPremature = ($settleDateObj < $maturityDateObj);
        $nonTermRate = 0.2; // 0.2% / năm lãi không kỳ hạn
        $rateUsed = $isPremature ? $nonTermRate : $sav['interest_rate'];
        
        $totalPrincipal = 0.0;
        $totalInterest = 0.0;
        
        foreach ($sav['deposits'] as $dep) {
            try {
                $depDateObj = new DateTime($dep['date']);
            } catch (Exception $e) {
                continue;
            }

            if ($settleDateObj <= $depDateObj) {
                $days = 0;
            } else {
                $days = $depDateObj->diff($settleDateObj)->days;
            }
            
            $interest = $dep['amount'] * ($rateUsed / 100) * ($days / 365);
            $totalPrincipal += $dep['amount'];
            $totalInterest += $interest;
        }
        
        $totalInterest = round($totalInterest);
        $totalPayout = $totalPrincipal + $totalInterest;
        
        // Cộng tiền vào tài khoản ngân hàng thụ hưởng
        $foundAcc = false;
        foreach ($settings['accounts'] as &$acc) {
            if ($acc['id'] === $targetAccountId) {
                $acc['balance'] = floatval($acc['balance']) + $totalPayout;
                $foundAcc = true;
                break;
            }
        }
        if (!$foundAcc) return ['status' => 'error', 'message' => 'Không tìm thấy tài khoản ngân hàng thụ hưởng chỉ định.'];
        
        // Cập nhật thông tin sổ tiết kiệm
        $sav['status'] = 'settled';
        $sav['settled_date'] = $date;
        $sav['settled_principal'] = $totalPrincipal;
        $sav['settled_interest'] = $totalInterest;
        $sav['settled_payout'] = $totalPayout;
        
        $this->saveSettings($settings);
        
        // Log 1: Giao dịch rút gốc tiết kiệm về tài khoản (Internal transfer)
        if ($totalPrincipal > 0) {
            $txPrincipal = [
                'type' => 'income',
                'title' => 'Rút gốc tất toán: ' . $sav['name'],
                'amount' => $totalPrincipal,
                'category' => 'other',
                'date' => $date,
                'notes' => 'Rút gốc tiền gửi tiết kiệm về tài khoản',
                'payment_source' => $targetAccountId,
                'is_internal' => true
            ];
            $this->addTransactionOnly($month, $txPrincipal);
        }

        // Log 2: Giao dịch tiền lãi nhận được (Real Income)
        if ($totalInterest > 0) {
            $txInterest = [
                'type' => 'income',
                'title' => 'Lãi tất toán tiết kiệm: ' . $sav['name'],
                'amount' => $totalInterest,
                'category' => 'bonus',
                'date' => $date,
                'notes' => $note,
                'payment_source' => $targetAccountId,
                'is_internal' => false
            ];
            $this->addTransactionOnly($month, $txInterest);
        }
        
        return [
            'status' => 'success',
            'message' => 'Tất toán sổ tiết kiệm thành công!',
            'data' => [
                'principal' => $totalPrincipal,
                'interest' => $totalInterest,
                'payout' => $totalPayout,
                'is_premature' => $isPremature
            ]
         ];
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
     * Lọc và tổng hợp dữ liệu của toàn bộ 12 tháng trong một năm (Chỉ tính Thu/Chi thật)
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
                    $real = getRealTxAmounts($tx);
                    $monthIncome += $real['realIncome'];
                    $monthExpense += $real['realExpense'];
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
