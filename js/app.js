/**
 * Logic điều khiển chính cho ứng dụng FinanceFlow
 */

// Đối tượng trạng thái toàn cục (Global State)
const state = {
    currentMonth: '',
    activeTab: 'tab-dashboard',
    yearlySelectedYear: '2026', // Năm xem báo cáo mặc định
    yearlyActiveSection: 'analytics-monthly-section', // Thống kê tháng / năm
    calendarStartDate: '', // Ngày bắt đầu lọc (YYYY-MM-DD)
    calendarEndDate: '', // Ngày kết thúc lọc (YYYY-MM-DD)
    calendarCurrentYear: 0, // Năm hiển thị trên bộ chọn lịch
    calendarCurrentMonth: 0, // Tháng hiển thị trên bộ chọn lịch (1-12)
    budget: 0,
    transactions: [],
    settings: {
        currency: 'VND',
        default_budget: 10000000,
        categories: []
    }
};

// Lưu các thực thể Biểu đồ để cập nhật hoặc hủy trước khi vẽ lại
let miniCategoryChartInstance = null;
let categoryChartInstance = null;
let trendChartInstance = null;
let yearlyChartInstance = null;

// Khởi động khi tài liệu HTML sẵn sàng
document.addEventListener('DOMContentLoaded', () => {
    initApp();
});

/**
 * Phân tích và trả về số tiền thu nhập thật / chi tiêu thật của một giao dịch (JS)
 * Bỏ qua các giao dịch luân chuyển tiền nội bộ, nộp/rút tiết kiệm, điều chỉnh số dư
 */
function getRealTxAmounts(tx) {
    if (!tx) return { realIncome: 0, realExpense: 0, isInternal: false };

    if (tx.is_internal === true || tx.is_transfer === true || tx.is_system === true) {
        return { realIncome: 0, realExpense: 0, isInternal: true };
    }

    const cat = tx.category || '';
    if (cat === 'cat_1783500589227' || cat === 'transfer' || cat === 'internal') {
        return { realIncome: 0, realExpense: 0, isInternal: true };
    }

    const title = (tx.title || '').toLowerCase();
    const notes = (tx.notes || '').toLowerCase();

    // Xử lý giao dịch tất toán sổ tiết kiệm cũ
    if (title.includes('tất toán sổ tiết kiệm')) {
        let interest = 0;
        const match = notes.match(/lãi:\s*([\d\.,]+)/i);
        if (match) {
            const raw = match[1].replace(/[\.,]/g, '');
            interest = parseFloat(raw) || 0;
        }
        return { realIncome: interest, realExpense: 0, isInternal: true };
    }

    const internalTitleKeywords = [
        'chuyển tiền sang',
        'nhận tiền từ',
        'mở sổ tiết kiệm',
        'nộp thêm tiền vào sổ',
        'tiền cân bằng thu chi',
        'số tiền thực tế lúc khởi tạo',
        'rút gốc tất toán'
    ];
    for (const kw of internalTitleKeywords) {
        if (title.includes(kw)) {
            return { realIncome: 0, realExpense: 0, isInternal: true };
        }
    }

    const internalNoteKeywords = [
        'chuyển khoản nội bộ',
        'trích tiền gửi tiết kiệm',
        'gửi tích lũy thêm vào sổ',
        'số tiền được thêm vào để cân bằng'
    ];
    for (const kw of internalNoteKeywords) {
        if (notes.includes(kw)) {
            return { realIncome: 0, realExpense: 0, isInternal: true };
        }
    }

    const amt = parseFloat(tx.amount) || 0;
    if (tx.type === 'income') {
        return { realIncome: amt, realExpense: 0, isInternal: false };
    } else {
        return { realIncome: 0, realExpense: amt, isInternal: false };
    }
}

/**
 * Khởi tạo ứng dụng
 */
function initApp() {
    // Thiết lập tháng và năm mặc định là thời gian hiện tại
    const now = new Date();
    const currentYearMonth = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
    state.currentMonth = currentYearMonth;
    state.yearlySelectedYear = String(now.getFullYear());

    // Khởi tạo các mốc chọn lịch mặc định (chỉ chọn ngày hôm nay)
    const todayStr = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
    state.calendarStartDate = todayStr;
    state.calendarEndDate = todayStr;
    state.calendarCurrentYear = now.getFullYear();
    state.calendarCurrentMonth = now.getMonth() + 1;

    // Thiết lập thanh điều hướng Timeline toàn cục
    const btnPrevMonth = document.getElementById('btnPrevMonth');
    const btnNextMonth = document.getElementById('btnNextMonth');

    if (btnPrevMonth) {
        btnPrevMonth.addEventListener('click', () => {
            if (state.activeTab === 'tab-analytics' && state.yearlyActiveSection === 'analytics-yearly-section') {
                state.yearlySelectedYear = String(parseInt(state.yearlySelectedYear) - 1);
                renderTimeline();
                fetchYearlyData();
            } else {
                const [year, month] = state.currentMonth.split('-').map(Number);
                const prevDate = new Date(year, month - 2, 1);
                const prevYear = prevDate.getFullYear();
                const prevMonth = String(prevDate.getMonth() + 1).padStart(2, '0');
                state.currentMonth = `${prevYear}-${prevMonth}`;
                renderTimeline();
                fetchData();
            }
        });
    }

    if (btnNextMonth) {
        btnNextMonth.addEventListener('click', () => {
            if (state.activeTab === 'tab-analytics' && state.yearlyActiveSection === 'analytics-yearly-section') {
                state.yearlySelectedYear = String(parseInt(state.yearlySelectedYear) + 1);
                renderTimeline();
                fetchYearlyData();
            } else {
                const [year, month] = state.currentMonth.split('-').map(Number);
                const nextDate = new Date(year, month, 1);
                const nextYear = nextDate.getFullYear();
                const nextMonth = String(nextDate.getMonth() + 1).padStart(2, '0');
                state.currentMonth = `${nextYear}-${nextMonth}`;
                renderTimeline();
                fetchData();
            }
        });
    }

    // Khởi tạo điều khiển giao diện Sáng/Tối (Light/Dark Mode)
    initTheme();

    // Khởi tạo điều khiển chuyển Tab (Sidebar / Mobile Menu)
    initTabs();

    // Thiết lập sự kiện Form và Tương tác khác
    initEventHandlers();

    // Tải dữ liệu ban đầu
    fetchData();
}

/**
 * Lấy dữ liệu từ Backend thông qua API
 */
async function fetchData() {
    try {
        // Tải đồng thời dữ liệu giao dịch của tháng và cài đặt chung
        const [transactionsRes, settingsRes] = await Promise.all([
            fetch(`api/transactions.php?month=${state.currentMonth}`).then(r => r.json()),
            fetch(`api/settings.php`).then(r => r.json())
        ]);

        if (checkJsonAuth(transactionsRes) || checkJsonAuth(settingsRes)) return;

        if (transactionsRes.status === 'success' && settingsRes.status === 'success') {
            state.budget = parseFloat(transactionsRes.data.budget);
            state.transactions = transactionsRes.data.transactions;
            state.settings = settingsRes.data;

            // Tiến hành cập nhật giao diện các Tab
            updateUI();
        } else {
            showToast('Không thể tải dữ liệu từ máy chủ!', 'danger');
        }
    } catch (error) {
        console.error('Error fetching data:', error);
        showToast('Có lỗi xảy ra khi kết nối máy chủ!', 'danger');
    }
}

/**
 * Cập nhật toàn bộ giao diện dựa trên dữ liệu mới
 */
function updateUI() {
    // Đảm bảo đồng bộ nhãn đơn vị tiền tệ trên giao diện
    const currency = state.settings.currency || 'VND';
    document.querySelectorAll('.currency-label').forEach(el => {
        el.textContent = currency;
    });

    // Vẽ thanh timeline tháng toàn cục
    renderTimeline();

    // Cập nhật từng tab
    renderDashboard();
    renderAssets();
    if (state.activeTab === 'tab-transactions') {
        drawCalendar();
        updateCalendarLabel();
        fetchCalendarDataAndRender();
    } else {
        renderTransactions();
    }
    renderAnalytics();
    renderSettings();
}

/**
 * Vẽ thanh Timeline tháng nằm ngang
 */
function renderTimeline() {
    const container = document.getElementById('monthNodesContainer');
    if (!container) return;
    
    container.innerHTML = '';
    
    // Ẩn thanh timeline nếu tab Cài đặt đang hoạt động
    const wrapper = document.getElementById('globalMonthTimeline');
    if (wrapper) {
        if (state.activeTab === 'tab-settings') {
            wrapper.classList.add('d-none');
            return;
        } else {
            wrapper.classList.remove('d-none');
        }
    }

    if (state.activeTab === 'tab-analytics' && state.yearlyActiveSection === 'analytics-yearly-section') {
        // Chế độ báo cáo năm: Render 5 năm xung quanh năm đang chọn
        const currentYear = parseInt(state.yearlySelectedYear);
        const yearsToShow = [];
        
        for (let i = -2; i <= 2; i++) {
            yearsToShow.push(String(currentYear + i));
        }
        
        yearsToShow.forEach(y => {
            const node = document.createElement('button');
            node.className = `month-node ${y === state.yearlySelectedYear ? 'active' : ''}`;
            node.textContent = `Năm ${y}`;
            node.addEventListener('click', () => {
                if (y !== state.yearlySelectedYear) {
                    state.yearlySelectedYear = y;
                    renderTimeline();
                    fetchYearlyData();
                }
            });
            container.appendChild(node);
        });
    } else {
        // Chế độ báo cáo tháng: Render 5 tháng xung quanh tháng đang chọn
        const [year, month] = state.currentMonth.split('-').map(Number);
        const monthsToShow = [];
        
        for (let i = -2; i <= 2; i++) {
            const d = new Date(year, month - 1 + i, 1);
            const yStr = d.getFullYear();
            const mStr = String(d.getMonth() + 1).padStart(2, '0');
            const value = `${yStr}-${mStr}`;
            const label = `Tháng ${d.getMonth() + 1} / ${yStr}`;
            monthsToShow.push({ value, label });
        }
        
        monthsToShow.forEach(m => {
            const node = document.createElement('button');
            node.className = `month-node ${m.value === state.currentMonth ? 'active' : ''}`;
            node.textContent = m.label;
            node.addEventListener('click', () => {
                if (m.value !== state.currentMonth) {
                    state.currentMonth = m.value;
                    renderTimeline();
                    fetchData();
                }
            });
            container.appendChild(node);
        });
    }
}

/**
 * Quản lý trạng thái chuyển đổi giao diện Sáng/Tối
 */
function initTheme() {
    const themeToggleBtn = document.getElementById('themeToggleBtn');
    if (!themeToggleBtn) return;

    // Kiểm tra cài đặt trong LocalStorage hoặc cài đặt hệ thống
    const savedTheme = localStorage.getItem('theme');
    const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    
    if (savedTheme === 'dark' || (!savedTheme && systemPrefersDark)) {
        document.body.classList.add('dark-theme');
        updateThemeButton(true);
    } else {
        document.body.classList.remove('dark-theme');
        updateThemeButton(false);
    }

    themeToggleBtn.addEventListener('click', () => {
        const isDark = document.body.classList.toggle('dark-theme');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
        updateThemeButton(isDark);
        
        // Vẽ lại biểu đồ khi thay đổi chủ đề để cập nhật màu chữ/lưới biểu đồ
        if (state.activeTab === 'tab-dashboard') {
            renderMiniChart();
        } else if (state.activeTab === 'tab-analytics') {
            renderDetailedCharts();
        }
    });
}

function updateThemeButton(isDark) {
    const btn = document.getElementById('themeToggleBtn');
    if (!btn) return;
    if (isDark) {
        btn.innerHTML = `<i class="bi bi-sun-fill text-warning"></i> Chế độ sáng`;
    } else {
        btn.innerHTML = `<i class="bi bi-moon-stars-fill"></i> Chế độ tối`;
    }
}

/**
 * Thiết lập các sự kiện điều hướng Tab
 */
function initTabs() {
    const sidebarLinks = document.querySelectorAll('.menu-item-link');
    const switchTabBtns = document.querySelectorAll('.btn-switch-tab');
    
    // Nút mở/đóng sidebar trên Mobile
    const btnMenuMobile = document.getElementById('btnMenuMobile');
    const appSidebar = document.querySelector('.app-sidebar');
    const sidebarBackdrop = document.querySelector('.sidebar-backdrop');

    if (btnMenuMobile && appSidebar && sidebarBackdrop) {
        btnMenuMobile.addEventListener('click', () => {
            appSidebar.classList.add('show');
            sidebarBackdrop.classList.add('show');
        });

        const closeMobileSidebar = () => {
            appSidebar.classList.remove('show');
            sidebarBackdrop.classList.remove('show');
        };

        sidebarBackdrop.addEventListener('click', closeMobileSidebar);
        
        // Đóng khi click chọn link trên mobile
        sidebarLinks.forEach(link => {
            link.addEventListener('click', closeMobileSidebar);
        });
    }

    const switchTab = (targetTabId) => {
        state.activeTab = targetTabId;

        // Ẩn tất cả các nội dung tab
        document.querySelectorAll('.tab-content-item').forEach(item => {
            item.classList.add('d-none');
        });

        // Hiển thị tab mục tiêu
        const targetTab = document.getElementById(targetTabId);
        if (targetTab) {
            targetTab.classList.remove('d-none');
        }

        // Ẩn/hiện thanh timeline toàn cục tùy theo tab
        const wrapper = document.getElementById('globalMonthTimeline');
        if (wrapper) {
            if (targetTabId === 'tab-settings' || targetTabId === 'tab-transactions' || targetTabId === 'tab-assets') {
                wrapper.classList.add('d-none');
            } else {
                wrapper.classList.remove('d-none');
                renderTimeline(); // Cập nhật lại danh sách tháng / năm
            }
        }

        // Cập nhật trạng thái active trên Sidebar
        sidebarLinks.forEach(link => {
            if (link.getAttribute('data-target') === targetTabId) {
                link.classList.add('active');
            } else {
                link.classList.remove('active');
            }
        });

        // Vẽ lại biểu đồ hoặc cập nhật lịch khi chuyển tab
        if (targetTabId === 'tab-dashboard') {
            renderMiniChart();
        } else if (targetTabId === 'tab-assets') {
            renderAssets();
        } else if (targetTabId === 'tab-analytics') {
            if (state.yearlyActiveSection === 'analytics-yearly-section') {
                fetchYearlyData();
            } else {
                renderDetailedCharts();
            }
        } else if (targetTabId === 'tab-transactions') {
            drawCalendar();
            updateCalendarLabel();
            fetchCalendarDataAndRender();
        }
    };

    sidebarLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const target = link.getAttribute('data-target');
            switchTab(target);
        });
    });

    // Cho phép các link text, button chuyển đổi tab nhanh
    switchTabBtns.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const target = btn.getAttribute('data-target');
            switchTab(target);
        });
    });
}

