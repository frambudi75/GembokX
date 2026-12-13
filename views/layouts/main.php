<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($title ?? 'GembokX | Password Manager') ?></title>
    <meta name="csrf-token" content="<?= $csrf_token() ?>">
    <!-- Favicon & Touch Icon -->
    <link rel="icon" type="image/png" sizes="64x64" href="<?= $url('/assets/img/favicon.png?v=2.0') ?>">
    <link rel="icon" type="image/svg+xml" href="<?= $url('/assets/img/favicon.svg?v=2.0') ?>">
    <link rel="apple-touch-icon" href="<?= $url('/assets/img/icon-192.png?v=2.0') ?>">
    <!-- PWA Web App Manifest & Mobile Meta -->
    <link rel="manifest" href="<?= $url('/manifest.json') ?>">
    <meta name="theme-color" content="#0b0f19">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="GembokX">
    <!-- Tailwind CSS CDN -->
    <script>
        // Saring peringatan produksi CDN agar konsol browser tetap bersih
        (function() {
            const _warn = console.warn;
            console.warn = function(...args) {
                if (args[0] && typeof args[0] === 'string' && args[0].includes('cdn.tailwindcss.com')) return;
                _warn.apply(console, args);
            };
        })();
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        gray: {
                            750: '#262f40',
                            850: '#151d2e',
                            950: '#0b0f19'
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                        mono: ['JetBrains Mono', 'Menlo', 'Courier New', 'monospace']
                    }
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        /* Kustom scrollbar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(156, 163, 175, 0.4); border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(156, 163, 175, 0.6); }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
    <script>
        window.PV_CONFIG = {
            baseUrl: '<?= $url('/') ?>',
            csrfToken: '<?= $csrf_token() ?>',
            autolockMinutes: <?= (int) ($autolockMinutes ?? 15) ?>,
            routes: {
                sync: '<?= $url('/api/vault/sync') ?>',
                saveItem: '<?= $url('/api/vault/save') ?>',
                deleteItem: '<?= $url('/api/vault/delete') ?>',
                trash: '<?= $url('/api/vault/trash') ?>',
                restoreItem: '<?= $url('/api/vault/restore') ?>',
                destroyItem: '<?= $url('/api/vault/destroy') ?>',
                emptyTrash: '<?= $url('/api/vault/empty-trash') ?>',
                toggleFavorite: '<?= $url('/api/vault/favorite') ?>',
                saveFolder: '<?= $url('/api/folder/save') ?>',
                deleteFolder: '<?= $url('/api/folder/delete') ?>',
                setup2fa: '<?= $url('/api/settings/2fa/setup') ?>',
                confirm2fa: '<?= $url('/api/settings/2fa/confirm') ?>',
                disable2fa: '<?= $url('/api/settings/2fa/disable') ?>',
                changeMasterKey: '<?= $url('/api/settings/master-key') ?>',
                updateKdf: '<?= $url('/api/settings/kdf') ?>',
                updateDiscord: '<?= $url('/api/settings/discord') ?>',
                testDiscord: '<?= $url('/api/settings/discord/test') ?>',
                updateAutoLock: '<?= $url('/api/settings/autolock') ?>',
                importVault: '<?= $url('/api/vault/import') ?>',
                updateProfile: '<?= $url('/api/profile/update') ?>',
                uploadAvatar: '<?= $url('/api/profile/avatar') ?>',
                adminUserList: '<?= $url('/api/admin/users/list') ?>',
                adminUserCreate: '<?= $url('/api/admin/users/create') ?>',
                adminUserToggleStatus: '<?= $url('/api/admin/users/toggle-status') ?>',
                adminUserChangeRole: '<?= $url('/api/admin/users/change-role') ?>',
                adminUserDelete: '<?= $url('/api/admin/users/delete') ?>',
                adminUserResetPassword: '<?= $url('/api/admin/users/reset-password') ?>',
                adminSystemDiscord: '<?= $url('/api/admin/settings/discord') ?>',
                adminSystemDiscordTest: '<?= $url('/api/admin/settings/discord/test') ?>'
            },
            vaultKeyMeta: <?= json_encode($vaultKey ?? []) ?>
        };
    </script>
</head>
<body class="bg-gray-100 dark:bg-gray-950 text-gray-800 dark:text-gray-100 min-h-screen flex flex-col antialiased selection:bg-blue-500 selection:text-white">

    <!-- Top Navigation Bar -->
    <header class="sticky top-0 z-30 bg-white/95 dark:bg-gray-900/95 backdrop-blur-xs border-b border-gray-200 dark:border-gray-800 transition-colors">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <!-- Brand Logo -->
            <a href="<?= $url('/vault') ?>" class="flex items-center space-x-2 sm:space-x-3 group flex-shrink-0">
                <img src="<?= $url('/assets/img/icon-192.png?v=2.0') ?>" class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg shadow-xs group-hover:scale-105 transition flex-shrink-0 object-contain" alt="GembokX">
                <div>
                    <span class="text-sm sm:text-base font-bold tracking-tight text-gray-900 dark:text-white flex items-center whitespace-nowrap">
                        GembokX <span class="hidden sm:inline-block ml-2 px-1.5 py-0.5 text-[9px] uppercase font-bold tracking-wider bg-blue-100 dark:bg-blue-950 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-900/50 rounded">Zero-Knowledge</span>
                    </span>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 font-medium leading-none hidden sm:block">Self-Hosted Password Vault</p>
                </div>
            </a>

            <!-- Search Bar (Desktop sm+) -->
            <div class="hidden sm:flex flex-1 max-w-md mx-4">
                <div class="relative w-full">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input type="text" id="vault-search-input" placeholder="Cari item di brankas..." oninput="VaultApp.renderVaultUI(this.value)" class="w-full pl-10 pr-16 py-2 text-sm bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl focus:outline-hidden focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500 transition placeholder-gray-400">
                    <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none">
                        <kbd class="px-1.5 py-0.5 text-[10px] font-semibold text-gray-400 bg-gray-200 dark:bg-gray-700/80 rounded border border-gray-300 dark:border-gray-600/70 shadow-2xs">Ctrl K</kbd>
                    </div>
                </div>
            </div>

            <!-- Action Controls -->
            <div class="flex items-center space-x-1 sm:space-x-2 flex-shrink-0">
                <!-- Mobile Search Toggle -->
                <button type="button" onclick="const b = document.getElementById('mobile-search-bar'); b.classList.toggle('hidden'); if(!b.classList.contains('hidden')) document.getElementById('mobile-vault-search-input')?.focus();" class="p-2 sm:hidden text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition" title="Cari Item">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </button>

                <!-- Admin User Manager Link -->
                <?php if (($user['role'] ?? 'user') === 'admin'): ?>
                <a href="<?= $url('/admin/users') ?>" class="inline-flex items-center space-x-1.5 p-1.5 sm:px-2.5 sm:py-1.5 text-xs font-semibold text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/70 border border-blue-200 dark:border-blue-900/50 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-900 transition" title="Kelola Anggota / Pengguna">
                    <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    <span class="hidden sm:inline">Pengguna</span>
                </a>
                <?php endif; ?>

                <!-- Generator Button (Desktop) -->
                <button type="button" onclick="openModal('generator-modal')" class="hidden md:flex items-center space-x-1.5 px-3 py-2 text-xs font-medium text-gray-700 dark:text-gray-200 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-700 transition" title="Generator Kata Sandi (Pintasan: G)">
                    <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z"></path></svg>
                    <span>Generator</span>
                </button>

                <!-- Privacy Mode / Shoulder-Surfing Shield Toggle -->
                <button type="button" id="btn-privacy-toggle" onclick="VaultApp.togglePrivacyMode()" class="p-2 text-gray-500 hover:text-blue-600 dark:text-gray-400 dark:hover:text-blue-400 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition" title="Mode Anti-Intip / Privacy Shield">
                    <svg id="icon-privacy-off" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <svg id="icon-privacy-on" class="w-5 h-5 text-blue-500 hidden" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"></path></svg>
                </button>

                <!-- Theme Toggle (Desktop/Tablet; di mobile tersedia di Menu) -->
                <button type="button" onclick="ThemeManager.toggle()" class="hidden sm:inline-flex p-2 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition" title="Ganti Mode Gelap/Terang">
                    <svg class="w-5 h-5 hidden dark:block text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 9H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    <svg class="w-5 h-5 block dark:hidden text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                </button>

                <!-- Kunci Brankas (Desktop/Tablet; di mobile tersedia di Menu) -->
                <button type="button" onclick="VaultApp.lockVault()" class="hidden sm:inline-flex p-2 text-gray-500 hover:text-amber-600 dark:text-gray-400 dark:hover:text-amber-400 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition" title="Kunci Brankas Sekarang">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                </button>

                <!-- User Dropdown / Menu Trigger (Avatar) -->
                <div class="relative flex-shrink-0">
                    <button type="button" onclick="openModal('user-menu-sheet')" class="flex items-center p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition cursor-pointer flex-shrink-0" title="Menu Pengguna & Profil (<?= $e($user['username'] ?? '') ?>)">
                        <?php if (!empty($user['avatar'])): ?>
                            <img src="<?= $url($e($user['avatar'])) ?>" class="w-8 h-8 rounded-lg object-cover border border-gray-200 dark:border-gray-700 shadow-2xs flex-shrink-0" alt="Avatar">
                        <?php else: ?>
                            <div class="w-8 h-8 rounded-lg bg-blue-600 text-white font-bold flex items-center justify-center text-xs uppercase shadow-xs flex-shrink-0">
                                <?= substr($e($user['username'] ?? 'U'), 0, 1) ?>
                            </div>
                        <?php endif; ?>
                    </button>
                </div>

                <!-- Logout (Desktop) -->
                <a href="<?= $url('/logout') ?>" class="hidden sm:inline-flex p-2 text-gray-400 hover:text-rose-600 dark:hover:text-rose-400 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition" title="Keluar">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                </a>
            </div>
        </div>

        <!-- Mobile Search Dropdown Bar -->
        <div id="mobile-search-bar" class="hidden sm:hidden border-t border-gray-200 dark:border-gray-800 bg-gray-50/95 dark:bg-gray-900/95 px-4 py-2.5 transition">
            <div class="relative w-full">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input type="text" id="mobile-vault-search-input" placeholder="Cari item di brankas..." oninput="VaultApp.renderVaultUI(this.value)" class="w-full pl-9 pr-8 py-2 text-sm bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl focus:outline-hidden focus:ring-2 focus:ring-blue-500/50 text-gray-900 dark:text-white">
                <button type="button" onclick="document.getElementById('mobile-vault-search-input').value=''; VaultApp.renderVaultUI('');" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-gray-400 hover:text-gray-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
        </div>
    </header>

    <!-- Main Content Grid with Safe Area Padding -->
    <div class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-6 pb-24 lg:pb-8">
        <?= $content ?>
    </div>

    <!-- Mobile Bottom Navigation Bar (Fixed for phone/tablet, hidden on desktop lg) -->
    <nav class="fixed bottom-0 inset-x-0 z-30 lg:hidden bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-800 pb-[env(safe-area-inset-bottom,0px)] shadow-lg transition-colors">
        <div class="grid grid-cols-4 h-14 max-w-md mx-auto items-center text-center">
            <!-- 1. Vault -->
            <button type="button" onclick="if (document.getElementById('vault-items-container')) { VaultApp.setFilter('all'); window.scrollTo({top: 0, behavior: 'smooth'}); } else { window.location.href = '<?= $url('/vault') ?>'; }" class="flex flex-col items-center justify-center py-1 text-blue-600 dark:text-blue-400 hover:opacity-80 transition min-h-[44px]">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                <span class="text-[10px] font-medium mt-0.5">Brankas</span>
            </button>

            <!-- 2. Folders -->
            <button type="button" onclick="openModal('folder-sheet-modal')" class="flex flex-col items-center justify-center py-1 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 transition min-h-[44px]">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path></svg>
                <span class="text-[10px] font-medium mt-0.5">Folder</span>
            </button>

            <!-- 3. Generator -->
            <button type="button" onclick="openModal('generator-modal')" class="flex flex-col items-center justify-center py-1 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 transition min-h-[44px]">
                <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z"></path></svg>
                <span class="text-[10px] font-medium mt-0.5">Generator</span>
            </button>

            <!-- 4. Settings / User Menu -->
            <button type="button" onclick="openModal('user-menu-sheet')" class="flex flex-col items-center justify-center py-1 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 transition min-h-[44px]" title="Buka Menu Pengguna">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                <span class="text-[10px] font-medium mt-0.5">Menu</span>
            </button>
        </div>
    </nav>

    <!-- Core Scripts (Load first so partials and components can use them) -->
    <script src="<?= $url('/assets/js/argon2.umd.min.js?v=2.2') ?>"></script>
    <script src="<?= $url('/assets/js/crypto.js?v=2.3') ?>"></script>
    <script src="<?= $url('/assets/js/generator.js') ?>"></script>
    <script src="<?= $url('/assets/js/biometrics.js') ?>"></script>
    <script src="<?= $url('/assets/js/app.js?v=1.5') ?>"></script>
    <script src="<?= $url('/assets/js/vault.js?v=1.7') ?>"></script>

    <!-- Modals Terintegrasi -->
    <?php include dirname(__DIR__) . '/partials/modal_unlock.php'; ?>
    <?php include dirname(__DIR__) . '/partials/modal_item.php'; ?>
    <?php include dirname(__DIR__) . '/partials/modal_detail.php'; ?>
    <?php include dirname(__DIR__) . '/partials/modal_share_secret.php'; ?>
    <?php include dirname(__DIR__) . '/partials/modal_generator.php'; ?>
    <?php include dirname(__DIR__) . '/partials/modal_folder.php'; ?>
    <?php include dirname(__DIR__) . '/partials/modal_folder_sheet.php'; ?>
    <?php include dirname(__DIR__) . '/partials/modal_user_menu.php'; ?>

    <!-- Service Worker Registration & PWA Install Listener -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('<?= $url('/sw.js') ?>')
                    .then(reg => console.log('[PWA] Service Worker terdaftar (Scope:', reg.scope, ')'))
                    .catch(err => console.warn('[PWA] Service Worker gagal daftar:', err));
            });
        }

        // PWA Install Prompt Listener
        let deferredPrompt;
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            window.PWA_PROMPT = deferredPrompt;
            console.log('[PWA] Aplikasi siap diinstal ke home screen');
        });
    </script>
</body>
</html>
