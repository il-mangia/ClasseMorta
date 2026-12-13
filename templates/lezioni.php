<?php
$title = 'Lezioni - ClasseMorta';
$showHeader = true;
ob_start();

// Variabili di filtro (valori da query string, passati dal backend)
$filtroDocente = $filtroDocente ?? null;
$filtroMateria = $filtroMateria ?? null;
$filtroData = $filtroData ?? null;

$active = $sections[$section] ?? ['Lezioni', 'fa-book-open', 'Argomenti svolti'];
$page_url = lezioni_url($section, $month, $selected_filter, $page);
$statuses = [
    'justified' => ['Giustificata', 'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200'],
    'pending' => ['In approvazione', 'bg-sky-100 text-sky-900 dark:bg-sky-950 dark:text-sky-200'],
    'unjustified' => ['Da giustificare', 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200'],
    'unknown' => ['Stato non disponibile', 'bg-neutral-100 text-slate-700 dark:bg-neutral-800 dark:text-slate-200'],
];
// Badge "logo" per tipo di assenza: A = Assenza (rosso), U = Uscita anticipata (blu), R/Rb = Ritardo / Ritardo breve (arancio).
$absence_badge = [
    'A'  => 'inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-red-100 text-xs font-bold text-red-800 dark:bg-red-950 dark:text-red-200',
    'R'  => 'inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-xs font-bold text-amber-800 dark:bg-amber-950 dark:text-amber-300',
    'Rb' => 'inline-flex h-6 shrink-0 items-center justify-center rounded-lg bg-amber-100 px-2 text-xs font-bold text-amber-800 dark:bg-amber-950 dark:text-amber-300',
    'U'  => 'inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-xs font-bold text-blue-800 dark:bg-blue-950/40 dark:text-blue-300',
];
?>
<main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <!-- Bottone torna indietro -->
    <div class="mb-6 flex items-center gap-2">
        <a href="<?= e(url('/dashboard')) ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 shadow-sm text-sm font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-primary-500">
            <i class="fas fa-arrow-left" aria-hidden="true"></i> Torna indietro
        </a>
    </div>

    <nav aria-label="Sezioni di Lezioni" class="mt-6 grid grid-cols-3 gap-2 sm:mt-8 sm:gap-4">
        <?php foreach ($sections as $key => $activeSection): ?>
        <a href="<?= e(lezioni_url($key)) ?>"
           <?php if ($key === $section): ?>aria-current="page"<?php endif ?>
           class="group flex min-w-0 flex-col items-center gap-2 rounded-2xl border px-2 py-3 text-center transition-colors sm:flex-row sm:gap-3 sm:p-4 sm:text-left
                   <?php if ($key === $section): ?>border-blush-400 bg-blush-100 text-blush-800 dark:border-blush-600 dark:bg-blush-900 dark:text-blush-100
                   <?php else: ?>border-neutral-200 bg-white text-slate-700 hover:border-blush-300 hover:bg-neutral-100 dark:border-neutral-800 dark:bg-neutral-900 dark:text-slate-200 dark:hover:border-blush-700 dark:hover:bg-neutral-800<?php endif ?>">
            <span class="inline-grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white text-blush-600 shadow-sm dark:bg-neutral-800 dark:text-blush-300">
                <i class="fa-solid <?= e($activeSection[1]) ?>" aria-hidden="true"></i>
            </span>
            <span>
                <span class="block text-sm font-semibold"><?= e($activeSection[0]) ?></span>
                <span class="mt-0.5 hidden text-xs opacity-80 sm:block"><?= e($activeSection[2]) ?></span>
            </span>
        </a>
        <?php endforeach ?>
    </nav>

    <section aria-labelledby="record-heading" class="mt-4 rounded-3xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-800 dark:bg-neutral-900 sm:mt-6">
        <div class="border-b border-neutral-200 p-5 dark:border-neutral-800 sm:p-6">
            <div>
                <h2 id="record-heading" class="text-xl font-semibold tracking-tight"><?= e($active[2]) ?></h2>
                <?php if (!$error && ($section !== 'assenze' || $absence_details_available)): ?><p class="mt-1 text-sm text-slate-600 dark:text-slate-400"><?= e($total) ?> <?= $total === 1 ? 'voce' : 'voci' ?></p><?php endif ?>
            </div>
        </div>

        <?php if ($section === 'lezioni' || ($section !== 'assenze' && $absence_details_available)): ?>
        <!-- DIV FILTRI separato sopra i contenuti -->
        <div class="mx-4 mt-4 rounded-2xl border border-neutral-200 bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900 sm:mx-6">
            <?php if ($section === 'lezioni'): ?>
            <form method="get" action="<?= e(lezioni_url()) ?>" class="flex flex-wrap gap-3 items-end">
                <input type="hidden" name="sezione" value="<?= e($section) ?>">
                <input type="hidden" name="mese" value="<?= e($month) ?>">
                <div class="flex flex-col gap-1">
                    <label for="filtro-docente" class="text-xs font-medium text-slate-600 dark:text-slate-300">Docente</label>
                    <select id="filtro-docente" name="docente" class="mt-1 w-auto min-w-[140px] max-w-[280px] rounded-xl border border-neutral-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white">
                        <option value="">Tutti i docenti</option>
                        <?php foreach ($filter_teachers ?? [] as $teacher): ?>
                        <option value="<?= e($teacher) ?>"<?php if ($filtroDocente === $teacher): ?> selected<?php endif ?>><?= e($teacher) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex flex-col gap-1">
                    <label for="filtro-materia" class="text-xs font-medium text-slate-600 dark:text-slate-300">Materia</label>
                    <select id="filtro-materia" name="materia" class="mt-1 block w-48 rounded-xl border border-neutral-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white">
                        <option value="">Tutte le materie</option>
                        <?php foreach ($filter_subjects ?? [] as $subject): ?>
                        <option value="<?= e($subject) ?>"<?php if ($filtroMateria === $subject): ?> selected<?php endif ?>><?= e($subject) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex flex-col gap-1">
                    <label for="filtro-mese" class="text-xs font-medium text-slate-600 dark:text-slate-300">Mese</label>
                    <select id="filtro-mese" name="mese" class="mt-1 w-auto min-w-[120px] max-w-[240px] rounded-xl border border-neutral-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white">
                        <option value=""<?php if (empty($month)): ?> selected<?php endif ?>>Tutti i mesi</option>
                        <?php foreach (array_reverse($months, true) as $value => $monthInfo): ?>
                        <option value="<?= e($value) ?>"<?php if ($value === $month): ?> selected<?php endif ?>><?= e($monthInfo[2]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex flex-col gap-1">
                    <label for="filtro-data" class="text-xs font-medium text-slate-600 dark:text-slate-300">Data</label>
                    <input type="date" id="filtro-data" name="data" value="<?= e($filtroData ?? '') ?>" class="mt-1 w-auto min-w-[140px] max-w-[200px] rounded-xl border border-neutral-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white">
                </div>
                <button type="submit" class="rounded-xl bg-blush-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blush-700 whitespace-nowrap">Applica filtri</button>
                <?php $hasFilters = !empty($filtroDocente) || !empty($filtroMateria) || !empty($filtroData); ?>
                <?php if ($hasFilters): ?>
                <a href="<?= e(lezioni_url($section, $month)) ?>" class="rounded-xl border border-neutral-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-neutral-50 dark:border-neutral-600 dark:text-slate-200 dark:hover:bg-neutral-800 whitespace-nowrap">Reset</a>
                <?php endif ?>
            </form>
            <?php elseif ($section !== 'assenze' && $absence_details_available): ?>
            <form method="get" action="<?= e(lezioni_url()) ?>" class="flex flex-wrap gap-3 items-end">
                <input type="hidden" name="sezione" value="<?= e($section) ?>">
                <label class="flex-1 min-w-0 text-xs font-medium text-slate-600 dark:text-slate-300">
                    Stato della giustifica
                    <select name="filtro" class="mt-1 w-auto min-w-[160px] max-w-[320px] rounded-xl border border-neutral-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white">
                        <option value="">Tutte</option>
                        <?php foreach ($filters as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?php if ($value === $selected_filter): ?> selected<?php endif ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="rounded-xl bg-blush-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blush-700 whitespace-nowrap">Applica</button>
                <?php if (!empty($selected_filter)): ?>
                <a href="<?= e(lezioni_url($section, $month)) ?>" class="rounded-xl border border-neutral-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-neutral-50 dark:border-neutral-600 dark:text-slate-200 dark:hover:bg-neutral-800 whitespace-nowrap">Reset</a>
                <?php endif ?>
            </form>
            <?php endif ?>
        </div>
        <?php endif ?>

        <?php if ($section === 'assenze'): ?>
        <aside class="mx-4 mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-blush-50 p-4 text-sm dark:bg-blush-950 sm:mx-6">
            <div>
                <p class="font-semibold text-blush-800 dark:text-blush-200">Libretto Web</p>
                <p class="mt-0.5 text-slate-700 dark:text-slate-300">
                    <?php if ($libretto_direct): ?>Accedi con l’utenza abilitata per giustificare.<?php else: ?>Su ClasseViva, apri Assenze e poi Libretto Web con l’utenza abilitata.<?php endif ?>
                </p>
            </div>
            <a href="<?= e($libretto_url) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-xl border border-blush-300 bg-white px-4 py-2 font-semibold text-blush-800 hover:bg-neutral-100 dark:border-blush-700 dark:bg-neutral-900 dark:text-blush-200 dark:hover:bg-neutral-800">
                <?= $libretto_direct ? 'Apri Libretto Web' : 'Apri ClasseViva' ?>
                <i class="fa-solid fa-arrow-up-right-from-square text-xs" aria-hidden="true"></i>
            </a>
        </aside>
        <?php if ($absence_consent_active || $absence_consent_enabled): ?>
        <aside class="mx-4 mt-4 space-y-3 rounded-2xl border border-neutral-200 bg-white p-4 text-sm dark:border-neutral-700 dark:bg-neutral-900 sm:mx-6" aria-labelledby="absence-consent-title">
            <h2 id="absence-consent-title" class="font-semibold">Dettagli e motivazioni delle assenze</h2>
            <?php if ($absence_consent_active): ?>
            <p class="text-slate-700 dark:text-slate-300">Hai autorizzato la consultazione per questo profilo. La scelta vale anche ai prossimi accessi.</p>
            <form method="post" action="<?= e(url('/assenze/motivazioni')) ?>">
                <input type="hidden" name="csrf" value="<?= e($absence_consent_csrf) ?>">
                <button name="choice" value="withdraw" class="rounded-xl border border-neutral-300 px-4 py-2 font-semibold dark:border-neutral-600">Revoca il consenso</button>
            </form>
            <?php else: ?>
            <p class="text-slate-700 dark:text-slate-300">
                ClasseViva invia al server di ClasseMorta lo stato delle assenze insieme alle motivazioni.
                Il testo può contenere informazioni sulla salute. La scelta resta attiva per questo profilo.
                Puoi attivarla dai 14 anni e revocarla qui in ogni momento. La scelta dura al massimo un anno e puoi rinnovarla. Il Libretto Web è sempre disponibile.
                <a class="underline" href="<?= e(url('/privacy.html')) ?>">Informativa privacy</a>
            </p>
            <form method="post" action="<?= e(url('/assenze/motivazioni')) ?>" class="space-y-3">
                <input type="hidden" name="csrf" value="<?= e($absence_consent_csrf) ?>">
                <input type="hidden" name="version" value="<?= e($absence_consent_version) ?>">
                <label class="flex items-start gap-2">
                    <input type="checkbox" name="confirmed" value="yes" required class="mt-1 h-4 w-4 shrink-0">
                    <span>Acconsento che ClasseMorta riceva e mostri le mie motivazioni nella sezione Assenze e usi i dati di presenza nell’Agenda.</span>
                </label>
                <button name="choice" value="grant" class="rounded-xl bg-blush-600 px-4 py-2 font-semibold text-white hover:bg-blush-700">Mostra le motivazioni</button>
            </form>
            <?php endif ?>
        </aside>
        <?php endif ?>
        <?php if ($absence_consent_unavailable): ?>
        <p role="alert" class="mx-4 mt-4 text-sm text-slate-700 dark:text-slate-300 sm:mx-6">
            La funzione richiede almeno 14 anni e una data di nascita disponibile nel profilo ClasseViva. Puoi consultare le motivazioni nel Libretto Web.
        </p>
        <?php endif ?>
        <?php endif ?>

        <?php if ($error): ?>
        <div role="alert" class="p-8 text-center">
            <p class="font-semibold">Dati non disponibili al momento</p>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Non siamo riusciti a caricare questa sezione da ClasseViva.</p>
            <a href="<?= e($page_url) ?>" class="mt-3 inline-block font-semibold text-blush-700 underline dark:text-blush-300">Riprova</a>
        </div>
        <?php elseif ($section === 'assenze' && !$absence_details_available): ?>
        <p class="px-6 py-8 text-center text-sm text-slate-600 dark:text-slate-400">
            Puoi consultare le assenze e le giustifiche nel Libretto Web.
        </p>
        <?php elseif ($section === 'lezioni' ? !$groups : !$rows): ?>
        <div class="px-6 py-12 text-center">
            <i class="fa-solid <?= e($active[1]) ?> mb-3 text-2xl text-blush-500" aria-hidden="true"></i>
            <p class="font-semibold">
                <?php if ($section === 'lezioni'): ?>Nessuna lezione registrata per questo mese
                <?php elseif ($section === 'note'): ?>Nessuna nota da mostrare
                <?php else: ?>Nessun evento da mostrare<?php endif ?>
            </p>
        </div>
        <?php else: ?>
        <ul class="space-y-3 p-4 sm:p-6">
            <?php if ($section === 'assenze'): ?>
            <li class="flex flex-wrap items-center gap-3 rounded-2xl border border-neutral-200 bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900 sm:p-4" aria-label="Legenda dei tipi di assenza">
                <?php foreach (['A', 'R', 'Rb', 'U'] as $badgeType): ?>
                <span class="flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300">
                    <span class="<?= e($absence_badge[$badgeType]) ?>" aria-hidden="true"><?= e($badgeType) ?></span>
                    <?= e($absence_types[$badgeType] ?? $badgeType) ?>
                </span>
                <?php endforeach ?>
            </li>
            <?php endif ?>
            <?php if ($section === 'lezioni'): ?>
            <?php $groupCount = count($groups); ?>
            <?php foreach ($groups as $i => $group): ?>
            <?php
                $subjects = array_values(array_filter(array_unique(array_map(
                    static fn(array $r): string => trim((string) ($r['title'] ?? '')),
                    $group['rows']
                ))));
            ?>
            <?php if ($i === 0 || ($groups[$i - 1]['date'] ?? null) !== ($group['date'] ?? null)): ?>
            <li class="mt-4 mb-3 flex items-center gap-2 text-2xl font-bold text-slate-700 dark:text-slate-100">
                <?php if ($group['date'] ?? null): ?><time datetime="<?= e($group['date']) ?>"><?= e(format_record_date($group['date'])) ?></time><?php else: ?>Data non disponibile<?php endif ?>
            </li>
            <?php endif ?>
            <li class="rounded-2xl border border-neutral-200 bg-neutral-50 p-4 dark:border-neutral-800 dark:bg-neutral-950 sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="mb-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-medium text-slate-600 dark:text-slate-400">
                            <span><i class="fa-regular fa-calendar mr-1" aria-hidden="true"></i><?php if ($group['date'] ?? null): ?><time datetime="<?= e($group['date']) ?>"><?= e(format_record_date($group['date'])) ?></time><?php else: ?>Data non disponibile<?php endif ?></span>
                            <?php if ($group['hour'] ?? null): ?><span><?= e($group['hour']) ?>ª ora</span><?php endif ?>
                        </p>
                        <h3 class="break-words font-semibold"><?= e($subjects ? implode(' / ', $subjects) : 'Lezione') ?></h3>
                    </div>
                    <?php if (count($group['rows']) > 1): ?>
                    <span class="rounded-full bg-blush-100 px-2.5 py-1 text-xs font-semibold text-blush-800 dark:bg-blush-900 dark:text-blush-200">Co-docenza · <?= count($group['rows']) ?> docenti</span>
                    <?php endif ?>
                </div>
                <div class="mt-3 grid gap-3<?= count($group['rows']) > 1 ? ' sm:grid-cols-2' : '' ?>">
                    <?php foreach ($group['rows'] as $row): ?>
                    <div class="rounded-xl border border-neutral-200 bg-white p-3 dark:border-neutral-700 dark:bg-neutral-900">
                        <?php if ($row['author'] ?? null): ?>
                        <p class="mb-1 flex items-center gap-2 text-xs font-semibold text-blush-700 dark:text-blush-200">
                            <i class="fa-solid fa-user" aria-hidden="true"></i><?= e($row['author']) ?>
                        </p>
                        <?php endif ?>
                        <p class="whitespace-pre-wrap break-words text-sm leading-relaxed text-slate-700 dark:text-slate-300"><?= e(($row['description'] ?? null) ?: 'Nessun argomento indicato') ?></p>
                    </div>
                    <?php endforeach ?>
                </div>
            </li>
            <?php endforeach ?>
            <?php else: ?>
            <?php foreach ($rows as $row): ?>
            <li class="rounded-2xl border border-neutral-200 bg-neutral-50 p-4 dark:border-neutral-800 dark:bg-neutral-950 sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="mb-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-medium text-slate-600 dark:text-slate-400">
                            <span><i class="fa-regular fa-calendar mr-1" aria-hidden="true"></i><?php if ($row['date'] ?? null): ?><time datetime="<?= e($row['date']) ?>"><?= e(format_record_date($row['date'])) ?></time><?php else: ?>Data non disponibile<?php endif ?></span>
                            <?php if ($row['hour'] ?? null): ?><span><?= e($row['hour']) ?>ª ora</span><?php endif ?>
                        </p>
                        <h3 class="flex flex-wrap items-center gap-2 font-semibold">
                            <?php if ($section === 'assenze' && ($row['type'] ?? null) !== null && isset($absence_badge[$row['type']])): ?>
                            <span class="<?= e($absence_badge[$row['type']]) ?>" title="<?= e($absence_types[$row['type']] ?? $row['type']) ?>" aria-hidden="true"><?= e($row['type']) ?></span>
                            <?php endif ?>
                            <span class="break-words"><?= e($section === 'assenze' ? ($absence_types[$row['type']] ?? 'Evento di presenza') : ($row['title'] ?? null)) ?></span>
                        </h3>
                    </div>
                    <?php if ($section === 'assenze'): ?>
                    <?php $status = $statuses[$row['status']] ?? $statuses['unknown']; ?>
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold <?= e($status[1]) ?>"><?= e($status[0]) ?></span>
                    <?php elseif ($section === 'note' && ($row['kind'] ?? null) === 'disciplinary'): ?>
                    <span class="rounded-full bg-blush-100 px-2.5 py-1 text-xs font-semibold text-blush-800 dark:bg-blush-900 dark:text-blush-200">Disciplinare</span>
                    <?php endif ?>
                </div>
                <p class="mt-2 whitespace-pre-wrap break-words text-sm leading-relaxed text-slate-700 dark:text-slate-300"><?= e(($row['description'] ?? null) ?: ($section === 'assenze' ? 'Nessuna motivazione indicata' : 'Nessuna descrizione inserita')) ?></p>
                <?php if ($row['author'] ?? null): ?><p class="mt-2 break-words text-xs font-medium text-slate-600 dark:text-slate-400"><?= e($row['author']) ?></p><?php endif ?>
                <?php if ($section === 'assenze' && ($row['status'] ?? null) === 'unjustified'): ?>
                <a href="<?= e($libretto_url) ?>" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-blush-700 underline decoration-blush-300 underline-offset-4 hover:text-blush-900 dark:text-blush-300 dark:hover:text-blush-200">
                    Giustifica su ClasseViva <i class="fa-solid fa-arrow-up-right-from-square text-xs" aria-hidden="true"></i>
                </a>
                <?php endif ?>
            </li>
            <?php endforeach ?>
            <?php endif ?>
        </ul>
        <?php endif ?>

        <?php if ($page_count > 1): ?>
        <nav aria-label="Pagine del registro" class="flex items-center justify-between gap-3 border-t border-neutral-200 p-4 text-sm dark:border-neutral-800 sm:px-6">
            <?php if ($page > 1): ?>
            <a class="px-3 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium" href="<?= e(lezioni_url($section, $month, $selected_filter, $page - 1)) ?>">&larr; Precedente</a>
            <?php else: ?>
            <span></span>
            <?php endif ?>
            <div class="flex gap-1">
                <?php
                $visibleCount = 5;
                $half = (int) floor($visibleCount / 2);
                $start = max(1, $page - $half);
                $end = min($page_count, $start + $visibleCount - 1);
                if ($end - $start + 1 < $visibleCount) {
                    $start = max(1, $end - $visibleCount + 1);
                }
                $nextPage = min($page_count, $end + 1);
                $prevPage = max(1, $start - $visibleCount);
                ?>
                <?php if ($start > 1): ?>
                <a class="px-2 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium flex-none" href="<?= e(lezioni_url($section, $month, $selected_filter, $prevPage)) ?>">&laquo;</a>
                <?php endif; ?>
                <?php for ($i = $start; $i <= $end; $i++): ?>
                <?php if ($i === $page): ?>
                <span class="px-3 py-2 rounded-lg bg-blush-100 text-blush-800 font-medium text-sm dark:bg-blush-900 dark:text-blush-200 flex-none"><?= e($i) ?></span>
                <?php else: ?>
                <a class="px-3 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium flex-none" href="<?= e(lezioni_url($section, $month, $selected_filter, $i)) ?>"><?= e($i) ?></a>
                <?php endif; ?>
                <?php endfor; ?>
                <?php if ($end < $page_count): ?>
                <a class="px-2 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium flex-none" href="<?= e(lezioni_url($section, $month, $selected_filter, $nextPage)) ?>">&raquo;</a>
                <?php endif; ?>
            </div>
            <?php if ($page < $page_count): ?>
            <a class="px-3 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium" href="<?= e(lezioni_url($section, $month, $selected_filter, $page + 1)) ?>">Successiva &rarr;</a>
            <?php else: ?>
            <span></span>
            <?php endif ?>
        </nav>
        <?php endif ?>
    </section>
</main>
<?php $content = ob_get_clean(); require __DIR__ . '/base.php';
