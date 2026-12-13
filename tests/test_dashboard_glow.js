// Test bagliore dashboard (templates/dashboard.php, .cm-bg-glow): la caduta
// dell'alpha deve essere morbida (stop intermedi, coda a transparent 100%),
// niente fine netta al 70% (contorno ellittico). Inoltre il bagliore deve
// salire dietro la navbar fino all'angolo (0,0): box a top -4.5rem (altezza
// header), wrapper senza overflow-hidden che lo tagli a y=72, griglia SVG
// estesa in alto allo stesso modo.
// `node tests/test_dashboard_glow.js`.
const fs = require('fs');
const path = require('path');
const assert = require('assert');

const tpl = fs.readFileSync(path.join(__dirname, '..', 'templates', 'dashboard.php'), 'utf8');

assert(!tpl.includes('transparent 70%'), 'niente fine netta del gradiente a transparent 70%');
assert(tpl.includes('.cm-bg-glow { position: absolute; top: -4.5rem;'),
    'bagliore esteso sopra il wrapper fino all angolo pagina (0,0), dietro la navbar');
assert(!tpl.includes('overflow-hidden" x-data="dashboard()"'),
    'wrapper senza overflow-hidden: niente clip del bagliore a y=72');
assert(tpl.includes('style="top: -4.5rem"'),
    'griglia SVG estesa sopra y=72 come il bagliore, niente linea a y=72');
for (const rule of ['.cm-bg-glow {', '.dark .cm-bg-glow {']) {
    const line = tpl.split('\n').find(l => l.includes(rule));
    assert(line, `regola ${rule} presente`);
    assert((line.match(/transparent 100%/g) || []).length === 2,
        `${rule}: entrambi i bagliori (alto-sinistra e basso-destra) finiscono a transparent 100%`);
    assert((line.match(/rgba\(220,38,38,\.[^)]+\) \d+%/g) || []).length >= 6,
        `${rule}: stop intermedi per la caduta morbida`);
}

console.log('test_dashboard_glow.js: OK');
