<?php
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/Storage.php';

// Kiểm tra quyền đăng nhập
checkAuth();

// Khởi tạo Storage để tạo sẵn các tệp cài đặt mặc định nếu chưa có
$storage = new Storage();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="FinanceFlow - Ứng dụng quản lý chi tiêu cá nhân tối giản, trực quan và hiệu quả">
    <title>FinanceFlow - Quản lý chi tiêu cá nhân</title>

    <!-- Thư viện CSS Bootstrap 5 chính thức -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">
    
    <!-- Style tùy chỉnh tối giản -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <!-- Header Mobile (Chỉ xuất hiện trên màn hình nhỏ) -->
    <header class="mobile-header">
        <button id="btnMenuMobile" class="btn btn-light rounded-3 p-2 border-0" aria-label="Open navigation menu">
            <i class="bi bi-list fs-4"></i>
        </button>
        <div class="d-flex align-items-center gap-2">
            <div class="brand-logo" style="width: 28px; height: 28px; font-size: 14px; border-radius: 6px;">
                <i class="bi bi-wallet2"></i>
            </div>
            <span class="fw-bold text-gray-900" style="font-size: 16px; letter-spacing: -0.5px;">FinanceFlow</span>
        </div>
        <div style="width: 36px;"></div> <!-- Đệm căn giữa -->
    </header>

    <!-- Backdrop nền mờ khi mở Sidebar trên Mobile -->
    <div class="sidebar-backdrop"></div>

    <div class="app-wrapper">
        <!-- Sidebar điều hướng chính -->
        <aside class="app-sidebar">
            <div class="sidebar-brand">
                <div class="brand-logo">
                    <i class="bi bi-wallet2"></i>
                </div>
                <span class="brand-name">FinanceFlow</span>
            </div>

            <!-- Menu liên kết các Tab -->
            <ul class="sidebar-menu">
                <li>
                    <a href="#" class="menu-item-link active" data-target="tab-dashboard">
                        <i class="bi bi-grid-1x2-fill"></i>
                        <span>Tổng quan</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="menu-item-link" data-target="tab-transactions">
                        <i class="bi bi-arrow-left-right"></i>
                        <span>Giao dịch</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="menu-item-link" data-target="tab-analytics">
                        <i class="bi bi-pie-chart-fill"></i>
                        <span>Báo cáo biểu đồ</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="menu-item-link" data-target="tab-settings">
                        <i class="bi bi-sliders2"></i>
                        <span>Cài đặt cấu hình</span>
                    </a>
                </li>
            </ul>

            <!-- Phần chân của Sidebar (Chuyển chế độ giao diện & Đăng xuất) -->
            <div class="sidebar-footer">
                <button id="themeToggleBtn" class="theme-switch-btn w-100 mb-2" aria-label="Toggle light or dark theme">
                    <i class="bi bi-moon-stars-fill"></i>
                    <span>Chế độ tối</span>
                </button>
                <a href="logout.php" class="btn btn-outline-danger w-100 rounded-3 py-2 fw-semibold" style="font-size: 13.5px;">
                    <i class="bi bi-box-arrow-right me-1"></i> Đăng xuất
                </a>
            </div>
        </aside>

        <!-- Phân vùng nội dung giao diện chính -->
        <main class="app-main">
            <!-- Thanh Timeline tháng toàn cục nằm ngang -->
            <div class="month-timeline-wrapper mb-4" id="globalMonthTimeline">
                <div class="card border-0 rounded-4 shadow-sm p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <button id="btnPrevMonth" class="btn btn-light rounded-circle p-0 border-0 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;" title="Tháng trước">
                            <i class="bi bi-chevron-left fs-5"></i>
                        </button>
                        <div class="month-nodes-container d-flex align-items-center justify-content-center gap-2 overflow-x-auto py-1 px-3 flex-grow-1" id="monthNodesContainer" style="scrollbar-width: none; -ms-overflow-style: none;">
                            <!-- Node các tháng sẽ được render động bằng JS -->
                        </div>
                        <button id="btnNextMonth" class="btn btn-light rounded-circle p-0 border-0 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;" title="Tháng sau">
                            <i class="bi bi-chevron-right fs-5"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Nhúng các View Component động bằng PHP -->
            <?php include_once __DIR__ . '/components/dashboard.php'; ?>
            <?php include_once __DIR__ . '/components/transactions.php'; ?>
            <?php include_once __DIR__ . '/components/analytics.php'; ?>
            <?php include_once __DIR__ . '/components/settings.php'; ?>
        </main>
    </div>

    <!-- Nhúng các thành phần Overlay dùng chung -->
    <?php include_once __DIR__ . '/components/modal_transaction.php'; ?>
    <?php include_once __DIR__ . '/components/modal_category.php'; ?>
    <?php include_once __DIR__ . '/components/toast.php'; ?>

    <!-- Thư viện Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Thư viện JS Bootstrap 5 -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Kịch bản điều khiển giao diện chính -->
    <script src="js/app.js"></script>
</body>
</html>
