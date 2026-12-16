// Test del conteggio "Eventi in agenda" (templates/dashboard.php, issue #35).
// Estrae lo script reale di dashboard() dal template, stubba fetch e verifica
// che loadStats() conti solo gli eventi da oggi in poi (formato grezzo
// ClasseViva `evtDatetimeBegin` e formato `date`): `node tests/test_dashboard_agenda_count.js`.
const fs = require('fs');
const CM_GRADES = require('../static/grade-stats.js');
const path = require('path');
const assert = require('assert');

const tpl = fs.readFileSync(path.join(__dirname, '..', 'templates', 'dashboard.php'), 'utf8');
const match = tpl.match(/<script nonce="<\?= \$nonce \?>">([\s\S]*?)<\/script>/);
assert(match, 'blocco <script> non trovato in dashboard.php');

global.CM_BASE = '';
eval(match[1]);

function isoDay(offset) {
    const d = new Date();
    d.setDate(d.getDate() + offset);
    const pad = n => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

(async () => {
    const yesterday = isoDay(-1);
    const today = isoDay(0);
    const tomorrow = isoDay(1);

    const agenda = [
        { evtDatetimeBegin: `${yesterday}T08:00:00` }, // passato (grezzo) -> escluso
        { evtDatetimeBegin: `${today}T08:00:00` },     // oggi (grezzo) -> contato
        { evtDatetimeBegin: `${tomorrow}T08:00:00` },  // futuro (grezzo) -> contato
        { date: tomorrow },                            // futuro (formattato) -> contato
        { date: yesterday },                           // passato (formattato) -> escluso
        {},                                            // senza data -> escluso
    ];

    const grades = [
        { subject: 'Matematica', value: '7' },
        { subject: 'Matematica', value: '5' },
        { subject: 'Italiano', value: '8' },
        { subject: 'Storia', value: 'x' }, // non numerico: escluso dalle medie
    ];

    global.fetch = async (url) => ({
        ok: true,
        json: async () => {
            const u = String(url);
            if (u.includes('/agenda')) return agenda;
            if (u.includes('/grades')) return grades;
            if (u.includes('/preferences')) return { clock: 'digital', media: 'subjects' };
            return [];
        },
    });

    const page = dashboard();
    await page.loadStats();
    assert.strictEqual(page.stats.agenda_count, 3, `attesi 3 eventi futuri, ottenuti ${page.stats.agenda_count}`);

    // Issue #34: medie calcolate e preferenze caricate (orologio/media).
    assert.strictEqual(page.stats.media_votes, '6.67', `media voti attesa 6.67, ottenuta ${page.stats.media_votes}`);
    assert.deepStrictEqual(
        page.stats.media_subjects,
        [{ subject: 'Italiano', average: '8.00' }, { subject: 'Matematica', average: '6.00' }],
        'medie per materia ordinate per nome',
    );
    await page.loadPreferences();
    assert.strictEqual(page.prefs.clock, 'digital', 'preferenza orologio digitale caricata');
    assert.strictEqual(page.prefs.media, 'subjects', 'preferenza media materie caricata');

    // Issue #40: soglia mezzanotte Europe/Rome (niente regola 14:00), weekend saltato.
    assert(!tpl.includes('hour >= 14'), 'nessuna soglia 14:00 nel template');
    const RealDate = Date;
    const mockNow = (iso) => {
        const fixed = new RealDate(iso).getTime();
        global.Date = class extends RealDate {
            constructor(...args) { super(...(args.length ? args : [fixed])); }
            static now() { return fixed; }
        };
    };
    try {
        mockNow('2026-12-14T15:00:00+01:00'); // lunedi pomeriggio a Roma
        assert.strictEqual(page.nextSchoolDayString(), '2026-12-14', 'pomeriggio: resta il giorno corrente (niente anticipo al giorno dopo)');
        assert(page.nextSchoolDayLabel().startsWith('Lunedì') && page.nextSchoolDayLabel().includes('14'), `label esplicita: ${page.nextSchoolDayLabel()}`);
        mockNow('2026-12-13T23:30:00Z'); // 00:30 Europe/Rome del lunedi
        assert.strictEqual(page.nextSchoolDayString(), '2026-12-14', 'passata mezzanotte Rome: riferimento al nuovo giorno');
        mockNow('2026-12-12T10:00:00+01:00'); // sabato
        assert.strictEqual(page.nextSchoolDayString(), '2026-12-14', 'sabato -> lunedi successivo');
        mockNow('2026-12-13T10:00:00+01:00'); // domenica
        assert.strictEqual(page.nextSchoolDayString(), '2026-12-14', 'domenica -> lunedi successivo');
    } finally {
        global.Date = RealDate;
    }

    console.log('test_dashboard_agenda_count.js: OK');
})().catch(e => { console.error(e); process.exit(1); });
