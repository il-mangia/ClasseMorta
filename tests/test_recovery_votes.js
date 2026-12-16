// Test del pannello "Materie da Recuperare" (templates/voti.php).
// Estrae lo script reale di votiPage() dal template ed esercita
// calculateRecoverySubjects() senza DOM: `node tests/test_recovery_votes.js`.
const fs = require('fs');
const CM_GRADES = require('../static/grade-stats.js');
const path = require('path');
const assert = require('assert');

const tpl = fs.readFileSync(path.join(__dirname, '..', 'templates', 'voti.php'), 'utf8');
const match = tpl.match(/<script nonce="<\?= \$nonce \?>">([\s\S]*?)<\/script>/);
assert(match, 'blocco <script> non trovato in voti.php');
// Il blocco definisce solo votiPage(): nessun accesso DOM finché non si chiama init().
eval(match[1]);

function recoveryFor(values) {
    const page = votiPage();
    page.grades = values.map((v, i) => ({
        id: String(i + 1),
        subject: 'Materia X',
        value: String(v),
        period: 'Primo periodo',
        date: `2026-01-${String(i + 1).padStart(2, '0')}`,
    }));
    page.calculateRecoverySubjects();
    assert.strictEqual(page.recoverySubjects.length, 1, `attesa 1 materia da recuperare per [${values}]`);
    return page.recoverySubjects[0];
}

// Un voto basta: media arrivabile a 6 con un solo voto (comportamento invariato).
let r = recoveryFor([5, 5]);
assert.strictEqual(r.votesNeeded, 1);
assert.strictEqual(r.recoveryHint, 'Per recuperare ti serve almeno un 8.00');

// Il voto singolo supererebbe il 10 (11): servono due voti, 10 + resto.
r = recoveryFor([3, 4]);
assert.strictEqual(r.votesNeeded, 2);
assert.strictEqual(r.recoveryHint, 'Per recuperare ti servono almeno 2 voti: 10 e 7.00');

// Nemmeno con due voti da 10 si torna a 6: ne servono tre.
r = recoveryFor([3, 3, 3]);
assert.strictEqual(r.votesNeeded, 3);
assert.strictEqual(r.recoveryHint, 'Per recuperare ti servono almeno 3 voti: 10, 10 e 7.00');

// Solo due 10 possono salvare la media.
r = recoveryFor([2, 2]);
assert.strictEqual(r.votesNeeded, 2);
assert.strictEqual(r.recoveryHint, 'Per recuperare ti servono almeno 2 voti: 10 e 10.00');

// Il codice "i" vale 5 come nelle medie.
r = recoveryFor(['i', 5]);
assert.strictEqual(r.average, '5.00');
assert.strictEqual(r.votesNeeded, 1);
assert.strictEqual(r.recoveryHint, 'Per recuperare ti serve almeno un 8.00');

// Storia a 5,5: il separatore decimale non deve ridurre la media a 5.
r = recoveryFor(['5,5', '5½']);
assert.strictEqual(r.average, '5.50');
assert.strictEqual(r.recoveryHint, 'Per recuperare ti serve almeno un 7.00');

// I voti al 50% incidono meno sulla media e sulla stima del prossimo voto.
const weighted = CM_GRADES.recovery([{ value: '4', weight_factor: 50 }, { value: '6' }]);
assert.strictEqual(weighted.lastGrade, 7);

// Media già sufficiente: nessuna materia da recuperare.
const page = votiPage();
page.grades = [
    { id: '1', subject: 'Ok', value: 'b', period: 'Primo periodo', date: '2026-01-01' },
    { id: '2', subject: 'Ok', value: '5', period: 'Primo periodo', date: '2026-01-02' }
];
page.calculateRecoverySubjects();
assert.strictEqual(page.recoverySubjects.length, 0);

console.log('test_recovery_votes.js: OK');
