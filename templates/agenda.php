<?php
$title = 'Agenda - ClasseMorta';
$showHeader = true;
ob_start();
?>

<style>
[x-cloak] { display: none !important; }
.note-box { background-color: #f3f4f6; }
@media (prefers-color-scheme: dark) { .note-box { background-color: #1f2937; } }

.modal-fixed-width {
  max-width: 600px !important;
}

/* Event Pills: CSS puro, niente @apply (non viene compilato nei fogli runtime). */
.event-pill {
  margin-bottom: .25rem; padding: .25rem .5rem; border-radius: .375rem;
  font-size: .75rem; font-weight: 500; line-height: 1.25; border: 1px solid;
  cursor: pointer; overflow-wrap: break-word; transition: box-shadow .2s;
}
.event-pill:hover { box-shadow: 0 1px 3px rgba(0,0,0,.15); }
.event-pill-homework { background: #fffbeb; color: #b45309; border-color: #fde68a; }
.event-pill-event { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
.dark .event-pill-homework { background: rgba(69,26,3,.35); color: #fcd34d; border-color: #92400e; }
.dark .event-pill-event { background: rgba(23,37,84,.35); color: #93c5fd; border-color: #1e3a8a; }
/* Vista mese: chip compatte, titolo troncato a 2 righe con ellipsis.
   Giorno/Settimana restano senza clamp: testo completo leggibile. */
.cm-month .event-pill { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.cm-cell { display: flex; flex-direction: column; }
.cm-cell-body { display: flex; flex-direction: column; flex: 1; }
.cm-more { margin-top: auto; padding-top: .25rem; }
/* Header agenda: una linea da desktop, impilato ordinato sotto. Classi
   custom perché lg:flex-nowrap/order-* non esistono nel Tailwind compilato. */
.cm-agenda-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem 1rem; margin-bottom: 1.5rem; }
.cm-agenda-group { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
.cm-agenda-title { min-width: 10rem; text-align: center; }
@media (min-width: 1200px) {
  .cm-agenda-head { flex-wrap: nowrap; }
  .cm-agenda-group { flex-wrap: nowrap; }
}
</style>

<?php
$head = ob_get_clean();
ob_start();
?>

<div class="min-h-screen bg-blush-50 dark:bg-blush-950" x-data="agendaPage()" x-init="init()">
    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <!-- Header Agenda: nav mese, selezione vista, azioni - tutto su una riga responsive -->
        <div class="cm-agenda-head">
            <!-- Sinistra: indietro, frecce + periodo, Oggi -->
            <div class="cm-agenda-group">
                <a href="<?= e(url('/dashboard')) ?>" class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-700 dark:text-slate-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 shadow-sm text-sm font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i> Torna indietro
                </a>
                <button @click="prevView()" :disabled="loading" aria-label="Periodo precedente"
                        class="p-2 rounded-lg bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 text-slate-700 dark:text-neutral-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 disabled:opacity-50">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <h1 class="cm-agenda-title text-xl font-bold text-slate-900 dark:text-white" x-text="rangeLabel"></h1>
                <button @click="nextView()" :disabled="loading" aria-label="Periodo successivo"
                        class="p-2 rounded-lg bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 text-slate-700 dark:text-neutral-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 disabled:opacity-50">
                    <i class="fas fa-chevron-right"></i>
                </button>
                <button @click="goToday()" :disabled="loading || isTodayView"
                        class="px-3 py-2 rounded-lg bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 text-slate-700 dark:text-neutral-200 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm disabled:opacity-50 disabled:cursor-not-allowed">
                    <i class="fas fa-redo-alt mr-1"></i> Oggi
                </button>
            </div>

            <!-- Centro: selezione vista (Giorno/Settimana/Mese) -->
            <div class="inline-flex bg-neutral-100 dark:bg-neutral-800 rounded-xl p-1" role="group" aria-label="Vista calendario">
                <button type="button" @click="setView('day')" :aria-pressed="viewMode === 'day'" :class="viewMode === 'day' ? 'cm-view-active' : ''" class="px-3 py-2 rounded-lg text-sm font-medium text-slate-600 dark:text-slate-300 transition-colors">Giorno</button>
                <button type="button" @click="setView('week')" :aria-pressed="viewMode === 'week'" :class="viewMode === 'week' ? 'cm-view-active' : ''" class="px-3 py-2 rounded-lg text-sm font-medium text-slate-600 dark:text-slate-300 transition-colors">Settimana</button>
                <button type="button" @click="setView('month')" :aria-pressed="viewMode === 'month'" :class="viewMode === 'month' ? 'cm-view-active' : ''" class="px-3 py-2 rounded-lg text-sm font-medium text-slate-600 dark:text-slate-300 transition-colors">Mese</button>
            </div>

            <!-- Destra: legenda inline + i Consensi (rimostra il banner) -->
            <div class="cm-agenda-group">
                <div x-show="attendanceAvailable" x-cloak class="flex items-center gap-3 text-xs text-slate-600 dark:text-neutral-400">
                    <span class="font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Legenda:</span>
                    <span class="flex items-center gap-1"><span class="w-4 h-4 rounded bg-green-600 text-white inline-flex items-center justify-center font-bold text-[10px]">P</span> Presenza</span>
                    <span class="flex items-center gap-1"><span class="w-4 h-4 rounded bg-yellow-400 text-neutral-900 inline-flex items-center justify-center font-bold text-[10px]">R</span> Ritardo</span>
                    <span class="flex items-center gap-1"><span class="w-4 h-4 rounded bg-blue-600 text-white inline-flex items-center justify-center font-bold text-[10px]">U</span> Uscita</span>
                    <span class="flex items-center gap-1"><span class="w-4 h-4 rounded bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200 inline-flex items-center justify-center font-bold text-[10px]">A</span> Assenza</span>
                </div>
                <?php if ($absence_consent_active || $absence_consent_enabled): ?>
                <button type="button" @click="showAbsence = !showAbsence" aria-label="Mostra o nascondi il banner consensi"
                        class="inline-flex items-center gap-1 px-3 py-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm text-slate-600 dark:text-slate-300 hover:bg-neutral-50 dark:hover:bg-neutral-800">
                    <i class="fas fa-info-circle" aria-hidden="true"></i> Consensi
                </button>
                <?php endif ?>
            </div>
        </div>

        <?php if ($absence_consent_active || $absence_consent_enabled): ?>
        <aside x-show="showAbsence" x-cloak class="relative mt-4 mb-4 space-y-3 rounded-2xl border border-neutral-200 bg-white p-4 text-sm dark:border-neutral-700 dark:bg-neutral-900" aria-labelledby="absence-consent-title">
            <button type="button" @click="showAbsence = false" aria-label="Nascondi banner consensi" class="absolute top-2 right-2 w-8 h-8 flex items-center justify-center rounded-full text-slate-400 hover:bg-neutral-100 dark:hover:bg-neutral-800">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
            <h2 id="absence-consent-title" class="font-semibold">Dettagli e motivazioni delle assenze</h2>
            <?php if ($absence_consent_active): ?>
            <p class="text-slate-700 dark:text-slate-300">Hai autorizzato la consultazione per questo profilo. La scelta vale anche ai prossimi accessi.</p>
            <form method="post" action="<?= e(url('/assenze/motivazioni')) ?>">
                <input type="hidden" name="csrf" value="<?= e($absence_consent_csrf) ?>">
                <input type="hidden" name="return_to" value="agenda">
                <button name="choice" value="withdraw" class="rounded-xl border border-neutral-300 px-4 py-2 font-semibold dark:border-neutral-600">Revoca il consenso</button>
            </form>
            <?php else: ?>
            <p class="text-slate-700 dark:text-slate-300">
                ClasseViva invia al server di ClasseMorta lo stato delle assenze insieme alle motivazioni.
                Il testo può contenere informazioni sulla salute. La scelta resta attiva per questo profilo.
                Puoi attivarla dai 14 anni e revocarla qui in ogni momento. Il Libretto Web è sempre disponibile.
                <a class="underline" href="<?= e(url('/privacy.html')) ?>">Informativa privacy</a>
            </p>
            <form method="post" action="<?= e(url('/assenze/motivazioni')) ?>" class="space-y-3">
                <input type="hidden" name="csrf" value="<?= e($absence_consent_csrf) ?>">
                <input type="hidden" name="return_to" value="agenda">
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

        <!-- Error -->
        <div x-show="error" x-cloak class="mb-4 p-4 rounded-lg bg-red-50 dark:bg-red-950 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-sm" x-text="error"></div>

        <!-- Loading -->
        <div x-show="loading && !days.length" class="flex items-center justify-center py-24 text-slate-500 dark:text-neutral-400">
            <i class="fas fa-circle-notch fa-spin mr-2"></i> Caricamento calendario…
        </div>

        <!-- Calendar grid: 7 columns (Lun->Dom), one row per week -->
        <div x-show="viewMode === 'month' && days.length" x-cloak class="cm-month overflow-x-auto">
            <div class="min-w-[64rem] bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 overflow-hidden">
                <!-- Header row: weekday names -->
                <div class="grid border-b border-neutral-200 dark:border-neutral-800" style="grid-template-columns: repeat(7, minmax(0, 1fr))">
                    <template x-for="(wd, wdi) in weekdays" :key="'wh-' + wdi">
                        <div class="bg-neutral-50 dark:bg-neutral-800/60 border-r last:border-r-0 border-neutral-200 dark:border-neutral-800 py-2 text-center text-xs font-semibold text-slate-500 dark:text-neutral-400"
                             x-text="wd"></div>
                    </template>
                </div>

                <!-- One row per week -->
                <template x-for="(row, wi) in grid" :key="'row-' + wi">
                    <div class="grid border-b last:border-b-0 border-neutral-200 dark:border-neutral-800" style="grid-template-columns: repeat(7, minmax(0, 1fr))">

                        <!-- Day cells Mon..Sun -->
                        <template x-for="(day, ci) in row" :key="'cell-' + wi + '-' + ci">
                            <div class="cm-cell border-r last:border-r-0 border-neutral-200 dark:border-neutral-800 min-h-[7.5rem] p-2 relative"
                                 :class="day ? '' : 'bg-neutral-50/50 dark:bg-neutral-800/20')">
                                <template x-if="day">
                                    <div class="cm-cell-body">
                                        <!-- Day number + attendance badge -->
                                        <div class="flex items-center justify-between mb-1.5">
                                            <span class="text-sm font-bold"
                                                  :class="day.is_today ? 'inline-flex items-center justify-center w-6 h-6 rounded-full bg-blush-600 text-white shadow-sm' : (day.weekday >= 5 ? 'text-slate-400 dark:text-neutral-500' : 'text-slate-900 dark:text-white')"
                                                  x-text="day.day"></span>
                                            <span x-show="day.attendance" x-cloak
                                                  class="w-5 h-5 rounded text-[11px] font-bold inline-flex items-center justify-center"
                                                  :class="attendanceClass(day.attendance)"
                                                  x-text="day.attendance"
                                                  :title="attendanceLabel(day.attendance)"></span>
                                        </div>

                                        <!-- Agenda events -->
                                        <template x-for="ev in (day.events || []).slice(0, 3)" :key="'ev-' + ev.id">
                                            <div class="event-pill event-pill-event"
                                                 :title="ev.title + (ev.subject ? ' (' + ev.subject + ')' : '')"
                                                 x-text="ev.title"
                                                 @click="openModal(ev, 'event')"></div>
                                        </template>
                                        <!-- "+N eventi" in fondo alla cella: apre la vista giorno con i testi completi -->
                                        <div x-show="day.events && day.events.length > 3" class="cm-more">
                                            <button @click="openDay(day)"
                                                    class="text-[10px] text-blue-600 dark:text-blue-400 px-2 py-0.5 rounded border border-blue-200 dark:border-blue-800 bg-blue-50/50 dark:bg-blue-950/20 hover:bg-blue-100 dark:hover:bg-blue-900/40 cursor-pointer transition-colors">
                                                <span x-text="'+' + (day.events.length - 3) + ' eventi'"></span>
                                            </button>
                                        </div>

                                        <!-- Homework -->
                                        <template x-for="hw in (day.homework || []).slice(0, 2)" :key="'hw-' + (hw.id || hw.title)">
                                            <div class="event-pill event-pill-homework"
                                                 :title="'Compito: ' + hw.title + (hw.subject ? ' (' + hw.subject + ')' : '')"
                                                 @click="openModal(hw, 'homework')">
                                                <i class="fas fa-pencil-alt mr-1 text-[10px] opacity-70"></i>
                                                <span x-text="hw.title"></span>
                                            </div>
                                        </template>
                                        <div x-show="(day.homework || []).length > 2" class="cm-more">
                                            <button @click="openDay(day)"
                                                    class="text-[10px] text-amber-600 dark:text-amber-400 px-2 py-0.5 rounded border border-amber-200 dark:border-amber-800 bg-amber-50/50 dark:bg-amber-950/20 hover:bg-amber-100 dark:hover:bg-amber-900/40 cursor-pointer transition-colors">
                                                <span x-text="'+' + (day.homework.length - 2) + ' compiti'"></span>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>

        <!-- Vista settimana: Lun-Dom contenenti la data ancora -->
        <div x-show="viewMode === 'week'" x-cloak class="overflow-x-auto mb-6">
            <div class="min-w-[42rem] bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 overflow-hidden">
                <div class="grid border-b border-neutral-200 dark:border-neutral-800" style="grid-template-columns: repeat(7, minmax(0, 1fr))">
                    <template x-for="(wd, wdi) in weekdays" :key="'wwh-' + wdi">
                        <div class="bg-neutral-50 dark:bg-neutral-800/60 border-r last:border-r-0 border-neutral-200 dark:border-neutral-800 py-2 text-center text-xs font-semibold text-slate-500 dark:text-neutral-400"
                             x-text="wd"></div>
                    </template>
                </div>
                <div class="grid" style="grid-template-columns: repeat(7, minmax(0, 1fr))">
                    <template x-for="day in weekDays" :key="'wk-' + day.date">
                        <div class="border-r last:border-r-0 border-neutral-200 dark:border-neutral-800 min-h-[10rem] p-2">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-sm font-bold"
                                      :class="day.is_today ? 'inline-flex items-center justify-center w-6 h-6 rounded-full bg-blush-600 text-white shadow-sm' : 'text-slate-900 dark:text-white'"
                                      x-text="day.day"></span>
                                <span x-show="day.attendance" x-cloak
                                      class="w-5 h-5 rounded text-[11px] font-bold inline-flex items-center justify-center"
                                      :class="attendanceClass(day.attendance)"
                                      x-text="day.attendance"
                                      :title="attendanceLabel(day.attendance)"></span>
                            </div>
                            <template x-for="ev in (day.events || [])" :key="'wkev-' + ev.id">
                                <div class="event-pill event-pill-event"
                                     :title="ev.title + (ev.subject ? ' (' + ev.subject + ')' : '')"
                                     x-text="ev.title"
                                     @click="openModal(ev, 'event')"></div>
                            </template>
                            <template x-for="hw in (day.homework || [])" :key="'wkhw-' + (hw.id || hw.title)">
                                <div class="event-pill event-pill-homework"
                                     :title="'Compito: ' + hw.title + (hw.subject ? ' (' + hw.subject + ')' : '')"
                                     @click="openModal(hw, 'homework')">
                                    <i class="fas fa-pencil-alt mr-1 text-[10px] opacity-70"></i>
                                    <span x-text="hw.title"></span>
                                </div>
                            </template>
                            <p x-show="!(day.events || []).length && !(day.homework || []).length" class="text-[11px] text-slate-400 dark:text-neutral-500">—</p>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- Vista giorno: eventi del singolo giorno ancora -->
        <div x-show="viewMode === 'day'" x-cloak class="mb-6 space-y-3">
            <template x-for="ev in (anchorDay?.events || [])" :key="'dev-' + ev.id">
                <div @click="openModal(ev, 'event')" class="event-pill event-pill-event flex items-center gap-3 px-3 py-2 rounded-md cursor-pointer hover:opacity-80">
                    <span class="flex-1 min-w-0 truncate text-sm font-medium text-blue-700 dark:text-blue-300" x-text="ev.title"></span>
                    <span class="text-xs text-slate-400 dark:text-slate-500 shrink-0" x-text="ev.subject || ''"></span>
                </div>
            </template>
            <template x-for="hw in (anchorDay?.homework || [])" :key="'dhw-' + (hw.id || hw.title)">
                <div @click="openModal(hw, 'homework')" class="event-pill event-pill-homework flex items-center gap-3 px-3 py-2 rounded-md cursor-pointer hover:opacity-80">
                    <i class="fas fa-pencil-alt text-[10px] opacity-70 mr-2"></i>
                    <span class="flex-1 min-w-0 truncate text-sm font-medium text-amber-700 dark:text-amber-300" x-text="hw.title"></span>
                    <span class="text-xs text-slate-400 dark:text-slate-500 shrink-0" x-text="hw.subject || ''"></span>
                </div>
            </template>
            <p x-show="!anchorDay || (!(anchorDay.events || []).length && !(anchorDay.homework || []).length)" class="text-sm text-center py-8 text-slate-500 dark:text-neutral-400">Nessun evento per questo giorno.</p>
        </div>

        <!-- Empty -->
        <div x-show="!loading && !days.length && !error" class="text-center py-24 text-slate-500 dark:text-neutral-400">
            Nessun giorno da visualizzare per questo mese.
        </div>

        <!-- Modal per dettagli evento (dentro x-data per vedere modalOpen/modalTitle) -->
        <div x-show="modalOpen" x-cloak class="fixed inset-0 flex items-center justify-center z-50" @click="modalOpen = false">
            <div @click.stop class="bg-neutral-950/60 dark:bg-neutral-950/80 rounded-2xl p-6 min-w-[300px] max-w-xs sm:max-w-md md:max-w-[600px] w-auto relative border border-neutral-700 backdrop-blur-sm fixed" style="max-height: 80vh; overflow-y: auto;">
                <button @click="modalOpen = false" class="absolute top-2 right-2 w-9 h-9 flex items-center justify-center text-neutral-400 dark:text-neutral-600 rounded-full transition-colors hover:bg-neutral-300 dark:hover:bg-neutral-600">
                    <i class="fas fa-times text-sm"></i>
                </button>
                <h3 class="text-lg font-bold mb-2 text-neutral-100 dark:text-neutral-900" x-text="modalTitle"></h3>
                <hr x-cloak class="w-[280px] h-0.5 border-0 mb-4 ml-4 mr-2" :class="modalDividerClass">
                <!-- Punto 1: Data pubblicazione e data scadenza (solo se compito) -->
                <div class="mb-3 space-y-1 text-sm text-neutral-400 dark:text-neutral-500">
                    <p><strong>Data pubblicazione</strong>: <span class="font-medium text-neutral-200 dark:text-neutral-600" x-text="modalPubDate"></span></p>
                    <p x-show="modalIsTask" x-cloak><strong>Data scadenza</strong>: <span class="font-medium text-neutral-200 dark:text-neutral-600" x-text="modalDueDate"></span></p>
                </div>
                <p class="text-sm text-neutral-300 dark:text-neutral-500 mb-4"><strong>Docente:</strong> <span x-text="modalAuthor"></span></p>
                <div class="mb-4 p-3 rounded-xl" :class="modalBannerClass" x-text="modalBannerText"></div>
                <!-- Punto 3: Note (riquadro con testo) -->
                <div class="mb-4">
                    <p class="text-xs font-bold text-neutral-500 dark:text-neutral-400 mb-1"><strong>Note:</strong></p>
                    <div class="p-3 note-box rounded-lg border border-neutral-500/20 text-neutral-300 dark:text-neutral-400 whitespace-pre-line" x-text="modalDescription"></div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php
$content = ob_get_clean();
ob_start();
?>


<script nonce="<?= $nonce ?>">
function agendaPage() {
    return {
        month: null,          // 'YYYY-MM'
        monthLabel: '',
        days: [],             // [{date, day, weekday, is_today, attendance, events, homework}]
        attendanceAvailable: null,
        weekdays: ['Lunedì', 'Martedì', 'Mercoledì', 'Giovedì', 'Venerdì', 'Sabato', 'Domenica'],
        loading: false,
        error: null,
        pendingTaskId: '',
        viewMode: 'month',   // 'month' | 'week' | 'day' (button row under header)
        showAbsence: true,    // toggleable absence banner
        anchorDate: '',       // 'YYYY-MM-DD': oggi, o la scadenza arrivata dalla Dashboard
        extraDays: [],        // giorni di mesi adiacenti caricati per la vista settimana
        extraMonths: [],      // 'YYYY-MM' gia presenti in extraDays
        modalOpen: false,
        modalTitle: '',
        modalDescription: '',
        modalAuthor: '',
        modalDate: '',

        get weekCount() {
            if (!this.days.length) return 0;
            return Math.max(...this.days.map(d => this.weekIndex(d))) + 1;
        },

        // rows = weeks of the month, columns = weekdays (Lun..Dom)
        get grid() {
            const rows = [];
            for (let w = 0; w < this.weekCount; w++) {
                const row = [];
                for (let wd = 0; wd < 7; wd++) {
                    row.push(this.days.find(d => d.weekday === wd && this.weekIndex(d) === w) || null);
                }
                rows.push(row);
            }
            return rows;
        },

        weekIndex(day) {
            // Week column from the day's position relative to the month start (Lun-based)
            const first = new Date(this.month + '-01T00:00:00');
            const firstWd = (first.getDay() + 6) % 7; // 0 = Lun
            const d = new Date(day.date + 'T00:00:00');
            return Math.floor((firstWd + d.getDate() - 1) / 7);
        },

        get isCurrentMonth() {
            const now = new Date();
            const currentMonth = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
            return this.month === currentMonth;
        },

        get todayStr() {
            return this.fmtDate(new Date());
        },

        fmtDate(d) {
            const pad = n => String(n).padStart(2, '0');
            return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
        },

        addDays(dateStr, n) {
            const d = new Date(dateStr + 'T00:00:00');
            d.setDate(d.getDate() + n);
            return this.fmtDate(d);
        },

        mondayOf(dateStr) {
            const d = new Date(dateStr + 'T00:00:00');
            const wd = (d.getDay() + 6) % 7; // 0 = Lun
            return this.addDays(dateStr, -wd);
        },

        get dayMap() {
            const m = new Map();
            for (const d of [...this.extraDays, ...this.days]) m.set(d.date, d);
            return m;
        },

        get anchorDay() {
            return this.dayMap.get(this.anchorDate) || null;
        },

        get weekDays() {
            const mon = this.mondayOf(this.anchorDate);
            const today = this.todayStr;
            return Array.from({ length: 7 }, (_, i) => {
                const ds = this.addDays(mon, i);
                return this.dayMap.get(ds) || {
                    date: ds, day: Number(ds.slice(8, 10)), weekday: i,
                    is_today: ds === today, attendance: null, events: [], homework: [],
                };
            });
        },

        get isTodayView() {
            return this.viewMode === 'month' ? this.isCurrentMonth : this.anchorDate === this.todayStr;
        },

        get rangeLabel() {
            const names = ['Gennaio','Febbraio','Marzo','Aprile','Maggio','Giugno','Luglio','Agosto','Settembre','Ottobre','Novembre','Dicembre'];
            if (this.viewMode === 'month') return this.monthLabel;
            const fmt = ds => {
                const d = new Date(ds + 'T00:00:00');
                return `${d.getDate()} ${names[d.getMonth()].toLowerCase()}`;
            };
            if (this.viewMode === 'day') {
                const d = new Date(this.anchorDate + 'T00:00:00');
                const wd = ['Domenica','Lunedì','Martedì','Mercoledì','Giovedì','Venerdì','Sabato'][d.getDay()];
                return `${wd} ${d.getDate()} ${names[d.getMonth()].toLowerCase()} ${d.getFullYear()}`;
            }
            const mon = this.mondayOf(this.anchorDate);
            const sun = this.addDays(mon, 6);
            return `${fmt(mon)} – ${fmt(sun)} ${new Date(sun + 'T00:00:00').getFullYear()}`;
        },

        init() {
            const now = new Date();
            this.month = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
            // Compito in scadenza arrivato dalla Dashboard: ?task=<id>&due=<YYYY-MM-DD>
            const params = new URLSearchParams(window.location.search);
            this.pendingTaskId = params.get('task') || '';
            const due = params.get('due');
            if (due && /^\d{4}-\d{2}/.test(due)) {
                this.month = due.slice(0, 7); // apri il mese della data di scadenza
            }
            this.anchorDate = due || this.todayStr;
            this.load();
        },

        // Dopo il caricamento del calendario, apre la modale del compito
        // in scadenza cliccato dalla Dashboard (se presente nel mese caricato)
        openPendingTask() {
            const id = this.pendingTaskId;
            this.pendingTaskId = '';
            if (!id) return;
            for (const day of this.days) {
                const hw = (day.homework || []).find(
                    h => String(h.id) === String(id)
                );
                if (hw) {
                    this.openModal(hw, 'homework');
                    return;
                }
            }
        },

        shiftMonth(delta) {
            const [y, m] = this.month.split('-').map(Number);
            const d = new Date(y, m - 1 + delta, 1);
            this.month = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
            this.load();
        },
        prevMonth() { this.shiftMonth(-1); },
        nextMonth() { this.shiftMonth(1); },

        // Navigazione coerente con la vista attiva.
        prevView() { this.shiftView(-1); },
        nextView() { this.shiftView(1); },
        shiftView(dir) {
            if (this.viewMode === 'month') {
                this.shiftMonth(dir);
                return;
            }
            this.shiftAnchor(dir * (this.viewMode === 'week' ? 7 : 1));
        },
        shiftAnchor(delta) {
            this.anchorDate = this.addDays(this.anchorDate, delta);
            const anchorMonth = this.anchorDate.slice(0, 7);
            if (anchorMonth !== this.month) {
                this.month = anchorMonth;
                this.load().then(() => this.ensureMonths(this.viewMode === 'week'));
            } else {
                this.ensureMonths(this.viewMode === 'week');
            }
        },
        goToday() {
            this.anchorDate = this.todayStr;
            const anchorMonth = this.anchorDate.slice(0, 7);
            if (anchorMonth !== this.month) {
                this.month = anchorMonth;
                this.load().then(() => this.ensureMonths(this.viewMode === 'week'));
            } else {
                this.ensureMonths(this.viewMode === 'week');
            }
        },
        // Dalla vista mese: "+N eventi/compiti" apre il dettaglio del giorno
        openDay(day) {
            if (!day || !day.date) return;
            this.anchorDate = day.date;
            this.setView('day');
        },

        setView(mode) {
            this.viewMode = mode;
            if (mode === 'month') return;
            const anchorMonth = this.anchorDate.slice(0, 7);
            if (anchorMonth !== this.month) {
                this.month = anchorMonth;
                this.load().then(() => this.ensureMonths(mode === 'week'));
            } else {
                this.ensureMonths(mode === 'week');
            }
        },

        // Carica (con lo stesso endpoint mensile) i mesi adiacenti che la vista
        // settimana/giorno richiede, senza sporcare la griglia del mese corrente.
        async ensureMonths(forWeek) {
            const needed = new Set([this.anchorDate.slice(0, 7)]);
            if (forWeek) needed.add(this.addDays(this.mondayOf(this.anchorDate), 6).slice(0, 7));
            for (const ym of needed) {
                if (ym === this.month || this.extraMonths.includes(ym)) continue;
                try {
                    const response = await fetch(`${CM_BASE}/api/classeviva/calendar?month=${ym}`, { credentials: 'include' });
                    if (!response.ok) continue;
                    const data = await response.json();
                    const byDate = new Map(this.extraDays.map(d => [d.date, d]));
                    for (const d of (data.days || [])) byDate.set(d.date, d);
                    this.extraDays = [...byDate.values()];
                    this.extraMonths = [...this.extraMonths, ym];
                } catch (e) {
                    // Mese extra non caricato: la vista mostra i giorni già presenti.
                }
            }
        },

        async load() {
            this.loading = true;
            this.error = null;
            try {
                const response = await fetch(`${CM_BASE}/api/classeviva/calendar?month=${this.month}`, { credentials: 'include' });
                if (!response.ok) {
                    if (response.status === 401) { window.location.href = CM_BASE + '/login'; return; }
                    throw new Error('Errore nel caricamento del calendario');
                }
                const data = await response.json();
                this.days = data.days || [];
                this.openPendingTask();
                this.attendanceAvailable = data.attendance_available === true;
                const [y, m] = data.month.split('-').map(Number);
                const names = ['Gennaio','Febbraio','Marzo','Aprile','Maggio','Giugno','Luglio','Agosto','Settembre','Ottobre','Novembre','Dicembre'];
                this.monthLabel = `${names[m - 1]} ${y}`;
            } catch (e) {
                this.error = e.message || 'Errore nel caricamento del calendario';
                this.days = [];
                this.attendanceAvailable = null;
            } finally {
                this.loading = false;
            }
        },

        attendanceClass(a) {
            if (a === 'P') return 'bg-green-600 text-white';
            if (a === 'R') return 'bg-yellow-400 text-neutral-900';
            if (a === 'U') return 'bg-blue-600 text-white';
            if (a === 'A') return 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200 text-sm';
            return '';
        },

        attendanceLabel(a) {
            if (a === 'P') return 'Presenza';
            if (a === 'R') return 'Ritardo';
            if (a === 'U') return 'Uscita';
            if (a === 'A') return 'Assenza';
            return '';
        },

        openModal(event, eventType) {
            this.modalTitle = eventType === 'homework' ? 'Dettagli compito' : 'Dettagli annotazione';
            this.modalDescription = event.description || event.notes || '';
            // Compiti: title e description arrivano dallo stesso campo, evita il doppione
            if (this.modalDescription === this.modalTitle) this.modalDescription = '';
            this.modalAuthor = event.author || event.authorName || event.teacher || event.teacherName || '';
            this.modalPubDate = event.date || event.published_date || 'N.D.';
            this.modalDueDate = event.due_date || event.expiryDate || event.date || 'N.D.';
            this.modalIsTask = eventType === 'homework';

            // Determina il colore del modal in base al tipo di evento (passato esplicitamente dal template)
            // Eventi docenti/annotazioni: usare BLUE-500 (#3b82f6)
            // Compiti: usare AMBER-500 (#f59e0b) come i bottoni dei compiti
            const isHomework = eventType === 'homework';
            if (isHomework) {
                this.modalBorderStyle = 'border-width: 1px; border-style: solid; border-top-width: 3px; border-bottom-width: 0px; border-left-color: #f59e0b !important; border-right-color: #f59e0b !important; border-top-color: #f59e0b !important;';
                this.modalBannerClass = 'bg-amber-50 dark:bg-amber-950/40 border-amber-500 text-amber-800 dark:text-amber-200';
                this.modalDividerClass = 'divider-homework';
                this.modalBannerText = 'Compito';
            } else {
                this.modalBorderStyle = 'border-width: 1px; border-style: solid; border-top-width: 3px; border-bottom-width: 0px; border-left-color: #3b82f6 !important; border-right-color: #3b82f6 !important; border-top-color: #3b82f6 !important; box-shadow: 0 0 12px #3b82f6;';
                this.modalBannerClass = 'bg-blue-100 dark:bg-blue-900/40 border-blue-500 text-blue-900 dark:text-blue-100';
                this.modalDividerClass = 'divider-note';
                this.modalBannerText = 'Annotazione docente';
            }

            this.modalOpen = true;
        },

        async logout() {
            await fetch(CM_BASE + '/api/auth/logout', { method: 'POST', credentials: 'include' });
            window.location.href = CM_BASE + '/login';
        },
    };
}
</script>

<?php
$scripts = ob_get_clean();
require __DIR__ . '/base.php';
