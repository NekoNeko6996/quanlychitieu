<div id="tab-analytics" class="tab-content-item d-none">
    <!-- Header Báo Cáo -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-gray-900 mb-1">Báo cáo & Phân tích</h4>
            <p class="text-muted mb-0 small">Phân tích chuyên sâu về thói quen tài chính của bạn.</p>
        </div>
    </div>

    <!-- Toggle chọn chế độ Báo cáo Tháng / Báo cáo Năm -->
    <div class="d-flex justify-content-center mb-4">
        <div class="btn-group p-1 bg-light rounded-pill border" role="group" aria-label="Analysis Period Selector" style="max-width: 360px; width: 100%;">
            <button type="button" class="btn btn-primary rounded-pill px-4 py-1.5 fw-semibold btn-period-toggle active" id="btnPeriodMonth" data-target="analytics-monthly-section">
                <i class="bi bi-calendar-month me-1"></i> Báo cáo Tháng
            </button>
            <button type="button" class="btn btn-light rounded-pill px-4 py-1.5 fw-semibold btn-period-toggle text-muted" id="btnPeriodYear" data-target="analytics-yearly-section">
                <i class="bi bi-calendar-range me-1"></i> Báo cáo Năm
            </button>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- PHÂN TÍCH THEO THÁNG (MẶC ĐỊNH)            -->
    <!-- ========================================== -->
    <div id="analytics-monthly-section">
        <!-- Hàng các thẻ chỉ số phân tích tháng -->
        <div class="row g-4 mb-4">
            <!-- Chi tiêu trung bình ngày -->
            <div class="col-md-4">
                <div class="card border-0 rounded-4 shadow-sm p-3 bg-white">
                    <span class="text-muted small fw-semibold d-block mb-1">Trung bình chi tiêu / ngày</span>
                    <h4 class="fw-bold text-gray-900 mb-1" id="analysis-avg-spending">0 ₫</h4>
                    <p class="text-muted mb-0 small" id="analysis-avg-spending-days">Chia cho 0 ngày đã chi tiêu</p>
                </div>
            </div>

            <!-- Ngày chi tiêu cao nhất -->
            <div class="col-md-4">
                <div class="card border-0 rounded-4 shadow-sm p-3 bg-white">
                    <span class="text-muted small fw-semibold d-block mb-1">Chi tiêu ngày cao nhất</span>
                    <h4 class="fw-bold text-danger mb-1" id="analysis-max-spending">0 ₫</h4>
                    <p class="text-muted mb-0 small" id="analysis-max-spending-date">Chưa có giao dịch</p>
                </div>
            </div>

            <!-- Tỷ lệ tích lũy/thu nhập -->
            <div class="col-md-4">
                <div class="card border-0 rounded-4 shadow-sm p-3 bg-white">
                    <span class="text-muted small fw-semibold d-block mb-1">Tỷ lệ tích lũy / thu nhập</span>
                    <h4 class="fw-bold text-success mb-1" id="analysis-savings-rate">0%</h4>
                    <p class="text-muted mb-0 small" id="analysis-savings-rate-status">Khuyến khích đạt trên 20%</p>
                </div>
            </div>
        </div>

        <!-- Hàng biểu đồ chính -->
        <div class="row g-4 mb-4">
            <!-- Biểu đồ xu hướng hàng ngày (Biểu đồ Đường) -->
            <div class="col-lg-8">
                <div class="card border-0 rounded-4 shadow-sm p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold text-gray-900 mb-0">Xu hướng thu chi trong tháng</h6>
                        <span class="text-muted small">Biểu đồ đường hàng ngày</span>
                    </div>
                    <div class="chart-container position-relative flex-grow-1" style="min-height: 300px;">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Biểu đồ cơ cấu chi tiêu (Biểu đồ Tròn) -->
            <div class="col-lg-4">
                <div class="card border-0 rounded-4 shadow-sm p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold text-gray-900 mb-0">Cơ cấu chi tiêu</h6>
                        <span class="text-muted small">Theo danh mục</span>
                    </div>
                    <div class="d-flex flex-column align-items-center justify-content-center h-100 position-relative">
                        <div class="chart-container position-relative mb-3" style="max-height: 250px; width: 100%; max-width: 250px;">
                            <canvas id="categoryChart"></canvas>
                        </div>
                        <div id="categoryLegend" class="w-100 d-flex flex-wrap justify-content-center gap-2 small">
                            <!-- Chú thích chi tiết danh mục -->
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Thống kê chi tiết danh mục theo bảng số liệu -->
        <div class="card border-0 rounded-4 shadow-sm p-4">
            <h6 class="fw-bold text-gray-900 mb-3">Bảng phân tích danh mục chi tiêu</h6>
            <div class="table-responsive">
                <table class="table align-middle table-hover text-nowrap">
                    <thead class="table-light border-0">
                        <tr>
                            <th scope="col" class="rounded-start-3">Danh mục</th>
                            <th scope="col">Số giao dịch</th>
                            <th scope="col" class="text-end">Tổng tiền chi</th>
                            <th scope="col" class="text-end">Tỷ trọng (%)</th>
                            <th scope="col" class="text-center rounded-end-3" style="width: 150px;">Trực quan</th>
                        </tr>
                    </thead>
                    <tbody id="categoryTableBody">
                        <!-- JS render danh sách phân tích danh mục ở đây -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- PHÂN TÍCH THEO NĂM                         -->
    <!-- ========================================== -->
    <div id="analytics-yearly-section" class="d-none">
        <!-- Hàng thẻ thống kê năm -->
        <div class="row g-4 mb-4">
            <!-- Tổng thu năm -->
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 rounded-4 shadow-sm p-3 bg-income-light">
                    <span class="text-muted small fw-semibold d-block mb-1">Tổng thu nhập cả năm</span>
                    <h4 class="fw-bold text-success mb-1" id="yearly-total-income">0 ₫</h4>
                    <p class="text-muted mb-0 small" id="yearly-income-sub">Năm 2026</p>
                </div>
            </div>

            <!-- Tổng chi năm -->
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 rounded-4 shadow-sm p-3 bg-expense-light">
                    <span class="text-muted small fw-semibold d-block mb-1">Tổng chi tiêu cả năm</span>
                    <h4 class="fw-bold text-danger mb-1" id="yearly-total-expense">0 ₫</h4>
                    <p class="text-muted mb-0 small" id="yearly-expense-sub">Năm 2026</p>
                </div>
            </div>

            <!-- Chi trung bình tháng -->
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 rounded-4 shadow-sm p-3 bg-budget-light">
                    <span class="text-muted small fw-semibold d-block mb-1">Chi trung bình / tháng</span>
                    <h4 class="fw-bold text-primary mb-1" id="yearly-avg-spending">0 ₫</h4>
                    <p class="text-muted mb-0 small">Cho các tháng có chi tiêu</p>
                </div>
            </div>

            <!-- Tích lũy năm -->
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 rounded-4 shadow-sm p-3 bg-balance-light" id="yearly-balance-card-bg">
                    <span class="text-muted small fw-semibold d-block mb-1">Tích lũy ròng cả năm</span>
                    <h3 class="fw-bold mb-1" id="yearly-net-balance">0 ₫</h3>
                    <p class="text-muted mb-0 small" id="yearly-savings-rate">Tỷ lệ tích lũy: 0%</p>
                </div>
            </div>
        </div>

        <!-- Biểu đồ đường so sánh các tháng -->
        <div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold text-gray-900 mb-0">Xu hướng Thu nhập vs Chi tiêu các tháng</h6>
                <span class="text-muted small">Biểu đồ đường xu hướng</span>
            </div>
            <div class="chart-container position-relative" style="min-height: 350px;">
                <canvas id="yearlyChart"></canvas>
            </div>
        </div>

        <!-- Bảng chi tiết 12 tháng -->
        <div class="card border-0 rounded-4 shadow-sm p-4">
            <h6 class="fw-bold text-gray-900 mb-3">Bảng số liệu tổng hợp 12 tháng</h6>
            <div class="table-responsive">
                <table class="table align-middle table-hover text-nowrap">
                    <thead class="table-light border-0">
                        <tr>
                            <th scope="col" class="rounded-start-3">Tháng</th>
                            <th scope="col" class="text-end">Thu nhập (+)</th>
                            <th scope="col" class="text-end">Chi tiêu (-)</th>
                            <th scope="col" class="text-end">Hạn mức ngân sách</th>
                            <th scope="col" class="text-end">Tích lũy ròng</th>
                            <th scope="col" class="text-center rounded-end-3" style="width: 150px;">Tỷ lệ Chi/Thu</th>
                        </tr>
                    </thead>
                    <tbody id="yearlyTableBody">
                        <!-- JS render số liệu các tháng ở đây -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
