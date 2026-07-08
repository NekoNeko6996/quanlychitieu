<!-- Modal Thêm/Sửa Danh Mục -->
<div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold text-gray-900" id="categoryModalLabel">Danh mục mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="categoryForm">
                <div class="modal-body py-3">
                    <input type="hidden" id="catId" name="id">
                    
                    <!-- Tên danh mục -->
                    <div class="mb-3">
                        <label for="catName" class="form-label fw-semibold">Tên danh mục</label>
                        <input type="text" class="form-control rounded-3 border-2 shadow-none py-2" id="catName" required placeholder="Ví dụ: Du lịch, Thú cưng...">
                    </div>

                    <!-- Phân loại -->
                    <div class="mb-3">
                        <label for="catType" class="form-label fw-semibold">Phân loại</label>
                        <select id="catType" class="form-select rounded-3 border-2 shadow-none py-2">
                            <option value="expense">Khoản chi (-)</option>
                            <option value="income">Khoản thu (+)</option>
                        </select>
                    </div>

                    <div class="row">
                        <!-- Màu sắc -->
                        <div class="col-6 mb-3">
                            <label for="catColor" class="form-label fw-semibold">Màu sắc</label>
                            <div class="d-flex gap-2 align-items-center">
                                <input type="color" class="form-control form-control-color border-0 p-0 rounded-circle shadow-none" id="catColor" value="#5c7cfa" title="Chọn màu sắc" style="width: 38px; height: 38px;">
                                <span class="small text-muted fw-bold" id="catColorHex">#5C7CFA</span>
                            </div>
                        </div>

                        <!-- Icon -->
                        <div class="col-6 mb-3">
                            <label for="catIcon" class="form-label fw-semibold">Biểu tượng</label>
                            <select id="catIcon" class="form-select rounded-3 border-2 shadow-none py-2">
                                <option value="bi-egg-fried">🍳 Ăn uống</option>
                                <option value="bi-car-front">🚗 Di chuyển</option>
                                <option value="bi-house-door">🏠 Nhà cửa</option>
                                <option value="bi-controller">🎮 Giải trí</option>
                                <option value="bi-bag">🛍️ Mua sắm</option>
                                <option value="bi-book">📚 Học tập</option>
                                <option value="bi-heart-pulse">❤️ Sức khỏe</option>
                                <option value="bi-cash-coin">💵 Tiền bạc</option>
                                <option value="bi-gift">🎁 Quà tặng</option>
                                <option value="bi-briefcase">💼 Công việc</option>
                                <option value="bi-cart">🛒 Đi chợ</option>
                                <option value="bi-plane">✈️ Du lịch</option>
                                <option value="bi-cup-hot">☕ Cà phê</option>
                                <option value="bi-lightning">⚡ Điện nước</option>
                                <option value="bi-telephone">📞 Điện thoại</option>
                                <option value="bi-three-dots">💬 Khác</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light rounded-3 px-4 fw-semibold" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold" id="btnSaveCategory">Lưu danh mục</button>
                </div>
            </form>
        </div>
    </div>
</div>
