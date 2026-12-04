const { copyFileSync, cpSync, mkdirSync } = require('node:fs');
const { execFileSync } = require('node:child_process');

const output = 'app/static/vendor';
mkdirSync(output, { recursive: true });
execFileSync(process.execPath, [
    require.resolve('tailwindcss/lib/cli.js'),
    '--config', 'tailwind.config.cjs',
    '--input', 'app/static/tailwind.css',
    '--output', output + '/tailwind.css',
    '--minify',
], { stdio: 'inherit' });
copyFileSync(require.resolve('alpinejs/dist/cdn.min.js'), output + '/alpine.js');
mkdirSync(output + '/css', { recursive: true });
copyFileSync(require.resolve('@fortawesome/fontawesome-free/css/all.min.css'), output + '/css/icons.css');
cpSync('node_modules/@fortawesome/fontawesome-free/webfonts', output + '/webfonts', { recursive: true });
