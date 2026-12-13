// Test bagliore dashboard (templates/dashboard.php, .cm-bg-glow): la caduta
// dell'alpha deve essere morbida (stop intermedi, coda a transparent 100%),
// niente fine netta a "transparent 70%" (contorno ellittico che si leggeva
// come taglio verticale in alto a sinistra sotto la navbar).
// `node tests/test_dashboard_glow.js`.
const fs = require('fs');
const path = require('path');
const assert = require('assert');

const tpl = fs.readFileSync(path.join(__dirname, '..', 'templates', 'dashboard.php'), 'utf8');

assert(!tpl.includes('transparent 70%'), 'niente fine netta del gradiente a transparent 70%');
for (const rule of ['.cm-bg-glow {', '.dark .cm-bg-glow {']) {
    const line = tpl.split('\n').find(l => l.includes(rule));
    assert(line, `regola ${rule} presente`);
    assert((line.match(/transparent 100%/g) || []).length === 2,
        `${rule}: entrambi i bagliori (alto-sinistra e basso-destra) finiscono a transparent 100%`);
    assert((line.match(/rgba\(220,38,38,\.[^)]+\) \d+%/g) || []).length >= 6,
        `${rule}: stop intermedi per la caduta morbida`);
}

console.log('test_dashboard_glow.js: OK');
