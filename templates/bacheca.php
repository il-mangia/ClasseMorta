<?php
$title = 'Bacheca - ClasseMorta';
$showHeader = true;
ob_start();
?>

<main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6" x-data="bacheca()">
<div class="mb-6 flex items-center gap-2">
    <a href="<?= e(url('/dashboard')) ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-slate-600 dark:text-neutral-300 hover:text-slate-900 dark:hover:text-white text-sm font-medium transition-colors">
        <i class="fas fa-arrow-left" aria-hidden="true"></i> Torna indietro
    </a>
</div>
<h1 class="text-2xl font-bold mb-6">Bacheca</h1>

<!-- Filtri circolari -->
<div class="mb-6 bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-4">
    <div class="cm-filters5">
        <label class="block text-sm">
            <span class="block mb-1 text-slate-500 dark:text-slate-400">Cerca (numero o titolo)</span>
            <input type="search" x-model="filters.q" placeholder="es. 343" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
        </label>
        <label class="block text-sm">
            <span class="block mb-1 text-slate-500 dark:text-slate-400">Dal</span>
            <input type="date" x-model="filters.from" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
        </label>
        <label class="block text-sm">
            <span class="block mb-1 text-slate-500 dark:text-slate-400">Al</span>
            <input type="date" x-model="filters.to" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
        </label>
        <label class="block text-sm">
            <span class="block mb-1 text-slate-500 dark:text-slate-400">Stato</span>
            <select x-model="filters.read" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                <option value="">Tutte</option>
                <option value="unread">Da leggere</option>
                <option value="read">Già lette</option>
            </select>
        </label>
        <div class="block text-sm">
            <span class="block mb-1 text-slate-500 dark:text-slate-400">Vista</span>
            <div class="flex gap-2">
                <button type="button" @click="setView('grid')" :aria-pressed="view === 'grid'" :class="view === 'grid' ? 'cm-view-active' : ''" class="inline-flex flex-1 items-center justify-center gap-2 px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-100 dark:bg-neutral-800 text-slate-700 dark:text-slate-300 text-sm hover:bg-neutral-200 dark:hover:bg-neutral-700 transition-colors">
                    <i class="fas fa-th" aria-hidden="true"></i> Griglia
                </button>
                <button type="button" @click="setView('list')" :aria-pressed="view === 'list'" :class="view === 'list' ? 'cm-view-active' : ''" class="inline-flex flex-1 items-center justify-center gap-2 px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-100 dark:bg-neutral-800 text-slate-700 dark:text-slate-300 text-sm hover:bg-neutral-200 dark:hover:bg-neutral-700 transition-colors">
                    <i class="fas fa-list" aria-hidden="true"></i> Lista
                </button>
            </div>
        </div>
    </div>
    <button type="button" x-show="filters.q || filters.from || filters.to || filters.read" @click="filters = { q: '', from: '', to: '', read: '' }" class="mt-3 text-xs font-medium text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors">
        <i class="fas fa-xmark" aria-hidden="true"></i> Azzera filtri
    </button>