/**
 * Đăng ký sự kiện các Form tương tác
 */
function initEventHandlers() {
    const transactionForm = document.getElementById('transactionForm');
    const transactionModalEl = document.getElementById('transactionModal');
    const btnAddTxBtns = document.querySelectorAll('.btn-add-tx-modal');
    
    // Mở Modal Thêm giao dịch mới
    btnAddTxBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            resetTransactionForm();
            
            // Đặt ngày mặc định là ngày hôm nay, hoặc ngày thuộc tháng đang xem
            const today = new Date();
            const todayStr = today.toISOString().split('T')[0];
            const currentYearMonth = state.currentMonth; // YYYY-MM
            
            // Nếu tháng đang xem khớp tháng thực tế thì điền ngày hôm nay, ngược lại điền ngày 1 của tháng đó
            if (todayStr.substring(0, 7) === currentYearMonth) {
                document.getElementById('txDate').value = todayStr;
            } else {
                document.getElementById('txDate').value = `${currentYearMonth}-01`;
            }

            document.getElementById('transactionModalLabel').textContent = 'Thêm giao dịch mới';
            const modal = new bootstrap.Modal(transactionModalEl);
            modal.show();
        });
    });

    // Thay đổi lựa chọn Khoản chi / Khoản thu -> render lại Danh mục tương ứng
    const typeExpense = document.getElementById('typeExpense');
    const typeIncome = document.getElementById('typeIncome');
    
    if (typeExpense && typeIncome) {
        typeExpense.addEventListener('change', () => filterModalCategories('expense'));
        typeIncome.addEventListener('change', () => filterModalCategories('income'));
    }

    // Xử lý gửi Form thêm/sửa giao dịch
    if (transactionForm) {
        transactionForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            if (!transactionForm.checkValidity()) {
                e.stopPropagation();
                transactionForm.classList.add('was-validated');
                return;
            }

            const formData = new FormData(transactionForm);
            const payload = {
                id: formData.get('id') || null,
                old_month: formData.get('old_month') || null,
                type: formData.get('type'),
                title: formData.get('title'),
                amount: parseFloat(formData.get('amount')),
                category: formData.get('category'),
                date: formData.get('date'),
                notes: formData.get('notes'),
                payment_source: formData.get('payment_source') || 'cash'
            };

            try {
                const res = await fetch('api/transactions.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                }).then(r => r.json());

                if (checkJsonAuth(res)) return;

                if (res.status === 'success') {
                    // Đóng modal
                    const modal = bootstrap.Modal.getInstance(transactionModalEl);
                    if (modal) modal.hide();

                    showToast(payload.id ? 'Cập nhật giao dịch thành công!' : 'Thêm giao dịch thành công!', 'success');
                    
                    // Nếu ngày giao dịch đổi sang tháng khác tháng đang lọc, chuyển tháng
                    const txMonth = payload.date.substring(0, 7);
                    if (txMonth !== state.currentMonth) {
                        state.currentMonth = txMonth;
                        renderTimeline();
                    }
                    
                    fetchData();
                } else {
                    showToast(res.message || 'Lưu giao dịch thất bại!', 'danger');
                }
            } catch (error) {
                console.error('Error saving transaction:', error);
                showToast('Có lỗi hệ thống xảy ra!', 'danger');
            }
        });
    }

    // Bộ lọc giao dịch tại tab Transactions
    const filterSearch = document.getElementById('filterSearch');
    const filterType = document.getElementById('filterType');
    const filterCategory = document.getElementById('filterCategory');
    const btnClearFilters = document.getElementById('btnClearFilters');

    if (filterSearch) filterSearch.addEventListener('input', renderTransactions);
    if (filterType) filterType.addEventListener('change', renderTransactions);
    if (filterCategory) filterCategory.addEventListener('change', renderTransactions);
    if (btnClearFilters) {
        btnClearFilters.addEventListener('click', () => {
            filterSearch.value = '';
            filterType.value = 'all';
            filterCategory.value = 'all';
            renderTransactions();
        });
    }

    // Form điều chỉnh tiền mặt
    const adjustCashForm = document.getElementById('adjustCashForm');
    if (adjustCashForm) {
        adjustCashForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const amount = parseFloat(document.getElementById('adjustCashAmount').value);
            try {
                const res = await fetch('api/settings.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'adjust_cash', amount })
                }).then(r => r.json());

                if (checkJsonAuth(res)) return;

                if (res.status === 'success') {
                    state.settings = res.data;
                    showToast('Đã điều chỉnh số dư tiền mặt!', 'success');
                    bootstrap.Modal.getInstance(document.getElementById('adjustCashModal')).hide();
                    renderAssets();
                } else {
                    showToast(res.message || 'Thao tác thất bại!', 'danger');
                }
            } catch (err) {
                console.error(err);
                showToast('Lỗi hệ thống!', 'danger');
            }
        });
    }

    // Form thêm tài khoản ngân hàng
    const addAccountForm = document.getElementById('addAccountForm');
    if (addAccountForm) {
        addAccountForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const name = document.getElementById('accBankName').value.trim();
            const account_number = document.getElementById('accNumber').value.trim();
            const balance = parseFloat(document.getElementById('accInitialBalance').value || 0);

            try {
                const res = await fetch('api/settings.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'add_account', name, account_number, balance })
                }).then(r => r.json());

                if (checkJsonAuth(res)) return;

                if (res.status === 'success') {
                    state.settings = res.data;
                    showToast('Đã thêm tài khoản ngân hàng!', 'success');
                    addAccountForm.reset();
                    bootstrap.Modal.getInstance(document.getElementById('addAccountModal')).hide();
                    renderAssets();
                } else {
                    showToast(res.message || 'Thao tác thất bại!', 'danger');
                }
            } catch (err) {
                console.error(err);
                showToast('Lỗi hệ thống!', 'danger');
            }
        });
    }

    // Tải khoản nguồn/đích của Form Chuyển tiền nội bộ
    const transferSourceType = document.getElementById('transferSourceType');
    const transferTargetType = document.getElementById('transferTargetType');
    if (transferSourceType) {
        transferSourceType.addEventListener('change', () => {
            const container = document.getElementById('transferSourceAccContainer');
            if (transferSourceType.value === 'account') {
                container.classList.remove('d-none');
            } else {
                container.classList.add('d-none');
            }
        });
    }
    if (transferTargetType) {
        transferTargetType.addEventListener('change', () => {
            const container = document.getElementById('transferTargetAccContainer');
            if (transferTargetType.value === 'account') {
                container.classList.remove('d-none');
            } else {
                container.classList.add('d-none');
            }
        });
    }

    // Form chuyển khoản nội bộ
    const transferForm = document.getElementById('transferForm');
    if (transferForm) {
        const transferDateInput = document.getElementById('transferDate');
        if (transferDateInput) {
            transferDateInput.value = new Date().toISOString().substring(0, 10);
        }

        transferForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const payload = {
                action: 'transfer_funds',
                source_type: document.getElementById('transferSourceType').value,
                source_id: document.getElementById('transferSourceAccId').value,
                target_type: document.getElementById('transferTargetType').value,
                target_id: document.getElementById('transferTargetAccId').value,
                amount: parseFloat(document.getElementById('transferAmount').value),
                date: document.getElementById('transferDate').value,
                notes: document.getElementById('transferNotes').value
            };

            try {
                const res = await fetch('api/settings.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                }).then(r => r.json());

                if (checkJsonAuth(res)) return;

                if (res.status === 'success') {
                    state.settings = res.data;
                    showToast('Đã thực hiện chuyển tiền nội bộ!', 'success');
                    transferForm.reset();
                    if (transferDateInput) transferDateInput.value = new Date().toISOString().substring(0, 10);
                    bootstrap.Modal.getInstance(document.getElementById('transferModal')).hide();
                    
                    await fetchData();
                    renderAssets();
                } else {
                    showToast(res.message || 'Thao tác thất bại!', 'danger');
                }
            } catch (err) {
                console.error(err);
                showToast('Lỗi hệ thống!', 'danger');
            }
        });
    }

    // Form mở sổ tiết kiệm
    const openSavingsForm = document.getElementById('openSavingsForm');
    if (openSavingsForm) {
        const savStartDate = document.getElementById('savStartDate');
        if (savStartDate) {
            savStartDate.value = new Date().toISOString().substring(0, 10);
        }

        openSavingsForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const payload = {
                action: 'open_savings',
                name: document.getElementById('savBookName').value.trim(),
                bank_name: document.getElementById('savBankName').value.trim(),
                term_months: parseInt(document.getElementById('savTermMonths').value),
                interest_rate: parseFloat(document.getElementById('savInterestRate').value),
                start_date: document.getElementById('savStartDate').value,
                amount: parseFloat(document.getElementById('savAmount').value),
                source_account_id: document.getElementById('savSourceAccId').value
            };

            try {
                const res = await fetch('api/settings.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                }).then(r => r.json());

                if (checkJsonAuth(res)) return;

                if (res.status === 'success') {
                    state.settings = res.data;
                    showToast('Đã mở sổ tiết kiệm thành công!', 'success');
                    openSavingsForm.reset();
                    if (savStartDate) savStartDate.value = new Date().toISOString().substring(0, 10);
                    bootstrap.Modal.getInstance(document.getElementById('openSavingsModal')).hide();
                    
                    await fetchData();
                    renderAssets();
                } else {
                    showToast(res.message || 'Mở sổ tiết kiệm thất bại!', 'danger');
                }
            } catch (err) {
                console.error(err);
                showToast('Lỗi hệ thống!', 'danger');
            }
        });
    }

    // Form nộp gửi thêm tiền tiết kiệm
    const depositSavingsForm = document.getElementById('depositSavingsForm');
    if (depositSavingsForm) {
        const depositSavDate = document.getElementById('depositSavDate');
        if (depositSavDate) {
            depositSavDate.value = new Date().toISOString().substring(0, 10);
        }

        depositSavingsForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const payload = {
                action: 'deposit_savings',
                savings_id: document.getElementById('depositSavId').value,
                amount: parseFloat(document.getElementById('depositSavAmount').value),
                date: document.getElementById('depositSavDate').value,
                source_account_id: document.getElementById('depositSavSourceAccId').value
            };

            try {
                const res = await fetch('api/settings.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                }).then(r => r.json());

                if (checkJsonAuth(res)) return;

                if (res.status === 'success') {
                    state.settings = res.data;
                    showToast('Đã nộp gửi thêm tiền tích lũy thành công!', 'success');
                    depositSavingsForm.reset();
                    if (depositSavDate) depositSavDate.value = new Date().toISOString().substring(0, 10);
                    bootstrap.Modal.getInstance(document.getElementById('depositSavingsModal')).hide();
                    
                    await fetchData();
                    renderAssets();
                } else {
                    showToast(res.message || 'Gửi thêm tiền thất bại!', 'danger');
                }
            } catch (err) {
                console.error(err);
                showToast('Lỗi hệ thống!', 'danger');
            }
        });
    }

    // Form tất toán sổ tiết kiệm
    const settleSavingsForm = document.getElementById('settleSavingsForm');
    if (settleSavingsForm) {
        const settleSavDate = document.getElementById('settleSavDate');
        if (settleSavDate) {
            settleSavDate.value = new Date().toISOString().substring(0, 10);
        }

        settleSavingsForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const payload = {
                action: 'settle_savings',
                savings_id: document.getElementById('settleSavId').value,
                target_account_id: document.getElementById('settleSavTargetAccId').value,
                date: document.getElementById('settleSavDate').value
            };

            try {
                const res = await fetch('api/settings.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                }).then(r => r.json());

                if (checkJsonAuth(res)) return;

                if (res.status === 'success') {
                    state.settings = res.data.settings;
                    const payout = res.data.payout_data;
                    
                    let msg = `Tất toán thành công! Nhận gốc: ${formatCurrency(payout.principal)} + Lãi: ${formatCurrency(payout.interest)}`;
                    if (payout.is_premature) {
                         msg += ` (Trước hạn)`;
                    }
                    showToast(msg, 'success');
                    
                    settleSavingsForm.reset();
                    if (settleSavDate) settleSavDate.value = new Date().toISOString().substring(0, 10);
                    bootstrap.Modal.getInstance(document.getElementById('settleSavingsModal')).hide();
                    
                    await fetchData();
                    renderAssets();
                } else {
                    showToast(res.message || 'Tất toán thất bại!', 'danger');
                }
            } catch (err) {
                console.error(err);
                showToast('Lỗi hệ thống!', 'danger');
            }
        });
    }

    // Form cấu hình chung Settings
    const generalSettingsForm = document.getElementById('generalSettingsForm');
    if (generalSettingsForm) {
        generalSettingsForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const budgetVal = parseFloat(document.getElementById('settingsDefaultBudget').value);
            const currencyVal = document.getElementById('settingsCurrency').value;

            try {
                const res = await fetch('api/settings.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        default_budget: budgetVal,
                        currency: currencyVal
                    })
                }).then(r => r.json());

                if (res.status === 'success') {
                    showToast('Đã lưu cấu hình chung!', 'success');
                    
                    // Cập nhật cả ngân sách tháng hiện tại luôn để đồng bộ
                    await fetch('api/transactions.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            action: 'update_budget',
                            month: state.currentMonth,
                            budget: budgetVal
                        })
                    });

                    fetchData();
                } else {
                    showToast(res.message || 'Lưu cấu hình thất bại!', 'danger');
                }
            } catch (error) {
                console.error(error);
                showToast('Lỗi hệ thống khi lưu cấu hình!', 'danger');
            }
        });
    }

    // Form đổi mật khẩu bảo mật Settings
    const changePasswordForm = document.getElementById('changePasswordForm');
    if (changePasswordForm) {
        changePasswordForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const currentPassword = document.getElementById('settingsCurrentPassword').value;
            const newPassword = document.getElementById('settingsNewPassword').value;
            const confirmPassword = document.getElementById('settingsConfirmPassword').value;

            if (newPassword !== confirmPassword) {
                showToast('Xác nhận mật khẩu mới không khớp!', 'danger');
                return;
            }

            if (newPassword.length < 6) {
                showToast('Mật khẩu mới phải từ 6 ký tự trở lên!', 'danger');
                return;
            }

            try {
                const res = await fetch('api/auth.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'change_password',
                        current_password: currentPassword,
                        new_password: newPassword
                    })
                }).then(r => r.json());

                if (checkJsonAuth(res)) return;

                if (res.status === 'success') {
                    showToast('Đã đổi mật khẩu thành công!', 'success');
                    changePasswordForm.reset();
                } else {
                    showToast(res.message || 'Đổi mật khẩu thất bại!', 'danger');
                }
            } catch (error) {
                console.error(error);
                showToast('Lỗi hệ thống khi đổi mật khẩu!', 'danger');
            }
        });
    }

    // Thêm danh mục mới (Mở Modal Cấu hình danh mục)
    const btnShowAddCategoryForm = document.getElementById('btnShowAddCategoryForm');
    const categoryForm = document.getElementById('categoryForm');

    if (btnShowAddCategoryForm) {
        btnShowAddCategoryForm.addEventListener('click', () => {
            resetCategoryForm();
            document.getElementById('categoryModalLabel').textContent = 'Thêm danh mục mới';
            document.getElementById('btnSaveCategory').textContent = 'Lưu danh mục';
            const modal = new bootstrap.Modal(document.getElementById('categoryModal'));
            modal.show();
        });
    }

    // Submit lưu danh mục (thêm hoặc sửa)
    if (categoryForm) {
        categoryForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const catIdVal = document.getElementById('catId').value;
            const nameVal = document.getElementById('catName').value.trim();
            const typeVal = document.getElementById('catType').value;
            const colorVal = document.getElementById('catColor').value;
            const iconVal = document.getElementById('catIcon').value;

            if (!nameVal) return;

            // Xây dựng danh sách danh mục mới gửi lên
            let updatedCategories = [...state.settings.categories];
            
            if (catIdVal) {
                // Sửa
                updatedCategories = updatedCategories.map(cat => {
                    if (cat.id === catIdVal) {
                        return { id: catIdVal, name: nameVal, type: typeVal, color: colorVal, icon: iconVal };
                    }
                    return cat;
                });
            } else {
                // Thêm mới
                const newId = 'cat_' + Date.now();
                updatedCategories.push({ id: newId, name: nameVal, type: typeVal, color: colorVal, icon: iconVal });
            }

            try {
                const res = await fetch('api/settings.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ categories: updatedCategories })
                }).then(r => r.json());

                if (res.status === 'success') {
                    showToast(catIdVal ? 'Đã sửa danh mục!' : 'Đã thêm danh mục mới!', 'success');
                    const modal = bootstrap.Modal.getInstance(document.getElementById('categoryModal'));
                    if (modal) modal.hide();
                    resetCategoryForm();
                    fetchData();
                } else {
                    showToast(res.message || 'Lưu danh mục thất bại!', 'danger');
                }
            } catch (error) {
                console.error(error);
                showToast('Lỗi hệ thống khi lưu danh mục!', 'danger');
            }
        });
    }

    // Phản hồi mã màu Hex khi chọn bảng màu trong Form danh mục
    const catColorInput = document.getElementById('catColor');
    const catColorHexText = document.getElementById('catColorHex');
    if (catColorInput && catColorHexText) {
        catColorInput.addEventListener('input', (e) => {
            catColorHexText.textContent = e.target.value.toUpperCase();
        });
    }

    // Sao lưu dữ liệu về dạng JSON tải xuống
    const btnBackupData = document.getElementById('btnBackupData');
    if (btnBackupData) {
        btnBackupData.addEventListener('click', () => {
            const dataStr = "data:text/json;charset=utf-8," + encodeURIComponent(JSON.stringify(state.transactions, null, 2));
            const downloadAnchor = document.createElement('a');
            downloadAnchor.setAttribute("href", dataStr);
            downloadAnchor.setAttribute("download", `financeflow_backup_${state.currentMonth}.json`);
            document.body.appendChild(downloadAnchor);
            downloadAnchor.click();
            downloadAnchor.remove();
            showToast('Tải file sao lưu thành công!', 'success');
        });
    }

    // Toggle chế độ Báo cáo Tháng / Năm
    const periodToggleBtns = document.querySelectorAll('.btn-period-toggle');
    periodToggleBtns.forEach(btn => {
        btn.addEventListener('click', (e) => {
            const targetId = btn.getAttribute('data-target');
            
            // Cập nhật trạng thái active của các nút
            periodToggleBtns.forEach(b => {
                b.classList.remove('btn-primary', 'active');
                b.classList.add('btn-light', 'text-muted');
            });
            btn.classList.add('btn-primary', 'active');
            btn.classList.remove('btn-light', 'text-muted');

            // Hiển thị section tương ứng
            document.getElementById('analytics-monthly-section').classList.add('d-none');
            document.getElementById('analytics-yearly-section').classList.add('d-none');
            document.getElementById(targetId).classList.remove('d-none');

            state.yearlyActiveSection = targetId;

            // Ẩn/hiện thanh timeline toàn cục dựa trên chế độ báo cáo
            const globalTimeline = document.getElementById('globalMonthTimeline');
            if (globalTimeline) {
                if (targetId === 'analytics-yearly-section') {
                    globalTimeline.classList.add('d-none');
                    fetchYearlyData();
                } else {
                    globalTimeline.classList.remove('d-none');
                    fetchData();
                }
            }
        });
    });

    // Lọc báo cáo năm theo Year Timeline
    const btnPrevYear = document.getElementById('btnPrevYear');
    const btnNextYear = document.getElementById('btnNextYear');

    if (btnPrevYear) {
        btnPrevYear.addEventListener('click', () => {
            state.yearlySelectedYear = String(parseInt(state.yearlySelectedYear) - 1);
            renderYearTimeline();
            fetchYearlyData();
        });
    }

    if (btnNextYear) {
        btnNextYear.addEventListener('click', () => {
            state.yearlySelectedYear = String(parseInt(state.yearlySelectedYear) + 1);
            renderYearTimeline();
            fetchYearlyData();
        });
    }

    // Sự kiện bộ chọn lịch (Date Range Calendar)
    const calPrevMonth = document.getElementById('calPrevMonth');
    const calNextMonth = document.getElementById('calNextMonth');
    const btnResetCalendar = document.getElementById('btnResetCalendar');

    if (calPrevMonth) {
        calPrevMonth.addEventListener('click', () => {
            state.calendarCurrentMonth--;
            if (state.calendarCurrentMonth < 1) {
                state.calendarCurrentMonth = 12;
                state.calendarCurrentYear--;
            }
            drawCalendar();
        });
    }

    if (calNextMonth) {
        calNextMonth.addEventListener('click', () => {
            state.calendarCurrentMonth++;
            if (state.calendarCurrentMonth > 12) {
                state.calendarCurrentMonth = 1;
                state.calendarCurrentYear++;
            }
            drawCalendar();
        });
    }

    if (btnResetCalendar) {
        btnResetCalendar.addEventListener('click', () => {
            const today = new Date();
            const todayStr = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
            state.calendarStartDate = todayStr;
            state.calendarEndDate = todayStr;
            state.calendarCurrentYear = today.getFullYear();
            state.calendarCurrentMonth = today.getMonth() + 1;
            drawCalendar();
            updateCalendarLabel();
            fetchCalendarDataAndRender();
        });
    }
}

