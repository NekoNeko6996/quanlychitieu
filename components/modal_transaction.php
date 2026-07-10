<!-- Modal Thêm/Sửa Giao Dịch -->
<div class="modal fade" id="transactionModal" tabindex="-1" aria-labelledby="transactionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="transactionModalLabel">Thêm giao dịch</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="transactionForm" novalidate>
                    <!-- Lưu ID giao dịch nếu sửa -->
                    <input type="hidden" id="txId" name="id">
                    <input type="hidden" id="txOldMonth" name="old_month">

                    <!-- Loại giao dịch: Thu nhập / Chi tiêu -->
                    <div class="mb-3">
                        <label class="form-label d-block fw-semibold mb-2">Loại giao dịch</label>
                        <div class="btn-group w-100" role="group" aria-label="Transaction Type Selector">
                            <input type="radio" class="btn-check" name="type" id="typeExpense" value="expense" checked>
                            <label class="btn btn-outline-danger w-50 py-2 border-2 fw-semibold" for="typeExpense">
                                <i class="bi bi-dash-circle me-1"></i> Khoản chi
                            </label>
                            
                            <input type="radio" class="btn-check" name="type" id="typeIncome" value="income">
                            <label class="btn btn-outline-success w-50 py-2 border-2 fw-semibold" for="typeIncome">
                                <i class="bi bi-plus-circle me-1"></i> Khoản thu
                            </label>
                        </div>
                    </div>

                    <!-- Tiêu đề giao dịch -->
                    <div class="mb-3">
                        <label for="txTitle" class="form-label fw-semibold">Tên giao dịch / Mô tả</label>
                        <input type="text" class="form-control rounded-3 py-2 border-2 shadow-none" id="txTitle" name="title" placeholder="Ví dụ: Ăn trưa phở bò, Lương tháng..." required>
                        <div class="invalid-feedback">Vui lòng nhập tên giao dịch.</div>
                    </div>

                    <!-- Số tiền & Đơn vị -->
                    <div class="mb-3">
                        <label for="txAmount" class="form-label fw-semibold">Số tiền</label>
                        <div class="input-group">
                            <input type="number" min="1" step="any" class="form-control rounded-start-3 py-2 border-2 border-end-0 shadow-none text-end fw-bold" id="txAmount" name="amount" placeholder="0" required>
                            <span class="input-group-text rounded-end-3 py-2 border-2 border-start-0 fw-semibold bg-light text-muted currency-label">VND</span>
                        </div>
                        <div class="invalid-feedback">Số tiền phải lớn hơn 0.</div>
                    </div>

                    <div class="row">
                        <!-- Danh mục -->
                        <div class="col-md-6 mb-3">
                            <label for="txCategory" class="form-label fw-semibold">Danh mục</label>
                            <select class="form-select rounded-3 py-2 border-2 shadow-none" id="txCategory" name="category" required>
                                <!-- JS sẽ render danh mục dựa trên loại giao dịch -->
                            </select>
                            <div class="invalid-feedback">Vui lòng chọn danh mục.</div>
                        </div>

                        <!-- Ngày giao dịch -->
                        <div class="col-md-6 mb-3">
                            <label for="txDate" class="form-label fw-semibold">Ngày thực hiện</label>
                            <input type="date" class="form-control rounded-3 py-2 border-2 shadow-none" id="txDate" name="date" required>
                            <div class="invalid-feedback">Chọn ngày hợp lệ.</div>
                        </div>
                    </div>

                    <!-- Nguồn tiền -->
                    <div class="mb-3">
                        <label for="txPaymentSource" class="form-label fw-semibold">Nguồn tiền / Phương thức thanh toán</label>
                        <select class="form-select rounded-3 py-2 border-2 shadow-none" id="txPaymentSource" name="payment_source" required>
                            <option value="cash">Tiền mặt</option>
                            <!-- Các tài khoản ngân hàng được render động bằng JS -->
                        </select>
                        <div class="invalid-feedback">Vui lòng chọn nguồn tiền.</div>
                    </div>

                    <!-- Ghi chú thêm -->
                    <div class="mb-3">
                        <label for="txNotes" class="form-label fw-semibold">Ghi chú (Tùy chọn)</label>
                        <textarea class="form-control rounded-3 border-2 shadow-none" id="txNotes" name="notes" rows="2" placeholder="Chi tiết giao dịch..."></textarea>
                    </div>

                    <!-- Nút hành động -->
                    <div class="d-flex gap-2 mt-4">
                        <button type="button" class="btn btn-light rounded-3 py-2 flex-grow-1 border fw-semibold" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary rounded-3 py-2 flex-grow-1 fw-semibold btn-submit-tx">Lưu lại</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
