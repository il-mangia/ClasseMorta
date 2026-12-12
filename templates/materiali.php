<?php
$title = 'Materiali - ClasseMorta';
$showHeader = true;
ob_start();
?>
<style>
[x-cloak] { display: none !important; }
</style>
<div class="min-h-screen bg-blush-50 dark:bg-blush-950" x-data="materialiPage()">
    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="flex items-center gap-3 mb-6">
            <div class="w-12 h-12 rounded-xl bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center shrink-0">
                <i class="fas fa-cloud-arrow-down text-xl text-primary-700 dark:text-primary-300"></i>
            </div>
            <div class="min-w-0">
                <h2 class="text-2xl font-bold text-slate-900 dark:text-white">Materiali Didattici</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">I file caricati dai tuoi docenti, ordinati per docente e cartella</p>
            </div>
        </div>

        <div x-show="loading" class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-8 text-center">
            <svg class="animate-spin h-8 w-8 mx-auto text-primary-600 dark:text-primary-400" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">Caricamento materiali...</p>
        </div>

        <div x-show="!loading && error" class="bg-red-50 dark:bg-red-950 border border-red-200 rounded-xl p-8 text-center">
            <i class="fas fa-triangle-exclamation text-2xl text-red-600 dark:text-red-400"></i>
            <p class="mt-3 font-medium text-red-700 dark:text-red-400" x-text="error"></p>
        </div>

        <div x-show="!loading && !error && teachers.length === 0" class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 p-8 text-center">
            <div class="w-12 h-12 rounded-full bg-neutral-100 dark:bg-neutral-800 flex items-center justify-center mx-auto">
                <i class="fas fa-inbox text-2xl text-neutral-600 dark:text-neutral-400"></i>
            </div>
            <p class="mt-4 font-semibold text-slate-900 dark:text-white">Nessun materiale disponibile</p>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">I materiali vengono caricati dai docenti su ClasseViva.</p>
        </div>

        <div x-show="!loading && !error && teachers.length > 0" class="space-y-6">
            <template x-for="teacher in teachers" :key="teacher.teacher_name">
                <section class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 overflow-hidden">
                    <div class="px-4 py-3 bg-neutral-50 dark:bg-neutral-800/50 border-b border-neutral-200 dark:border-neutral-800 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-user-graduate text-primary-700 dark:text-primary-300"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-semibold text-slate-900 dark:text-white truncate" x-text="teacher.teacher_name || 'Docente'"></h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400" x-text="teacherItemCount(teacher) + ' materiali'"></p>
                        </div>
                    </div>
                    <div class="p-4 space-y-5">
                        <template x-for="folder in teacher.folders" :key="folder.name || ''">
                            <div>
                                <h4 class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-3">
                                    <i class="fas fa-folder"></i>
                                    <span x-text="folder.name || 'Materiali'"></span>
                                </h4>
                                <ul class="divide-y divide-neutral-200 dark:divide-neutral-800">
                                    <template x-for="item in folder.contents" :key="item.id">
                                        <li class="flex items-center gap-3 py-2">
                                            <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0" :class="badgeCls(item)">
                                                <i :class="'fas ' + itemIcon(item)" class="text-lg"></i>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm font-medium text-slate-900 dark:text-white truncate" x-text="item.name || ('Materiale ' + item.id)"></p>
                                                <p class="text-xs text-slate-500 dark:text-slate-400" x-text="meta(item)"></p>
                                            </div>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <a x-show="item.type !== 'link'"
                                                   :href="CM_BASE + '/api/classeviva/didactics/' + item.id + '/download'"
                                                   target="_blank" rel="noopener"
                                                   class="inline-flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-lg bg-neutral-100 dark:bg-neutral-800 text-slate-700 dark:text-slate-300 hover:bg-neutral-200 dark:hover:bg-neutral-700 transition-colors">
                                                    <i class="fas fa-download"></i> Scarica
                                                </a>
                                                <a x-show="item.type === 'link'"
                                                   :href="item.url || CM_BASE + '/api/classeviva/didactics/' + item.id + '/download'"
                                                   target="_blank" rel="noopener"
                                                   :title="item.name || 'Apri il collegamento'"
                                                   class="inline-flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-lg bg-neutral-100 dark:bg-neutral-800 text-slate-700 dark:text-slate-300 hover:bg-neutral-200 dark:hover:bg-neutral-700 transition-colors">
                                                    <i class="fas fa-external-link"></i> Apri collegamento
                                                </a>
                                            </div>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                    </div>
                </section>
            </template>
        </div>
    </main>

    <!-- Modal anteprima -->
    <!-- (rimosso) -->
