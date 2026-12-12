// Test del conteggio "Eventi in agenda" (templates/dashboard.php, issue #35).
// Estrae lo script reale di dashboard() dal template, stubba fetch e verifica
// che loadStats() conti solo gli eventi da oggi in poi (formato grezzo
// ClasseViva `evtDatetimeBegin` e formato `date`): `node tests/test_dashboard_agenda_count.js`.
const fs = require('fs');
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

    global.fetch = async (url) => ({
        ok: true,
        json: async () => (String(url).includes('/agenda') ? agenda : []),
    });

    const page = dashboard();
    await page.loadStats();
    assert.strictEqual(page.stats.agenda_count, 3, `attesi 3 eventi futuri, ottenuti ${page.stats.agenda_count}`);

    console.log('test_dashboard_agenda_count.js: OK');
})().catch(e => { console.error(e); process.exit(1); });
