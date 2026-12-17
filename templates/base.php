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
$cm_theme = $cm_theme ?? 'auto';
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <script nonce="<?= e($nonce) ?>">(function(){var t=<?= json_encode($cm_theme) ?>;var d=t==='dark'||(t==='auto'&&window.matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.classList.toggle('dark',d);})();</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= e(asset('favicon.png')) ?>">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="<?= e(asset('vendor/tailwind.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/css/icons.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('styles.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('snow.css')) ?>">
    <style>
        * { font-family: 'Inter', system-ui, sans-serif; }
        :root { color-scheme: light dark; }
        .bg-grid { background-image: linear-gradient(to right, #f5d0d1 1px, transparent 1px), linear-gradient(to bottom, #f5d0d1 1px, transparent 1px); background-size: 24px 24px; }
        @media (prefers-color-scheme: dark) {
            .bg-grid { background-image: linear-gradient(to right, #3d1215 1px, transparent 1px), linear-gradient(to bottom, #3d1215 1px, transparent 1px); }
        }
        .dark .bg-grid { background-image: linear-gradient(to right, #3d1215 1px, transparent 1px), linear-gradient(to bottom, #3d1215 1px, transparent 1px); }
        /* Header fluttuante: staccato a riposo (mt-4), scivola 1:1 col scroll
           fino a toccare il bordo e scivola a piena larghezza.
           Nessuna transition su top: la sticky lo muove nativamente, senza scatti. */
        .cm-header { top: 0; }
        /* A riposo niente sfondo pieno: il bagliore della pagina (dashboard)
           deve salire continuo dietro la card fino all'angolo (0,0), senza
           stacco orizzontale a y=72px. La card resta opaca da sola.
           Allo scroll (.is-scrolled) torna lo scrim pieno di PR #58 (niente
           contenuti visibili nella striscia 16px sopra/attorno alla card),
           ma con coda trasparente negli ultimi 1.5rem: nessuno spigolo netto
           sul bordo inferiore verso i contenuti sottostanti. */
        .cm-header.is-scrolled { background: linear-gradient(to bottom, #fdf2f2 0, #fdf2f2 calc(100% - 1.5rem), transparent 100%); }
        .dark .cm-header.is-scrolled { background: linear-gradient(to bottom, #260a0c 0, #260a0c calc(100% - 1.5rem), transparent 100%); }
        /* Stesso asse delle pagine (issue #37): a riposo contenitore largo come i
           contenuti (max-w-6xl = 72rem, stessi padding). Allo scroll (.is-scrolled)
           la card navbar e la riga interna (logo, nav, utente) si allargano insieme
           a tutto schermo meno il padding del wrap (px-4/6/8), mantenendo lo stesso
           asse centrale e animandosi in modo fluido sia in espansione sia al ritorno
           a riposo (max-width: 100% è animabile, a differenza di max-width: none). */
        .cm-header-wrap {
            width: 100%;
            max-width: 72rem;
            padding-top: 1rem;
            transition: max-width 0.45s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .cm-header-card { padding-inline: 1.25rem; }
        .cm-header.is-scrolled .cm-header-wrap { max-width: 100%; }
        .cm-header-row { width: 100%; }
        /* Respiro tra le voci: cresce con lo spazio disponibile (lg, xl) e si
           distanzia ulteriormente allo scroll per riempire in modo equilibrato
           la larghezza extra. min-width:0 evita sforamenti flex. */
        .cm-nav {
            gap: 0.75rem;
            margin-inline: 0.5rem;
            flex: 1 1 auto;
            justify-content: center;
            min-width: 0;
            transition: gap 0.45s cubic-bezier(0.4, 0, 0.2, 1), margin-inline 0.45s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .cm-nav i { margin-right: 0; }
        @media (min-width: 640px) {
            .cm-nav { gap: 1rem; margin-inline: 1rem; }
            .cm-nav i { margin-right: .4rem; }
        }
        @media (min-width: 1024px) {
            .cm-nav { gap: 1.25rem; margin-inline: 1.25rem; }
            .cm-nav a { white-space: nowrap; }
        }
        @media (min-width: 1120px) {
            .cm-header.is-scrolled .cm-nav { gap: 1.85rem; }
        }
        @media (min-width: 1280px) {
            .cm-nav { gap: 1.75rem; margin-inline: 2rem; }
            .cm-header.is-scrolled .cm-nav { gap: clamp(2.25rem, 3.4vw, 4.25rem); margin-inline: 2.5rem; }
        }
        /* Etichette nav: solo sopra la soglia 1024px. Classe custom perché
           `sm:inline` non esiste nel CSS Tailwind precompilato. */
        .cm-nav-label { display: none; }
        @media (min-width: 1024px) {
            .cm-nav-label { display: inline; }
        }
        /* Logo: un filo più grande e con la scritta allineata al testo della nav
           (l'arco sopra "MORTA" occupa la metà alta dell'immagine). */
        .cm-logo { height: 2.25rem; width: auto; transform: translateY(-6px); }
        /* Sotto 640px: logo/nav compatti, altrimenti la riga sfora a 375px
           (logo+7 icone+utente = 452px misurati in produzione). */
        @media (max-width: 639px) {
            .cm-logo { height: 1.5rem; }
            .cm-nav { gap: 0.5rem; margin-inline: 0.25rem; }
            .cm-header-card { padding-inline: 0.75rem; }
        }
    </style>
    <?php if (!empty($usesGradeStats)): ?>
        <script src="<?= e(asset('grade-stats.js')) ?>"></script>
    <?php endif; ?>
    <?= $head ?>
</head>
<body class="bg-blush-50 dark:bg-blush-950 text-slate-900 dark:text-slate-100 min-h-screen transition-colors duration-200">
    <script nonce="<?= e($nonce) ?>">
        const CM_BASE = <?= json_encode(cm_base_path()) ?>;
        const CM_CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;
        const cmFetch = window.fetch.bind(window);
        window.fetch = async (...args) => {
            const response = await cmFetch(...args);
            const requestUrl = new URL(typeof args[0] === 'string' ? args[0] : args[0].url, window.location.href);
            const isApiRequest = requestUrl.origin === window.location.origin
                && requestUrl.pathname.startsWith(CM_BASE + '/api/');
            const isLoginRequest = requestUrl.pathname === CM_BASE + '/api/auth/login';
            if (response.status === 401 && isApiRequest && !isLoginRequest) {
                window.location.replace(CM_BASE + '/login');
            }
            return response;
        };
        async function cmLogout() {
            try {
                const response = await fetch(CM_BASE + '/api/auth/logout', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ csrf: CM_CSRF_TOKEN })
                });
                if (response.ok || response.status === 401) {
                    window.location.assign(CM_BASE + '/login');
                    return;
                }
            } catch {
                // Il logout resta disponibile per un nuovo tentativo.
            }
            window.alert('Uscita non riuscita. Ricarica la pagina e riprova.');
        }
    </script>
    <?php if ($showHeader): ?>
    <!-- Global Navbar -->
    <header class="cm-header sticky z-40">
        <div class="cm-header-wrap mx-auto px-4 sm:px-6 lg:px-8">
            <div class="cm-header-card h-14 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 shadow-lg shadow-black/5">
              <div class="cm-header-row flex items-center justify-between h-full w-full">
                <div class="flex items-center shrink-0">
                    <a href="<?= e(url('/dashboard')) ?>" class="inline-flex items-center">
                        <img src="<?= e(asset('logo.png')) ?>" alt="ClasseMorta" class="cm-logo dark:hidden" />
                        <img src="<?= e(asset('logo-light.png')) ?>" alt="" aria-hidden="true" class="cm-logo hidden dark:block" />
                    </a>
                </div>
                <nav class="cm-nav flex items-center">
                    <a href="<?= e(url('/agenda')) ?>" class="text-slate-900 dark:text-white hover:underline flex items-center" aria-label="Agenda"><i class="fas fa-calendar-alt"></i><span class="cm-nav-label">Agenda</span></a>
                    <a href="<?= e(url('/orario')) ?>" class="text-slate-900 dark:text-white hover:underline flex items-center" aria-label="Orario"><i class="fas fa-clock"></i><span class="cm-nav-label">Orario</span></a>
                    <a href="<?= e(url('/voti')) ?>" class="text-slate-900 dark:text-white hover:underline flex items-center" aria-label="Valutazioni"><i class="fas fa-star"></i><span class="cm-nav-label">Valutazioni</span></a>
                    <a href="<?= e(url('/lezioni')) ?>" class="text-slate-900 dark:text-white hover:underline flex items-center" aria-label="Lezioni"><i class="fas fa-book"></i><span class="cm-nav-label">Lezioni</span></a>
                    <a href="<?= e(url('/materiali')) ?>" class="text-slate-900 dark:text-white hover:underline flex items-center" aria-label="Materiali"><i class="fas fa-file"></i><span class="cm-nav-label">Materiali</span></a>
                    <a href="<?= e(url('/bacheca')) ?>" class="text-slate-900 dark:text-white hover:underline flex items-center" aria-label="Bacheca"><i class="fas fa-comments"></i><span class="cm-nav-label">Bacheca</span></a>
                </nav>
                <div class="cm-header-actions flex items-center gap-4">
                    <div class="relative" x-data="userMenu()" data-username="<?= e($username) ?>">
                        <button @click="open = !open" class="flex items-center gap-2 p-2 rounded-xl hover:bg-neutral-100 dark:hover:bg-neutral-800 transition-colors">
                            <div class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center">
                                <span class="text-xs font-medium text-primary-700 dark:text-primary-300" x-text="username.charAt(0).toUpperCase()"></span>
                            </div>
                            <span class="text-xs font-medium text-slate-700 dark:text-slate-300 whitespace-nowrap hidden sm:block" x-text="username"></span>
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" @click.outside="open = false" x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="absolute right-0 mt-2 w-48 bg-white dark:bg-neutral-900 rounded-xl shadow-lg border border-neutral-200 dark:border-neutral-800 py-2 z-50">
                            <div class="px-4 py-2 border-b border-neutral-200 dark:border-neutral-800">
                                <p class="text-xs font-medium text-slate-600 dark:text-slate-300">Connesso come</p>
                                <p class="text-xs font-semibold text-slate-900 dark:text-white truncate" x-text="username"></p>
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
                            <a href="<?= e(url('/impostazioni')) ?>" class="block px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-neutral-100 dark:hover:bg-neutral-800">Impostazioni</a>
                            <a href="#" class="block px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-neutral-100 dark:hover:bg-neutral-800" @click.prevent="loadProfile()">Profilo</a>
                            <a href="#" class="block px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-neutral-100 dark:hover:bg-neutral-800" @click.prevent="logout()">Esci</a>
                        </div>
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
                    await cmLogout();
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
    <script>
        // Natalizio: neve sulla navbar dal primo Avvento all'Epifania (7 gennaio)
        (function() {
            const now = new Date();
            // Primo Avvento = prima domenica di Avvento (4 settimane prima di Natale)
            // Natale 2026: 25 dicembre, prima domenica Avvento: 29 novembre 2026
            const adventSunday = new Date(now.getFullYear(), 10 /* nov */, 29); // primo novembre 29 (domenica)
            // Ajust to first Sunday of Advent
            const dayOfWeek = adventSunday.getDay(); // 0=dom, 1-lun, ...
            const firstAdvent = new Date(adventSunday);
            // Se non è domenica, vai indietro al giorno precedente domenica
            if (dayOfWeek !== 0) {
                firstAdvent.setDate(adventSunday.getDate() - dayOfWeek);
            }
            const epiphany = new Date(now.getFullYear(), 0 /* gen */, 7); // 7 gennaio
            const showSnow = now >= firstAdvent && now <= epiphany;
            if (!showSnow) return;

            const navbar = document.querySelector('.cm-header');
            if (!navbar) return;

            const snowContainer = document.createElement('div');
            snowContainer.className = 'cm-snow absolute inset-0 pointer-events-none z-50';
            // Niente style.position/zIndex inline: sostituirebbe lo sticky della
            // navbar (classe .sticky) e la romperebbe durante il periodo neve.
            navbar.appendChild(snowContainer);

            // Snowflakes count based on screen width
            const flakeCount = Math.min(30, Math.floor(window.innerWidth / 50));
            const colors = ['#ffffff', '#e0e0e0', '#d0d0d0'];

            for (let i = 0; i < flakeCount; i++) {
                const snowflake = document.createElement('div');
                snowflake.className = 'cm-snowflake';
                snowflake.style.left = Math.random() * 100 + '%';
                snowflake.style.width = (Math.random() * 4 + 2) + 'px';
                snowflake.style.height = snowflake.style.width;
                snowflake.style.opacity = Math.random() * 0.6 + 0.3;
                snowflake.style.animationDuration = (Math.random() * 5 + 5) + 's';
                snowflake.style.animationDelay = (Math.random() * 2) + 's';
                snowflake.style.background = colors[Math.floor(Math.random() * colors.length)];
                snowflake.style.setProperty('--left', Math.random() * 100 + '%');
                snowflake.style.setProperty('--top', '-10px');
                snowContainer.appendChild(snowflake);
            }

            // Resize handler
            window.addEventListener('resize', () => {
                snowContainer.innerHTML = '';
                const newCount = Math.min(30, Math.floor(window.innerWidth / 50));
                for (let i = 0; i < newCount; i++) {
                    const snowflake = document.createElement('div');
                    snowflake.className = 'cm-snowflake';
                    snowflake.style.left = Math.random() * 100 + '%';
                    snowflake.style.width = (Math.random() * 4 + 2) + 'px';
                    snowflake.style.height = snowflake.style.width;
                    snowflake.style.opacity = Math.random() * 0.6 + 0.3;
                    snowflake.style.animationDuration = (Math.random() * 5 + 5) + 's';
                    snowflake.style.animationDelay = (Math.random() * 2) + 's';
                    snowflake.style.background = colors[Math.floor(Math.random() * colors.length)];
                    snowflake.style.setProperty('--left', Math.random() * 100 + '%');
                    snowflake.style.setProperty('--top', '-10px');
                    snowContainer.appendChild(snowflake);
                }
            });
        })();
    </script>
    <?= $scripts ?>
</body>
</html>
