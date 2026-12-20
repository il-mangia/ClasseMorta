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
        'media' => ['votes', 'general', 'subjects'],
    ];

    private const ABSENCE_DETAILS_NOTICE_VERSION = '2';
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
        if ($path === '/valutazioni') {
            redirect_to('/voti?view=scrutini');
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
            error_log('[ClasseMorta] Errore lezioni: ' . $e->getMessage());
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
        $userKey = self::timetable_user_key();
        $hasTimetable = false;
        $timetableData = null;
        $class = null;
        $error = false;
        $errorMessage = null;

        try {
            if ($userKey !== null) {
                // Controlla prima la cache: con un orario valido non serve chiamare ClasseViva.
                $cached = TimetableOcr::getUserTimetable($userKey);
                $now = cm_datetime();
                $nextScan = $cached['meta']['next_scan_after'] ?? '';
                $isExpired = !is_string($nextScan) || $nextScan <= $now;
                $hasValidCache = $cached !== null && isset($cached['timetable']) && !$isExpired;

                if ($hasValidCache) {
                    // Cache valida e non scaduta
                    $hasTimetable = true;
                    $timetableData = $cached['timetable'];
                    $class = $timetableData['classe'] ?? null;
                } elseif ($cached !== null && isset($cached['timetable'])) {
                    // Cache scaduta ma con dati - usali come fallback
                    $hasTimetable = true;
                    $timetableData = $cached['timetable'];
                    $class = $timetableData['classe'] ?? null;
                }

                // Se non c'è cache valida, ottieni l'URL tramite ClasseViva e fai l'OCR
                if (!$hasTimetable || $isExpired) {
                    $sourceUrl = null;

                    if ($cached !== null && !empty($cached['meta']['source_url'] ?? '')) {
                        // Cache esiste con source_url
                        // Il refresh normale verifica l'hash remoto e salta l'OCR se
                        // il file non è cambiato. Non forzarlo a ogni caricamento pagina.
                        $result = TimetableOcr::getOrRefreshUserTimetable($userKey);
                        if (isset($result['timetable'])) {
                            $hasTimetable = true;
                            $timetableData = $result['timetable'];
                            $class = $result['timetable']['classe'] ?? $class;
                        } elseif (isset($result['error'])) {
                            $error = true;
                            $errorMessage = $result['error'];
                        }
                    } else {
                        // Nessun source_url - ottieni l'immagine tramite ClasseViva
                        $profile = current_client()->getProfile();
                        $schoolCode = $profile['sede_codice'] ?? null;
                        $displayName = $profile['classe_desc'] ?? null;

                        // Normalizza classe: "4DINF INFORMATICA" -> "4 DINF"
                        $normalizedClass = null;
                        if ($displayName !== null) {
                            $normalizedClass = preg_match('/^(\d+\s*)([A-Z]{1,4})/', $displayName, $m)
                                ? trim($m[1]) . ' ' . $m[2]
                                : $displayName;
                        }

                        if ($schoolCode !== null && $normalizedClass !== null) {
                            $sourceUrl = getSchoolTimetableImage((string) $schoolCode, $normalizedClass);

                            if ($sourceUrl !== null) {
                                $result = TimetableOcr::scanFromInput($userKey, [
                                    'source_url' => $sourceUrl,
                                    'target_class' => $normalizedClass,
                                    'school_code' => (string) $schoolCode,
                                ]);

                                if (isset($result['timetable'])) {
                                    $hasTimetable = true;
                                    $timetableData = $result['timetable'];
                                    $class = $result['timetable']['classe'] ?? $normalizedClass;
                                } elseif (isset($result['error'])) {
                                    $error = true;
                                    $errorMessage = $result['error'];
                                }
                            }
                        }
                    }
                }
            }
        } catch (TimetableOcrException $e) {
            $error = true;
            $errorMessage = $e->getMessage();
        } catch (AuthException) {
            redirect_to('/login');
        } catch (DatabaseUnavailable $e) {
            $error = true;
            $errorMessage = 'Archivio locale non disponibile';
        } catch (PDOException $e) {
            $error = true;
            $errorMessage = 'Database non disponibile';
        } catch (Throwable $e) {
            error_log('[ClasseMorta] Orario: ' . $e->getMessage());
            $error = true;
            $errorMessage = 'Errore imprevisto nel caricamento dell’orario.';
        }

        // Trasforma i dati per il template
        $timetable = self::transform_timetable_for_template($timetableData, $class);

        self::render('orario.php', [
            'username' => current_display_name() ?? '',
            'account' => current_username() ?? '',
            'class' => $class,
            'timetable' => $timetable,
            'has_timetable' => $hasTimetable,
            'error' => $error,
            'error_message' => $errorMessage,
        ]);
    }

    /** Trasforma i dati dell'orario nel formato richiesto dal template. */
    private static function transform_timetable_for_template(?array $timetableData, ?string $defaultClass): array
    {
        $giorniNomi = ['Lunedì', 'Martedì', 'Mercoledì', 'Giovedì', 'Venerdì'];

        if ($timetableData === null) {
            return ['columns' => $giorniNomi, 'days' => []];
        }

        // Numero massimo di ore presenti nei dati (es. rientro pomeridiano:
        // ore 7-8); fallback 6 per gli orari senza lezioni.
        $maxOra = 6;
        foreach ($timetableData['giorni'] ?? [] as $giorno) {
            foreach ($giorno['lezioni'] ?? [] as $lezione) {
                $ora = (int) ($lezione['ora'] ?? 0);
                if ($ora > $maxOra) {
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
                if ($ora < 1) {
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
            json_error('Metodo non consentito', 405);
        }
        if ($path === '/api/todos') {
            if ($method === 'GET') {
                self::api_get_todos();
            }
            if ($method === 'POST') {
                self::api_create_todo();
            }
            json_error('Metodo non consentito', 405);
        }
        if ($path === '/api/timetable') {
            if ($method === 'GET') {
                self::api_get_timetable();
            }
            if ($method === 'DELETE') {
                self::api_delete_timetable();
            }
            json_error('Metodo non consentito', 405);
        }
        if ($path === '/api/orario') {
            if ($method === 'GET') {
                self::api_get_timetable();
            }
            if ($method === 'DELETE') {
                self::api_delete_timetable();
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
                self::api_scan_timetable();
            }
            json_error('Metodo non consentito', 405);
        }
        if ($path === '/api/orario/class') {
            self::api_get_timetable_class();
            return;
        }
        if ($path === '/api/orario-image') {
            self::api_timetable_image();
            return;
        }
        if ($path === '/api/orario/scan') {
            if ($method === 'POST') {
                self::api_scan_timetable();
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
            case '/api/orario/class':
                self::api_get_timetable_class();
                return;
            case '/api/timetable/class':
                self::api_get_timetable_class();
                return;
            case '/api/classeviva/profile':
                self::cv('getProfile');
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
            case '/api/classeviva/lessons':
                $today = new DateTimeImmutable('today', new DateTimeZone('Europe/Rome'));
                $month = query_param('month');
                if ($month === null) {
                    $from = $today->modify('-60 days');
                    $to = $today;
                } else {
                    if (!is_string($month) || !preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/D', $month)) {
                        json_error('Mese non valido', 400);
                    }
                    $from = new DateTimeImmutable($month . '-01', $today->getTimezone());
                    $to = $from->modify('last day of this month');
                }
                self::cv('getLessons', $from->format('Y-m-d'), $to->format('Y-m-d'));
                return;
            case '/api/classeviva/absences':
                try {
                    $rows = self::load_absence_details(static fn(): array => current_client()->getAbsences());
                    $items = [];
                    foreach ($rows ?? [] as $row) {
                        $type = $row['type'];
                        if (str_starts_with($row['code'], 'ABP') || $row['code'] === 'ABAP') {
                            $type = 'P';
                        }
                        $items[] = ['type' => $type, 'status' => $row['status'], 'date' => $row['date']];
                    }
                    json_response(['available' => $rows !== null, 'items' => $items]);
                } catch (AuthException $e) {
                    json_error('Sessione scaduta', 401);
                } catch (Throwable $e) {
                    internal_error();
                }
                return;
            case '/api/classeviva/notes':
                self::cv('getNotes');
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

            $client = new ClasseVivaClient($username, $password);
            $client->login();

            // Al primo login l'utente si ottiene la sua tabella to-do SQL.
            if (db_sql_enabled()) {
                // Nome dedicato: $data e' il body della richiesta, $data['remember'] serve sotto.
                $sessionData = $client->sessionData();
                $key = (string) ($sessionData['ident'] ?? '') !== '' ? (string) $sessionData['ident'] : (string) ($sessionData['uid'] ?? '');
                if ($key !== '') {
                    try {
                        sql_todo_ensure_table($key);
                    } catch (PDOException $e) {
                        error_log('[ClasseMorta] Login: tabella to-do SQL ' . $e->getMessage());
                    }
                }
            }

            $remember = in_array($data['remember'] ?? false, [true, 'true', 'on', '1'], true);
            $lifetime = $remember ? (int) cm_config('remember_ttl', 604800) : (int) cm_config('session_ttl', 28800);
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
            error_log('[ClasseMorta] Login: ' . $e->getMessage());
            json_error('Archivio locale temporaneamente non disponibile', 503);
        } catch (PDOException $e) {
            error_log('[ClasseMorta] Login: errore SQLite, SQLSTATE ' . $e->getCode());
            json_error('Archivio locale temporaneamente non disponibile', 503);
        } catch (ApiException $e) {
            error_log('[ClasseMorta] Login: ' . $e->getMessage());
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
        $session = current_session();
        if ($session === null) {
            clear_session_cookie();
            json_error('Sessione scaduta', 401);
        }
        $data = request_body();
        $csrfToken = $data['csrf'] ?? null;
        if (!is_string($csrfToken) || !csrf_verify($csrfToken)) {
            json_error('Token CSRF non valido', 403);
        }
        db_session_revoke((string) $session['token']);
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
            json_response(get_user_preferences_readonly($username));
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
            json_response(get_user_preferences_readonly($username));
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
            error_log('[ClasseMorta] To-Do SQL: ' . $e->getMessage());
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
            error_log('[ClasseMorta] To-Do SQL: ' . $e->getMessage());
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
            error_log('[ClasseMorta] To-Do SQL: ' . $e->getMessage());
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
            error_log('[ClasseMorta] To-Do SQL: ' . $e->getMessage());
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
        $csrfToken = $data['csrf'] ?? null;
        if (!is_string($csrfToken) || !csrf_verify($csrfToken)) {
            json_error('Token CSRF non valido', 403);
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
            json_response(current_client()->markNoticeRead($evtCode, $noticeId));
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
            $content = current_client()->getNoticeAttachment($noticeId, $evtCode);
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
            $content = current_client()->getDidacticItem($id);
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
            $content = current_client()->getScrutinioAttachment($id);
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
        return is_string($link) && $link !== '' ? $link : null;
    }

    /** Chiave orario: ident ClasseViva su SQL (come la to-do), users.id su SQLite. */
    private static function timetable_user_key(bool $create = false): string|int|null
    {
        $username = current_username();
        if ($username === null || $username === '') {
            json_error('Non autenticato', 401);
        }
        if (db_sql_enabled()) {
            $session = current_session();
            $key = (string) (($session['cv_ident'] ?? '') ?: ($session['cv_uid'] ?? ''));
            if ($key === '') {
                json_error('Sessione senza profilo ClasseViva', 401);
            }
            return $key;
        }
        if ($create) {
            return (int) get_or_create_user($username)['id'];
        }
        return find_local_user_id($username);
    }

    private static function api_get_timetable(): void
    {
        try {
            $userKey = self::timetable_user_key();
            $refreshParam = strtolower((string) (query_param('refresh', '0') ?? '0'));
            $forceRefresh = in_array($refreshParam, ['1', 'true', 'yes'], true);
            $result = $userKey === null ? null : TimetableOcr::getOrRefreshUserTimetable($userKey, $forceRefresh);
            if ($result === null) {
                json_response([
                    'success' => true,
                    'has_timetable' => false,
                    'timetable' => null,
                    'meta' => null,
                ]);
            }
            json_response([
                'success' => true,
                'has_timetable' => true,
                'cached' => (bool) ($result['cached'] ?? true),
                'timetable' => $result['timetable'],
                'meta' => $result['meta'],
                'refresh_warning' => $result['refresh_warning'] ?? null,
            ]);
        } catch (TimetableOcrException $e) {
            json_error($e->getMessage(), $e->httpStatus);
        } catch (DatabaseUnavailable $e) {
            json_error('Archivio locale non disponibile', 503);
        } catch (PDOException $e) {
            error_log('[ClasseMorta] Timetable SQL: ' . $e->getMessage());
            json_error('Database SQL non disponibile', 503);
        } catch (Throwable $e) {
            internal_error();
        }
    }

    private static function api_scan_timetable(): void
    {
        try {
            $userKey = self::timetable_user_key(true);
            $input = [];

            if (isset($_FILES['file']) && is_array($_FILES['file'])) {
                $err = (int) ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE);
                if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
                    json_error('Il file supera la dimensione massima consentita (10 MB).', 413);
                }
                if ($err !== UPLOAD_ERR_OK) {
                    json_error('Errore durante il caricamento del file.', 400);
                }
                $tmpPath = (string) ($_FILES['file']['tmp_name'] ?? '');
                if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
                    json_error('File caricato non valido.', 400);
                }
                $fileSize = filesize($tmpPath);
                if ($fileSize === false || $fileSize > TimetableOcr::MAX_FILE_BYTES) {
                    json_error('Il file supera la dimensione massima consentita (10 MB).', 413);
                }
                $bytes = file_get_contents($tmpPath);
                if ($bytes === false) {
                    json_error('Impossibile leggere il file caricato.', 400);
                }
                $input['bytes'] = $bytes;
                $input['mime_type'] = $_FILES['file']['type'] ?? null;
                $input['target_class'] = $_POST['target_class'] ?? null;
                $input['school_code'] = $_POST['school_code'] ?? null;
                $input['mode'] = $_POST['mode'] ?? 'extract';
                $input['force'] = !empty($_POST['force']) && $_POST['force'] !== '0' && $_POST['force'] !== 'false';
            } else {
                $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
                if (str_contains($contentType, 'multipart/form-data') && empty($_POST) && empty($_FILES)) {
                    json_error('File troppo grande o richiesta multipart non valida (max 10 MB).', 400);
                }
                // 10 MB binari diventano circa 13.34 MB in Base64, oltre ai campi JSON.
                $data = request_body(14 * 1024 * 1024);
                $input['image_base64'] = $data['image_base64'] ?? null;
                $input['mime_type'] = $data['mime_type'] ?? null;
                $input['source_url'] = $data['source_url'] ?? null;
                $input['target_class'] = $data['target_class'] ?? null;
                $input['school_code'] = $data['school_code'] ?? null;
                $input['mode'] = $data['mode'] ?? 'extract';
                $input['force'] = !empty($data['force']) && $data['force'] !== '0' && $data['force'] !== 'false';
            }

            json_response(TimetableOcr::scanFromInput($userKey, $input));
        } catch (TimetableOcrException $e) {
            json_error($e->getMessage(), $e->httpStatus);
        } catch (DatabaseUnavailable $e) {
            json_error('Archivio locale non disponibile', 503);
        } catch (PDOException $e) {
            error_log('[ClasseMorta] Timetable SQL: ' . $e->getMessage());
            json_error('Database SQL non disponibile', 503);
        } catch (Throwable $e) {
            internal_error();
        }
    }

    private static function api_delete_timetable(): void
    {
        try {
            $userKey = self::timetable_user_key();
            $deleted = $userKey !== null && TimetableOcr::deleteUserTimetable($userKey);
            json_response(['success' => true, 'deleted' => $deleted]);
        } catch (DatabaseUnavailable $e) {
            json_error('Archivio locale non disponibile', 503);
        } catch (PDOException $e) {
            error_log('[ClasseMorta] Timetable SQL: ' . $e->getMessage());
            json_error('Database SQL non disponibile', 503);
        } catch (Throwable $e) {
            internal_error();
        }
    }

    private static function api_get_timetable_class(): void
    {
        try {
            $userKey = self::timetable_user_key();
            $result = $userKey === null ? null : TimetableOcr::getOrRefreshUserTimetable($userKey);
            if ($result === null || !isset($result['timetable'])) {
                json_response(['success' => true, 'has_timetable' => false, 'class' => null, 'timetable' => null]);
                return;
            }
            $timetable = $result['timetable'];
            $class = $timetable['classe'] ?? null;
            json_response([
                'success' => true,
                'has_timetable' => true,
                'class' => $class,
                'timetable' => $timetable,
                'cached' => $result['cached'] ?? false,
                'meta' => $result['meta'] ?? null,
            ]);
        } catch (TimetableOcrException $e) {
            json_error($e->getMessage(), $e->httpStatus);
        } catch (DatabaseUnavailable $e) {
            json_error('Archivio locale non disponibile', 503);
        } catch (PDOException $e) {
            error_log('[ClasseMorta] Timetable SQL: ' . $e->getMessage());
            json_error('Database SQL non disponibile', 503);
        } catch (AuthException $e) {
            json_error('Sessione scaduta', 401);
        } catch (Throwable $e) {
            internal_error();
        }
    }

    /** Restituisce meccanografico scuola, classe e link immagine orario dell'utente tramite ClasseViva. */
    private static function api_school_info(): void
    {
        try {
            $profile = current_client()->getProfile();
            $schoolCode = $profile['sede_codice'] ?? null;
            $className = $profile['classe_desc'] ?? null;

            // Estrai l'URL dell'immagine dell'orario usando il nostro script
            $timetableImage = null;
            if ($schoolCode !== null && $className !== null) {
                $timetableImage = getSchoolTimetableImage($schoolCode, $className);
            }

            json_response([
                'success' => true,
                'school_code' => $schoolCode,
                'school_code_raw' => $profile['schoolpass'] ?? null,
                'class' => $className,
                'class_id' => $profile['classe_ident'] ?? null,
                'class_year' => $profile['anno_scol'] ?? null,
                'timetable_image' => $timetableImage,
                'student' => [
                    'id' => $profile['id'] ?? null,
                    'first_name' => $profile['nome'] ?? null,
                    'last_name' => $profile['cognome'] ?? null,
                    'date_of_birth' => $profile['data_nascita'] ?? null,
                ],
            ]);
        } catch (AuthException $e) {
            json_error('Sessione scaduta', 401);
        } catch (Throwable $e) {
            internal_error();
        }
    }

    /** Endpoint immagine orario: usa school_code e class da query param o dalla sessione. */
    private static function api_timetable_image(): void
    {
        try {
            $schoolCode = query_param('school_code');
            $className = query_param('class');

            // Se non forniti nei parametri, ottieni dal profilo ClasseViva
            $profile = null;
            if (!is_string($schoolCode) || $schoolCode === '') {
                $profile ??= current_client()->getProfile();
                $schoolCode = $profile['sede_codice'] ?? null;
            }
            if (!is_string($className) || $className === '') {
                $profile ??= current_client()->getProfile();
                $className = $profile['classe_desc'] ?? null;
            }

            if ($schoolCode === null || $className === null || $schoolCode === '' || $className === '') {
                json_error('Impossibile determinare school_code o class', 400);
            }

            // Normalizza la classe: "4DINF INFORMATICA" -> "4 DINF"
            // Estrai solo la parte "4 DINF" (primo numero + 3-4 lettere)
            $normalizedClass = preg_match('/^(\d+\s*)([A-Z]{1,4})/', $className, $m)
                ? trim($m[1]) . ' ' . $m[2]
                : $className;

            $imageUrl = getSchoolTimetableImage($schoolCode, $normalizedClass);

            if ($imageUrl === null) {
                // Fallback: prova con la classe originale
                $imageUrl = getSchoolTimetableImage($schoolCode, $className);
            }

            json_response([
                'success' => true,
                'school_code' => $schoolCode,
                'class' => $className,
                'class_normalized' => $normalizedClass,
                'timetable_image' => $imageUrl,
            ]);
        } catch (AuthException $e) {
            json_error('Sessione scaduta', 401);
        } catch (Throwable $e) {
            internal_error();
        }
    }

    /* ---------------- Rendering e statici ---------------- */

    private static function render(string $template, array $vars = []): void
    {
        // Tema scelto nelle Impostazioni (default "auto" = comportamento di sistema).
        if (!isset($vars['cm_theme'])) {
            $vars['cm_theme'] = 'auto';
            $sessionUser = current_username();
            if ($sessionUser) {
                try {
                    $theme = get_user_preferences_readonly($sessionUser)['theme'] ?? null;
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
        $account = $account ?? '';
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
