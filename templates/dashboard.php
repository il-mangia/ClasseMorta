<?php
$title = 'Dashboard - ClasseMorta';
$showHeader = true;
ob_start();
?>

<div class="min-h-screen w-full bg-blush-50 dark:bg-blush-950 relative" x-data="dashboard()">
    <!-- Decorazioni di sfondo: restano dietro ai contenuti. Niente overflow-hidden
         sul wrapper: il bagliore deve salire dietro la navbar (top -4.5rem =
         altezza header in base.php: 1rem padding wrap + card h-14) invece di
         essere tagliato a y=72px. -->
    <div class="cm-bg-glow" aria-hidden="true"></div>
    <div class="absolute inset-0 bg-[url(\"data:image/svg+xml,%3Csvg width='24' height='24' viewBox='0 0 24 24' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M24 0v24H0V0zM12 0v24M0 12h24' stroke='%23dc2626' stroke-width='1' fill='none'/%3E%3C/svg%3E\")] bg-[length:24px_24px] opacity-[0.06] dark:opacity-10 pointer-events-none z-0" style="top: -4.5rem"></div>

    <div class="relative z-10 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <style>
            .cm-strip { scrollbar-width: thin; scrollbar-color: #f87171 transparent; }
            .cm-strip::-webkit-scrollbar { height: 6px; }
            .cm-strip::-webkit-scrollbar-thumb { background: #f87171; border-radius: 9999px; }
            .cm-strip::-webkit-scrollbar-track { background: transparent; }
            .grade-badge { display: inline-flex; align-items: center; justify-content: center; min-width: 2.75rem; padding: .25rem .6rem; border-radius: 9999px; font-size: .95rem; line-height: 1.2rem; font-weight: 700; color: #fff; white-space: nowrap; }
            .grade-badge-red { background-image: linear-gradient(to right, #ef4444, #dc2626); }
            .grade-badge-orange { background-image: linear-gradient(to right, #f97316, #ea580c); }
            .grade-badge-green { background-image: linear-gradient(to right, #22c55e, #16a34a); }
            .grade-badge-blue { background-image: linear-gradient(to right, #3b82f6, #2563eb); }
            .dark .grade-badge-red { background-image: linear-gradient(to right, #dc2626, #b91c1c); }
            .dark .grade-badge-orange { background-image: linear-gradient(to right, #ea580c, #c2410c); }
            .dark .grade-badge-green { background-image: linear-gradient(to right, #16a34a, #15803d); }
            .dark .grade-badge-blue { background-image: linear-gradient(to right, #2563eb, #1e40af); }
            /* Bagliori d'angolo: radial-gradient con caduta morbida dell'alpha
               (stop intermedi, coda a pendenza ~zero): la vecchia fine netta
               al 70% lasciava un contorno ellittico a tangente verticale.
               Il box parte a top -4.5rem (altezza header): il centro 0% 0% è
               l'angolo reale della pagina (0,0), dietro la navbar trasparente
               a riposo, così il bagliore è continuo anche nella fascia y=0..72. */
            .cm-bg-glow { position: absolute; top: -4.5rem; right: 0; bottom: 0; left: 0; pointer-events: none; background: radial-gradient(38rem 26rem at 0% 0%, rgba(220,38,38,.30), rgba(220,38,38,.19) 35%, rgba(220,38,38,.09) 62%, rgba(220,38,38,.03) 82%, transparent 100%), radial-gradient(38rem 26rem at 100% 100%, rgba(220,38,38,.20), rgba(220,38,38,.13) 35%, rgba(220,38,38,.06) 62%, rgba(220,38,38,.02) 82%, transparent 100%); }
            .dark .cm-bg-glow { background: radial-gradient(38rem 26rem at 0% 0%, rgba(220,38,38,.38), rgba(220,38,38,.24) 35%, rgba(220,38,38,.11) 62%, rgba(220,38,38,.035) 82%, transparent 100%), radial-gradient(38rem 26rem at 100% 100%, rgba(220,38,38,.28), rgba(220,38,38,.18) 35%, rgba(220,38,38,.08) 62%, rgba(220,38,38,.025) 82%, transparent 100%); }
        </style>
        <!-- Welcome Banner -->
        <div class="mb-6 rounded-2xl overflow-hidden relative hidden">
            <img src="<?= e(asset('banner.png')) ?>" alt="Banner" class="w-full h-48 object-cover" />
            <div class="absolute inset-0 bg-gradient-to-r from-blush-900/20 via-blush-800/20 to-blush-700/20 backdrop-blur-sm">
                <div class="absolute inset-0 flex items-center justify-between p-6 text-white">
                    <div>
                        <h2 class="text-2xl font-bold">Bentornato!</h2>
                        <p class="text-primary-100 mt-1">Ecco il riepilogo della tua giornata scolastica</p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm text-primary-100" id="currentDate"></p>
                        <p class="text-lg font-medium" id="currentTime"></p>
                    </div>
                </div>
            </div>
            <!-- Divider for welcome banner -->
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-red-400 via-red-600 to-red-800"></div>
        </div>

        <!-- Quick Stats: cinque card (orologio incluso) a tutta larghezza, una sola riga su desktop -->
        <div class="cm-stats5 mb-6">

                    <!-- Compiti in scandeza -->
                    <a href="<?= e(url('/dashboard#compiti-in-scadenza')) ?>" class="block bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-5 hover:opacity-80 transition cursor-pointer">
                        <div class="flex items-center justify-between gap-4">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm text-slate-500 dark:text-slate-400">Compiti in scadenza</p>
                                <p class="text-2xl font-bold text-slate-900 dark:text-white mt-1" x-text="stats.pending_homework"></p>
                            </div>
                            <div class="w-12 h-12 rounded-xl bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center shrink-0">
                                <svg class="w-6 h-6 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                </svg>
                            </div>
                        </div>
                    </a>

                    <!-- Eventi in agenda -->
                    <a href="<?= e(url('/agenda')) ?>" class="block bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-5 hover:opacity-80 transition cursor-pointer">
                        <div class="flex items-center justify-between gap-4">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm text-slate-500 dark:text-slate-400">Eventi in agenda</p>
                                <p class="text-2xl font-bold text-slate-900 dark:text-white mt-1" x-text="stats.agenda_count"></p>
                            </div>
                            <div class="w-12 h-12 rounded-xl bg-green-100 dark:bg-green-900/30 flex items-center justify-center shrink-0">
                                <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                        </div>
                    </a>

                    <!-- Circolari Nuove -->
                    <a href="<?= e(url('/bacheca')) ?>" class="block bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-5 hover:opacity-80 transition cursor-pointer">
                        <div class="flex items-center justify-between gap-4">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm text-slate-500 dark:text-slate-400">Circolari nuove</p>
                                <p class="text-2xl font-bold text-slate-900 dark:text-white mt-1" x-text="stats.unread_notices"></p>
                            </div>
                            <div class="w-12 h-12 rounded-xl bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center shrink-0">
                                <svg class="w-6 h-6 text-primary-600 dark:text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                            </div>
                        </div>
                    </a>

                    <!-- Media scelta nelle Impostazioni -->
                    <a href="<?= e(url('/voti')) ?>" class="block bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-5 hover:opacity-80 transition cursor-pointer">
                        <div class="flex items-center justify-between gap-4">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm text-slate-500 dark:text-slate-400" x-text="prefs.media === 'subjects' ? 'Media materie' : prefs.media === 'general' ? 'Media generale' : 'Media voti'"></p>
                                <template x-if="prefs.media === 'votes'">
                                    <p class="text-2xl font-bold text-slate-900 dark:text-white mt-1" x-text="stats.media_votes"></p>
                                </template>
                                <template x-if="prefs.media === 'general'">
                                    <p class="text-2xl font-bold text-slate-900 dark:text-white mt-1" x-text="stats.media_general"></p>
                                </template>
                                <template x-if="prefs.media === 'subjects'">
                                    <div class="mt-1 space-y-0.5" style="max-height:5rem;overflow-y:auto">
                                        <template x-for="s in stats.media_subjects" :key="s.subject">
                                            <p class="text-xs text-slate-600 dark:text-slate-300 flex justify-between gap-2"><span class="truncate" x-text="s.subject"></span><span class="font-bold text-slate-900 dark:text-white" x-text="s.average"></span></p>
                                        </template>
                                        <p x-show="stats.media_subjects.length === 0" class="text-xs text-slate-400 dark:text-slate-500">Nessuna media</p>
                                    </div>
                                </template>
                            </div>
                            <div class="w-12 h-12 rounded-xl bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center shrink-0">
                                <i class="fas fa-star text-xl text-primary-600 dark:text-primary-400"></i>
                            </div>
                        </div>
                    </a>

                    <!-- Orologio analogico/digitale (scelta nelle Impostazioni) -->
                    <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-4 flex flex-col items-center justify-center">
                        <div x-show="prefs.clock === 'digital'" class="text-center">
                            <p class="text-3xl font-bold text-slate-900 dark:text-white" style="font-size:clamp(1.125rem,6vw,1.875rem);white-space:nowrap" x-text="digitalTime"></p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 capitalize" x-text="digitalDate"></p>
                        </div>
                        <div x-show="prefs.clock !== 'digital'" class="relative rounded-full border-4 border-neutral-200 dark:border-neutral-700 shadow-inner" style="width:min(8rem,100%);aspect-ratio:1/1">
                            <!-- Numeri dell'orologio (1-12) posizionati su cerchio -->
                            
                            <template x-for="hour in [12,1,2,3,4,5,6,7,8,9,10,11]" :key="hour">
                                <span
                                    class="absolute text-xs font-semibold text-slate-700 dark:text-slate-300 select-none"
                                    :style="hourStyle(hour)"
                                    x-text="hour"
                                ></span>
                            </template>
                            
                            <!-- Lancette dell'orologio -->
                            <span x-ref="hourHand" class="absolute bottom-1/2 left-1/2 w-1 h-7 bg-slate-800 dark:bg-white rounded-full origin-bottom" style="transform: translate(-50%, 0) rotate(0deg)"></span>
                            <span x-ref="minuteHand" class="absolute bottom-1/2 left-1/2 w-0.5 h-10 bg-slate-600 dark:bg-slate-300 rounded-full origin-bottom" style="transform: translate(-50%, 0) rotate(0deg)"></span>
                            <span x-ref="secondHand" class="absolute bottom-1/2 left-1/2 w-0.5 h-12 bg-red-600 rounded-full origin-bottom" style="transform: translate(-50%, 0) rotate(0deg)"></span>
                            <span class="absolute top-1/2 left-1/2 w-2.5 h-2.5 bg-red-600 dark:bg-red-500 rounded-full -translate-x-1/2 -translate-y-1/2 z-10"></span>
                        </div>
                    </div>
        </div>

        <!-- Grid Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column: ClasseViva Data -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Ultimi Voti: striscia a scorrimento -->
                <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 overflow-hidden">
                    <div class="px-6 py-4 border-b border-neutral-200 dark:border-neutral-800 flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900 dark:text-white">Ultimi Voti</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Gli ultimi 5, dal più recente</p>
                        </div>
                        <a href="<?= e(url('/voti')) ?>" class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 text-sm font-medium hover:bg-neutral-50 dark:hover:bg-neutral-800">Vedi tutti <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 7l5 5-5 5" /></svg></a>
                    </div>
                    <div x-show="loading" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                        <svg class="animate-spin h-6 w-6 mx-auto text-primary-600" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                    </div>
                    <div x-show="!loading && grades.length === 0" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                        Nessun voto recente
                    </div>
                    <div x-show="!loading && grades.length > 0" class="cm-strip flex w-full gap-4 overflow-x-auto snap-x snap-mandatory scroll-smooth px-6 py-6">
                        <template x-for="grade in grades" :key="grade.id">
                            <article
                                class="snap-start shrink-0 w-[180px] rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800/60 p-5 flex flex-col justify-between gap-4 cursor-pointer transition hover:opacity-80"
                                :title="'Vedi i voti di ' + (grade.subject || '')"
                                @click="openGrade(grade)"
                                role="button"
                                tabindex="0"
                                @keydown.enter.prevent="openGrade(grade)"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <span :class="gradeBadgeClass(grade.value)" x-text="grade.value"></span>
                                    <span class="text-[11px] text-slate-400 dark:text-slate-500" x-text="formatShortDate(grade.date)"></span>
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate text-[13px] font-semibold text-slate-900 dark:text-white" x-text="shortText(grade.subject || 'Materia', 24)"></p>
                                    <p class="mt-1 truncate text-[11px] text-slate-500 dark:text-slate-400" x-text="shortText(grade.description || grade.type || '—', 38)"></p>
                                </div>
                            </article>
                        </template>
                    </div>
                </div>

                <!-- Compiti in scadenza: settimana corrente, a scorrimento -->
                <div id="compiti-in-scadenza" class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 overflow-hidden">
                    <div class="px-6 py-4 border-b border-neutral-200 dark:border-neutral-800 flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900 dark:text-white">Compiti in Scadenza</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400" x-text="currentWeekLabel()"></p>
                        </div>
                    </div>
                    <div x-show="loading" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                        <svg class="animate-spin h-6 w-6 mx-auto text-primary-600" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                    </div>
                    <div x-show="!loading && homework.length === 0" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                        Nessun compito in scadenza
                    </div>
                    <div x-show="!loading && homework.length > 0" class="cm-strip flex w-full gap-4 overflow-x-auto snap-x snap-mandatory scroll-smooth px-6 py-6">
                        <template x-for="task in homework" :key="task.id">
                            <article
                                class="snap-start shrink-0 w-[200px] rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800/60 p-5 flex flex-col justify-between gap-4 cursor-pointer transition hover:opacity-80"
                                :title="'Apri il compito in Agenda'"
                                @click="openTask(task)"
                                role="button"
                                tabindex="0"
                                @keydown.enter.prevent="openTask(task)"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full" :class="dueBadgeClass(task.due_date)" x-text="dueLabel(task.due_date)"></span>
                                    <span class="text-[11px] text-slate-400 dark:text-slate-500 truncate" x-text="shortText(task.subject || '', 14)"></span>
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate text-[13px] font-semibold text-slate-900 dark:text-white" x-text="shortText(task.title || 'Compito', 36)"></p>
                                    <p class="mt-1 text-[11px] text-slate-600 dark:text-slate-400" x-text="formatShortDate(task.due_date)"></p>
                                </div>
                            </article>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Right Column: To-Do List (Extra Feature) -->
            <div class="lg:col-span-1">
                <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 h-full flex flex-col overflow-hidden" x-data="todoApp(<?php echo db_sql_enabled() ? 'false' : 'true'; ?>)">
                    <!-- Header -->
                    <div class="px-6 py-4 border-b border-neutral-200 dark:border-neutral-800 flex items-center gap-4">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center">
                                <svg class="w-5 h-5 text-primary-600 dark:text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-slate-900 dark:text-white">To-Do List</h3>
                        </div>
                        <button type="button" x-show="!disabled" @click="showAddForm = !showAddForm" class="px-3 py-2 rounded-lg bg-primary-600 text-white text-sm font-medium hover:bg-primary-700 transition-colors">+ Aggiungi</button>
                    </div>

                    <!-- Add Todo Form -->
                    <div class="px-6 py-5 border-b border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-800/40" x-show="showAddForm" x-transition>
                            <form @submit.prevent="addTodo" class="space-y-3">
                                <input
                                    type="text"
                                    x-model="newTodo.title"
                                    placeholder="Cosa devi fare?"
                                    class="w-full px-4 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500"
                                    required
                                    @keydown.escape="showAddForm = false; newTodo = { title: '', priority: 0 }"
                                >
                                <div class="flex items-center gap-3">
                                    <select x-model="newTodo.priority" class="flex-1 px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500 text-sm">
                                        <option value="0">Priorità bassa</option>
                                        <option value="1">Priorità media</option>
                                        <option value="2">Priorità alta</option>
                                    </select>
                                    <input
                                        type="date"
                                        x-model="newTodo.due_date"
                                        class="px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500 text-sm"
                                        >
                                </div>
                                <div class="flex gap-2">
                                    <button
                                        type="submit"
                                        class="flex-1 py-2 px-4 rounded-lg bg-primary-600 text-white text-sm font-medium hover:bg-primary-700 transition-colors"
                                    >
                                        Aggiungi
                                    </button>
                                    <button
                                        type="button"
                                        @click="showAddForm = false; newTodo = { title: '', priority: 0 }"
                                        class="flex-1 py-2 px-4 rounded-lg bg-neutral-100 dark:bg-neutral-800 text-slate-700 dark:text-slate-300 text-sm font-medium hover:bg-neutral-200 dark:hover:bg-neutral-700 transition-colors"
                                    >
                                        Annulla
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Todo List -->
                        <div class="flex-1 overflow-y-auto p-5 space-y-3 min-h-[220px] max-h-[420px]" x-show="!loading">
                            <template x-for="todo in filteredTodos" :key="todo.id">
                                <div
                                    class="flex items-start gap-3 p-4 rounded-xl bg-neutral-50 dark:bg-neutral-800/50 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition-colors"
                                    :class="{ 'opacity-60 line-through': todo.completed }"
                                >
                                    <input
                                        type="checkbox"
                                        :checked="todo.completed"
                                        @change="toggleTodo(todo.id, !todo.completed)"
                                        class="mt-1 w-5 h-5 rounded border-neutral-300 text-primary-600 focus:ring-primary-500 cursor-pointer"
                                    >
                                    <div class="flex-1 min-w-0">
                                        <p class="font-medium text-slate-900 dark:text-white" x-text="todo.title"></p>
                                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5" x-show="todo.description" x-text="todo.description"></p>
                                        <div class="flex items-center gap-2 mt-1.5">
                                            <span
                                                class="px-2 py-0.5 rounded text-xs font-medium"
                                                :class="todo.priority === 2 ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300' : (todo.priority === 1 ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300' : 'bg-neutral-100 text-slate-700 dark:bg-neutral-800 dark:text-slate-300')"
                                                x-text="['Bassa', 'Media', 'Alta'][todo.priority]"
                                            ></span>
                                            <span class="text-xs text-slate-400 dark:text-slate-500" x-show="todo.due_date" x-text="formatDate(todo.due_date)"></span>
                                            <span class="text-xs text-slate-400 dark:text-slate-500" x-show="todo.source !== 'manual'" x-text="'Da ' + todo.source"></span>
                                        </div>
                                    </div>
                                    <button
                                        @click="deleteTodo(todo.id)"
                                        class="p-1.5 rounded-lg text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors"
                                        aria-label="Elimina"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </template>

                            <div x-show="filteredTodos.length === 0 && !disabled" class="text-center py-8 text-slate-500 dark:text-slate-400">
                                <svg class="w-12 h-12 mx-auto mb-3 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                </svg>
                                <p>Nessuna attività</p>
                                <p class="text-sm">Clicca "Aggiungi attività" per iniziare</p>
                            </div>

                            <div x-show="disabled" class="text-center py-8 text-slate-500 dark:text-slate-400">
                                <p>To-Do List disabilitata</p>
                                <p class="text-sm">Configura le credenziali SQL in <code>config.php</code> per attivarla.</p>
                            </div>

                            <div x-show="loading" class="flex-1 flex items-center justify-center">
                                <svg class="animate-spin h-6 w-6 text-primary-600" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                            </div>

                        </div>

                        <!-- Filter Tabs -->
                        <div class="px-6 py-4 border-t border-neutral-200 dark:border-neutral-800">
                            <div class="flex gap-1" role="tablist">
                                <button
                                    @click="filter = 'all'"
                                    :class="filter === 'all' ? 'bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-300' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-300'"
                                    class="flex-1 py-2 px-3 rounded-lg text-sm font-medium transition-colors"
                                    role="tab"
                                >
                                    Tutte
                                </button>
                                <button
                                    @click="filter = 'pending'"
                                    :class="filter === 'pending' ? 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-300'"
                                    class="flex-1 py-2 px-3 rounded-lg text-sm font-medium transition-colors"
                                    role="tab"
                                >
                                    Da fare
                                </button>
                                <button
                                    @click="filter = 'completed'"
                                    :class="filter === 'completed' ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-300'"
                                    class="flex-1 py-2 px-3 rounded-lg text-sm font-medium transition-colors"
                                    role="tab"
                                >
                                    Fatte
                                </button>
                            </div>
                        </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script nonce="<?= $nonce ?>">
function dashboard() {
    // Voti in lettere → valore numerico di riferimento, usato per i colori
    // (scala esistente: rosso < 5, ambra 5–5.5, verde >= 6).
    const GRADE_CODE_VALUES = {
        'o':  10,   // Ottimo (9–10)
        'ds': 9,    // Distinto (8–9)
        'b':  8,    // Buono (7–8)
        'dc': 7,    // Discreto (6.5–7)
        's':  6,    // Sufficiente (6)
        'i':  5,    // Insufficiente (4–5)
        'np': 4     // Non preparato (2–4, insufficienza grave)
    };

    // Codici "non a voto" → fascia BLU (nessun equivalente numerico):
    // valutazione qualitativa, non un punteggio da media.
    const GRADE_BLUE_CODES = new Set(['-', '+', 'g', 'nc', 'es', 'cp']);

    // Voto effettivo: numero se numerico, altrimenti l'equivalente del codice
    // letterale (case-insensitive); NaN se sconosciuto (colore neutro).
    // Gestisce anche il carattere ½ (6½ → 6.5) e la virgola come separatore decimale.
    const gradeNumber = value => {
        if (value === null || value === undefined) return NaN;
        const str = String(value).trim();

        // Gestisci carattere ½ (½ = 0.5)
        let processed = str.replace(/½/g, '.5');

        // Normalizza la virgola come separatore decimale
        if (processed.includes(',') && !processed.includes('.')) {
            processed = processed.replace(',', '.');
        }

        const num = parseFloat(processed);
        if (!isNaN(num)) return num;

        const code = str.toLowerCase();
        return Object.prototype.hasOwnProperty.call(GRADE_CODE_VALUES, code)
            ? GRADE_CODE_VALUES[code]
            : NaN;
    };

    const gradeBand = value => {
        const code = String(value || '').trim().toLowerCase();
        if (GRADE_BLUE_CODES.has(code)) return 'blue';
        const num = gradeNumber(value);
        if (isNaN(num)) return null;
        if (num >= 6) return 'green';
        if (num >= 5) return 'orange';
        return 'red';
    };

    return {
        username: '',
        stats: { grades_count: 0, pending_homework: 0, agenda_count: 0, unread_notices: 0, media_votes: '-', media_general: '-', media_subjects: [] },
        prefs: { clock: 'analog', media: 'general' },
        digitalTime: '',
        digitalDate: '',
        grades: [],
        homework: [],
        loading: true,
        hourHandAngle: 0,
        minuteHandAngle: 0,
        secondHandAngle: 0,

        async init() {
            // Avvia orologio
            this.updateDateTime();
            setInterval(() => this.updateDateTime(), 1000);

            // Carica statistiche e riepiloghi
            this.loading = true;
            await Promise.all([this.loadStats(), this.loadRecent(), this.loadPreferences()]);
            this.loading = false;
        },

        updateDateTime() {
            const now = new Date();
            const dateEl = document.getElementById('currentDate');
            if (dateEl) {
                dateEl.textContent = now.toLocaleDateString('it-IT', {
                    weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
                });
            }
            const timeEl = document.getElementById('currentTime');
            if (timeEl) {
                timeEl.textContent = now.toLocaleTimeString('it-IT', {
                    hour: '2-digit', minute: '2-digit'
                });
            }
            this.digitalTime = now.toLocaleTimeString('it-IT', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            this.digitalDate = now.toLocaleDateString('it-IT', { weekday: 'long', day: 'numeric', month: 'long' });

            // Aggiorna lancette orologio analogico
            let hh = now.getHours() % 12;
            let mm = now.getMinutes();
            let ss = now.getSeconds();

            // Calcolo angoli (0deg punta verso le 12 in alto)
            let hourDeg = (hh * 30) + (mm * 0.5);
            let minDeg = (mm * 6) + (ss * 0.1);
            let secDeg = ss * 6;

            this.hourHandAngle = hourDeg;
            this.minuteHandAngle = minDeg;
            this.secondHandAngle = secDeg;

            // Applica le rotazioni agli elementi ref
            if (this.$refs.hourHand) {
                this.$refs.hourHand.style.transform = `translate(-50%, 0) rotate(${hourDeg}deg)`;
            }
            if (this.$refs.minuteHand) {
                this.$refs.minuteHand.style.transform = `translate(-50%, 0) rotate(${minDeg}deg)`;
            }
            if (this.$refs.secondHand) {
                this.$refs.secondHand.style.transform = `translate(-50%, 0) rotate(${secDeg}deg)`;
            }
        },

        hourStyle(hour) {
            // Posiziona i numeri dal centro dell'orologio (12 in alto, 3 a destra, ecc.)
            const angle = (hour - 12) * (Math.PI / 6);
            const radius = 45; // Raggio ideale per w-32 (128px di diametro)
            const x = radius * Math.sin(angle);
            const y = -radius * Math.cos(angle);
            return {
                top: '50%',
                left: '50%',
                transform: `translate(calc(-50% + ${x}px), calc(-50% + ${y}px))`,
            };
        },

        async loadStats() {
            try {
                const [grades, homework, agenda, notices] = await Promise.all([
                    fetch(CM_BASE + '/api/classeviva/grades', { credentials: 'include' }).then(r => r.ok ? r.json() : []).catch(() => []),
                    fetch(CM_BASE + '/api/classeviva/homework', { credentials: 'include' }).then(r => r.ok ? r.json() : []).catch(() => []),
                    fetch(CM_BASE + '/api/classeviva/agenda', { credentials: 'include' }).then(r => r.ok ? r.json() : []).catch(() => []),
                    fetch(CM_BASE + '/api/classeviva/noticeboard', { credentials: 'include' }).then(r => r.ok ? r.json() : []).catch(() => []),
                ]);

                this.stats.grades_count = Array.isArray(grades) ? grades.length : 0;
                // Per i compiti in scadenza: conteggio della settimana corrente
                const weekStart = this.currentWeekStartString();
                const weekEnd = this.currentWeekEndString();
                const today = this.todayString();
                this.stats.pending_homework = Array.isArray(homework)
                    ? homework.filter(h => !h.completed && h.due_date && this.isDateInWeek(String(h.due_date).slice(0, 10), weekStart, weekEnd) && String(h.due_date).slice(0, 10) >= today).length
                    : 0;
                this.stats.agenda_count = Array.isArray(agenda)
                    ? agenda.filter(a => String(a.date || a.evtDatetimeBegin || '').slice(0, 10) >= this.todayString()).length
                    : 0;
                this.stats.unread_notices = Array.isArray(notices) ? notices.filter(n => !n.read).length : 0;

                // Medie per la card dashboard (scelta nelle Impostazioni: voti/generale/materie).
                const numeric = (Array.isArray(grades) ? grades : [])
                    .map(g => ({ subject: g.subject || 'Materia', value: gradeNumber(g.value) }))
                    .filter(g => !isNaN(g.value));
                this.stats.media_votes = numeric.length
                    ? (numeric.reduce((sum, g) => sum + g.value, 0) / numeric.length).toFixed(2)
                    : '-';
                const bySubject = {};
                numeric.forEach(g => { (bySubject[g.subject] ??= []).push(g.value); });
                this.stats.media_subjects = Object.entries(bySubject)
                    .map(([subject, values]) => ({
                        subject,
                        average: (values.reduce((a, b) => a + b, 0) / values.length).toFixed(2),
                    }))
                    .sort((a, b) => a.subject.localeCompare(b.subject));
                // Media generale = media delle medie per materia (ogni materia pesa
                // uguale), stesso metodo della card di voti.php e di ClasseViva.
                this.stats.media_general = this.stats.media_subjects.length
                    ? (this.stats.media_subjects.reduce((sum, s) => sum + parseFloat(s.average), 0) / this.stats.media_subjects.length).toFixed(2)
                    : '-';
            } catch (e) {
                console.error('Errore caricamento stats');
            }
        },

        async loadPreferences() {
            try {
                const r = await fetch(CM_BASE + '/api/preferences', { credentials: 'include' });
                if (!r.ok) return;
                const saved = await r.json();
                if (saved.clock) this.prefs.clock = saved.clock;
                if (saved.media) this.prefs.media = saved.media;
            } catch (e) {
                // Preferenze non caricate: restano i default (analogico, media generale).
            }
        },

        async loadRecent() {
            try {
                const [grades, homework] = await Promise.all([
                    fetch(CM_BASE + '/api/classeviva/grades', { credentials: 'include' }).then(r => r.ok ? r.json() : []).catch(() => []),
                    fetch(CM_BASE + '/api/classeviva/homework', { credentials: 'include' }).then(r => r.ok ? r.json() : []).catch(() => []),
                ]);
                this.grades = (Array.isArray(grades) ? grades : []).slice(0, 5);
                // Per i compiti in scadenza: mostra quelli della settimana corrente (Lunedì-Domenica)
                const weekStart = this.currentWeekStartString();
                const weekEnd = this.currentWeekEndString();
                const today = this.todayString();
                this.homework = (Array.isArray(homework) ? homework : [])
                    .filter(h => !h.completed && h.due_date && this.isDateInWeek(String(h.due_date).slice(0, 10), weekStart, weekEnd) && String(h.due_date).slice(0, 10) >= today)
                    .sort((a, b) => String(a.due_date).localeCompare(String(b.due_date)))
                    .slice(0, 20);
            } catch (e) {
                console.error('Errore caricamento riepiloghi');
            }
        },

        openGrade(grade) {
            const params = new URLSearchParams();
            if (grade.id) params.set('grade', String(grade.id));
            if (grade.subject) params.set('subject', grade.subject);
            window.location.href = CM_BASE + '/voti?' + params.toString();
        },

        // Compito in scadenza → Agenda: apre il mese della scadenza e la
        // modale del compito (agenda.php legge ?task=<id>&due=<data>)
        openTask(task) {
            const params = new URLSearchParams();
            if (task.id) params.set('task', String(task.id));
            const due = String(task.due_date || '').slice(0, 10);
            if (due) params.set('due', due);
            window.location.href = CM_BASE + '/agenda?' + params.toString();
        },

        todayString() {
            const now = new Date();
            const pad = n => String(n).padStart(2, '0');
            return now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate());
        },

        // Inizio settimana corrente (Lunedì)
        currentWeekStartString() {
            const now = new Date();
            const dayOfWeek = now.getDay(); // 0 = Dom, 6 = Sab
            // Calcola quanti giorni andare indietro per arrivare al Lunedì
            const daysToPreviousMonday = dayOfWeek === 0 ? 6 : dayOfWeek - 1;
            const monday = new Date(now);
            monday.setDate(now.getDate() - daysToPreviousMonday);
            const pad = n => String(n).padStart(2, '0');
            return monday.getFullYear() + '-' + pad(monday.getMonth() + 1) + '-' + pad(monday.getDate());
        },

        // Fine settimana corrente (Domenica)
        currentWeekEndString() {
            const now = new Date();
            const dayOfWeek = now.getDay(); // 0 = Dom, 6 = Sab
            // Calcola i giorni da aggiungere per arrivare alla Domenica
            const daysToSunday = dayOfWeek === 0 ? 0 : 6 - dayOfWeek;
            const sunday = new Date(now);
            sunday.setDate(now.getDate() + daysToSunday);
            const pad = n => String(n).padStart(2, '0');
            return sunday.getFullYear() + '-' + pad(sunday.getMonth() + 1) + '-' + pad(sunday.getDate());
        },

        // Verifica se una data è all'interno della settimana (Lunedì-Domenica)
        isDateInWeek(dateStr, weekStart, weekEnd) {
            return dateStr >= weekStart && dateStr <= weekEnd;
        },

        // Giorno scolastico di riferimento per i compiti in scadenza.
        // Decisione proprietario (issue #40): soglia mezzanotte Europe/Rome,
        // niente anticipi pomeridiani; sabato/domenica -> lunedi successivo.
        nextSchoolDayString() {
            let baseDate;
            try {
                const romeToday = new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Rome', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
                const [y, m, d] = romeToday.split('-').map(Number);
                baseDate = new Date(y, m - 1, d);
            } catch (e) {
                const now = new Date();
                baseDate = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            }
            const dayOfWeek = baseDate.getDay(); // 0 = Dom, 6 = Sab
            if (dayOfWeek === 0) { // Domenica -> Lunedi (+1)
                baseDate.setDate(baseDate.getDate() + 1);
            } else if (dayOfWeek === 6) { // Sabato -> Lunedi (+2)
                baseDate.setDate(baseDate.getDate() + 2);
            }
            const pad = n => String(n).padStart(2, '0');
            return baseDate.getFullYear() + '-' + pad(baseDate.getMonth() + 1) + '-' + pad(baseDate.getDate());
        },

        // Etichetta esplicita del giorno mostrato nella sezione compiti.
        nextSchoolDayLabel() {
            const d = new Date(this.nextSchoolDayString() + 'T00:00:00');
            if (isNaN(d)) return '';
            const label = d.toLocaleDateString('it-IT', { weekday: 'long', day: 'numeric', month: 'long' });
            return label.charAt(0).toUpperCase() + label.slice(1);
        },

        // Etichetta della settimana corrente per i compiti in scadenza
        currentWeekLabel() {
            const monday = new Date(this.currentWeekStartString() + 'T00:00:00');
            const sunday = new Date(this.currentWeekEndString() + 'T00:00:00');
            if (isNaN(monday.getTime()) || isNaN(sunday.getTime())) return '';
            const startLabel = monday.toLocaleDateString('it-IT', { day: 'numeric', month: 'short' });
            const endLabel = sunday.toLocaleDateString('it-IT', { day: 'numeric', month: 'short' });
            return `${startLabel} - ${endLabel}`;
        },

        shortText(value, max) {
            const text = String(value ?? '').replace(/\s+/g, ' ').trim();
            return text.length > max ? text.slice(0, max - 1).trimEnd() + '…' : text;
        },

        gradeBadgeClass(value) {
            switch (gradeBand(value)) {
                case 'blue':   return 'grade-badge grade-badge-blue';
                case 'green':  return 'grade-badge grade-badge-green';
                case 'orange': return 'grade-badge grade-badge-orange';
                case 'red':    return 'grade-badge grade-badge-red';
                default:       return 'grade-badge bg-neutral-200 text-slate-700 dark:bg-neutral-800 dark:text-slate-300';
            }
        },

        formatShortDate(value) {
            if (!value) return '—';
            const date = new Date(String(value).slice(0, 10) + 'T00:00:00');
            return isNaN(date.getTime()) ? '—' : date.toLocaleDateString('it-IT', { day: '2-digit', month: 'short' });
        },

        daysUntil(value) {
            if (!value) return null;
            const target = new Date(String(value).slice(0, 10) + 'T00:00:00');
            if (isNaN(target.getTime())) return null;
            const now = new Date();
            const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            return Math.round((target - today) / 86400000);
        },

        dueBadgeClass(value) {
            const days = this.daysUntil(value);
            if (days === null) return 'bg-neutral-100 text-slate-600 dark:bg-neutral-800 dark:text-slate-300';
            // Rosso: scade tra < 4 giorni; Ambra: < 10 giorni; Verde: 10+ giorni
            if (days < 4) return 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300';
            if (days < 10) return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300';
            return 'bg-green-600 text-white dark:bg-green-900/30 dark:text-green-300';
        },

        dueLabel(value) {
            const days = this.daysUntil(value);
            if (days === null) return '—';
            if (days === 0) return 'Oggi';
            if (days === 1) return 'Domani';
            return days + ' giorni';
        },

        async loadProfile() {
            // TODO: implementare pagina profilo
            alert('Profilo - Da implementare');
        },

        async logout() {
            await fetch(CM_BASE + '/api/auth/logout', { method: 'POST', credentials: 'include' });
            window.location.href = CM_BASE + '/login';
        }
    }
}

function todoApp(disabled = false) {
    return {
        todos: [],
        filter: 'all',
        loading: true,
        disabled,
        showAddForm: false,
        newTodo: { title: '', priority: 0, due_date: '' },

        get filteredTodos() {
            if (this.filter === 'pending') return this.todos.filter(t => !t.completed);
            if (this.filter === 'completed') return this.todos.filter(t => t.completed);
            return this.todos;
        },

        async init() {
            if (this.disabled) { this.loading = false; return; }
            await this.loadTodos();
        },

        async loadTodos() {
            this.loading = true;
            try {
                const response = await fetch(CM_BASE + '/api/todos', { credentials: 'include' });
                const data = response.ok ? await response.json() : [];
                this.todos = Array.isArray(data) ? data : [];
            } catch (e) {
                console.error('Errore caricamento attività');
                this.todos = [];
            } finally {
                this.loading = false;
            }
        },

        async addTodo() {
            const title = (this.newTodo.title || '').trim();
            if (!title) return;
            const payload = { title: title, priority: Number(this.newTodo.priority) || 0 };
            if (this.newTodo.due_date) payload.due_date = this.newTodo.due_date;
            try {
                const response = await fetch(CM_BASE + '/api/todos', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify(payload)
                });
                if (!response.ok) throw new Error('Impossibile creare l\'attività');
                this.todos.unshift(await response.json());
                this.newTodo = { title: '', priority: 0, due_date: '' };
                this.showAddForm = false;
            } catch (e) {
                console.error('Errore aggiunta attività');
            }
        },

        async toggleTodo(id, completed) {
            try {
                const response = await fetch(CM_BASE + '/api/todos/' + id, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify({ completed: completed })
                });
                if (!response.ok) throw new Error('Impossibile aggiornare l\'attività');
                const updated = await response.json();
                const index = this.todos.findIndex(t => t.id === updated.id);
                if (index !== -1) this.todos.splice(index, 1, updated);
            } catch (e) {
                console.error('Errore operazione fallita');
                await this.loadTodos();
            }
        },

        async deleteTodo(id) {
            try {
                const response = await fetch(CM_BASE + '/api/todos/' + id, { method: 'DELETE', credentials: 'include' });
                if (!response.ok) throw new Error('Impossibile eliminare l\'attività');
                this.todos = this.todos.filter(t => t.id !== id);
            } catch (e) {
                console.error('Errore operazione fallita');
            }
        },

        formatDate(value) {
            if (!value) return '';
            const date = new Date(value);
            return isNaN(date.getTime()) ? '' : date.toLocaleDateString('it-IT');
        }
    }
}
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/base.php';
