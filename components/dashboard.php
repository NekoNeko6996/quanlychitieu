<div id="tab-dashboard" class="tab-content-item">
    <!-- Header của Dashboard -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-gray-900 mb-1">Xin chào! 👋</h4>
            <p class="text-muted mb-0 small">Chào mừng bạn trở lại với bảng điều khiển tài chính cá nhân.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-primary rounded-3 px-3 py-1.5 fw-semibold btn-add-tx-modal">
                <i class="bi bi-plus-lg me-1"></i> Thêm giao dịch
            </button>
        </div>
    </div>

    <!-- Hàng các thẻ thống kê -->
    <div class="row g-4 mb-4">
        <!-- Thẻ Tổng Thu Nhập -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 rounded-4 shadow-sm p-3 card-stat bg-income-light">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fw-semibold small">Tổng thu nhập</span>
                    <div class="icon-stat bg-success text-white rounded-3">
                        <i class="bi bi-arrow-up-right"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-success mb-1" id="stat-total-income">0 ₫</h3>
                <span class="text-muted small" id="stat-count-income">0 khoản thu</span>
            </div>
        </div>

        <!-- Thẻ Tổng Chi Tiêu -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 rounded-4 shadow-sm p-3 card-stat bg-expense-light">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fw-semibold small">Tổng chi tiêu</span>
                    <div class="icon-stat bg-danger text-white rounded-3">
                        <i class="bi bi-arrow-down-left"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-danger mb-1" id="stat-total-expense">0 ₫</h3>
                <span class="text-muted small" id="stat-count-expense">0 khoản chi</span>
            </div>
        </div>

        <!-- Thẻ Hạn Mức Ngân Sách -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 rounded-4 shadow-sm p-3 card-stat bg-budget-light">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fw-semibold small">Ngân sách tháng</span>
                    <div class="icon-stat bg-primary text-white rounded-3">
                        <i class="bi bi-piggy-bank"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-primary mb-1" id="stat-total-budget">0 ₫</h3>
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted small" id="stat-budget-progress-text">Đã chi 0%</span>
                </div>
            </div>
        </div>

        <!-- Thẻ Tích Lũy / Số Dư -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 rounded-4 shadow-sm p-3 card-stat bg-balance-light">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fw-semibold small">Tích lũy ròng</span>
                    <div class="icon-stat bg-dark text-white rounded-3" id="stat-balance-icon-bg">
                        <i class="bi bi-wallet2" id="stat-balance-icon"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-1" id="stat-net-balance">0 ₫</h3>
                <span class="text-muted small" id="stat-balance-status">Ổn định</span>
            </div>
        </div>
    </div>

    <!-- Thanh Hạn Mức Ngân Sách Trực Quan -->
    <div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div>
                <h6 class="fw-bold text-gray-800 mb-0">Hạn mức ngân sách sử dụng</h6>
                <p class="text-muted mb-0 small">So sánh chi tiêu thực tế với ngân sách đã đặt.</p>
            </div>
            <div class="text-end">
                <span class="text-muted small">Còn lại:</span>
                <span class="fw-bold fs-5 text-gray-900 d-block" id="stat-remaining-budget">0 ₫</span>
            </div>
        </div>
        <div class="progress rounded-pill bg-light" style="height: 12px;">
            <div id="dashboard-budget-progress" class="progress-bar rounded-pill transition-all progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-2">
            <span class="text-muted small" id="stat-budget-spent-text">Đã dùng: 0 ₫</span>
            <span class="badge rounded-pill fw-semibold" id="stat-budget-badge">An toàn</span>
        </div>
    </div>

    <!-- Hai Cột Dashboard -->
    <div class="row g-4">
        <!-- Cột Bên Trái: Giao dịch gần đây -->
        <div class="col-lg-7">
            <div class="card border-0 rounded-4 shadow-sm p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-gray-900 mb-0">Giao dịch gần đây</h6>
                    <a href="#" class="text-primary text-decoration-none fw-semibold small btn-switch-tab" data-target="tab-transactions">Xem tất cả <i class="bi bi-chevron-right ms-1"></i></a>
                </div>
                <div class="recent-transactions-list" id="dashboardRecentList">
                    <!-- JS sẽ render các giao dịch ở đây -->
                    <div class="text-center py-5">
                        <div class="text-muted mb-3"><i class="bi bi-journal-x fs-1 opacity-50"></i></div>
                        <p class="text-muted mb-0">Chưa có giao dịch nào trong tháng này.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cột Bên Phải: Cơ cấu chi tiêu nhanh -->
        <div class="col-lg-5">
            <div class="card border-0 rounded-4 shadow-sm p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-gray-900 mb-0">Cơ cấu chi tiêu nhanh</h6>
                    <a href="#" class="text-primary text-decoration-none fw-semibold small btn-switch-tab" data-target="tab-analytics">Xem báo cáo <i class="bi bi-chevron-right ms-1"></i></a>
                </div>
                
                <!-- Khu vực vẽ biểu đồ tròn mini -->
                <div class="d-flex flex-column align-items-center justify-content-center flex-grow-1 position-relative py-3">
                    <div style="max-height: 220px; width: 100%; max-width: 220px;">
                        <canvas id="miniCategoryChart"></canvas>
                    </div>
                    <div class="text-center mt-3 w-100">
                        <div id="miniChartLegend" class="d-flex flex-wrap justify-content-center gap-2 small">
                            <!-- JS sẽ render chú thích màu ở đây -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