/**
 * Đặt lại form giao dịch
 */
function resetTransactionForm() {
    const form = document.getElementById('transactionForm');
    form.reset();
    form.classList.remove('was-validated');
    document.getElementById('txId').value = '';
    document.getElementById('txOldMonth').value = '';
    document.getElementById('typeExpense').checked = true;
    filterModalCategories('expense');
}

/**
 * Kiểm tra quyền đăng nhập qua JSON trả về của API
 */
function checkJsonAuth(res) {
    if (res && res.status === 'error' && (res.message.includes('Chưa đăng nhập') || res.message.includes('đăng nhập lại'))) {
        window.location.href = 'login.php';
        return true;
    }
    return false;
}

/**
 * Đặt lại form danh mục
 */
function resetCategoryForm() {
    const form = document.getElementById('categoryForm');
    if (!form) return;
    form.reset();
    
    const catIdInput = document.getElementById('catId');
    if (catIdInput) catIdInput.value = '';
    
    const modalLabel = document.getElementById('categoryModalLabel');
    if (modalLabel) {
        modalLabel.textContent = 'Thêm danh mục mới';
    }
    
    const catColorInput = document.getElementById('catColor');
    if (catColorInput) catColorInput.value = '#5c7cfa';
    
    const catColorHex = document.getElementById('catColorHex');
    if (catColorHex) catColorHex.textContent = '#5C7CFA';
    
    const btnSave = document.getElementById('btnSaveCategory');
    if (btnSave) {
        btnSave.textContent = 'Lưu danh mục';
    }
}

/**
 * Vẽ lưới ngày của bộ chọn lịch (Date Range Calendar)
 */
function drawCalendar() {
    const container = document.getElementById('calendarDaysGrid');
    if (!container) return;
    container.innerHTML = '';

    // Số ngày trong tháng đang chọn
    const daysInMonth = new Date(state.calendarCurrentYear, state.calendarCurrentMonth, 0).getDate();
    // Thứ của ngày đầu tiên của tháng (Mon=0, Tue=1, ..., Sun=6)
    let firstDayIndex = new Date(state.calendarCurrentYear, state.calendarCurrentMonth - 1, 1).getDay();
    firstDayIndex = firstDayIndex === 0 ? 6 : firstDayIndex - 1;

    // Số ngày của tháng trước đó
    const prevMonthDays = new Date(state.calendarCurrentYear, state.calendarCurrentMonth - 1, 0).getDate();

    const daysGrid = [];
    
    // 1. Điền các ngày cuối cùng của tháng trước
    for (let i = firstDayIndex - 1; i >= 0; i--) {
        const d = prevMonthDays - i;
        let m = state.calendarCurrentMonth - 1;
        let y = state.calendarCurrentYear;
        if (m < 1) { m = 12; y--; }
        daysGrid.push({ day: d, month: m, year: y, isOtherMonth: true });
    }

    // 2. Điền các ngày của tháng hiện tại
    for (let d = 1; d <= daysInMonth; d++) {
        daysGrid.push({ day: d, month: state.calendarCurrentMonth, year: state.calendarCurrentYear, isOtherMonth: false });
    }

    // 3. Điền các ngày đầu tiên của tháng sau cho đủ 42 ô (6 hàng)
    const remainingCells = 42 - daysGrid.length;
    for (let d = 1; d <= remainingCells; d++) {
        let m = state.calendarCurrentMonth + 1;
        let y = state.calendarCurrentYear;
        if (m > 12) { m = 1; y++; }
        daysGrid.push({ day: d, month: m, year: y, isOtherMonth: true });
    }

    // Cập nhật tiêu đề Tháng / Năm
    const monthTitleEl = document.getElementById('calMonthYearTitle');
    if (monthTitleEl) {
        monthTitleEl.textContent = `Tháng ${state.calendarCurrentMonth} / ${state.calendarCurrentYear}`;
    }

    const start = new Date(state.calendarStartDate);
    const end = state.calendarEndDate ? new Date(state.calendarEndDate) : null;
    const today = new Date();
    const todayStr = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;

    // Kết hợp cả transactions của tháng chính và lịch sử để vẽ dấu chấm
    const hasTxCache = {};
    const checkTxList = (state.transactions || []).concat(state.historyTransactions || []);
    checkTxList.forEach(tx => {
        hasTxCache[tx.date] = true;
    });

    daysGrid.forEach(cell => {
        const dateStr = `${cell.year}-${String(cell.month).padStart(2, '0')}-${String(cell.day).padStart(2, '0')}`;
        const cellDate = new Date(dateStr);
        
        const dayBtn = document.createElement('button');
        dayBtn.type = 'button';
        dayBtn.className = 'calendar-day';
        dayBtn.textContent = cell.day;
        dayBtn.setAttribute('data-date', dateStr);

        if (cell.isOtherMonth) {
            dayBtn.classList.add('other-month');
        }

        if (dateStr === todayStr) {
            dayBtn.classList.add('today');
        }

        // Kiểm tra khoảng ngày được chọn để áp dụng CSS Class
        if (state.calendarStartDate && state.calendarEndDate) {
            if (state.calendarStartDate === state.calendarEndDate) {
                if (dateStr === state.calendarStartDate) {
                    dayBtn.classList.add('selected-single');
                }
            } else {
                if (dateStr === state.calendarStartDate) {
                    dayBtn.classList.add('selected-start');
                } else if (dateStr === state.calendarEndDate) {
                    dayBtn.classList.add('selected-end');
                } else if (cellDate > start && cellDate < end) {
                    dayBtn.classList.add('in-range');
                }
            }
        } else if (state.calendarStartDate && dateStr === state.calendarStartDate) {
            dayBtn.classList.add('selected-single');
        }

        // Vẽ dấu chấm báo hiệu ngày có giao dịch phát sinh
        if (hasTxCache[dateStr]) {
            const dot = document.createElement('span');
            dot.className = 'calendar-day-dot';
            dayBtn.appendChild(dot);
        }

        dayBtn.addEventListener('click', () => {
            handleCalendarDayClick(dateStr);
        });

        container.appendChild(dayBtn);
    });
}

