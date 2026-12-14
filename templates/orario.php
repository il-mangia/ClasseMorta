<?php
$title = 'Orario - ClasseMorta';
$showHeader = true;

$timetableDays = $timetable['days'] ?? [];
$columns = $timetable['columns'] ?? [];
$lastDay = $timetableDays ? (int) end(array_column($timetableDays, 'day')) : 0;

ob_start();
?>

<main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="mb-6 flex items-center gap-2">
        <a href="<?= e(url('/dashboard')) ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-slate-600 dark:text-neutral-300 hover:text-slate-900 dark:hover:text-white text-sm font-medium transition-colors">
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
                        <?php $colIdx = 0; foreach ($columns as $col): ?>
                        <th class="px-3 py-3 text-center font-semibold text-slate-700 dark:text-slate-200 text-sm border-r last:border-r-0 border-neutral-200 dark:border-neutral-800 transition-colors" data-daycol="<?= $colIdx ?>">
                            <?= e($col) ?>
                        </th>
                        <?php $colIdx++; endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($timetableDays as $lessonRow): ?>
                    <?php
                    $isLastRow = ((int) $lessonRow['day'] === $lastDay);
                    $dayNum = (int) $lessonRow['day'];
                    // Indicazioni visive per pause/ricreazione ITTS
                    // Ora 1: ricreazione mattina, Ora 4: ricreazione pomeriggio
                    // Ora 6: ricreazione (fine giornata), Ora 7: pranzo
                    $isBreakRow = ($dayNum === 1 || $dayNum === 4 || $dayNum === 6);
                    $isLunchRow = ($dayNum === 7);
                    $rowClasses = [];
                    if ($isBreakRow) { $rowClasses[] = 'bg-amber-50'; $rowClasses[] = 'dark:bg-amber-900/20'; }
                    if ($isLunchRow) { $rowClasses[] = 'bg-green-50'; $rowClasses[] = 'dark:bg-green-900/20'; }
                    ?>
                    <tr class="<?= $isLastRow ? '' : 'border-b border-neutral-200 dark:border-neutral-800' ?> <?= implode(' ', $rowClasses) ?>">
                        <td class="px-4 py-3 border-r border-neutral-200 dark:border-neutral-800">
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-neutral-100 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-400 text-xs font-semibold">
                                <?= (int) ($lessonRow['day'] ?? 0) ?>
                            </span>
                        </td>
                        <?php $colIdx = 0; foreach ($lessonRow['lessons'] ?? [] as $lesson): ?>
                        <?php
                            // Solo le lezioni con orario valido possono risultare "in corso" (vedi script sotto)
                            $start = (int) ($lesson['start'] ?? 0);
                            $end = (int) ($lesson['end'] ?? 0);
                            $timed = !empty($lesson['subject']) && $start > 0 && $end > $start;
                        ?>
                        <td class="px-3 py-3 text-center border-r last:border-r-0 border-neutral-200 dark:border-neutral-800"<?php if ($timed): ?> data-day="<?= $colIdx ?>" data-start="<?= $start ?>" data-end="<?= $end ?>"<?php endif; ?>>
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
    <script nonce="<?= $nonce ?>">
    // Evidenzia la lezione in corso con l'ora italiana (anche se il dispositivo ha un altro fuso) e si aggiorna da sola.
    function cmHighlightNow() {
        const p = Object.fromEntries(new Intl.DateTimeFormat('en-US', {
            timeZone: 'Europe/Rome', weekday: 'short', hour: '2-digit', minute: '2-digit', hourCycle: 'h23'
        }).formatToParts(new Date()).map(x => [x.type, x.value]));
        const day = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].indexOf(p.weekday); // 0 = Lunedì, come le colonne
        const now = Number(p.hour) * 60 + Number(p.minute);
        let hasCurrentLesson = false;
        let currentLessonRow = null;
        document.querySelectorAll('td[data-start]').forEach(td => {
            const on = Number(td.dataset.day) === day && now >= Number(td.dataset.start) && now < Number(td.dataset.end);
            td.classList.toggle('cm-now', on);
            on ? td.setAttribute('aria-current', 'time') : td.removeAttribute('aria-current');
            if (on) {
                hasCurrentLesson = true;
                currentLessonRow = td.closest('tr');
            }
        });
        // Evidenzia tutta la riga della lezione in corso
        document.querySelectorAll('tbody tr').forEach(tr => {
            tr.classList.toggle('cm-now-row', tr === currentLessonRow);
        });
        // Segna anche la colonna dell'oggi nell'intestazione (solo nei giorni feriali 0-4).
        document.querySelectorAll('th[data-daycol]').forEach(th => {
            th.classList.toggle('cm-now-day', Number(th.dataset.daycol) === day);
        });
    }
    cmHighlightNow();
    setInterval(cmHighlightNow, 30000);
    </script>
    <?php endif; ?>
</main>

<?php
$content = ob_get_clean();
require __DIR__ . '/base.php';
