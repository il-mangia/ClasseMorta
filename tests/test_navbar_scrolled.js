// Test navbar allo scroll (templates/base.php):
// - a riposo il wrap è allineato ai contenuti (max-width: 72rem);
// - allo scroll (.is-scrolled) il wrap si allarga con un valore max-width animabile
//   (100%, mai none) e la riga interna (logo/nav/utente) si espande insieme senza
//   restare bloccata a 72rem;
// - le voci nav (.cm-nav) aumentano il gap allo scroll mantenendo lo stesso asse centrale;
// - animazione fluida via CSS transition su max-width e gap (mai su top) con curva
//   progressiva, attiva anche con prefers-reduced-motion: reduce (scelta esplicita
//   del proprietario, come nella versione 9-10 dic);
// - sticky (top 0) trasparente a riposo con scrim sfumato allo scroll (PR #64),
//   6 voci nav con aria-label, nessuna traccia di localStorage o --cm-ui-width.
// Uso: `node tests/test_navbar_scrolled.js`
const fs = require('fs');
const path = require('path');
const assert = require('assert');

const tpl = fs.readFileSync(path.join(__dirname, '..', 'templates', 'base.php'), 'utf8');

// Larghezza a riposo = 72rem e transizione fluida su max-width.
const wrapRule = tpl.match(/\.cm-header-wrap\s*\{([^}]*)\}/);
assert(wrapRule, 'regola .cm-header-wrap presente');
assert(/max-width:\s*72rem;/.test(wrapRule[1]),
    'a riposo .cm-header-wrap deve avere max-width: 72rem');
assert(/transition:[^;]*\bmax-width\s+0\.45s\s+cubic-bezier\(0\.4,\s*0,\s*0\.2,\s*1\)/.test(wrapRule[1]),
    '.cm-header-wrap deve animare max-width con curva progressiva (0.45s cubic-bezier(0.4, 0, 0.2, 1))');

// Allo scroll: max-width: 100% animabile, niente max-width: none, riga interna sbloccata.
assert(tpl.includes('.cm-header.is-scrolled .cm-header-wrap { max-width: 100%; }'),
    'allo scroll il wrap deve allargarsi con max-width: 100% animabile');
assert(!tpl.includes('.cm-header.is-scrolled .cm-header-wrap { max-width: none; }'),
    'max-width: none non è animabile in CSS e non deve essere usato su .is-scrolled');
assert(!/\.cm-header\.is-scrolled\s+\.cm-header-row\s*\{\s*max-width:/.test(tpl),
    'allo scroll la riga logo/nav/utente non deve restare congelata a una max-width fissa');
assert(tpl.includes('.cm-header.is-scrolled .cm-nav { gap:'),
    'allo scroll le voci nav devono aumentare la spaziatura (gap) per riempire lo spazio in lunghezza');

// Transizioni fluide su .cm-nav (gap), mai su top, e disattivate con prefers-reduced-motion.
assert(!/\btransition:[^;]*\btop\b/.test(tpl),
    'nessuna transition su top: la sticky deve restare nativa');

const navRule = tpl.match(/\.cm-nav\s*\{([^}]*)\}/);
assert(navRule && /transition:[^;]*\bgap\s+0\.45s\s+cubic-bezier\(0\.4,\s*0,\s*0\.2,\s*1\)/.test(navRule[1])
    && /margin-inline\s+0\.45s\s+cubic-bezier\(0\.4,\s*0,\s*0\.2,\s*1\)/.test(navRule[1]),
    '.cm-nav deve animare gap e margin-inline in sincronia con .cm-header-wrap (0.45s cubic-bezier(0.4, 0, 0.2, 1))');

// Scelta esplicita del proprietario: @media (prefers-reduced-motion: reduce) NON deve
// disattivare le transizioni della navbar (.cm-header-wrap / .cm-nav), cosi l'animazione
// resta visibile anche su Windows con "Effetti di animazione" (ClientAreaAnimation) disattivati.
assert(!/@media\s*\(prefers-reduced-motion:\s*reduce\)\s*\{(?:[^{}]|\{[^{}]*\})*(?:\.cm-header-wrap|\.cm-nav)/.test(tpl),
    '@media (prefers-reduced-motion: reduce) non deve disattivare le transizioni su .cm-header-wrap e .cm-nav (scelta esplicita del proprietario)');

// Privacy / perimetro pulito: nessuna traccia di localStorage o --cm-ui-width in base.php.
assert(!tpl.includes('localStorage'), 'base.php non deve usare localStorage');
assert(!tpl.includes('--cm-ui-width'), 'base.php non deve definire o leggere --cm-ui-width');
assert(!tpl.includes('cm_ui_width'), 'base.php non deve contenere riferimenti a cm_ui_width');

assert(tpl.includes('class="cm-header-row flex items-center justify-between h-full w-full"'),
    'markup: riga interna flex a tutta larghezza dentro la card');
assert(tpl.includes('.cm-header { top: 0; }'),
    'sticky a riposo senza sfondo pieno: il bagliore pagina resta continuo dietro la card (niente stacco a y=72)');
assert(tpl.includes('.cm-header.is-scrolled { background: linear-gradient(to bottom, #fdf2f2 0, #fdf2f2 calc(100% - 1.5rem), transparent 100%); }'),
    'allo scroll scrim chiaro pieno in alto (PR58) con coda trasparente in basso, nessuno spigolo netto');
assert(tpl.includes('.dark .cm-header.is-scrolled { background: linear-gradient(to bottom, #260a0c 0, #260a0c calc(100% - 1.5rem), transparent 100%); }'),
    'allo scroll scrim scuro pieno in alto con coda trasparente in basso');
assert.strictEqual((tpl.match(/aria-label="(Agenda|Orario|Valutazioni|Lezioni|Materiali|Bacheca)"/g) || []).length, 6,
    'sei voci nav con aria-label');

console.log('test_navbar_scrolled.js: OK');