/**
 * Xử lý khi click vào một ngày trên bộ chọn lịch
 */
function handleCalendarDayClick(dateStr) {
    if (!state.calendarStartDate || (state.calendarStartDate && state.calendarEndDate && state.calendarStartDate !== state.calendarEndDate)) {
        // Bắt đầu một khoảng chọn mới tinh
        state.calendarStartDate = dateStr;
        state.calendarEndDate = dateStr; // Click ngày đầu mặc định xem ngày đó
    } else {
        // Đã chọn một mốc trước đó (start == end)
        if (dateStr === state.calendarStartDate) {
            // Nhấp lại vào mốc đang chọn -> Giữ nguyên xem ngày đó
            state.calendarEndDate = dateStr;
        } else {
            const start = new Date(state.calendarStartDate);
            const clicked = new Date(dateStr);
            if (clicked < start) {
                // Đảo chiều nếu nhấp ngày trước start
                state.calendarEndDate = state.calendarStartDate;
                state.calendarStartDate = dateStr;
            } else {
                state.calendarEndDate = dateStr;
            }
        }
    }

    drawCalendar();
    updateCalendarLabel();
    fetchCalendarDataAndRender();
}

/**
 * Cập nhật nhãn khoảng ngày được chọn ở dưới Lịch
 */
function updateCalendarLabel() {
    const rangeTextEl = document.getElementById('calendarSelectedRangeText');
    const resetBtn = document.getElementById('btnResetCalendar');
    if (!rangeTextEl) return;

    const formatDateStr = (dStr) => {
        if (!dStr) return '';
        const parts = dStr.split('-');
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    };

    const today = new Date();
    const todayStr = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;

    if (state.calendarStartDate === todayStr && state.calendarEndDate === todayStr) {
        if (resetBtn) resetBtn.classList.add('d-none');
    } else {
        if (resetBtn) resetBtn.classList.remove('d-none');
    }

    if (state.calendarStartDate === state.calendarEndDate) {
        rangeTextEl.textContent = formatDateStr(state.calendarStartDate);
    } else {
        rangeTextEl.textContent = `${formatDateStr(state.calendarStartDate)} - ${formatDateStr(state.calendarEndDate)}`;
    }
}

/**
 * Tải dữ liệu của các tháng nằm trong khoảng chọn lịch và lọc hiển thị
 */
async function fetchCalendarDataAndRender() {
    if (!state.calendarStartDate) return;
    
    const startStr = state.calendarStartDate;
    const endStr = state.calendarEndDate || startStr;
    
    const startParts = startStr.split('-');
    const endParts = endStr.split('-');
    
    const startYear = parseInt(startParts[0]);
    const startMonth = parseInt(startParts[1]);
    const endYear = parseInt(endParts[0]);
    const endMonth = parseInt(endParts[1]);
    
    const monthsToFetch = [];
    let currYear = startYear;
    let currMonth = startMonth;
    
    // Tìm các tháng nằm trong khoảng ngày
    while (currYear < endYear || (currYear === endYear && currMonth <= endMonth)) {
        monthsToFetch.push(`${currYear}-${String(currMonth).padStart(2, '0')}`);
        currMonth++;
        if (currMonth > 12) {
            currMonth = 1;
            currYear++;
        }
    }
    
    try {
        console.log('[DEBUG] monthsToFetch:', monthsToFetch);
        const fetchPromises = monthsToFetch.map(async m => {
            const url = `api/transactions.php?month=${m}`;
            const response = await fetch(url);
            const text = await response.text();
            try {
                return JSON.parse(text);
            } catch (jsonErr) {
                console.error(`[DEBUG ERROR] Server returned invalid JSON for URL: ${url}. Response body:`, text);
                throw jsonErr;
            }
        });
        
        const responses = await Promise.all(fetchPromises);
        
        let allTx = [];
        responses.forEach(res => {
            if (res.status === 'success' && res.data && res.data.transactions) {
                allTx = allTx.concat(res.data.transactions);
            }
        });
        
        // Lọc chính xác các giao dịch nằm trong khoảng ngày
        const startDate = new Date(startStr);
        const endDate = new Date(endStr);
        
        state.historyTransactions = allTx.filter(tx => {
            const txDate = new Date(tx.date);
            return txDate >= startDate && txDate <= endDate;
        });
        
        // Cập nhật lại giao diện Lịch sử giao dịch
        renderTransactions();
        
    } catch (error) {
        console.error('Error fetching calendar transactions:', error);
        showToast('Không thể tải dữ liệu giao dịch theo khoảng ngày!', 'danger');
    }
}

/**
 * Lọc danh mục hiển thị trong Modal theo loại Thu/Chi
 */
function filterModalCategories(type, selectedCatId = '') {
    const select = document.getElementById('txCategory');
    if (!select) return;

    select.innerHTML = '';
    const filtered = state.settings.categories.filter(cat => cat.type === type);

    filtered.forEach(cat => {
        const opt = document.createElement('option');
        opt.value = cat.id;
        opt.textContent = cat.name;
        if (cat.id === selectedCatId) {
            opt.selected = true;
        }
        select.appendChild(opt);
    });

    if (filtered.length === 0) {
        const opt = document.createElement('option');
        opt.value = 'other';
        opt.textContent = 'Khác';
        select.appendChild(opt);
    }
}

/**
 * Định dạng tiền tệ theo thiết lập quốc gia/đơn vị tiền tệ
 */
function formatCurrency(amount) {
    const currency = state.settings.currency || 'VND';
    if (currency === 'VND') {
        return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(amount).replace('₫', '₫');
    } else if (currency === 'USD') {
        return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(amount);
    } else {
        return new Intl.NumberFormat('de-DE', { style: 'currency', currency: 'EUR' }).format(amount);
    }
}

/**
 * Định dạng hiển thị ngày tiếng Việt gọn
 */
function formatDisplayDate(dateStr) {
    const date = new Date(dateStr);
    const day = String(date.getDate()).padStart(2, '0');
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const year = date.getFullYear();

    // Lấy ngày trong tuần tiếng Việt
    const weekdays = ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy'];
    const dayName = weekdays[date.getDay()];

    const today = new Date();
    const yesterday = new Date();
    yesterday.setDate(today.getDate() - 1);

    if (date.toDateString() === today.toDateString()) {
        return `Hôm nay, ${day}/${month}/${year}`;
    } else if (date.toDateString() === yesterday.toDateString()) {
        return `Hôm qua, ${day}/${month}/${year}`;
    }

    return `${dayName}, ${day}/${month}/${year}`;
}

/**
 * Hiển thị Toast thông báo nhanh gọn
 */
function showToast(message, type = 'success') {
    const toastEl = document.getElementById('appToast');
    const toastIcon = document.getElementById('toastIcon');
    const toastMsg = document.getElementById('toastMessage');

    if (!toastEl) return;

    // Reset các class màu sắc cũ
    toastEl.classList.remove('bg-success', 'bg-danger', 'bg-warning', 'bg-info');
    toastIcon.className = 'bi fs-5';

    // Thiết lập màu sắc và icon phù hợp
    if (type === 'success') {
        toastEl.classList.add('bg-success');
        toastIcon.classList.add('bi-check-circle-fill');
    } else if (type === 'danger') {
        toastEl.classList.add('bg-danger');
        toastIcon.classList.add('bi-exclamation-triangle-fill');
    } else if (type === 'warning') {
        toastEl.classList.add('bg-warning', 'text-dark');
        toastIcon.classList.add('bi-exclamation-circle-fill');
    } else {
        toastEl.classList.add('bg-info');
        toastIcon.classList.add('bi-info-circle-fill');
    }

    toastMsg.textContent = message;

    const toast = new bootstrap.Toast(toastEl);
    toast.show();
}

/**
 * ----------------------------------------------------
 * RENDER TAB 1: DASHBOARD (TỔNG QUAN)
 * ----------------------------------------------------
 */
function renderDashboard() {
    let totalIncome = 0;
    let totalExpense = 0;
    let countIncome = 0;
    let countExpense = 0;

    // Tính toán số liệu tổng quan
    state.transactions.forEach(tx => {
        const { realIncome, realExpense } = getRealTxAmounts(tx);
        if (realIncome > 0) {
            totalIncome += realIncome;
            countIncome++;
        }
        if (realExpense > 0) {
            totalExpense += realExpense;
            countExpense++;
        }
    });

    const budget = state.budget || state.settings.default_budget || 0;
    const netBalance = totalIncome - totalExpense;
    const remainingBudget = budget - totalExpense;

    // Ghi số liệu lên thẻ giao diện
    document.getElementById('stat-total-income').textContent = formatCurrency(totalIncome);
    document.getElementById('stat-count-income').textContent = `${countIncome} khoản thu`;

    document.getElementById('stat-total-expense').textContent = formatCurrency(totalExpense);
    document.getElementById('stat-count-expense').textContent = `${countExpense} khoản chi`;

    document.getElementById('stat-total-budget').textContent = formatCurrency(budget);

    // Tính % tiến độ ngân sách
    const spentPercent = budget > 0 ? Math.min(Math.round((totalExpense / budget) * 100), 100) : 0;
    document.getElementById('stat-budget-progress-text').textContent = `Đã chi ${spentPercent}%`;

    // Cập nhật tích lũy ròng
    const netBalanceEl = document.getElementById('stat-net-balance');
    const balanceStatusEl = document.getElementById('stat-balance-status');
    const balanceIconBg = document.getElementById('stat-balance-icon-bg');
    
    netBalanceEl.textContent = formatCurrency(netBalance);
    
    if (netBalance > 0) {
        netBalanceEl.className = 'fw-bold text-success mb-1';
        balanceStatusEl.textContent = 'Thặng dư tích lũy dương';
        balanceIconBg.className = 'icon-stat bg-success text-white rounded-3';
    } else if (netBalance < 0) {
        netBalanceEl.className = 'fw-bold text-danger mb-1';
        balanceStatusEl.textContent = 'Thâm hụt tài chính';
        balanceIconBg.className = 'icon-stat bg-danger text-white rounded-3';
    } else {
        netBalanceEl.className = 'fw-bold text-dark mb-1';
        balanceStatusEl.textContent = 'Cân bằng thu chi';
        balanceIconBg.className = 'icon-stat bg-secondary text-white rounded-3';
    }

    // Cập nhật thanh tiến trình ngân sách
    const progressBar = document.getElementById('dashboard-budget-progress');
    const remainingBudgetEl = document.getElementById('stat-remaining-budget');
    const spentTextEl = document.getElementById('stat-budget-spent-text');
    const budgetBadge = document.getElementById('stat-budget-badge');

    progressBar.style.width = `${spentPercent}%`;
    remainingBudgetEl.textContent = formatCurrency(remainingBudget);
    spentTextEl.textContent = `Đã dùng: ${formatCurrency(totalExpense)}`;

    // Reset màu thanh tiến trình
    progressBar.className = 'progress-bar rounded-pill transition-all';
    
    if (spentPercent < 60) {
        progressBar.classList.add('bg-success');
        budgetBadge.textContent = 'An toàn';
        budgetBadge.className = 'badge bg-success-subtle text-success rounded-pill fw-semibold';
        remainingBudgetEl.className = 'fw-bold fs-5 text-success d-block';
    } else if (spentPercent < 90) {
        progressBar.classList.add('bg-warning', 'text-dark');
        budgetBadge.textContent = 'Cảnh báo chi tiêu';
        budgetBadge.className = 'badge bg-warning-subtle text-warning rounded-pill fw-semibold';
        remainingBudgetEl.className = 'fw-bold fs-5 text-warning d-block';
    } else {
        progressBar.classList.add('bg-danger');
        budgetBadge.textContent = 'Vượt hạn mức';
        budgetBadge.className = 'badge bg-danger-subtle text-danger rounded-pill fw-semibold';
        remainingBudgetEl.className = 'fw-bold fs-5 text-danger d-block';
    }

    // Render danh sách 5 giao dịch gần đây nhất
    renderRecentTransactionsList();

    // Render biểu đồ cơ cấu tròn thu gọn bên phải
    renderMiniChart();
}

/**
 * Danh sách giao dịch gần đây trên Dashboard
 */
