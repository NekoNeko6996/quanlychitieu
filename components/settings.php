<div id="tab-settings" class="tab-content-item d-none">
    <!-- Header Cấu Hình -->
    <div class="mb-4">
        <h4 class="fw-bold text-gray-900 mb-1">Cài đặt cấu hình</h4>
        <p class="text-muted mb-0 small">Tùy biến ứng dụng quản lý chi tiêu theo thói quen tài chính của bạn.</p>
    </div>

    <div class="row g-4">
        <!-- Cột Trái: Cấu hình chung -->
        <div class="col-lg-5">
            <div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
                <h6 class="fw-bold text-gray-900 mb-3"><i class="bi bi-gear me-2"></i>Cấu hình chung</h6>
                <form id="generalSettingsForm">
                    <!-- Ngân sách mặc định tháng mới -->
                    <div class="mb-3">
                        <label for="settingsDefaultBudget" class="form-label fw-semibold">Ngân sách mặc định tháng mới</label>
                        <div class="input-group">
                            <input type="number" min="0" class="form-control rounded-start-3 py-2 border-2 border-end-0 shadow-none text-end fw-bold" id="settingsDefaultBudget" required>
                            <span class="input-group-text rounded-end-3 py-2 border-2 border-start-0 bg-light text-muted currency-label">VND</span>
                        </div>
                        <div class="form-text small">Khi chuyển sang tháng mới chưa có dữ liệu, ngân sách này sẽ tự động được áp dụng.</div>
                    </div>

                    <!-- Tiền tệ -->
                    <div class="mb-3">
                        <label for="settingsCurrency" class="form-label fw-semibold">Đơn vị tiền tệ</label>
                        <select id="settingsCurrency" class="form-select rounded-3 py-2 border-2 shadow-none fw-semibold">
                            <option value="VND">VND (₫)</option>
                            <option value="USD">USD ($)</option>
                            <option value="EUR">EUR (€)</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary rounded-3 w-100 py-2 fw-semibold mt-3">Lưu cài đặt chung</button>
                </form>
            </div>
            
            <div class="card border-0 rounded-4 shadow-sm p-4 text-center bg-light mb-4">
                <h6 class="fw-bold text-dark mb-2">Sao lưu & Đóng dữ liệu</h6>
                <p class="text-muted small">Tất cả dữ liệu được lưu dưới dạng file JSON tại máy chủ.</p>
                <div class="d-flex flex-column gap-2 mt-3">
                    <button id="btnBackupData" class="btn btn-outline-dark rounded-3 fw-semibold py-2">
                        <i class="bi bi-download me-1"></i> Tải bản sao lưu JSON
                    </button>
                </div>
            </div>

            <!-- Card Đổi mật khẩu bảo mật -->
            <div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
                <h6 class="fw-bold text-gray-900 mb-3"><i class="bi bi-shield-lock me-2"></i>Bảo mật & Đổi mật khẩu</h6>
                <form id="changePasswordForm">
                    <!-- Mật khẩu hiện tại -->
                    <div class="mb-3">
                        <label for="settingsCurrentPassword" class="form-label fw-semibold">Mật khẩu hiện tại</label>
                        <input type="password" class="form-control rounded-3 py-2 border-2 shadow-none" id="settingsCurrentPassword" required placeholder="Nhập mật khẩu hiện tại">
                    </div>
                    <!-- Mật khẩu mới -->
                    <div class="mb-3">
                        <label for="settingsNewPassword" class="form-label fw-semibold">Mật khẩu mới</label>
                        <input type="password" class="form-control rounded-3 py-2 border-2 shadow-none" id="settingsNewPassword" required placeholder="Tối thiểu 6 ký tự">
                    </div>
                    <!-- Xác nhận mật khẩu mới -->
                    <div class="mb-3">
                        <label for="settingsConfirmPassword" class="form-label fw-semibold">Xác nhận mật khẩu mới</label>
                        <input type="password" class="form-control rounded-3 py-2 border-2 shadow-none" id="settingsConfirmPassword" required placeholder="Nhập lại mật khẩu mới">
                    </div>

                    <button type="submit" class="btn btn-primary rounded-3 w-100 py-2 fw-semibold mt-2">Cập nhật mật khẩu</button>
                </form>
            </div>
        </div>

        <!-- Cột Phải: Quản lý danh mục -->
        <div class="col-lg-7">
            <div class="card border-0 rounded-4 shadow-sm p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-gray-900 mb-0"><i class="bi bi-tags me-2"></i>Quản lý danh mục</h6>
                    <button class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" id="btnShowAddCategoryForm">
                        <i class="bi bi-plus-lg me-1"></i>Thêm danh mục
                    </button>
                </div>



                <!-- Danh sách danh mục -->
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr class="table-light">
                                <th scope="col" class="py-2">Biểu tượng</th>
                                <th scope="col" class="py-2">Tên danh mục</th>
                                <th scope="col" class="py-2">Phân loại</th>
                                <th scope="col" class="py-2 text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody id="settingsCategoriesList">
                            <!-- JS render danh mục vào đây -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
