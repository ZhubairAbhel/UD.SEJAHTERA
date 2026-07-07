import axios from 'axios';

const api = axios.create({
    baseURL: '/api',
    headers: {
        Accept: 'application/json',
    },
});

// DOM Elements
const message = document.getElementById('message');
const authSection = document.getElementById('authSection');
const dashboardSection = document.getElementById('dashboardSection');
const loginForm = document.getElementById('loginForm');
const registerForm = document.getElementById('registerForm');

// Navbar
const userInfo = document.getElementById('userInfo');
const navUserName = document.getElementById('navUserName');
const navUserRole = document.getElementById('navUserRole');
const navLoginArea = document.getElementById('navLoginArea');
const navLogoutBtn = document.getElementById('navLogoutBtn');
const navLoginBtn = document.getElementById('navLoginBtn');
const navRegisterBtn = document.getElementById('navRegisterBtn');

// Stats
const statProducts = document.getElementById('statProducts');
const statOrders = document.getElementById('statOrders');
const statCustomers = document.getElementById('statCustomers');
const statPurchases = document.getElementById('statPurchases');

// Lists
const productList = document.getElementById('productList');
const salesList = document.getElementById('salesList');
const customerList = document.getElementById('customerList');
const purchaseList = document.getElementById('purchaseList');

// Refresh buttons
const refreshProducts = document.getElementById('refreshProducts');
const refreshSales = document.getElementById('refreshSales');
const refreshCustomers = document.getElementById('refreshCustomers');
const refreshPurchases = document.getElementById('refreshPurchases');
let messageTimeoutId = null;

function prepareToastHost() {
    if (!message) {
        return;
    }

    message.className = 'fixed right-4 top-4 z-50 flex w-[calc(100%-2rem)] max-w-sm flex-col gap-3 pointer-events-none';
    message.setAttribute('aria-live', 'polite');
    message.setAttribute('aria-atomic', 'true');
}

