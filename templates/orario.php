<?php
$title = 'Orario - ClasseMorta';
$showHeader = true;

$head = <<<'HTML'
<style>
    .tt-table {
        width: 100%;
        border-collapse: collapse;
        background: white;
        border-radius: 0.75rem;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border: 1px solid #e2e8f0;
    }
    .tt-table th, .tt-table td {
        padding: 0.75rem 0.5rem;
        text-align: left;
        border-bottom: 1px solid #f1f5f9;
    }
    .tt-table th {
        background: #f8fafc;
        font-weight: 600;
        color: #1e293b;
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    .tt-table tr:last-child td {
        border-bottom: none;
    }
    .tt-table .tt-day {
        font-weight: 600;
        color: #0f172a;
        background: #f1f5f9;
    }
    .tt-table .tt-lesson {
        color: #334155;
    }
    .tt-table .tt-empty {
        color: #94a3b8;
        font-style: italic;
    }
    .tt-subject {
        display: inline-block;
    }
    .tt-time {
        color: #64748b;
        font-size: 0.875rem;
    }
    @media (prefers-color-scheme: dark) {
        .tt-table {
            background: #1e1e1e;
            border-color: #333;
        }
        .tt-table th {
            background: #2d3748;
            color: #e2e8f0;
        }
        .tt-table tr:last-child td {
            border-bottom-color: #333;
        }
        .tt-table .tt-day {
            color: #e2e8f0;
            background: #1e293b;
        }
        .tt-table .tt-lesson {
            color: #cbd5e1;
        }
    }
</style>
HTML;

ob_start();
?>

<div class="min-h-screen bg-gray-50 dark:bg-gray-900">
    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Orario Scolastico</h1>
            <?php if (!empty($class)): ?>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300">
                <?= e($class) ?>
            </span>
            <?php endif; ?>
        </div>

        <?php if ($error): ?>
        <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-900 rounded-xl p-6 text-center">
            <i class="fas fa-exclamation-circle text-red-500 text-2xl mb-2"></i>
            <p class="text-red-700 dark:text-red-300 font-medium"><?= htmlspecialchars($error_message ?? 'Errore nel caricamento dell\'orario', ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <?php elseif (!$has_timetable): ?>
        <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-900 rounded-xl p-6 text-center">
            <i class="fas fa-question-circle text-yellow-500 text-2xl mb-2"></i>
            <p class="text-yellow-700 dark:text-yellow-300 font-medium mb-2">
                Nessun orario disponibile
            </p>
            <p class="text-yellow-600 dark:text-yellow-400 text-sm">
                L'orario verrà generato automaticamente dal prossimo accesso a ClasseViva.
            </p>
        </div>
        <?php else: ?>
        <table class="tt-table">
            <thead>
                <tr>
                    <th style="width: 80px;">Ora</th>
                    <?php foreach ($timetable['columns'] ?? [] as $col): ?>
                    <th style="width: calc((100% - 80px) / <?= count($timetable['columns'] ?? []) ?>)"><?=$col?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($timetable['days'])): ?>
                <?php foreach ($timetable['days'] as $lessonRow): ?>
                <tr>
                    <td class="tt-day"><?= htmlspecialchars($lessonRow['day'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <?php foreach ($lessonRow['lessons'] ?? [] as $lesson): ?>
                    <td class="<?= $lesson['is_break'] ? 'tt-empty' : '' ?>">
                        <?php if (!empty($lesson['subject'])): ?>
                            <div class="flex flex-col">
                                <span class="tt-subject font-medium"><?= htmlspecialchars($lesson['subject'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="tt-time text-xs"><?= htmlspecialchars($lesson['time'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        <?php else: ?>
                            <span class="tt-empty">—</span>
                        <?php endif; ?>
                    </td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </main>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/base.php';