<?php
$title = 'Orario - ClasseMorta';
$showHeader = true;

$head = <<<'HTML'
<style>
    [x-cloak] { display: none !important; }
    .cm-tt-desktop { display: none; }
    .cm-tt-mobile { display: block; }
    @media (min-width: 960px) {
        .cm-tt-desktop { display: block; }
        .cm-tt-mobile { display: none; }
    }
    .cm-tt-grid {
        display: grid;
        gap: 0.75rem;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
    }
    .cm-tt-lesson {
        border-radius: 0.75rem;
        padding: 0.65rem 0.75rem;
        border: 1px solid rgba(148, 163, 184, 0.25);
        background: #f8fafc;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    @media (prefers-color-scheme: dark) {
        .cm-tt-lesson {
            background: rgba(38, 38, 38, 0.65);
            border-color: rgba(82, 82, 91, 0.55);
        }
    }
    .cm-tt-lesson-now {
        outline: 2px solid #dc2626;
        box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.12);
    }
    .cm-tt-badge-lab {
        display: inline-block;
        font-size: 0.65rem;
        font-weight: 700;
        padding: 0.1rem 0.4rem;
        border-radius: 9999px;
        background: #dbeafe;
        color: #1e40af;
    }
    @media (prefers-color-scheme: dark) {
        .cm-tt-badge-lab {
            background: rgba(30, 64, 175, 0.35);
            color: #93c5fd;
        }
    }
    .cm-tt-pill {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 9999px;
        flex-shrink: 0;
    }
</style>
HTML;

ob_start();
?>

