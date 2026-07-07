import axios from 'axios';

const api = axios.create({
    baseURL: '/api',
    headers: {
        Accept: 'application/json',
    },
});

const message = document.getElementById('message');
const loginForm = document.getElementById('loginForm');
const registerForm = document.getElementById('registerForm');
const btnLogin = document.getElementById('btnLogin');
const btnRegister = document.getElementById('btnRegister');
const logoutBtn = document.getElementById('logoutBtn');
const authStatus = document.getElementById('auth-status');
const userCard = document.getElementById('userCard');
const userName = document.getElementById('userName');
const userUsername = document.getElementById('userUsername');
const userRole = document.getElementById('userRole');

const dashboard = document.getElementById('dashboard');
const productList = document.getElementById('productList');
const salesOrderList = document.getElementById('salesOrderList');
const refreshProductsBtn = document.getElementById('refreshProductsBtn');
const refreshSalesBtn = document.getElementById('refreshSalesBtn');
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

    const colorClass = type === 'error'
        ? 'border-red-200 bg-red-50 text-red-700'
        : 'border-emerald-200 bg-emerald-50 text-emerald-700';

    message.innerHTML = `
        <div class="pointer-events-auto rounded-3xl border px-4 py-3 shadow-lg ${colorClass}">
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

function clearMessage() {
    if (messageTimeoutId) {
        clearTimeout(messageTimeoutId);
        messageTimeoutId = null;
    }

    message.innerHTML = '';
    message.classList.add('hidden');
}

function setAuthHeader(token) {
    api.defaults.headers.common.Authorization = `Bearer ${token}`;
    localStorage.setItem('api_token', token);
}

function clearAuthHeader() {
    delete api.defaults.headers.common.Authorization;
    localStorage.removeItem('api_token');
}

function showForm(name) {
    loginForm.classList.toggle('hidden', name !== 'login');
    registerForm.classList.toggle('hidden', name !== 'register');
    btnLogin.classList.toggle('bg-slate-900', name === 'login');
    btnLogin.classList.toggle('text-white', name === 'login');
    btnLogin.classList.toggle('bg-white', name !== 'login');
    btnLogin.classList.toggle('text-slate-900', name !== 'login');
    btnRegister.classList.toggle('bg-slate-900', name === 'register');
    btnRegister.classList.toggle('text-white', name === 'register');
    btnRegister.classList.toggle('bg-white', name !== 'register');
    btnRegister.classList.toggle('text-slate-900', name !== 'register');
}

function updateUserCard(user) {
    if (!user) {
        authStatus.textContent = 'Belum login';
        userCard.classList.add('hidden');
        dashboard.classList.add('hidden');
        logoutBtn.classList.add('hidden');
        return;
    }

    authStatus.textContent = 'Login berhasil';
    userCard.classList.remove('hidden');
    dashboard.classList.remove('hidden');
    logoutBtn.classList.remove('hidden');
    userName.textContent = user.name || '-';
    userUsername.textContent = user.username || '-';
    userRole.textContent = user.role?.name_role || '-';
}

function renderProducts(items) {
    const list = Array.isArray(items) ? items : [items];
    if (list.length === 0) {
        productList.innerHTML = '<p class="text-sm text-slate-500 dark:text-slate-400">Belum ada produk.</p>';
        return;
    }

    productList.innerHTML = `
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm text-slate-700 dark:text-slate-200">
                <thead class="border-b border-slate-200 dark:border-slate-700">
                    <tr>
                        <th class="px-4 py-3 font-semibold">ID</th>
                        <th class="px-4 py-3 font-semibold">Nama Produk</th>
                    </tr>
                </thead>
                <tbody>
                    ${list.map(product => `
                        <tr class="border-b border-slate-200 dark:border-slate-700">
                            <td class="px-4 py-3">${product.id ?? '-'}</td>
                            <td class="px-4 py-3">${product.product_name ?? product.name ?? '-'}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        </div>
    `;
}

function renderSales(items) {
    const list = Array.isArray(items) ? items : [items];
    if (list.length === 0) {
        salesOrderList.innerHTML = '<p class="text-sm text-slate-500 dark:text-slate-400">Belum ada pesanan terbaru.</p>';
        return;
    }

    salesOrderList.innerHTML = `
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm text-slate-700 dark:text-slate-200">
                <thead class="border-b border-slate-200 dark:border-slate-700">
                    <tr>
                        <th class="px-4 py-3 font-semibold">ID</th>
                        <th class="px-4 py-3 font-semibold">Tanggal</th>
                        <th class="px-4 py-3 font-semibold">Total</th>
                    </tr>
                </thead>
                <tbody>
                    ${list.map(order => `
                        <tr class="border-b border-slate-200 dark:border-slate-700">
                            <td class="px-4 py-3">${order.id ?? '-'}</td>
                            <td class="px-4 py-3">${order.created_at ?? order.date ?? '-'}</td>
                            <td class="px-4 py-3">${order.total_price ?? order.total ?? order.grand_total ?? '-'}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        </div>
    `;
}

async function fetchProducts() {
    try {
        const response = await api.get('/product');
        renderProducts(response.data.data ?? response.data);
    } catch (error) {
        renderProducts([]);
        setMessage('error', 'Gagal memuat produk. Pastikan Anda sudah login.');
    }
}

async function fetchSales() {
    try {
        const response = await api.get('/sales-order/latest');
        renderSales(response.data.data ?? response.data);
    } catch (error) {
        renderSales([]);
        setMessage('error', 'Gagal memuat pesanan terbaru. Pastikan Anda sudah login.');
    }
}

async function loadCurrentUser() {
    const token = localStorage.getItem('api_token');
    if (!token) {
        updateUserCard(null);
        showForm('login');
        return;
    }

    setAuthHeader(token);

    try {
        const response = await api.post('/me');
        updateUserCard(response.data);
        await Promise.all([fetchProducts(), fetchSales()]);
        clearMessage();
    } catch (error) {
        clearAuthHeader();
        updateUserCard(null);
        showForm('login');
    }
}

loginForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearMessage();

    const payload = {
        username: loginForm.username.value,
        password: loginForm.password.value,
    };

    try {
        const response = await api.post('/login', payload);
        setAuthHeader(response.data.token);
        updateUserCard(response.data.user);
        await Promise.all([fetchProducts(), fetchSales()]);
        setMessage('success', 'Login berhasil. Data backend dimuat.');
    } catch (error) {
        setMessage('error', error.response?.data?.message || 'Login gagal. Cek username dan password.');
    }
});

registerForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearMessage();

    const payload = {
        name: registerForm.name.value,
        email: registerForm.email.value,
        username: registerForm.username.value,
        password: registerForm.password.value,
        id_role: registerForm.id_role.value,
    };

    try {
        await api.post('/register', payload);
        setMessage('success', 'Pendaftaran berhasil. Silakan login.');
        showForm('login');
        registerForm.reset();
    } catch (error) {
        setMessage('error', error.response?.data?.message || 'Pendaftaran gagal. Periksa data dan coba lagi.');
    }
});

btnLogin.addEventListener('click', () => {
    showForm('login');
    clearMessage();
});

btnRegister.addEventListener('click', () => {
    showForm('register');
    clearMessage();
});

logoutBtn.addEventListener('click', () => {
    clearAuthHeader();
    updateUserCard(null);
    showForm('login');
    setMessage('success', 'Logout berhasil.');
});

refreshProductsBtn.addEventListener('click', async () => {
    clearMessage();
    await fetchProducts();
});

refreshSalesBtn.addEventListener('click', async () => {
    clearMessage();
    await fetchSales();
});

showForm('login');
loadCurrentUser();
