/* ClasseMorta - Tema chiaro/scuro - JavaScript puro, nessuna dipendenza */
(function() {
    var html = document.documentElement;
    var btn = document.getElementById('theme-toggle');

    // Imposta tema iniziale
    function setInitialTheme() {
        var saved = localStorage.getItem('theme');
        var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        if (saved) {
            html.classList.toggle('dark', saved === 'dark');
        } else if (prefersDark) {
            html.classList.add('dark');
        }
    }

    // Toggle tema
    function toggleTheme() {
        var isDark = html.classList.toggle('dark');
        try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch(e) {}
    }

    // Attiva al caricamento
    document.addEventListener('DOMContentLoaded', setInitialTheme);
    if (btn) btn.addEventListener('click', toggleTheme);

    // Espone la funzione globalmente
    window.toggleTheme = toggleTheme;
})();
