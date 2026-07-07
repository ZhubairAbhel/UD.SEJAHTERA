import axios from 'axios';
import Chart from 'chart.js/auto';

const api = axios.create({
    baseURL: '/api',
    headers: { Accept: 'application/json' },
});

// DOM Elements
const message = document.getElementById('message');
const authSection = document.getElementById('authSection');
const homeContent = document.getElementById('homeContent');
const bookkeepingContent = document.getElementById('bookkeepingContent');
const loginForm = document.getElementById('loginForm');
const registerForm = document.getElementById('registerForm');

// Navbar
const userInfo = document.getElementById('userInfo');
const navUserName = document.getElementById('navUserName');
const navUserRole = document.getElementById('navUserRole');
const navLoginArea = document.getElementById('navLoginArea');
const navLogoutBtn = document.getElementById('navLogoutBtn');
const navMainMenuDesktop = document.getElementById('navMainMenuDesktop');

// Sidebar buttons
const menuHome = document.getElementById('menuHome');
const menuTransaction = document.getElementById('menuTransaction');
const menuBookkeeping = document.getElementById('menuBookkeeping');
const menuHomeMobile = document.getElementById('menuHomeMobile');
const menuTransactionMobile = document.getElementById('menuTransactionMobile');
const menuBookkeepingMobile = document.getElementById('menuBookkeepingMobile');
const mobileMenu = document.getElementById('mobileMenu');
const mobileMenuToggle = document.getElementById('mobileMenuToggle');

// Home Content
const stockInForm = document.getElementById('stockInForm');
const transactionContent = document.getElementById('transactionContent');
const stockOutForm = document.getElementById('stockOutForm');
const totalStockIn = document.getElementById('totalStockIn');
const totalStockInA = document.getElementById('totalStockInA');
const totalStockInB = document.getElementById('totalStockInB');
const totalStockInC = document.getElementById('totalStockInC');
const totalStockOut = document.getElementById('totalStockOut');
const totalStockOutA = document.getElementById('totalStockOutA');
const totalStockOutB = document.getElementById('totalStockOutB');
const totalStockOutC = document.getElementById('totalStockOutC');
const totalStockBalance = document.getElementById('totalStockBalance');
const totalStockBalanceA = document.getElementById('totalStockBalanceA');
const totalStockBalanceB = document.getElementById('totalStockBalanceB');
const totalStockBalanceC = document.getElementById('totalStockBalanceC');
const stockResetCountdown = document.getElementById('stockResetCountdown');
const stockInList = document.getElementById('stockInList');
const stockOutList = document.getElementById('stockOutList');
const filterStockInGrade = document.getElementById('filterStockInGrade');
const filterStockInDate = document.getElementById('filterStockInDate');
const filterStockOutGrade = document.getElementById('filterStockOutGrade');
const filterStockOutDate = document.getElementById('filterStockOutDate');
const resetStockInFilters = document.getElementById('resetStockInFilters');
const resetStockOutFilters = document.getElementById('resetStockOutFilters');

let currentStockInData = [];
let currentStockOutData = [];

// Bookkeeping Content
const salesTransactionForm = document.getElementById('salesTransactionForm');
const salesGradeSelect = document.getElementById('salesGrade');
const salesPriceA = document.getElementById('salesPriceA');
const salesPriceB = document.getElementById('salesPriceB');
const salesPriceC = document.getElementById('salesPriceC');
const currentSalesPrice = document.getElementById('currentSalesPrice');
const confirmSalesPrice = document.getElementById('confirmSalesPrice');
const salesQty = document.getElementById('salesQty');
const salesTransactionHistory = document.getElementById('salesTransactionHistory');
const filterSalesGrade = document.getElementById('filterSalesGrade');
const filterSalesDate = document.getElementById('filterSalesDate');
const resetSalesFilters = document.getElementById('resetSalesFilters');
const ownerAccountCard = document.getElementById('ownerAccountCard');
const ownerCreateForm = document.getElementById('ownerCreateForm');
const SALES_PRICE_STORAGE_KEY = 'salesPriceByGrade';
let currentSalesTransactions = [];

// Prediction Dashboard
const predictionChartCanvas = document.getElementById('predictionChart');
const predictionSummary = document.getElementById('predictionSummary');
const refreshPredictionBtn = document.getElementById('refreshPrediction');
const applyPredictionFilterBtn = document.getElementById('applyPredictionFilter');
const predictionMonthSelect = document.getElementById('predictionMonth');
const predictionYearSelect = document.getElementById('predictionYear');
let predictionChartInstance = null;
let currentPredictionData = [];
let predictionMeta = null;
let currentUser = null;

// Sales Chart
const salesChartCanvas = document.getElementById('salesChart');
const salesChartType = document.getElementById('salesChartType');
const salesChartCard = document.getElementById('salesChartCard');
const predictionDashboardCard = document.getElementById('predictionDashboardCard');
const salesPriceCard = document.getElementById('salesPriceCard');
let salesChartInstance = null;
let messageTimeoutId = null;
const SALES_CHART_TYPE_STORAGE_KEY = 'salesChartType';

function getRoleName(user = null) {
    return String(user?.role?.name_role || '').trim().toLowerCase();
}

function isKaryawan(user = null) {
    return getRoleName(user) === 'karyawan';
}

function isOwnerMaster(user = null) {
    return getRoleName(user) === 'owner master';
}

function applyRoleVisibility(user = null) {
    const karyawan = isKaryawan(user);
    const ownerMaster = isOwnerMaster(user);

    if (salesChartCard) {
        salesChartCard.classList.toggle('hidden', karyawan);
    }
    if (predictionDashboardCard) {
        predictionDashboardCard.classList.toggle('hidden', karyawan);
    }
    if (salesPriceCard) {
        salesPriceCard.classList.toggle('hidden', karyawan);
    }
    if (ownerAccountCard) {
        ownerAccountCard.classList.toggle('hidden', !ownerMaster);
    }

    if (karyawan) {
        if (salesChartInstance) {
            salesChartInstance.destroy();
            salesChartInstance = null;
        }
        if (predictionChartInstance) {
            predictionChartInstance.destroy();
            predictionChartInstance = null;
        }
    }
}

function prepareToastHost() {
    if (!message) {
        return;
    }

    message.className = 'fixed right-4 top-4 z-50 flex w-[calc(100%-2rem)] max-w-sm flex-col gap-3 pointer-events-none';
    message.setAttribute('aria-live', 'polite');
    message.setAttribute('aria-atomic', 'true');
}

