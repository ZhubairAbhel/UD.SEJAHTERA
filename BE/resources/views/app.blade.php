<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Dashboard Pembukuan</title>
        <link rel="preconnect" href="https://fonts.bunny.net" />
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-[#FDFDFC] dark:bg-[#0a0a0a] text-[#1b1b18] min-h-screen">
        <div class="mx-auto max-w-7xl p-4 lg:p-8">
            <header class="mb-6">
                <p class="text-sm text-slate-500 dark:text-slate-300">Frontend sederhana untuk backend Anda</p>
                <h1 class="text-3xl font-semibold tracking-tight text-slate-900 dark:text-white">Dashboard Pembukuan & Prediksi Penjualan</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600 dark:text-slate-400">Login, daftar pengguna baru, dan lihat data produk serta pesanan terbaru langsung dari API backend.</p>
            </header>

            <div id="message" class="hidden"></div>

            <div class="grid gap-4 lg:grid-cols-[320px_1fr]">
                <aside class="space-y-4">
                    <section class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-[#121212]">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-sm uppercase tracking-[0.15em] text-slate-500 dark:text-slate-400">Status Autentikasi</p>
                                <h2 id="auth-status" class="mt-1 text-xl font-semibold text-slate-900 dark:text-white">Belum login</h2>
                            </div>
                            <button id="logoutBtn" class="hidden btn btn-primary">Logout</button>
                        </div>
                        <div id="userCard" class="mt-4 hidden space-y-2 rounded-2xl bg-slate-50 p-4 text-sm text-slate-700 dark:bg-slate-900 dark:text-slate-200">
                            <p><span class="font-semibold">Nama:</span> <span id="userName">-</span></p>
                            <p><span class="font-semibold">Username:</span> <span id="userUsername">-</span></p>
                            <p><span class="font-semibold">Role:</span> <span id="userRole">-</span></p>
                        </div>
                    </section>

                    <section class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-[#121212]">
                        <div class="mb-4 flex gap-2">
                            <button id="btnLogin" class="flex-1 btn btn-primary">Login</button>
                            <button id="btnRegister" class="flex-1 btn btn-secondary">Register</button>
                        </div>

                        <form id="loginForm" class="space-y-3">
                            <div>
                                <label for="loginUsername" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Username</label>
                                <input id="loginUsername" name="username" type="text" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                            </div>
                            <div>
                                <label for="loginPassword" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Password</label>
                                <input id="loginPassword" name="password" type="password" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                            </div>
                            <button type="submit" class="w-full btn btn-primary">Masuk</button>
                        </form>

                        <form id="registerForm" class="hidden space-y-3">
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
                                <input id="registerPassword" name="password" type="password" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                            </div>
                            <div>
                                <label for="registerRole" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Role</label>
                                <select id="registerRole" name="id_role" required class="mt-1 h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                    <option value="1">Owner</option>
                                    <option value="2">Karyawan</option>
                                </select>
                            </div>
                            <button type="submit" class="w-full btn btn-primary">Daftar</button>
                        </form>
                    </section>
                </aside>

                <main class="space-y-4">
                    <section id="dashboard" class="hidden rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-[#121212]">
                        <div class="mb-4 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                            <div>
                                <p class="text-sm text-slate-500 dark:text-slate-400">Ringkasan Data</p>
                                <h2 class="mt-1 text-2xl font-semibold text-slate-900 dark:text-white">Produk dan Pesanan Terbaru</h2>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                <button id="refreshProductsBtn" class="btn btn-primary">Muat Produk</button>
                                <button id="refreshSalesBtn" class="btn btn-primary">Muat Pesanan</button>
                            </div>
                        </div>
                        <div class="grid gap-4 lg:grid-cols-2">
                            <div class="rounded-3xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-900">
                                <h3 class="text-lg font-semibold text-slate-900 dark:text-white">Daftar Produk</h3>
                                <div id="productList" class="mt-3 text-sm text-slate-700 dark:text-slate-200"></div>
                            </div>
                            <div class="rounded-3xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-900">
                                <h3 class="text-lg font-semibold text-slate-900 dark:text-white">Pesanan Terbaru</h3>
                                <div id="salesOrderList" class="mt-3 text-sm text-slate-700 dark:text-slate-200"></div>
                            </div>
                        </div>
                    </section>
                </main>
            </div>
        </div>
    </body>
</html>