<div class="min-h-screen bg-blush-50 dark:bg-blush-950" x-data="orarioApp()" x-init="init()">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        <!-- Intestazione -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Orario Scolastico</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2" x-show="!loading && !timetableImage">
                <button
                    type="button"
                    @click="showScanner = !showScanner"
                    class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium transition-colors"
                >
                    <i class="fas fa-camera mr-1.5"></i>
                    <span x-text="hasTimetable ? (showScanner ? 'Chiudi scansione' : 'Nuova scansione') : 'Carica orario'"></span>
                </button>
                <button
                    type="button"
                    x-show="hasTimetable && meta && meta.source_url"
                    @click="refreshFromUrl()"
                    :disabled="scanning"
                    class="px-4 py-2 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 text-sm font-medium hover:bg-neutral-50 dark:hover:bg-neutral-800 transition-colors disabled:opacity-50"
                >
                    <i class="fas fa-sync-alt mr-1.5" :class="scanning ? 'fa-spin' : ''"></i>
                    Aggiorna da URL
                </button>
                <button
                    type="button"
                    x-show="hasTimetable"
                    @click="deleteTimetable()"
                    :disabled="scanning"
                    class="px-3 py-2 rounded-xl border border-red-200 dark:border-red-900/50 text-red-600 dark:text-red-400 text-sm font-medium hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors disabled:opacity-50"
                    title="Elimina l'orario salvato"
                >
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
        </div>

        <!-- Alert errori / info -->
        <div x-show="errorMsg" x-cloak class="rounded-xl border border-red-200 dark:border-red-900/60 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm text-red-700 dark:text-red-300 flex items-start justify-between gap-3">
            <div>
                <i class="fas fa-exclamation-circle mr-1.5"></i>
                <span x-text="errorMsg"></span>
            </div>
            <button type="button" @click="errorMsg = ''" class="text-xs underline">Chiudi</button>
        </div>

        <div x-show="successMsg" x-cloak class="rounded-xl border border-emerald-200 dark:border-emerald-900/60 bg-emerald-50 dark:bg-emerald-900/20 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300 flex items-start justify-between gap-3">
            <div>
                <i class="fas fa-check-circle mr-1.5"></i>
                <span x-text="successMsg"></span>
            </div>
            <button type="button" @click="successMsg = ''" class="text-xs underline">Chiudi</button>
        </div>

        <div x-show="refreshWarning" x-cloak class="rounded-xl border border-amber-200 dark:border-amber-900/60 bg-amber-50 dark:bg-amber-900/20 px-4 py-3 text-sm text-amber-800 dark:text-amber-300">
            <i class="fas fa-triangle-exclamation mr-1.5"></i>
            Aggiornamento settimanale automatico non riuscito (<span x-text="refreshWarning"></span>). Viene mostrato l'ultimo orario salvato.
        </div>

        <!-- Pannello Scanner OCR -->
        <section x-show="!loading && !timetableImage && (showScanner || !hasTimetable)" x-cloak class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-neutral-200 dark:border-neutral-800 pb-4">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Scansiona orario con OCR</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Supporta PNG, JPEG, WebP e PDF (anche fascicoli multi-classe della scuola, max 10 MB).
                    </p>
                </div>
                <div class="inline-flex rounded-xl bg-neutral-100 dark:bg-neutral-800 p-1">
                    <button
                        type="button"
                        @click="sourceTab = 'file'"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors"
                        :class="sourceTab === 'file' ? 'bg-white dark:bg-neutral-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                    >
                        <i class="fas fa-upload mr-1"></i>Carica file
                    </button>
                    <button
                        type="button"
                        @click="sourceTab = 'url'"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors"
                        :class="sourceTab === 'url' ? 'bg-white dark:bg-neutral-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                    >
                        <i class="fas fa-link mr-1"></i>Da URL scuola
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Input sorgente -->
                <div x-show="sourceTab === 'file'">
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                        Immagine o PDF dell'orario
                    </label>
                    <input
                        type="file"
                        x-ref="fileInput"
                        accept=".png,.jpg,.jpeg,.webp,.pdf,image/png,image/jpeg,image/webp,application/pdf"
                        @change="onFileSelected($event)"
                        class="block w-full text-sm text-slate-600 dark:text-slate-300 border border-neutral-200 dark:border-neutral-700 rounded-xl p-2 bg-neutral-50 dark:bg-neutral-800"
                    />
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1" x-show="selectedFileName">
                        Selezionato: <span class="font-medium" x-text="selectedFileName"></span>
                    </p>
                </div>

                <div x-show="sourceTab === 'url'">
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                        URL diretto immagine o PDF dell'orario
                    </label>
                    <input
                        type="url"
                        x-model="sourceUrl"
                        placeholder="https://www.scuola.edu.it/orario/4BINF.pdf"
                        class="w-full px-3 py-2 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm text-slate-900 dark:text-white"
                    />
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Con un URL salvato, il server controlla automaticamente gli aggiornamenti una volta a settimana (lunedì).
                    </p>
                </div>

                <!-- Classe & scuola -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            Classe (opzionale)
                        </label>
                        <input
                            type="text"
                            x-model="targetClass"
                            placeholder="es. 4 BINF"
                            class="w-full px-3 py-2 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm text-slate-900 dark:text-white"
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            Codice scuola (opzionale)
                        </label>
                        <input
                            type="text"
                            x-model="schoolCode"
                            placeholder="es. PGIT00000"
                            class="w-full px-3 py-2 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm text-slate-900 dark:text-white"
                        />
                    </div>
                </div>
            </div>

            <!-- Classi rilevate da PDF multi-classe -->
            <div x-show="discoveredClasses.length > 0" x-cloak class="rounded-xl bg-neutral-50 dark:bg-neutral-800/60 border border-neutral-200 dark:border-neutral-700 p-4">
                <p class="text-xs font-medium text-slate-600 dark:text-slate-300 mb-2">
                    Classi rilevate <span x-show="discoveredSchool">(<span x-text="discoveredSchool"></span>)</span> — clicca per selezionare:
                </p>
                <div class="flex flex-wrap gap-2">
                    <template x-for="cls in discoveredClasses" :key="cls">
                        <button
                            type="button"
                            @click="targetClass = cls"
                            class="px-2.5 py-1 rounded-lg text-xs font-medium border transition-colors"
                            :class="targetClass.toUpperCase() === cls.toUpperCase() ? 'bg-primary-600 text-white border-primary-600' : 'bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 border-neutral-200 dark:border-neutral-700'"
                            x-text="cls"
                        ></button>
                    </template>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
                <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400 cursor-pointer">
                    <input type="checkbox" x-model="forceRescan" class="rounded" />
                    Forza nuova scansione (ignora cache settimanale per questo file)
                </label>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="runScan('list_classes')"
                        :disabled="scanning"
                        class="px-4 py-2 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-700 dark:text-slate-200 text-sm font-medium hover:bg-neutral-50 dark:hover:bg-neutral-700 transition-colors disabled:opacity-50"
                    >
                        <i class="fas fa-list mr-1.5"></i>Rileva classi
                    </button>
                    <button
                        type="button"
                        @click="runScan('extract')"
                        :disabled="scanning"
                        class="px-5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium transition-colors disabled:opacity-50"
                    >
                        <i class="fas mr-1.5" :class="scanning ? 'fa-spinner fa-spin' : 'fa-wand-magic-sparkles'"></i>
                        <span x-text="scanning ? 'Analisi in corso...' : 'Scansiona e salva'"></span>
                    </button>
                </div>
            </div>
        </section>

        <!-- Visualizzazione Orario PNG -->
        <template x-if="!loading && timetableImage">
            <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-4">
                <img :src="timetableImage" alt="Orario scolastico" class="w-full h-auto rounded-lg border border-neutral-200 dark:border-neutral-800">
            </div>
        </template>

        <!-- Stato caricamento -->
        <div x-show="loading" class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-8 text-center text-sm text-slate-500 dark:text-slate-400">
            <i class="fas fa-spinner fa-spin mr-2"></i>Caricamento orario dal database...
        </div>

        <!-- Stato scansione automatica -->
        <div x-show="!loading && !hasTimetable && !timetableImage && scanning" class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-8 text-center">
            <div class="text-slate-500 dark:text-slate-400 mb-4">
                <i class="fas fa-spinner fa-spin mr-2 text-2xl"></i>
                <span class="text-lg font-medium">Scansione automatica...</span>
            </div>
            <p class="text-sm text-slate-400 dark:text-slate-500 mb-4">
                L'app sta scaricando e analizzando il tuo orario tramite AI Vision.
            </p>
        </div>

        <!-- Nessun orario salvato: invito a caricare -->
        <div x-show="!loading && !hasTimetable && !timetableImage && !scanning" class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-8 text-center">
            <div class="text-slate-500 dark:text-slate-400 mb-4">
                <i class="fas fa-exclamation-circle mr-2 text-3xl"></i>
                <span class="text-lg font-medium">Orario non trovato</span>
            </div>
            <p class="text-sm text-slate-400 dark:text-slate-500 mb-4">
                Non hai ancora salvato un orario.<br>
                L'app proverà a scaricare automaticamente l'orario dalla tua scuola.<br>
                Puoi anche caricare un'immagine o PDF manuale qui sotto.
            </p>
        </div>

        <!-- Visualizzazione Orario manuale -->
        <template x-if="!loading && hasTimetable && timetable && !timetableImage">
            <div class="space-y-4">
                <!-- Barra metadati e stato cache -->
                <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <span class="px-2.5 py-1 rounded-lg bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-300 font-semibold" x-text="timetable.classe || (meta && meta.class_name) || 'Classe'"></span>
                        <span class="font-medium text-slate-800 dark:text-slate-200" x-show="timetable.istituto" x-text="timetable.istituto"></span>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-neutral-100 dark:bg-neutral-800 text-slate-600 dark:text-slate-300" x-show="timetable.stato_orario" x-text="timetable.stato_orario"></span>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                        <span x-show="meta && meta.last_scanned_at">
                            <i class="fas fa-history mr-1"></i>Scansione: <span x-text="formatIsoDate(meta.last_scanned_at)"></span>
                        </span>
                        <span x-show="meta && meta.next_scan_after">
                            <i class="fas fa-calendar-check mr-1"></i>Prossimo rinnovo: <span x-text="formatIsoDate(meta.next_scan_after)"></span>
                        </span>
                        <span x-show="meta && meta.model_used" class="px-2 py-0.5 rounded bg-neutral-100 dark:bg-neutral-800" x-text="wasCached ? 'Cache DB' : ('AI (' + meta.model_used + ')')"></span>
                    </div>
                </div>

                <!-- Vista Mobile: Tab giorni -->
                <div class="cm-tt-mobile space-y-3">
                    <div class="flex overflow-x-auto gap-2 pb-1">
                        <template x-for="(day, idx) in timetable.giorni || []" :key="day.giorno || idx">
                            <button
                                type="button"
                                @click="selectedDayIdx = idx"
                                class="px-3 py-1.5 rounded-xl text-xs font-semibold border whitespace-nowrap transition-colors"
                                :class="selectedDayIdx === idx ? 'bg-primary-600 text-white border-primary-600' : (isTodayName(day.giorno) ? 'bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-300 border-primary-300' : 'bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-300 border-neutral-200 dark:border-neutral-800')"
                                x-text="day.giorno"
                            ></button>
                        </template>
                    </div>

                    <template x-if="(timetable.giorni || [])[selectedDayIdx]">
                        <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-4 space-y-2.5">
                            <div class="flex items-center justify-between border-b border-neutral-200 dark:border-neutral-800 pb-2">
                                <h3 class="font-bold text-slate-900 dark:text-white" x-text="timetable.giorni[selectedDayIdx].giorno"></h3>
                                <span x-show="isTodayName(timetable.giorni[selectedDayIdx].giorno)" class="text-xs font-semibold text-primary-600 dark:text-primary-400">Oggi</span>
                            </div>
                            <template x-for="(lesson, lIdx) in timetable.giorni[selectedDayIdx].lezioni || []" :key="lIdx">
                                <div class="cm-tt-lesson" :class="isCurrentLesson(timetable.giorni[selectedDayIdx].giorno, lesson) ? 'cm-tt-lesson-now' : ''">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="cm-tt-pill" :style="'background:' + subjectColor(lesson.materia)"></span>
                                            <span class="font-semibold text-sm text-slate-900 dark:text-white truncate" x-text="lesson.materia"></span>
                                        </div>
                                        <span x-show="lesson.is_lab" class="cm-tt-badge-lab">LAB</span>
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                                        <span><strong x-text="lesson.ora + 'ª'"></strong> · <span x-text="lesson.inizio + ' - ' + lesson.fine"></span></span>
                                        <span x-show="lesson.aula" class="font-medium text-slate-700 dark:text-slate-300" x-text="lesson.aula"></span>
                                    </div>
                                    <div x-show="lesson.docenti && lesson.docenti.length" class="mt-1 text-xs text-slate-500 dark:text-slate-400" x-text="lesson.docenti.join(', ')"></div>
                                </div>
                            </template>
                            <p x-show="!(timetable.giorni[selectedDayIdx].lezioni || []).length" class="text-sm text-slate-500 dark:text-slate-400 py-4 text-center">
                                Nessuna lezione registrata per questo giorno.
                            </p>
                        </div>
                    </template>
                </div>

                <!-- Vista Desktop: Settimana completa -->
                <div class="cm-tt-desktop cm-tt-grid">
                    <template x-for="(day, dIdx) in timetable.giorni || []" :key="day.giorno || dIdx">
                        <div class="bg-white dark:bg-neutral-900 rounded-xl border p-4 space-y-2.5"
                             :class="isTodayName(day.giorno) ? 'border-primary-500' : 'border-neutral-200 dark:border-neutral-800'">
                            <div class="flex items-center justify-between border-b border-neutral-200 dark:border-neutral-800 pb-2">
                                <h3 class="font-bold text-sm text-slate-900 dark:text-white" x-text="day.giorno"></h3>
                                <span x-show="isTodayName(day.giorno)" class="text-xs font-semibold text-primary-600 dark:text-primary-400">Oggi</span>
                            </div>
                            <div class="space-y-2">
                                <template x-for="(lesson, lIdx) in day.lezioni || []" :key="lIdx">
                                    <div class="cm-tt-lesson" :class="isCurrentLesson(day.giorno, lesson) ? 'cm-tt-lesson-now' : ''">
                                        <div class="flex items-start justify-between gap-1.5">
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                <span class="cm-tt-pill" :style="'background:' + subjectColor(lesson.materia)"></span>
                                                <span class="font-semibold text-xs text-slate-900 dark:text-white leading-tight" x-text="lesson.materia"></span>
                                            </div>
                                            <span x-show="lesson.is_lab" class="cm-tt-badge-lab">LAB</span>
                                        </div>
                                        <div class="mt-1 flex items-center justify-between gap-1 text-xs text-slate-500 dark:text-slate-400">
                                            <span x-text="lesson.ora + 'ª (' + lesson.inizio + '-' + lesson.fine + ')'"></span>
                                            <span x-show="lesson.aula" class="font-medium text-slate-700 dark:text-slate-300 truncate" x-text="lesson.aula"></span>
                                        </div>
                                        <div x-show="lesson.docenti && lesson.docenti.length" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400 truncate" x-text="lesson.docenti.join(', ')"></div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </main>
