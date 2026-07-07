<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dashboard - Pembukuan & Prediksi Penjualan</title>
    <link rel="preconnect" href="https://fonts.bunny.net" />
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/main-dashboard.js'])
</head>
<body class="bg-slate-50 dark:bg-slate-950">
    <!-- Navbar -->
    <nav class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 fixed w-full top-0 z-50">
        <div class="px-4 py-3 lg:px-8">
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <button id="mobileMenuToggle" class="hidden rounded-lg p-2 hover:bg-slate-100 dark:hover:bg-slate-800 lg:hidden">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div>
                        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Pembukuan</h1>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Dashboard Manajemen Bisnis</p>
                    </div>
                </div>
                
                <!-- Desktop Menu -->
                <div id="navMainMenuDesktop" class="hidden items-center gap-2">
                    <button id="menuHome" class="menu-item h-10 px-4 py-2 rounded-lg text-sm font-medium transition active">
                        Dashboard
                    </button>
                    <button id="menuTransaction" class="menu-item h-10 px-4 py-2 rounded-lg text-sm font-medium transition">
                        Transaksi
                    </button>
                    <button id="menuBookkeeping" class="menu-item h-10 px-4 py-2 rounded-lg text-sm font-medium transition">
                        Pembukuan
                    </button>
                </div>
                
                <div class="flex items-center gap-4">
                    <div id="userInfo" class="hidden text-right">
                        <p id="navUserName" class="font-semibold text-slate-900 dark:text-white">-</p>
                        <p id="navUserRole" class="text-sm text-slate-500 dark:text-slate-400">-</p>
                    </div>
                    <button id="navLogoutBtn" class="hidden btn btn-danger">Logout</button>
                    <div id="navLoginArea" class="flex gap-2">
                        <a id="navLoginBtn" href="{{ route('login.page') }}" class="btn btn-primary">Login</a>
                    </div>
                </div>
            </div>
            
            <!-- Mobile Menu -->
            <div id="mobileMenu" class="hidden mt-2 space-y-2 pb-2">
                <button id="menuHomeMobile" class="menu-item w-full h-10 px-4 py-2 rounded-lg text-sm font-medium text-left transition active">
                    Dashboard
                </button>
                <button id="menuTransactionMobile" class="menu-item w-full h-10 px-4 py-2 rounded-lg text-sm font-medium text-left transition">
                    Transaksi
                </button>
                <button id="menuBookkeepingMobile" class="menu-item w-full h-10 px-4 py-2 rounded-lg text-sm font-medium text-left transition">
                    Pembukuan
                </button>
            </div>
        </div>
    </nav>

            <div class="flex min-h-screen pt-20">
        <!-- Main Content -->
        <main class="flex-1 w-full overflow-auto">
            <div class="mx-4 mt-4 lg:mx-8">
                <div id="message" class="hidden"></div>
                <div class="space-y-4">

                <!-- Auth Section -->
                <div id="authSection" class="p-4 lg:p-8">
                <div class="space-y-4">
                    @php($authMode = $authMode ?? 'login')
                    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="grid gap-6 lg:grid-cols-1">
                            @if ($authMode === 'login')
                            <div>
                                <h2 class="text-2xl font-bold text-slate-900 dark:text-white">Login</h2>
                                <form id="loginForm" class="mt-4 space-y-3">
                                    <div>
                                        <label for="loginUsername" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Username</label>
                                        <input id="loginUsername" name="username" type="text" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                    </div>
                                    <div>
                                        <label for="loginPassword" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Password</label>
                                        <div class="relative mt-1">
                                            <input id="loginPassword" name="password" type="password" required class="h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 pr-12 text-sm text-slate-900 outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                            <button type="button" class="password-toggle absolute inset-y-0 right-0 flex w-12 items-center justify-center text-slate-500 transition hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200" data-target="loginPassword" aria-label="Tampilkan password" aria-pressed="false">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path class="eye-open" stroke-linecap="round" stroke-linejoin="round" d="M1.5 12s3.5-7 10.5-7 10.5 7 10.5 7-3.5 7-10.5 7-10.5-7-10.5-7z" />
                                                    <circle class="eye-open" cx="12" cy="12" r="3" />
                                                    <path class="eye-closed hidden" stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M9.9 4.2A10.9 10.9 0 0 1 12 4c7 0 10.5 8 10.5 8a16.8 16.8 0 0 1-4.1 5.1M6.1 6.1A16.9 16.9 0 0 0 1.5 12S5 20 12 20a10.8 10.8 0 0 0 4.1-.8M10.6 10.6a2 2 0 1 0 2.8 2.8" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                    <button type="submit" class="w-full btn btn-primary">Masuk</button>
                                </form>
                                <p class="mt-3 text-sm text-slate-600 dark:text-slate-400">
                                    Belum punya akun?
                                    <a href="{{ route('register.page') }}" class="font-semibold text-slate-900 underline dark:text-slate-100">Daftar di sini</a>
                                </p>
                            </div>
                            @else
                            <div>
                                <h2 class="text-2xl font-bold text-slate-900 dark:text-white">Register</h2>
                                <form id="registerForm" class="mt-4 space-y-3">
                                    <div>
                                        <label for="registerName" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Nama Lengkap</label>
                                        <input id="registerName" name="name" type="text" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                    </div>
                                    <div>
                                        <label for="registerEmail" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Email</label>
                                        <input id="registerEmail" name="email" type="email" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                    </div>
                                    <div>
                                        <label for="registerUsername" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Username</label>
                                        <input id="registerUsername" name="username" type="text" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                    </div>
                                    <div>
                                        <label for="registerPassword" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Password</label>
                                        <div class="relative mt-1">
                                            <input id="registerPassword" name="password" type="password" required class="h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 pr-12 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                            <button type="button" class="password-toggle absolute inset-y-0 right-0 flex w-12 items-center justify-center text-slate-500 transition hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200" data-target="registerPassword" aria-label="Tampilkan password" aria-pressed="false">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path class="eye-open" stroke-linecap="round" stroke-linejoin="round" d="M1.5 12s3.5-7 10.5-7 10.5 7 10.5 7-3.5 7-10.5 7-10.5-7-10.5-7z" />
                                                    <circle class="eye-open" cx="12" cy="12" r="3" />
                                                    <path class="eye-closed hidden" stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M9.9 4.2A10.9 10.9 0 0 1 12 4c7 0 10.5 8 10.5 8a16.8 16.8 0 0 1-4.1 5.1M6.1 6.1A16.9 16.9 0 0 0 1.5 12S5 20 12 20a10.8 10.8 0 0 0 4.1-.8M10.6 10.6a2 2 0 1 0 2.8 2.8" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                    <div>
                                        <label for="registerRole" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Role</label>
                                        <select id="registerRole" class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" disabled>
                                            <option value="2" selected>Karyawan</option>
                                        </select>
                                        <input type="hidden" name="id_role" value="2" />
                                    </div>
                                    <button type="submit" class="w-full btn btn-primary">Daftar</button>
                                </form>
                                <p class="mt-3 text-sm text-slate-600 dark:text-slate-400">
                                    Sudah punya akun?
                                    <a href="{{ route('login.page') }}" class="font-semibold text-slate-900 underline dark:text-slate-100">Login di sini</a>
                                </p>
                            </div>
                            @endif
                        </div>
                    </section>
                </div>
            </div>

            <!-- Home Dashboard -->
            <div id="homeContent" class="hidden px-4 pb-4 pt-0.5 lg:px-8 lg:pb-8 lg:pt-1">
                <div class="space-y-4">
                    <div class="inline-flex items-center rounded-xl border border-cyan-200 bg-cyan-50 px-3 py-2 text-sm font-medium text-cyan-900 shadow-sm dark:border-cyan-900 dark:bg-cyan-950/40 dark:text-cyan-200">
                        <span id="stockResetCountdown">-</span>
                    </div>

                    <!-- Stats Section -->
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <p class="text-sm font-medium text-slate-600 dark:text-slate-400">Total Pemasukkan</p>
                            <p id="totalStockIn" class="mt-1 text-4xl font-bold text-green-600">0 kg</p>
                            <div class="mt-2 space-y-1 text-sm text-slate-600 dark:text-slate-400">
                                <p>Grade A: <span id="totalStockInA">0 kg</span></p>
                                <p>Grade B: <span id="totalStockInB">0 kg</span></p>
                                <p>Grade C: <span id="totalStockInC">0 kg</span></p>
                            </div>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <p class="text-sm font-medium text-slate-600 dark:text-slate-400">Total Pengeluaran</p>
                            <p id="totalStockOut" class="mt-1 text-4xl font-bold text-red-600">0 kg</p>
                            <div class="mt-2 space-y-1 text-sm text-slate-600 dark:text-slate-400">
                                <p>Grade A: <span id="totalStockOutA">0 kg</span></p>
                                <p>Grade B: <span id="totalStockOutB">0 kg</span></p>
                                <p>Grade C: <span id="totalStockOutC">0 kg</span></p>
                            </div>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <p class="text-sm font-medium text-slate-600 dark:text-slate-400">Stok Barang</p>
                            <p id="totalStockBalance" class="mt-1 text-4xl font-bold text-cyan-600">0 kg</p>
                            <div class="mt-2 space-y-1 text-sm text-slate-600 dark:text-slate-400">
                                <p>Grade A: <span id="totalStockBalanceA">0 kg</span></p>
                                <p>Grade B: <span id="totalStockBalanceB">0 kg</span></p>
                                <p>Grade C: <span id="totalStockBalanceC">0 kg</span></p>
                            </div>
                        </div>
                    </div>

                    <!-- Sales Chart -->
                    <div id="salesChartCard" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <h3 class="text-lg font-semibold text-slate-900 dark:text-white">Grafik Penjualan</h3>
                            <select id="salesChartType" class="h-10 rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                <option value="stacked-bar">Batang Bertumpuk</option>
                                <option value="grouped-bar">Batang Terpisah</option>
                                <option value="line">Garis</option>
                                <option value="area">Area</option>
                            </select>
                        </div>
                        <div class="relative h-80">
                            <canvas id="salesChart"></canvas>
                        </div>
                    </div>

                    <!-- Prediction Dashboard -->
                    <div id="predictionDashboardCard" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                            <div>
                                <h3 class="text-lg font-semibold text-slate-900 dark:text-white">Prediksi Penjualan</h3>
                            </div>
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <select id="predictionMonth" class="h-11 rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                    <option value="1">Januari</option>
                                    <option value="2">Februari</option>
                                    <option value="3">Maret</option>
                                    <option value="4">April</option>
                                    <option value="5">Mei</option>
                                    <option value="6">Juni</option>
                                    <option value="7">Juli</option>
                                    <option value="8">Agustus</option>
                                    <option value="9">September</option>
                                    <option value="10">Oktober</option>
                                    <option value="11">November</option>
                                    <option value="12">Desember</option>
                                </select>
                                <select id="predictionYear" class="h-11 rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white"></select>
                                <button id="applyPredictionFilter" class="btn btn-secondary w-full sm:w-auto">Terapkan</button>
                                <button id="refreshPrediction" class="btn btn-secondary w-full sm:w-auto">Muat Ulang Prediksi</button>
                            </div>
                        </div>
                        <div class="mt-6 grid gap-4 lg:grid-cols-3">
                            <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-950">
                                <div class="relative h-72">
                                    <canvas id="predictionChart"></canvas>
                                </div>
                            </div>
                            <div class="space-y-4">
                                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                                    <h4 class="text-lg font-semibold text-slate-900 dark:text-white">Top Produk</h4>
                                    <div id="predictionSummary" class="mt-3 space-y-3 text-sm text-slate-600 dark:text-slate-400">
                                        <p>Memuat data prediksi...</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="ownerAccountCard" class="hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="mb-3">
                            <h3 class="text-lg font-semibold text-slate-900 dark:text-white">Buat Akun Owner</h3>
                        </div>
                        <form id="ownerCreateForm" class="grid gap-3 md:grid-cols-2">
                            <div>
                                <label for="ownerCreateName" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Nama Lengkap</label>
                                <input id="ownerCreateName" name="name" type="text" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                            </div>
                            <div>
                                <label for="ownerCreateUsername" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Username</label>
                                <input id="ownerCreateUsername" name="username" type="text" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                            </div>
                            <div>
                                <label for="ownerCreateEmail" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Email</label>
                                <input id="ownerCreateEmail" name="email" type="email" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                            </div>
                            <input type="hidden" name="role_name" value="owner" />
                            <div class="md:col-span-2">
                                <label for="ownerCreatePassword" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Password</label>
                                <div class="relative mt-1">
                                    <input id="ownerCreatePassword" name="password" type="password" minlength="8" required class="h-12 w-full rounded-lg border border-slate-300 bg-white px-3 pr-12 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                    <button type="button" class="password-toggle absolute inset-y-0 right-0 flex w-12 items-center justify-center text-slate-500 transition hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200" data-target="ownerCreatePassword" aria-label="Tampilkan password" aria-pressed="false">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path class="eye-open" stroke-linecap="round" stroke-linejoin="round" d="M1.5 12s3.5-7 10.5-7 10.5 7 10.5 7-3.5 7-10.5 7-10.5-7-10.5-7z" />
                                            <circle class="eye-open" cx="12" cy="12" r="3" />
                                            <path class="eye-closed hidden" stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M9.9 4.2A10.9 10.9 0 0 1 12 4c7 0 10.5 8 10.5 8a16.8 16.8 0 0 1-4.1 5.1M6.1 6.1A16.9 16.9 0 0 0 1.5 12S5 20 12 20a10.8 10.8 0 0 0 4.1-.8M10.6 10.6a2 2 0 1 0 2.8 2.8" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <button type="submit" class="w-full btn btn-primary">Buat Akun Owner</button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>

            <!-- Transaction Content -->
            <div id="transactionContent" class="hidden p-4 lg:p-8">
                <div class="space-y-4">
                    <form id="salesTransactionForm" class="space-y-3">
                        <div id="salesPriceCard" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                                <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-2">Harga/kg</h3>
                                <p id="currentSalesPrice" class="text-sm text-slate-600 dark:text-slate-400 mb-3">Harga saat ini: Grade A: -, Grade B: -, Grade C: -</p>
                                <div class="grid gap-3 md:grid-cols-3">
                                    <div>
                                        <label for="salesPriceA" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Harga Grade A (Rp/kg)</label>
                                        <input id="salesPriceA" name="price_a" type="number" min="0" step="100" class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" placeholder="Contoh: 15000" />
                                    </div>
                                    <div>
                                        <label for="salesPriceB" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Harga Grade B (Rp/kg)</label>
                                        <input id="salesPriceB" name="price_b" type="number" min="0" step="100" class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" placeholder="Contoh: 12000" />
                                    </div>
                                    <div>
                                        <label for="salesPriceC" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Harga Grade C (Rp/kg)</label>
                                        <input id="salesPriceC" name="price_c" type="number" min="0" step="100" class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" placeholder="Contoh: 9000" />
                                    </div>
                                </div>
                                <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-start">
                                    <button id="confirmSalesPrice" type="button" class="btn btn-primary w-full">Konfirmasi Harga</button>
                                </div>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 space-y-3">
                                <div class="flex items-center justify-between gap-4 mb-3">
                                    <div>
                                        <h3 class="text-lg font-semibold text-slate-900 dark:text-white">Transaksi Penjualan</h3>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="salesProduct" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Produk</label>
                                    <select id="salesProduct" name="product" disabled class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-100 px-3 text-sm text-slate-900 outline-none dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                        <option value="kepiting">Kepiting</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="salesGrade" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Grade</label>
                                    <select id="salesGrade" name="grade" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                        <option value="">Pilih grade</option>
                                        <option value="A">Grade A</option>
                                        <option value="B">Grade B</option>
                                        <option value="C">Grade C</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="salesQty" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Jumlah (kg)</label>
                                    <input id="salesQty" name="qty" type="number" min="1" step="0.01" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                </div>
                                <div>
                                    <button type="submit" class="mt-3 w-full btn btn-success">Tambah Transaksi</button>
                                </div>
                            </div>
                        </form>
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-3">
                                <h4 class="text-lg font-semibold text-slate-900 dark:text-white">Riwayat Transaksi</h4>
                            </div>
                            <div class="grid gap-2">
                                <select id="filterSalesGrade" class="h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                    <option value="">Grade</option>
                                    <option value="A">A</option>
                                    <option value="B">B</option>
                                    <option value="C">C</option>
                                </select>
                                <div class="flex items-center gap-2">
                                    <input id="filterSalesDate" type="date" class="flex-1 h-12 rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                    <button id="resetSalesFilters" type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-300 bg-slate-100 text-slate-700 transition hover:bg-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700" title="Refresh filter">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            <div id="salesTransactionHistory" class="text-sm text-slate-600 dark:text-slate-400 overflow-auto max-h-96 mt-3"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bookkeeping Content -->
            <div id="bookkeepingContent" class="hidden p-4 lg:p-8">
                <div class="space-y-4">
                    <div class="grid gap-4 lg:grid-cols-2 items-stretch">
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 h-full">
                            <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-3">Input Pemasukkan</h3>
                            <form id="stockInForm" class="space-y-3">
                                <div>
                                    <label for="stockInDate" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Tanggal</label>
                                    <input id="stockInDate" name="tanggal" type="date" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                </div>
                                <div>
                                    <label for="stockInGrade" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Jenis Kepiting</label>
                                    <select id="stockInGrade" name="jenis_kepiting" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                        <option value="">-- Pilih Grade --</option>
                                        <option value="A">Grade A</option>
                                        <option value="B">Grade B</option>
                                        <option value="C">Grade C</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="stockInQty" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Jumlah (kg)</label>
                                    <input id="stockInQty" name="jumlah" type="number" step="0.01" min="0" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                </div>
                                <button type="submit" class="mt-3 w-full btn btn-success">Simpan Pemasukkan</button>
                            </form>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 h-full">
                            <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-3">Input Pengeluaran</h3>
                            <form id="stockOutForm" class="space-y-3">
                                <div>
                                    <label for="stockOutDate" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Tanggal</label>
                                    <input id="stockOutDate" name="tanggal" type="date" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                </div>
                                <div>
                                    <label for="stockOutGrade" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Jenis Kepiting</label>
                                    <select id="stockOutGrade" name="jenis_kepiting" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                        <option value="">-- Pilih Grade --</option>
                                        <option value="A">Grade A</option>
                                        <option value="B">Grade B</option>
                                        <option value="C">Grade C</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="stockOutQty" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Jumlah (kg)</label>
                                    <input id="stockOutQty" name="jumlah" type="number" step="0.01" min="0" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                </div>
                                <div>
                                    <label for="stockOutDesc" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Keterangan</label>
                                    <textarea id="stockOutDesc" name="keterangan" rows="3" class="mt-2 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white"></textarea>
                                </div>
                                <button type="submit" class="mt-3 w-full btn btn-danger">Simpan Pengeluaran</button>
                            </form>
                        </div>
                    </div>

                    <!-- Data Tables -->
                    <div class="grid gap-4 lg:grid-cols-2">
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-3">
                                <h3 class="text-lg font-semibold text-slate-900 dark:text-white">Riwayat Pemasukkan</h3>
                            </div>
                            <div class="grid gap-2">
                                <select id="filterStockInGrade" class="h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                    <option value="">Grade</option>
                                    <option value="A">A</option>
                                    <option value="B">B</option>
                                    <option value="C">C</option>
                                </select>
                                <div class="flex items-center gap-2">
                                    <input id="filterStockInDate" type="date" class="flex-1 h-12 rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                    <button id="resetStockInFilters" type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-300 bg-slate-100 text-slate-700 transition hover:bg-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700" title="Refresh filter">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            <div id="stockInList" class="text-sm text-slate-600 dark:text-slate-400 overflow-auto max-h-96 mt-3"></div>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-3">
                                <h3 class="text-lg font-semibold text-slate-900 dark:text-white">Riwayat Pengeluaran</h3>
                            </div>
                            <div class="grid gap-2">
                                <select id="filterStockOutGrade" class="h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                    <option value="">Grade</option>
                                    <option value="A">A</option>
                                    <option value="B">B</option>
                                    <option value="C">C</option>
                                </select>
                                <div class="flex items-center gap-2">
                                    <input id="filterStockOutDate" type="date" class="flex-1 h-12 rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                    <button id="resetStockOutFilters" type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-300 bg-slate-100 text-slate-700 transition hover:bg-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700" title="Refresh filter">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            <div id="stockOutList" class="text-sm text-slate-600 dark:text-slate-400 overflow-auto max-h-96 mt-3"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </main>
    </div>
</body>
</html>
