<?php
$title = 'Formazione Sicurezza - ClasseMorta';
$showHeader = true;
ob_start();
?>
<style>
[x-cloak] { display: none !important; }
</style>
<div class="min-h-screen bg-blush-50 dark:bg-blush-950" x-data="sicurezzaPage()">
    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="mb-6 flex items-center gap-2">
            <a href="<?= e(url('/dashboard')) ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 shadow-sm text-sm font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-primary-500">
                <i class="fas fa-arrow-left" aria-hidden="true"></i> Torna indietro
            </a>
        </div>

        <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-8">
            <h2 class="text-2xl font-bold text-slate-900 dark:text-white mb-6">Formazione sulla Sicurezza</h2>

            <div class="space-y-4">
                <!-- Sezione Corsi Attivi -->
                <div>
                    <h3 class="text-lg font-semibold text-slate-700 dark:text-slate-300 border-b border-neutral-200 dark:border-neutral-800 pb-3 mb-4">Corsi Attivi</h3>
                    <div x-show="loading" class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-6 text-center">
                        <svg class="animate-spin h-6 w-6 mx-auto text-primary-600 dark:text-primary-400" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Caricamento corsi...</p>
                    </div>
                    <div x-show="!loading && corsi.length === 0" class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-6 text-center">
                        <p class="text-slate-500 dark:text-slate-400">Nessun corso di formazione sicurezza attivo</p>
                    </div>
                    <div x-show="!loading && corsi.length > 0" class="space-y-3">
                        <template x-for="corso in corsi" :key="corso.id">
                            <div class="p-4 rounded-lg border-l-4 border-primary-500 dark:border-primary-400 bg-white dark:bg-neutral-800/50 hover:bg-neutral-50 dark:hover:bg-neutral-800 transition-colors">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <h4 class="font-medium text-slate-900 dark:text-white truncate" x-text="corso.titolo"></h4>
                                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1" x-text="corso.descrizione"></p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-medium text-primary-600 dark:text-primary-300" x-text="corso.stato"></span>
                                        <span class="text-xs text-slate-400 dark:text-slate-500" x-text="corso.data_scadenza ? 'Scade: ' + corso.data_scadenza : ''"></span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Sezione Storico Corsi -->
                <div>
                    <h3 class="text-lg font-semibold text-slate-700 dark:text-slate-300 border-b border-neutral-200 dark:border-neutral-800 pb-3 mb-4">Storico Corsi</h3>
                    <div x-show="loadingStorico" class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-6 text-center">
                        <svg class="animate-spin h-6 w-6 mx-auto text-primary-600 dark:text-primary-400" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Caricamento storico...</p>
                    </div>
                    <div x-show="!loadingStorico && storico.length === 0" class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-6 text-center">
                        <p class="text-slate-500 dark:text-slate-400">Nessun corso storico disponibile</p>
                    </div>
                    <div x-show="!loadingStorico && storico.length > 0" class="space-y-2">
                        <template x-for="corso in storico" :key="corso.id">
                            <div class="p-3 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800/50 text-sm">
                                <p class="text-slate-600 dark:text-slate-400" x-text="corso.titolo"></p>
                                <p class="text-xs text-slate-500 dark:text-slate-400" x-text="corso.data_fine ? 'Terminato: ' + corso.data_fine : 'In corso'"></p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script nonce="<?= $nonce ?>">
function sicurezzaPage() {
    return {
        corsi: [],
        storico: [],
        loading: true,
        loadingStorico: true,

        async init() {
            await Promise.all([this.loadCorsi(), this.loadStorico()]);
            this.loading = false;
            this.loadingStorico = false;
        },

        async loadCorsi() {
            try {
                const response = await fetch(CM_BASE + '/api/classeviva/didactics', { credentials: 'include' });
                if (response.status === 401) {
                    window.location.assign(CM_BASE + '/login');
                    return;
                }
                const data = await response.json();
                // Filtra i materiali per quelli di tipo "sicurezza" o con titolo che contiene sicurezza
                if (Array.isArray(data)) {
                    this.corsi = data.filter(item => {
                        const titolo = (item.title || '').toLowerCase();
                        const nome = (item.name || '').toLowerCase();
                        return titolo.includes('sicurezza') || nome.includes('sicurezza');
                    });
                }
            } catch (e) {
                console.error('Errore caricamento corsi sicurezza:', e);
            }
        },

        async loadStorico() {
            try {
                const response = await fetch(CM_BASE + '/api/classeviva/didactics', { credentials: 'include' });
                if (response.status === 401) {
                    window.location.assign(CM_BASE + '/login');
                    return;
                }
                const data = await response.json();
                if (Array.isArray(data)) {
                    this.storico = data.filter(item => {
                        const titolo = (item.title || '').toLowerCase();
                        const nome = (item.name || '').toLowerCase();
                        return titolo.includes('sicurezza') || nome.includes('sicurezza');
                    });
                }
            } catch (e) {
                console.error('Errore caricamento storico corsi sicurezza:', e);
            }
        }
    }
}
</script>
<?php
$content = ob_get_clean();
require __DIR__ . '/base.php';