// Test delle viste Giorno/Settimana/Mese dell'agenda (templates/agenda.php).
// Estrae lo script reale di agendaPage() dal template, stubba fetch del calendario
// con giorni sintetici e verifica ancora, navigazione coerente e mese extra
// della settimana a cavallo. Uso: `node tests/test_agenda_viste.js`
const fs = require('fs');
const path = require('path');
const assert = require('assert');

const tpl = fs.readFileSync(path.join(__dirname, '..', 'templates', 'agenda.php'), 'utf8');
const match = tpl.match(/<script nonce="<\?= \$nonce \?>">([\s\S]*?)<\/script>/);
assert(match, 'blocco <script> non trovato in agenda.php');
eval(match[1]);

global.CM_BASE = '';
global.window = { location: { search: '' } };

function makeMonthDays(ym) {
    const [y, m] = ym.split('-').map(Number);
    const dim = new Date(y, m, 0).getDate();
    const days = [];
    for (let d = 1; d <= dim; d++) {
        const dt = new Date(y, m - 1, d);
        const date = `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
        const events = date === '2027-01-01'
            ? [{ id: 99, title: 'Evento gennaio esempio', subject: 'GENERALE' }]
            : [];
        days.push({
            date, day: d, weekday: (dt.getDay() + 6) % 7,
            is_today: false, attendance: null, events, homework: [],
        });
    }
    return days;
}

global.fetch = async (url) => {
    const ym = String(url).match(/month=(\d{4}-\d{2})/)[1];
    return { ok: true, json: async () => ({ month: ym, days: makeMonthDays(ym), attendance_available: false }) };
};

const tick = () => new Promise(r => setTimeout(r, 30));

(async () => {
    const page = agendaPage();
    page.month = '2026-12';
    page.anchorDate = '2026-12-31'; // giovedì: la sua settimana arriva al 2027-01-03
    await page.load();
    assert.strictEqual(page.viewMode, 'month', 'default: vista mese');
    assert.strictEqual(page.rangeLabel, page.monthLabel, 'label mese invariata in vista mese');

    // CSS pill in puro CSS (niente @apply runtime) + chip mese con clamp.
    assert(!tpl.includes('@apply mb-1'), 'event-pill senza @apply non compilabile');
    assert(tpl.includes('.cm-month .event-pill'), 'clamp 2 righe solo in vista mese');
    assert(tpl.includes('Nascondi banner consensi'), 'X sul banner consensi');

    // "+N eventi" in vista mese: openDay apre il dettaglio del giorno.
    page.openDay({ date: '2026-12-15' });
    await tick();
    assert.strictEqual(page.viewMode, 'day', 'openDay dalla cella mese apre la vista giorno');
    assert.strictEqual(page.anchorDate, '2026-12-15', 'openDay ancora al giorno della cella');
    page.setView('month');
    page.anchorDate = '2026-12-31';

    // Settimana a cavallo di mese: carica gennaio come mese extra.
    page.setView('week');
    await tick();
    assert.deepStrictEqual(
        page.weekDays.map(d => d.date),
        ['2026-12-28', '2026-12-29', '2026-12-30', '2026-12-31', '2027-01-01', '2027-01-02', '2027-01-03'],
        'settimana lunedi-domenica con spillover di gennaio',
    );
    assert(page.weekDays.some(d => (d.events || []).some(e => e.id === 99)), 'evento del 1 gennaio caricato dal mese extra');
    assert(page.rangeLabel.includes('28 dicembre') && page.rangeLabel.includes('2027'), `label settimana: ${page.rangeLabel}`);

    // Frecce in settimana: +7 giorni e cambio mese base.
    page.nextView();
    await tick();
    assert.strictEqual(page.anchorDate, '2027-01-07', 'freccia settimana: +7 giorni');
    assert.strictEqual(page.month, '2027-01', 'mese base aggiornato alla settimana successiva');

    // Vista giorno: ancora e freccia da un giorno.
    page.setView('day');
    await tick();
    assert.strictEqual(page.anchorDay.date, '2027-01-07', 'giorno ancora');
    page.prevView();
    await tick();
    assert.strictEqual(page.anchorDate, '2027-01-06', 'freccia giorno: -1 giorno');

    // Oggi: ancora a oggi e vista contenente oggi.
    page.goToday();
    await tick();
    assert.strictEqual(page.anchorDate, page.todayStr, 'Oggi imposta l ancora a oggi');
    assert.strictEqual(page.isTodayView, true, 'vista su oggi');

    // In mese le frecce tornano a spostare il mese.
    page.setView('month');
    const before = page.month;
    page.nextView();
    await tick();
    assert.notStrictEqual(page.month, before, 'freccia mese: cambia mese');

    console.log('test_agenda_viste.js: OK');
})().catch(e => { console.error(e); process.exit(1); });