function renderRecentTransactionsList() {
    const container = document.getElementById('dashboardRecentList');
    if (!container) return;

    if (state.transactions.length === 0) {
        container.innerHTML = `
            <div class="text-center py-5">
                <div class="text-muted mb-3"><i class="bi bi-journal-x fs-1 opacity-50"></i></div>
                <p class="text-muted mb-0 small">Chưa có giao dịch nào trong tháng này.</p>
            </div>
        `;
        return;
    }

    // Lấy tối đa 5 giao dịch mới nhất
    const recent = state.transactions.slice(0, 5);
    let html = '';

    recent.forEach(tx => {
        const cat = state.settings.categories.find(c => c.id === tx.category) || {
            name: 'Khác', icon: 'bi-three-dots', color: '#868e96'
        };
        const isInternal = getRealTxAmounts(tx).isInternal;
        const sign = tx.type === 'income' ? '+' : '-';
        const colorClass = isInternal ? 'text-secondary' : (tx.type === 'income' ? 'text-success' : 'text-danger');
        const badgeHtml = isInternal ? '<span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-10 me-1">Chuyển nội bộ</span>' : '';

        html += `
            <div class="transaction-item">
                <div class="d-flex align-items-center flex-grow-1 min-width-0">
                    <div class="tx-icon-wrapper" style="background-color: ${cat.color};">
                        <i class="bi ${cat.icon}"></i>
                    </div>
                    <div class="tx-details">
                        <div class="tx-title text-gray-900">${tx.title}</div>
                        <div class="tx-notes small text-muted">${badgeHtml}${cat.name} • ${formatDisplayDate(tx.date)}</div>
                    </div>
                </div>
                <div class="tx-amount-actions">
                    <span class="tx-amount ${colorClass}">${sign}${formatCurrency(tx.amount)}</span>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
}

/**
 * Biểu đồ tròn mini bên phải Dashboard
 */
function renderMiniChart() {
    const canvas = document.getElementById('miniCategoryChart');
    const legendContainer = document.getElementById('miniChartLegend');
    if (!canvas || !legendContainer) return;

    // Phân tích cơ cấu chi tiêu thật
    const expenseTx = state.transactions.filter(tx => tx.type === 'expense' && !getRealTxAmounts(tx).isInternal);
    
    // Gom nhóm chi tiêu theo danh mục
    const categoryTotals = {};
    expenseTx.forEach(tx => {
        categoryTotals[tx.category] = (categoryTotals[tx.category] || 0) + parseFloat(tx.amount);
    });

    // Sắp xếp dữ liệu biểu đồ
    const dataLabels = [];
    const dataValues = [];
    const dataColors = [];

    const isDark = document.body.classList.contains('dark-theme');
    const textThemeColor = isDark ? '#f1f5f9' : '#1e293b';

    Object.keys(categoryTotals).forEach(catId => {
        const cat = state.settings.categories.find(c => c.id === catId) || {
            name: 'Khác', color: '#868e96'
        };
        dataLabels.push(cat.name);
        dataValues.push(categoryTotals[catId]);
        dataColors.push(cat.color);
    });

    // Nếu không có chi tiêu nào
    if (dataValues.length === 0) {
        legendContainer.innerHTML = '';
        if (miniCategoryChartInstance) {
            miniCategoryChartInstance.destroy();
            miniCategoryChartInstance = null;
        }
        canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
        
        // Vẽ trạng thái trống lên canvas
        const ctx = canvas.getContext('2d');
        ctx.save();
        ctx.fillStyle = isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.03)';
        ctx.beginPath();
        ctx.arc(110, 110, 80, 0, 2 * Math.PI);
        ctx.fill();
        ctx.fillStyle = isDark ? '#94a3b8' : '#64748b';
        ctx.font = '13px Outfit';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText('Không có dữ liệu chi', 110, 110);
        ctx.restore();
        return;
    }

    // Khởi tạo/Cập nhật Chart.js
    if (miniCategoryChartInstance) {
        miniCategoryChartInstance.destroy();
    }

    const ctx = canvas.getContext('2d');
    miniCategoryChartInstance = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: dataLabels,
            datasets: [{
                data: dataValues,
                backgroundColor: dataColors,
                borderWidth: isDark ? 2 : 1,
                borderColor: isDark ? '#131c2e' : '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ` ${context.label}: ${formatCurrency(context.raw)}`;
                        }
                    }
                }
            },
            cutout: '70%'
        }
    });

    // Render chú thích màu
    let legendHtml = '';
    dataLabels.forEach((label, idx) => {
        legendHtml += `
            <div class="legend-item">
                <span class="legend-color" style="background-color: ${dataColors[idx]};"></span>
                <span class="text-muted" style="font-size: 11px;">${label}</span>
            </div>
        `;
    });
    legendContainer.innerHTML = legendHtml;
}


/**
 * ----------------------------------------------------
 * RENDER TAB 2: TRANSACTIONS (LỊCH SỬ GIAO DỊCH)
 * ----------------------------------------------------
 */
function renderTransactions() {
    // 1. Cập nhật bộ lọc danh mục tại giao diện
    const filterCatSelect = document.getElementById('filterCategory');
    if (filterCatSelect) {
        const currentVal = filterCatSelect.value;
        filterCatSelect.innerHTML = '<option value="all">Tất cả danh mục</option>';
        state.settings.categories.forEach(cat => {
            const opt = document.createElement('option');
            opt.value = cat.id;
            opt.textContent = `${cat.type === 'income' ? '● Thu' : '● Chi'} - ${cat.name}`;
            filterCatSelect.appendChild(opt);
        });
        filterCatSelect.value = currentVal;
    }

    // 2. Thu thập tiêu chí lọc
    const searchQuery = (document.getElementById('filterSearch')?.value || '').toLowerCase().trim();
    const filterType = document.getElementById('filterType')?.value || 'all';
    const filterCat = document.getElementById('filterCategory')?.value || 'all';

    // 3. Tiến hành lọc giao dịch
    const txSource = (state.activeTab === 'tab-transactions') ? (state.historyTransactions || []) : state.transactions;
    const filteredList = txSource.filter(tx => {
        // Tìm kiếm mô tả / ghi chú
        const matchQuery = tx.title.toLowerCase().includes(searchQuery) || 
                           (tx.notes && tx.notes.toLowerCase().includes(searchQuery));
        // Lọc loại
        const matchType = filterType === 'all' || tx.type === filterType;
        // Lọc danh mục
        const matchCat = filterCat === 'all' || tx.category === filterCat;

        return matchQuery && matchType && matchCat;
    });

    // Cập nhật nhãn kết quả bộ lọc
    const resultsCountEl = document.getElementById('filterResultsCount');
    const resultsSumEl = document.getElementById('filterResultsSum');

    if (resultsCountEl) {
        resultsCountEl.textContent = `Tìm thấy ${filteredList.length} giao dịch`;
    }

    if (resultsSumEl) {
        let sumExpense = 0;
        let sumIncome = 0;
        filteredList.forEach(tx => {
            const { realIncome, realExpense } = getRealTxAmounts(tx);
            sumExpense += realExpense;
            sumIncome += realIncome;
        });
        resultsSumEl.textContent = `Chi: ${formatCurrency(sumExpense)} | Thu: ${formatCurrency(sumIncome)}`;
    }

    // 4. Nhóm giao dịch lọc được theo ngày
    const groups = {};
    filteredList.forEach(tx => {
        if (!groups[tx.date]) {
            groups[tx.date] = {
                date: tx.date,
                transactions: [],
                dayIncome: 0,
                dayExpense: 0
            };
        }
        groups[tx.date].transactions.push(tx);
        
        const { realIncome, realExpense } = getRealTxAmounts(tx);
        groups[tx.date].dayIncome += realIncome;
        groups[tx.date].dayExpense += realExpense;
    });

    // Sắp xếp ngày giảm dần
    const sortedDates = Object.keys(groups).sort((a, b) => b.localeCompare(a));
    const container = document.getElementById('transactionsTimeline');

    if (!container) return;

    if (sortedDates.length === 0) {
        container.innerHTML = `
            <div class="text-center py-5">
                <div class="text-muted mb-3"><i class="bi bi-search fs-1 opacity-50"></i></div>
                <p class="text-muted mb-0 small">Không tìm thấy giao dịch nào khớp bộ lọc.</p>
            </div>
        `;
        return;
    }

    let html = '';
    sortedDates.forEach(dateStr => {
        const group = groups[dateStr];
        
        // Vẽ header ngày
        let dailySummaryHtml = '';
        if (group.dayIncome > 0 && group.dayExpense > 0) {
            dailySummaryHtml = `<span class="text-success small fw-semibold">+${formatCurrency(group.dayIncome)}</span> / <span class="text-danger small fw-semibold">-${formatCurrency(group.dayExpense)}</span>`;
        } else if (group.dayIncome > 0) {
            dailySummaryHtml = `<span class="text-success small fw-semibold">+${formatCurrency(group.dayIncome)}</span>`;
        } else if (group.dayExpense > 0) {
            dailySummaryHtml = `<span class="text-danger small fw-semibold">-${formatCurrency(group.dayExpense)}</span>`;
        }

        html += `
            <div class="timeline-date-group">
                <div class="timeline-date-header">
                    <span>${formatDisplayDate(dateStr)}</span>
                    <span class="small font-monospace">${dailySummaryHtml}</span>
                </div>
        `;

        // Vẽ các giao dịch trong ngày
        group.transactions.forEach(tx => {
            const cat = state.settings.categories.find(c => c.id === tx.category) || {
                name: 'Khác', icon: 'bi-three-dots', color: '#868e96'
            };
            const isInternal = getRealTxAmounts(tx).isInternal;
            const sign = tx.type === 'income' ? '+' : '-';
            const colorClass = isInternal ? 'text-secondary' : (tx.type === 'income' ? 'text-success' : 'text-danger');
            const badgeHtml = isInternal ? '<span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-10 me-1">Chuyển nội bộ</span>' : '';

            // Tìm tên nguồn thanh toán
            let sourceName = 'Tiền mặt';
            if (tx.payment_source && tx.payment_source !== 'cash') {
                const acc = (state.settings.accounts || []).find(a => a.id === tx.payment_source);
                sourceName = acc ? acc.name : 'TK khác';
            }

            html += `
                <div class="transaction-item" data-id="${tx.id}">
                    <div class="d-flex align-items-center flex-grow-1 min-width-0">
                        <div class="tx-icon-wrapper" style="background-color: ${cat.color};">
                            <i class="bi ${cat.icon}"></i>
                        </div>
                        <div class="tx-details">
                            <div class="tx-title text-gray-900">${tx.title}</div>
                            <div class="tx-notes small text-muted">
                                ${badgeHtml}
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-10 me-1">${sourceName}</span>
                                ${cat.name} ${tx.notes ? `• ${tx.notes}` : ''}
                            </div>
                        </div>
                    </div>
                    <div class="tx-amount-actions">
                        <span class="tx-amount ${colorClass}">${sign}${formatCurrency(tx.amount)}</span>
                        
                        <div class="tx-actions">
                            <button class="btn-action-sm btn-edit-tx" title="Sửa giao dịch" onclick="editTransaction('${tx.id}', '${tx.date.substring(0, 7)}')">
                                <i class="bi bi-pencil-fill"></i>
                            </button>
                            <button class="btn-action-sm btn-delete-tx text-danger" title="Xóa giao dịch" onclick="deleteTransaction('${tx.id}', '${tx.date.substring(0, 7)}')">
                                <i class="bi bi-trash-fill"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        });

        html += `</div>`; // Đóng timeline-date-group
    });

    container.innerHTML = html;
}

/**
 * Xóa một giao dịch
 */
async function deleteTransaction(txId, month) {
    if (!confirm('Bạn có chắc chắn muốn xóa giao dịch này?')) return;

    try {
        const res = await fetch(`api/transactions.php?id=${encodeURIComponent(txId)}&month=${encodeURIComponent(month)}`, {
            method: 'DELETE'
        }).then(r => r.json());

        if (checkJsonAuth(res)) return;

        if (res.status === 'success') {
            showToast('Đã xóa giao dịch thành công!', 'success');
            fetchData();
        } else {
            showToast(res.message || 'Xóa giao dịch thất bại!', 'danger');
        }
    } catch (e) {
        console.error(e);
        showToast('Lỗi hệ thống khi xóa giao dịch!', 'danger');
    }
}

/**
 * Sửa giao dịch (mở modal điền sẵn thông tin)
 */
function editTransaction(txId, month) {
    const tx = state.transactions.find(t => t.id === txId);
    if (!tx) return;

    resetTransactionForm();

    // Điền dữ liệu vào form modal
    document.getElementById('txId').value = tx.id;
    document.getElementById('txOldMonth').value = month;
    document.getElementById('txTitle').value = tx.title;
    document.getElementById('txAmount').value = tx.amount;
    document.getElementById('txDate').value = tx.date;
    document.getElementById('txNotes').value = tx.notes || '';
    document.getElementById('txPaymentSource').value = tx.payment_source || 'cash';

    // Cập nhật radio button loại giao dịch
    if (tx.type === 'income') {
        document.getElementById('typeIncome').checked = true;
        filterModalCategories('income', tx.category);
    } else {
        document.getElementById('typeExpense').checked = true;
        filterModalCategories('expense', tx.category);
    }

    document.getElementById('transactionModalLabel').textContent = 'Chỉnh sửa giao dịch';
    
    const modal = new bootstrap.Modal(document.getElementById('transactionModal'));
    modal.show();
}

// Gắn các hàm xóa/sửa vào phạm vi window để onclick gọi trực tiếp được
window.deleteTransaction = deleteTransaction;
window.editTransaction = editTransaction;


