<div id="tab-assets" class="tab-content-item d-none">
    <!-- Header của quản lý tài sản -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-gray-900 mb-1">Tài sản & Tiết kiệm 💼</h4>
            <p class="text-muted mb-0 small">Theo dõi số dư tiền mặt, tài khoản ngân hàng và các sổ tiết kiệm tích lũy.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-outline-primary rounded-3 px-3 py-1.5 fw-semibold" data-bs-toggle="modal" data-bs-target="#transferModal">
                <i class="bi bi-arrow-left-right me-1"></i> Giao dịch nội bộ
            </button>
            <button class="btn btn-primary rounded-3 px-3 py-1.5 fw-semibold" data-bs-toggle="modal" data-bs-target="#openSavingsModal">
                <i class="bi bi-piggy-bank me-1"></i> Mở sổ tiết kiệm
            </button>
        </div>
    </div>

    <!-- Thống kê tài sản ròng -->
    <div class="row g-4 mb-4">
        <!-- Tổng tài sản ròng -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 rounded-4 shadow-sm p-3 bg-primary text-white card-stat">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="opacity-75 fw-semibold small">Tổng tài sản ròng</span>
                    <div class="icon-stat bg-white bg-opacity-20 text-white rounded-3">
                        <i class="bi bi-safe2"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-1" id="asset-total-net">0 ₫</h3>
                <span class="opacity-75 small">Tiền mặt + Ngân hàng + Tiết kiệm</span>
            </div>
        </div>

        <!-- Tiền mặt hiện có -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 rounded-4 shadow-sm p-3 card-stat bg-light">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fw-semibold small">Tiền mặt hiện có</span>
                    <div class="icon-stat bg-success text-white rounded-3">
                        <i class="bi bi-cash"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-success mb-1" id="asset-cash-balance">0 ₫</h3>
                <button class="btn btn-link text-primary p-0 text-decoration-none small text-start" data-bs-toggle="modal" data-bs-target="#adjustCashModal">
                    <i class="bi bi-pencil-square me-1"></i>Điều chỉnh số dư
                </button>
            </div>
        </div>

        <!-- Tiền trong tài khoản -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 rounded-4 shadow-sm p-3 card-stat bg-light">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fw-semibold small">Số dư ngân hàng</span>
                    <div class="icon-stat bg-info text-white rounded-3">
                        <i class="bi bi-credit-card"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-info mb-1" id="asset-bank-balance">0 ₫</h3>
                <span class="text-muted small" id="asset-account-count">0 tài khoản</span>
            </div>
        </div>

        <!-- Tiền gửi tiết kiệm -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 rounded-4 shadow-sm p-3 card-stat bg-light">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted fw-semibold small">Tiền gửi tiết kiệm</span>
                    <div class="icon-stat bg-warning text-white rounded-3">
                        <i class="bi bi-wallet2"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-warning mb-1" id="asset-savings-balance">0 ₫</h3>
                <span class="text-muted small" id="asset-savings-count">0 sổ đang hoạt động</span>
            </div>
        </div>
    </div>

    <!-- Danh sách Tài khoản & Sổ tiết kiệm -->
    <div class="row g-4">
        <!-- Cột trái: Tài khoản ngân hàng -->
        <div class="col-lg-6">
            <div class="card border-0 rounded-4 shadow-sm p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-gray-900 mb-0">
                        <i class="bi bi-credit-card-2-back me-2 text-info"></i>Tài khoản ngân hàng
                    </h6>
                    <button class="btn btn-sm btn-outline-info rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#addAccountModal">
                        <i class="bi bi-plus-lg me-1"></i>Thêm tài khoản
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle border-0">
                        <thead>
                            <tr class="text-secondary small">
                                <th class="border-0">Ngân hàng</th>
                                <th class="border-0">Số tài khoản</th>
                                <th class="border-0 text-end">Số dư</th>
                                <th class="border-0 text-center">Hành động</th>
                            </tr>
                        </thead>
                        <tbody id="bank-accounts-list">
                            <!-- JS render các tài khoản ngân hàng ở đây -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Cột phải: Sổ tiết kiệm -->
        <div class="col-lg-6">
            <div class="card border-0 rounded-4 shadow-sm p-4 h-100">
                <div class="mb-3">
                    <h6 class="fw-bold text-gray-900 mb-1">
                        <i class="bi bi-piggy-bank me-2 text-warning"></i>Sổ tiết kiệm tích lũy
                    </h6>
                    <p class="text-muted mb-0 small">Quy tắc nộp thêm tiền & tính lãi suất theo MB Bank.</p>
                </div>
                <div class="accordion accordion-flush" id="savingsAccordion">
                    <!-- JS render danh sách các sổ tiết kiệm ở đây dưới dạng accordion card -->
                </div>
            </div>
        </div>
    </div>
</div>
