<?php
/**
 * Layout condiviso di tutte le pagine.
 * Le pagine impostano $title, $showHeader, $head, $content e $scripts
 * prima di richiedere questo file.
 */
$title = $title ?? 'ClasseMorta';
$showHeader = $showHeader ?? true;
$head = $head ?? '';
$content = $content ?? '';
$scripts = $scripts ?? '';
$nonce = $nonce ?? '';
$username = $username ?? '';
$account = $account ?? '';
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= e(asset('favicon.png')) ?>">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="<?= e(asset('vendor/tailwind.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/css/icons.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('styles.css')) ?>">
    <style>
        * { font-family: 'Inter', system-ui, sans-serif; }
        :root { color-scheme: light dark; }
        .bg-grid { background-image: linear-gradient(to right, #f5d0d1 1px, transparent 1px), linear-gradient(to bottom, #f5d0d1 1px, transparent 1px); background-size: 24px 24px; }
        @media (prefers-color-scheme: dark) {
            .bg-grid { background-image: linear-gradient(to right, #3d1215 1px, transparent 1px), linear-gradient(to bottom, #3d1215 1px, transparent 1px); }
        }
        /* Header fluttuante: staccato a riposo (mt-4), scivola 1:1 col scroll
           fino a toccare il bordo e scivola a piena larghezza.
           Nessuna transition su top: la sticky lo muove nativamente, senza scatti. */
        .cm-header { top: 0; }
        .cm-header-wrap { max-width: 80rem; transition: width .35s ease, max-width .35s ease, padding .35s ease; }
        .cm-header-card { transition: border-radius .35s ease, padding .35s ease; }
        /* A riposo (fluttua) la pilla si stringe al contenuto (fit-content) con un
           poco di respiro; allo scroll torna a piena larghezza con padding 1.5rem.
           Sinistra un filo più ampia: a destra il bottone utente ha già il suo p-2. */
        .cm-header:not(.is-scrolled) .cm-header-wrap { width: fit-content; }
        .cm-header:not(.is-scrolled) .cm-header-card { padding-left: 1.25rem; padding-right: 0.75rem; }
        .cm-header.is-scrolled .cm-header-wrap { width: 100%; max-width: 100%; padding-inline: 0; }
        .cm-header.is-scrolled .cm-header-card { border-radius: 1.5rem; padding-inline: 1.5rem; }
        /* Respiro tra le voci: cresce con lo spazio disponibile (lg, xl). */
        .cm-nav { gap: 1rem; margin-inline: 1rem; }
        .cm-nav i { margin-right: .4rem; }
        @media (min-width: 1024px) {
            .cm-nav { gap: 1.25rem; margin-inline: 1.25rem; }
            .cm-nav a { white-space: nowrap; }
        }
        @media (min-width: 1280px) {
            .cm-nav { gap: 1.75rem; margin-inline: 2rem; }
        }
        /* Logo: un filo più grande e con la scritta allineata al testo della nav
           (l'arco sopra "MORTA" occupa la metà alta dell'immagine). */
        .cm-logo { height: 2.25rem; width: auto; transform: translateY(-6px); }
    </style>
    <?= $head ?>
</head>
<body class="bg-blush-50 dark:bg-blush-950 text-slate-900 dark:text-slate-100 min-h-screen transition-colors duration-200">
    <script nonce="<?= e($nonce) ?>">const CM_BASE = <?= json_encode(cm_base_path()); ?>;</script>
    <?php if ($showHeader): ?>
    <!-- Global Navbar -->
    <header class="cm-header sticky mt-4 z-40">
        <div class="cm-header-wrap mx-auto px-4 sm:px-6 lg:px-8">
            <div class="cm-header-card flex items-center justify-between h-14 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-lg shadow-black/5">
                <div class="flex items-center shrink-0">
                    <a href="<?= e(url('/dashboard')) ?>" class="inline-flex items-center">
                        <img src="<?= e(asset('logo.png')) ?>" alt="ClasseMorta" class="cm-logo dark:hidden" />
                        <img src="<?= e(asset('logo-light.png')) ?>" alt="" aria-hidden="true" class="cm-logo hidden dark:block" />
                    </a>
                </div>
                <nav class="cm-nav flex items-center">
                    <a href="<?= e(url('/agenda')) ?>" class="text-slate-900 dark:text-white hover:underline"><i class="fas fa-calendar-alt"></i>Agenda</a>
                    <a href="<?= e(url('/orario')) ?>" class="text-slate-900 dark:text-white hover:underline"><i class="fas fa-clock"></i>Orario</a>
                    <a href="<?= e(url('/voti')) ?>" class="text-slate-900 dark:text-white hover:underline"><i class="fas fa-star"></i>Valutazioni</a>
                    <a href="<?= e(url('/lezioni')) ?>" class="text-slate-900 dark:text-white hover:underline"><i class="fas fa-book"></i>Lezioni</a>
                    <a href="<?= e(url('/materiali')) ?>" class="text-slate-900 dark:text-white hover:underline"><i class="fas fa-file"></i>Materiali</a>
                    <a href="<?= e(url('/bacheca')) ?>" class="text-slate-900 dark:text-white hover:underline"><i class="fas fa-comments"></i>Bacheca</a>
                </nav>
                <div class="cm-header-actions flex items-center gap-4">
                    <div class="relative" x-data="userMenu()" data-username="<?= e($username) ?>" data-account="<?= e($account) ?>">
                        <button @click="open = !open" class="flex items-center gap-2 p-2 rounded-xl hover:bg-neutral-100 dark:hover:bg-neutral-800 transition-colors">
                            <div class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center">
                                <span class="text-xs font-medium text-primary-700 dark:text-primary-300" x-text="username.charAt(0).toUpperCase()"></span>
                            </div>
                            <span class="text-sm font-medium text-slate-700 dark:text-slate-300 hidden sm:block" x-text="username"></span>
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" @click.outside="open = false" x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="absolute right-0 mt-2 w-48 bg-white dark:bg-neutral-900 rounded-xl shadow-lg border border-neutral-200 dark:border-neutral-800 py-2 z-50">
                            <div class="px-4 py-2 border-b border-neutral-200 dark:border-neutral-800">
                                <p class="text-xs font-medium text-slate-600 dark:text-slate-300">Connesso come</p>
                                <p class="text-sm font-semibold text-slate-900 dark:text-white truncate" x-text="account"></p>
                            </div>
                            <div x-show="profile" class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800">
                                <p class="text-xs font-medium text-slate-600 dark:text-slate-300">Classe</p>
                                <template x-if="classInfo()">
                                    <div class="mt-1">
                                        <p class="text-lg font-bold text-slate-900 dark:text-white leading-tight" x-text="classInfo().code"></p>
                                        <p x-show="classInfo().course" class="text-sm text-slate-600 dark:text-slate-300" x-text="classInfo().course"></p>
                                        <p x-show="profile?.anno_scol" class="text-xs text-slate-500 dark:text-slate-400 mt-1" x-text="'Anno scolastico ' + profile?.anno_scol"></p>
                                    </div>
                                </template>
                                <p x-show="!classInfo()" class="text-sm text-slate-700 dark:text-slate-300">Profilo non disponibile</p>
                            </div>
                            <a href="#" class="block px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-neutral-100 dark:hover:bg-neutral-800" @click.prevent="loadProfile()">Profilo</a>
                            <a href="#" class="block px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-neutral-100 dark:hover:bg-neutral-800" @click.prevent="logout()">Esci</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <?php endif; ?>

    <?= $content ?>

    <!-- Alpine.js per interattività leggera -->
    <script nonce="<?= e($nonce) ?>">
        function userMenu() {
            return {
                open: false,
                username: '',
                account: '',
                profile: null,
                init() {
                    this.username = this.$el.dataset.username || '';
                    this.account = this.$el.dataset.account || this.username;
                },
                // "4DINF INFORMATICA" -> { code: '4 DINF', course: 'Informatica' }
                classInfo() {
                    const desc = (this.profile?.classe_desc || '').trim();
                    if (!desc) return null;
                    const [first, ...rest] = desc.split(/\s+/);
                    const m = first.match(/^(\d+)([a-z]+)$/i);
                    const course = rest.join(' ').toLowerCase();
                    return {
                        code: m ? m[1] + ' ' + m[2].toUpperCase() : first,
                        course: course.charAt(0).toUpperCase() + course.slice(1)
                    };
                },
                async loadProfile() {
                    if (this.profile) {
                        this.profile = null;
                        return;
                    }
                    try {
                        const response = await fetch(CM_BASE + '/api/classeviva/profile');
                        this.profile = response.ok ? await response.json() : null;
                    } catch {
                        this.profile = null;
                    }
                },
                async logout() {
                    const response = await fetch(CM_BASE + '/api/auth/logout', { method: 'POST' });
                    if (response.ok || response.status === 401) window.location.assign(CM_BASE + '/login');
                }
            };
        }
        const cmHeader = document.querySelector('.cm-header');
        if (cmHeader) {
            const cmOnScroll = () => cmHeader.classList.toggle('is-scrolled', window.scrollY > 8);
            cmOnScroll();
            addEventListener('scroll', cmOnScroll, { passive: true });
        }
    </script>
    <script defer src="<?= e(asset('vendor/alpine.js')) ?>"></script>
    <?= $scripts ?>
</body>
</html>
