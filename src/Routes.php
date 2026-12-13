<?php
/**
 * Front controller: pagine HTML + API JSON.
 */
declare(strict_types=1);

final class Routes
{
    public const LESSON_SECTIONS = [
        'lezioni' => ['Lezioni', 'fa-book-open', 'Argomenti svolti'],
        'note' => ['Note', 'fa-clipboard', 'Annotazioni e disciplinari'],
        'assenze' => ['Assenze', 'fa-calendar-xmark', 'Ritardi, uscite e giustifiche'],
    ];

    public const SCHOOL_MONTH_NAMES = [
        'Gennaio', 'Febbraio', 'Marzo', 'Aprile', 'Maggio', 'Giugno',
        'Luglio', 'Agosto', 'Settembre', 'Ottobre', 'Novembre', 'Dicembre',
    ];

    public const ABSENCE_TYPES = ['A' => 'Assenza', 'R' => 'Ritardo', 'Rb' => 'Ritardo breve', 'U' => 'Uscita anticipata'];

    /** Preferenze modificabili dalla pagina Impostazioni (issue #34): chiave => valori ammessi. */
    public const PREFERENCE_ALLOWED = [
        'theme' => ['auto', 'light', 'dark'],
        'clock' => ['analog', 'digital'],
        'media' => ['votes', 'subjects'],
    ];

    private const ABSENCE_DETAILS_NOTICE_VERSION = '3';
    private const ABSENCE_DETAILS_MINIMUM_AGE = 14;

