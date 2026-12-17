<?php
$title = 'Voti - ClasseMorta';
$showHeader = true;
ob_start();
?>

<div class="min-h-screen bg-blush-50 dark:bg-blush-950" x-data="votiPage()">
    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <!-- Bottone torna indietro -->
        <div class="mb-6 flex items-center gap-2">
            <a href="<?= e(url('/dashboard')) ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-slate-600 dark:text-neutral-300 hover:text-slate-900 dark:hover:text-white text-sm font-medium transition-colors">
                <i class="fas fa-arrow-left" aria-hidden="true"></i> Torna indietro
            </a>
        </div>
        <!-- Page Header -->
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-slate-900 dark:text-white">Voti - Tutte le Materie</h2>
            <p class="text-slate-500 dark:text-slate-400 mt-1">I tuoi voti ordinati per data, con statistiche per periodo scolastico</p>
        </div>
        <!-- Tab Switch -->
        <div class="mb-6">
            <div class="flex flex-col sm:flex-row sm:gap-3 justify-center">
                <button @click="activeView = 'voti'" :class="tabBtnCls('voti')" type="button" class="group flex min-w-0 flex-col items-center gap-2 rounded-xl border px-4 py-3 text-center transition-colors sm:flex-row sm:gap-3 sm:text-left">
                    <span class="inline-grid h-9 w-9 shrink-0 place-items-center rounded-xl transition-all duration-300"
                          :class="activeView === 'voti' ? 'bg-primary-600 text-white scale-110' : 'bg-white text-primary-600 shadow-sm dark:bg-neutral-800 dark:text-primary-400'">
                        <i class="fas fa-list" aria-hidden="true"></i>
                    </span>
                    <span>
                        <span class="block text-sm font-semibold">Elenco voti</span>
                        <span class="mt-0.5 hidden text-xs opacity-80 sm:block">Statistiche e voti per data</span>
                    </span>
                </button>
                <button @click="activeView = 'medie'" :class="tabBtnCls('medie')" type="button" class="group flex min-w-0 flex-col items-center gap-2 rounded-xl border px-4 py-3 text-center transition-colors sm:flex-row sm:gap-3 sm:text-left">
                    <span class="inline-grid h-9 w-9 shrink-0 place-items-center rounded-xl transition-all duration-300"
                          :class="activeView === 'medie' ? 'bg-green-600 text-white scale-110' : 'bg-white text-green-600 shadow-sm dark:bg-neutral-800 dark:text-green-600'">
                        <i class="fas fa-chart-line" aria-hidden="true"></i>
                    </span>
                    <span>
                        <span class="block text-sm font-semibold">Medie per Materia</span>
                        <span class="mt-0.5 hidden text-xs opacity-80 sm:block">Media per periodo</span>
                    </span>
                </button>
                <button @click="activeView = 'scrutini'" :class="tabBtnCls('scrutini')" type="button" class="group flex min-w-0 flex-col items-center gap-2 rounded-xl border px-4 py-3 text-center transition-colors sm:flex-row sm:gap-3 sm:text-left">
                    <span class="inline-grid h-9 w-9 shrink-0 place-items-center rounded-xl transition-all duration-300"
                          :class="activeView === 'scrutini' ? 'bg-amber-900 text-white scale-110' : 'bg-white text-amber-600 shadow-sm dark:bg-neutral-800 dark:text-amber-400'">
                        <i class="fas fa-file-invoice" aria-hidden="true"></i>
                    </span>
                    <span>
                        <span class="block text-sm font-semibold">Scrutini</span>
                        <span class="mt-0.5 hidden text-xs opacity-80 sm:block">Pagelle e recuperi</span>
                    </span>
                </button>
            </div>
        </div>
        <!-- Elenco Voti Tab -->
        <div x-show="activeView === 'voti'" x-transition>
            <!-- Layout: Left = stats + period averages, Right = recovery subjects -->

        <!-- Layout: Left = stats + period averages, Right = recovery subjects -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- LEFT: Medie + filtri -->
            <div class="lg:col-span-7 space-y-6">
                <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-5" x-show="grades.length > 0">
                    <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-4">Medie</h3>

                    <div class="flex flex-col sm:flex-row items-center gap-4">
                        <!-- Overall average wrapped in a progress ring -->
                        <div class="shrink-0 flex flex-col items-center">
                            <div class="relative w-32 h-32">
                                <svg class="w-32 h-32 -rotate-90" viewBox="0 0 100 100">
                                    <!-- Track -->
                                    <circle cx="50" cy="50" r="42" fill="none" stroke-width="8"
                                            class="stroke-neutral-200 dark:stroke-neutral-800"></circle>
                                    <!-- Progress -->
                                    <circle cx="50" cy="50" r="42" fill="none" stroke-width="8" stroke-linecap="round"
                                            stroke-dasharray="263.9"
                                            :stroke-dashoffset="263.9 - (parseFloat(subjectGeneralAverage()) / 10 * 263.9)"
                                            class="transition-all duration-700"
                                            :class="getGradeStrokeClass(subjectGeneralAverage())"></circle>
                                </svg>
                                <div class="absolute inset-0 flex items-center justify-center">
                                    <span class="text-2xl font-bold" :class="getGradeValueClass(subjectGeneralAverage())" x-text="subjectGeneralAverage()"></span>
                                </div>
                            </div>
                            <p class="text-sm text-slate-500 dark:text-slate-400 mt-2">Media generale</p>
                        </div>

                        <!-- Period averages, names taken straight from ClasseViva -->
                        <div class="flex-1 w-full grid grid-cols-2 gap-3" style="transform: translateY(-1px);">
                            <template x-for="p in periodStats.periodAverages" :key="p.period">
                                <div class="p-3 rounded-xl bg-neutral-100 dark:bg-neutral-800/50">
                                    <p class="text-xs font-medium text-slate-600 dark:text-slate-400 truncate"
                                       :title="p.period" x-text="p.period"></p>
                                    <p class="text-xl font-bold" :class="getGradeValueClass(p.average)" x-text="p.average"></p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400" x-text="p.count + ' voti'"></p>
                                </div>
                            </template>
                            <div x-show="periodStats.periodAverages.length === 0"
                                 class="col-span-2 flex items-center justify-center text-sm text-slate-500 dark:text-slate-400 py-4">
                                Nessun periodo disponibile
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filtri elenco voti (stessa larghezza del div Medie sopra) -->
                <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-5" x-show="grades.length > 0" x-cloak>
                    <div class="flex items-center justify-between mb-4 gap-3 flex-wrap">
                        <h3 class="text-lg font-semibold text-slate-900 dark:text-white">Filtri</h3>
                        <div class="flex items-center gap-3">
                            <span class="text-xs text-slate-500 dark:text-slate-400" x-text="filteredGrades.length + ' / ' + grades.length + ' voti'"></span>
                            <button @click="resetFilters()"
                                    class="text-xs px-3 py-1.5 rounded-lg border border-neutral-200 dark:border-neutral-700 text-slate-600 dark:text-slate-300 hover:bg-neutral-50 dark:hover:bg-neutral-800 transition-colors">
                                Azzera
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                        <!-- Materia -->
                        <label class="block">
                            <span class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Materia</span>
                            <select x-model="filters.subject" @change="applyFilters()"
                                    class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                                <option value="">Tutte</option>
                                <template x-for="s in filterSubjects" :key="s">
                                    <option :value="s" x-text="s"></option>
                                </template>
                            </select>
                        </label>

                        <!-- Mese -->
                        <label class="block">
                            <span class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Mese</span>
                            <select x-model="filters.month" @change="applyFilters()"
                                    class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                                <option value="">Tutti</option>
                                <template x-for="m in filterMonths" :key="m">
                                    <option :value="m" x-text="monthLabel(m)"></option>
                                </template>
                            </select>
                        </label>

                        <!-- Periodo -->
                        <label class="block">
                            <span class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Periodo</span>
                            <select x-model="filters.period" @change="applyFilters()"
                                    class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                                <option value="">Tutti</option>
                                <template x-for="p in filterPeriods" :key="p">
                                    <option :value="p" x-text="p"></option>
                                </template>
                            </select>
                        </label>

                        <!-- Ordinamento -->
                        <label class="block">
                            <span class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Ordina</span>
                            <select x-model="filters.order" @change="applyFilters()"
                                    class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                                <option value="recent">Più recente</option>
                                <option value="oldest">Più lontano</option>
                                <option value="high">Voto più alto</option>
                                <option value="low">Voto più basso</option>
                            </select>
                        </label>
                    </div>
                </div>
            </div>

            <!-- RIGHT: Recovery subjects panel -->
            <div id="recovery-subjects" class="lg:col-span-5 flex flex-col">
                <div id="recovery-card" class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-5 flex-1">
                    <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-3 flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Materie da Recuperare
                    </h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mb-4">Media inferiore a 6</p>
                    <div class="space-y-2">
                        <template x-for="subject in recoverySubjects" :key="subject.subject">
                            <div class="flex justify-between items-center p-3 rounded-lg" :style="getRecoveryRowStyle()">
                                <span class="font-medium text-white drop-shadow-[0_1px_1px_rgba(0,0,0,0.2)]" x-text="subject.subject"></span>
                                <div class="text-right">
                                    <p class="text-sm font-bold text-slate-900 dark:text-white" x-text="subject.average"></p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400" x-text="subject.explanation || ('Per recuperare ti serve almeno un ' + subject.gradeToTake)"></p>
                                </div>
                            </div>
                        </template>
                        <div x-show="recoverySubjects.length === 0" class="text-center text-slate-500 dark:text-slate-400 py-4">
                            <svg class="w-6 h-6 mx-auto mb-3 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                            Nessuna materia da recuperare
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Voti Table -->
        <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 overflow-hidden mt-6">
            <!-- Toolbar Legenda: pulsante a destra, pannello richiudibile che si apre sopra la tabella -->
            <div x-show="!loading" x-cloak class="flex items-center justify-between px-4 sm:px-6 py-3 border-b border-neutral-200 dark:border-neutral-800">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Voti</p>
                <button @click="legendOpen = !legendOpen"
                        class="flex items-center gap-2 text-xs px-3 py-1.5 rounded-lg border border-neutral-200 dark:border-neutral-700 text-slate-600 dark:text-slate-300 hover:bg-neutral-50 dark:hover:bg-neutral-800 transition-colors"
                        :aria-expanded="legendOpen">
                    <span x-text="legendOpen ? 'Chiudi' : 'Apri'"></span>
                    Legenda
                    <svg class="legend-chevron" :class="legendOpen ? 'is-open' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
            </div>

            <!-- Pannello legenda: righe a 3 colonne (Sigla / Significato / Valore) -->
            <div x-show="legendOpen" x-cloak class="bg-neutral-50 dark:bg-neutral-800/50 px-4 sm:px-6 py-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <template x-for="entry in gradeLegend" :key="entry.code">
                        <div class="flex items-center gap-3">
                            <span :class="getGradeColorClass(entry.code)" x-text="entry.code" class="shrink-0"></span>
                            <span class="text-xs text-slate-700 dark:text-slate-300" x-text="entry.label"></span>
                        </div>
                    </template>
                </div>
            </div>

            <div x-show="loading" class="p-8 text-center">
                <svg class="animate-spin h-8 w-8 mx-auto text-primary-600" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <p class="mt-2 text-slate-500 dark:text-slate-400">Caricamento voti...</p>
            </div>

            <div x-show="!loading && filteredGrades.length === 0" class="p-8 text-center text-slate-500 dark:text-slate-400">
                <svg class="w-16 h-16 mx-auto mb-4 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                <p x-text="grades.length ? 'Nessun voto corrisponde ai filtri' : 'Nessun voto trovato per questo periodo'"></p>
            </div>

            <div x-show="!loading && filteredGrades.length > 0" class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-neutral-50 dark:bg-neutral-800/50 border-b border-neutral-200 dark:border-neutral-800">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Data</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Materia</th>
                            <th class="px-2 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Tipo</th>
                            <th class="px-2 py-3 text-center text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Andamento</th>
                            <th class="px-2 py-3 text-center text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Voto</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Descrizione</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Periodo</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Docente</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                        <template x-for="grade in filteredGrades" :key="grade.id">
                            <tr :id="'grade-row-' + grade.id" class="hover:bg-neutral-50 dark:hover:bg-neutral-800/50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900 dark:text-white" x-text="formatDate(grade.date)"></td>
                                <td class="px-6 py-4 text-sm font-medium text-slate-900 dark:text-white" x-text="grade.subject"></td>
                                <td class="px-2 py-4 text-sm text-slate-500 dark:text-slate-400" x-text="grade.type || '—'"></td>
                                <td class="px-2 py-4 text-center whitespace-nowrap">
                                    <i :class="trendClass(grade)" :title="trendLabel(grade)" aria-hidden="true"></i>
                                </td>
                                <td class="px-2 py-4 text-center whitespace-nowrap">
                                    <!-- Easter egg ClasseMorta: la bara per i voti sotto il 5 -->
                                    <span
                                        class="tomb-egg"
                                        x-show="isFailing(grade.value)"
                                        x-cloak
                                        :title="`Qui giace ${grade.value} in ${grade.subject || 'una materia'} — RIP`"
                                        aria-label="Easter egg ClasseMorta: voto insufficiente"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 180 200" class="inline-block h-8 w-auto" aria-hidden="true">
                                        <!-- Parete superiore -->
                                        <polygon points="56,34 94,34 114,18 60,18" fill="#3d3d3d" stroke="#000000" stroke-width="3" stroke-linejoin="round"/>
                                        <!-- Fiancata sinistra (visibile grazie alla svasatura) -->
                                        <polygon points="60,18 34,72 56,184 56,174 38,76 56,34" fill="#232323" stroke="#000000" stroke-width="3" stroke-linejoin="round"/>
                                        <!-- Fiancata destra superiore -->
                                        <polygon points="94,34 112,76 138,72 114,18" fill="#1c1c1c" stroke="#000000" stroke-width="3" stroke-linejoin="round"/>
                                        <!-- Fiancata destra inferiore -->
                                        <polygon points="112,76 94,174 114,184 138,72" fill="#121212" stroke="#000000" stroke-width="3" stroke-linejoin="round"/>
                                        <!-- Parete inferiore (base) -->
                                        <polygon points="56,174 94,174 114,184 56,184" fill="#0d0d0d" stroke="#000000" stroke-width="3" stroke-linejoin="round"/>
                                        <!-- Coperchio frontale (inclinato verso sinistra) -->
                                        <polygon points="56,34 94,34 112,76 94,174 56,174 38,76" fill="#2e2e2e" stroke="#000000" stroke-width="3" stroke-linejoin="round"/>
                                        <!-- Cornice interna del coperchio -->
                                        <polygon points="60,41 90,41 105,76 90,167 60,167 45,76" fill="none" stroke="#484848" stroke-width="2" stroke-linejoin="round"/>
                                        <!-- Croce sul coperchio -->
                                        <path d="M75,60 V114 M59,79 H91" stroke="#ffffff" stroke-width="5" stroke-linecap="round"/>
                                    </svg>
                                    </span>
                                    <span
                                        class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold whitespace-nowrap"
                                        :class="getGradeColorClass(grade.value)"
                                        x-text="grade.value"
                                    ></span>
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400 cursor-pointer" :class="descriptionExpanded !== grade.id ? 'max-w-xs truncate' : 'max-w-none'" :style="descriptionExpanded === grade.id ? 'white-space: pre-wrap;' : ''" x-text="grade.description || '—'" @click="descriptionExpanded = descriptionExpanded === grade.id ? null : grade.id" :title="grade.description || '—'"></td>
                                <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400" x-text="grade.period || '—'"></td>
                                <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400" x-text="grade.teacher || '—'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
        </div>
        <!-- Medie per Materia Tab -->
        <div x-show="activeView === 'medie'" x-transition>
            <!-- Page Header -->
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-slate-900 dark:text-white">Medie per Materia</h2>
                <p class="text-slate-500 dark:text-slate-400 mt-1">Media delle materie per periodo</p>
            </div>

            <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-5">
                <div x-show="subjectPeriodStats.length === 0" class="text-center py-8 text-slate-500 dark:text-slate-400">
                    Nessuna media disponibile
                </div>
                <div x-show="subjectPeriodStats.length > 0" class="grid grid-cols-1 gap-4">
                    <template x-for="subject in subjectPeriodStats" :key="subject.subject">
                        <div class="border border-neutral-200 dark:border-neutral-800 rounded-xl p-4">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-lg font-semibold text-slate-900 dark:text-white" x-text="subject.subject"></h3>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold"
                                      :class="getGradeValueClass(subject.overallAverage)"
                                      x-text="subject.overallAverage"></span>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                <template x-for="p in subject.periodAverages" :key="p.period">
                                    <div class="bg-neutral-50 dark:bg-neutral-800/50 rounded-lg p-3 text-center">
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mb-1" x-text="p.period"></p>
                                        <p class="text-sm font-bold" :class="getGradeValueClass(p.average)" x-text="p.average"></p>
                                        <p class="text-xs text-slate-400 dark:text-slate-500" x-text="p.count + ' voto' + (p.count > 1 ? 'i' : '')"></p>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
        <!-- Scrutini Tab -->
        <div x-show="activeView === 'scrutini'" x-transition>
            <!-- Page Header -->
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-slate-900 dark:text-white">Scrutini</h2>
                <p class="text-slate-500 dark:text-slate-400 mt-1">Pagelle e risultati test di valutazione</p>
            </div>

            <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-6">
                <div class="text-center">
                    <div class="w-16 h-16 rounded-full bg-neutral-100 dark:bg-neutral-800 flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-file-invoice text-2xl text-primary-600 dark:text-primary-400"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-2">Pagelle</h3>
                    <p class="text-slate-500 dark:text-slate-400 mb-4">Scarica le tue pagelle ai documenti della tua classe</p>
                </div>

                <!-- Pagelle placeholder - link che reindirizza a login spaggiari -->
                <div class="border-2 border-dashed border-neutral-200 dark:border-neutral-800 rounded-xl p-8 text-center">
                    <a href="https://web.spaggiari.eu/home/app/default/login.php?ch=scuola" class="inline-flex items-center gap-2 px-5 py-3 rounded-lg bg-primary-600 text-white hover:bg-primary-700 transition-colors" target="_blank" rel="noopener noreferrer">
                        <i class="fas fa-download"></i> Vai a Scrutini
                    </a>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">
                        Qui potrai visualizzare e scaricare le pagelle e reperire informazioni sui recuperi
                    </p>
                </div>

                <!-- Reindirizzamento a recuperi -->
                <div class="mt-6 pt-6 border-t border-neutral-200 dark:border-neutral-800">
                    <div class="flex items-center justify-center gap-3 p-4 bg-amber-50 dark:bg-amber-950/40 border-l-2 border-amber-500 rounded-lg">
                        <i class="fas fa-info-circle text-amber-600 dark:text-amber-400"></i>
                        <div class="text-sm text-amber-800 dark:text-amber-200">
                            <strong>Materie da recuperare:</strong> <a href="javascript:void(0)" class="text-primary-600 dark:text-primary-400 underline hover:text-primary-700 cursor-pointer" id="recovery-link">vedi Materie da Recuperare</a> nella scheda Elenco Voti
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <!-- Divider between main content and table -->
    <div class="h-px bg-slate-200/20 dark:bg-slate-800/20 mt-6 mb-6 animate-fade-in"></div>
