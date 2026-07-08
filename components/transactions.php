<div id="tab-transactions" class="tab-content-item d-none">
    <!-- Header Giao Dịch -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-gray-900 mb-1">Lịch sử giao dịch</h4>
            <p class="text-muted mb-0 small" id="transactionsHeaderSubtitle">Danh sách tất cả các khoản chi tiêu và thu nhập.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-primary rounded-3 px-3 py-2 fw-semibold btn-add-tx-modal">
                <i class="bi bi-plus-lg me-1"></i> Thêm giao dịch
            </button>
        </div>
    </div>

    <!-- Bộ lọc & Tìm kiếm -->
    <div class="card border-0 rounded-4 shadow-sm p-3 mb-4">
        <div class="row g-3">
            <!-- Tìm kiếm theo tên/ghi chú -->
            <div class="col-md-5 col-lg-6">
                <div class="input-group">
                    <span class="input-group-text bg-light border-0 rounded-start-3 py-2 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" id="filterSearch" class="form-control bg-light border-0 rounded-end-3 py-2 shadow-none" placeholder="Tìm kiếm tên giao dịch, ghi chú...">
                </div>
            </div>

            <!-- Lọc theo loại -->
            <div class="col-6 col-md-3 col-lg-2">
                <select id="filterType" class="form-select border-2 rounded-3 py-2 shadow-none fw-semibold">
                    <option value="all">Tất cả thu/chi</option>
                    <option value="expense">Khoản chi (-)</option>
                    <option value="income">Khoản thu (+)</option>
                </select>
            </div>

            <!-- Lọc theo danh mục -->
            <div class="col-6 col-md-3 col-lg-2">
                <select id="filterCategory" class="form-select border-2 rounded-3 py-2 shadow-none fw-semibold">
                    <option value="all">Tất cả danh mục</option>
                    <!-- JS sẽ render danh mục vào đây -->
                </select>
            </div>

            <!-- Xóa bộ lọc -->
            <div class="col-12 col-lg-2 d-grid">
                <button id="btnClearFilters" class="btn btn-light border rounded-3 py-2 fw-semibold text-muted">
                    <i class="bi bi-x-circle me-1"></i> Đặt lại
                </button>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Cột trái: Bộ chọn Lịch -->
        <div class="col-lg-4">
            <div class="card border-0 rounded-4 shadow-sm p-3 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-gray-900 mb-0"><i class="bi bi-calendar3 me-2"></i>Chọn khoảng thời gian</h6>
                    <button id="btnResetCalendar" class="btn btn-sm btn-light rounded-pill px-2.5 py-1 text-muted small fw-semibold" style="font-size: 11px;">Hôm nay</button>
                </div>
                <div class="custom-calendar" id="historyCalendar">
                    <!-- Calendar header -->
                    <div class="calendar-header d-flex justify-content-between align-items-center mb-3">
                        <button type="button" id="calPrevMonth" class="btn btn-sm btn-light rounded-circle p-0 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;">
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        <span class="fw-bold text-gray-900" id="calMonthYearTitle" style="font-size: 13.5px;">Tháng 7 / 2026</span>
                        <button type="button" id="calNextMonth" class="btn btn-sm btn-light rounded-circle p-0 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                    <!-- Days of week -->
                    <div class="calendar-weekdays d-grid text-center text-muted fw-semibold mb-2" style="grid-template-columns: repeat(7, 1fr); font-size: 11.5px;">
                        <span>T2</span><span>T3</span><span>T4</span><span>T5</span><span>T6</span><span>T7</span><span>CN</span>
                    </div>
                    <!-- Days grid -->
                    <div class="calendar-days d-grid gap-1 text-center" id="calendarDaysGrid" style="grid-template-columns: repeat(7, 1fr);">
                        <!-- Rendered by JS -->
                    </div>
                </div>
                <!-- Hiển thị khoảng ngày đang chọn -->
                <div class="mt-3 pt-3 border-top text-center">
                    <span class="text-muted small fw-semibold">Đang lọc:</span>
                    <div class="fw-bold text-primary mt-1" id="calendarSelectedRangeText" style="font-size: 13.5px;">08/07/2026</div>
                </div>
            </div>
        </div>

        <!-- Cột phải: Danh sách Lịch sử -->
        <div class="col-lg-8">
            <div class="card border-0 rounded-4 shadow-sm p-3 p-md-4">
                <!-- Tóm tắt số liệu lọc -->
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 border-bottom pb-2 gap-2">
                    <span class="text-muted small fw-semibold" id="filterResultsCount">Tìm thấy 0 giao dịch</span>
                    <span class="text-muted small" id="filterResultsSum">Tổng chi lọc: 0 ₫ | Tổng thu lọc: 0 ₫</span>
                </div>

                <!-- Mạch thời gian (Timeline) giao dịch -->
                <div class="transactions-timeline" id="transactionsTimeline">
                    <!-- JS render giao dịch nhóm theo ngày tại đây -->
                    <div class="text-center py-5">
                        <div class="text-muted mb-3"><i class="bi bi-search fs-1 opacity-50"></i></div>
                        <p class="text-muted mb-0">Không có giao dịch nào khớp với bộ lọc tìm kiếm.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
