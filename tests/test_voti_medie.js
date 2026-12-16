// Test della vista "Medie per Materia" e del caricamento voti (templates/voti.php).
// Estrae lo script reale di votiPage() dal template, stubba fetch e verifica:
// - medie per materia con voti numerici, in codice lettera (b/ds) e non numerici;
// - risposta di errore dell'API: messaggio leggibile (loadError), niente crash;
// - lista vuota e shape non-array non rompono lo stato.
// Uso: `node tests/test_voti_medie.js`
const fs = require('fs');
const CM_GRADES = require('../static/grade-stats.js');
const path = require('path');
const assert = require('assert');

const tpl = fs.readFileSync(path.join(__dirname, '..', 'templates', 'voti.php'), 'utf8');
const match = tpl.match(/<script nonce="<\?= \$nonce \?>">([\s\S]*?)<\/script>/);
assert(match, 'blocco <script> non trovato in voti.php');
eval(match[1]);

// Struttura: il div della scheda "Elenco voti" deve chiudersi PRIMA della sezione
// Medie (altrimenti Medie/Scrutini sono annidati dentro il div x-show="voti" e
// spariscono quando si cambia scheda: il bug segnalato dal proprietario).
{
    const start = tpl.indexOf('x-show="activeView === \'voti\'"');
    const end = tpl.indexOf('<!-- Medie per Materia Tab -->');
    assert(start >= 0 && end > start, 'marcatori scheda voti/medie non trovati');
    const segment = tpl.slice(start, end);
    const opens = (segment.match(/<div[\s>]/g) || []).length;
    const closes = (segment.match(/<\/div>/g) || []).length;
    assert.strictEqual(closes, opens + 1, `scheda voti non chiusa prima di Medie (aperture=${opens}, chiusure=${closes})`);
}

global.CM_BASE = '';
global.window = { location: { search: '' } };

function grade(subject, value, period, date) {
    return { id: subject + date, subject, value, period, date, description: '', type: 'Verifica', teacher: '' };
}

const syntheticGrades = [
    grade('MATEMATICA', 'b', 'Primo periodo', '2026-10-01'),   // codice lettera: vale 8 (gradeNumber)
    grade('MATEMATICA', 'ds', 'Primo periodo', '2026-10-02'),  // codice lettera: vale 9
    grade('MATEMATICA', '5', 'Secondo periodo', '2027-01-10'), // numerico: 5
    grade('ITALIANO', 'Ottimo', 'Primo periodo', '2026-10-03'), // parola non numerica: esclusa
    grade('ITALIANO', 'nc', 'Primo periodo', '2026-10-04'),     // non a voto: escluso
    grade('STORIA', 'x', 'Primo periodo', '2026-10-05'),        // nessun valore numerico: materia assente
];

let fetchImpl = async () => ({ ok: true, json: async () => syntheticGrades });
global.fetch = (...args) => fetchImpl(...args);