    public static function run(): void
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }
        // In sottocartella REQUEST_URI contiene il prefisso di installazione: lo strip.
        $base = cm_base_path();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        security_headers(cm_nonce(), false);

        if (str_starts_with($path, '/static/')) {
            self::serve_static($path);
        }

        if (!origin_is_valid()) {
            json_error('Origine della richiesta non valida', 403);
        }

        // Rotte pubbliche
        if ($method === 'GET' && $path === '/ping') {
            echo 'pong';
            return;
        }
        if ($method === 'GET' && $path === '/health') {
            json_response([
                'status' => 'ok',
                'app' => cm_config('app_name', 'ClasseMorta'),
                'version' => cm_config('app_version', '0.3.0'),
                'backend' => 'php',
            ]);
        }
        if ($method === 'GET' && $path === '/login') {
            self::render('login.php', ['username' => '']);
            return;
        }
        if ($method === 'POST' && $path === '/api/auth/login') {
            self::api_login();
            return;
        }
        if ($method === 'POST' && $path === '/api/auth/logout') {
            self::api_logout();
            return;
        }

        // La root decide in base alla sessione.
        if ($method === 'GET' && $path === '/') {
            redirect_to(current_session() ? '/dashboard' : '/login');
        }

        $isApi = str_starts_with($path, '/api/');
        require_auth($isApi);

        if ($isApi) {
            self::api_route($method, $path);
            return;
        }

        self::page_route($method, $path);
        return;
    }

    /* ---------------- Pagine ---------------- */

    private static function page_route(string $method, string $path): void
    {
        if ($method === 'POST' && $path === '/assenze/motivazioni') {
            self::update_absence_consent();
            return;
        }
        if ($method !== 'GET') {
            json_error('Metodo non consentito', 405);
        }
        $pages = [
            '/dashboard' => 'dashboard.php',
            '/voti' => 'voti.php',
            '/agenda' => 'agenda.php',
            '/orario' => 'orario.php',
            '/bacheca' => 'bacheca.php',
            '/materiali' => 'materiali.php',
            '/sicurezza' => 'sicurezza.php',
            '/impostazioni' => 'impostazioni.php',
        ];
        if (isset($pages[$path])) {
            if ($path === '/orario') {
                self::handle_orario_page();
                return;
            }
            $vars = ['username' => current_display_name() ?? '', 'account' => current_username() ?? ''];
            if ($path === '/agenda') {
                // Consenso identico a quello della sezione Assenze: il grant copre
                // sia le motivazioni in Assenze sia i dati di presenza in Agenda.
                $vars += [
                    'absence_consent_active' => self::active_absence_consent() !== null,
                    'absence_consent_enabled' => cm_config('absence_details_enabled', false) === true,
                    'absence_consent_version' => self::ABSENCE_DETAILS_NOTICE_VERSION,
                    'absence_consent_csrf' => self::absence_consent_csrf(),
                    'absence_consent_unavailable' => query_param('motivazioni') === 'non-disponibili',
                ];
            }
            self::render($pages[$path], $vars);
            return;
        }
        if ($path === '/scrutini') {
            redirect_to('/voti?view=scrutini');
            return;
        }
        if ($path === '/lezioni') {
            self::lezioni_page();
            return;
        }
        redirect_to('/dashboard');
    }

    private static function lezioni_page(): void
    {
        $section = (string) (query_param('sezione', 'lezioni') ?? 'lezioni');
        if (!isset(self::LESSON_SECTIONS[$section])) {
            redirect_to('/lezioni');
        }
        $today = new DateTimeImmutable('now', new DateTimeZone('Europe/Rome'));
        $months = $section === 'lezioni' ? self::lesson_months($today) : [];
        $month = query_param('mese');
        $month = is_string($month) && $month !== '' ? $month : null;
        if ($month !== null && $months && !isset($months[$month])) {
            $month = array_key_last($months);
        }

        $filters = match ($section) {
            'note' => ['annotation' => 'Annotazioni', 'disciplinary' => 'Note disciplinari e richiami'],
            'assenze' => ['unjustified' => 'Da giustificare', 'pending' => 'In attesa', 'justified' => 'Giustificate'],
            default => [],
        };
        $selectedFilter = query_param('filtro');
        $selectedFilter = is_string($selectedFilter) && isset($filters[$selectedFilter]) ? $selectedFilter : null;

        // Parametri filtri per lezioni
        $filtroDocente = query_param('docente');
        $filtroDocente = is_string($filtroDocente) && $filtroDocente !== '' ? $filtroDocente : null;
        $filtroMateria = query_param('materia');
        $filtroMateria = is_string($filtroMateria) && $filtroMateria !== '' ? $filtroMateria : null;
        $filtroData = query_param('data');
        $filtroData = is_string($filtroData) && $filtroData !== '' ? $filtroData : null;

        $error = false;
        $rows = [];
        $groups = [];
        $absenceDetailsAvailable = false;
        try {
            $client = current_client();
            if ($section === 'lezioni') {
                if ($month !== null && isset($months[$month])) {
                    $range = $months[$month];
                    $rows = $client->getLessons($range[0], $range[1]);
                } elseif (!empty($months)) {
                    $allDates = [];
                    foreach ($months as $m) {
                        $allDates[] = $m[0];
                        $allDates[] = $m[1];
                    }
                    $from = min($allDates);
                    $to = max($allDates);
                    $rows = $client->getLessons($from, $to);
                }
                // Più docenti nella stessa ora = co-docenza della stessa lezione.
                $bySlot = [];
                foreach ($rows as $row) {
                    $key = (string) ($row['date'] ?? '') . '|' . (string) ($row['hour'] ?? '');
                    if (!isset($bySlot[$key])) {
                        $bySlot[$key] = [
                            'date' => $row['date'] ?? null,
                            'hour' => $row['hour'] ?? null,
                            'rows' => [],
                        ];
                    }
                    $bySlot[$key]['rows'][] = $row;
                }
                $groups = array_values($bySlot);
                usort($groups, static function (array $a, array $b): int {
                    $byDate = strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? ''));
                    if ($byDate !== 0) {
                        return $byDate;
                    }
                    return (int) ($a['hour'] ?? 0) <=> (int) ($b['hour'] ?? 0);
                });

                // Filtra per docente, materia, data
                if ($filtroDocente !== null) {
                    $groups = array_values(array_filter($groups, static function (array $g) use ($filtroDocente): bool {
                        foreach ($g['rows'] ?? [] as $r) {
                            if (($r['author'] ?? '') === $filtroDocente) {
                                return true;
                            }
                        }
                        return false;
                    }));
                }
                if ($filtroMateria !== null) {
                    $groups = array_values(array_filter($groups, static function (array $g) use ($filtroMateria): bool {
                        foreach ($g['rows'] ?? [] as $r) {
                            if (($r['title'] ?? '') === $filtroMateria) {
                                return true;
                            }
                        }
                        return false;
                    }));
                }
                if ($filtroData !== null) {
                    $groups = array_values(array_filter($groups, static function (array $g) use ($filtroData): bool {
                        return ($g['date'] ?? '') === $filtroData;
                    }));
                }
            } elseif ($section === 'note') {
                $rows = $client->getNotes();
                if ($selectedFilter !== null) {
                    $rows = array_values(array_filter($rows, static fn(array $r): bool => ($r['kind'] ?? null) === $selectedFilter));
                }
                usort($rows, static fn(array $a, array $b): int => strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? '')));
            } else {
                $absenceDetails = self::load_absence_details(static fn(): array => $client->getAbsences());
                $absenceDetailsAvailable = $absenceDetails !== null;
                $rows = $absenceDetails ?? [];
                if ($selectedFilter !== null) {
                    $rows = array_values(array_filter($rows, static fn(array $r): bool => ($r['status'] ?? null) === $selectedFilter));
                }
                usort($rows, static fn(array $a, array $b): int => strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? '')));
            }
        } catch (AuthException $e) {
            redirect_to('/login');
        } catch (Throwable $e) {
            error_log('[ClasseMorta] Errore lezioni: ');
            $error = true;
            $rows = [];
            $groups = [];
        }

        $librettoUrl = 'https://web.spaggiari.eu/';
        $librettoDirect = false;
        if ($section === 'assenze') {
            $configuredLibrettoUrl = (string) cm_config('libretto_web_url', $librettoUrl);
            $parts = parse_url($configuredLibrettoUrl);
            if (is_array($parts) && ($parts['scheme'] ?? '') === 'https' && ($parts['host'] ?? '') === 'web.spaggiari.eu') {
                $librettoUrl = $configuredLibrettoUrl;
                $librettoDirect = isset($parts['path']) && $parts['path'] !== '' && $parts['path'] !== '/';
            }
        }

        $pageSize = 12;
        $items = $section === 'lezioni' ? $groups : $rows;

        // Raccogli insegnanti, materie e date per i filtri dei dropdown
        $filterTeachers = [];
        $filterSubjects = [];
        $filterDates = [];
        if ($section === 'lezioni') {
            foreach ($groups as $g) {
                foreach ($g['rows'] ?? [] as $r) {
                    if (isset($r['author'])) {
                        $filterTeachers[$r['author']] = $r['author'];
                    }
                    if (isset($r['title'])) {
                        $filterSubjects[$r['title']] = $r['title'];
                    }
                }
                if (isset($g['date'])) {
                    $filterDates[$g['date']] = $g['date'];
                }
            }
        }
        $pageCount = max(1, (int) ceil(count($items) / $pageSize));
        $page = (int) (query_param('pagina', 1) ?? 1);
        $page = min($pageCount, max(1, $page));
        $offset = ($page - 1) * $pageSize;

        self::render('lezioni.php', [
            'username' => current_display_name() ?? '',
            'account' => current_username() ?? '',
            'sections' => self::LESSON_SECTIONS,
            'section' => $section,
            'rows' => $section === 'lezioni' ? [] : array_slice($rows, $offset, $pageSize),
            'groups' => $section === 'lezioni' ? array_slice($groups, $offset, $pageSize) : [],
            'total' => count($items),
            'error' => $error,
            'months' => $months,
            'month' => $month,
            'filters' => $filters,
            'selected_filter' => $selectedFilter,
            'page' => $page,
            'page_count' => $pageCount,
            'absence_types' => self::ABSENCE_TYPES,
            'libretto_url' => $librettoUrl,
            'libretto_direct' => $librettoDirect,
            'absence_details_available' => $absenceDetailsAvailable,
            'absence_consent_active' => $section === 'assenze' && self::active_absence_consent() !== null,
            'absence_consent_enabled' => cm_config('absence_details_enabled', false) === true,
            'absence_consent_version' => self::ABSENCE_DETAILS_NOTICE_VERSION,
            'absence_consent_csrf' => $section === 'assenze' ? self::absence_consent_csrf() : '',
            'absence_consent_unavailable' => $section === 'assenze' && query_param('motivazioni') === 'non-disponibili',
            'filter_teachers' => $filterTeachers,
            'filter_subjects' => $filterSubjects,
            'filter_dates' => $filterDates,
            'filtroDocente' => $filtroDocente,
            'filtroMateria' => $filtroMateria,
            'filtroData' => $filtroData,
        ]);
    }

    private static function update_absence_consent(): void
    {
        $session = current_session();
        if ($session === null) {
            redirect_to('/login', 303);
        }
        $data = request_body();
        if (!is_string($data['csrf'] ?? null) || !hash_equals(self::absence_consent_csrf(), $data['csrf'])) {
            json_error('Riapri la pagina Assenze e riprova', 403);
        }
        $choice = $data['choice'] ?? null;
        // Il form può nascere dall'Agenda: il consenso torna sulla pagina di origine.
        $from_agenda = ($data['return_to'] ?? null) === 'agenda';
        $home = $from_agenda ? '/agenda' : '/lezioni?sezione=assenze';
        $unavailable = $from_agenda
            ? '/agenda?motivazioni=non-disponibili'
            : '/lezioni?sezione=assenze&motivazioni=non-disponibili';
        if ($choice === 'withdraw') {
            db_revoke_absence_consent((string) $session['token']);
        } elseif ($choice === 'grant') {
            if (cm_config('absence_details_enabled', false) !== true) {
                json_error('Consultazione delle motivazioni non disponibile', 403);
            }
            $version = self::ABSENCE_DETAILS_NOTICE_VERSION;
            if (($data['confirmed'] ?? null) !== 'yes' || ($data['version'] ?? null) !== $version) {
                json_error('Riapri la pagina Assenze e conferma la tua scelta', 400);
            }
            try {
                $profile = current_client()->getProfile();
            } catch (AuthException $e) {
                redirect_to('/login', 303);
            } catch (Throwable $e) {
                redirect_to($unavailable, 303);
            }
            if (!self::birth_date_meets_absence_minimum($profile['data_nascita'] ?? null)
                || !db_grant_absence_consent((string) $session['token'], $version)) {
                redirect_to($unavailable, 303);
            }
        } else {
            json_error('Scelta non valida', 400);
        }
        redirect_to($home, 303);
    }

    private static function active_absence_consent(): ?string
    {
        $session = current_session();
        if ($session === null) {
            return null;
        }
        return db_absence_consent_id((string) $session['token'], self::ABSENCE_DETAILS_NOTICE_VERSION);
    }

    private static function absence_consent_csrf(): string
    {
        return hash_hmac('sha256', 'absence-details-consent', (string) (current_session()['token'] ?? ''));
    }

    private static function birth_date_meets_absence_minimum(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        $value = trim($value);
        $zone = new DateTimeZone('Europe/Rome');
        $today = new DateTimeImmutable('today', $zone);
        foreach (['Y-m-d', 'd/m/Y'] as $format) {
            $birth = DateTimeImmutable::createFromFormat('!' . $format, $value, $zone);
            if ($birth !== false && $birth->format($format) === $value && $birth <= $today) {
                return $birth->diff($today)->y >= self::ABSENCE_DETAILS_MINIMUM_AGE;
            }
        }
        return false;
    }

    private static function load_absence_details(callable $load): ?array
    {
        if (cm_config('absence_details_enabled', false) !== true) {
            return null;
        }
        $grantId = self::active_absence_consent();
        if ($grantId === null) {
            return null;
        }
        $details = $load();
        return self::active_absence_consent() === $grantId ? $details : null;
    }

    private static function lesson_months(DateTimeImmutable $today): array
    {
        $year = (int) $today->format('Y');
        if ((int) $today->format('n') < 9) {
            $year--;
        }
        $months = [];
        $pairs = [];
        foreach (range(9, 12) as $m) {
            $pairs[] = [$year, $m];
        }
        foreach (range(1, 6) as $m) {
            $pairs[] = [$year + 1, $m];
        }
        foreach ($pairs as [$y, $m]) {
            $first = new DateTimeImmutable(sprintf('%04d-%02d-01', $y, $m), new DateTimeZone('Europe/Rome'));
            if ($first > $today) {
                continue;
            }
            $last = $first->modify('last day of this month');
            $end = $last < $today ? $last : $today;
            $months[$first->format('Y-m')] = [
                $first->format('Y-m-d'),
                $end->format('Y-m-d'),
                self::SCHOOL_MONTH_NAMES[$m - 1] . ' ' . $y,
            ];
        }
        return $months;
    }

    /** Gestisce la pagina /orario: recupera i dati dall'API e li trasforma per il template. */
    private static function handle_orario_page(): void
    {
        $result = ['timetable'=>null, 'source_url'=>null];
        $error = false;
        try {
            $result = SchoolTimetable::get(current_client()->getProfile());
        } catch (Throwable) {
            $error = true;
        }
        $data = $result['timetable'];
        $class = $data['classe'] ?? null;
        self::render('orario.php', [
            'username'=>current_display_name() ?? '', 'account'=>current_username() ?? '',
            'class'=>$class, 'timetable'=>self::transform_timetable_for_template($data, $class),
            'has_timetable'=>is_array($data), 'source_url'=>$result['source_url'],
            'updated_at'=>$result['updated_at'] ?? null,
            'error'=>$error, 'error_message'=>'Orario non disponibile. Consulta il registro ufficiale.',
        ]);
    }

    /** Trasforma i dati dell'orario nel formato richiesto dal template. */
    private static function transform_timetable_for_template(?array $timetableData, ?string $defaultClass): array
    {
        $giorniNomi = ['Lunedì', 'Martedì', 'Mercoledì', 'Giovedì', 'Venerdì'];
        if (in_array('Sabato', array_column($timetableData['giorni'] ?? [], 'giorno'), true)) $giorniNomi[] = 'Sabato';
        if (in_array('Domenica', array_column($timetableData['giorni'] ?? [], 'giorno'), true)) $giorniNomi[] = 'Domenica';

        if ($timetableData === null) {
            return ['columns' => $giorniNomi, 'days' => []];
        }

        // Numero massimo di ore presenti nei dati (es. rientro pomeridiano:
        // ore 7-8); fallback 6 per gli orari senza lezioni.
        $maxOra = 6;
        foreach ($timetableData['giorni'] ?? [] as $giorno) {
            foreach ($giorno['lezioni'] ?? [] as $lezione) {
                $ora = (int) ($lezione['ora'] ?? 0);
                if ($ora > $maxOra && $ora <= 14) {
                    $maxOra = $ora;
                }
            }
        }

        // Crea struttura days: ogni elemento rappresenta un'ora (riga)
        // Ogni ora ha un array di lezioni per ogni giorno (colonne)
        $days = [];

        for ($ora = 1; $ora <= $maxOra; $ora++) {
            $days[] = [
                'day' => $ora, // Numero dell'ora
                'lessons' => []
            ];
            foreach ($giorniNomi as $giorno) {
                $days[$ora - 1]['lessons'][] = [
                    'subject' => '',
                    'time' => '',
                    'is_break' => true
                ];
            }
        }

        // Popola le lezioni
        foreach ($timetableData['giorni'] ?? [] as $giorno) {
            $giornoNome = $giorno['giorno'] ?? '';
            $giornoIdx = array_search($giornoNome, $giorniNomi, true);
            if ($giornoIdx === false) {
                continue;
            }

            foreach ($giorno['lezioni'] ?? [] as $lezione) {
                $ora = (int) ($lezione['ora'] ?? 0);
                if ($ora < 1 || $ora > 14) {
                    continue;
                }

                $inizio = $lezione['inizio'] ?? '';
                $fine = $lezione['fine'] ?? '';
                $timeStr = $inizio && $fine ? "$inizio - $fine" : ($inizio ?: $fine ?: '');
                // Normalizza anche le cache già salvate (es. "AAIRC" -> "IRC / RELIGIONE", issue #36).
                $materia = TimetableOcr::normalizeSubjectName((string) ($lezione['materia'] ?? ''));

                $days[$ora - 1]['lessons'][$giornoIdx] = [
                    'subject' => $materia,
                    'time' => $timeStr,
                    // Minuti dalla mezzanotte, per evidenziare la lezione in corso
                    'start' => TimetableOcr::timeToMinutes((string) $inizio),
                    'end' => TimetableOcr::timeToMinutes((string) $fine),
                    'is_break' => empty($materia),
                    'docenti' => $lezione['docenti'] ?? [],
                    'aula' => $lezione['aula'] ?? '',
                    'is_lab' => (bool) ($lezione['is_lab'] ?? false)
                ];
            }
        }

        return [
            'columns' => $giorniNomi,
            'days' => $days
        ];
    }

    /* ---------------- API ---------------- */

    private static function api_route(string $method, string $path): void
    {
        if (preg_match('#^/api/todos/(\d+)$#', $path, $m)) {
            $id = (int) $m[1];
            if ($method === 'PATCH') {
                self::api_update_todo($id);
            }
            if ($method === 'DELETE') {
                self::api_delete_todo($id);
            }
            json_error('Metodo non consentito', 405);
        }
        if ($path === '/api/preferences') {
            if ($method === 'GET') {
                self::api_get_preferences();
            }
            if ($method === 'POST') {
                self::api_set_preference();
            }
            if ($method === 'DELETE') {
                reset_user_preferences((string) current_username());
                json_response(['success'=>true]);
            }
            json_error('Metodo non consentito', 405);
        }
        if ($path === '/api/todos') {
            if ($method === 'GET') {
                self::api_get_todos();
            }
            if ($method === 'POST') {
                self::api_create_todo();
            }
            if ($method === 'DELETE') {
                self::require_todo_sql();
                sql_reset_todos(self::todo_uid());
                json_response(['success'=>true]);
            }
            json_error('Metodo non consentito', 405);
        }
        if ($path === '/api/timetable') {
            if ($method === 'GET') {
                self::api_get_timetable();
            }
            if ($method === 'DELETE') {
                json_error('L’orario è condiviso per scuola e classe, non è un archivio personale', 410);
            }
            json_error('Metodo non consentito', 405);
        }
        if ($method === 'GET' && $path === '/api/timetable/class') {
            self::api_get_timetable_class();
            return;
        }
        if ($method === 'GET' && $path === '/api/school-info') {
            self::api_school_info();
            return;
        }
        if ($path === '/api/timetable/scan') {
            if ($method === 'POST') {
                json_error('Caricamento manuale disabilitato. L’orario viene ricavato automaticamente dalla scuola.', 410);
            }
            json_error('Metodo non consentito', 405);
        }
        if ($method === 'POST' && $path === '/api/classeviva/noticeboard/read') {
            self::api_notice_read();
            return;
        }
        if ($method !== 'GET') {
            json_error('Metodo non consentito', 405);
        }
        switch ($path) {
            case '/api/classeviva/profile':
                try {
                    $p=current_client()->getProfile();
                    json_response(array_intersect_key($p, array_flip(['classe_desc','anno_scol'])));
                } catch (AuthException) {
                    json_error('Sessione scaduta',401);
                } catch (Throwable) {
                    internal_error();
                }
                return;
            case '/api/classeviva/grades':
                $anno = query_param('anno');
                if ($anno !== null && (!is_string($anno) || !preg_match('/^[0-9]{2}$/', $anno))) {
                    json_error('Anno scolastico non valido', 400);
                }
                self::cv('getGrades', is_string($anno) ? $anno : null);
                return;
            case '/api/classeviva/homework':
                self::cv('getHomework');
                return;
            case '/api/classeviva/agenda':
                self::cv('getAgenda');
                return;
            case '/api/classeviva/noticeboard':
                self::cv('getNoticeboard');
                return;
            case '/api/classeviva/didactics':
                self::cv('getDidactics');
                return;
            case '/api/classeviva/calendar':
                self::api_calendar();
                return;
            case '/api/classeviva/scrutini':
                self::cv('getScrutini');
                return;
        }
        if (preg_match('#^/api/classeviva/scrutini/(\d+)/download$#', $path, $m)) {
            self::api_scrutinio_download((int) $m[1]);
            return;
        }
        if ($method === 'GET' && $path === '/api/timetable-image') {
            self::api_timetable_image();
            return;
        }
        if (preg_match('#^/api/classeviva/noticeboard/(\d+)/download$#', $path, $m)) {
            self::api_notice_download((int) $m[1]);
            return;
        }
        if (preg_match('#^/api/classeviva/didactics/(\d+)/download$#', $path, $m)) {
            self::api_didactic_download((int) $m[1]);
            return;
        }
        json_error('Endpoint non trovato', 404);
    }

    private static function cv(string $method, mixed ...$args): void
    {
        try {
            json_response(current_client()->{$method}(...$args));
        } catch (AuthException $e) {
            json_error('Sessione scaduta', 401);
        } catch (Throwable $e) {
            internal_error();
        }
    }

    private static function api_login(): void
    {
        $data = request_body();
        $username = $data['username'] ?? null;
        $password = $data['password'] ?? null;
        if (!is_string($username) || !is_string($password)) {
            json_error('Username e password richiesti', 400);
        }
        $username = trim($username);
        if ($username === '' || strlen($username) > 100 || $password === '' || strlen($password) > 1024) {
            json_error('Username o password non validi', 400);
        }
        try {
            if (!login_allow(client_ip(), $username)) {
                json_error('Troppi tentativi. Riprova tra qualche minuto.', 429, ['Retry-After' => '300']);
            }

            if (trim((string) cm_config('classeviva_api_key', '')) === '') {
                json_error('Integrazione ClasseViva non configurata', 503);
            }
            $client = new ClasseVivaClient($username, $password);
            $client->login();

            $remember = in_array($data['remember'] ?? false, [true, 'true', 'on', '1'], true);
            $lifetime = $remember ? max(1, min(604800, (int) cm_config('remember_ttl', 604800))) : max(1, min(28800, (int) cm_config('session_ttl', 28800)));
            $token = db_session_create($username, $client->sessionData(), $lifetime);
            if ($token === null) {
                json_error('Troppe sessioni attive. Riprova più tardi.', 503);
            }
            $previousToken = $_COOKIE[session_cookie_name()] ?? null;
            db_session_revoke(is_string($previousToken) ? $previousToken : null);
            login_clear_account($username);
            set_session_cookie($token, $lifetime, $remember);
        } catch (AccessDeniedException $e) {
            error_log('[ClasseMorta] Login: accesso negato ClasseViva per IP segnalato');
            json_error('Accesso negato: il tuo indirizzo IP è segnalato per possibile attività sospetta. Attendi e riprova più tardi senza ripetere i tentativi.', 403);
        } catch (AuthException) {
            json_error('Accesso a ClasseViva non riuscito', 401);
        } catch (DatabaseUnavailable $e) {
            error_log('[ClasseMorta] Login: ');
            json_error('Archivio locale temporaneamente non disponibile', 503);
        } catch (PDOException $e) {
            error_log('[ClasseMorta] Login: errore SQLite, SQLSTATE ' . $e->getCode());
            json_error('Archivio locale temporaneamente non disponibile', 503);
        } catch (ApiException $e) {
            error_log('[ClasseMorta] Login: ');
            json_error('ClasseViva temporaneamente non raggiungibile', 502);
        } catch (Throwable $e) {
            error_log('[ClasseMorta] Login: errore inatteso ' . get_class($e));
            json_error('Impossibile completare la richiesta', 500);
        }

        if (($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '') === 'navigate') {
            redirect_to('/dashboard', 303);
        }
        json_response(['success' => true, 'redirect' => '/dashboard']);
    }

    private static function api_logout(): void
    {
        db_session_revoke($_COOKIE[session_cookie_name()] ?? null);
        clear_session_cookie();
        json_response(['success' => true]);
    }

    /** Identificativo ClasseViva (chiave della tabella `{ident}_todo`), es. S11160298X. */
    private static function todo_uid(): string
    {
        $session = current_session();
        $ident = (string) ($session['cv_ident'] ?? '');
        $uid = (string) ($session['cv_uid'] ?? '');
        $key = $ident !== '' ? $ident : $uid;
        if ($key === '') {
            json_error('Sessione senza profilo ClasseViva', 401);
        }
        return $key;
    }

    /** La to-do è attiva solo con database SQL configurato in config.php. */
    private static function require_todo_sql(): void
    {
        if (!db_sql_enabled()) {
            json_error('To-Do List disabilitata: database SQL non configurato', 409);
        }
    }

    private static function todo_uid_or_disabled(): ?string
    {
        if (!db_sql_enabled()) {
            return null;
        }
        return self::todo_uid();
    }

    private static function api_get_preferences(): void
    {
        $username = current_username() ?? '';
        if ($username === '') {
            json_error('Sessione scaduta', 401);
        }
        try {
            json_response(get_user_preferences($username));
        } catch (DatabaseUnavailable|PDOException $e) {
            json_error('Database non disponibile', 503);
        }
    }

    private static function api_set_preference(): void
    {
        $username = current_username() ?? '';
        if ($username === '') {
            json_error('Sessione scaduta', 401);
        }
        $data = request_body();
        $key = (string) ($data['key'] ?? '');
        $value = (string) ($data['value'] ?? '');
        if (!isset(self::PREFERENCE_ALLOWED[$key]) || !in_array($value, self::PREFERENCE_ALLOWED[$key], true)) {
            json_error('Preferenza non valida', 400);
        }
        try {
            set_user_preference($username, $key, $value);
            json_response(get_user_preferences($username));
        } catch (DatabaseUnavailable|PDOException $e) {
            json_error('Database non disponibile', 503);
        }
    }

    private static function api_get_todos(): void
    {
        $uid = self::todo_uid_or_disabled();
        if ($uid === null) {
            json_response([]);
        }
        try {
            $completedParam = query_param('completed');
            $completed = $completedParam === null ? null : strtolower((string) $completedParam) === 'true';
            json_response(sql_get_todos($uid, $completed));
        } catch (DatabaseUnavailable $e) {
            json_error('Database SQL non disponibile', 503);
        } catch (PDOException $e) {
            error_log('[ClasseMorta] To-Do SQL: ');
            json_error('Database SQL non disponibile', 503);
        }
    }

    private static function api_create_todo(): void
    {
        self::require_todo_sql();
        $uid = self::todo_uid();
        $data = validated_todo(request_body(), true);
        if ($data === null) {
            json_error('Dati To-Do non validi', 400);
        }
        try {
            json_response(sql_create_todo($uid, $data));
        } catch (DatabaseUnavailable $e) {
            json_error('Database SQL non disponibile', 503);
        } catch (PDOException $e) {
            error_log('[ClasseMorta] To-Do SQL: ');
            json_error('Database SQL non disponibile', 503);
        }
    }

    private static function api_update_todo(int $id): void
    {
        self::require_todo_sql();
        $uid = self::todo_uid();
        $data = validated_todo(request_body());
        if ($data === null) {
            json_error('Dati To-Do non validi', 400);
        }
        try {
            $todo = sql_update_todo($uid, $id, $data);
        } catch (DatabaseUnavailable $e) {
            json_error('Database SQL non disponibile', 503);
            return;
        } catch (PDOException $e) {
            error_log('[ClasseMorta] To-Do SQL: ');
            json_error('Database SQL non disponibile', 503);
            return;
        }
        if ($todo === null) {
            json_error('To-Do non trovato', 404);
        }
        json_response($todo);
    }

    private static function api_delete_todo(int $id): void
    {
        self::require_todo_sql();
        $uid = self::todo_uid();
        try {
            $deleted = sql_delete_todo($uid, $id);
        } catch (DatabaseUnavailable $e) {
            json_error('Database SQL non disponibile', 503);
            return;
        } catch (PDOException $e) {
            error_log('[ClasseMorta] To-Do SQL: ');
            json_error('Database SQL non disponibile', 503);
            return;
        }
        if (!$deleted) {
            json_error('To-Do non trovato', 404);
        }
        json_response(['success' => true]);
    }

    private static function api_calendar(): void
    {
        $today = new DateTimeImmutable('now', new DateTimeZone('Europe/Rome'));
        $year = (int) $today->format('Y');
        $month = (int) $today->format('n');
        $requested = query_param('month');
        if (is_string($requested) && preg_match('/^(\d{4})-(\d{2})$/', $requested, $m)) {
            $y = (int) $m[1];
            $mo = (int) $m[2];
            if ($mo >= 1 && $mo <= 12 && $y >= 2000 && $y <= 2100) {
                $year = $y;
                $month = $mo;
            }
        }
        $first = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month), new DateTimeZone('Europe/Rome'));
        $last = $first->modify('last day of this month');
        $from = $first->format('Y-m-d');
        $to = $last->format('Y-m-d');

        $client = current_client();
        $safe = static function (callable $fn): ?array {
            try {
                $result = $fn();
                return is_array($result) ? $result : null;
            } catch (AuthException $e) {
                throw $e;
            } catch (Throwable $e) {
                return null;
            }
        };
        try {
            $agenda = $safe(static fn(): array => $client->getAgendaRange($from, $to)) ?? [];
            $homeworkAll = $safe(static fn(): array => $client->getHomework()) ?? [];
            $absences = self::load_absence_details(
                static fn(): ?array => $safe(static fn(): array => $client->getAbsencesRange($from, $to))
            );
        } catch (AuthException $e) {
            json_error('Sessione scaduta', 401);
        }
        $homework = array_values(array_filter(
            $homeworkAll,
            static fn(array $h): bool => !empty($h['due_date']) && $h['due_date'] >= $from && $h['due_date'] <= $to
        ));

        json_response([
            'month' => sprintf('%04d-%02d', $year, $month),
            'attendance_available' => $absences !== null,
            'days' => self::build_calendar_days($year, $month, $agenda, $homework, $absences, $today),
        ]);
    }

    private static function build_calendar_days(
        int $year,
        int $month,
        array $agenda,
        array $homework,
        ?array $absences,
        DateTimeImmutable $today
    ): array {
        $eventsByDay = [];
        foreach ($agenda as $event) {
            $date = $event['date'] ?? null;
            if ($date) {
                $eventsByDay[$date][] = $event;
            }
        }
        $homeworkByDay = [];
        foreach ($homework as $item) {
            $date = $item['due_date'] ?? $item['date'] ?? null;
            if ($date) {
                $homeworkByDay[$date][] = $item;
            }
        }
        $absencesByDay = [];
        foreach ($absences ?? [] as $absence) {
            $date = $absence['date'] ?? null;
            if ($date) {
                $absencesByDay[$date][] = $absence;
            }
        }

        $first = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month), new DateTimeZone('Europe/Rome'));
        $last = $first->modify('last day of this month');
        $todayString = $today->format('Y-m-d');
        $days = [];
        for ($current = $first; $current <= $last; $current = $current->modify('+1 day')) {
            $key = $current->format('Y-m-d');
            $weekday = (int) $current->format('N') - 1; // 0=Lun ... 6=Dom
            $isPastWeekday = $weekday < 5 && $current < $today;
            $dayAbsences = $absencesByDay[$key] ?? [];
            $days[] = [
                'date' => $key,
                'day' => (int) $current->format('j'),
                'weekday' => $weekday,
                'is_today' => $key === $todayString,
                'attendance' => $absences === null ? null : self::attendance_for_day($dayAbsences, $isPastWeekday),
                'events' => $eventsByDay[$key] ?? [],
                'homework' => $homeworkByDay[$key] ?? [],
            ];
        }
        return $days;
    }

    private static function attendance_for_day(array $dayAbsences, bool $isPastWeekday): ?string
    {
        if ($dayAbsences) {
            $kinds = array_map([self::class, 'absence_kind'], $dayAbsences);
            if (in_array('R', $kinds, true)) {
                return 'R';
            }
            if (in_array('U', $kinds, true)) {
                return 'U';
            }
            return 'A';
        }
        return $isPastWeekday ? 'P' : null;
    }

    private static function absence_kind(array $absence): string
    {
        $type = strtoupper(trim((string) ($absence['type'] ?? '')));
        if (in_array($type, ['RB', 'R', 'U', 'A'], true)) {
            // Il ritardo breve (Rb → RB) conta come ritardo (R) per il calendario dell'Agenda.
            return $type === 'RB' ? 'R' : $type;
        }
        $description = cm_lowercase((string) ($absence['description'] ?? ''));
        if (str_contains($description, 'ritardo')) {
            return 'R';
        }
        if (str_contains($description, 'uscita')) {
            return 'U';
        }
        if (str_contains($description, 'assenza')) {
            return 'A';
        }
        return $type ?: '?';
    }

    private static function require_notice_membership(ClasseVivaClient $client, int $id, string $code): void
    {
        foreach ($client->getNoticeboard() as $notice) {
            if ((string) ($notice['id'] ?? '') === (string) $id
                && (string) ($notice['evtCode'] ?? 'CF') === $code) return;
        }
        json_error('Circolare non disponibile',404);
    }

    private static function valid_notice_code(mixed $value): bool
    {
        // Alcuni evtCode ClasseViva contengono '_' (es. comunicazioni PNRR): vanno accettati.
        return is_string($value) && strlen($value) >= 1 && strlen($value) <= 12
            && preg_match('/^[A-Za-z0-9_-]+$/', $value) === 1;
    }

    private static function api_notice_read(): void
    {
        $data = request_body();
        if (!is_array($data)) {
            json_error('Dati circolare non validi', 400);
        }
        $noticeId = $data['notice_id'] ?? null;
        if (is_string($noticeId) && preg_match('/^[0-9]{1,19}$/', $noticeId)) {
            $noticeId = (int) $noticeId;
        }
        $evtCode = $data['evt_code'] ?? 'CF';
        if (!is_int($noticeId) || $noticeId <= 0 || !self::valid_notice_code($evtCode)) {
            json_error('Dati circolare non validi', 400);
        }
        try {
            $client=current_client();
            self::require_notice_membership($client, $noticeId, $evtCode);
            json_response($client->markNoticeRead($evtCode, $noticeId));
        } catch (AuthException $e) {
            json_error('Sessione scaduta', 401);
        } catch (Throwable $e) {
            internal_error();
        }
    }

    private static function api_notice_download(int $noticeId): void
    {
        $evtCode = query_param('evtCode', 'CF');
        $evtCode = is_string($evtCode) ? $evtCode : 'CF';
        if ($noticeId <= 0 || !self::valid_notice_code($evtCode)) {
            json_error('Dati circolare non validi', 400);
        }
        try {
            $client=current_client();
            self::require_notice_membership($client, $noticeId, $evtCode);
            $content = $client->getNoticeAttachment($noticeId, $evtCode);
            if ($content === null) {
                json_error('Allegato non disponibile', 404);
            }
            $type = sniff_file_type($content);
            header('Content-Type: ' . $type['mime']);
            header('Content-Disposition: attachment; filename="circolare_' . $noticeId . '.' . $type['ext'] . '"');
            header('Content-Length: ' . strlen($content));
            echo $content;
            exit;
        } catch (AuthException $e) {
            json_error('Sessione scaduta', 401);
        } catch (Throwable $e) {
            internal_error();
        }
    }

    /** Download di un file della didattica (id = objectId dal listing /didactics). */
    private static function api_didactic_download(int $id): void
    {
        if ($id <= 0) {
            json_error('Materiale non valido', 400);
        }
        try {
            $client=current_client();
            $allowed=false;
            foreach ($client->getDidactics() as $teacher) foreach ($teacher['folders'] ?? [] as $folder) foreach ($folder['contents'] ?? [] as $item) {
                if ((string) ($item['id'] ?? '') === (string) $id) $allowed=true;
            }
            if (!$allowed) json_error('Materiale non disponibile',404);
            $content = $client->getDidacticItem($id);
            if ($content === null) {
                json_error('Materiale non disponibile', 404);
            }
            // I link sono restituiti dal download come wrapper JSON {"item":{"link":"URL"}}:
            // reindirizza all'URL reale invece di scaricare il file.
            if (($linkUrl = self::didactic_link_url($content)) !== null) {
                http_response_code(302);
                header('Location: ' . $linkUrl);
                exit;
            }
            $type = sniff_file_type($content);
            $stem = 'materiale_' . $id;
            $name = $type['ext'] === 'bin'
                ? $stem
                : $stem . '.' . $type['ext'];
            header('Content-Type: ' . $type['mime']);
            header('Content-Disposition: attachment; filename="' . $name . '"');
            header('Content-Length: ' . strlen($content));
            echo $content;
            exit;
        } catch (AuthException $e) {
            json_error('Sessione scaduta', 401);
        } catch (Throwable $e) {
            internal_error();
        }
    }

    /** Download di una pagella scrutinio. */
    private static function api_scrutinio_download(int $id): void
    {
        if ($id <= 0) {
            json_error('Scrutinio non valido', 400);
        }
        try {
            $client=current_client();
            $allowed=false;
            foreach ($client->getScrutini() as $item) if ((string) ($item['id'] ?? '') === (string) $id) $allowed=true;
            if (!$allowed) json_error('Pagella non disponibile',404);
            $content = $client->getScrutinioAttachment($id);
            if ($content === null) {
                json_error('Pagella non disponibile', 404);
            }
            $type = sniff_file_type($content);
            header('Content-Type: ' . $type['mime']);
            header('Content-Disposition: attachment; filename="pagella_' . $id . '.' . $type['ext'] . '"');
            header('Content-Length: ' . strlen($content));
            echo $content;
            exit;
        } catch (AuthException $e) {
            json_error('Sessione scaduta', 401);
        } catch (Throwable $e) {
            internal_error();
        }
    }

    /** URL del collegamento da un item link (wrapper JSON {"item":{"link":"..."}}); null se non è un link. */
    private static function didactic_link_url(string $content): ?string
    {
        $decoded = json_decode($content, true);
        if (!is_array($decoded)) {
            return null;
        }
        $item = $decoded['item'] ?? $decoded;
        $link = is_array($item) ? ($item['link'] ?? null) : null;
        return safe_external_link($link);
    }

    private static function api_get_timetable(): void
    {
        try {
            $result = SchoolTimetable::get(current_client()->getProfile());
            json_response(['success'=>true, 'has_timetable'=>is_array($result['timetable']),
                'class'=>$result['timetable']['classe'] ?? null, 'timetable'=>$result['timetable'],
                'source_url'=>$result['source_url'], 'meta'=>['updated_at'=>$result['updated_at'] ?? null]]);
        } catch (AuthException) {
            json_error('Sessione scaduta',401);
        } catch (Throwable) {
            internal_error();
        }
    }

    private static function api_get_timetable_class(): void
    {
        self::api_get_timetable();
    }

    private static function api_school_info(): void
    {
        try {
            $p=current_client()->getProfile();
            $school=(string) ($p['sede_codice'] ?? '');
            $class=(string) ($p['classe_desc'] ?? '');
            json_response(['success'=>true,'school_code'=>$school,'class'=>$class,
                'timetable_image'=>getSchoolTimetableImage($school,$class)]);
        } catch (AuthException) {
            json_error('Sessione scaduta',401);
        } catch (Throwable) {
            internal_error();
        }
    }

    private static function api_timetable_image(): void
    {
        // Ignora ogni codice/classe fornito dal client.
        self::api_school_info();
    }

    /* ---------------- Rendering e statici ---------------- */

    private static function render(string $template, array $vars = []): void
    {
        // Tema scelto nelle Impostazioni (default "auto" = comportamento di sistema).
        if (!isset($vars['cm_theme'])) {
            $vars['cm_theme'] = 'auto';
            $username = current_username();
            if ($username) {
                try {
                    $theme = get_user_preferences($username)['theme'] ?? null;
                    if (in_array($theme, self::PREFERENCE_ALLOWED['theme'], true)) {
                        $vars['cm_theme'] = $theme;
                    }
                } catch (Throwable $e) {
                    // DB non disponibile: resta "auto".
                }
            }
        }
        extract($vars, EXTR_SKIP);
        $nonce = cm_nonce();
        $username = $username ?? '';
        security_headers($nonce, true);
        require __DIR__ . '/../templates/' . $template;
    }

    private static function serve_static(string $path): void
    {
        $file = __DIR__ . '/../static/' . substr($path, strlen('/static/'));
        $real = realpath($file);
        $staticRoot = realpath(__DIR__ . '/../static');
        if ($real === false || $staticRoot === false || !str_starts_with($real, $staticRoot) || !is_file($real)) {
            json_error('Risorsa non trovata', 404);
        }
        $types = [
            'css' => 'text/css; charset=utf-8',
            'js' => 'application/javascript; charset=utf-8',
            'png' => 'image/png',
            'svg' => 'image/svg+xml',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'ico' => 'image/x-icon',
        ];
        $ext = strtolower(pathinfo($real, PATHINFO_EXTENSION));
        header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
        header('Cache-Control: public, max-age=3600');
        readfile($real);
        exit;
    }
}
