<?php
$title = 'Scrutini - ClasseMorta';
$showHeader = true;
ob_start();
?>

<main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="mb-6 flex items-center gap-2">
        <a href="<?= e(url('/dashboard')) ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 shadow-sm text-sm font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-primary-500">
            <i class="fas fa-arrow-left" aria-hidden="true"></i> Torna indietro
        </a>
    </div>
    <div class="flex items-center gap-3 mb-6">
        <div class="w-12 h-12 rounded-xl bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center shrink-0">
            <i class="fas fa-vote-city text-xl text-primary-700 dark:text-primary-300"></i>
        </div>
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Scrutini</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Risultati e voti dei test di valutazione
            </p>
        </div>
    </div>

    <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-8 text-center">
        <div class="w-16 h-16 rounded-full bg-neutral-100 dark:bg-neutral-800 flex items-center justify-center mx-auto">
            <i class="fas fa-pen-fancy text-2xl text-neutral-600 dark:text-neutral-400"></i>
        </div>
        <p class="mt-4 font-semibold text-slate-900 dark:text-white">Pagina in sviluppo</p>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1 max-w-md mx-auto">
            Qui verranno visualizzati i risultati dei test, le valutazioni e gli scrutini delle prove di ammissione.
        </p>
    </div>
</main>

<?php
$content = ob_get_clean();
require __DIR__ . '/base.php';