</div>
<div class="grid grid-cols-1 gap-6">
    <!-- Circolari non lette -->
    <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-slate-500 dark:text-slate-400">Circolari nuove</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-white" x-text="unread_notices"></p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" x-show="unread_notices > 0" @click="confirmMarkAllAsRead()"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-700 dark:text-slate-300 text-xs font-medium hover:bg-neutral-50 dark:hover:bg-neutral-700 transition-colors"
                        title="Segna tutte come lette">
                    <i class="fas fa-check-double" aria-hidden="true"></i>
                    <span>Segna tutte lette</span>
                </button>
                <div class="w-12 h-12 rounded-xl bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center">
                    <svg class="w-6 h-6 text-primary-600 dark:text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                </div>
            </div>
        </div>
        <div class="px-6 py-4">
            <!-- Vista Griglia = più colonne (2 su tablet, 3 su desktop); Vista Lista = colonna unica. -->
            <!-- grid-cols-1 di base evita la colonna auto che sfora su mobile. -->
            <div class="grid gap-3" :class="view === 'list' ? 'grid-cols-1' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3'">
                <p x-show="!filtered(unread_list).length" class="text-sm text-center py-6 text-slate-500 dark:text-slate-400">Nessuna circolare trovata.</p>
                <template x-for="notice in currentPageItems(filtered(unread_list), unreadPage, perPage)" :key="notice.id">
                    <div class="flex items-center gap-3 p-3 rounded-lg bg-neutral-50 dark:bg-neutral-800/50">
                        <div class="w-3 h-3 rounded-full bg-red-500"></div>
                        <span class="flex-1 min-w-0 truncate text-sm font-medium cursor-pointer hover:underline" @click="viewNotice(notice)" x-text="notice.title"></span>
                        <span class="text-xs text-slate-400 dark:text-slate-500 shrink-0 whitespace-nowrap" x-text="formatDate(notice.date)"></span>
                        <div class="flex gap-2 shrink-0">
                            <button @click="viewNotice(notice)" class="p-1 rounded text-slate-400 hover:text-primary-600 dark:hover:text-primary-400" title="Visualizza PDF">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button @click="downloadNotice(notice.id, notice.evtCode || 'CF')" class="p-1 rounded text-slate-400 hover:text-primary-600 dark:hover:text-primary-400" title="Scarica PDF">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
            <nav x-show="pageCount(filtered(unread_list)) > 1" :aria-label="'Pagine delle circolari non lette'" class="mt-4 flex items-center justify-between gap-3 border-t border-neutral-200 dark:border-neutral-800 p-4 text-sm">
                <button type="button" x-show="unreadPage > 1" @click="prevPage('unread')" class="px-3 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium flex-none">&larr; Precedente</button>
                <span x-show="unreadPage === 1"></span>
                <div class="flex gap-1">
                    <button type="button" x-show="pageWindow('unread').start > 1" @click="jumpPrev('unread')" class="px-2 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium flex-none">&laquo;</button>
                    <template x-for="p in pageRange(unreadPage, pageCount(filtered(unread_list)))" :key="p">
                        <button type="button" @click="gotoPage('unread', p)" :class="p === unreadPage ? 'px-3 py-2 rounded-lg bg-blush-100 text-blush-800 font-medium text-sm dark:bg-blush-900 dark:text-blush-200 flex-none' : 'px-3 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium flex-none'" x-text="p"></button>
                    </template>
                    <button type="button" x-show="pageWindow('unread').end < pageWindow('unread').total" @click="jumpNext('unread')" class="px-2 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium flex-none">&raquo;</button>
                </div>
                <button type="button" x-show="unreadPage < pageCount(filtered(unread_list))" @click="nextPage('unread')" class="px-3 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium flex-none">Successiva &rarr;</button>
                <span x-show="unreadPage >= pageCount(filtered(unread_list))"></span>
            </nav>
        </div>
    </div>

    <!-- Tutte le circolari -->
    <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-slate-500 dark:text-slate-400">Tutte circolari</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-white" x-text="total_notices"></p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-neutral-100 dark:bg-neutral-800 flex items-center justify-center">
                <svg class="w-6 h-6 text-neutral-600 dark:text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
            </div>
        </div>
        <div class="px-6 py-4">
            <div class="grid gap-3" :class="view === 'list' ? 'grid-cols-1' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3'">
                <p x-show="!filtered(total_list).length" class="text-sm text-center py-6 text-slate-500 dark:text-slate-400">Nessuna circolare trovata.</p>
                <template x-for="notice in currentPageItems(filtered(total_list), totalPage, perPage)" :key="notice.id">
                    <div class="flex items-center gap-3 p-3 rounded-lg bg-neutral-50 dark:bg-neutral-800/50 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition-colors">
                        <div class="w-3 h-3 rounded-full" :class="notice.read ? 'bg-green-500' : 'bg-red-500'"></div>
                        <span class="flex-1 min-w-0 truncate text-sm font-medium cursor-pointer hover:underline" @click="viewNotice(notice)" x-text="notice.title"></span>
                        <span class="text-xs text-slate-400 dark:text-slate-500 shrink-0 whitespace-nowrap" x-text="formatDate(notice.date)"></span>
                        <div class="flex gap-2 shrink-0">
                            <button @click="viewNotice(notice)" class="p-1 rounded text-slate-400 hover:text-primary-600 dark:hover:text-primary-400" title="Visualizza PDF">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button @click="downloadNotice(notice.id, notice.evtCode || 'CF')" class="p-1 rounded text-slate-400 hover:text-primary-600 dark:hover:text-primary-400" title="Scarica PDF">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
            <nav x-show="pageCount(filtered(total_list)) > 1" :aria-label="'Pagine di tutte le circolari'" class="mt-4 flex items-center justify-between gap-3 border-t border-neutral-200 dark:border-neutral-800 p-4 text-sm">
                <button type="button" x-show="totalPage > 1" @click="prevPage('total')" class="px-3 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium flex-none">&larr; Precedente</button>
                <span x-show="totalPage === 1"></span>
                <div class="flex gap-1">
                    <button type="button" x-show="pageWindow('total').start > 1" @click="jumpPrev('total')" class="px-2 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium flex-none">&laquo;</button>
                    <template x-for="p in pageRange(totalPage, pageCount(filtered(total_list)))" :key="p">
                        <button type="button" @click="gotoPage('total', p)" :class="p === totalPage ? 'px-3 py-2 rounded-lg bg-blush-100 text-blush-800 font-medium text-sm dark:bg-blush-900 dark:text-blush-200 flex-none' : 'px-3 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium flex-none'" x-text="p"></button>
                    </template>
                    <button type="button" x-show="pageWindow('total').end < pageWindow('total').total" @click="jumpNext('total')" class="px-2 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium flex-none">&raquo;</button>
                </div>
                <button type="button" x-show="totalPage < pageCount(filtered(total_list))" @click="nextPage('total')" class="px-3 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium flex-none">Successiva &rarr;</button>
                <span x-show="totalPage >= pageCount(filtered(total_list))"></span>
            </nav>
        </div>
    </div>
