<?php
$title = 'Login - ClasseMorta';
$showHeader = false;
ob_start();
?>

<div class="min-h-screen flex items-center justify-center px-4 relative overflow-hidden">
    <!-- Gradiente rosso a semicerchio dall'angolo in basso a destra -->
    <div class="absolute bottom-0 right-0 w-[400px] h-[400px] rounded-full bg-gradient-to-tr from-red-600 via-red-500 to-red-400 opacity-60 blur-[100px] pointer-events-none"></div>
    <!-- Rete decorativa leggera su sfondo -->
    <div class="absolute inset-0 bg-[url(\"data:image/svg+xml,%3Csvg width='24' height='24' viewBox='0 0 24 24' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M24 0v24H0V0zM12 0v24M0 12h24' stroke='%23dc2626' stroke-width='1' fill='none'/%3E%3C/svg%3E\")] bg-[length:24px_24px] opacity-10 dark:opacity-20 pointer-events-none"></div>

    <div class="max-w-md mx-auto relative z-10">
        <!-- Logo/Brand -->
        <div class="text-center mb-10">
            <img src="<?= e(asset('logo.png')) ?>" alt="ClasseMorta" class="h-14 w-auto mx-auto mb-4 dark:hidden" />
            <img src="<?= e(asset('logo-light.png')) ?>" alt="ClasseMorta" class="hidden h-14 w-auto mx-auto mb-4 dark:block" />
            <p class="text-slate-500 dark:text-slate-400 mt-1">Client alternativo per ClasseViva</p>
        </div>

        <!-- Login Form -->
        <div class="bg-white dark:bg-neutral-900 rounded-2xl shadow-2xl border border-neutral-200 dark:border-neutral-800 p-8 backdrop-blur-sm">
            <h2 class="text-2xl font-semibold text-slate-900 dark:text-white mb-2">Accedi a ClasseViva</h2>
            <p class="text-slate-500 dark:text-slate-400 mb-6">Inserisci le tue credenziali per accedere alla dashboard</p>

            <form id="loginForm" method="post" action="<?= e(url('/api/auth/login')) ?>" @submit.prevent="submitLogin()" class="space-y-5" x-data="loginForm()">
                <div>
                    <label for="username" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                        Username / Codice fiscale
                    </label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        x-model="form.username"
                        required
                        autocomplete="username"
                        class="w-full px-4 py-3 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent transition-all"
                        placeholder="es. RSSMRA00A01H501Z"
                    >
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                        Password
                    </label>
                    <div class="relative">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            x-model="form.password"
                            :type="showPassword ? 'text' : 'password'"
                            required
                            autocomplete="current-password"
                            class="w-full px-4 py-3 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent transition-all pr-12"
                            placeholder="••••••••"
                        >
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors"
                            aria-label="Mostra/nascondi password"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-neutral-300 text-red-600 focus:ring-red-500" x-model="form.remember">
                        <span class="text-sm text-slate-600 dark:text-slate-400">Ricordami</span>
                    </label>
                </div>

                <!-- Error message -->
                <div x-show="error" x-transition.opacity class="mb-4 p-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl text-red-700 dark:text-red-300 text-sm shadow-sm" role="alert">
                    <span x-text="error"></span>
                </div>
                <!-- Divider below error -->
                <div class="h-px bg-red-200/50 dark:bg-red-900/50 mb-6 animate-fade-in"></div>

                <button
                    type="submit"
                    :disabled="loading"
                    class="w-full py-3 px-4 rounded-xl bg-red-600 text-white font-medium hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 dark:focus:ring-offset-slate-950 disabled:opacity-50 disabled:cursor-not-allowed transition-all"
                >
                    <span x-show="!loading">Accedi</span>
                    <span x-show="loading" class="flex items-center justify-center gap-2">
                        <svg class="animate-spin h-5 w-5" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        Accesso in corso...
                    </span>
                </button>
            </form>
            <nav aria-label="Informative" class="mt-5 flex flex-wrap justify-center gap-4 text-sm">
                <a class="underline underline-offset-2" href="<?= e(url('/privacy.html')) ?>">Privacy</a>
                <a class="underline underline-offset-2" href="<?= e(url('/cookie.html')) ?>">Cookie</a>
            </nav>

            <!-- Disclaimer -->
            <div class="mt-6 pt-6 border-t border-neutral-200 dark:border-neutral-800">
                <p class="text-xs text-slate-500 dark:text-slate-400 text-center">
                    <strong>ClasseMorta</strong> è un progetto amatoriale, non ufficiale e a scopo didattico.<br>
                    È stato creato e supportato in parte dall'assistenza dell'Artificial Intelligence (AI).<br>
                    Non è affiliato a Spaggiari S.p.A. né a ClasseViva.
                </p>
            </div>
        </div>

        <!-- Footer links -->
        <div class="text-center mt-6">
            <a href="https://github.com/il-mangia/ClasseMorta" target="_blank" rel="noopener noreferrer"
               class="text-sm text-slate-500 dark:text-slate-400 hover:text-red-600 dark:hover:text-red-400 transition-colors">
                GitHub Repository
            </a>
        </div>
    </div>
</div>

<script nonce="<?= $nonce ?>">
function loginForm() {
    return {
        form: {
            username: '',
            password: '',
            remember: false
        },
        showPassword: false,
        loading: false,
        error: '',

        async submitLogin() {
            this.error = '';
            this.loading = true;

            try {
                const formData = new FormData();
                formData.append('username', this.form.username);
                formData.append('password', this.form.password);
                formData.append('remember', String(this.form.remember));

                const response = await fetch(CM_BASE + '/api/auth/login', {
                    method: 'POST',
                    body: formData,
                    credentials: 'include'
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.detail || 'Errore durante il login');
                }

                // Login riuscito - redirect alla dashboard
                window.location.href = CM_BASE + '/dashboard';
            } catch (err) {
                this.error = err.message;
            } finally {
                this.loading = false;
            }
        }
    }
}
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/base.php';
