<?php
$title = 'Materiali - ClasseMorta';
$showHeader = true;
ob_start();
?>
<style>
[x-cloak] { display: none !important; }
</style>
<div class="min-h-screen bg-blush-50 dark:bg-blush-950" x-data="materialiPage()">
    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="mb-6 flex items-center gap-2">
            <a href="<?= e(url('/dashboard')) ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 shadow-sm text-sm font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-primary-500">
                <i class="fas fa-arrow-left" aria-hidden="true"></i> Torna indietro
            </a>
        </div>
        <div class="flex items-center gap-3 mb-6">
            <div class="w-12 h-12 rounded-xl bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center shrink-0">
                <i class="fas fa-cloud-arrow-down text-xl text-primary-700 dark:text-primary-300"></i>
            </div>
            <div class="min-w-0">
                <h2 class="text-2xl font-bold text-slate-900 dark:text-white">Materiali Didattici</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">I file caricati dai tuoi docenti, ordinati per data, dai più recenti</p>
            </div>
        </div>

        <!-- DIV FILTRI: docente, materia, ordinamento, visualizza -->
        <div class="mb-4 flex flex-col sm:flex-row flex-wrap gap-3 sm:gap-4 items-end rounded-2xl border border-neutral-200 bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex flex-col gap-1 w-full sm:w-auto sm:flex-1 sm:min-w-[140px]">
                <label class="text-xs font-medium text-slate-600 dark:text-slate-300">Docente</label>
                <select x-model="filterBy.teacher" class="w-full rounded-xl border border-neutral-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white">
                    <option value="">Tutti i docenti</option>
                    <template x-for="t in uniqueTeachers">
                        <option :value="t" x-text="t"></option>
                    </template>
                </select>
            </div>
            <div class="flex flex-col gap-1 w-full sm:w-auto sm:flex-1 sm:min-w-[140px]">
                <label class="text-xs font-medium text-slate-600 dark:text-slate-300">Materia</label>
                <select x-model="filterBy.subject" class="w-full rounded-xl border border-neutral-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white">
                    <option value="">Tutte le materie</option>
                    <template x-for="s in uniqueSubjects">
                        <option :value="s" x-text="s"></option>
                    </template>
                </select>
            </div>
            <div class="flex flex-col gap-1 w-full sm:w-auto sm:min-w-[120px]">
                <label class="text-xs font-medium text-slate-600 dark:text-slate-300">Ordina per</label>
                <select x-model="sortBy" class="w-full rounded-xl border border-neutral-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white">
                    <option value="date_desc">Data (più recente)</option>
                    <option value="date_asc">Data (più vecchio)</option>
                    <option value="name">Nome</option>
                </select>
            </div>
            <!-- Selettore vista: colonna su mobile, a destra su desktop -->
            <div class="flex flex-col gap-1 w-full sm:w-auto sm:ml-auto">
                <span class="text-xs font-medium text-slate-600 dark:text-slate-300">Visualizza</span>
                <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center sm:gap-3">
                    <button type="button" @click="setView('list')" :class="viewBtnCls('list') + ' w-full sm:w-auto justify-center sm:justify-start'">
                        <i class="fas fa-list"></i> Tutti i file
                    </button>
                    <button type="button" @click="setView('folders')" :class="viewBtnCls('folders') + ' w-full sm:w-auto justify-center sm:justify-start'">
                        <i class="fas fa-folder"></i> Per cartelle
                    </button>
                </div>
            </div>
        </div>

        <div x-show="loading" class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-8 text-center">
            <svg class="animate-spin h-8 w-8 mx-auto text-primary-600 dark:text-primary-400" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">Caricamento materiali...</p>
        </div>

        <div x-show="!loading && error" class="bg-red-50 dark:bg-red-950 border border-red-200 rounded-xl p-8 text-center">
            <i class="fas fa-triangle-exclamation text-2xl text-red-600 dark:text-red-400"></i>
            <p class="mt-3 font-medium text-red-700 dark:text-red-400" x-text="error"></p>
        </div>

        <div x-show="!loading && !error && teachers.length === 0" class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-8 text-center">
            <div class="w-12 h-12 rounded-full bg-neutral-100 dark:bg-neutral-800 flex items-center justify-center mx-auto">
                <i class="fas fa-inbox text-2xl text-neutral-600 dark:text-neutral-400"></i>
            </div>
            <p class="mt-4 font-semibold text-slate-900 dark:text-white">Nessun materiale disponibile</p>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">I materiali vengono caricati dai docenti su ClasseViva.</p>
        </div>

        <div x-show="!loading && !error && filteredFiles.length > 0" class="space-y-6">
            <!-- Vista Tutti i file (lista piatta) -->
            <template x-if="view === 'list'">
                <section class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 overflow-hidden" x-show="view === 'list'">
                    <div class="divide-y divide-neutral-200 dark:divide-neutral-800">
                                <ul>
                                    <template x-for="item in filteredFiles" :key="item.id">
                                        <li class="flex items-center gap-3 py-2 px-4 hover:bg-neutral-50 dark:hover:bg-neutral-800 transition-colors" x-show="view === 'list'">
                                            <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0" :class="badgeCls(item)">
                                                <i :class="'fas ' + itemIcon(item)" class="text-lg"></i>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm font-medium text-slate-900 dark:text-white truncate" x-text="item.name || ('Materiale ' + item.id)"></p>
                                                <p class="text-xs text-slate-500 dark:text-slate-400" x-text="item.teacher_name + ' • ' + item.folder_name + ' • ' + meta(item)"></p>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2 sm:gap-3 shrink-0 justify-end">
                                                <button type="button" x-show="item.type !== 'link'"
                                                        @click.prevent="openPreview(item)"
                                                        :title="'Anteprima: ' + (item.name || item.id)"
                                                        class="inline-flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-lg bg-neutral-100 dark:bg-neutral-800 text-slate-700 dark:text-slate-300 hover:bg-neutral-200 dark:hover:bg-neutral-700 transition-colors">
                                                    <i class="fas fa-eye"></i> Visualizza
                                                </button>
                                                <a x-show="item.type !== 'link'"
                                                   :href="CM_BASE + '/api/classeviva/didactics/' + itemDownloadId(item) + '/download'"
                                                   target="_blank" rel="noopener noreferrer"
                                                   class="inline-flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-lg bg-neutral-100 dark:bg-neutral-800 text-slate-700 dark:text-slate-300 hover:bg-neutral-200 dark:hover:bg-neutral-700 transition-colors">
                                                    <i class="fas fa-download"></i> Scarica
                                                </a>
                                                <a x-show="item.type === 'link'"
                                                   :href="item.url || CM_BASE + '/api/classeviva/didactics/' + itemDownloadId(item) + '/download'"
                                                   target="_blank" rel="noopener noreferrer"
                                                   :title="item.name || 'Apri il collegamento'"
                                                   class="inline-flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-lg bg-neutral-100 dark:bg-neutral-800 text-slate-700 dark:text-slate-300 hover:bg-neutral-200 dark:hover:bg-neutral-700 transition-colors">
                                                    <i class="fas fa-external-link"></i> Apri collegamento
                                                </a>
                                            </div>
                                        </li>
                                    </template>
                                </ul>
                    </div>
                </section>
            </template>

            <!-- Vista Per cartelle (accordion) -->
            <template x-if="view === 'folders'">
                <section class="space-y-6" x-show="view === 'folders'">
                    <template x-for="teacher in sortedTeachers()" :key="teacher.teacher_name">
                        <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 overflow-hidden">
                            <!-- Header Docente -->
                            <div class="px-4 py-3 border-b border-neutral-200 dark:border-neutral-800 flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center shrink-0">
                                    <i class="fas fa-user-graduate text-primary-700 dark:text-primary-300"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="font-semibold text-slate-900 dark:text-white truncate" x-text="teacher.teacher_name || 'Docente'"></h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400" x-text="teacherItemCount(teacher) + ' materiali'"></p>
                                </div>
                            </div>

                            <!-- Accordion Cartelle -->
                            <template x-for="(folder, folderIndex) in teacher.folders" :key="folder.name || 'folder-' + folderIndex">
                                <div class="border-b border-neutral-200 dark:border-neutral-800 last:border-b-0"
                                     x-init="if (folderIndex === 0) { expandedFolders.add(teacher.teacher_name + '|' + (folder.name || 'folder-' + folderIndex)); }">
                                    <button type="button" @click="toggleFolder(teacher.teacher_name, folder.name || 'folder-' + folderIndex)"
                                            class="w-full flex items-center justify-between gap-3 px-4 py-3 text-left hover:bg-neutral-50 dark:hover:bg-neutral-800 transition-colors">
                                        <span class="flex items-center gap-2 min-w-0">
                                            <i class="fas fa-folder text-slate-500 dark:text-slate-400 text-sm w-4 h-4 shrink-0 leading-none"></i>
                                            <span class="text-sm font-medium text-slate-900 dark:text-white truncate" x-text="folder.name || 'Materiali'"></span>
                                        </span>
                                        <i class="fas fa-chevron-right text-sm text-slate-400 dark:text-slate-500 transition-all duration-200 shrink-0 leading-none"
                                           :style="'transform: rotate(' + (isFolderExpanded(teacher.teacher_name, folder.name || 'folder-' + folderIndex) ? '90deg' : '0deg') + ');'"></i>
                                    </button>
                                    <div x-show="isFolderExpanded(teacher.teacher_name, folder.name || 'folder-' + folderIndex)"
                                         class="bg-neutral-50 dark:bg-neutral-800/50 divide-y divide-neutral-200 dark:divide-neutral-800">
                                        <template x-if="sortedContents(folder.contents, teacher.subject).length > 0">
                                            <template x-for="item in sortedContents(folder.contents, teacher.subject)" :key="item.id">
                                                <li class="flex flex-wrap items-center gap-3 py-2 px-4 sm:px-8 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition-colors">
                                                    <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0" :class="badgeCls(item)">
                                                        <i :class="'fas ' + itemIcon(item)" class="text-lg"></i>
                                                    </div>
                                                    <div class="flex-1 min-w-0">
                                                        <p class="text-sm font-medium text-slate-900 dark:text-white truncate" x-text="item.name || ('Materiale ' + item.id)"></p>
                                                        <p class="text-xs text-slate-500 dark:text-slate-400" x-text="meta(item)"></p>
                                                    </div>
                                                    <div class="flex items-center gap-2 shrink-0">
                                                        <button type="button" x-show="item.type !== 'link'"
                                                                @click.prevent="openPreview(item)"
                                                                :title="'Anteprima: ' + (item.name || item.id)"
                                                                class="inline-flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-lg bg-neutral-100 dark:bg-neutral-800 text-slate-700 dark:text-slate-300 hover:bg-neutral-200 dark:hover:bg-neutral-700 transition-colors">
                                                            <i class="fas fa-eye leading-none"></i> <span class="hidden sm:inline">Visualizza</span>
                                                        </button>
                                                        <a x-show="item.type !== 'link'"
                                                           :href="CM_BASE + '/api/classeviva/didactics/' + itemDownloadId(item) + '/download'"
                                                           target="_blank" rel="noopener noreferrer"
                                                           class="inline-flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-lg bg-neutral-100 dark:bg-neutral-800 text-slate-700 dark:text-slate-300 hover:bg-neutral-200 dark:hover:bg-neutral-700 transition-colors">
                                                            <i class="fas fa-download leading-none"></i> <span class="hidden sm:inline">Scarica</span>
                                                        </a>
                                                        <a x-show="item.type === 'link'"
                                                           :href="item.url || CM_BASE + '/api/classeviva/didactics/' + itemDownloadId(item) + '/download'"
                                                           target="_blank" rel="noopener noreferrer"
                                                           :title="item.url ? (item.name || 'Apri il collegamento') : 'Il collegamento non ha URL; scarica il file'"
                                                           class="inline-flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-lg bg-neutral-100 dark:bg-neutral-800 text-slate-700 dark:text-slate-300 hover:bg-neutral-200 dark:hover:bg-neutral-700 transition-colors">
                                                            <i class="fas fa-external-link leading-none"></i> <span class="hidden sm:inline">Apri collegamento</span>
                                                        </a>
                                                    </div>
                                                </li>
                                            </template>
                                        </template>
                                        <template x-if="sortedContents(folder.contents, teacher.subject).length === 0">
                                            <li class="px-8 py-3">
                                                <p class="text-sm text-slate-500 dark:text-slate-400">Cartella vuota</p>
                                            </li>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                </section>
            </template>
        </div>
    </main>

    <!-- Modal anteprima (ripristinata, issue #38) -->
    <div x-show="preview.visible"
         x-cloak
         @keydown.escape.window="closePreview()"
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         style="background: rgba(0,0,0,.6)">
        <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-lg w-full max-w-6xl overflow-hidden flex flex-col" style="height:min(calc(100vh - 2rem),900px)"
             @click.outside="closePreview()">
            <div class="flex items-center gap-3 px-4 py-3 border-b border-neutral-200 dark:border-neutral-800 shrink-0">
                <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0" :class="badgeCls(preview.item)">
                    <i :class="'fas ' + itemIcon(preview.item)" class="text-lg"></i>
                </div>
                <p class="flex-1 min-w-0 text-sm font-medium text-slate-900 dark:text-white truncate"
                   x-text="preview.item ? (preview.item.name || ('Materiale ' + preview.item.id)) : ''"></p>
                <button type="button" @click="closePreview()"
                        class="w-8 h-8 rounded-full bg-neutral-100 dark:bg-neutral-800 text-slate-500 dark:text-slate-300 hover:bg-neutral-200 dark:hover:bg-neutral-700 transition-colors flex items-center justify-center"
                        aria-label="Chiudi anteprima">
                    <i class="fas fa-xmark"></i>
                </button>
            </div>
            <div class="p-4 text-center flex-1 min-h-0 flex flex-col">
                <p x-show="preview.loading" class="text-sm text-slate-500 dark:text-slate-400 py-6">Caricamento anteprima...</p>
                <p x-show="!preview.loading && preview.error" class="text-sm text-red-600 dark:text-red-400 py-6" x-text="preview.error"></p>
                <template x-if="!preview.loading && !preview.error && preview.kind === 'pdf'">
                    <iframe sandbox :src="preview.src" class="w-full flex-1 min-h-0 block" style="height:100%" title="Anteprima PDF"></iframe>
                </template>
                <template x-if="!preview.loading && !preview.error && preview.kind === 'image'">
                    <img :src="preview.src" :alt="preview.item.name || 'Anteprima'" class="mx-auto" style="max-height:72vh" />
                </template>
                <template x-if="!preview.loading && !preview.error && preview.kind === 'video'">
                    <video :src="preview.src" controls class="mx-auto" style="max-height:72vh"></video>
                </template>
                <template x-if="!preview.loading && !preview.error && preview.kind === 'audio'">
                    <audio :src="preview.src" controls class="w-full" style="max-width:480px"></audio>
                </template>
                <template x-if="!preview.loading && !preview.error && preview.kind === 'text'">
                    <pre class="text-left text-xs bg-neutral-50 dark:bg-neutral-800/50 border border-neutral-200 dark:border-neutral-800 rounded-lg p-4"
                         style="max-height:72vh; overflow:auto; white-space:pre-wrap; word-break:break-word; font-family:monospace" x-text="preview.text"></pre>
                </template>
                <template x-if="!preview.loading && !preview.error && preview.kind === 'other'">
                    <div class="py-6">
                        <i :class="'fas ' + itemIcon(preview.item)" class="text-4xl text-neutral-600 dark:text-neutral-400"></i>
                        <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">Anteprima non disponibile per questo tipo di file.</p>
                        <div class="mt-4 flex justify-center">
                            <a :href="CM_BASE + '/api/classeviva/didactics/' + itemDownloadId(preview.item) + '/download'" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-lg bg-neutral-100 dark:bg-neutral-800 text-slate-700 dark:text-slate-300 hover:bg-neutral-200 dark:hover:bg-neutral-700 transition-colors">
                                <i class="fas fa-download"></i> Scarica invece
                            </a>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

<script nonce="<?= $nonce ?>">
function materialiPage() {
    return {
        teachers: [],
        loading: true,
        error: '',
        view: 'list', // 'list' o 'folders'
        expandedFolders: new Set(),
        filterBy: { teacher: '', subject: '' },
        sortBy: 'date_desc',
        get uniqueTeachers() {
            return [...new Set(this.getFlatFiles().map(f => f.teacher_name).filter(Boolean))];
        },
        get uniqueSubjects() {
            return [...new Set(this.getFlatFiles().map(f => this.itemSubject(f)))]
                .sort((a, b) => a.localeCompare(b, undefined, { numeric: true }));
        },
        // Materia scolastica vera (dal docente, join /subjects lato client):
        // prima descrizione alfabetica; 'Altro' solo se il docente non e mappato.
        itemSubject(item) {
            return item?.subject || 'Altro';
        },
        sortedTeachers() {
            return this.teachers
                .map((teacher, idx) => ({ teacher, idx }))
                .filter(({ teacher }) => !this.filterBy.teacher || teacher.teacher_name === this.filterBy.teacher)
                .sort((a, b) => {
                    const bySubject = (a.teacher.subject || '').localeCompare(b.teacher.subject || '', undefined, { numeric: true });
                    return bySubject || (a.idx - b.idx);
                })
                .map(({ teacher }) => teacher);
        },
        get filteredFiles() {
            return this.getFlatFiles()
                .filter(f => !this.filterBy.teacher || f.teacher_name === this.filterBy.teacher)
                .filter(f => !this.filterBy.subject || this.itemSubject(f) === this.filterBy.subject)
                // Lista piatta: criterio globale (default data piu recente prima),
                // senza-data in coda; a parita, tie-break docente/cartella/nome naturale.
                .sort((a, b) => {
                    const byCriterion = this.compareFiles(a, b);
                    if (byCriterion) return byCriterion;
                    if (a._teacherIdx !== b._teacherIdx) return a._teacherIdx - b._teacherIdx;
                    if (a._folderIdx !== b._folderIdx) return a._folderIdx - b._folderIdx;
                    return (a.name || '').localeCompare(b.name || '', undefined, { numeric: true });
                });
        },
        subjectCategory(item) {
            // Compat: la categoria storica da estensione non e piu la chiave materia;
            // resta solo per eventuali riferimenti residui, delega a itemSubject.
            return this.itemSubject(item);
        },
        compareFiles(a, b) {
            if (this.sortBy === 'name') return (a.name || '').localeCompare(b.name || '', undefined, { numeric: true });
            const da = a.share_dt || a.created_at || '';
            const db = b.share_dt || b.created_at || '';
            if (!da && !db) return 0;
            if (!da) return 1; // senza data sempre in coda, in entrambe le direzioni
            if (!db) return -1;
            return this.sortBy === 'date_asc' ? da.localeCompare(db) : db.localeCompare(da);
        },
        // Contenuti di una cartella (vista cartelle): stesso filtro materia e
        // stesso ordinamento della vista lista, prima ignorati qui.
        sortedContents(contents, subject) {
            return (contents || [])
                .filter(c => !this.filterBy.subject || (subject || this.itemSubject(c)) === this.filterBy.subject)
                .sort((a, b) => this.compareFiles(a, b));
        },
        // Download/anteprima: l'endpoint item vuole contentId (verificato sui dati
        // reali: stesso elemento, contentId -> 200 PDF, objectId -> 404).
        itemDownloadId(item) {
            return item?.id ?? item?.object_id;
        },
        viewBtnCls(view) {
            const base = 'inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg transition-colors';
            if (this.view === view) {
                return base + ' bg-primary-600 text-white dark:bg-primary-900/30';
            }
            return base + ' text-slate-600 dark:text-slate-300 hover:bg-neutral-100 dark:hover:bg-neutral-800';
        },
        setView(view) {
            this.view = view;
        },
        toggleFolder(teacherId, folderName) {
            const key = teacherId + '|' + folderName;
            if (this.expandedFolders.has(key)) {
                this.expandedFolders.delete(key);
            } else {
                this.expandedFolders.add(key);
            }
        },
        isFolderExpanded(teacherId, folderName) {
            return this.expandedFolders.has(teacherId + '|' + folderName);
        },
        getFlatFiles() {
            const files = [];
            this.teachers.forEach((teacher, teacherIdx) => {
                (teacher.folders || []).forEach((folder, folderIdx) => {
                    for (const item of (folder.contents || [])) {
                        files.push({ ...item, teacher_name: teacher.teacher_name, subject: teacher.subject || null, folder_name: folder.name, _teacherIdx: teacherIdx, _folderIdx: folderIdx });
                    }
                });
            });
            return files;
        },
        preview: { visible: false, loading: false, error: '', item: null, kind: 'none', src: '', text: '' },
        previewTimers: [],
        async init() {
            await this.load();
        },
        async load() {
            this.loading = true;
            this.error = '';
            try {
                const response = await fetch(CM_BASE + '/api/classeviva/didactics', { credentials: 'include' });
                if (response.status === 401) {
                    window.location.assign(CM_BASE + '/login');
                    return;
                }
                const data = await response.json();
                if (!response.ok) {
                    this.error = data.message || 'Errore nel caricamento dei materiali';
                    return;
                }
                this.teachers = Array.isArray(data) ? data : [];
            } catch (e) {
                this.error = 'Errore nel caricamento dei materiali';
                console.error('Errore caricamento materiali:', e);
            } finally {
                this.loading = false;
            }
        },
        getExt(name) {
            if (!name) return '';
            const i = name.lastIndexOf('.');
            return i > 0 ? name.slice(i + 1).toLowerCase() : '';
        },
        itemIcon(item) {
            if (!item) return 'fa-file';
            if (item.type === 'link') return 'fa-link';
            const ext = this.getExt(item.name);
            const map = {
                pdf: 'fa-file-pdf',
                doc: 'fa-file-word', docx: 'fa-file-word',
                xls: 'fa-file-excel', xlsx: 'fa-file-excel',
                ppt: 'fa-file-powerpoint', pptx: 'fa-file-powerpoint',
                png: 'fa-file-image', jpg: 'fa-file-image', jpeg: 'fa-file-image', gif: 'fa-file-image', webp: 'fa-file-image', svg: 'fa-file-image',
                heic: 'fa-file-image', heif: 'fa-file-image', avif: 'fa-file-image', bmp: 'fa-file-image', tiff: 'fa-file-image', tif: 'fa-file-image',
                mp4: 'fa-file-video', mov: 'fa-file-video', avi: 'fa-file-video', webm: 'fa-file-video', mkv: 'fa-file-video', m4v: 'fa-file-video',
                mp3: 'fa-file-audio', wav: 'fa-file-audio', ogg: 'fa-file-audio', m4a: 'fa-file-audio', flac: 'fa-file-audio', aac: 'fa-file-audio',
                zip: 'fa-file-zipper', rar: 'fa-file-zipper', '7z': 'fa-file-zipper', tar: 'fa-file-zipper', gz: 'fa-file-zipper',
                txt: 'fa-file-lines', md: 'fa-file-lines', csv: 'fa-file-lines', log: 'fa-file-lines',
                html: 'fa-file-code', css: 'fa-file-code', js: 'fa-file-code', json: 'fa-file-code', xml: 'fa-file-code'
            };
            return map[ext] || 'fa-file';
        },
        previewKind(item) {
            const ext = this.getExt(item.name);
            if (ext === 'pdf') return 'pdf';
            if (['png','jpg','jpeg','gif','webp','svg','bmp','heic','heif','avif','tiff','tif'].includes(ext)) return 'image';
            if (['mp4','mov','webm','avi','mkv','m4v'].includes(ext)) return 'video';
            if (['mp3','wav','ogg','m4a','flac','aac'].includes(ext)) return 'audio';
            if (['txt','md','html','css','js','csv','log','json','xml'].includes(ext)) return 'text';
            return 'other';
        },
        async openPreview(item) {
            this.closePreview();
            this.preview = {
                visible: true, loading: true, error: '', item, kind: 'other',
                src: '', text: ''
            };
            try {
                const response = await fetch(CM_BASE + '/api/classeviva/didactics/' + this.itemDownloadId(item) + '/download', { credentials: 'include' });
                if (!response.ok) throw new Error('Anteprima non disponibile');
                const blob = await response.blob();
                // Il nome del materiale può non avere estensione: il tipo si
                // rileva dal Content-Type della risposta, con il nome come fallback.
                const kind = this.previewKindFromMime(blob.type) || this.previewKind(item);
                const objectUrl = URL.createObjectURL(blob);
                this.preview.src = objectUrl;
                this.preview.kind = kind;
                this.previewTimers.push(setTimeout(() => URL.revokeObjectURL(objectUrl), 10 * 60 * 1000));
                if (kind === 'text') {
                    this.preview.text = await blob.text();
                }
            } catch (e) {
                this.preview.error = 'Impossibile caricare l\'anteprima. Prova a scaricare il file.';
                console.error('Errore anteprima:', e);
            } finally {
                this.preview.loading = false;
            }
        },
        previewKindFromMime(mime) {
            if (!mime) return null;
            if (mime === 'application/pdf') return 'pdf';
            if (mime.startsWith('image/')) return 'image';
            if (mime.startsWith('video/')) return 'video';
            if (mime.startsWith('audio/')) return 'audio';
            if (['text/plain','text/markdown','text/csv','text/html','text/xml','application/json','application/xml','application/javascript'].includes(mime)) return 'text';
            return null;
        },
        closePreview() {
            if (!this.preview.visible) return;
            this.previewTimers.forEach(clearTimeout);
            this.previewTimers = [];
            if (this.preview.src) URL.revokeObjectURL(this.preview.src);
            this.preview = { visible: false, loading: false, error: '', item: null, kind: 'none', src: '', text: '' };
        },
        badgeCls(item) {
            const neutral = 'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-400';
            if (!item || item.type === 'link') return neutral;
            const ext = this.getExt(item.name);
            if (ext === 'pdf') return 'bg-red-100 text-red-600 dark:bg-red-950 dark:text-red-400';
            if (ext === 'doc' || ext === 'docx') return 'bg-blue-100 text-blue-600 dark:bg-blue-950 dark:text-blue-400';
            if (ext === 'xls' || ext === 'xlsx') return 'bg-green-100 text-green-600 dark:bg-green-900 dark:text-green-400';
            if (ext === 'ppt' || ext === 'pptx') return 'bg-amber-100 text-amber-600 dark:bg-amber-950 dark:text-amber-400';
            if (['png','jpg','jpeg','gif','webp','svg','bmp','heic','heif','avif','tiff','tif'].includes(ext)) return 'bg-primary-100 text-primary-600 dark:bg-primary-950 dark:text-primary-300';
            if (['mp4','mov','webm','avi','mkv','m4v'].includes(ext)) return 'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200';
            if (['mp3','wav','ogg','m4a','flac','aac'].includes(ext)) return 'bg-blush-100 text-blush-600 dark:bg-blush-950 dark:text-blush-200';
            if (['txt','md','html','css','js','csv','log','json','xml'].includes(ext)) return 'bg-sky-100 text-sky-900 dark:bg-sky-950 dark:text-sky-200';
            return neutral;
        },
        meta(item) {
            if (item.type === 'link') return 'Collegamento';
            const label = this.getExt(item.name) || 'File';
            if (item.share_dt) return label.toUpperCase() + ' • Condiviso: ' + this.formatDate(item.share_dt);
            return label.toUpperCase();
        },
        teacherItemCount(teacher) {
            let n = 0;
            for (const f of teacher.folders || []) n += (f.contents || []).length;
            return n;
        },
        formatDate(dateStr) {
            if (!dateStr) return '';
            const date = new Date(dateStr);
            return isNaN(date.getTime()) ? '' : date.toLocaleDateString('it-IT', { day: '2-digit', month: '2-digit', year: 'numeric' });
        }
    }
}
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/base.php';