(async () => {
    const page = votiPage();
    page.$nextTick = async () => {};
    await page.loadGrades();

    assert.strictEqual(page.loadError, '', 'nessun errore con risposta valida');
    const mat = page.subjectPeriodStats.find(s => s.subject === 'MATEMATICA');
    assert(mat, 'MATEMATICA presente nelle medie per materia');
    assert.strictEqual(mat.overallAverage, '7.33', `media complessiva MATEMATICA attesa 7.33, ottenuta ${mat.overallAverage}`);
    assert.deepStrictEqual(
        mat.periodAverages.map(p => [p.period, p.average, p.count]),
        [['Primo periodo', '8.50', 2], ['Secondo periodo', '5.00', 1]],
        'medie per periodo di MATEMATICA (lettere b/ds conteggiate)',
    );
    // Coerenza medie: stesso criterio della dashboard e della scheda Medie
    // (gradeNumber include i codici lettera) anche per stats e medie di periodo.
    // Prima della correzione stats.average era 5.00 (solo il voto numerico).
    assert.strictEqual(page.stats.average, '7.33', `media elenco voti con codici lettera attesa 7.33, ottenuta ${page.stats.average}`);
    assert.strictEqual(page.periodStats.overallAverage, '7.33', 'media periodo complessiva con codici lettera');
    assert.deepStrictEqual(
        page.periodStats.periodAverages.map(p => [p.period, p.average, p.count]),
        [['Primo periodo', '8.50', 2], ['Secondo periodo', '5.00', 1]],
        'medie di periodo con codici lettera b/ds conteggiati',
    );
    assert(!page.subjectPeriodStats.some(s => s.subject === 'ITALIANO'), 'ITALIANO senza voti numerici assente');
    assert(!page.subjectPeriodStats.some(s => s.subject === 'STORIA'), 'STORIA senza voti numerici assente');
    assert.strictEqual(page.subjectGeneralAverage(), '7.33', 'banner con una sola materia valida: la sua media');

    // Click sulla materia: vai all'elenco voti filtrato per quella materia (#34 follow-up).
    page.openSubjectGrades('MATEMATICA');
    assert.strictEqual(page.activeView, 'voti', 'click materia: vista elenco voti');
    assert.strictEqual(page.filters.subject, 'MATEMATICA', 'click materia: filtro materia impostato');
    assert(page.filteredGrades.length > 0 && page.filteredGrades.every(g => g.subject === 'MATEMATICA'), 'elenco filtrato solo MATEMATICA');

    // Caso discriminante: A=9.00 con 1 voto, B=5.00 con 3 voti.
    // Media ponderata per voti = 6.00; media delle medie per materia = 7.00.
    const disc = votiPage();
    disc.$nextTick = async () => {};
    fetchImpl = async () => ({
        ok: true,
        json: async () => [
            grade('MATEMATICA', '9', 'Primo periodo', '2026-10-01'),
            grade('ITALIANO', '5', 'Primo periodo', '2026-10-01'),
            grade('ITALIANO', '5', 'Primo periodo', '2026-10-02'),
            grade('ITALIANO', '5', 'Primo periodo', '2026-10-03'),
            grade('STORIA', 'x', 'Primo periodo', '2026-10-04'),
        ],
    });
    await disc.loadGrades();
    assert.strictEqual(disc.stats.average, '6.00', 'media ponderata per voti (controllo)');
    assert.strictEqual(disc.subjectGeneralAverage(), '7.00', 'banner: media delle medie per materia');

    // Cambio vista verso medie/scrutini: stati e classi tab funzionano.
    page.activeView = 'medie';
    assert.strictEqual(page.activeView, 'medie', 'vista medie attiva');
    page.activeView = 'scrutini';
    assert.strictEqual(typeof page.tabBtnCls('scrutini'), 'string', 'tab scrutini ha classi di stato');
    assert(page.tabBtnCls('scrutini').length > 0, 'tab scrutini non vuota');

    // Errore API (shape non-array, es. sessione scaduta): messaggio leggibile, nessuno stato rotto.
    const failing = votiPage();
    failing.$nextTick = async () => {};
    fetchImpl = async () => ({ ok: false, status: 401, json: async () => ({ detail: 'Sessione scaduta' }) });
    await failing.loadGrades();
    assert.deepStrictEqual(failing.grades, [], 'gradi vuoti su errore API');
    assert(failing.loadError && failing.loadError.length > 0, 'loadError impostato su errore API');
    assert.deepStrictEqual(failing.subjectPeriodStats, [], 'nessuna media su errore API');

    // Lista vuota valida: nessun errore, nessuna media.
    const empty = votiPage();
    empty.$nextTick = async () => {};
    fetchImpl = async () => ({ ok: true, json: async () => [] });
    await empty.loadGrades();
    assert.strictEqual(empty.loadError, '', 'lista vuota non e un errore');
    assert.deepStrictEqual(empty.subjectPeriodStats, [], 'nessuna media con lista vuota');
    assert.strictEqual(empty.subjectGeneralAverage(), '--', 'banner senza voti validi: -- e non NaN');

    const dashboardTemplate = fs.readFileSync(path.join(__dirname, '..', 'templates', 'dashboard.php'), 'utf8');
    const dashboardScript = dashboardTemplate.match(/<script nonce="<\?= \$nonce \?>">([\s\S]*?)<\/script>/);
    assert(dashboardScript, 'script dashboard presente');
    eval(dashboardScript[1]);

    const fixtures = [
        { ...grade('Storia', '4', 'Primo periodo', '2026-10-01'), weight_factor: 50 },
        { ...grade('Storia', '7-', 'Primo periodo', '2026-10-02'), decimal_value: 6.75, weight_factor: 100 },
        { ...grade('Storia', '3', 'Primo periodo', '2026-10-03'), no_average: true },
        { ...grade('Storia', '3', 'Primo periodo', '2026-10-04'), color: 'blue' },
        { ...grade('Storia', '3', 'Primo periodo', '2026-10-05'), canceled: true },
        { ...grade('Storia', '3', 'Primo periodo', '2026-10-06'), weight_factor: 0 },
        { ...grade('Religione', 'dc', 'Primo periodo', '2026-10-01'), no_average: true },
        grade('Storia', '3abc', 'Primo periodo', '2026-10-07'),
    ];
    fetchImpl = async url => ({ ok: true, json: async () => url.endsWith('/grades') ? fixtures : [] });
    const main = dashboard();
    const weighted = votiPage();
    weighted.$nextTick = async () => {};
    await Promise.all([main.loadStats(), weighted.loadGrades()]);
    assert.strictEqual(weighted.subjectPeriodStats.find(s => s.subject === 'Storia').overallAverage, '5.83');
    assert.strictEqual(weighted.subjectPeriodStats.find(s => s.subject === 'Religione').overallAverage, '7.00');
    assert.strictEqual(main.stats.media_general, '6.42');
    assert.strictEqual(main.stats.media_general, weighted.subjectGeneralAverage());
    assert.strictEqual(main.stats.media_votes, weighted.stats.average);
    assert.strictEqual(weighted.trends[fixtures[1].id], 'up');
    assert.strictEqual(weighted.trends[fixtures[3].id], undefined);

    weighted.grades = [
        grade('A', '4', 'Primo periodo', '2026-10-01'),
        grade('A', '4,5', 'Primo periodo', '2026-10-02'),
        grade('A', '10', 'Primo periodo', '2026-10-03'),
        grade('B', '10', 'Primo periodo', '2026-10-01'),
    ];
    weighted.calculateSubjectPeriodStats();
    assert.strictEqual(weighted.subjectGeneralAverage(), '8.08', 'arrotonda solo la media finale');

    assert.deepStrictEqual(['o', 'ds', 'b', 'dc', 's', 'i', 'np'].map(value => CM_GRADES.score({ value })), [10, 9, 8, 7, 6, 5.5, 4]);

    window.location.search = '?view=scrutini';
    let reportCalls = 0;
    fetchImpl = async url => {
        assert(url.endsWith('/scrutini'));
        reportCalls++;
        return { ok: true, json: async () => [{ id: 1, title: 'Pagella di prova' }] };
    };
    const scrutini = votiPage();
    await scrutini.init();
    await scrutini.openScrutini();
    assert.strictEqual(scrutini.activeView, 'scrutini');
    assert.strictEqual(scrutini.scrutini[0].title, 'Pagella di prova');
    assert.strictEqual(reportCalls, 1, 'nessuna richiesta duplicata agli scrutini');

    console.log('test_voti_medie.js: OK');
})().catch(e => { console.error(e); process.exit(1); });