</div>

<!-- Modal PDF Viewer (ripristinata, issue #38) -->
<div x-show="pdfViewer.visible" x-cloak @keydown.escape.window="closePDFViewer()"
     class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background: rgba(0,0,0,.6)">
    <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-lg w-full max-w-5xl overflow-hidden flex flex-col" style="height:min(calc(100vh - 2rem),900px)"
         @click.outside="closePDFViewer()">
        <div class="flex items-center gap-3 px-4 py-3 border-b border-neutral-200 dark:border-neutral-800 shrink-0">
            <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 bg-red-100 dark:bg-red-900">
                <i class="fas fa-file-pdf text-red-600 dark:text-red-400 text-lg"></i>
            </div>
            <p class="flex-1 min-w-0 text-sm font-medium text-slate-900 dark:text-white truncate" x-text="pdfViewer.title"></p>
            <button type="button" @click="closePDFViewer()"
                    class="w-8 h-8 rounded-full bg-neutral-100 dark:bg-neutral-800 text-slate-500 dark:text-slate-300 hover:bg-neutral-200 dark:hover:bg-neutral-700 transition-colors flex items-center justify-center"
                    aria-label="Chiudi">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <div class="p-4 text-center bg-neutral-50 dark:bg-neutral-800 flex-1 min-h-0 flex flex-col overflow-y-auto">
            <div x-show="pdfViewer.loading" class="text-sm text-slate-500 dark:text-slate-400 py-6">Caricamento...</div>
            <div x-show="!pdfViewer.loading && pdfViewer.error" class="text-sm text-red-600 dark:text-red-400 py-6" x-text="pdfViewer.error"></div>

            <template x-if="!pdfViewer.loading && pdfViewer.kind === 'text'">
                <div class="text-left text-sm text-slate-800 dark:text-slate-200 p-4 overflow-y-auto">
                    <p class="mb-2 text-xs text-slate-500 dark:text-slate-400" x-text="pdfViewer.date"></p>
                    <p class="whitespace-pre-line" x-text="pdfViewer.message || pdfViewer.title"></p>
                </div>
            </template>

            <template x-if="!pdfViewer.loading && !pdfViewer.error && pdfViewer.src && pdfViewer.kind !== 'text'">
                <iframe :src="pdfViewer.src" class="w-full flex-1 min-h-0 block" style="height:100%" title="Anteprima"></iframe>
            </template>

            <div x-show="!pdfViewer.loading && !pdfViewer.error && !pdfViewer.src && pdfViewer.kind !== 'text' && !pdfViewer.message" class="py-6">
                <p class="text-sm text-slate-500 dark:text-slate-400">Nessun allegato disponibile.</p>
            </div>
        </div>
        <div x-show="pdfViewer.has_attachment" class="px-4 py-3 border-t border-neutral-200 dark:border-neutral-800 flex shrink-0" style="justify-content:flex-end">
            <button @click="downloadNotice(pdfViewer.noticeId, pdfViewer.evtCode)"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary-600 text-white text-sm font-semibold hover:bg-primary-700 transition-colors">
                <i class="fas fa-download"></i> Scarica
            </button>
        </div>
    </div>
</div>
</main>

<!-- Avviso download circolare (dopo il modal: a pari z-index resta sopra) -->
<div class="fixed bottom-0 right-0 z-50 p-4 pointer-events-none" role="status" aria-live="polite">
    <div x-show="downloading" x-transition.opacity style="display: none" class="flex items-center gap-3 max-w-xs px-4 py-3 rounded-xl border border-neutral-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 shadow-lg">
        <i class="fas fa-download text-green-600 dark:text-green-400" aria-hidden="true"></i>
        <div class="min-w-0">
            <p class="text-sm font-semibold text-slate-900 dark:text-white">Download avviato</p>
            <p class="text-xs text-slate-500 dark:text-slate-400 truncate" x-text="downloading"></p>
        </div>
    </div>
</div>

<script nonce="<?= $nonce ?>">
function bacheca() {
    return {
        username: '',
        stats: { unread_notices: 0, total_notices: 0 },
        hourHandAngle: 0,
        minuteHandAngle: 0,
        secondHandAngle: 0,
        unread_notices: 0,
        total_notices: 0,
        unread_list: [],
        total_list: [],
        pdfViewerTimers: [],
        downloading: '',
        downloadTimer: null,
        filters: { q: '', from: '', to: '', read: '' },
        perPage: 12,
        unreadPage: 1,
        totalPage: 1,
        view: 'grid',
        pdfViewer: {
            visible: false,
            loading: false,
            error: '',
            src: '',
            title: '',
            message: '',
            date: '',
            noticeId: 0,
            evtCode: 'CF',
            kind: 'pdf',
            has_attachment: false
        },

        async init() {
            // Nuovi filtri/ricerca: si torna alla prima pagina per sezione.
            if (this.$watch) {
                this.$watch('filters', () => {
                    this.unreadPage = 1;
                    this.totalPage = 1;
                });
            }
            // Carica statistiche
            await this.loadStats();
        },

        /**
         * Estrae gli elementi per la pagina corrente
         * @param {Array} list - Lista filtrata
         * @param {number} page - Numero di pagina corrente
         * @param {number} perPage - Elementi per pagina
         * @returns {Array} Elementi della pagina corrente
         */
        currentPageItems(list, page, perPage) {
            const start = (page - 1) * perPage;
            return list.slice(start, start + perPage);
        },

        /**
         * Conta le pagine necessarie per una lista
         * @param {Array} list - Lista filtrata
         * @returns {number} Numero totale di pagine
         */
        pageCount(list) {
            return Math.ceil(list.length / this.perPage);
        },

        /**
         * Genera l'intervallo di numeri di pagina da mostrare
         * @param {number} current - Pagina corrente
         * @param {number} total - Totale pagine
         * @returns {Array<number>} Array di numeri di pagina
         */
        pageRange(current, total) {
            const visibleCount = 5;
            const half = Math.floor(visibleCount / 2);
            let start = Math.max(1, current - half);
            let end = Math.min(total, start + visibleCount - 1);
            if (end - start + 1 < visibleCount) {
                start = Math.max(1, end - visibleCount + 1);
            }
            const pages = [];
            for (let i = start; i <= end; i++) {
                pages.push(i);
            }
            return pages;
        },

        /**
         * Vai alla pagina precedente
         * @param {string} section - 'unread' o 'total'
         */
        prevPage(section) {
            if (section === 'unread' && this.unreadPage > 1) {
                this.unreadPage--;
            } else if (section === 'total' && this.totalPage > 1) {
                this.totalPage--;
            }
        },

        /**
         * Vai alla pagina successiva
         * @param {string} section - 'unread' o 'total'
         */
        nextPage(section) {
            const filteredList = section === 'unread' ? this.filtered(this.unread_list) : this.filtered(this.total_list);
            const count = this.pageCount(filteredList);
            if (section === 'unread' && this.unreadPage < count) {
                this.unreadPage++;
            } else if (section === 'total' && this.totalPage < count) {
                this.totalPage++;
            }
        },

        /**
         * Vai direttamente a una pagina specifica
         * @param {string} section - 'unread' o 'total'
         * @param {number} page - Numero di pagina
         */
        gotoPage(section, page) {
            const filteredList = section === 'unread' ? this.filtered(this.unread_list) : this.filtered(this.total_list);
            const maxPage = this.pageCount(filteredList);
            if (section === 'unread') {
                this.unreadPage = Math.min(Math.max(1, page), maxPage);
            } else if (section === 'total') {
                this.totalPage = Math.min(Math.max(1, page), maxPage);
            }
        },

        /**
         * Finestra di pagine corrente della sezione (come lezioni.php: start/end della finestra)
         * @param {string} section - 'unread' o 'total'
         * @returns {{start: number, end: number, total: number, page: number}}
         */
        pageWindow(section) {
            const list = section === 'unread' ? this.unread_list : this.total_list;
            const page = section === 'unread' ? this.unreadPage : this.totalPage;
            const total = this.pageCount(this.filtered(list));
            const range = this.pageRange(page, total);
            return { start: range[0], end: range[range.length - 1], total, page };
        },

        /**
         * Salta alla finestra precedente (pulsante «)
         * @param {string} section - 'unread' o 'total'
         */
        jumpPrev(section) {
            const w = this.pageWindow(section);
            this.gotoPage(section, Math.max(1, w.start - 5));
        },

        /**
         * Salta alla finestra successiva (pulsante »)
         * @param {string} section - 'unread' o 'total'
         */
        jumpNext(section) {
            const w = this.pageWindow(section);
            this.gotoPage(section, Math.min(w.total, w.end + 1));
        },

        setView(view) {
            this.view = view;
        },

        // Date come 'YYYY-MM-DD' (API e <input type="date">): il confronto tra stringhe basta
        filtered(list) {
            const q = this.filters.q.trim().toLowerCase();
            const { from, to, read } = this.filters;
            return list.filter(n =>
                (!q || (n.title || '').toLowerCase().includes(q) || String(n.number ?? '').includes(q))
                && (!from || (n.date && n.date >= from))
                && (!to || (n.date && n.date <= to))
                && (!read || n.read === (read === 'read'))
            );
        },

        formatDate(dateStr) {
            if (!dateStr) return '';
            return new Date(dateStr).toLocaleDateString('it-IT');
        },

        async loadStats() {
            try {
                const notices = await fetch(CM_BASE + '/api/classeviva/noticeboard', { credentials: 'include' }).then(r => r.json()).catch(() => []);
                this.total_list = notices;
                this.unread_list = notices.filter(n => !n.read);
                this.unread_notices = this.unread_list.length;
                this.total_notices = notices.length;
            } catch (e) {
                console.error('Errore caricamento bacheca');
            }
        },

        viewNotice(notice) {
            // Segna come letta immediatamente
            const read = this.markAsRead(notice.id, notice.evtCode || 'CF');

            const hasAttach = Boolean(notice.has_attachment || (notice.attachments && notice.attachments.length > 0));

            // Apri il visualizzatore
            this.pdfViewer = {
                visible: true,
                loading: hasAttach,
                error: '',
                src: '',
                title: notice.title || '',
                message: notice.message || '',
                date: notice.date || '',
                noticeId: notice.id,
                evtCode: notice.evtCode || 'CF',
                has_attachment: hasAttach,
                kind: hasAttach ? 'pdf' : 'text'
            };

            if (!hasAttach) {
                return;
            }

            // Carica il PDF solo dopo la lettura: prima ClasseViva nega l'allegato
            read.then(() => this.loadPDF(notice));
        },

        async loadPDF(notice) {
            try {
                const response = await fetch(CM_BASE + '/api/classeviva/noticeboard/' + notice.id + '/download?evtCode=' + (notice.evtCode || 'CF'), {
                    credentials: 'include'
                });
                if (!response.ok) {
                    // Se il caricamento fallisce, mostriamo il testo della comunicazione invece dell'errore (issue #48)
                    this.pdfViewer.kind = 'text';
                    this.pdfViewer.has_attachment = false;
                    this.pdfViewer.loading = false;
                    return;
                }
                const blob = await response.blob();
                // Aggiungiamo qui la logica corretta per determinare il kind dal MIME type del blob
                this.pdfViewer.kind = this.previewKindFromMime(blob.type);
                // Mai mostrare in iframe una pagina HTML/di blocco scambiata per allegato:
                // solo PDF/immagini sono visualizzabili qui, il resto ha messaggio + download.
                if (this.pdfViewer.kind !== 'pdf' && this.pdfViewer.kind !== 'image') {
                    this.pdfViewer.kind = 'text';
                    this.pdfViewer.has_attachment = false;
                    this.pdfViewer.loading = false;
                    return;
                }
                const objectUrl = URL.createObjectURL(blob);
                this.pdfViewer.src = objectUrl;
                this.pdfViewerTimers.push(setTimeout(() => URL.revokeObjectURL(objectUrl), 10 * 60 * 1000));
            } catch (e) {
                this.pdfViewer.kind = 'text';
                this.pdfViewer.has_attachment = false;
                console.error('Errore caricamento file');
            } finally {
                this.pdfViewer.loading = false;
            }
        },

        previewKindFromMime(mime) {
            if (!mime) return 'text'; // MIME ignoto: mai un iframe vuoto, si mostra il testo
            if (mime === 'application/pdf') return 'pdf';
            if (mime.startsWith('image/')) return 'image';
            if (mime.startsWith('video/')) return 'video';
            if (mime.startsWith('audio/')) return 'audio';
            if (['text/plain','text/markdown','text/csv','text/html','text/xml','application/json','application/xml','application/javascript'].includes(mime)) return 'text';
            return 'other';
        },

        closePDFViewer() {
            if (this.pdfViewer.src) {
                URL.revokeObjectURL(this.pdfViewer.src);
            }
            this.pdfViewerTimers.forEach(clearTimeout);
            this.pdfViewerTimers = [];
            this.pdfViewer = {
                visible: false,
                loading: false,
                error: '',
                src: '',
                title: '',
                message: '',
                date: '',
                noticeId: 0,
                evtCode: 'CF',
                kind: 'pdf',
                has_attachment: false
            };
        },

        async downloadNotice(id, evtCode = 'CF') {
            // ClasseViva nega l'allegato (404 "item must first be read") finché la circolare non è letta
            await this.markAsRead(id, evtCode);
            window.location.href = `${CM_BASE}/api/classeviva/noticeboard/${id}/download?evtCode=${evtCode}`;
            this.downloading = this.total_list.find(n => n.id === id)?.title || 'Circolare';
            clearTimeout(this.downloadTimer);
            this.downloadTimer = setTimeout(() => { this.downloading = ''; }, 4000);
        },

        async markAsRead(id, evtCode = 'CF') {
            try {
                const response = await fetch(CM_BASE + '/api/classeviva/noticeboard/read', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ notice_id: id, evt_code: evtCode, csrf: CM_CSRF_TOKEN })
                });
                if (!response.ok) return;
                const notice = this.total_list.find(n => n.id === id);
                if (notice) {
                    notice.read = true;
                    this.unread_list = this.total_list.filter(n => !n.read);
                    this.unread_notices = this.unread_list.length;
                }
            } catch (error) {
                console.error('Errore marcatura come letta');
            }
        },

        async confirmMarkAllAsRead() {
            if (!confirm('Sei sicuro di voler segnare tutte le circolari come lette?')) {
                return;
            }
            try {
                // In ClasseViva segnare come letta l'ultima circolare in ordine cronologico
                // marca come lette tutte le precedenti dello stesso tipo (evtCode).
                // Per sicurezza le marchiamo tutte via API se necessario, o ci affidiamo al comportamento dell'ultima.
                // L'API noticeboard/readmulti/.../101 usata dal client sembra suggerire che supporti la marcatura multipla.
                const unread = this.total_list.filter(n => !n.read);
                if (!unread.length) return;

                // Raggruppiamo per evtCode e prendiamo l'ID più alto (o eseguiamo per ognuna)
                // Per semplicità e affidabilità, dato che l'utente vuole "tutte", le cicliamo o usiamo l'ultima.
                // In ClasseMorta, markAsRead chiama l'API per una singola.
                for (const notice of unread) {
                    await fetch(CM_BASE + '/api/classeviva/noticeboard/read', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ notice_id: notice.id, evt_code: notice.evtCode || 'CF', csrf: CM_CSRF_TOKEN })
                    });
                    notice.read = true;
                }
                this.unread_list = this.total_list.filter(n => !n.read);
                this.unread_notices = this.unread_list.length;
            } catch (error) {
                console.error('Errore marcatura tutte come lette');
            }
        },

        async logout() {
            const response = await fetch(CM_BASE + '/api/auth/logout', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ csrf: CM_CSRF_TOKEN })
            });
            if (!response.ok) {
                console.error('Logout fallito:', response.status);
            }
            window.location.href = CM_BASE + '/login';
        }
    }
}
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/base.php';
