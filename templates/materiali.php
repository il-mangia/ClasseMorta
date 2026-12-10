<?php
$title = 'Materiali - ClasseMorta';
$showHeader = true;
ob_start();
?>

<div class="min-h-screen bg-blush-50 dark:bg-blush-950" x-data="materialiPage()">
    <main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-slate-900 dark:text-white">Materiali Didattici</h2>
            <p class="text-slate-500 dark:text-slate-400 mt-1">I file caricati dai tuoi docenti, ordinati per docente e cartella</p>
        </div>

        <div x-show="loading" class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-8 text-center">
            <svg class="animate-spin h-8 w-8 mx-auto text-primary-600" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <p class="mt-2 text-slate-500 dark:text-slate-400">Caricamento materiali...</p>
        </div>

        <div x-show="!loading && error" class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-900 rounded-xl p-6 text-center">
            <p class="text-red-700 dark:text-red-300 font-medium" x-text="error"></p>
        </div>

        <div x-show="!loading && !error && teachers.length === 0" class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-900 rounded-xl p-6 text-center">
            <p class="text-yellow-700 dark:text-yellow-300 font-medium">Nessun materiale disponibile</p>
            <p class="text-yellow-600 dark:text-yellow-400 text-sm mt-1">I materiali vengono caricati dai docenti su ClasseViva.</p>
        </div>

        <div x-show="!loading && !error && teachers.length > 0" class="space-y-6">
            <template x-for="teacher in teachers" :key="teacher.teacher_name">
                <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 overflow-hidden">
                    <div class="px-5 py-3 bg-neutral-50 dark:bg-neutral-800/50 border-b border-neutral-200 dark:border-neutral-800">
                        <h3 class="font-semibold text-slate-900 dark:text-white" x-text="teacher.teacher_name || 'Docente'"></h3>
                    </div>
                    <div class="p-5 space-y-5">
                        <template x-for="folder in teacher.folders" :key="folder.name || ''">
                            <div>
                                <h4 class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2" x-text="folder.name || 'Materiali'"></h4>
                                <ul class="divide-y divide-neutral-200 dark:divide-neutral-800">
                                    <template x-for="item in folder.contents" :key="item.id">
                                        <li class="flex items-center justify-between gap-3 py-2.5">
                                            <div class="min-w-0">
                                                <p class="text-sm font-medium text-slate-900 dark:text-white truncate" x-text="item.name || ('Materiale ' + item.id)"></p>
                                                <p class="text-xs text-slate-500 dark:text-slate-400" x-text="item.type === 'link' ? 'Collegamento' : (item.share_dt ? 'Condiviso: ' + formatDate(item.share_dt) : 'File')"></p>
                                            </div>
                                            <a x-show="item.type !== 'link'"
                                               :href="CM_BASE + '/api/classeviva/didactics/' + item.id + '/download'"
                                               target="_blank" rel="noopener"
                                               class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-lg bg-neutral-100 dark:bg-neutral-800 text-slate-700 dark:text-slate-300 hover:bg-neutral-200 dark:hover:bg-neutral-700 transition-colors">
                                                <i class="fas fa-download"></i> Scarica
                                            </a>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </main>
</div>

<script nonce="<?= $nonce ?>">
function materialiPage() {
    return {
        teachers: [],
        loading: true,
        error: '',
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