/**
 * ----------------------------------------------------
 * RENDER TAB 3: ANALYTICS (BIỂU ĐỒ BÁO CÁO)
 * ----------------------------------------------------
 */
function renderAnalytics() {
    // 1. Phân tích số liệu thống kê bổ sung
    let totalExpense = 0;
    let totalIncome = 0;
    const spentDays = new Set();
    const dailySpending = {};
    let maxSpending = 0;
    let maxSpendingDate = 'Chưa có chi tiêu';

    state.transactions.forEach(tx => {
        const { realIncome, realExpense } = getRealTxAmounts(tx);
        if (realExpense > 0) {
            totalExpense += realExpense;
            spentDays.add(tx.date);
            dailySpending[tx.date] = (dailySpending[tx.date] || 0) + realExpense;
            
            if (dailySpending[tx.date] > maxSpending) {
                maxSpending = dailySpending[tx.date];
                maxSpendingDate = formatDisplayDate(tx.date);
            }
        }
        if (realIncome > 0) {
            totalIncome += realIncome;
        }
    });

    // Trung bình chi tiêu ngày
    const daysCount = spentDays.size;
    const avgSpending = daysCount > 0 ? (totalExpense / daysCount) : 0;
    document.getElementById('analysis-avg-spending').textContent = formatCurrency(avgSpending);
    document.getElementById('analysis-avg-spending-days').textContent = `Chia cho ${daysCount} ngày thực tế có chi tiêu`;

    // Chi tiêu ngày cao nhất
    document.getElementById('analysis-max-spending').textContent = formatCurrency(maxSpending);
    document.getElementById('analysis-max-spending-date').textContent = maxSpendingDate;

    // Tỷ trọng tiết kiệm ròng
    const savingsRateEl = document.getElementById('analysis-savings-rate');
    const savingsRateStatusEl = document.getElementById('analysis-savings-rate-status');
    const savingsRate = totalIncome > 0 ? Math.round(((totalIncome - totalExpense) / totalIncome) * 100) : 0;

    savingsRateEl.textContent = `${savingsRate}%`;
    if (savingsRate > 20) {
        savingsRateEl.className = 'fw-bold text-success mb-1';
        savingsRateStatusEl.textContent = 'Mức tích lũy lý tưởng! Hãy duy trì';
    } else if (savingsRate > 0) {
        savingsRateEl.className = 'fw-bold text-warning mb-1';
        savingsRateStatusEl.textContent = 'Mức tích lũy khá thấp. Nên thắt chặt hơn';
    } else {
        savingsRateEl.className = 'fw-bold text-danger mb-1';
        savingsRateStatusEl.textContent = 'Đang âm tiết kiệm! Chi tiêu nhiều hơn thu nhập';
    }

    // 2. Render bảng phân tích chi tiết danh mục
    renderCategoryTable(totalExpense);

    // 3. Vẽ hai biểu đồ lớn
    renderDetailedCharts();
}

/**
 * Render bảng thống kê danh mục chi tiêu
 */