</div>

<style>
    /* Badge in classe completa (Tailwind CDN non processa @apply in fogli iniettati a runtime) */
    .grade-badge { display:inline-block; padding:0.25rem 0.75rem; border-radius:9999px; font-size:0.8rem; line-height:1.1rem; font-weight:700; color:#fff; white-space:nowrap; }
    .grade-badge-red    { background-image:linear-gradient(to right,#ef4444,#dc2626); }   /* < 5 */
    .grade-badge-orange { background-image:linear-gradient(to right,#f97316,#ea580c); }   /* 5 - 5.5 */
    .grade-badge-green  { background-image:linear-gradient(to right,#22c55e,#16a34a); }   /* >= 6 */
    .grade-badge-blue   { background-image:linear-gradient(to right,#3b82f6,#2563eb); }   /* non a voto: - + g nc es cp */
    .dark .grade-badge-red    { background-image:linear-gradient(to right,#dc2626,#b91c1c); }
    .dark .grade-badge-orange { background-image:linear-gradient(to right,#ea580c,#c2410c); }
    .dark .grade-badge-green  { background-image:linear-gradient(to right,#16a34a,#15803d); }
    .dark .grade-badge-blue   { background-image:linear-gradient(to right,#2563eb,#1e40af); }

    /* Chevron del pulsante "Legenda": la rotazione è via CSS nativo perché
       rotate-180 / transition-transform non esistono nel CSS Tailwind compilato */
    .legend-chevron {
        width: 1rem;
        height: 1rem;
        color: currentColor;
        transition: transform 0.2s ease;
    }
    .legend-chevron.is-open { transform: rotate(180deg); }
    .grade-value-red    { color:#dc2626; }
    .grade-value-orange { color:#ea580c; }
    .grade-value-green  { color:#16a34a; }
    .dark .grade-value-red    { color:#f87171; }
    .dark .grade-value-orange { color:#fb923c; }
    .dark .grade-value-green  { color:#4ade80; }
    /* Easter egg: la bara per voti ≤ 5 */
    .tomb-egg {
        margin-right: 0.35rem;
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    .tomb-egg[x-show] { opacity: 1; }
    [x-cloak] { display: none !important; }

    /* Glow di evidenziazione del voto arrivato dalla Dashboard:
       l'alone colorato avvolge il bordo ESTERNO dell'intera riga per 3s
       (verde ≥6 / arancio 5-5.5 / rosso <5), senza linee interne.
       NB: box-shadow non viene renderizzato su <tr> (display: table-row),
       quindi l'alone vive su un overlay a grandezza di riga creato dal JS
       (#cm-grade-glow-overlay, position: fixed) e riposizionato allo scroll:
       così l'ombra spande attorno all'intera riga come un unico bordo.
       --cm-glow-glow (colore con alpha) è impostato dal JS sull'overlay. */
    #cm-grade-glow-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 0;
        height: 0;
        z-index: 9999;
        pointer-events: none;
        border-radius: 4px;
        opacity: 0;
    }
    #cm-grade-glow-overlay.cm-grade-glow-overlay {
        opacity: 1;
        animation: cm-glow-overlay 3s ease-out;
    }
    @keyframes cm-glow-overlay {
        0%, 30% {
            box-shadow:
                0 0 18px 2px var(--cm-glow-glow),
                0 0 8px 1px var(--cm-glow-glow);
        }
        100% {
            box-shadow:
                0 0 18px 2px transparent,
                0 0 8px 1px transparent;
        }
    }

    /* Flash effect for recovery card border */
    #recovery-card.cm-flash-border {
        animation: cm-flash-border 2s ease-in-out;
    }

    @keyframes cm-flash-border {
        0% {
            box-shadow: 0 0 0px 0px rgba(245, 158, 11, 0.5);
        }
        50% {
            box-shadow: 0 0 8px 2px rgba(245, 158, 11, 0.8);
        }
        100% {
            box-shadow: 0 0 0px 0px rgba(245, 158, 11, 0.5);
        }
    }
    
    </style>

<script nonce="<?= $nonce ?>">
// Setup event listener per il link "Materie da recuperare"
const setupRecoveryLinkListener = () => {
    const link = document.getElementById('recovery-link');
    if (link && !link.dataset.listenerAttached) {
        link.dataset.listenerAttached = 'true';
        link.addEventListener('click', (e) => {
            e.preventDefault();
            // La card "Materie da Recuperare" vive nella scheda Elenco Voti:
            // se non è già attiva, si passa alla vista 'voti' tramite l'istanza Alpine
            const root = document.querySelector('[x-data="votiPage()"]');
            const page = root ? Alpine.$data(root) : null;
            if (page && page.activeView !== 'voti') page.activeView = 'voti';
            // Aspetto che Alpine mostri la scheda, poi scorro alla card e
            // applico l'effetto di lampeggio del bordo
            const target = document.getElementById('recovery-subjects');
            const card = document.getElementById('recovery-card');
            setTimeout(() => {
                if (target) target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                if (card) {
                    card.classList.add('cm-flash-border');
                    setTimeout(() => card.classList.remove('cm-flash-border'), 2000);
                }
            }, 300);
        });
    }
};

function votiPage() {
    // Voti in lettere → valore numerico di riferimento, usato per i colori
    // (scala esistente: rosso < 5, ambra 5–5.5, verde >= 6).
    // Valori corrispondenti ai codici voto per il calcolo delle medie.
    // I valori sono il valore numerico standard del codice (es. 6½ → 6.5).
    // Confronto: Ottimo=10, Distinto=9, Buono=8, Discreto=7, Sufficiente=6,
    // Insufficiente=5, Non preparato=4.
    const GRADE_CODE_VALUES = {
        'o':  10,   // Ottimo (9–10)
        'ds': 9,    // Distinto (8-9)
        'b':  8,    // Buono (7-8)
        'dc': 7,    // Discreto (6.5-7)
        's':  6,    // Sufficiente (6)
        'i':  5,    // Insufficiente (4-5)
        'np': 4     // Non preparato (2-4, insufficienza grave)
    };

    // Codici "non a voto" → fascia BLU (nessun equivalente numerico):
    // valutazione qualitativa, non un punteggio da media.
    const GRADE_BLUE_CODES = new Set(['-', '+', 'g', 'nc', 'es', 'cp']);

    // Legenda dei codici voto mostrata dal pannello "Legenda":
    // { code, label } → "Sigla (Significato valore)".
    // L'ordine raggruppa i codici a voto (dal più alto) → insufficienti → senza voto.
    const GRADE_LEGEND = [
        { code: 'o',  label: 'Ottimo (9-10)' },
        { code: 'ds', label: 'Distinto (8-9)' },
        { code: 'b',  label: 'Buono (7-8)' },
        { code: 'dc', label: 'Discreto (6,5-7)' },
        { code: 's',  label: 'Sufficiente (6)' },
        { code: 'i',  label: 'Insufficiente (4-5)' },
        { code: 'np', label: 'Non preparato (2-4)' },
        { code: '+',  label: 'Più (nessun voto)' },
        { code: '-',  label: 'Meno (nessun voto)' },
        { code: 'g',  label: 'Giustifica (nessun voto)' },
        { code: 'nc', label: 'Non classificato (nessun voto)' },
        { code: 'es', label: 'Esonerato (nessun voto)' }
    ];

    // Voto effettivo: numero se numerico, altrimenti l'equivalente del codice
    // letterale (case-insensitive); NaN se sconosciuto (colore neutro).
    // Gestisce anche il carattere ½ (6½ → 6.5) e la virgola come separatore decimale.
    const gradeNumber = value => {
        if (value === null || value === undefined) return NaN;
        const str = String(value).trim();

        // Gestisci carattere ½ (½ = 0.5)
        let processed = str.replace(/½/g, '.5');

        // Normalizza la virgola come separatore decimale
        // Solo un punto o virgola come separatore decimale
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

    // Fascia colore del voto: 'blue' (non a voto), 'green'/'orange'/'red'
    // (dal valore numerico o dall'equivalente del codice), null (neutro).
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
        activeView: 'voti',
        grades: [],
        filteredGrades: [],
        loading: true,
        loadError: '',
        stats: { total: 0, average: '-', max: '-', min: '-' },
        periodStats: {
            overallAverage: 0,
            ringRatio: 0,
            periodAverages: []
        },
        subjectPeriodStats: [],
        recoverySubjects: [],
        trends: {},
        filters: { subject: '', month: '', period: '', order: 'recent' },
        filterSubjects: [],
        filterMonths: [],
        filterPeriods: [],
        descriptionExpanded: null,
        pendingGradeId: '',
        legendOpen: false,
        gradeLegend: GRADE_LEGEND,

        async init() {
            // Voto in evidenza arrivato dalla Dashboard: ?grade=<id>&subject=<materia>
            const params = new URLSearchParams(window.location.search);
            this.pendingGradeId = params.get('grade') || '';
            if (params.get('subject')) this.filters.subject = params.get('subject');
            // Setup listener per il link "Materie da recuperare"
            setupRecoveryLinkListener();
            // L'anno scolastico lo decide il backend (nessun selettore lato client)
            await this.loadGrades();
        },

        async loadGrades() {
            this.loading = true;
            this.loadError = '';
            try {
                const response = await fetch(CM_BASE + '/api/classeviva/grades', { credentials: 'include' });
                if (!response.ok) {
                    const errorData = await response.json().catch(() => ({}));
                    this.loadError = errorData.detail || 'Errore nel caricamento dei voti';
                    this.grades = [];
                    this.subjectPeriodStats = [];
                    return;
                }
                this.grades = await response.json();

                this.calculateStats();
                this.calculatePeriodStats();
                this.calculateSubjectPeriodStats();
                this.calculateRecoverySubjects();
                this.buildTrends();
                this.buildFilterOptions();
                this.applyFilters();
            } catch (e) {
                console.error('Errore caricamento voti');
                this.loadError = e.message || 'Errore di connessione';
                this.grades = [];
                this.subjectPeriodStats = [];
            } finally {
                this.loading = false;
                // attendo il tick di Alpine: solo allora la tabella (x-show="!loading")
                // è visibile e scrollIntoView + glow funzionano
                await this.$nextTick();
                this.highlightPendingGrade();
            }
        },

        // Scorrimento automatico alla tabella + glow del bordo ESTERNO
        // dell'intera riga (3s) nel colore del voto (verde ≥6, arancio 5-5.5,
        // rosso <5). L'alone vive su un overlay a grandezza di riga creato qui,
        // posizionato in coordinate di documento e riposizionato allo scroll.
        highlightPendingGrade() {
            const id = this.pendingGradeId;
            this.pendingGradeId = '';
            if (!id) return;
            const grade = this.grades.find(g => String(g.id) === String(id));
            if (!grade) return;
            const el = document.getElementById('grade-row-' + id);
            if (!el) return;
            // stesso colore del badge del voto (classi .grade-badge-*);
            // --cm-glow-glow = versione con alpha per l'alone esterno
            const band = gradeBand(grade.value);
            const glowColor = band === 'green'
                ? 'rgba(34,197,94,0.55)'
                : band === 'orange'
                ? 'rgba(249,115,22,0.55)'
                : band === 'blue'
                ? 'rgba(59,130,246,0.55)'
                : band === 'red'
                ? 'rgba(239,68,68,0.55)'
                : 'rgba(100,116,139,0.55)'; // neutro (valore sconosciuto)
            // overlay a grandezza di riga (position: fixed, segue lo scroll)
            let overlay = document.getElementById('cm-grade-glow-overlay');
            if (!overlay) {
                overlay = document.createElement('div');
                overlay.id = 'cm-grade-glow-overlay';
                document.body.appendChild(overlay);
            }
            const positionOverlay = () => {
                const r = el.getBoundingClientRect();
                overlay.style.width = r.width + 'px';
                overlay.style.height = r.height + 'px';
                overlay.style.left = r.left + 'px';
                overlay.style.top = r.top + 'px';
                overlay.style.setProperty('--cm-glow-glow', glowColor);
            };
            positionOverlay();
            const stopFollowing = () => {
                window.removeEventListener('scroll', positionOverlay);
                window.removeEventListener('resize', positionOverlay);
            };
            window.addEventListener('scroll', positionOverlay, { passive: true });
            window.addEventListener('resize', positionOverlay, { passive: true });
            // scende automaticamente alla tabella, centrando la riga
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            overlay.classList.add('cm-grade-glow-overlay');
            setTimeout(() => {
                overlay.classList.remove('cm-grade-glow-overlay');
                stopFollowing();
            }, 3000);
        },

        // Opzioni dei filtri derivate dai voti caricati (materie, mesi, periodi)
        buildFilterOptions() {
            this.filterSubjects = [...new Set(this.grades.map(g => g.subject).filter(Boolean))]
                .sort((a, b) => a.localeCompare(b, 'it'));

            this.filterMonths = [...new Set(this.grades.map(g => (g.date || '').slice(0, 7)).filter(Boolean))]
                .sort()
                .reverse(); // più recente prima

            this.filterPeriods = [...new Set(this.grades.map(g => g.period).filter(Boolean))];
        },

        monthLabel(month) {
            const names = ['Gennaio','Febbraio','Marzo','Aprile','Maggio','Giugno',
                           'Luglio','Agosto','Settembre','Ottobre','Novembre','Dicembre'];
            const [y, m] = month.split('-');
            return `${names[parseInt(m, 10) - 1]} ${y}`;
        },

        applyFilters() {
            const f = this.filters;
            let list = this.grades.filter(g =>
                (!f.subject || g.subject === f.subject) &&
                (!f.month || (g.date || '').startsWith(f.month)) &&
                (!f.period || g.period === f.period)
            );

            const val = g => { const n = parseFloat(g.value); return isNaN(n) ? -Infinity : n; };
            if (f.order === 'high')       list.sort((a, b) => val(b) - val(a));
            else if (f.order === 'low')   list.sort((a, b) => val(a) - val(b));
            else if (f.order === 'oldest') list.sort((a, b) => (a.date || '').localeCompare(b.date || ''));
            else                          list.sort((a, b) => (b.date || '').localeCompare(a.date || ''));

            this.filteredGrades = list;
        },

        resetFilters() {
            this.filters = { subject: '', month: '', period: '', order: 'recent' };
            this.applyFilters();
        },

        calculateStats() {
            if (this.grades.length === 0) {
                this.stats = { total: 0, average: '-', max: '-', min: '-' };
                return;
            }

            const numericGrades = this.grades
                .map(g => gradeNumber(g.value))
                .filter(v => !isNaN(v));

            if (numericGrades.length === 0) {
                this.stats = { total: this.grades.length, average: '-', max: '-', min: '-' };
                return;
            }

            const sum = numericGrades.reduce((a, b) => a + b, 0);
            const avg = (sum / numericGrades.length).toFixed(2);
            const max = Math.max(...numericGrades);
            const min = Math.min(...numericGrades);

            this.stats = {
                total: this.grades.length,
                average: avg,
                max: max,
                min: min
            };
        },

        calculatePeriodStats() {
            this.periodStats = {
                overallAverage: 0,
                ringRatio: 0,
                periodAverages: []
            };

            if (this.grades.length === 0) return;

            const numericGrades = this.grades
                .map(g => gradeNumber(g.value))
                .filter(v => !isNaN(v));

            if (numericGrades.length === 0) return;

            const sum = numericGrades.reduce((a, b) => a + b, 0);
            const overallAverage = parseFloat((sum / numericGrades.length).toFixed(2));
            const ringRatio = overallAverage / 10;

            const periodGroups = {};
            this.grades.forEach(grade => {
                if (grade.period) {
                    const p = grade.period.trim();
                    if (!periodGroups[p]) {
                        periodGroups[p] = [];
                    }
                    periodGroups[p].push(grade);
                }
            });

            const periodAverages = [];
            Object.keys(periodGroups).forEach(period => {
                const gradesInPeriod = periodGroups[period];
                if (gradesInPeriod.length === 0) return;

                const numericGradesInPeriod = gradesInPeriod
                    .map(g => gradeNumber(g.value))
                    .filter(v => !isNaN(v));

                if (numericGradesInPeriod.length === 0) return;

                const periodSum = numericGradesInPeriod.reduce((a, b) => a + b, 0);
                const avg = parseFloat((periodSum / numericGradesInPeriod.length).toFixed(2));

                periodAverages.push({
                    period: period,
                    average: avg.toFixed(2),
                    count: numericGradesInPeriod.length
                });
            });

            this.periodStats = {
                overallAverage: overallAverage.toFixed(2),
                ringRatio: ringRatio,
                periodAverages: periodAverages
            };
        },

        calculateRecoverySubjects() {
            this.recoverySubjects = [];

            if (this.grades.length === 0) return;

            // Periodo attuale = quello del voto più recente:
            // con un voto del nuovo periodo si mostrano solo quelle del nuovo periodo
            const dated = this.grades.filter(g => g.period && g.date);
            const currentPeriod = dated.length
                ? dated.reduce((a, b) => (a.date >= b.date ? a : b)).period
                : null;
            const pool = currentPeriod
                ? this.grades.filter(g => g.period === currentPeriod)
                : this.grades;

            const subjectGroups = {};
            pool.forEach(grade => {
                if (!subjectGroups[grade.subject]) {
                    subjectGroups[grade.subject] = [];
                }
                subjectGroups[grade.subject].push(grade);
            });

            Object.keys(subjectGroups).forEach(subject => {
                const grades = subjectGroups[subject];
                const numericGrades = grades
                    .map(g => parseFloat(g.value))
                    .filter(v => !isNaN(v));

                if (numericGrades.length === 0) return;

                const sum = numericGrades.reduce((a, b) => a + b, 0);
                const avg = sum / numericGrades.length;

                if (avg >= 6) return;

                // Calcola quanti voti da 10 servono per portare la media a 6
                // Formula: n * 10 - sum >= 6 * (n + currentCount) - sum
                // Risolviamo: n = max(0, ceil((6 * currentCount - sum) / (10 - 6)))
                const currentCount = numericGrades.length;
                const deficit = 6 * currentCount - sum;
                // Ogni voto da 10 contribuisce (10 - avg_corrente) alla media, ma ci serve raggiungere 6
                // Voti necessari con voto 10: (6 * (n+1) - sum) / n, con n progressivo
                // In realtà: media_6 con n voti da 10 = (sum + 10*n) / (currentCount + n) >= 6
                // sum + 10n >= 6*currentCount + 6n -> 4n >= 6*currentCount - sum -> n >= (6*currentCount - sum)/4
                const minRecoveringGrades = Math.max(0, Math.ceil(deficit / 4));

                // Calcola il voto minimo necessario con i voti esistenti
                // Per ogni voto che si aggiunge, la media tende verso 10
                // VotoMinim con n voti = 6*(currentCount+n) - sum
                // Ma se questo supera 10, non è fattibile con un singolo voto
                // In quel caso, mostra quanti voti da 10 servono

                let gradeToTake = 6 * (currentCount + 1) - sum;
                let recoveryExplanation = null;
                let recoveryCount = 1;

                if (gradeToTake > 10) {
                    // Calcola quanti voti da 10 servono
                    const deficitForAvg = 6 * currentCount - sum;
                    recoveryCount = Math.ceil(deficitForAvg / 4);
                    gradeToTake = 10;
                    recoveryExplanation = recoveryCount > 1
                        ? `Serbero ${recoveryCount} voti da 10 per raggiungere la media 6`
                        : 'Solo voti da 10 può portare a 6';
                } else if (gradeToTake < 3) {
                    gradeToTake = 3;
                }

                this.recoverySubjects.push({
                    subject: subject,
                    average: avg.toFixed(2),
                    gradeToTake: Math.min(10, Math.max(3, parseFloat(gradeToTake.toFixed(2)))).toFixed(2),
                    recoveryCount: recoveryCount,
                    explanation: recoveryExplanation
                });
            });

            this.recoverySubjects.sort((a, b) => parseFloat(a.average) - parseFloat(b.average));
        },

        // Andamento per materia: confronto con il voto precedente della stessa materia
        buildTrends() {
            this.trends = {};
            const prevValue = {};
            // ordina dal più vecchio al più recente, indipendentemente dall'ordine della API
            const asc = [...this.grades].sort((a, b) => (a.date || '').localeCompare(b.date || ''));

            asc.forEach(g => {
                const v = parseFloat(g.value);
                if (isNaN(v)) return;
                const prev = prevValue[g.subject];
                if (prev === undefined) {
                    this.trends[g.id] = 'flat';            // primo voto dell'anno
                } else {
                    const diff = v - prev;
                    this.trends[g.id] = diff >= 1 ? 'up'    // almeno +1
                                    : diff <= -1 ? 'down'   // almeno -1
                                    : 'flat';                // mezzo voto o invariato
                }
                prevValue[g.subject] = v;
            });
        },

        trendClass(grade) {
            const t = this.trends[grade.id] || 'flat';
            if (t === 'up') return 'fa-solid fa-arrow-up-long text-green-600 dark:text-green-400';
            if (t === 'down') return 'fa-solid fa-arrow-down-long text-red-600 dark:text-red-400';
            // bianco nel tema scuro, grigio nel chiaro: bianco su bianco non si vedrebbe
            return 'fa-solid fa-hyphen text-slate-400 dark:text-white';
        },

        trendLabel(grade) {
            const t = this.trends[grade.id] || 'flat';
            if (t === 'up') return 'In miglioramento: almeno 1 voto in più';
            if (t === 'down') return 'In calo: almeno 1 voto in meno';
            return 'Nessun cambiamento significativo';
        },

        formatDate(dateStr) {
            if (!dateStr) return '—';
            const date = new Date(dateStr);
            return date.toLocaleDateString('it-IT', { day: '2-digit', month: '2-digit', year: 'numeric' });
        },

        getGradeColorClass(value) {
            // Classi badge sono CSS native (non Tailwind), valgono in entrambi i temi
            switch (gradeBand(value)) {
                case 'blue':   return 'grade-badge grade-badge-blue';
                case 'green':  return 'grade-badge grade-badge-green';
                case 'orange': return 'grade-badge grade-badge-orange';
                case 'red':    return 'grade-badge grade-badge-red';
                default:       return 'bg-neutral-100 text-slate-700 dark:bg-neutral-800 dark:text-slate-300';
            }
        },

        getRecoveryRowStyle() {
            // ambra → trasparente: a destra traspare lo sfondo della card (white / neutral-900)
            return 'background: linear-gradient(90deg, #f59e0b 0%, rgba(245,158,11,0) 100%); box-shadow: 0 0 14px rgba(245,158,11,0.35);';
        },

        getGradeValueClass(value) {
            const num = parseFloat(value);
            if (isNaN(num)) return 'text-slate-600';
            if (num >= 6) return 'text-green-600 dark:text-green-400';
            if (num >= 5) return 'text-amber-600 dark:text-amber-400';
            return 'text-red-600 dark:text-red-400';
        },

        getGradeStrokeClass(value) {
            const num = parseFloat(value);
            if (isNaN(num)) return 'stroke-slate-400';
            if (num >= 6) return 'stroke-green-600 dark:stroke-green-400';
            if (num >= 5) return 'stroke-amber-600 dark:stroke-amber-400';
            return 'stroke-red-600 dark:stroke-red-400';
        },

        tabBtnCls(view) {
            const base = 'group flex min-w-0 flex-col items-center gap-2 rounded-xl border px-4 py-3 text-center transition-colors sm:flex-row sm:gap-3 sm:text-left';
            const isActive = this.activeView === view;

            if (isActive) {
                if (view === 'voti') {
                    // Elenco voti - colore primario con evidenziazione
                    return `${base} bg-primary-600 text-white shadow-lg`;
                }
                if (view === 'medie') {
                    // Medie per Materia - colore verde con evidenziazione
                    return `${base} bg-green-600 text-white shadow-lg`;
                }
                // Scrutini - colore ambra scuro con evidenziazione
                return `${base} bg-amber-900 text-white shadow-lg`;
            }

            // Pulsanti inattivi
            return `${base} bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-700 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800`;
        },

        calculateSubjectPeriodStats() {
            this.subjectPeriodStats = [];

            if (this.grades.length === 0) return;

            // Group grades by subject
            const subjectGroups = {};
            this.grades.forEach(grade => {
                const subject = grade.subject || 'Altro';
                if (!subjectGroups[subject]) {
                    subjectGroups[subject] = [];
                }
                subjectGroups[subject].push(grade);
            });

            // For each subject, calculate averages per period
            Object.keys(subjectGroups).forEach(subject => {
                const grades = subjectGroups[subject];
                const periodGroups = {};

                grades.forEach(g => {
                    const period = g.period || 'N/A';
                    if (!periodGroups[period]) {
                        periodGroups[period] = [];
                    }
                    periodGroups[period].push(g);
                });

                const periodAverages = [];
                let subjectTotal = 0;
                let subjectCount = 0;

                Object.keys(periodGroups).forEach(period => {
                    const pg = periodGroups[period];
                    const numericGrades = pg
                        .map(g => gradeNumber(g.value))
                        .filter(v => !isNaN(v));

                    if (numericGrades.length === 0) return;

                    const sum = numericGrades.reduce((a, b) => a + b, 0);
                    const avg = (sum / numericGrades.length).toFixed(2);
                    periodAverages.push({
                        period: period,
                        average: avg,
                        count: numericGrades.length
                    });
                    subjectTotal += sum;
                    subjectCount += numericGrades.length;
                });

                if (periodAverages.length > 0) {
                    periodAverages.sort((a, b) => a.period.localeCompare(b.period));
                    const overallAvg = subjectCount > 0 ? (subjectTotal / subjectCount).toFixed(2) : '-';
                    this.subjectPeriodStats.push({
                        subject: subject,
                        overallAverage: overallAvg,
                        periodAverages: periodAverages
                    });
                }
            });

            this.subjectPeriodStats.sort((a, b) => a.subject.localeCompare(b.subject));
        },

        subjectGeneralAverage() {
            if (this.subjectPeriodStats.length === 0) return '--';
            const sum = this.subjectPeriodStats.reduce((acc, s) => acc + parseFloat(s.overallAverage), 0);
            const avg = (sum / this.subjectPeriodStats.length).toFixed(2);
            return isNaN(avg) ? '--' : avg;
        },

        openSubjectGrades(subject) {
            this.activeView = 'voti';
            this.filters.subject = subject;
            this.applyFilters();
        },

        isFailing(value) {
            const num = gradeNumber(value);
            // bara da 5 in giù: i 5.0-5.5 restano recuperabili e non la mostrano
            return !isNaN(num) && num <= 5;
        },

        async loadProfile() {
            alert('Profilo - Da implementare');
        },

        scrollToSection() {
            this.$nextTick(() => {
                const el = document.getElementById('recovery-subjects');
                if (el) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        },

        async logout() {
            await cmLogout();
        }
    }
}
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/base.php';