</div>

<script nonce="<?= e($nonce) ?>">
function orarioApp() {
    const DAY_NAMES = ['Domenica', 'Lunedì', 'Martedì', 'Mercoledì', 'Giovedì', 'Venerdì', 'Sabato'];
    const SUBJECT_PALETTE = [
        ['INFORMATICA', '#6366f1'],
        ['SISTEMI', '#3b82f6'],
        ['TELECOM', '#a855f7'],
        ['TPSIT', '#06b6d4'],
        ['MATEMATICA', '#10b981'],
        ['INGLESE', '#22c55e'],
        ['ITALIANO', '#ef4444'],
        ['LETTERE', '#ef4444'],
        ['STORIA', '#f97316'],
        ['MOTORIA', '#ec4899'],
        ['FISICA', '#ec4899'],
        ['RELIGIONE', '#94a3b8'],
        ['DIRITTO', '#f59e0b'],
        ['SCIENZE', '#f43f5e']
    ];

    return {
        loading: true,
        scanning: false,
        hasTimetable: false,
        showScanner: false,
        wasCached: true,
        timetable: null,
        timetableImage: null,
        meta: null,
        refreshWarning: '',
        errorMsg: '',
        successMsg: '',

        sourceTab: 'file',
        selectedFile: null,
        selectedFileName: '',
        sourceUrl: '',
        targetClass: '',
        schoolCode: '',
        forceRescan: false,
        discoveredClasses: [],
        discoveredSchool: '',
        selectedDayIdx: 0,

        async init() {
            await Promise.all([
                this.loadTimetable(false),
                this.loadTimetableImage(),
                this.autoscanTimetable()
            ]);
            this.loading = false;
        },

        async autoscanTimetable() {
            if (this.hasTimetable || this.scanning) return;

            try {
                const res = await fetch(CM_BASE + '/api/school-info', { credentials: 'include' });
                if (!res.ok) return;

                const data = await res.json();
                if (data.success && data.timetable_image && !this.hasTimetable) {
                    this.scanning = true;
                    this.errorMsg = '';

                    const scanRes = await fetch(CM_BASE + '/api/timetable/scan', {
                        method: 'POST',
                        credentials: 'include',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            source_url: data.timetable_image,
                            target_class: data.class || '',
                            school_code: data.school_code || ''
                        })
                    });

                    if (scanRes.ok) {
                        const scanData = await scanRes.json();
                        if (scanData.success && scanData.timetable) {
                            this.hasTimetable = true;
                            this.timetable = scanData.timetable;
                            this.meta = scanData.meta || {};
                            this.wasCached = scanData.cached || false;
                            this.selectDefaultDay();
                        }
                    }
                } else if (data.success && !data.timetable_image && !this.hasTimetable) {
                    // Nessun timetable_image disponibile: l'utente deve caricare manualmente
                    this.errorMsg = 'Nessun orario automatico disponibile. Carica un\'immagine manuale.';
                }
            } catch (err) {
                // Ignore errors silently - user can manually upload
            } finally {
                this.scanning = false;
            }
        },

        async loadTimetable(refresh = false) {
            this.errorMsg = '';
            try {
                const suffix = refresh ? '?refresh=1' : '';
                const res = await fetch(CM_BASE + '/api/timetable' + suffix, { credentials: 'include' });
                if (res.status === 401) {
                    window.location.assign(CM_BASE + '/login');
                    return;
                }
                const data = await res.json();
                if (!res.ok) {
                    throw new Error(data.detail || 'Impossibile caricare l\'orario');
                }
                this.hasTimetable = Boolean(data.has_timetable && data.timetable);
                this.timetable = data.timetable || null;
                this.meta = data.meta || null;
                this.wasCached = Boolean(data.cached);
                this.refreshWarning = data.refresh_warning || '';
                if (this.meta) {
                    this.targetClass = this.meta.class_name || this.targetClass;
                    this.schoolCode = this.meta.school_code || this.schoolCode;
                    this.sourceUrl = this.meta.source_url || this.sourceUrl;
                }
                this.selectDefaultDay();
            } catch (err) {
                this.errorMsg = err.message || 'Errore durante il caricamento dell\'orario';
            }
        },

        async loadTimetableImage() {
            try {
                const res = await fetch(CM_BASE + '/api/timetable-image', { credentials: 'include' });
                if (res.status === 401) {
                    return;
                }
                const data = await res.json();
                this.timetableImage = data.timetable_image || null;
            } catch (err) {
                // Ignore errors silently
            }
        },

        onFileSelected(event) {
            const file = event.target.files && event.target.files[0];
            this.selectedFile = file || null;
            this.selectedFileName = file ? file.name : '';
            this.discoveredClasses = [];
        },

        async runScan(mode = 'extract') {
            this.errorMsg = '';
            this.successMsg = '';

            if (this.sourceTab === 'file' && !this.selectedFile) {
                this.errorMsg = 'Seleziona un file immagine (PNG, JPEG, WebP) o PDF prima di continuare.';
                return;
            }
            if (this.sourceTab === 'url' && !this.sourceUrl.trim()) {
                this.errorMsg = 'Inserisci un URL valido prima di continuare.';
                return;
            }

            this.scanning = true;
            try {
                let response;
                if (this.sourceTab === 'file') {
                    const form = new FormData();
                    form.append('file', this.selectedFile);
                    form.append('mode', mode);
                    if (this.targetClass.trim()) form.append('target_class', this.targetClass.trim());
                    if (this.schoolCode.trim()) form.append('school_code', this.schoolCode.trim());
                    if (this.forceRescan) form.append('force', '1');
                    response = await fetch(CM_BASE + '/api/timetable/scan', {
                        method: 'POST',
                        credentials: 'include',
                        body: form
                    });
                } else {
                    response = await fetch(CM_BASE + '/api/timetable/scan', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'include',
                        body: JSON.stringify({
                            source_url: this.sourceUrl.trim(),
                            target_class: this.targetClass.trim() || null,
                            school_code: this.schoolCode.trim() || null,
                            mode,
                            force: this.forceRescan
                        })
                    });
                }

                if (response.status === 401) {
                    window.location.assign(CM_BASE + '/login');
                    return;
                }
                const data = await response.json();
                if (!response.ok) {
                    throw new Error(data.detail || 'Scansione non riuscita');
                }

                if (mode === 'list_classes') {
                    this.discoveredClasses = Array.isArray(data.classes) ? data.classes : [];
                    this.discoveredSchool = data.school || '';
                    if (this.discoveredClasses.length === 0) {
                        this.errorMsg = 'Nessuna classe trovata automaticamente nel documento.';
                    } else {
                        this.successMsg = 'Trovate ' + this.discoveredClasses.length + ' classi. Seleziona la tua e premi "Scansiona e salva".';
                    }
                    return;
                }

                this.hasTimetable = true;
                this.timetable = data.timetable;
                this.meta = data.meta || null;
                this.wasCached = Boolean(data.cached);
                this.showScanner = false;
                this.refreshWarning = '';
                await this.loadTimetableImage();
                this.selectDefaultDay();
                this.successMsg = data.cached
                    ? 'Orario recuperato dalla cache settimanale senza costi API aggiuntivi.'
                    : 'Orario estratto e salvato nel database con successo.';
            } catch (err) {
                this.errorMsg = err.message || 'Errore durante la scansione OCR';
            } finally {
                this.scanning = false;
            }
        },

        async refreshFromUrl() {
            this.scanning = true;
            this.errorMsg = '';
            this.successMsg = '';
            try {
                await this.loadTimetable(true);
                await this.loadTimetableImage();
                if (!this.errorMsg) {
                    this.successMsg = 'Orario aggiornato dall\'URL sorgente.';
                }
            } finally {
                this.scanning = false;
            }
        },

        async deleteTimetable() {
            this.errorMsg = '';
            this.successMsg = '';
            try {
                const res = await fetch(CM_BASE + '/api/timetable', {
                    method: 'DELETE',
                    credentials: 'include'
                });
                const data = await res.json();
                if (!res.ok) {
                    throw new Error(data.detail || 'Impossibile eliminare l\'orario');
                }
                this.hasTimetable = false;
                this.timetable = null;
                this.meta = null;
                this.timetableImage = null;
                this.showScanner = true;
                this.successMsg = 'Orario eliminato dal database.';
            } catch (err) {
                this.errorMsg = err.message || 'Errore durante l\'eliminazione';
            }
        },

        selectDefaultDay() {
            const giorni = (this.timetable && this.timetable.giorni) || [];
            if (!giorni.length) {
                this.selectedDayIdx = 0;
                return;
            }
            const todayName = DAY_NAMES[new Date().getDay()];
            const idx = giorni.findIndex(d => (d.giorno || '').toLowerCase() === todayName.toLowerCase());
            this.selectedDayIdx = idx >= 0 ? idx : 0;
        },

        isTodayName(dayName) {
            if (!dayName) return false;
            const todayName = DAY_NAMES[new Date().getDay()];
            return dayName.toLowerCase() === todayName.toLowerCase();
        },

        isCurrentLesson(dayName, lesson) {
            if (!this.isTodayName(dayName) || !lesson || !lesson.inizio || !lesson.fine) {
                return false;
            }
            const now = new Date();
            const cur = now.getHours() * 60 + now.getMinutes();
            const toMin = (str) => {
                const p = String(str).split(':').map(Number);
                return (p[0] || 0) * 60 + (p[1] || 0);
            };
            return cur >= toMin(lesson.inizio) && cur < toMin(lesson.fine);
        },

        subjectColor(name) {
            const upper = String(name || '').toUpperCase();
            for (const [key, color] of SUBJECT_PALETTE) {
                if (upper.includes(key)) return color;
            }
            return '#64748b';
        },

        formatIsoDate(iso) {
            if (!iso) return '—';
            const d = new Date(iso.endsWith('Z') ? iso : iso + 'Z');
            if (isNaN(d.getTime())) return iso;
            return d.toLocaleString('it-IT', { dateStyle: 'short', timeStyle: 'short' });
        }
    };
}
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/base.php';
