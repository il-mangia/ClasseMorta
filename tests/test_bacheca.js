// Test della pagina Bacheca (templates/bacheca.php): filtri, viste già lette,
// selettore vista griglia/lista. Estrae lo script reale di bacheca() dal template
// e stubba fetch, senza DOM: `node tests/test_bacheca.js`.
const fs = require('fs');
const path = require('path');
const assert = require('assert');

const tpl = fs.readFileSync(path.join(__dirname, '..', 'templates', 'bacheca.php'), 'utf8');
const match = tpl.match(/<script nonce="<\?= \$nonce \?>">([\s\S]*?)<\/script>/);
assert(match, 'blocco <script> non trovato in bacheca.php');
eval(match[1]);

// Pallino verde per le lette e bottoni con aria-pressed nel markup reale.
assert(tpl.includes("notice.read ? 'bg-green-500' : 'bg-red-500'"), 'pallino verde/rosso nel template');
assert(tpl.includes(':aria-pressed="view === \'grid\'"'), 'aria-pressed sul bottone griglia');
assert(tpl.includes(':aria-pressed="view === \'list\'"'), 'aria-pressed sul bottone lista');
// Le due sezioni cambiano griglia/lista col selettore vista (prima "Tutte" usava space-y-3 statico).
// Vista Griglia: 1 colonna base + 2 su tablet + 3 su desktop (la base evita la colonna auto che
// sforava su mobile). Vista Lista: colonna unica.
assert(tpl.includes("view === 'list' ? 'grid-cols-1' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3'"), 'entrambe le sezioni cambiano griglia/lista col selettore vista');
// Titolo/riga cliccabile con la stessa viewNotice dell'occhio, download separato.
assert((tpl.match(/@click="viewNotice\(notice\)"/g) || []).length >= 4, 'click titolo e occhio in entrambe le sezioni');
assert((tpl.match(/@click="downloadNotice\(/g) || []).length >= 2, 'download resta azione separata');

global.CM_BASE = '';
global.window = { location: { href: '' } };
global.URL.createObjectURL = () => 'blob:fake';
global.URL.revokeObjectURL = () => {};

const notices = [
    { id: 1, title: 'Circolare uno', date: '2026-12-01', read: false, evtCode: 'CF', has_attachment: true, number: 341 },
    { id: 2, title: 'Circolare due', date: '2026-12-05', read: false, evtCode: 'CF', has_attachment: true, number: 342 },
    { id: 3, title: 'Circolare tre', date: '2026-12-08', read: false, evtCode: 'CF', has_attachment: true, number: 343 },
    { id: 4, title: 'Circolare quattro', date: '2026-12-10', read: false, evtCode: 'CF', has_attachment: true, number: 344 },
    { id: 5, title: 'Circolare cinque', date: '2026-12-11', read: true, evtCode: 'CF', has_attachment: true, number: 345 },
    { id: 6, title: 'Avviso sei', date: '2026-12-12', read: true, evtCode: 'CF', has_attachment: false, number: 346 },
];

let blobType = 'application/pdf';
let downloadOk = true;
let noticesData = notices;
global.fetch = async (url) => {
    const u = String(url);
    if (u.includes('/noticeboard/read')) return { ok: true, json: async () => ({}) };
    if (u.includes('/download')) return { ok: downloadOk, blob: async () => ({ type: blobType }) };
    if (u.includes('/noticeboard')) return { ok: true, json: async () => noticesData };
    return { ok: true, json: async () => ({}) };
};

const tick = () => new Promise(r => setTimeout(r, 20));

(async () => {
    const page = bacheca();
    await page.loadStats();

    // Default: vista griglia, "Tutte" include nuove e già lette (verdi).
    assert.strictEqual(page.view, 'grid', 'vista di default: griglia');
    assert.strictEqual(page.total_notices, 6, 'conteggio totale');
    assert.strictEqual(page.unread_notices, 4, 'conteggio nuove');
    assert.deepStrictEqual(page.filtered(page.total_list).map(n => n.id), [1, 2, 3, 4, 5, 6], 'filtro Tutte include le lette');

    page.filters.read = 'read';
    assert.deepStrictEqual(page.filtered(page.total_list).map(n => n.id), [5, 6], 'filtro Già lette');
    page.filters.read = 'unread';
    assert.deepStrictEqual(page.filtered(page.total_list).map(n => n.id), [1, 2, 3, 4], 'filtro Da leggere');
    page.filters.read = '';

    // Ricerca per numero (etichetta "numero o titolo"): prima del fix cercava solo nel titolo.
    page.filters.q = '346';
    assert.deepStrictEqual(page.filtered(page.total_list).map(n => n.id), [6], 'ricerca per numero trova la circolare letta');
    page.filters.q = '';

    // Passaggio a lista: stessi elementi, filtri conservati.
    page.setView('list');
    assert.strictEqual(page.view, 'list', 'vista lista attiva');
    assert.deepStrictEqual(page.filtered(page.total_list).map(n => n.id), [1, 2, 3, 4, 5, 6], 'lista: stessi elementi di Tutte');
    page.setView('grid');
    assert.strictEqual(page.view, 'grid', 'ritorno a griglia');

    // Anteprima su una nuova: segna come letta, esce dalle nuove, resta in Tutte.
    page.viewNotice(page.total_list[0]);
    await tick();
    assert.strictEqual(page.total_list[0].read, true, 'anteprima segna come letta');
    assert.deepStrictEqual(page.unread_list.map(n => n.id), [2, 3, 4], 'esce dalle nuove dopo l anteprima');
    assert(page.filtered(page.total_list).some(n => n.id === 1), 'resta visibile in Tutte (verde)');
    assert.strictEqual(page.pdfViewer.visible, true, 'modale aperta');
    assert.strictEqual(page.pdfViewer.src, 'blob:fake', 'PDF caricato nella modale');
    page.closePDFViewer();

    // Anteprima su una già letta: la modale si apre comunque.
    page.viewNotice(page.total_list[4]);
    await tick();
    assert.strictEqual(page.pdfViewer.visible, true, 'modale si apre anche per una già letta');
    page.closePDFViewer();

    // Risposta HTML (pagina di blocco scambiata per allegato): mai in iframe,
    // mostra il testo della comunicazione invece dell'errore.
    blobType = 'text/html';
    page.viewNotice(page.total_list[4]);
    await tick();
    assert.strictEqual(page.pdfViewer.src, '', 'HTML di blocco non finisce in iframe');
    assert.strictEqual(page.pdfViewer.kind, 'text', 'HTML di blocco passa a modalità testo');
    assert.strictEqual(page.pdfViewer.has_attachment, false, 'con testo di fallback niente bottone Scarica a vuoto');
    assert.strictEqual(page.pdfViewer.date, '2026-12-11', 'data della comunicazione esposta in modale');
    page.closePDFViewer();

    // MIME vuoto (es. octet-stream di un errore upstream): mai iframe "PDF" vuoto.
    blobType = '';
    page.viewNotice(page.total_list[4]);
    await tick();
    assert.strictEqual(page.pdfViewer.kind, 'text', 'MIME vuoto passa a modalità testo');
    assert.strictEqual(page.pdfViewer.src, '', 'MIME vuoto non finisce in iframe');
    assert.strictEqual(page.pdfViewer.has_attachment, false, 'MIME vuoto: niente Scarica');
    page.closePDFViewer();

    // Download HTTP non ok (es. allegato negato): testo + niente Scarica a vuoto.
    downloadOk = false;
    page.viewNotice(page.total_list[4]);
    await tick();
    assert.strictEqual(page.pdfViewer.kind, 'text', 'download fallito mostra il testo');
    assert.strictEqual(page.pdfViewer.has_attachment, false, 'download fallito: niente Scarica');
    page.closePDFViewer();
    downloadOk = true;
    blobType = 'application/pdf';

    // Senza allegato: messaggio visibile invece di click senza risposta.
    page.viewNotice(page.total_list[5]);
    await tick();
    assert.strictEqual(page.pdfViewer.visible, true, 'modale visibile anche senza allegato');
    assert.strictEqual(page.pdfViewer.kind, 'text', 'mostra modalità testo quando non c\'è allegato');
    assert.strictEqual(page.pdfViewer.message, '', 'messaggio vuoto quando non c\'è testo');
    assert.strictEqual(page.pdfViewer.has_attachment, false, 'has_attachment è false quando non c\'è allegato');

    // --- Caricamento a incrementi: 30 circolari (18 nuove, 12 lette) ---
    assert((tpl.match(/Mostra più/g) || []).length >= 2, 'bottoni Mostra più nelle due sezioni');
    assert(tpl.includes('aria-label="Mostra più circolari non lette"'), 'aria-label sezione nuove');
    assert(tpl.includes('aria-label="Mostra più circolari"'), 'aria-label sezione tutte');
    noticesData = Array.from({ length: 30 }, (_, i) => ({
        id: 100 + i, title: 'Circolare ' + (i + 1), date: '2026-12-01',
        read: i >= 18, evtCode: 'CF', has_attachment: true, number: 400 + i,
    }));
    const big = bacheca();
    let watchCb = null;
    big.$watch = (expr, cb) => { watchCb = cb; };
    await big.init();
    assert.strictEqual(big.shownUnread, 12, 'sezione nuove: prima tranche da 12');
    assert.strictEqual(big.shownTotal, 12, 'sezione tutte: prima tranche da 12');
    assert.strictEqual(big.visibleItems(big.filtered(big.unread_list), big.shownUnread).length, 12, 'prime 12 nuove visibili');
    assert.strictEqual(big.visibleItems(big.filtered(big.total_list), big.shownTotal).length, 12, 'prime 12 totali visibili');

    big.showMore('total');
    assert.strictEqual(big.visibleItems(big.filtered(big.total_list), big.shownTotal).length, 24, 'Mostra più: 24 totali');
    big.showMore('total');
    assert.strictEqual(big.visibleItems(big.filtered(big.total_list), big.shownTotal).length, 30, 'Mostra più: tutte le 30');
    assert(!(big.filtered(big.total_list).length > big.shownTotal), 'bottone assente a fine elenco totale');

    big.showMore('unread');
    assert.strictEqual(big.visibleItems(big.filtered(big.unread_list), big.shownUnread).length, 18, 'Mostra più nuove: tutte le 18');
    assert(!(big.filtered(big.unread_list).length > big.shownUnread), 'bottone assente a fine elenco nuove');

    // Cambio vista: la tranche espansa non si resetta.
    big.setView('list');
    assert.strictEqual(big.shownTotal >= 30 && big.shownUnread >= 18, true, 'cambio vista non resetta le tranche');

    // Cambio filtro (watch su filters): reset alla prima tranche.
    big.filters.q = 'Circolare 3';
    assert(watchCb, 'watch su filters registrata in init');
    watchCb();
    assert.strictEqual(big.shownUnread, 12, 'reset tranche nuove al cambio filtro');
    assert.strictEqual(big.shownTotal, 12, 'reset tranche totale al cambio filtro');

    console.log('test_bacheca.js: OK');
})().catch(e => { console.error(e); process.exit(1); });
