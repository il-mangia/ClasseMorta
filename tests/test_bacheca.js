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
global.CM_CSRF_TOKEN = 'csrf-di-test';
const alerts = [];
global.window = { location: { href: '' }, alert: message => alerts.push(message) };
global.confirm = () => true;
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
let rejectedNotice = null;
global.fetch = async (url, options) => {
    const u = String(url);
    if (u.includes('/noticeboard/read')) {
        const payload = JSON.parse(options.body);
        assert.strictEqual(payload.csrf, CM_CSRF_TOKEN, 'la richiesta include il token CSRF');
        return { ok: payload.notice_id !== rejectedNotice, json: async () => ({}) };
    }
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

    // --- Paginazione (stile lezioni): 30 circolari (18 nuove, 12 lette), perPage 12 ---
    // I vecchi pulsanti "Mostra più" sono stati sostituiti con la nav di paginazione.
    assert.strictEqual((tpl.match(/Mostra più/g) || []).length, 0, 'niente bottone "Mostra più"');
    assert(tpl.includes('@click="prevPage(\'unread\')"'), 'nav: bottone Precedente sezione nuove');
    assert(tpl.includes('@click="nextPage(\'total\')"'), 'nav: bottone Successiva sezione tutte');
    assert(tpl.includes('@click="gotoPage(\'total\', p)"'), 'nav: goto numerato sezione tutte');
    assert(tpl.includes("x-for=\"p in pageRange(unreadPage, pageCount(filtered(unread_list)))\""), 'nav: pageRange sezione nuove');
    assert(tpl.includes("@click=\"jumpPrev('unread')\""), 'nav: pulsante "«" sezione nuove');
    assert(tpl.includes("@click=\"jumpNext('total')\""), 'nav: pulsante "»" sezione tutte');
    assert(tpl.includes("x-show=\"pageWindow('unread').start > 1\""), 'nav: "«" visibile solo se la finestra parte dopo la 1');
    assert(tpl.includes("x-show=\"pageWindow('total').end < pageWindow('total').total\""), 'nav: "»" visibile solo se la finestra finisce prima dell\'ultima');
    assert(tpl.includes("x-for=\"notice in currentPageItems(filtered(total_list), totalPage, perPage)\""), 'x-for su currentPageItems sezione tutte');
    noticesData = Array.from({ length: 30 }, (_, i) => ({
        id: 100 + i, title: 'Circolare ' + (i + 1), date: '2026-12-01',
        read: i >= 18, evtCode: 'CF', has_attachment: true, number: 400 + i,
    }));
    const big = bacheca();
    let watchCb = null;
    big.$watch = (expr, cb) => { watchCb = cb; };
    await big.init();
    assert.strictEqual(big.unreadPage, 1, 'pagina nuove: parte da 1');
    assert.strictEqual(big.totalPage, 1, 'pagina tutte: parte da 1');
    // pageCount: 30 totali -> 3 pagine, 18 nuove -> 2 pagine.
    assert.strictEqual(big.pageCount(big.filtered(big.total_list)), 3, 'pagine totali = 3');
    assert.strictEqual(big.pageCount(big.filtered(big.unread_list)), 2, 'pagine nuove = 2');
    // currentPageItems: finestra corretta per ciascuna pagina.
    assert.deepStrictEqual(big.currentPageItems(big.filtered(big.total_list), 1, big.perPage).map(n => n.id), [100,101,102,103,104,105,106,107,108,109,110,111], 'pagina 1 totali: primi 12');
    assert.deepStrictEqual(big.currentPageItems(big.filtered(big.total_list), 3, big.perPage).map(n => n.id), [124,125,126,127,128,129], 'pagina 3 totali: ultimi 6');
    assert.deepStrictEqual(big.currentPageItems(big.filtered(big.unread_list), 2, big.perPage).map(n => n.id), [112,113,114,115,116,117], 'pagina 2 nuove: restanti 6');
    // Navigazione: nextPage rispetta il limite, prevPage non scende sotto 1.
    big.nextPage('total'); assert.strictEqual(big.totalPage, 2, 'nextPage: tutte -> 2');
    big.nextPage('total'); assert.strictEqual(big.totalPage, 3, 'nextPage: tutte -> 3');
    big.nextPage('total'); assert.strictEqual(big.totalPage, 3, 'nextPage: tutte resta a 3 (limite)');
    big.prevPage('total'); assert.strictEqual(big.totalPage, 2, 'prevPage: tutte -> 2');
    // gotoPage: clamp dentro [1, maxPage].
    big.gotoPage('total', 99); assert.strictEqual(big.totalPage, 3, 'gotoPage > max: clamp a 3');
    big.gotoPage('total', 0);  assert.strictEqual(big.totalPage, 1, 'gotoPage < 1: clamp a 1');
    big.nextPage('unread'); assert.strictEqual(big.unreadPage, 2, 'nextPage: nuove -> 2');
    big.prevPage('unread'); assert.strictEqual(big.unreadPage, 1, 'prevPage: nuove -> 1');
    // pageRange: finestra di 5 numeri, ancorata agli estremi.
    assert.deepStrictEqual(big.pageRange(1, 3), [1, 2, 3], 'pageRange(1,3): solo 3 pagine');
    assert.deepStrictEqual(big.pageRange(3, 3), [1, 2, 3], 'pageRange(3,3): ancorata a fine');
    assert.deepStrictEqual(big.pageRange(5, 10), [3, 4, 5, 6, 7], 'pageRange(5,10): finestra di 5');
    // jumpPrev/jumpNext: salti di finestra come in lezioni.php (« = start-5, » = end+1).
    big.totalPage = 1;  // finestra 1-3 (solo 3 pagine totali)
    assert.deepStrictEqual(big.pageWindow('total'), { start: 1, end: 3, total: 3, page: 1 }, 'pageWindow: finestra alla pagina 1');
    big.jumpNext('total'); assert.strictEqual(big.totalPage, 3, 'jumpNext da p.1 (end 3): clamp a 3');
    big.totalPage = 2;
    big.jumpPrev('total'); assert.strictEqual(big.totalPage, 1, 'jumpPrev da p.2 (start 1) -> clamp a 1');
    big.unreadPage = 1;
    big.jumpPrev('unread'); assert.strictEqual(big.unreadPage, 1, 'jumpPrev con start a 1: resta a 1');
    big.jumpNext('unread'); assert.strictEqual(big.unreadPage, 2, 'jumpNext nuove: end 2 -> 2 (ultima)');
    // Cambio vista: le pagine correnti non si resettano.
    big.totalPage = 3; big.setView('list');
    assert.strictEqual(big.totalPage, 3, 'cambio vista non resetta la pagina');
    // Cambio filtro (watch su filters): reset alla prima pagina.
    big.filters.q = 'Circolare 3';
    assert(watchCb, 'watch su filters registrata in init');
    watchCb();
    assert.strictEqual(big.unreadPage, 1, 'reset pagina nuove al cambio filtro');
    assert.strictEqual(big.totalPage, 1, 'reset pagina totale al cambio filtro');

    rejectedNotice = 3;
    await page.confirmMarkAllAsRead();
    assert.deepStrictEqual(page.unread_list.map(notice => notice.id), [3]);
    assert.strictEqual(page.unread_notices, 1, 'il server non ha confermato una lettura');
    assert.strictEqual(alerts.length, 1, 'avviso di errore parziale');
    await page.downloadNotice(3);
    assert.strictEqual(window.location.href, '', 'il download non parte se la lettura fallisce');
    rejectedNotice = null;
    await page.confirmMarkAllAsRead();
    assert.strictEqual(page.unread_notices, 0, 'le letture fallite possono essere ritentate');

    console.log('test_bacheca.js: OK');
})().catch(e => { console.error(e); process.exit(1); });
