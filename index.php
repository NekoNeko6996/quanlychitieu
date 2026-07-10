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
                    <a href="#" class="menu-item-link" data-target="tab-assets">
                        <i class="bi bi-cash-stack"></i>
                        <span>Tài sản & Tiết kiệm</span>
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
            <?php include_once __DIR__ . '/components/assets.php'; ?>
            <?php include_once __DIR__ . '/components/transactions.php'; ?>
            <?php include_once __DIR__ . '/components/analytics.php'; ?>
            <?php include_once __DIR__ . '/components/settings.php'; ?>
        </main>
    </div>

    <!-- Nhúng các thành phần Overlay dùng chung -->
    <?php include_once __DIR__ . '/components/modal_transaction.php'; ?>
    <?php include_once __DIR__ . '/components/modal_category.php'; ?>
    <?php include_once __DIR__ . '/components/toast.php'; ?>

    <!-- Modal Điều chỉnh số dư tiền mặt -->
    <div class="modal fade" id="adjustCashModal" tabindex="-1" aria-labelledby="adjustCashModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="adjustCashModalLabel">Điều chỉnh số dư Tiền mặt</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="adjustCashForm">
                        <div class="mb-3">
                            <label for="adjustCashAmount" class="form-label fw-semibold">Số tiền mặt thực tế hiện có</label>
                            <input type="number" class="form-control rounded-3 py-2 border-2 shadow-none text-end fw-bold" id="adjustCashAmount" required placeholder="0">
                        </div>
                        <button type="submit" class="btn btn-primary rounded-3 w-100 py-2 fw-semibold">Xác nhận điều chỉnh</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Thêm tài khoản ngân hàng -->
    <div class="modal fade" id="addAccountModal" tabindex="-1" aria-labelledby="addAccountModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="addAccountModalLabel">Thêm tài khoản Ngân hàng</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="addAccountForm">
                        <div class="mb-3">
                            <label for="accBankName" class="form-label fw-semibold">Tên ngân hàng / Tài khoản</label>
                            <input type="text" class="form-control rounded-3 py-2 border-2 shadow-none" id="accBankName" required placeholder="Ví dụ: MB Bank, Vietcombank...">
                        </div>
                        <div class="mb-3">
                            <label for="accNumber" class="form-label fw-semibold">Số tài khoản</label>
                            <input type="text" class="form-control rounded-3 py-2 border-2 shadow-none" id="accNumber" placeholder="Nhập số tài khoản (không bắt buộc)">
                        </div>
                        <div class="mb-3">
                            <label for="accInitialBalance" class="form-label fw-semibold">Số dư ban đầu</label>
                            <input type="number" class="form-control rounded-3 py-2 border-2 shadow-none text-end fw-bold" id="accInitialBalance" required placeholder="0">
                        </div>
                        <button type="submit" class="btn btn-info text-white rounded-3 w-100 py-2 fw-semibold">Thêm tài khoản</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Giao dịch chuyển tiền nội bộ -->
    <div class="modal fade" id="transferModal" tabindex="-1" aria-labelledby="transferModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="transferModalLabel">Giao dịch Chuyển tiền nội bộ</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="transferForm">
                        <div class="row g-2 mb-3">
                            <!-- Nguồn gửi -->
                            <div class="col-6">
                                <label for="transferSourceType" class="form-label fw-semibold">Nguồn chuyển đi</label>
                                <select class="form-select rounded-3 py-2 border-2 shadow-none" id="transferSourceType" required>
                                    <option value="cash">Tiền mặt</option>
                                    <option value="account">Tài khoản ngân hàng</option>
                                </select>
                            </div>
                            <!-- Tài khoản nguồn gửi cụ thể -->
                            <div class="col-6 d-none" id="transferSourceAccContainer">
                                <label for="transferSourceAccId" class="form-label fw-semibold">Tài khoản nguồn</label>
                                <select class="form-select rounded-3 py-2 border-2 shadow-none" id="transferSourceAccId">
                                    <!-- Render động bằng JS -->
                                </select>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <!-- Nguồn nhận -->
                            <div class="col-6">
                                <label for="transferTargetType" class="form-label fw-semibold">Nguồn nhận về</label>
                                <select class="form-select rounded-3 py-2 border-2 shadow-none" id="transferTargetType" required>
                                    <option value="account" selected>Tài khoản ngân hàng</option>
                                    <option value="cash">Tiền mặt</option>
                                </select>
                            </div>
                            <!-- Tài khoản nguồn nhận cụ thể -->
                            <div class="col-6" id="transferTargetAccContainer">
                                <label for="transferTargetAccId" class="form-label fw-semibold">Tài khoản nhận</label>
                                <select class="form-select rounded-3 py-2 border-2 shadow-none" id="transferTargetAccId">
                                    <!-- Render động bằng JS -->
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="transferAmount" class="form-label fw-semibold">Số tiền chuyển</label>
                            <input type="number" class="form-control rounded-3 py-2 border-2 shadow-none text-end fw-bold" id="transferAmount" required placeholder="0">
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="transferDate" class="form-label fw-semibold">Ngày chuyển</label>
                                <input type="date" class="form-control rounded-3 py-2 border-2 shadow-none" id="transferDate" required>
                            </div>
                            <div class="col-6">
                                <label for="transferNotes" class="form-label fw-semibold">Ghi chú</label>
                                <input type="text" class="form-control rounded-3 py-2 border-2 shadow-none" id="transferNotes" placeholder="Rút tiền, nộp tiền...">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary rounded-3 w-100 py-2 fw-semibold">Xác nhận chuyển tiền</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Mở sổ tiết kiệm -->
    <div class="modal fade" id="openSavingsModal" tabindex="-1" aria-labelledby="openSavingsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="openSavingsModalLabel">Mở sổ tiết kiệm tích lũy</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="openSavingsForm">
                        <div class="mb-3">
                            <label for="savBookName" class="form-label fw-semibold">Tên sổ tiết kiệm</label>
                            <input type="text" class="form-control rounded-3 py-2 border-2 shadow-none" id="savBookName" required placeholder="Ví dụ: Sổ tiết kiệm mua nhà, tích lũy 3 tháng...">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="savBankName" class="form-label fw-semibold">Ngân hàng phát hành</label>
                                <input type="text" class="form-control rounded-3 py-2 border-2 shadow-none" id="savBankName" required value="MB Bank" placeholder="MB Bank">
                            </div>
                            <div class="col-6">
                                <label for="savTermMonths" class="form-label fw-semibold">Kỳ hạn gửi (tháng)</label>
                                <select class="form-select rounded-3 py-2 border-2 shadow-none" id="savTermMonths" required>
                                    <option value="1">1 tháng</option>
                                    <option value="3" selected>3 tháng (Phổ biến)</option>
                                    <option value="6">6 tháng</option>
                                    <option value="12">12 tháng</option>
                                    <option value="24">24 tháng</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="savInterestRate" class="form-label fw-semibold">Lãi suất (% / năm)</label>
                                <input type="number" step="0.01" class="form-control rounded-3 py-2 border-2 shadow-none" id="savInterestRate" required value="3.2" placeholder="3.2">
                            </div>
                            <div class="col-6">
                                <label for="savStartDate" class="form-label fw-semibold">Ngày mở sổ</label>
                                <input type="date" class="form-control rounded-3 py-2 border-2 shadow-none" id="savStartDate" required>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="savAmount" class="form-label fw-semibold">Số tiền gửi ban đầu</label>
                                <input type="number" class="form-control rounded-3 py-2 border-2 shadow-none text-end fw-bold" id="savAmount" required placeholder="0">
                            </div>
                            <div class="col-6">
                                <label for="savSourceAccId" class="form-label fw-semibold">Trích từ tài khoản</label>
                                <select class="form-select rounded-3 py-2 border-2 shadow-none" id="savSourceAccId" required>
                                    <!-- Render động các tài khoản ngân hàng bằng JS -->
                                </select>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-warning text-dark rounded-3 w-100 py-2 fw-semibold">Xác nhận mở sổ</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Nộp thêm tiền vào sổ tiết kiệm (Gửi tích lũy) -->
    <div class="modal fade" id="depositSavingsModal" tabindex="-1" aria-labelledby="depositSavingsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="depositSavingsModalLabel">Nộp tiền gửi tích lũy</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="depositSavingsForm">
                        <input type="hidden" id="depositSavId">
                        <div class="mb-3">
                            <label class="form-label fw-semibold d-block">Tên sổ tiết kiệm</label>
                            <div class="p-2 bg-light rounded-3 fw-bold text-gray-800" id="depositSavNameText">Tên sổ...</div>
                        </div>
                        <div class="mb-3">
                            <label for="depositSavAmount" class="form-label fw-semibold">Số tiền nộp thêm</label>
                            <input type="number" class="form-control rounded-3 py-2 border-2 shadow-none text-end fw-bold" id="depositSavAmount" required placeholder="0">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="depositSavDate" class="form-label fw-semibold">Ngày nộp tiền</label>
                                <input type="date" class="form-control rounded-3 py-2 border-2 shadow-none" id="depositSavDate" required>
                            </div>
                            <div class="col-6">
                                <label for="depositSavSourceAccId" class="form-label fw-semibold">Trích từ tài khoản</label>
                                <select class="form-select rounded-3 py-2 border-2 shadow-none" id="depositSavSourceAccId" required>
                                    <!-- Render động bằng JS -->
                                </select>
                            </div>
                        </div>
                        
                        <div class="alert alert-info border-0 bg-info bg-opacity-10 text-info small py-2 px-3 rounded-3 mb-3 d-flex align-items-center gap-2">
                            <i class="bi bi-info-circle-fill"></i>
                            <span>MB Bank yêu cầu ngày gửi thêm phải cách ngày đáo hạn ít nhất 30 ngày.</span>
                        </div>

                        <button type="submit" class="btn btn-success rounded-3 w-100 py-2 fw-semibold">Xác nhận nộp thêm</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tất toán sổ tiết kiệm -->
    <div class="modal fade" id="settleSavingsModal" tabindex="-1" aria-labelledby="settleSavingsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-danger" id="settleSavingsModalLabel">Tất toán sổ tiết kiệm</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="settleSavingsForm">
                        <input type="hidden" id="settleSavId">
                        <div class="mb-3">
                            <label class="form-label fw-semibold d-block">Tên sổ tiết kiệm</label>
                            <div class="p-2 bg-light rounded-3 fw-bold text-gray-800" id="settleSavNameText">Tên sổ...</div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="settleSavDate" class="form-label fw-semibold">Ngày tất toán</label>
                                <input type="date" class="form-control rounded-3 py-2 border-2 shadow-none" id="settleSavDate" required>
                            </div>
                            <div class="col-6">
                                <label for="settleSavTargetAccId" class="form-label fw-semibold">Chuyển tiền về</label>
                                <select class="form-select rounded-3 py-2 border-2 shadow-none" id="settleSavTargetAccId" required>
                                    <!-- Render động bằng JS -->
                                </select>
                            </div>
                        </div>

                        <div class="alert alert-warning border-0 bg-warning bg-opacity-10 text-warning small py-2 px-3 rounded-3 mb-3 d-flex align-items-start gap-2">
                            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                            <div>
                                <strong>Lưu ý:</strong> 
                                <span>Nếu tất toán trước hạn, toàn bộ tiền trong sổ chỉ được tính theo lãi suất không kỳ hạn là 0.2%/năm.</span>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-danger rounded-3 w-100 py-2 fw-semibold">Xác nhận tất toán sổ</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Chi tiết Tài khoản & Lịch sử Giao dịch -->
    <div class="modal fade" id="accountDetailsModal" tabindex="-1" aria-labelledby="accountDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="accountDetailsModalLabel">Chi tiết tài khoản & Lịch sử</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" id="detailsAccId">
                    <div class="row g-4">
                        <!-- Cột Trái: Thông tin tài khoản & QR Code -->
                        <div class="col-md-5 border-end border-light">
                            <div class="mb-3">
                                <h6 class="fw-bold text-gray-900 mb-1" id="detailsAccName">Ngân hàng</h6>
                                <p class="text-secondary small font-monospace mb-2" id="detailsAccNumber">Số tài khoản: --</p>
                                <div class="p-3 bg-light rounded-3 text-center mb-3">
                                    <div class="text-secondary small mb-1">Số dư hiện tại</div>
                                    <div class="fs-4 fw-bold text-primary" id="detailsAccBalance">0 ₫</div>
                                </div>
                            </div>
                            
                            <!-- Phần QR Code -->
                            <div class="mb-3">
                                <label class="form-label fw-semibold d-block">Mã QR Thanh toán</label>
                                <div id="qrCodeContainer" class="text-center p-3 bg-light rounded-3 border border-dashed d-flex flex-column align-items-center justify-content-center" style="min-height: 200px;">
                                    <!-- Render động QR hoặc form tải lên bằng JS -->
                                </div>
                            </div>
                        </div>
                        
                        <!-- Cột Phải: Lịch sử Giao dịch -->
                        <div class="col-md-7">
                            <h6 class="fw-bold text-gray-900 mb-2 d-flex align-items-center gap-2">
                                <i class="bi bi-clock-history"></i> Lịch sử giao dịch tháng này
                            </h6>
                            <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
                                <table class="table table-hover table-borderless align-middle small mb-0">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th>Ngày</th>
                                            <th>Nội dung</th>
                                            <th class="text-end">Số tiền</th>
                                        </tr>
                                    </thead>
                                    <tbody id="detailsAccTxList">
                                        <!-- Render động danh sách giao dịch bằng JS -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Thư viện Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Thư viện JS Bootstrap 5 -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Kịch bản điều khiển giao diện chính -->
    <script src="js/app.js"></script>
</body>
</html>