function normalizeSalesGrade(value) {
    const normalized = String(value ?? '').trim().toUpperCase();

    if (!normalized) {
        return '-';
    }

    if (['A', 'B', 'C'].includes(normalized)) {
        return normalized;
    }

    const match = normalized.match(/\b([ABC])\b/);
    return match ? match[1] : '-';
}

function parseSalesValue(value) {
    if (value === null || value === undefined) {
        return 0;
    }

    if (typeof value === 'number') {
        return Number.isFinite(value) ? value : 0;
    }

    const numeric = parseFloat(String(value).replace(/[^\d.-]/g, ''));
    return Number.isFinite(numeric) ? numeric : 0;
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function setMessage(type, text) {
    if (!message) {
        return;
    }

    prepareToastHost();

    if (messageTimeoutId) {
        clearTimeout(messageTimeoutId);
    }

    const styles = type === 'error'
        ? 'border-red-200 bg-red-50 text-red-700'
        : 'border-green-200 bg-green-50 text-green-700';

    const safeText = escapeHtml(text);

    message.innerHTML = `
        <div class="pointer-events-auto rounded-2xl border px-4 py-3 shadow-lg ${styles}">
            <div class="flex items-start gap-3">
                <div class="min-w-0 flex-1 text-sm font-medium leading-6">${safeText}</div>
                <button type="button" class="-mr-1 rounded-full px-2 py-1 text-lg leading-none opacity-70 transition hover:opacity-100" aria-label="Tutup notifikasi">&times;</button>
            </div>
        </div>
    `;

    message.classList.remove('hidden');

    const closeButton = message.querySelector('button[aria-label="Tutup notifikasi"]');
    if (closeButton) {
        closeButton.addEventListener('click', clearMessage, { once: true });
    }

    messageTimeoutId = window.setTimeout(() => {
        clearMessage();
    }, 4000);
}

function clearMessage() {
    if (!message) {
        return;
    }

    if (messageTimeoutId) {
        clearTimeout(messageTimeoutId);
        messageTimeoutId = null;
    }

    message.innerHTML = '';
    message.classList.add('hidden');
}

function initializePasswordToggles() {
    const toggles = document.querySelectorAll('.password-toggle');
    toggles.forEach((toggleButton) => {
        toggleButton.addEventListener('click', () => {
            const targetId = toggleButton.getAttribute('data-target');
            if (!targetId) {
                return;
            }

            const input = document.getElementById(targetId);
            if (!input) {
                return;
            }

            const makeVisible = input.type === 'password';
            input.type = makeVisible ? 'text' : 'password';
            toggleButton.setAttribute('aria-label', makeVisible ? 'Sembunyikan password' : 'Tampilkan password');
            toggleButton.setAttribute('aria-pressed', makeVisible ? 'true' : 'false');

            const openIcons = toggleButton.querySelectorAll('.eye-open');
            const closedIcons = toggleButton.querySelectorAll('.eye-closed');
            openIcons.forEach((icon) => icon.classList.toggle('hidden', makeVisible));
            closedIcons.forEach((icon) => icon.classList.toggle('hidden', !makeVisible));
        });
    });
}

function setAuthHeader(token) {
    api.defaults.headers.common.Authorization = `Bearer ${token}`;
    localStorage.setItem('api_token', token);
}

function clearAuthHeader() {
    delete api.defaults.headers.common.Authorization;
    localStorage.removeItem('api_token');
    currentUser = null;
}

function showAuth() {
    authSection.classList.remove('hidden');
    homeContent.classList.add('hidden');
    transactionContent.classList.add('hidden');
    bookkeepingContent.classList.add('hidden');
    userInfo.classList.add('hidden');
    navLogoutBtn.classList.add('hidden');
    navLoginArea.classList.remove('hidden');
    if (navMainMenuDesktop) {
        navMainMenuDesktop.classList.add('hidden');
        navMainMenuDesktop.classList.remove('lg:flex');
        navMainMenuDesktop.style.display = 'none';
    }
    if (mobileMenuToggle) {
        mobileMenuToggle.classList.add('hidden');
        mobileMenuToggle.style.display = 'none';
    }
    if (mobileMenu) {
        mobileMenu.classList.add('hidden');
    }
    currentUser = null;
}

async function getCurrentUser(forceRefresh = false) {
    if (!forceRefresh && currentUser) {
        return currentUser;
    }

    const response = await api.post('/me');
    currentUser = response.data;

    return currentUser;
}

function showHome(user) {
    authSection.classList.add('hidden');
    homeContent.classList.remove('hidden');
    transactionContent.classList.add('hidden');
    bookkeepingContent.classList.add('hidden');
    userInfo.classList.remove('hidden');
    navLogoutBtn.classList.remove('hidden');
    navLoginArea.classList.add('hidden');
    if (navMainMenuDesktop) {
        navMainMenuDesktop.style.display = '';
        navMainMenuDesktop.classList.remove('hidden');
        navMainMenuDesktop.classList.add('lg:flex');
    }
    if (mobileMenuToggle) {
        mobileMenuToggle.style.display = '';
        mobileMenuToggle.classList.remove('hidden');
    }
    
    navUserName.textContent = user.name || '-';
    navUserRole.textContent = user.role?.name_role || '-';
    applyRoleVisibility(user);
    
    menuHome.classList.add('active');
    menuTransaction.classList.remove('active');
    menuBookkeeping.classList.remove('active');
}

function showTransaction(user) {
    authSection.classList.add('hidden');
    homeContent.classList.add('hidden');
    transactionContent.classList.remove('hidden');
    bookkeepingContent.classList.add('hidden');
    userInfo.classList.remove('hidden');
    navLogoutBtn.classList.remove('hidden');
    navLoginArea.classList.add('hidden');
    if (navMainMenuDesktop) {
        navMainMenuDesktop.style.display = '';
        navMainMenuDesktop.classList.remove('hidden');
        navMainMenuDesktop.classList.add('lg:flex');
    }
    if (mobileMenuToggle) {
        mobileMenuToggle.style.display = '';
        mobileMenuToggle.classList.remove('hidden');
    }
    
    navUserName.textContent = user.name || '-';
    navUserRole.textContent = user.role?.name_role || '-';
    applyRoleVisibility(user);
    
    menuHome.classList.remove('active');
    menuTransaction.classList.add('active');
    menuBookkeeping.classList.remove('active');
}

function showBookkeeping(user) {
    authSection.classList.add('hidden');
    homeContent.classList.add('hidden');
    transactionContent.classList.add('hidden');
    bookkeepingContent.classList.remove('hidden');
    userInfo.classList.remove('hidden');
    navLogoutBtn.classList.remove('hidden');
    navLoginArea.classList.add('hidden');
    if (navMainMenuDesktop) {
        navMainMenuDesktop.style.display = '';
        navMainMenuDesktop.classList.remove('hidden');
        navMainMenuDesktop.classList.add('lg:flex');
    }
    if (mobileMenuToggle) {
        mobileMenuToggle.style.display = '';
        mobileMenuToggle.classList.remove('hidden');
    }
    
    navUserName.textContent = user.name || '-';
    navUserRole.textContent = user.role?.name_role || '-';
    applyRoleVisibility(user);
    
    menuHome.classList.remove('active');
    menuTransaction.classList.remove('active');
    menuBookkeeping.classList.add('active');
}

function closeSidebar() {
    if (mobileMenu) {
        mobileMenu.classList.add('hidden');
    }
}

function parseDate(value) {
    return value ? new Date(value) : null;
}

function matchesDateRange(itemDate, from, to) {
    const dateValue = parseDate(itemDate);
    if (!dateValue) return true;
    if (from && dateValue < from) return false;
    if (to && dateValue > to) return false;
    return true;
}

function renderStockTables() {
    const gradeIn = filterStockInGrade?.value || '';
    const selectedDateIn = parseDate(filterStockInDate?.value);

    const gradeOut = filterStockOutGrade?.value || '';
    const selectedDateOut = parseDate(filterStockOutDate?.value);

    const filteredIn = currentStockInData.filter(item => {
        const matchesGrade = !gradeIn || item.jenis_kepiting === gradeIn;
        const matchesDate = selectedDateIn ? matchesDateRange(item.tanggal, selectedDateIn, selectedDateIn) : true;
        return matchesGrade && matchesDate;
    });

    const filteredOut = currentStockOutData.filter(item => {
        const matchesGrade = !gradeOut || item.jenis_kepiting === gradeOut;
        const matchesDate = selectedDateOut ? matchesDateRange(item.tanggal, selectedDateOut, selectedDateOut) : true;
        return matchesGrade && matchesDate;
    });

    const formattedStockIn = filteredIn.map(item => ({
        id: item.id,
        tanggal: item.tanggal || '-',
        jenis: item.jenis_kepiting || '-',
        jumlah: (parseFloat(item.jumlah) || 0).toFixed(2) + ' kg'
    }));

    const formattedStockOut = filteredOut.map(item => ({
        id: item.id,
        tanggal: item.tanggal || '-',
        jenis: item.jenis_kepiting || '-',
        jumlah: (parseFloat(item.jumlah) || 0).toFixed(2) + ' kg',
        keterangan: item.keterangan || '-'
    }));

    renderTable(formattedStockIn, [
        { key: 'tanggal', label: 'Tanggal' },
        { key: 'jenis', label: 'Jenis' },
        { key: 'jumlah', label: 'Jumlah' }
    ], 'stockInList');

    renderTable(formattedStockOut, [
        { key: 'tanggal', label: 'Tanggal' },
        { key: 'jenis', label: 'Jenis' },
        { key: 'jumlah', label: 'Jumlah' },
        { key: 'keterangan', label: 'Keterangan' }
    ], 'stockOutList');
}

function renderSalesTransactions() {
    const grade = filterSalesGrade?.value || '';
    const selectedDate = parseDate(filterSalesDate?.value);

    const filtered = currentSalesTransactions.filter(item => {
        const matchesGrade = !grade || item.grade === grade;
        const matchesDate = selectedDate ? matchesDateRange(item.date, selectedDate, selectedDate) : true;
        return matchesGrade && matchesDate;
    });

    const rows = filtered.map(tx => ({
        id: tx.id,
        order: tx.order || '-',
        product: tx.product || '-',
        price: formatRupiah(tx.price),
        qty: tx.qty || '- kg',
        total: formatRupiah(tx.total),
        date: tx.date || '-'
    }));

    renderTable(rows, [
        { key: 'date', label: 'Tanggal' },
        { key: 'order', label: 'Order' },
        { key: 'product', label: 'Produk' },
        { key: 'price', label: 'Harga/kg (Rp)' },
        { key: 'qty', label: 'Jumlah (kg)' },
        { key: 'total', label: 'Total (Rp)' }
    ], 'salesTransactionHistory');
}

function renderPredictionDashboard() {
    if (!predictionSummary || !predictionChartCanvas) {
        return;
    }

    if (!currentPredictionData.length) {
        predictionSummary.innerHTML = '<p class="text-slate-500 dark:text-slate-400">Tidak ada data prediksi saat ini.</p>';
        if (predictionChartInstance) {
            predictionChartInstance.destroy();
            predictionChartInstance = null;
        }
        return;
    }

    const forecastLabels = currentPredictionData[0].forecast.map((_, index) => `Minggu ${index + 1}`);
    const topProducts = currentPredictionData.slice(0, 3);

    const formatAccuracy = (value, suffix = '') => {
        if (value === null || value === undefined || Number.isNaN(Number(value))) {
            return 'n/a';
        }

        const number = Number(value);
        return suffix === '%'
            ? `${(number * 100).toFixed(2)}%`
            : `${number.toFixed(2)}${suffix}`;
    };

    predictionSummary.innerHTML = topProducts.map(item => {
        const totalForecast = item.forecast.reduce((sum, value) => sum + value, 0);
        const accuracy = item.forecast_accuracy || {};
        const comparison = item.next_month_comparison || {};
        const nextMonthActual = comparison.actual_total ?? accuracy.next_month_actual;
        const nextMonthDiff = comparison.difference ?? accuracy.next_month_error;
        const nextMonthMape = comparison.mape ?? accuracy.next_month_mape;
        const productName = escapeHtml(item.product_name_type);
        const forecastNote = escapeHtml(item.forecast_note);
        return `
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-950">
                <p class="font-semibold text-slate-900 dark:text-white">${productName}</p>
                <p>Perkiraan total 4 minggu: <span class="font-semibold text-slate-900 dark:text-white">${totalForecast.toFixed(2)} kg</span></p>
                <p>Realisasi bulan berikutnya: <span class="font-semibold text-slate-900 dark:text-white">${formatAccuracy(nextMonthActual, ' kg')}</span></p>
                <p>Selisih prediksi: <span class="font-semibold text-slate-900 dark:text-white">${formatAccuracy(nextMonthDiff, ' kg')}</span></p>
                <p>MAPE ke bulan berikutnya: <span class="font-semibold text-slate-900 dark:text-white">${formatAccuracy(nextMonthMape, '%')}</span></p>
                <p>MAPE validasi: <span class="font-semibold text-slate-900 dark:text-white">${formatAccuracy(accuracy.validation_mape, '%')}</span></p>
                <p>MAE validasi: <span class="font-semibold text-slate-900 dark:text-white">${formatAccuracy(accuracy.validation_mae, ' kg')}</span></p>
                <p>AIC/BIC: <span class="font-semibold text-slate-900 dark:text-white">${formatAccuracy(accuracy.model_aic)} / ${formatAccuracy(accuracy.model_bic)}</span></p>
                <p class="text-slate-500 dark:text-slate-400">Catatan: ${forecastNote}</p>
            </div>
        `;
    }).join('');

    const topComparison = topProducts
        .map(item => {
            const accuracy = item.forecast_accuracy || {};
            const comparison = item.next_month_comparison || {};
            const predictedTotal = comparison.predicted_total ?? item.forecast.reduce((sum, value) => sum + value, 0);
            const actualTotal = comparison.actual_total ?? accuracy.next_month_actual;
            const difference = comparison.difference ?? accuracy.next_month_error;

            return {
                product: item.product_name_type,
                predictedTotal,
                actualTotal,
                difference,
            };
        })
        .filter(item => item.actualTotal !== null && item.actualTotal !== undefined);

    if (topComparison.length) {
        const comparisonMarkup = topComparison.map(item => `
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-3 dark:border-emerald-900 dark:bg-emerald-950/40">
                <p class="font-semibold text-emerald-900 dark:text-emerald-200">${escapeHtml(item.product)}</p>
                <p>Prediksi total: <span class="font-semibold text-emerald-900 dark:text-emerald-200">${formatAccuracy(item.predictedTotal, ' kg')}</span></p>
                <p>Aktual bulan berikutnya: <span class="font-semibold text-emerald-900 dark:text-emerald-200">${formatAccuracy(item.actualTotal, ' kg')}</span></p>
                <p>Selisih: <span class="font-semibold text-emerald-900 dark:text-emerald-200">${formatAccuracy(item.difference, ' kg')}</span></p>
            </div>
        `).join('');

        predictionSummary.insertAdjacentHTML('beforeend', `
            <div class="mt-4 rounded-3xl border border-emerald-200 bg-emerald-50/40 p-4 dark:border-emerald-900 dark:bg-emerald-950/20">
                <p class="mb-3 text-sm font-semibold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-300">Perbandingan prediksi vs aktual</p>
                <div class="grid gap-3 xl:grid-cols-3">${comparisonMarkup}</div>
            </div>
        `);
    }

    const datasets = currentPredictionData.slice(0, 3).map((item, index) => ({
        label: item.product_name_type,
        data: item.forecast,
        borderWidth: 2,
        fill: false,
        tension: 0.3,
        backgroundColor: ['#10b981', '#f59e0b', '#3b82f6'][index] || '#8b5cf6',
        borderColor: ['#10b981', '#f59e0b', '#3b82f6'][index] || '#8b5cf6',
    }));

    if (predictionChartInstance) {
        predictionChartInstance.destroy();
    }

    const ctx = predictionChartCanvas.getContext('2d');
    predictionChartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: forecastLabels,
            datasets,
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        color: document.documentElement.classList.contains('dark') ? '#f1f5f9' : '#1e293b'
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return `${context.dataset.label}: ${context.parsed.y.toLocaleString('id-ID')} kg`;
                        }
                    }
                }
            },
            scales: {
                x: {
                    ticks: {
                        color: document.documentElement.classList.contains('dark') ? '#f1f5f9' : '#1e293b'
                    },
                    grid: {
                        color: document.documentElement.classList.contains('dark') ? '#334155' : '#e2e8f0'
                    }
                },
                y: {
                    ticks: {
                        color: document.documentElement.classList.contains('dark') ? '#f1f5f9' : '#1e293b'
                    },
                    grid: {
                        color: document.documentElement.classList.contains('dark') ? '#334155' : '#e2e8f0'
                    }
                }
            }
        }
    });
}

