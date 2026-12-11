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
        /* Sfondo unico per tutte le pagine: base quasi neutra (un filo di rosa),
           due aloni rossi morbidi negli angoli e una griglia leggerissima che
           sfuma verso il basso. Fisso al viewport, così non "scorre" né fa giunture. */
        :root {
            --cm-bg: #fbf4f4;
            --cm-glow-a: rgb(248 113 113 / .22);
            --cm-glow-b: rgb(239 68 68 / .16);
            --cm-grid: rgb(220 38 38 / .04);
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --cm-bg: #1a0d0f;
                --cm-glow-a: rgb(220 38 38 / .2);
                --cm-glow-b: rgb(220 38 38 / .24);
                --cm-grid: rgb(248 113 113 / .04);
            }
        }
        body { background-color: var(--cm-bg); }
        body::before, body::after { content: ""; position: fixed; inset: 0; z-index: -1; pointer-events: none; }
        body::before {
            background:
                radial-gradient(42rem 32rem at 0% 0%, var(--cm-glow-a), transparent 70%),
                radial-gradient(48rem 36rem at 100% 100%, var(--cm-glow-b), transparent 70%);
        }
        body::after {
            background-image: linear-gradient(to right, var(--cm-grid) 1px, transparent 1px), linear-gradient(to bottom, var(--cm-grid) 1px, transparent 1px);
            background-size: 24px 24px;
            -webkit-mask-image: linear-gradient(to bottom, #000, transparent 85%);
            mask-image: linear-gradient(to bottom, #000, transparent 85%);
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
        /* Telefono/tablet (< lg): le voci non ci stanno, finiscono nel menu a
           tendina aperto dal bottone ☰; la barra va a tutta larghezza. */
        .cm-header-card { position: relative; }
        .cm-burger { display: none; align-items: center; justify-content: center; width: 2.5rem; height: 2.5rem; border-radius: .75rem; color: #0f172a; transition: background-color .15s; }
        .cm-burger:hover { background: #f5f5f5; }
        .cm-mobile-nav { position: absolute; left: 0; right: 0; top: calc(100% + .5rem); display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .25rem; padding: .5rem; border-radius: 1rem; background: #fff; border: 1px solid #e5e5e5; box-shadow: 0 10px 15px -3px rgb(0 0 0 / .1), 0 4px 6px -4px rgb(0 0 0 / .1); }
        .cm-mobile-nav a { display: flex; align-items: center; gap: .75rem; padding: .75rem; border-radius: .75rem; font-weight: 500; color: #0f172a; }
        .cm-mobile-nav a:hover { background: #f5f5f5; }
        .cm-mobile-nav i { width: 1.25rem; text-align: center; color: #64748b; }
        @media (prefers-color-scheme: dark) {
            .cm-burger { color: #fff; }
            .cm-burger:hover { background: #262626; }
            .cm-mobile-nav { background: #171717; border-color: #262626; }
            .cm-mobile-nav a { color: #fff; }
            .cm-mobile-nav a:hover { background: #262626; }
            .cm-mobile-nav i { color: #94a3b8; }
        }
        @media (max-width: 1023.98px) {
            .cm-header-card .cm-nav { display: none; }
            .cm-header:not(.is-scrolled) .cm-header-wrap { width: 100%; }
            .cm-burger { display: inline-flex; }
        }
        @media (min-width: 1024px) {
            .cm-mobile-nav { display: none !important; }
        }
        @media (max-width: 374px) {
            .cm-logo { height: 2rem; transform: translateY(-5px); }
            .cm-header-actions { gap: .5rem; }
            .cm-mobile-nav { grid-template-columns: 1fr; }
        }
    </style>
    <?= $head ?>
</head>
<body class="text-slate-900 dark:text-slate-100 min-h-screen transition-colors duration-200">
    <script nonce="<?= e($nonce) ?>">const CM_BASE = <?= json_encode(cm_base_path()); ?>;</script>
    <?php if ($showHeader): ?>
    <!-- Global Navbar -->
    <header class="cm-header sticky mt-4 z-40">
        <div class="cm-header-wrap mx-auto px-4 sm:px-6 lg:px-8">
            <div class="cm-header-card flex items-center justify-between h-14 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-lg shadow-black/5" x-data="{ navOpen: false }" @click.outside="navOpen = false" @keydown.escape.window="navOpen = false">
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
                    <div class="relative" x-data="userMenu()" data-username="<?= e($username) ?>" data-account="<?= e($account) ?>" @click="navOpen = false">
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
                            <div x-show="profile" class="px-4 py-2 border-b border-neutral-200 dark:border-neutral-800">
                                <p class="text-xs font-medium text-slate-600 dark:text-slate-300">Profilo</p>
                                <p class="text-sm text-slate-700 dark:text-slate-300" x-text="profile.classe_desc ? 'Classe ' + profile.classe_desc + (profile.anno_scol ? ' • ' + profile.anno_scol : '') : 'Profilo non disponibile'"></p>
                            </div>
                            <a href="#" class="block px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-neutral-100 dark:hover:bg-neutral-800" @click.prevent="loadProfile()">Profilo</a>
                            <a href="#" class="block px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-neutral-100 dark:hover:bg-neutral-800" @click.prevent="logout()">Esci</a>
                        </div>
                    </div>
                    <!-- Solo < lg: apre il menu con le voci della nav -->
                    <button type="button" class="cm-burger" @click="navOpen = !navOpen" :aria-expanded="navOpen.toString()" aria-expanded="false" aria-controls="cm-mobile-nav" aria-label="Menu">
                        <i class="fas fa-bars" x-show="!navOpen"></i>
                        <i class="fas fa-xmark" x-show="navOpen" style="display: none"></i>
                    </button>
                </div>
                <nav id="cm-mobile-nav" class="cm-mobile-nav z-50" x-show="navOpen" x-transition.opacity.duration.150ms style="display: none" aria-label="Navigazione">
                    <a href="<?= e(url('/agenda')) ?>"><i class="fas fa-calendar-alt"></i>Agenda</a>
                    <a href="<?= e(url('/orario')) ?>"><i class="fas fa-clock"></i>Orario</a>
                    <a href="<?= e(url('/voti')) ?>"><i class="fas fa-star"></i>Valutazioni</a>
                    <a href="<?= e(url('/lezioni')) ?>"><i class="fas fa-book"></i>Lezioni</a>
                    <a href="<?= e(url('/materiali')) ?>"><i class="fas fa-file"></i>Materiali</a>
                    <a href="<?= e(url('/bacheca')) ?>"><i class="fas fa-comments"></i>Bacheca</a>
                </nav>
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
