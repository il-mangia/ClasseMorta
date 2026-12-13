<?php
$title = 'Impostazioni - ClasseMorta';
$showHeader = true;
ob_start();
?>
<div class="min-h-screen bg-blush-50 dark:bg-blush-950" x-data="impostazioniPage()">
    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="mb-6 flex items-center gap-2">
            <a href="<?= e(url('/dashboard')) ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 shadow-sm text-sm font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-primary-500">
                <i class="fas fa-arrow-left" aria-hidden="true"></i> Torna indietro
            </a>
        </div>
        <div class="flex items-center gap-3 mb-6">
            <div class="w-12 h-12 rounded-xl bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center shrink-0">
                <i class="fas fa-gear text-xl text-primary-700 dark:text-primary-300"></i>
            </div>
            <div class="min-w-0">
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Impostazioni</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Le preferenze facoltative sono associate a un codice dell’utenza, senza un profilo locale permanente.</p>
            </div>
        </div>

        <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-6 space-y-6" x-show="!loading" x-cloak>
            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-200" for="pref-theme">Tema</label>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Automatico segue l'impostazione di sistema.</p>
                <select id="pref-theme" x-model="prefs.theme" @change="save('theme')"
                        class="mt-2 w-full sm:w-64 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-2 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <option value="auto">Automatico (sistema)</option>
                    <option value="light">Chiaro</option>
                    <option value="dark">Scuro</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-200" for="pref-clock">Orologio in dashboard</label>
                <select id="pref-clock" x-model="prefs.clock" @change="save('clock')"
                        class="mt-2 w-full sm:w-64 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-2 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <option value="analog">Analogico</option>
                    <option value="digital">Digitale</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-200" for="pref-media">Media da mostrare in dashboard</label>
                <select id="pref-media" x-model="prefs.media" @change="save('media')"
                        class="mt-2 w-full sm:w-64 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3 py-2 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <option value="votes">Media voti (generale)</option>
                    <option value="subjects">Media materie (per materia)</option>
                </select>
            </div>

            <button type="button" @click="resetPreferences()" class="rounded-lg border px-3 py-2 text-sm font-semibold">Ripristina e cancella preferenze</button>
            <p class="text-xs text-slate-500">Scadenza: 12 mesi dall’ultimo salvataggio della singola preferenza.</p>
            <?php if (db_sql_enabled()): ?>
            <button type="button" @click="resetTodos()" class="rounded-lg border px-3 py-2 text-sm font-semibold">Cancella tutti i promemoria personali</button>
            <?php endif; ?>
            <p x-show="status" class="text-sm text-green-600 dark:text-green-400" x-text="status"></p>
            <p x-show="error" class="text-sm text-red-600 dark:text-red-400" x-text="error"></p>
        </div>

        <div x-show="loading" class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-8 text-center">
            <p class="text-sm text-slate-500 dark:text-slate-400">Caricamento impostazioni...</p>
        </div>
    </main>
</div>

<script nonce="<?= e($nonce) ?>">
function impostazioniPage() {
    return {
        prefs: { theme: 'auto', clock: 'analog', media: 'votes' },
        loading: true,
        status: '',
        error: '',

        async init() {
            try {
                const r = await fetch(CM_BASE + '/api/preferences', { credentials: 'include' });
                if (r.ok) {
                    const saved = await r.json();
                    this.prefs = { ...this.prefs, ...saved };
                }
            } catch (e) {
                // Preferenze non caricate: restano i default, la pagina resta usabile.
            }
            this.loading = false;
        },

        async save(key) {
            this.status = '';
            this.error = '';
            try {
                const r = await fetch(CM_BASE + '/api/preferences', {
                    method: 'POST',
                    credentials: 'include',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ key, value: this.prefs[key] }),
                });
                if (!r.ok) throw new Error('Salvataggio non riuscito');
                this.status = 'Impostazioni salvate.';
                if (key === 'theme') this.applyTheme();
            } catch (e) {
                this.error = 'Impossibile salvare le impostazioni. Riprova.';
            }
        },

        async resetTodos() {
            if (!confirm("Cancellare tutti i tuoi promemoria?")) return;
            try {
                const r = await fetch(CM_BASE + "/api/todos", {method:"DELETE",credentials:"include"});
                if (!r.ok) throw new Error();
                this.status="Promemoria cancellati."; this.error="";
            } catch { this.error="Impossibile cancellare i promemoria."; }
        },
        async resetPreferences() {
            try {
                const r = await fetch(CM_BASE + '/api/preferences', {method: 'DELETE', credentials: 'include'});
                if (!r.ok) throw new Error();
                this.prefs = { theme:'auto', clock:'analog', media:'votes' };
                this.applyTheme();
                this.status = 'Preferenze cancellate.';
                this.error = '';
            } catch { this.error = 'Cancellazione non riuscita.'; }
        },
        applyTheme() {
            const dark = this.prefs.theme === 'dark'
                || (this.prefs.theme === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);
        },
    };
}
</script>
<?php
$content = ob_get_clean();
require __DIR__ . '/base.php';