function renderSalesChart() {
    if (!currentSalesTransactions.length) {
        return;
    }

    // Group transactions by date and grade
    const chartData = {};
    const gradeColors = {
        'A': '#10b981',
        'B': '#f59e0b',
        'C': '#ef4444'
    };

    currentSalesTransactions.forEach(tx => {
        const date = tx.date || '-';
        if (!chartData[date]) {
            chartData[date] = { A: 0, B: 0, C: 0 };
        }
        const grade = normalizeSalesGrade(tx.grade || tx.sales_grade || tx.product_name_type || tx.product_type || tx.product_name);
        const total = parseSalesValue(tx.total ?? tx.total_price ?? tx.qty ?? tx.quantity);
        if (grade in chartData[date]) {
            chartData[date][grade] += total;
        }
    });

    // Sort dates
    const sortedDates = Object.keys(chartData).sort();
    const dataA = sortedDates.map(date => chartData[date]['A'] || 0);
    const dataB = sortedDates.map(date => chartData[date]['B'] || 0);
    const dataC = sortedDates.map(date => chartData[date]['C'] || 0);

    const selectedChartType = salesChartType?.value || localStorage.getItem(SALES_CHART_TYPE_STORAGE_KEY) || 'stacked-bar';
    const isBarType = selectedChartType === 'stacked-bar' || selectedChartType === 'grouped-bar';
    const isAreaType = selectedChartType === 'area';
    const shouldStack = selectedChartType === 'stacked-bar';
    const chartType = isBarType ? 'bar' : 'line';

    if (salesChartInstance) {
        salesChartInstance.destroy();
    }

    const datasetBase = [
        {
            label: 'Grade A',
            data: dataA,
            backgroundColor: gradeColors['A'],
            borderColor: gradeColors['A'],
            borderWidth: 1
        },
        {
            label: 'Grade B',
            data: dataB,
            backgroundColor: gradeColors['B'],
            borderColor: gradeColors['B'],
            borderWidth: 1
        },
        {
            label: 'Grade C',
            data: dataC,
            backgroundColor: gradeColors['C'],
            borderColor: gradeColors['C'],
            borderWidth: 1
        }
    ];

    const datasets = datasetBase.map((dataset) => {
        if (chartType === 'line') {
            return {
                ...dataset,
                fill: isAreaType,
                tension: 0.25,
                backgroundColor: isAreaType ? `${dataset.backgroundColor}66` : dataset.backgroundColor,
                pointRadius: 3,
                pointHoverRadius: 5,
            };
        }

        return dataset;
    });

    const ctx = salesChartCanvas.getContext('2d');
    salesChartInstance = new Chart(ctx, {
        type: chartType,
        data: {
            labels: sortedDates,
            datasets,
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        color: document.documentElement.classList.contains('dark') ? '#f1f5f9' : '#1e293b'
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': Rp ' + context.parsed.y.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                x: {
                    stacked: shouldStack,
                    ticks: {
                        color: document.documentElement.classList.contains('dark') ? '#f1f5f9' : '#1e293b'
                    },
                    grid: {
                        color: document.documentElement.classList.contains('dark') ? '#334155' : '#e2e8f0'
                    }
                },
                y: {
                    stacked: shouldStack,
                    ticks: {
                        color: document.documentElement.classList.contains('dark') ? '#f1f5f9' : '#1e293b',
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    },
                    grid: {
                        color: document.documentElement.classList.contains('dark') ? '#334155' : '#e2e8f0'
                    }
                }
            }
        }
    });
}

