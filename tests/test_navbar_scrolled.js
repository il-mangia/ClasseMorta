// Test navbar allo scroll (templates/base.php): allo scroll (.is-scrolled) si
// allarga solo la superficie della card (wrap a piena larghezza meno il margine
// px-* esistente), mentre la riga logo/nav/utente resta centrata sulla larghezza
// a riposo (72rem meno padding wrap lg e padding card): stesso asse, niente shift.
// `node tests/test_navbar_scrolled.js`.
const fs = require('fs');
const path = require('path');
const assert = require('assert');

const tpl = fs.readFileSync(path.join(__dirname, '..', 'templates', 'base.php'), 'utf8');

assert(tpl.includes('.cm-header.is-scrolled .cm-header-wrap { max-width: none; }'),
    'allo scroll il wrap deve allargarsi a tutto schermo (margine esterno = padding px-* esistente)');
assert(tpl.includes('.cm-header.is-scrolled .cm-header-row { max-width: calc(72rem - 4rem - 2.5rem - 2px); margin-inline: auto; }'),
    'allo scroll la riga logo/nav/utente deve restare centrata sulla larghezza a riposo (asse fermo)');
assert(tpl.includes('class="cm-header-row flex items-center justify-between h-full w-full"'),
    'markup: riga interna centrata dentro la card');
assert(tpl.includes('.cm-header { top: 0; background-color: #fdf2f2; }'),
    'sticky opaco invariato (top 0)');
assert.strictEqual((tpl.match(/aria-label="(Agenda|Orario|Valutazioni|Lezioni|Materiali|Bacheca)"/g) || []).length, 6,
    'sei voci nav con aria-label');

console.log('test_navbar_scrolled.js: OK');
