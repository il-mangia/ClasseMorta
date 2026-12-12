// Test della pagina Materiali (templates/materiali.php): flatten, filtro Materia
// (materia vera dal docente), ordinamento primario per materia in lista e
// cartelle, id di download (contentId) e kind anteprima.
// Estrae lo script reale di materialiPage() dal template, stubba fetch:
// `node tests/test_materiali.js`
const fs = require('fs');
const path = require('path');
const assert = require('assert');

const tpl = fs.readFileSync(path.join(__dirname, '..', 'templates', 'materiali.php'), 'utf8');
const match = tpl.match(/<script nonce="<\?= \$nonce \?>">([\s\S]*?)<\/script>/);
assert(match, 'blocco <script> non trovato in materiali.php');
eval(match[1]);

// La modale ha un esito leggibile (con download) per i tipi non supportati.
assert(tpl.includes('Scarica invece'), 'modale con fallback download per tipi non supportati');
assert((tpl.match(/itemDownloadId\(item\)/g) || []).length >= 4, 'download/preview usano contentId nel template');
assert((tpl.match(/this\.itemDownloadId\(item\)/g) || []).length >= 1, 'preview() chiama this.itemDownloadId');
assert((tpl.match(/@click\.prevent="openPreview\(item\)"/g) || []).length >= 2, 'bottoni anteprima chiamano openPreview');
assert((tpl.match(/x-for="teacher in sortedTeachers\(\)/g) || []).length >= 1, 'sezioni cartelle ordinate per materia (sortedTeachers)');

global.CM_BASE = '';
global.window = { location: { assign() {} } };
global.URL.createObjectURL = () => 'blob:fake';
global.URL.revokeObjectURL = () => {};

// Fixture intrecciate: stessa materia da docenti/cartelle diversi non qui (un docente
// per materia), date che si incrociano tra gruppi; la materia sta sul docente
// (join /subjects lato client), come nei dati reali.
const teachers = [
    {
        teacher_id: 501, teacher_name: 'Docente A', subject: 'MATEMATICA', subjects: ['MATEMATICA'],
        folders: [
            {
                name: 'Cartella 1',
                contents: [
                    { id: 111, object_id: 901, name: 'relazione', type: 'file', share_dt: '2026-12-01', url: null },
                    { id: 112, object_id: 902, name: 'appunti.pdf', type: 'file', share_dt: '2026-12-10', url: null },
                    { id: 113, object_id: 903, name: 'scheda', type: 'link', share_dt: '2026-11-01', url: null },
                ],
            },
            {
                name: 'Cartella extra',
                contents: [
                    { id: 114, object_id: 904, name: 'extra.pdf', type: 'file', share_dt: '2026-12-05', url: null },
                ],
            },
        ],
    },
    {
        teacher_id: 502, teacher_name: 'Docente B', subject: 'FISICA', subjects: ['FISICA'],
        folders: [{
            name: 'Cartella 2',
            contents: [
                { id: 121, object_id: 911, name: 'foto.png', type: 'file', share_dt: '2026-12-05', url: null },
                { id: 122, object_id: 912, name: 'audio.mp3', type: 'file', share_dt: '2026-12-03', url: null },
                { id: 123, object_id: 913, name: 'file10', type: 'file', share_dt: '2026-12-04', url: null },
                { id: 124, object_id: 914, name: 'file2', type: 'file', share_dt: '2026-12-02', url: null },
                { id: 125, object_id: 915, name: 'senza data', type: 'file', share_dt: null, url: null },
            ],
        }],
    },
];

const fetchedUrls = [];
let blobType = 'application/pdf';
global.fetch = async (url) => {
    fetchedUrls.push(String(url));
    return { ok: true, status: 200, json: async () => teachers, blob: async () => ({ type: blobType }) };
};

const tick = () => new Promise(r => setTimeout(r, 20));

(async () => {
    const page = materialiPage();
    await page.load();
    assert.strictEqual(page.teachers.length, 2, 'insegnanti caricati');

    // Flatten: tutti gli elementi, con docente/cartella, materia e indici di raggruppamento.
    const flat = page.getFlatFiles();
    assert.strictEqual(flat.length, 9, 'flatten di tutti i contenuti');
    assert(flat.every(f => f.teacher_name && f.folder_name && f.subject), 'ogni elemento ha docente, cartella e materia');
    assert(flat[0]._teacherIdx === 0 && flat[3]._folderIdx === 1, 'indici docente/cartella presenti');

    // Opzioni filtro Materia: materie vere A-Z, non piu categorie da estensione.
    assert.deepStrictEqual(page.uniqueSubjects, ['FISICA', 'MATEMATICA'], 'opzioni filtro Materia dalle materie vere');

    // Lista piatta: ordine GLOBALE per data (default), senza raggruppamento;
    // a parita di data tie-break docente/cartella; senza-data in coda.
    assert.deepStrictEqual(
        page.filteredFiles.map(f => f.id),
        [112, 114, 121, 123, 122, 124, 111, 113, 125],
        'lista data desc globale: 12-10, poi 12-05 (docente A prima), a seguire decrescente, senza-data in coda',
    );
    page.sortBy = 'name';
    assert.deepStrictEqual(
        page.filteredFiles.map(f => f.id),
        [112, 122, 114, 124, 123, 121, 111, 113, 125],
        'lista per nome globale naturale (file2 prima di file10)',
    );
    page.sortBy = 'date_asc';
    assert.deepStrictEqual(
        page.filteredFiles.map(f => f.id),
        [113, 111, 124, 122, 123, 114, 121, 112, 125],
        'lista data asc globale, senza-data sempre in coda',
    );
    page.sortBy = 'date_desc';

    // Filtro Materia coerente con la chiave di ordinamento.
    page.filterBy.subject = 'MATEMATICA';
    assert.deepStrictEqual(page.filteredFiles.map(f => f.id), [112, 114, 111, 113], 'filtro materia MATEMATICA (ordine data globale nel sottoinsieme)');
    page.filterBy.subject = 'FISICA';
    assert.deepStrictEqual(page.filteredFiles.map(f => f.id), [121, 123, 122, 124, 125], 'filtro materia FISICA (senza-data in coda)');
    page.filterBy.subject = '';

    // Vista cartelle: sezioni docente ordinate per materia, contenuti come in lista.
    assert.deepStrictEqual(page.sortedTeachers().map(t => t.teacher_name), ['Docente B', 'Docente A'], 'sezioni cartelle per materia (FISICA prima)');
    const contents = teachers[0].folders[0].contents;
    assert.deepStrictEqual(page.sortedContents(contents, 'MATEMATICA').map(c => c.id), [112, 111, 113], 'cartelle: data desc dentro la cartella');
    page.filterBy.subject = 'FISICA';
    assert.deepStrictEqual(page.sortedContents(contents, 'MATEMATICA').map(c => c.id), [], 'cartelle: filtro materia esclude gli altri');
    page.filterBy.subject = '';

    // Id download: contentId (verificato sui dati reali), fallback objectId.
    assert.strictEqual(page.itemDownloadId({ id: 111, object_id: 901 }), 111, 'download usa contentId');
    assert.strictEqual(page.itemDownloadId({ object_id: 901 }), 901, 'fallback a objectId senza contentId');
    assert.strictEqual(page.itemDownloadId({ id: 111, object_id: null }), 111, 'contentId con objectId nullo');

    // Kind di anteprima da estensione e da mime.
    assert.strictEqual(page.previewKind({ name: 'appunti.pdf' }), 'pdf', 'kind pdf da nome');
    assert.strictEqual(page.previewKind({ name: 'foto.png' }), 'image', 'kind immagine da nome');
    assert.strictEqual(page.previewKind({ name: 'audio.mp3' }), 'audio', 'kind audio da nome');
    assert.strictEqual(page.previewKind({ name: 'relazione' }), 'other', 'nome senza estensione: other come fallback');
    assert.strictEqual(page.previewKindFromMime('application/pdf'), 'pdf', 'kind pdf da mime');
    assert.strictEqual(page.previewKindFromMime('image/png'), 'image', 'kind immagine da mime');
    assert.strictEqual(page.previewKindFromMime('audio/mpeg'), 'audio', 'kind audio da mime');
    assert.strictEqual(page.previewKindFromMime('application/zip'), null, 'zip: null, ricade sul nome');

    // Anteprima end-to-end (fetch stubbata): apre con kind dal mime e URL con contentId.
    blobType = 'application/pdf';
    fetchedUrls.length = 0;
    await page.openPreview(flat.find(f => f.id === 111));
    await tick();
    assert(fetchedUrls.some(u => u.includes('/didactics/111/download')), `preview scarica con contentId: ${fetchedUrls.join(',')}`);
    assert.strictEqual(page.preview.kind, 'pdf', 'preview: kind pdf dal mime');
    assert.strictEqual(page.preview.src, 'blob:fake', 'preview: sorgente impostata');
    page.closePreview();

    // Seconda anteprima di seguito: il metodo non deve essere stato sovrascritto dallo stato.
    blobType = 'application/zip';
    await page.openPreview(flat.find(f => f.id === 111));
    await tick();
    assert.strictEqual(page.preview.kind, 'other', 'preview: mime non gestibile e nome senza estensione -> other (modale con download)');

    page.closePreview(); // cancella i timer di revoca URL, altrimenti Node resta appeso
    console.log('test_materiali.js: OK');
})().catch(e => { console.error(e); process.exit(1); });
