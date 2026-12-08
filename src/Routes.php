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

    public const ABSENCE_TYPES = ['A' => 'Assenza', 'R' => 'Ritardo', 'U' => 'Uscita anticipata'];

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
        if ($method !== 'GET') {
            json_error('Metodo non consentito', 405);
        }
        $pages = [
            '/dashboard' => 'dashboard.php',
            '/voti' => 'voti.php',
            '/agenda' => 'agenda.php',
            '/orario' => 'orario.php',
            '/bacheca' => 'bacheca.php',
            '/scrutini' => 'scrutini.php',
        ];
        if (isset($pages[$path])) {
            self::render($pages[$path], ['username' => current_username() ?? '']);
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
        $month = is_string($month) ? $month : null;
        if ($months && !isset($months[$month])) {
            $month = array_key_last($months);
        }

        $filters = match ($section) {
            'note' => ['annotation' => 'Annotazioni', 'disciplinary' => 'Note disciplinari e richiami'],
            'assenze' => ['unjustified' => 'Da giustificare', 'pending' => 'In attesa', 'justified' => 'Giustificate'],
            default => [],
        };
        $selectedFilter = query_param('filtro');
        $selectedFilter = is_string($selectedFilter) && isset($filters[$selectedFilter]) ? $selectedFilter : null;

        $error = false;
        $rows = [];
        $groups = [];
        try {
            $client = current_client();
            if ($section === 'lezioni') {
                $range = $months[$month] ?? null;
                if ($range !== null) {
                    $rows = $client->getLessons($range[0], $range[1]);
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
            } elseif ($section === 'note') {
                $rows = $client->getNotes();
                if ($selectedFilter !== null) {
                    $rows = array_values(array_filter($rows, static fn(array $r): bool => ($r['kind'] ?? null) === $selectedFilter));
                }
                usort($rows, static fn(array $a, array $b): int => strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? '')));
            } else {
                $rows = $client->getAbsences();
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
            $parts = parse_url((string) cm_config('libretto_web_url', 'https://web.spaggiari.eu/'));
            if (is_array($parts) && ($parts['scheme'] ?? '') === 'https' && ($parts['host'] ?? '') === 'web.spaggiari.eu') {
                $librettoUrl = (string) cm_config('libretto_web_url');
                $librettoDirect = isset($parts['path']) && $parts['path'] !== '' && $parts['path'] !== '/';
            }
        }

        $pageSize = 12;
        $items = $section === 'lezioni' ? $groups : $rows;
        $pageCount = max(1, (int) ceil(count($items) / $pageSize));
        $page = (int) (query_param('pagina', 1) ?? 1);
        $page = min($pageCount, max(1, $page));
        $offset = ($page - 1) * $pageSize;

        self::render('lezioni.php', [
            'username' => current_username() ?? '',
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
        ]);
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
        if ($method === 'POST' && $path === '/api/classeviva/noticeboard/read') {
            self::api_notice_read();
            return;
        }
        if ($method !== 'GET') {
            json_error('Metodo non consentito', 405);
        }
        switch ($path) {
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
            case '/api/classeviva/noticeboard':
                self::cv('getNoticeboard');
                return;
            case '/api/classeviva/calendar':
                self::api_calendar();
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
            get_or_create_user($username);

            // Al primo login l'utente si ottiene la sua tabella to-do SQL.
            if (db_sql_enabled()) {
                $data = $client->sessionData();
                $key = (string) ($data['ident'] ?? '') !== '' ? (string) $data['ident'] : (string) ($data['uid'] ?? '');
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
        $safe = static function (callable $fn): array {
            try {
                $result = $fn();
                return is_array($result) ? $result : [];
            } catch (AuthException $e) {
                throw $e;
            } catch (Throwable $e) {
                return [];
            }
        };
        try {
            $agenda = $safe(static fn(): array => $client->getAgendaRange($from, $to));
            $absences = $safe(static fn(): array => $client->getAbsencesRange($from, $to));
            $homeworkAll = $safe(static fn(): array => $client->getHomework());
        } catch (AuthException $e) {
            json_error('Sessione scaduta', 401);
        }
        $homework = array_values(array_filter(
            $homeworkAll,
            static fn(array $h): bool => !empty($h['due_date']) && $h['due_date'] >= $from && $h['due_date'] <= $to
        ));

        json_response([
            'month' => sprintf('%04d-%02d', $year, $month),
            'days' => self::build_calendar_days($year, $month, $agenda, $homework, $absences, $today),
        ]);
    }

    private static function build_calendar_days(
        int $year,
        int $month,
        array $agenda,
        array $homework,
        array $absences,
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
        foreach ($absences as $absence) {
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
                'attendance' => self::attendance_for_day($dayAbsences, $isPastWeekday),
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
        if (in_array($type, ['R', 'U', 'A'], true)) {
            return $type;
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
        return is_string($value) && strlen($value) >= 1 && strlen($value) <= 12
            && preg_match('/^[a-zA-Z0-9]+$/', $value) === 1;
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
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="circolare_' . $noticeId . '.pdf"');
            echo $content;
            exit;
        } catch (AuthException $e) {
            json_error('Sessione scaduta', 401);
        } catch (Throwable $e) {
            internal_error();
        }
    }

    /** Chiave orario: ident ClasseViva su SQL (come la to-do), users.id su SQLite. */
    private static function timetable_user_key(): string|int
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
        $user = get_or_create_user($username);
        return (int) $user['id'];
    }

    private static function api_get_timetable(): void
    {
        try {
            $userKey = self::timetable_user_key();
            $refreshParam = strtolower((string) (query_param('refresh', '0') ?? '0'));
            $forceRefresh = in_array($refreshParam, ['1', 'true', 'yes'], true);
            $result = TimetableOcr::getOrRefreshUserTimetable($userKey, $forceRefresh);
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
            $userKey = self::timetable_user_key();
            $input = [];

            if (isset($_FILES['file']) && is_array($_FILES['file'])) {
                $err = (int) ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE);
                if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
                    json_error('Il file supera la dimensione massima consentita (10 MB).', 400);
                }
                if ($err !== UPLOAD_ERR_OK) {
                    json_error('Errore durante il caricamento del file.', 400);
                }
                $tmpPath = (string) ($_FILES['file']['tmp_name'] ?? '');
                if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
                    json_error('File caricato non valido.', 400);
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
                $data = request_body();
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
            $deleted = TimetableOcr::deleteUserTimetable($userKey);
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
            $result = TimetableOcr::getOrRefreshUserTimetable($userKey);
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
            if (!is_string($schoolCode) || $schoolCode === '') {
                $profile = current_client()->getProfile();
                $schoolCode = $profile['sede_codice'] ?? null;
            }
            if (!is_string($className) || $className === '') {
                $profile = current_client()->getProfile();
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