function restoreSalesChartType() {
    if (!salesChartType) {
        return;
    }

    const persistedType = localStorage.getItem(SALES_CHART_TYPE_STORAGE_KEY);
    if (!persistedType) {
        return;
    }

    const availableTypes = Array.from(salesChartType.options).map((option) => option.value);
    if (availableTypes.includes(persistedType)) {
        salesChartType.value = persistedType;
    }
}

function renderTable(items, columns, containerId) {
    const container = document.getElementById(containerId);
    
    if (!items || items.length === 0) {
        container.innerHTML = '<p class="text-slate-500 dark:text-slate-400">Tidak ada data</p>';
        return;
    }

    let html = `
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 dark:border-slate-700">
                    <tr>
                        ${columns.map(col => `<th class="px-3 py-2 font-semibold text-slate-900 dark:text-white">${escapeHtml(col.label)}</th>`).join('')}
                    </tr>
                </thead>
                <tbody>
                    ${items.map(item => `
                        <tr class="border-b border-slate-100 dark:border-slate-800">
                            ${columns.map(col => `
                                <td class="px-3 py-2 text-slate-700 dark:text-slate-300">
                                    ${escapeHtml(item[col.key] || '-')}
                                </td>
                            `).join('')}
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        </div>
    `;
    
    container.innerHTML = html;
}

// Stock Management (Home Dashboard)
async function fetchStockData() {
    try {
        const [stockInRes, stockOutRes] = await Promise.all([
            api.get('/stock-in'),
            api.get('/stock-out')
        ]);
        
        const stockInPayload = stockInRes?.data?.data ?? stockInRes?.data ?? [];
        const stockOutPayload = stockOutRes?.data?.data ?? stockOutRes?.data ?? [];

        const stockInData = Array.isArray(stockInPayload)
            ? stockInPayload.filter(item => item && typeof item === 'object')
            : [];

        const stockOutData = Array.isArray(stockOutPayload)
            ? stockOutPayload.filter(item => item && typeof item === 'object')
            : [];

        const historyTotals = stockInData.reduce((totals, item) => {
            const grade = item.jenis_kepiting || '';
            const value = parseFloat(item.jumlah) || 0;

            if (grade === 'A') totals.A += value;
            if (grade === 'B') totals.B += value;
            if (grade === 'C') totals.C += value;
            totals.total += value;

            return totals;
        }, { A: 0, B: 0, C: 0, total: 0 });

        const outTotals = stockOutData.reduce((totals, item) => {
            const grade = item.jenis_kepiting || '';
            const value = parseFloat(item.jumlah) || 0;

            if (grade === 'A') totals.A += value;
            if (grade === 'B') totals.B += value;
            if (grade === 'C') totals.C += value;
            totals.total += value;

            return totals;
        }, { A: 0, B: 0, C: 0, total: 0 });

        const netTotals = {
            A: historyTotals.A - outTotals.A,
            B: historyTotals.B - outTotals.B,
            C: historyTotals.C - outTotals.C,
            total: historyTotals.total - outTotals.total,
        };

        totalStockIn.textContent = historyTotals.total.toFixed(2) + ' kg';
        totalStockInA.textContent = historyTotals.A.toFixed(2) + ' kg';
        totalStockInB.textContent = historyTotals.B.toFixed(2) + ' kg';
        totalStockInC.textContent = historyTotals.C.toFixed(2) + ' kg';
        totalStockOut.textContent = outTotals.total.toFixed(2) + ' kg';
        totalStockOutA.textContent = outTotals.A.toFixed(2) + ' kg';
        totalStockOutB.textContent = outTotals.B.toFixed(2) + ' kg';
        totalStockOutC.textContent = outTotals.C.toFixed(2) + ' kg';
        if (totalStockBalance) totalStockBalance.textContent = netTotals.total.toFixed(2) + ' kg';
        if (totalStockBalanceA) totalStockBalanceA.textContent = netTotals.A.toFixed(2) + ' kg';
        if (totalStockBalanceB) totalStockBalanceB.textContent = netTotals.B.toFixed(2) + ' kg';
        if (totalStockBalanceC) totalStockBalanceC.textContent = netTotals.C.toFixed(2) + ' kg';
        
        currentStockInData = stockInData;
        currentStockOutData = stockOutData;
        renderStockTables();
    } catch (error) {
        console.error('Error fetching stock data:', error);
    }
}

// Crab Reports (Home Dashboard)

// Unit tidak lagi dibutuhkan untuk transaksi penjualan.

function formatRupiah(value) {
    if (value === null || value === undefined || value === '') {
        return '-';
    }
    const number = Number(value);
    if (Number.isNaN(number)) {
        return '-';
    }
    return 'Rp ' + number.toLocaleString('id-ID');
}

function getCurrentSalesPriceMap() {
    return {
        A: parseFloat(salesPriceA?.value || 0) || 0,
        B: parseFloat(salesPriceB?.value || 0) || 0,
        C: parseFloat(salesPriceC?.value || 0) || 0,
    };
}

function getPersistedSalesPrices() {
    const raw = localStorage.getItem(SALES_PRICE_STORAGE_KEY);
    if (!raw) {
        return { A: 0, B: 0, C: 0 };
    }

    try {
        const parsed = JSON.parse(raw);
        return {
            A: parseFloat(parsed.A || 0) || 0,
            B: parseFloat(parsed.B || 0) || 0,
            C: parseFloat(parsed.C || 0) || 0,
        };
    } catch (error) {
        return { A: 0, B: 0, C: 0 };
    }
}

function setPersistedSalesPrices(prices) {
    localStorage.setItem(SALES_PRICE_STORAGE_KEY, JSON.stringify({
        A: parseFloat(prices.A || 0) || 0,
        B: parseFloat(prices.B || 0) || 0,
        C: parseFloat(prices.C || 0) || 0,
    }));
}

function updateCurrentSalesPrice(prices = null) {
    const fallback = getPersistedSalesPrices();
    const current = prices || getCurrentSalesPriceMap();
    const merged = {
        A: current.A > 0 ? current.A : fallback.A,
        B: current.B > 0 ? current.B : fallback.B,
        C: current.C > 0 ? current.C : fallback.C,
    };

    currentSalesPrice.textContent = `Harga saat ini: Grade A: ${merged.A > 0 ? formatRupiah(merged.A) : '-'}, Grade B: ${merged.B > 0 ? formatRupiah(merged.B) : '-'}, Grade C: ${merged.C > 0 ? formatRupiah(merged.C) : '-'}`;
}

function restoreSalesPriceField() {
    const persisted = getPersistedSalesPrices();
    if (salesPriceA && persisted.A > 0) salesPriceA.value = persisted.A;
    if (salesPriceB && persisted.B > 0) salesPriceB.value = persisted.B;
    if (salesPriceC && persisted.C > 0) salesPriceC.value = persisted.C;
    updateCurrentSalesPrice();
}

function updateStockResetCountdown() {
    if (!stockResetCountdown) {
        return;
    }

    const now = new Date();
    const nextReset = new Date(now.getFullYear(), now.getMonth() + 1, 1);
    const msPerDay = 1000 * 60 * 60 * 24;
    const daysRemaining = Math.max(1, Math.ceil((nextReset.getTime() - now.getTime()) / msPerDay));

    stockResetCountdown.textContent = `${daysRemaining} hari lagi akan reset`;
}

function populatePredictionYearOptions() {
    if (!predictionYearSelect) {
        return;
    }

    const currentYear = new Date().getFullYear();
    const years = Array.from({ length: 6 }, (_, index) => currentYear - index);
    predictionYearSelect.innerHTML = years.map(year => `<option value="${year}">${year}</option>`).join('');
}

function syncPredictionFilterSelection() {
    if (!predictionMonthSelect || !predictionYearSelect) {
        return;
    }

    const selectedMonth = predictionMeta?.selected_month || new Date().getMonth() + 1;
    const selectedYear = predictionMeta?.selected_year || new Date().getFullYear();

    predictionMonthSelect.value = String(selectedMonth);
    predictionYearSelect.value = String(selectedYear);
}

function normalizePredictionDashboardData(items) {
    if (!Array.isArray(items)) {
        return [];
    }

    return items
        .map((item) => {
            if (!item || typeof item !== 'object') {
                return null;
            }

            const forecastFromDashboard = Array.isArray(item.forecast) ? item.forecast : null;
            const forecastFromFallback = Array.isArray(item?.predicted_sales?.weekly_forecast)
                ? item.predicted_sales.weekly_forecast
                : null;

            const forecast = (forecastFromDashboard || forecastFromFallback || [])
                .map((value) => Number(value))
                .filter((value) => !Number.isNaN(value));

            if (!forecast.length) {
                return null;
            }

            return {
                product_name_type: item.product_name_type || item.product_name || 'Produk',
                forecast,
                forecast_accuracy: item.forecast_accuracy || null,
                next_month_comparison: item.next_month_comparison || null,
                forecast_note: item.forecast_note || item.note || 'Forecast fallback',
            };
        })
        .filter(Boolean);
}

async function fetchPredictionDashboard(month = null, year = null) {
    try {
        const params = {};
        if (month !== null) params.month = month;
        if (year !== null) params.year = year;

        const response = await api.get('/unit/dashboard-predictions', { params });
        console.log('Dashboard prediction response:', response.data);
        currentPredictionData = normalizePredictionDashboardData(response.data.data);
        predictionMeta = response.data.meta || null;
        syncPredictionFilterSelection();
        renderPredictionDashboard();

        if (!currentPredictionData.length) {
            setMessage('error', 'Prediksi dashboard kosong. Periksa endpoint /api/unit/dashboard-predictions dan data historis.');
            return;
        }

        if (predictionMeta?.min_year && predictionMeta?.min_month) {
            const minDate = `${predictionMeta.min_year}-${String(predictionMeta.min_month).padStart(2, '0')}`;
            const selectedDate = `${predictionMeta.selected_year}-${String(predictionMeta.selected_month).padStart(2, '0')}`;
            if (selectedDate < minDate) {
                setMessage('error', `Batas prediksi tidak boleh lebih awal dari ${predictionMeta.min_month}/${predictionMeta.min_year}.`);
            }
        }
        if (predictionMeta?.max_year && predictionMeta?.max_month) {
            const maxDate = `${predictionMeta.max_year}-${String(predictionMeta.max_month).padStart(2, '0')}`;
            const selectedDate = `${predictionMeta.selected_year}-${String(predictionMeta.selected_month).padStart(2, '0')}`;
            if (selectedDate > maxDate) {
                setMessage('success', `Prediksi untuk ${predictionMeta.selected_month}/${predictionMeta.selected_year} memakai data historis terakhir sampai ${predictionMeta.max_month}/${predictionMeta.max_year}.`);
            }
        }
    } catch (error) {
        console.error('Error fetching prediction dashboard:', error);
        const status = error?.response?.status;
        if (status === 401 || status === 419) {
            clearAuthHeader();
            showAuth();
            setMessage('error', 'Sesi anda sudah tidak aktif. Silakan login kembali.');
            return;
        }

        if (status === 422) {
            setMessage('error', 'Filter prediksi tidak valid. Pastikan bulan dan tahun dipilih dengan benar.');
            return;
        }

        setMessage('error', 'Gagal memuat prediksi dashboard. Periksa API prediksi atau koneksi server.');
        currentPredictionData = [];
        renderPredictionDashboard();
    }
}

async function fetchSalesTransactions() {
    try {
        const response = await api.get('/sales-order-detail');
        const transactions = response.data.data || response.data || [];

        currentSalesTransactions = transactions.map(tx => ({
            id: tx.id,
            order: tx.id_sales_order || '-',
            product: tx.product_name || tx.product_name_type || '-',
            grade: normalizeSalesGrade(tx.grade || tx.sales_grade || tx.product_name_type || tx.product_type || tx.product_name),
            price: tx.price || 0,
            qty: tx.qty_with_unit || (tx.qty !== undefined && tx.qty !== null ? tx.qty + ' kg' : '0 kg'),
            total: parseSalesValue(tx.total_price ?? tx.total ?? tx.qty ?? tx.quantity),
            date: tx.created_at ? String(tx.created_at).split('T')[0] : (tx.date || '-')
        }));

        if (!currentSalesTransactions.length) {
            salesTransactionHistory.innerHTML = '<p class="text-slate-500 dark:text-slate-400">Belum ada transaksi penjualan.</p>';
            return;
        }

        renderSalesTransactions();
        renderSalesChart();
    } catch (error) {
        console.error('Error fetching sales transactions:', error);
        salesTransactionHistory.innerHTML = '<p class="text-red-600 dark:text-red-400">Gagal memuat riwayat transaksi.</p>';
    }
}

async function loadDashboard() {
    const token = localStorage.getItem('api_token');
    if (!token) {
        showAuth();
        return;
    }

    setAuthHeader(token);

    try {
        const user = await getCurrentUser(true);
        showHome(user);
        populatePredictionYearOptions();
        await fetchStockData();
        if (!isKaryawan(user)) {
            await fetchSalesTransactions();
            await fetchPredictionDashboard();
            renderSalesChart();
        }
    } catch (error) {
        console.error('Failed to validate token on load:', error);
        clearAuthHeader();
        setMessage('error', 'Sesi anda sudah tidak aktif. Silakan login kembali.');
        showAuth();
    }
}

// Event Listeners
if (loginForm) {
    loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const response = await api.post('/login', {
                username: loginForm.username.value,
                password: loginForm.password.value,
            });
            setAuthHeader(response.data.token);
            currentUser = response.data.user;
            showHome(currentUser);
            populatePredictionYearOptions();
            await fetchStockData();
            if (!isKaryawan(currentUser)) {
                await fetchSalesTransactions();
                await fetchPredictionDashboard();
            }
            setMessage('success', 'Login berhasil!');
            loginForm.reset();
        } catch (error) {
            setMessage('error', error.response?.data?.message || 'Login gagal');
        }
    });
}

if (registerForm) {
    registerForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await api.post('/register', {
                name: registerForm.name.value,
                email: registerForm.email.value,
                username: registerForm.username.value,
                password: registerForm.password.value,
            });
            registerForm.reset();
            window.location.href = '/login';
        } catch (error) {
            setMessage('error', error.response?.data?.message || 'Registrasi gagal');
        }
    });
}

if (ownerCreateForm) {
    ownerCreateForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        try {
            await api.post('/admin/users/owner', {
                name: ownerCreateForm.name.value,
                username: ownerCreateForm.username.value,
                email: ownerCreateForm.email.value,
                password: ownerCreateForm.password.value,
                role_name: 'owner',
            });

            ownerCreateForm.reset();
            setMessage('success', 'Akun owner berhasil dibuat.');
        } catch (error) {
            setMessage('error', error.response?.data?.message || 'Gagal membuat akun owner.');
        }
    });
}

navLogoutBtn.addEventListener('click', async () => {
    try {
        await api.post('/logout');
    } catch (error) {
        console.warn('Server logout failed:', error);
    } finally {
        clearAuthHeader();
        showAuth();
        setMessage('success', 'Logout berhasil!');
    }
});

// Stock In Form
stockInForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        await api.post('/stock-in', {
            tanggal: stockInForm.tanggal.value,
            jenis_kepiting: stockInForm.jenis_kepiting.value,
            jumlah: parseFloat(stockInForm.jumlah.value),
        });
        setMessage('success', 'Data pemasukkan berhasil ditambahkan!');
        stockInForm.reset();
        await fetchStockData();
    } catch (error) {
        setMessage('error', error.response?.data?.message || 'Gagal menambahkan data pemasukkan');
    }
});

// Stock Out Form
stockOutForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        await api.post('/stock-out', {
            tanggal: stockOutForm.tanggal.value,
            jenis_kepiting: stockOutForm.jenis_kepiting.value,
            jumlah: parseFloat(stockOutForm.jumlah.value),
            keterangan: stockOutForm.keterangan.value,
        });
        setMessage('success', 'Data pengeluaran berhasil ditambahkan!');
        stockOutForm.reset();
        await fetchStockData();
    } catch (error) {
        setMessage('error', error.response?.data?.message || 'Gagal menambahkan data pengeluaran');
    }
});

salesTransactionForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const selectedGrade = salesGradeSelect.value;
    if (!selectedGrade) {
        setMessage('error', 'Pilih grade Kepiting terlebih dahulu.');
        return;
    }

    const prices = getCurrentSalesPriceMap();
    const persisted = getPersistedSalesPrices();
    const selectedPrice = prices[selectedGrade] > 0 ? prices[selectedGrade] : persisted[selectedGrade];

    if (!selectedPrice || selectedPrice <= 0) {
        setMessage('error', `Masukkan dan konfirmasi harga untuk Grade ${selectedGrade} terlebih dahulu.`);
        return;
    }

    if (!salesQty.value || parseFloat(salesQty.value) <= 0) {
        setMessage('error', 'Masukkan jumlah kg yang valid.');
        return;
    }

    try {
        await api.post('/sales-order-detail', {
            grade: selectedGrade,
            qty: parseFloat(salesQty.value),
            price: parseFloat(selectedPrice)
        });
        setMessage('success', 'Transaksi berhasil ditambahkan!');
        salesTransactionForm.reset();
        salesGradeSelect.value = selectedGrade;
        restoreSalesPriceField();
        await fetchSalesTransactions();
    } catch (error) {
        setMessage('error', error.response?.data?.message || 'Gagal menyimpan transaksi');
    }
});

if (salesPriceA) {
    salesPriceA.addEventListener('input', () => updateCurrentSalesPrice());
}
if (salesPriceB) {
    salesPriceB.addEventListener('input', () => updateCurrentSalesPrice());
}
if (salesPriceC) {
    salesPriceC.addEventListener('input', () => updateCurrentSalesPrice());
}

if (filterSalesGrade) {
    filterSalesGrade.addEventListener('change', renderSalesTransactions);
}
if (filterSalesDate) {
    filterSalesDate.addEventListener('change', renderSalesTransactions);
}
if (resetSalesFilters) {
    resetSalesFilters.addEventListener('click', () => {
        if (filterSalesGrade) filterSalesGrade.value = '';
        if (filterSalesDate) filterSalesDate.value = '';
        renderSalesTransactions();
    });
}

if (salesChartType) {
    salesChartType.addEventListener('change', () => {
        localStorage.setItem(SALES_CHART_TYPE_STORAGE_KEY, salesChartType.value);
        renderSalesChart();
    });
}

confirmSalesPrice.addEventListener('click', () => {
    const prices = getCurrentSalesPriceMap();
    if (prices.A <= 0 && prices.B <= 0 && prices.C <= 0) {
        setMessage('error', 'Isi minimal satu harga grade yang valid sebelum menyimpan.');
        return;
    }

    setPersistedSalesPrices(prices);
    updateCurrentSalesPrice(prices);
    setMessage('success', 'Harga per grade berhasil disimpan.');
});

if (applyPredictionFilterBtn && predictionMonthSelect && predictionYearSelect) {
    applyPredictionFilterBtn.addEventListener('click', async () => {
        const month = Number(predictionMonthSelect.value);
        const year = Number(predictionYearSelect.value);

        if (predictionMeta?.min_year && predictionMeta?.min_month) {
            const minDateValue = predictionMeta.min_year * 100 + predictionMeta.min_month;
            const selectedDateValue = year * 100 + month;
            if (selectedDateValue < minDateValue) {
                setMessage('error', `Batas prediksi tidak boleh lebih awal dari ${predictionMeta.min_month}/${predictionMeta.min_year}.`);
                return;
            }
        }
        if (predictionMeta?.max_year && predictionMeta?.max_month) {
            const maxDateValue = predictionMeta.max_year * 100 + predictionMeta.max_month;
            const selectedDateValue = year * 100 + month;
            if (selectedDateValue > maxDateValue) {
                setMessage('error', `Batas prediksi tidak boleh lebih akhir dari ${predictionMeta.max_month}/${predictionMeta.max_year}.`);
                return;
            }
        }

        await fetchPredictionDashboard(month, year);
        setMessage('success', `Prediksi diperbarui untuk ${month}/${year}.`);
    });
}

if (refreshPredictionBtn) {
    refreshPredictionBtn.addEventListener('click', async () => {
        await fetchPredictionDashboard();
        setMessage('success', 'Prediksi berhasil diperbarui.');
    });
}

menuHome.addEventListener('click', async () => {
    const token = localStorage.getItem('api_token');
    if (!token) {
        setMessage('error', 'Silakan login terlebih dahulu untuk membuka menu.');
        return;
    }
    try {
        setAuthHeader(token);
        const user = await getCurrentUser();
        showHome(user);
        await fetchStockData();
        if (!isKaryawan(user)) {
            await fetchSalesTransactions();
            await fetchPredictionDashboard();
            renderSalesChart();
        }
        closeSidebar();
    } catch (error) {
        console.error('Menu home error:', error);
        clearAuthHeader();
        setMessage('error', 'Sesi tidak valid. Silakan login kembali.');
        showAuth();
    }
});

menuTransaction.addEventListener('click', async () => {
    const token = localStorage.getItem('api_token');
    if (!token) {
        setMessage('error', 'Silakan login terlebih dahulu untuk membuka menu.');
        return;
    }
    try {
        setAuthHeader(token);
        const user = await getCurrentUser();
        showTransaction(user);
        await fetchSalesTransactions();
        closeSidebar();
    } catch (error) {
        console.error('Menu transaction error:', error);
        clearAuthHeader();
        setMessage('error', 'Sesi tidak valid. Silakan login kembali.');
        showAuth();
    }
});

menuBookkeeping.addEventListener('click', async () => {
    const token = localStorage.getItem('api_token');
    if (!token) {
        setMessage('error', 'Silakan login terlebih dahulu untuk membuka menu.');
        return;
    }
    try {
        setAuthHeader(token);
        const user = await getCurrentUser();
        showBookkeeping(user);
        await fetchStockData();
        closeSidebar();
    } catch (error) {
        console.error('Menu bookkeeping error:', error);
        clearAuthHeader();
        setMessage('error', 'Sesi tidak valid. Silakan login kembali.');
        showAuth();
    }
});

// Mobile Menu Handlers
if (menuHomeMobile) {
    menuHomeMobile.addEventListener('click', async () => {
        const token = localStorage.getItem('api_token');
        if (!token) {
            setMessage('error', 'Silakan login terlebih dahulu untuk membuka menu.');
            return;
        }
        try {
            setAuthHeader(token);
            const user = await getCurrentUser();
            showHome(user);
            await fetchStockData();
            if (!isKaryawan(user)) {
                await fetchSalesTransactions();
                await fetchPredictionDashboard();
                renderSalesChart();
            }
            closeSidebar();
        } catch (error) {
            console.error('Menu home error:', error);
            clearAuthHeader();
            setMessage('error', 'Sesi tidak valid. Silakan login kembali.');
            showAuth();
        }
    });
}

if (menuTransactionMobile) {
    menuTransactionMobile.addEventListener('click', async () => {
        const token = localStorage.getItem('api_token');
        if (!token) {
            setMessage('error', 'Silakan login terlebih dahulu untuk membuka menu.');
            return;
        }
        try {
            setAuthHeader(token);
            const user = await getCurrentUser();
            showTransaction(user);
            await fetchSalesTransactions();
            closeSidebar();
        } catch (error) {
            console.error('Menu transaction error:', error);
            clearAuthHeader();
            setMessage('error', 'Sesi tidak valid. Silakan login kembali.');
            showAuth();
        }
    });
}

if (menuBookkeepingMobile) {
    menuBookkeepingMobile.addEventListener('click', async () => {
        const token = localStorage.getItem('api_token');
        if (!token) {
            setMessage('error', 'Silakan login terlebih dahulu untuk membuka menu.');
            return;
        }
        try {
            setAuthHeader(token);
            const user = await getCurrentUser();
            showBookkeeping(user);
            await fetchStockData();
            if (!isKaryawan(user)) {
                await fetchPredictionDashboard();
            }
            closeSidebar();
        } catch (error) {
            console.error('Menu bookkeeping error:', error);
            clearAuthHeader();
            setMessage('error', 'Sesi tidak valid. Silakan login kembali.');
            showAuth();
        }
    });
}

filterStockInGrade.addEventListener('change', renderStockTables);
filterStockInDate.addEventListener('change', renderStockTables);
filterStockOutGrade.addEventListener('change', renderStockTables);
filterStockOutDate.addEventListener('change', renderStockTables);
resetStockInFilters.addEventListener('click', () => {
    filterStockInGrade.value = '';
    filterStockInDate.value = '';
    fetchStockData();
});
resetStockOutFilters.addEventListener('click', () => {
    filterStockOutGrade.value = '';
    filterStockOutDate.value = '';
    fetchStockData();
});

if (mobileMenuToggle) {
    mobileMenuToggle.addEventListener('click', () => {
        if (mobileMenu) {
            mobileMenu.classList.toggle('hidden');
        }
    });
}

// Close mobile menu when menu item is clicked
const allMenuItems = document.querySelectorAll('.menu-item');
allMenuItems.forEach(item => {
    item.addEventListener('click', () => {
        if (mobileMenu && !mobileMenu.classList.contains('hidden')) {
            mobileMenu.classList.add('hidden');
        }
    });
});

restoreSalesPriceField();
restoreSalesChartType();
updateStockResetCountdown();
initializePasswordToggles();
loadDashboard();