function setMessage(type, text) {
    if (!message) {
        return;
    }

    prepareToastHost();

    if (messageTimeoutId) {
        clearTimeout(messageTimeoutId);
    }

    const bgClass = type === 'error'
        ? 'border-red-200 bg-red-50 text-red-700'
        : 'border-green-200 bg-green-50 text-green-700';

    message.innerHTML = `
        <div class="pointer-events-auto rounded-2xl border px-4 py-3 shadow-lg ${bgClass}">
            <div class="flex items-start gap-3">
                <div class="min-w-0 flex-1 text-sm font-medium leading-6">${text}</div>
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

function setAuthHeader(token) {
    api.defaults.headers.common.Authorization = `Bearer ${token}`;
    localStorage.setItem('api_token', token);
}

function clearMessage() {
    if (messageTimeoutId) {
        clearTimeout(messageTimeoutId);
        messageTimeoutId = null;
    }

    message.innerHTML = '';
    message.classList.add('hidden');
}

function clearAuthHeader() {
    delete api.defaults.headers.common.Authorization;
    localStorage.removeItem('api_token');
}

function showAuth() {
    authSection.classList.remove('hidden');
    dashboardSection.classList.add('hidden');
    userInfo.classList.add('hidden');
    navLogoutBtn.classList.add('hidden');
    navLoginArea.classList.remove('hidden');
}

function showDashboard(user) {
    authSection.classList.add('hidden');
    dashboardSection.classList.remove('hidden');
    userInfo.classList.remove('hidden');
    navLogoutBtn.classList.remove('hidden');
    navLoginArea.classList.add('hidden');
    
    navUserName.textContent = user.name || '-';
    navUserRole.textContent = user.role?.name_role || '-';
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
                        ${columns.map(col => `<th class="px-3 py-2 font-semibold text-slate-900 dark:text-white">${col.label}</th>`).join('')}
                    </tr>
                </thead>
                <tbody>
                    ${items.map(item => `
                        <tr class="border-b border-slate-100 dark:border-slate-800">
                            ${columns.map(col => `
                                <td class="px-3 py-2 text-slate-700 dark:text-slate-300">
                                    ${item[col.key] || '-'}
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

async function fetchProducts() {
    try {
        const response = await api.get('/product');
        const items = response.data.data || response.data || [];
        
        renderTable(
            items.slice(0, 5).map(p => ({
                id: p.id,
                name: p.product_name || p.name || 'N/A',
                status: p.status || 'Active'
            })),
            [
                { key: 'id', label: 'ID' },
                { key: 'name', label: 'Nama Produk' },
                { key: 'status', label: 'Status' }
            ],
            'productList'
        );
        
        statProducts.textContent = items.length || 0;
    } catch (error) {
        productList.innerHTML = '<p class="text-red-600 dark:text-red-400">Gagal memuat produk</p>';
    }
}

async function fetchSalesOrders() {
    try {
        const response = await api.get('/sales-order');
        const items = response.data.data || response.data || [];
        
        renderTable(
            items.slice(0, 5).map(o => ({
                id: o.id,
                date: o.created_at?.split('T')[0] || o.date || 'N/A',
                total: o.grand_total || o.total_price || 0
            })),
            [
                { key: 'id', label: 'ID' },
                { key: 'date', label: 'Tanggal' },
                { key: 'total', label: 'Total' }
            ],
            'salesList'
        );
        
        statOrders.textContent = items.length || 0;
    } catch (error) {
        salesList.innerHTML = '<p class="text-red-600 dark:text-red-400">Gagal memuat pesanan</p>';
    }
}

async function fetchCustomers() {
    try {
        const response = await api.get('/customer');
        const items = response.data.data || response.data || [];
        
        renderTable(
            items.slice(0, 5).map(c => ({
                id: c.id,
                name: c.customer_name || c.name || 'N/A',
                phone: c.customer_phone || c.phone || '-'
            })),
            [
                { key: 'id', label: 'ID' },
                { key: 'name', label: 'Nama' },
                { key: 'phone', label: 'Telepon' }
            ],
            'customerList'
        );
        
        statCustomers.textContent = items.length || 0;
    } catch (error) {
        customerList.innerHTML = '<p class="text-red-600 dark:text-red-400">Gagal memuat pelanggan</p>';
    }
}

async function fetchPurchaseOrders() {
    try {
        const response = await api.get('/purchase-order');
        const items = response.data.data || response.data || [];
        
        renderTable(
            items.slice(0, 5).map(p => ({
                id: p.id,
                date: p.created_at?.split('T')[0] || p.date || 'N/A',
                status: p.status || 'Pending'
            })),
            [
                { key: 'id', label: 'ID' },
                { key: 'date', label: 'Tanggal' },
                { key: 'status', label: 'Status' }
            ],
            'purchaseList'
        );
        
        statPurchases.textContent = items.length || 0;
    } catch (error) {
        purchaseList.innerHTML = '<p class="text-red-600 dark:text-red-400">Gagal memuat pembelian</p>';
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
        const response = await api.post('/me');
        showDashboard(response.data);
        
        // Load all data
        await Promise.all([
            fetchProducts(),
            fetchSalesOrders(),
            fetchCustomers(),
            fetchPurchaseOrders()
        ]);
    } catch (error) {
        clearAuthHeader();
        showAuth();
    }
}

// Event Listeners
loginForm.addEventListener('submit', async (e) => {
    e.preventDefault();

    const payload = {
        username: loginForm.username.value,
        password: loginForm.password.value,
    };

    try {
        const response = await api.post('/login', payload);
        setAuthHeader(response.data.token);
        showDashboard(response.data.user);
        
        await Promise.all([
            fetchProducts(),
            fetchSalesOrders(),
            fetchCustomers(),
            fetchPurchaseOrders()
        ]);
        
        setMessage('success', 'Login berhasil!');
        loginForm.reset();
    } catch (error) {
        setMessage('error', error.response?.data?.message || 'Login gagal');
    }
});

registerForm.addEventListener('submit', async (e) => {
    e.preventDefault();

    const payload = {
        name: registerForm.name.value,
        email: registerForm.email.value,
        username: registerForm.username.value,
        password: registerForm.password.value,
        id_role: registerForm.id_role.value,
    };

    try {
        await api.post('/register', payload);
        setMessage('success', 'Registrasi berhasil! Silakan login.');
        registerForm.reset();
    } catch (error) {
        setMessage('error', error.response?.data?.message || 'Registrasi gagal');
    }
});

navLoginBtn.addEventListener('click', () => {
    showAuth();
});

navRegisterBtn.addEventListener('click', () => {
    showAuth();
});

navLogoutBtn.addEventListener('click', () => {
    clearAuthHeader();
    showAuth();
    setMessage('success', 'Logout berhasil!');
});

refreshProducts.addEventListener('click', fetchProducts);
refreshSales.addEventListener('click', fetchSalesOrders);
refreshCustomers.addEventListener('click', fetchCustomers);
refreshPurchases.addEventListener('click', fetchPurchaseOrders);

// Load dashboard on page load
loadDashboard();