function renderCategoryTable(totalExpense) {
    const tableBody = document.getElementById('categoryTableBody');
    if (!tableBody) return;

    // Gom dữ liệu
    const categoryStats = {};
    state.transactions.filter(tx => tx.type === 'expense' && !getRealTxAmounts(tx).isInternal).forEach(tx => {
        if (!categoryStats[tx.category]) {
            categoryStats[tx.category] = { amount: 0, count: 0 };
        }
        categoryStats[tx.category].amount += parseFloat(tx.amount);
        categoryStats[tx.category].count++;
    });

    const sortedCats = Object.keys(categoryStats).sort((a, b) => categoryStats[b].amount - categoryStats[a].amount);
    
    if (sortedCats.length === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center py-4 text-muted small">Không có khoản chi nào trong tháng.</td>
            </tr>
        `;
        return;
    }

    let html = '';
    sortedCats.forEach(catId => {
        const cat = state.settings.categories.find(c => c.id === catId) || {
            name: 'Khác', icon: 'bi-three-dots', color: '#868e96'
        };
        const stats = categoryStats[catId];
        const percent = totalExpense > 0 ? Math.round((stats.amount / totalExpense) * 100) : 0;

        html += `
            <tr>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center text-white rounded-circle" style="background-color: ${cat.color}; width: 28px; height: 28px; font-size: 14px;">
                            <i class="bi ${cat.icon}"></i>
                        </span>
                        <span class="fw-semibold text-gray-900">${cat.name}</span>
                    </div>
                </td>
                <td class="text-secondary">${stats.count} giao dịch</td>
                <td class="text-end fw-bold text-gray-900">${formatCurrency(stats.amount)}</td>
                <td class="text-end fw-semibold text-muted">${percent}%</td>
                <td>
                    <div class="progress rounded-pill bg-light" style="height: 6px;">
                        <div class="progress-bar rounded-pill" style="width: ${percent}%; background-color: ${cat.color};"></div>
                    </div>
                </td>
            </tr>
        `;
    });

    tableBody.innerHTML = html;
}

/**
 * Vẽ các biểu đồ trang Analytics
 */
function renderDetailedCharts() {
    const isDark = document.body.classList.contains('dark-theme');
    const textThemeColor = isDark ? '#94a3b8' : '#64748b';
    const gridThemeColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.05)';

    // --- BIỂU ĐỒ 1: CƠ CẤU CHI TIÊU (DOUGHNUT) ---
    const categoryCanvas = document.getElementById('categoryChart');
    const legendContainer = document.getElementById('categoryLegend');

    if (categoryCanvas && legendContainer) {
        const expenseTx = state.transactions.filter(tx => tx.type === 'expense' && !getRealTxAmounts(tx).isInternal);
        const totals = {};
        expenseTx.forEach(tx => {
            totals[tx.category] = (totals[tx.category] || 0) + parseFloat(tx.amount);
        });

        const labels = [];
        const values = [];
        const colors = [];

        Object.keys(totals).forEach(catId => {
            const cat = state.settings.categories.find(c => c.id === catId) || { name: 'Khác', color: '#868e96' };
            labels.push(cat.name);
            values.push(totals[catId]);
            colors.push(cat.color);
        });

        if (categoryChartInstance) categoryChartInstance.destroy();

        if (values.length > 0) {
            categoryChartInstance = new Chart(categoryCanvas, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: values,
                        backgroundColor: colors,
                        borderWidth: isDark ? 2 : 1,
                        borderColor: isDark ? '#131c2e' : '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(c) { return ` ${c.label}: ${formatCurrency(c.raw)}`; }
                            }
                        }
                    },
                    cutout: '65%'
                }
            });

            // Vẽ bảng màu chú giải chi tiết
            let legendHtml = '';
            labels.forEach((lbl, index) => {
                const percent = Math.round((values[index] / values.reduce((a,b)=>a+b,0)) * 100);
                legendHtml += `
                    <div class="legend-item bg-light border px-2 py-1 rounded-3">
                        <span class="legend-color" style="background-color: ${colors[index]};"></span>
                        <span class="text-muted fw-semibold" style="font-size: 11px;">${lbl}: ${percent}%</span>
                    </div>
                `;
            });
            legendContainer.innerHTML = legendHtml;
        } else {
            legendContainer.innerHTML = '';
            categoryCanvas.getContext('2d').clearRect(0, 0, categoryCanvas.width, categoryCanvas.height);
            // Trạng thái trống
            const ctx = categoryCanvas.getContext('2d');
            ctx.save();
            ctx.fillStyle = isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.03)';
            ctx.beginPath();
            ctx.arc(125, 125, 90, 0, 2*Math.PI);
            ctx.fill();
            ctx.fillStyle = textThemeColor;
            ctx.font = '14px Outfit';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText('Chưa có chi tiêu', 125, 125);
            ctx.restore();
        }
    }

    // --- BIỂU ĐỒ 2: XU HƯỚNG THU CHI THEO NGÀY (LINE CHART) ---
    const trendCanvas = document.getElementById('trendChart');
    if (trendCanvas) {
        // Tạo nhãn ngày từ ngày 1 đến cuối tháng
        const [year, month] = state.currentMonth.split('-');
        const lastDay = new Date(parseInt(year), parseInt(month), 0).getDate();
        
        const daysLabels = [];
        const dailyExpenses = Array(lastDay).fill(0);
        const dailyIncomes = Array(lastDay).fill(0);

        for (let i = 1; i <= lastDay; i++) {
            daysLabels.push(`${i}`);
        }

        // Lấp đầy dữ liệu thực tế (chỉ Thu/Chi thật)
        state.transactions.forEach(tx => {
            const dateObj = new Date(tx.date);
            const d = dateObj.getDate();
            if (d >= 1 && d <= lastDay) {
                const index = d - 1;
                const { realIncome, realExpense } = getRealTxAmounts(tx);
                dailyIncomes[index] += realIncome;
                dailyExpenses[index] += realExpense;
            }
        });

        if (trendChartInstance) trendChartInstance.destroy();

        trendChartInstance = new Chart(trendCanvas, {
            type: 'line',
            data: {
                labels: daysLabels,
                datasets: [
                    {
                        label: 'Khoản chi (-)',
                        data: dailyExpenses,
                        borderColor: '#fa5252',
                        backgroundColor: 'rgba(250, 82, 82, 0.05)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2,
                        pointBackgroundColor: '#fa5252',
                        pointHoverRadius: 6
                    },
                    {
                        label: 'Khoản thu (+)',
                        data: dailyIncomes,
                        borderColor: '#12b886',
                        backgroundColor: 'rgba(18, 184, 134, 0.05)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2,
                        pointBackgroundColor: '#12b886',
                        pointHoverRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: { color: textThemeColor, font: { family: 'Outfit' } }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(c) {
                                return ` ${c.dataset.label}: ${formatCurrency(c.raw)}`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: textThemeColor, font: { family: 'Outfit' } }
                    },
                    y: {
                        grid: { color: gridThemeColor },
                        ticks: { color: textThemeColor, font: { family: 'Outfit' } }
                    }
                }
            }
        });
    }
}


/**
 * ----------------------------------------------------
 * RENDER TAB 4: SETTINGS (CẤU HÌNH)
 * ----------------------------------------------------
 */
function renderSettings() {
    // Điền cấu hình chung vào Form
    const budgetInput = document.getElementById('settingsDefaultBudget');
    const currencySelect = document.getElementById('settingsCurrency');

    if (budgetInput) {
        budgetInput.value = state.settings.default_budget || 10000000;
    }
    if (currencySelect) {
        currencySelect.value = state.settings.currency || 'VND';
    }

    // Render danh sách quản lý danh mục chi tiêu/thu nhập
    renderSettingsCategoriesList();
}

/**
 * Render danh sách quản lý danh mục tại Settings
 */
function renderSettingsCategoriesList() {
    const tbody = document.getElementById('settingsCategoriesList');
    if (!tbody) return;

    if (state.settings.categories.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="4" class="text-center py-4 text-muted small">Không tìm thấy danh mục nào.</td>
            </tr>
        `;
        return;
    }

    let html = '';
    state.settings.categories.forEach(cat => {
        const typeBadge = cat.type === 'income' 
            ? '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Khoản thu</span>' 
            : '<span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">Khoản chi</span>';

        html += `
            <tr>
                <td>
                    <div class="d-flex align-items-center">
                        <div class="tx-icon-wrapper" style="background-color: ${cat.color}; width: 34px; height: 34px; border-radius: 8px; font-size: 16px;">
                            <i class="bi ${cat.icon}"></i>
                        </div>
                    </div>
                </td>
                <td class="fw-semibold text-gray-900">${cat.name}</td>
                <td>${typeBadge}</td>
                <td class="text-end">
                    <div class="d-flex justify-content-end gap-2">
                        <button class="btn-action-sm" title="Sửa" onclick="editCategory('${cat.id}')">
                            <i class="bi bi-pencil-fill"></i>
                        </button>
                        <button class="btn-action-sm text-danger" title="Xóa" onclick="deleteCategory('${cat.id}')">
                            <i class="bi bi-trash-fill"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
}

/**
 * Sửa danh mục (điền vào form)
 */
function editCategory(catId) {
    const cat = state.settings.categories.find(c => c.id === catId);
    if (!cat) return;

    document.getElementById('catId').value = cat.id;
    document.getElementById('catName').value = cat.name;
    document.getElementById('catType').value = cat.type;
    document.getElementById('catColor').value = cat.color;
    document.getElementById('catColorHex').textContent = cat.color.toUpperCase();
    document.getElementById('catIcon').value = cat.icon;
    
    document.getElementById('categoryModalLabel').textContent = 'Chỉnh sửa danh mục';
    document.getElementById('btnSaveCategory').textContent = 'Cập nhật danh mục';
    
    const modal = new bootstrap.Modal(document.getElementById('categoryModal'));
    modal.show();
}

/**
 * Xóa danh mục
 */
async function deleteCategory(catId) {
    if (!confirm('Bạn có chắc chắn muốn xóa danh mục này? Các giao dịch hiện có thuộc danh mục này vẫn được giữ nguyên.')) return;

    const filtered = state.settings.categories.filter(c => c.id !== catId);

    try {
        const res = await fetch('api/settings.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ categories: filtered })
        }).then(r => r.json());

        if (checkJsonAuth(res)) return;

        if (res.status === 'success') {
            showToast('Đã xóa danh mục!', 'success');
            fetchData();
        } else {
            showToast(res.message || 'Xóa danh mục thất bại!', 'danger');
        }
    } catch (e) {
        console.error(e);
        showToast('Có lỗi khi xóa danh mục!', 'danger');
    }
}

// Gắn các hàm xóa/sửa danh mục vào window để gọi từ onclick
window.editCategory = editCategory;
window.deleteCategory = deleteCategory;

/**
 * Lấy dữ liệu phân tích năm từ API
 */
async function fetchYearlyData() {
    try {
        const res = await fetch(`api/yearly_analytics.php?year=${state.yearlySelectedYear}`).then(r => r.json());
        if (checkJsonAuth(res)) return;
        if (res.status === 'success') {
            renderYearlyAnalytics(res.data.months, res.data.year);
        } else {
            showToast('Không thể tải dữ liệu báo cáo năm!', 'danger');
        }
    } catch (e) {
        console.error(e);
        showToast('Lỗi hệ thống khi tải báo cáo năm!', 'danger');
    }
}

/**
 * Render giao diện báo cáo phân tích theo năm
 */
function renderYearlyAnalytics(monthsData, year) {
    // Vẽ thanh timeline toàn cục
    renderTimeline();

    // 1. Cập nhật tiêu đề và nhãn năm
    const headerTitle = document.getElementById('yearlyHeaderTitle');
    if (headerTitle) {
        headerTitle.textContent = `Phân tích tài chính năm ${year}`;
    }
    
    document.getElementById('yearly-income-sub').textContent = `Năm ${year}`;
    document.getElementById('yearly-expense-sub').textContent = `Năm ${year}`;
    
    // 2. Tính toán các chỉ số tổng hợp
    let totalIncome = 0;
    let totalExpense = 0;
    let activeMonthsCount = 0;
    
    Object.keys(monthsData).forEach(m => {
        const monthData = monthsData[m];
        totalIncome += parseFloat(monthData.income);
        totalExpense += parseFloat(monthData.expense);
        if (parseFloat(monthData.income) > 0 || parseFloat(monthData.expense) > 0) {
            activeMonthsCount++;
        }
    });
    
    const avgSpending = activeMonthsCount > 0 ? (totalExpense / activeMonthsCount) : 0;
    const netBalance = totalIncome - totalExpense;
    const savingsRate = totalIncome > 0 ? Math.round((netBalance / totalIncome) * 100) : 0;
    
    // 3. Ghi chỉ số lên thẻ giao diện
    document.getElementById('yearly-total-income').textContent = formatCurrency(totalIncome);
    document.getElementById('yearly-total-expense').textContent = formatCurrency(totalExpense);
    document.getElementById('yearly-avg-spending').textContent = formatCurrency(avgSpending);
    
    const netBalanceEl = document.getElementById('yearly-net-balance');
    const savingsRateEl = document.getElementById('yearly-savings-rate');
    const balanceCardBg = document.getElementById('yearly-balance-card-bg');
    
    netBalanceEl.textContent = formatCurrency(netBalance);
    savingsRateEl.textContent = `Tỷ lệ tích lũy: ${savingsRate}%`;
    
    // Đổi màu nền thẻ tích lũy theo giá trị dương/âm
    if (balanceCardBg) {
        balanceCardBg.className = 'card border-0 rounded-4 shadow-sm p-3';
        if (netBalance > 0) {
            balanceCardBg.classList.add('bg-income-light');
            netBalanceEl.className = 'fw-bold text-success mb-1';
        } else if (netBalance < 0) {
            balanceCardBg.classList.add('bg-expense-light');
            netBalanceEl.className = 'fw-bold text-danger mb-1';
        } else {
            balanceCardBg.classList.add('bg-balance-light');
            netBalanceEl.className = 'fw-bold text-dark mb-1';
        }
    }
    
    // 4. Vẽ bảng số liệu chi tiết 12 tháng
    const tbody = document.getElementById('yearlyTableBody');
    if (tbody) {
        let tbodyHtml = '';
        for (let m = 1; m <= 12; m++) {
            const data = monthsData[m];
            const inc = parseFloat(data.income);
            const exp = parseFloat(data.expense);
            const bud = parseFloat(data.budget);
            const bal = inc - exp;
            
            // Tính tỷ trọng Chi/Thu để vẽ thanh tiến độ
            const ratio = inc > 0 ? Math.min(Math.round((exp / inc) * 100), 100) : (exp > 0 ? 100 : 0);
            let progressBarBg = 'bg-success';
            if (ratio > 80) progressBarBg = 'bg-danger';
            else if (ratio > 50) progressBarBg = 'bg-warning';
            
            tbodyHtml += `
                <tr>
                    <td class="fw-semibold text-gray-900">Tháng ${m}</td>
                    <td class="text-end text-success fw-semibold">${inc > 0 ? `+${formatCurrency(inc)}` : '0 ₫'}</td>
                    <td class="text-end text-danger fw-semibold">${exp > 0 ? `-${formatCurrency(exp)}` : '0 ₫'}</td>
                    <td class="text-end text-muted small">${formatCurrency(bud)}</td>
                    <td class="text-end fw-bold ${bal > 0 ? 'text-success' : (bal < 0 ? 'text-danger' : 'text-dark')}">${formatCurrency(bal)}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress rounded-pill bg-light flex-grow-1" style="height: 6px; min-width: 80px;">
                                <div class="progress-bar rounded-pill ${progressBarBg}" style="width: ${ratio}%;"></div>
                            </div>
                            <span class="small text-muted fw-semibold" style="font-size: 11px; width: 32px; text-align: right;">${ratio}%</span>
                        </div>
                    </td>
                </tr>
            `;
        }
        tbody.innerHTML = tbodyHtml;
    }
    
    // 5. Vẽ biểu đồ so sánh cột kép Chart.js
    renderYearlyChart(monthsData);
}

/**
 * Khởi tạo/Cập nhật biểu đồ đường xu hướng so sánh năm
 */
function renderYearlyChart(monthsData) {
    const canvas = document.getElementById('yearlyChart');
    if (!canvas) return;
    
    const isDark = document.body.classList.contains('dark-theme');
    const textThemeColor = isDark ? '#94a3b8' : '#64748b';
    const gridThemeColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.05)';
    
    const labels = [];
    const incomes = [];
    const expenses = [];
    
    for (let m = 1; m <= 12; m++) {
        labels.push(`Tháng ${m}`);
        incomes.push(parseFloat(monthsData[m].income));
        expenses.push(parseFloat(monthsData[m].expense));
    }
    
    if (yearlyChartInstance) {
        yearlyChartInstance.destroy();
    }
    
    const ctx = canvas.getContext('2d');
    yearlyChartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Thu nhập (+)',
                    data: incomes,
                    borderColor: '#10b981', // Emerald green
                    backgroundColor: 'rgba(16, 185, 129, 0.04)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2.5,
                    pointBackgroundColor: '#10b981',
                    pointHoverRadius: 6
                },
                {
                    label: 'Chi tiêu (-)',
                    data: expenses,
                    borderColor: '#f87171', // Coral red
                    backgroundColor: 'rgba(248, 113, 113, 0.04)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2.5,
                    pointBackgroundColor: '#f87171',
                    pointHoverRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        color: textThemeColor,
                        font: { family: 'Outfit', weight: '600' }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(c) {
                            return ` ${c.dataset.label}: ${formatCurrency(c.raw)}`;
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: textThemeColor, font: { family: 'Outfit' } }
                },
                y: {
                    grid: { color: gridThemeColor },
                    ticks: { color: textThemeColor, font: { family: 'Outfit' } }
                }
            }
        }
    });
}

/**
 * ----------------------------------------------------
 * TÀI SẢN & TIẾT KIỆM (FUND MANAGEMENT & SAVINGS)
 * ----------------------------------------------------
 */

/**
 * Render giao diện tab Tài sản & Tiết kiệm
 */
function renderAssets() {
    const cash = parseFloat(state.settings.cash_balance || 0);
    const accounts = state.settings.accounts || [];
    const savings = state.settings.savings || [];
    
    // 1. Tính toán số dư
    let bankTotal = 0;
    accounts.forEach(acc => {
        bankTotal += parseFloat(acc.balance || 0);
    });
    
    let savingsTotal = 0;
    let activeSavingsCount = 0;
    savings.forEach(sav => {
        if (sav.status === 'active') {
            activeSavingsCount++;
            let bookSum = 0;
            sav.deposits.forEach(dep => {
                bookSum += parseFloat(dep.amount);
            });
            savingsTotal += bookSum;
        }
    });
    
    const netAssets = cash + bankTotal + savingsTotal;
    
    // 2. Cập nhật thẻ thống kê
    const netEl = document.getElementById('asset-total-net');
    const cashEl = document.getElementById('asset-cash-balance');
    const bankEl = document.getElementById('asset-bank-balance');
    const accCountEl = document.getElementById('asset-account-count');
    const savEl = document.getElementById('asset-savings-balance');
    const savCountEl = document.getElementById('asset-savings-count');
    
    if (netEl) netEl.textContent = formatCurrency(netAssets);
    if (cashEl) cashEl.textContent = formatCurrency(cash);
    if (bankEl) bankEl.textContent = formatCurrency(bankTotal);
    if (accCountEl) accCountEl.textContent = `${accounts.length} tài khoản ngân hàng`;
    if (savEl) savEl.textContent = formatCurrency(savingsTotal);
    if (savCountEl) savCountEl.textContent = `${activeSavingsCount} sổ đang hoạt động`;
    
    // 3. Render danh sách tài khoản ngân hàng
    const accountsListContainer = document.getElementById('bank-accounts-list');
    if (accountsListContainer) {
        if (accounts.length === 0) {
            accountsListContainer.innerHTML = `
                <tr>
                    <td colspan="4" class="text-center py-4 text-muted small">Chưa có tài khoản ngân hàng nào.</td>
                </tr>
            `;
        } else {
            let html = '';
            accounts.forEach(acc => {
                html += `
                    <tr style="cursor: pointer;" onclick="showAccountDetailsModal('${acc.id}')" title="Nhấn để xem chi tiết & lịch sử">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="d-inline-flex align-items-center justify-content-center bg-info bg-opacity-10 text-info rounded-circle" style="width: 32px; height: 32px;">
                                    <i class="bi bi-bank"></i>
                                </span>
                                <span class="fw-semibold text-gray-900">${acc.name}</span>
                            </div>
                        </td>
                        <td class="text-secondary font-monospace small">${acc.account_number || 'N/A'}</td>
                        <td class="text-end fw-bold text-gray-900">${formatCurrency(acc.balance)}</td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-link text-danger p-0" onclick="event.stopPropagation(); deleteBankAccount('${acc.id}')" title="Xóa tài khoản">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
            accountsListContainer.innerHTML = html;
        }
    }
    
    // 4. Render danh sách sổ tiết kiệm dưới dạng Accordion
    const savingsAccordion = document.getElementById('savingsAccordion');
    if (savingsAccordion) {
        if (savings.length === 0) {
            savingsAccordion.innerHTML = `
                <div class="text-center py-4 text-muted small">Chưa có sổ tiết kiệm nào được mở.</div>
            `;
        } else {
            let html = '';
            savings.forEach((sav, index) => {
                let bookPrincipal = 0;
                sav.deposits.forEach(dep => { bookPrincipal += parseFloat(dep.amount); });
                
                let remainingText = '';
                let isAddAllowed = true;
                let progressHtml = '';
                let expectedInterestHtml = '';

                if (sav.status === 'active') {
                    const today = new Date();
                    today.setHours(0,0,0,0);
                    const maturity = new Date(sav.maturity_date);
                    maturity.setHours(0,0,0,0);
                    const diffTime = maturity - today;
                    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                    
                    if (diffDays <= 0) {
                        remainingText = `<span class="badge bg-danger rounded-pill">Đã đáo hạn</span>`;
                        isAddAllowed = false;
                    } else {
                        remainingText = `<span class="badge bg-info rounded-pill">Còn lại ${diffDays} ngày</span>`;
                        if (diffDays < 30) {
                            isAddAllowed = false; // Chặn nộp thêm nếu còn dưới 30 ngày
                        }
                    }

                    // Tính thanh tiến trình kỳ hạn ngày
                    const startMs = new Date(sav.start_date).getTime();
                    const endMs = maturity.getTime();
                    const nowMs = new Date().getTime();
                    let percent = 0;
                    if (nowMs >= endMs) {
                        percent = 100;
                    } else if (nowMs > startMs) {
                        percent = Math.round(((nowMs - startMs) / (endMs - startMs)) * 100);
                    }
                    const totalDays = Math.max(1, Math.ceil((endMs - startMs) / (1000 * 60 * 60 * 24)));
                    const elapsedDays = Math.max(0, Math.min(totalDays, Math.ceil((nowMs - startMs) / (1000 * 60 * 60 * 24))));

                    progressHtml = `
                        <div class="m-3 mt-0">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-secondary small">Tiến độ gửi:</span>
                                <span class="fw-semibold text-dark small">${percent}% (${elapsedDays}/${totalDays} ngày)</span>
                            </div>
                            <div class="progress rounded-pill bg-secondary bg-opacity-10" style="height: 6px;">
                                <div class="progress-bar rounded-pill bg-warning" role="progressbar" style="width: ${percent}%" aria-valuenow="${percent}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    `;

                    // Tính toán lãi dự kiến đến khi đáo hạn
                    let totalExpectedInterest = 0;
                    sav.deposits.forEach(dep => {
                        const depTime = new Date(dep.date).getTime();
                        const daysAtMaturity = Math.max(0, Math.ceil((endMs - depTime) / (1000 * 60 * 60 * 24)));
                        const interest = dep.amount * (sav.interest_rate / 100) * daysAtMaturity / 365;
                        totalExpectedInterest += interest;
                    });
                    
                    expectedInterestHtml = `
                        <div class="row mb-3 small border-top pt-2">
                            <div class="col-6 text-success fw-semibold">Lãi dự kiến đáo hạn:</div>
                            <div class="col-6 text-end fw-bold text-success">${formatCurrency(totalExpectedInterest)}</div>
                            <div class="col-6 text-secondary">Thực nhận dự kiến:</div>
                            <div class="col-6 text-end fw-bold text-primary">${formatCurrency(bookPrincipal + totalExpectedInterest)}</div>
                        </div>
                    `;
                } else {
                    remainingText = `<span class="badge bg-secondary rounded-pill">Đã tất toán</span>`;
                }

                // Render lịch sử gửi tiền
                let depositsHtml = '';
                sav.deposits.forEach((dep, dIdx) => {
                    depositsHtml += `
                        <div class="d-flex justify-content-between align-items-center py-1 border-bottom border-light">
                            <span class="text-secondary small">Lần ${dIdx + 1} (${formatDate(dep.date)})</span>
                            <span class="fw-semibold text-dark small">${formatCurrency(dep.amount)}</span>
                        </div>
                    `;
                });

                // Nếu đã tất toán, hiển thị thông tin thực nhận
                let settleInfoHtml = '';
                if (sav.status === 'settled') {
                    settleInfoHtml = `
                        <div class="alert alert-secondary border-0 p-2 rounded-3 mt-2 small">
                            <div><i class="bi bi-calendar-check me-1"></i> Ngày tất toán: <strong>${formatDate(sav.settled_date)}</strong></div>
                            <div><i class="bi bi-cash-coin me-1"></i> Tiền gốc nhận: <strong>${formatCurrency(sav.settled_principal)}</strong></div>
                            <div><i class="bi bi-graph-up-arrow me-1"></i> Tiền lãi nhận: <strong class="text-success">${formatCurrency(sav.settled_interest)}</strong></div>
                            <div><i class="bi bi-wallet2 me-1"></i> Tổng cộng nhận: <strong class="text-primary">${formatCurrency(sav.settled_payout)}</strong></div>
                        </div>
                    `;
                }

                html += `
                    <div class="accordion-item border rounded-3 mb-2 overflow-hidden bg-light bg-opacity-50">
                        <h2 class="accordion-header" id="headingSavings${index}">
                            <button class="accordion-button collapsed shadow-none bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSavings${index}" aria-expanded="false" aria-controls="collapseSavings${index}">
                                <div class="d-flex flex-wrap justify-content-between align-items-center w-100 gap-2">
                                    <div class="text-start">
                                        <div class="fw-bold text-gray-900 mb-0.5">${sav.name}</div>
                                        <span class="text-muted small">${sav.bank_name} - Kỳ hạn ${sav.term_months}T (Lãi suất ${sav.interest_rate}%/năm)</span>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold text-primary">${formatCurrency(bookPrincipal)}</div>
                                    </div>
                                </div>
                            </button>
                        </h2>
						${progressHtml}
                        <div id="collapseSavings${index}" class="accordion-collapse collapse" aria-labelledby="headingSavings${index}" data-bs-parent="#savingsAccordion">
                            <div class="accordion-body bg-white border-top p-3">
                                <div class="row mb-3 small">
                                    <div class="col-6 text-secondary">Ngày mở sổ:</div>
                                    <div class="col-6 text-end fw-semibold text-dark">${formatDate(sav.start_date)}</div>
                                    <div class="col-6 text-secondary">Ngày đáo hạn:</div>
                                    <div class="col-6 text-end fw-semibold text-dark">${formatDate(sav.maturity_date)}</div>
                                </div>

                                ${expectedInterestHtml}

                                <div class="mb-3">
                                    <div class="fw-bold text-secondary mb-1 small">Lịch sử gửi tiền:</div>
                                    ${depositsHtml}
                                </div>

                                ${settleInfoHtml}

                                ${sav.status === 'active' ? `
                                    <div class="d-flex gap-2 mt-3">
                                        <button class="btn btn-sm btn-outline-success rounded-3 py-1.5 flex-grow-1 fw-semibold" 
                                                onclick="showDepositModal('${sav.id}', '${sav.name}', ${isAddAllowed})" 
                                                title="${!isAddAllowed ? 'Chỉ cho phép gửi thêm trước ngày đáo hạn ít nhất 30 ngày' : 'Gửi thêm tiền tích lũy'}">
                                            <i class="bi bi-plus-lg me-1"></i> Nộp thêm
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger rounded-3 py-1.5 flex-grow-1 fw-semibold" 
                                                onclick="showSettleModal('${sav.id}', '${sav.name}')">
                                            <i class="bi bi-check-lg me-1"></i> Tất toán
                                        </button>
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                `;
            });
            savingsAccordion.innerHTML = html;
        }
    }
    
    // 5. Đồng bộ hóa các dropdown chọn tài khoản ngân hàng
    updateAccountSelectors();
}

/**
 * Đồng bộ danh sách tài khoản vào các select option trong các modal
 */
function updateAccountSelectors() {
    const accounts = state.settings.accounts || [];
    const selectIds = [
        'transferSourceAccId',
        'transferTargetAccId',
        'savSourceAccId',
        'depositSavSourceAccId',
        'settleSavTargetAccId',
        'txPaymentSource'
    ];
    
    selectIds.forEach(id => {
        const select = document.getElementById(id);
        if (!select) return;
        
        const savedVal = select.value;
        select.innerHTML = '';
        
        // Form giao dịch hoặc Chuyển tiền nội bộ có thể chọn Tiền mặt
        if (id === 'txPaymentSource' || id === 'transferSourceAccId' || id === 'transferTargetAccId') {
            // Chỉ thêm option Tiền mặt nếu id là txPaymentSource hoặc nếu đó là Transfer nhưng type chọn là cash
            if (id === 'txPaymentSource') {
                const optCash = document.createElement('option');
                optCash.value = 'cash';
                optCash.textContent = 'Tiền mặt';
                select.appendChild(optCash);
            }
        }
        
        accounts.forEach(acc => {
            const opt = document.createElement('option');
            opt.value = acc.id;
            opt.textContent = `${acc.name} (${formatCurrency(acc.balance)})`;
            select.appendChild(opt);
        });
        
        if (savedVal && select.querySelector(`option[value="${savedVal}"]`)) {
            select.value = savedVal;
        }
    });
}

/**
 * Xóa tài khoản ngân hàng
 */
async function deleteBankAccount(accId) {
    if (!confirm('Bạn có chắc chắn muốn xóa tài khoản ngân hàng này? Số dư sẽ không được bảo lưu.')) return;
    try {
        const res = await fetch('api/settings.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'delete_account', id: accId })
        }).then(r => r.json());

        if (checkJsonAuth(res)) return;

        if (res.status === 'success') {
            state.settings = res.data;
            showToast('Đã xóa tài khoản ngân hàng!', 'success');
            renderAssets();
        } else {
            showToast(res.message || 'Xóa tài khoản thất bại!', 'danger');
        }
    } catch (e) {
        console.error(e);
        showToast('Lỗi hệ thống!', 'danger');
    }
}

/**
 * Hiển thị modal gửi thêm tiền
 */
function showDepositModal(savId, savName, isAllowed) {
    if (!isAllowed) {
        showToast('MB Bank quy định: Chỉ được nộp thêm tích lũy trước đáo hạn ít nhất 30 ngày!', 'warning');
        return;
    }
    document.getElementById('depositSavId').value = savId;
    document.getElementById('depositSavNameText').textContent = savName;
    const modal = new bootstrap.Modal(document.getElementById('depositSavingsModal'));
    modal.show();
}

/**
 * Hiển thị modal tất toán
 */
function showSettleModal(savId, savName) {
    document.getElementById('settleSavId').value = savId;
    document.getElementById('settleSavNameText').textContent = savName;
    const modal = new bootstrap.Modal(document.getElementById('settleSavingsModal'));
    modal.show();
}

// Định dạng ngày hiển thị (YYYY-MM-DD -> DD/MM/YYYY)
function formatDate(dateStr) {
    if (!dateStr) return '';
    const parts = dateStr.split('-');
    if (parts.length !== 3) return dateStr;
    return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

// Đăng ký toàn cục
window.deleteBankAccount = deleteBankAccount;
window.showDepositModal = showDepositModal;
window.showSettleModal = showSettleModal;

/**
 * Hiển thị Modal chi tiết tài khoản ngân hàng, upload mã QR và lịch sử giao dịch
 */
async function showAccountDetailsModal(accId) {
    const acc = (state.settings.accounts || []).find(a => a.id === accId);
    if (!acc) return;

    // 1. Điền thông tin cơ bản
    document.getElementById('detailsAccId').value = acc.id;
    document.getElementById('detailsAccName').textContent = acc.name;
    document.getElementById('detailsAccNumber').textContent = acc.account_number ? `Số tài khoản: ${acc.account_number}` : 'Số tài khoản: --';
    document.getElementById('detailsAccBalance').textContent = formatCurrency(acc.balance);

    // 2. Render ảnh QR Code
    const qrContainer = document.getElementById('qrCodeContainer');
    if (qrContainer) {
        if (acc.qr_code_path) {
            qrContainer.innerHTML = `
                <img src="${acc.qr_code_path}" class="img-fluid rounded-3 mb-3 shadow-sm border border-light" style="max-height: 200px; object-fit: contain;">
                <button class="btn btn-sm btn-outline-danger rounded-3 w-100 fw-semibold" onclick="deleteQrCode('${acc.id}')">
                    <i class="bi bi-trash me-1"></i> Xóa mã QR
                </button>
            `;
        } else {
            qrContainer.innerHTML = `
                <i class="bi bi-qr-code fs-1 text-muted mb-2"></i>
                <div class="small text-secondary mb-3">Chưa có mã QR thanh toán</div>
                <form id="qrUploadForm" class="w-100">
                    <input type="file" id="qrFileSelect" name="qr_code" accept="image/*" class="form-control form-control-sm mb-2 rounded-3 border-2 shadow-none" required>
                    <button type="submit" class="btn btn-sm btn-info text-white rounded-3 w-100 fw-semibold">
                        <i class="bi bi-upload me-1"></i> Tải lên mã QR
                    </button>
                </form>
            `;

            const qrUploadForm = document.getElementById('qrUploadForm');
            if (qrUploadForm) {
                qrUploadForm.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const fileSelect = document.getElementById('qrFileSelect');
                    if (fileSelect.files.length === 0) return;

                    const formData = new FormData();
                    formData.append('action', 'upload_qr');
                    formData.append('account_id', acc.id);
                    formData.append('qr_code', fileSelect.files[0]);

                    try {
                        const res = await fetch('api/settings.php', {
                            method: 'POST',
                            body: formData
                        }).then(r => r.json());

                        if (checkJsonAuth(res)) return;

                        if (res.status === 'success') {
                            state.settings = res.data;
                            showToast('Đã tải lên ảnh mã QR!', 'success');
                            renderAssets();
                            showAccountDetailsModal(acc.id);
                        } else {
                            showToast(res.message || 'Tải ảnh lên thất bại!', 'danger');
                        }
                    } catch (err) {
                        console.error(err);
                        showToast('Lỗi hệ thống khi tải ảnh!', 'danger');
                    }
                });
            }
        }
    }

    // 3. Lọc lịch sử giao dịch liên quan tài khoản ngân hàng này
    const txList = (state.transactions || []).filter(tx => tx.payment_source === acc.id);
    const txListContainer = document.getElementById('detailsAccTxList');
    if (txListContainer) {
        if (txList.length === 0) {
            txListContainer.innerHTML = `
                <tr>
                    <td colspan="3" class="text-center py-4 text-muted small">Không có giao dịch nào liên quan trong tháng này.</td>
                </tr>
            `;
        } else {
            let html = '';
            txList.sort((a, b) => b.date.localeCompare(a.date));
            txList.forEach(tx => {
                const cat = state.settings.categories.find(c => c.id === tx.category) || {
                    name: 'Khác', color: '#868e96'
                };
                const sign = tx.type === 'income' ? '+' : '-';
                const colorClass = tx.type === 'income' ? 'text-success' : 'text-danger';

                html += `
                    <tr>
                        <td class="text-secondary font-monospace small" style="white-space: nowrap;">${formatDate(tx.date)}</td>
                        <td>
                            <div class="fw-semibold text-gray-900">${tx.title}</div>
                            <div class="text-muted small" style="font-size: 0.75rem;">${cat.name} ${tx.notes ? `• ${tx.notes}` : ''}</div>
                        </td>
                        <td class="text-end fw-bold ${colorClass}">${sign}${formatCurrency(tx.amount)}</td>
                    </tr>
                `;
            });
            txListContainer.innerHTML = html;
        }
    }

    // 4. Mở modal
    const modalEl = document.getElementById('accountDetailsModal');
    let modal = bootstrap.Modal.getInstance(modalEl);
    if (!modal) {
        modal = new bootstrap.Modal(modalEl);
    }
    modal.show();
}

/**
 * Xóa mã QR của tài khoản ngân hàng
 */
async function deleteQrCode(accId) {
    if (!confirm('Bạn có chắc muốn xóa ảnh mã QR thanh toán của tài khoản này?')) return;
    try {
        const res = await fetch('api/settings.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'delete_qr', id: accId })
        }).then(r => r.json());

        if (checkJsonAuth(res)) return;

        if (res.status === 'success') {
            state.settings = res.data;
            showToast('Đã xóa mã QR!', 'success');
            renderAssets();
            showAccountDetailsModal(accId);
        } else {
            showToast(res.message || 'Xóa mã QR thất bại!', 'danger');
        }
    } catch (e) {
        console.error(e);
        showToast('Lỗi hệ thống!', 'danger');
    }
}

// Đăng ký toàn cục bổ sung
window.showAccountDetailsModal = showAccountDetailsModal;
window.deleteQrCode = deleteQrCode;
