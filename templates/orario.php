<?php
$title = 'Orario - ClasseMorta';
$showHeader = true;

$timetableDays = $timetable['days'] ?? [];
$columns = $timetable['columns'] ?? [];
$lastDay = $timetableDays ? (int) end(array_column($timetableDays, 'day')) : 0;
// Glow sulla cella della lezione in corso oggi: ora corrente in minuti e
// indice della colonna di oggi (0-4 = Lun-Ven; sabato/domenica: nessun glow).
$nowMin = (int) date('G') * 60 + (int) date('i');
$todayIdx = (int) date('N') - 1;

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
            <i class="fas fa-school text-xl text-primary-700 dark:text-primary-300"></i>
        </div>
        <div class="min-w-0">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Orario Scolastico</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                <?php if (!empty($class)): ?>Classe <?= e($class) ?><?php else: ?>Distribuzione settimanale delle lezioni<?php endif; ?>
            </p>
        </div>
    </div>

    <?php if ($error): ?>
    <div class="bg-red-50 dark:bg-red-950 border border-red-200 rounded-xl p-8 text-center">
        <i class="fas fa-triangle-exclamation text-2xl text-red-600 dark:text-red-400"></i>
        <p class="mt-3 font-medium text-red-700 dark:text-red-400"><?= e($error_message ?? 'Errore nel caricamento dell\'orario') ?></p>
    </div>
    <?php elseif (!$has_timetable): ?>
    <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-8 text-center">
        <div class="w-12 h-12 rounded-full bg-neutral-100 dark:bg-neutral-800 flex items-center justify-center mx-auto">
            <i class="fas fa-hourglass-half text-2xl text-neutral-600 dark:text-neutral-400"></i>
        </div>
        <p class="mt-4 font-semibold text-slate-900 dark:text-white">Nessun orario disponibile</p>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">L'orario verrà generato automaticamente dal prossimo accesso a ClasseViva.</p>
    </div>
    <?php else: ?>
    <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-neutral-50 dark:bg-neutral-800/50 border-b border-neutral-200 dark:border-neutral-800">
                        <th class="px-4 py-3 text-left font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-xs w-16 border-r border-neutral-200 dark:border-neutral-800">Ora</th>
                        <?php foreach ($columns as $col): ?>
                        <th class="px-3 py-3 text-center font-semibold text-slate-700 dark:text-slate-200 text-sm border-r last:border-r-0 border-neutral-200 dark:border-neutral-800">
                            <?= e($col) ?>
                        </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($timetableDays as $lessonRow): ?>
                    <?php $isLastRow = ((int) $lessonRow['day'] === $lastDay); ?>
                    <tr class="<?= $isLastRow ? '' : 'border-b border-neutral-200 dark:border-neutral-800' ?>">
                        <td class="px-4 py-3 border-r border-neutral-200 dark:border-neutral-800">
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-neutral-100 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-400 text-xs font-semibold">
                                <?= (int) ($lessonRow['day'] ?? 0) ?>
                            </span>
                        </td>
                        <?php $colIdx = 0; foreach ($lessonRow['lessons'] ?? [] as $lesson): ?>
                        <?php
                            // Lezione in corso in questa cella? (glow)
                            $active = false;
                            if (!empty($lesson['subject']) && $colIdx === $todayIdx && $colIdx >= 0 && $colIdx < count($columns)) {
                                if (preg_match('/^(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})$/', (string) ($lesson['time'] ?? ''), $m) === 1) {
                                    $s = ((int) $m[1]) * 60 + (int) $m[2];
                                    $e = ((int) $m[3]) * 60 + (int) $m[4];
                                    $active = ($nowMin >= $s) && ($nowMin < $e);
                                }
                            }
                        ?>
                        <td class="px-3 py-3 text-center border-r last:border-r-0 border-neutral-200 dark:border-neutral-800<?php if ($active): ?> ring shadow-lg bg-primary-50 dark:bg-primary-900/30<?php endif; ?>">
                            <?php if (!empty($lesson['subject'])): ?>
                                <p class="font-semibold text-slate-900 dark:text-white leading-tight"><?= e($lesson['subject']) ?></p>
                            <?php else: ?>
                                <span class="text-slate-400 dark:text-slate-500">—</span>
                            <?php endif; ?>
                            <?php if (!empty($lesson['subject']) && !empty($lesson['time'])): ?>
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1 whitespace-nowrap"><i class="fas fa-clock mr-1" aria-hidden="true"></i><?= e($lesson['time']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($lesson['subject']) && !empty($lesson['aula'])): ?>
                            <p class="text-xs text-slate-400 dark:text-slate-500 mt-1"><i class="fas fa-location-dot mr-1" aria-hidden="true"></i><?= e($lesson['aula']) ?></p>
                            <?php endif; ?>
                        </td>
                        <?php $colIdx++; endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</main>

<?php
$content = ob_get_clean();
require __DIR__ . '/base.php';