</div>

<script nonce="<?= $nonce ?>">
function materialiPage() {
    return {
        teachers: [],
        loading: true,
        error: '',
        preview: { visible: false, loading: false, error: '', item: null, kind: 'none', src: '', text: '' },
        previewTimers: [],
        async init() {
            await this.load();
        },
        async load() {
            this.loading = true;
            this.error = '';
            try {
                const response = await fetch(CM_BASE + '/api/classeviva/didactics', { credentials: 'include' });
                if (response.status === 401) {
                    window.location.assign(CM_BASE + '/login');
                    return;
                }
                const data = await response.json();
                if (!response.ok) {
                    this.error = data.message || 'Errore nel caricamento dei materiali';
                    return;
                }
                this.teachers = Array.isArray(data) ? data : [];
            } catch (e) {
                this.error = 'Errore nel caricamento dei materiali';
                console.error('Errore caricamento materiali:', e);
            } finally {
                this.loading = false;
            }
        },
        getExt(name) {
            if (!name) return '';
            const i = name.lastIndexOf('.');
            return i > 0 ? name.slice(i + 1).toLowerCase() : '';
        },
        itemIcon(item) {
            if (!item) return 'fa-file';
            if (item.type === 'link') return 'fa-link';
            const ext = this.getExt(item.name);
            const map = {
                pdf: 'fa-file-pdf',
                doc: 'fa-file-word', docx: 'fa-file-word',
                xls: 'fa-file-excel', xlsx: 'fa-file-excel',
                ppt: 'fa-file-powerpoint', pptx: 'fa-file-powerpoint',
                png: 'fa-file-image', jpg: 'fa-file-image', jpeg: 'fa-file-image', gif: 'fa-file-image', webp: 'fa-file-image', svg: 'fa-file-image',
                heic: 'fa-file-image', heif: 'fa-file-image', avif: 'fa-file-image', bmp: 'fa-file-image', tiff: 'fa-file-image', tif: 'fa-file-image',
                mp4: 'fa-file-video', mov: 'fa-file-video', avi: 'fa-file-video', webm: 'fa-file-video', mkv: 'fa-file-video', m4v: 'fa-file-video',
                mp3: 'fa-file-audio', wav: 'fa-file-audio', ogg: 'fa-file-audio', m4a: 'fa-file-audio', flac: 'fa-file-audio', aac: 'fa-file-audio',
                zip: 'fa-file-zipper', rar: 'fa-file-zipper', '7z': 'fa-file-zipper', tar: 'fa-file-zipper', gz: 'fa-file-zipper',
                txt: 'fa-file-lines', md: 'fa-file-lines', csv: 'fa-file-lines', log: 'fa-file-lines',
                html: 'fa-file-code', css: 'fa-file-code', js: 'fa-file-code', json: 'fa-file-code', xml: 'fa-file-code'
            };
            return map[ext] || 'fa-file';
        },
        previewKind(item) {
            const ext = this.getExt(item.name);
            if (ext === 'pdf') return 'pdf';
            if (['png','jpg','jpeg','gif','webp','svg','bmp','heic','heif','avif','tiff','tif'].includes(ext)) return 'image';
            if (['mp4','mov','webm','avi','mkv','m4v'].includes(ext)) return 'video';
            if (['mp3','wav','ogg','m4a','flac','aac'].includes(ext)) return 'audio';
            if (['txt','md','html','css','js','csv','log','json','xml'].includes(ext)) return 'text';
            return 'other';
        },
        async preview(item) {
            this.closePreview();
            this.preview = {
                visible: true, loading: true, error: '', item, kind: 'other',
                src: '', text: ''
            };
            try {
                const response = await fetch(CM_BASE + '/api/classeviva/didactics/' + item.id + '/download', { credentials: 'include' });
                if (!response.ok) throw new Error('Anteprima non disponibile');
                const blob = await response.blob();
                // Il nome del materiale può non avere estensione: il tipo si
                // rileva dal Content-Type della risposta, con il nome come fallback.
                const kind = this.previewKindFromMime(blob.type) || this.previewKind(item);
                const objectUrl = URL.createObjectURL(blob);
                this.preview.src = objectUrl;
                this.preview.kind = kind;
                this.previewTimers.push(setTimeout(() => URL.revokeObjectURL(objectUrl), 10 * 60 * 1000));
                if (kind === 'text') {
                    this.preview.text = await blob.text();
                }
            } catch (e) {
                this.preview.error = 'Impossibile caricare l\'anteprima. Prova a scaricare il file.';
                console.error('Errore anteprima:', e);
            } finally {
                this.preview.loading = false;
            }
        },
        previewKindFromMime(mime) {
            if (!mime) return null;
            if (mime === 'application/pdf') return 'pdf';
            if (mime.startsWith('image/')) return 'image';
            if (mime.startsWith('video/')) return 'video';
            if (mime.startsWith('audio/')) return 'audio';
            if (['text/plain','text/markdown','text/csv','text/html','text/xml','application/json','application/xml','application/javascript'].includes(mime)) return 'text';
            return null;
        },
        closePreview() {
            if (!this.preview.visible) return;
            this.previewTimers.forEach(clearTimeout);
            this.previewTimers = [];
            if (this.preview.src) URL.revokeObjectURL(this.preview.src);
            this.preview = { visible: false, loading: false, error: '', item: null, kind: 'none', src: '', text: '' };
        },
        badgeCls(item) {
            const neutral = 'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-400';
            if (!item || item.type === 'link') return neutral;
            const ext = this.getExt(item.name);
            if (ext === 'pdf') return 'bg-red-100 text-red-600 dark:bg-red-950 dark:text-red-400';
            if (ext === 'doc' || ext === 'docx') return 'bg-blue-100 text-blue-600 dark:bg-blue-950 dark:text-blue-400';
            if (ext === 'xls' || ext === 'xlsx') return 'bg-green-100 text-green-600 dark:bg-green-900 dark:text-green-400';
            if (ext === 'ppt' || ext === 'pptx') return 'bg-amber-100 text-amber-600 dark:bg-amber-950 dark:text-amber-400';
            if (['png','jpg','jpeg','gif','webp','svg','bmp','heic','heif','avif','tiff','tif'].includes(ext)) return 'bg-purple-100 text-purple-600 dark:bg-purple-950 dark:text-purple-400';
            if (['mp4','mov','webm','avi','mkv','m4v'].includes(ext)) return 'bg-indigo-100 text-indigo-600 dark:bg-indigo-950 dark:text-indigo-400';
            if (['mp3','wav','ogg','m4a','flac','aac'].includes(ext)) return 'bg-pink-100 text-pink-600 dark:bg-pink-950 dark:text-pink-400';
            if (['txt','md','html','css','js','csv','log','json','xml'].includes(ext)) return 'bg-sky-100 text-sky-600 dark:bg-sky-950 dark:text-sky-400';
            return neutral;
        },
        meta(item) {
            if (item.type === 'link') return 'Collegamento';
            const label = this.getExt(item.name) || 'File';
            if (item.share_dt) return label.toUpperCase() + ' • Condiviso: ' + this.formatDate(item.share_dt);
            return label.toUpperCase();
        },
        teacherItemCount(teacher) {
            let n = 0;
            for (const f of teacher.folders || []) n += (f.contents || []).length;
            return n;
        },
        formatDate(dateStr) {
            if (!dateStr) return '';
            const date = new Date(dateStr);
            return isNaN(date.getTime()) ? '' : date.toLocaleDateString('it-IT', { day: '2-digit', month: '2-digit', year: 'numeric' });
        }
    }
}
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/base.php';
