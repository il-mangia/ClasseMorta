<?php
/**
 * Client ClasseViva in PHP: riproduce le chiamate REST usate da Classeviva.py
 * (https://web.spaggiari.eu/rest/w1/...) e la normalizzazione dei dati
 * consumata dai template e dall'interfaccia Alpine.
 */
declare(strict_types=1);

class AuthException extends RuntimeException
{
}

/** ClasseViva nega l'accesso per IP segnalato (testo ufficiale "Access Denied: your IP address is flagged..."). */
class AccessDeniedException extends RuntimeException
{
}

class ApiException extends RuntimeException
{
}

class ClasseVivaClient
{
    private const BASE = 'https://web.spaggiari.eu';
    private const REST = self::BASE . '/rest/w1';
    private const LOGIN = self::BASE . '/home/app/default/login.php?target=&mode=';
    private const AUTH = self::BASE . '/auth-p7/app/default/AuthApi4.php?a=aLoginPwd';

    private string $identifier;
    private ?string $password;
    private ?string $cookie;
    private ?string $uid;
    private ?string $ident;
    private bool $loggedIn = false;

    public function __construct(string $username, ?string $password = null, ?array $session = null)
    {
        $this->identifier = $username;
        $this->password = $password;
        $this->cookie = $session['cookie'] ?? null;
        $this->uid = $session['uid'] ?? null;
        $this->ident = $session['ident'] ?? null;
        $this->loggedIn = !empty($this->uid) && !empty($this->cookie);
    }

    /** Dati da salvare nella sessione lato server. */
    public function sessionData(): array
    {
        return [
            'uid' => $this->uid,
            'ident' => $this->ident,
            'cookie' => $this->cookie,
        ];
    }

    public function isLoggedIn(): bool
    {
        return $this->loggedIn;
    }

    /** Effettua il login: prima ottiene il PHPSESSID, poi autentica e risolve lo uid via whoami. */
    public function login(): void
    {
        if (!extension_loaded('curl')) {
            throw new ApiException('Estensione curl non disponibile');
        }
        // La pagina di accesso imposta il cookie di sessione PHP.
        $landing = $this->request('GET', self::LOGIN);
        if (self::isAccessDeniedBody((string) $landing['body'])) {
            throw new AccessDeniedException('Accesso ClasseViva negato per IP segnalato');
        }
        if ($landing['status'] !== 200) {
            throw new ApiException('Pagina di accesso ClasseViva: HTTP ' . $landing['status']);
        }
        $response = $this->request('POST', self::AUTH, [
            'cid' => '',
            'uid' => $this->identifier,
            'pwd' => $this->password ?? '',
            'pin' => '',
            'target' => '',
        ]);

        if (self::isAccessDeniedBody((string) $response['body'])) {
            throw new AccessDeniedException('Accesso ClasseViva negato per IP segnalato');
        }
        if (in_array($response['status'], [401, 422], true)) {
            throw new AuthException('Accesso a ClasseViva non riuscito');
        }
        if ($response['status'] !== 200 || !is_array($response['json'])) {
            throw new ApiException('Autenticazione ClasseViva: risposta inattesa, HTTP ' . $response['status']);
        }
        if (!$this->cookie) {
            throw new ApiException('Autenticazione ClasseViva: cookie di sessione assente');
        }

        $whoami = $this->request('GET', self::REST . '/misc/whoami');
        if (self::isAccessDeniedBody((string) $whoami['body'])) {
            throw new AccessDeniedException('Accesso ClasseViva negato per IP segnalato');
        }
        if (in_array($whoami['status'], [401, 422], true)) {
            throw new AuthException('Sessione ClasseViva non valida');
        }
        $id = $whoami['json']['id'] ?? null;
        if ($whoami['status'] !== 200 || (!is_int($id) && !is_string($id)) || (string) $id === '') {
            throw new ApiException('Profilo ClasseViva: risposta inattesa, HTTP ' . $whoami['status']);
        }
        if (!$this->cookie) {
            throw new ApiException('Profilo ClasseViva: cookie di sessione assente');
        }
        $this->uid = (string) $id;
        $this->ident = (string) ($whoami['json']['ident'] ?? $this->identifier);
        $this->loggedIn = true;
        $this->password = null; // Non conserviamo la password oltre il login.
    }

    /**
     * True se il corpo risposta segnala il blocco IP ufficiale di ClasseViva
     * ("Access Denied: your IP address is flagged for possible suspicious
     * internet activity"). Solo booleani sui marcatori: il corpo può contenere
     * l'indirizzo IP e non va mai loggato né riportato.
     */
    public static function isAccessDeniedBody(string $body): bool
    {
        $lower = strtolower($body);
        if (str_contains($lower, 'ip address is flagged') || str_contains($lower, 'flagged for possible suspicious')) {
            return true;
        }
        return str_contains($lower, 'access denied') && str_contains($lower, 'suspicious');
    }

    /** Esegue una richiesta HTTP e traccia il cookie PHPSESSID tra le chiamate. */
    private function request(string $method, string $url, ?array $fields = null, bool $binary = false): array
    {
        $ch = curl_init($url);
        $headers = [
            'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
            'Z-Dev-ApiKey: Tg1NWEwNGIgIC0K',
            'User-Agent: CVVS/std/4.2.3 Android/12',
            'X-Requested-With: XMLHttpRequest',
            'Origin: https://web.spaggiari.eu',
            'Referer: https://web.spaggiari.eu/home/app/default/login.php?target=&mode=',
        ];
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => (bool) cm_config('verify_ssl', true),
            CURLOPT_SSL_VERIFYHOST => cm_config('verify_ssl', true) ? 2 : 0,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_COOKIEFILE => '',
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        ];
        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $fields === null ? '' : http_build_query($fields);
        } elseif ($method !== 'GET') {
            $options[CURLOPT_CUSTOMREQUEST] = $method;
        }
        curl_setopt_array($ch, $options);
        if ($this->cookie !== null && $this->cookie !== '') {
            // Le righe salvate hanno già il formato della cookie jar di curl
            // (domain\t...name\tvalue): si riiniettano così come sono.
            foreach (explode("\n", $this->cookie) as $line) {
                if ($line !== '') {
                    curl_setopt($ch, CURLOPT_COOKIELIST, $line);
                }
            }
        }

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $errorCode = curl_errno($ch);
        $cookies = curl_getinfo($ch, CURLINFO_COOKIELIST);
        curl_close($ch);

        if ($body === false) {
            throw new ApiException('Errore di comunicazione con ClasseViva: cURL ' . $errorCode);
        }
        // Riporto tutti i cookie del dominio (non solo PHPSESSID): la protezione
        // bot emette cookie aggiuntivi (es. HttpOnly) senza i quali whoami dà 401.
        // Le righe restano nel formato cookie-jar di curl, anche con il prefisso
        // #HttpOnly_, che CURLOPT_COOKIELIST accetta alla riiniezione.
        $this->cookie = null;
        $lines = [];
        foreach ($cookies ?: [] as $line) {
            $domainField = str_starts_with($line, '#HttpOnly_') ? substr($line, 10) : $line;
            $parts = explode("\t", $domainField, 7);
            if (count($parts) === 7 && in_array($parts[0], ['web.spaggiari.eu', '.web.spaggiari.eu', 'spaggiari.eu', '.spaggiari.eu'], true)) {
                $lines[] = $line;
            }
        }
        if ($lines !== []) {
            $this->cookie = implode("\n", $lines);
        }
        $decoded = null;
        if (!$binary) {
            $decoded = json_decode($body, true);
        }
        return ['status' => $status, 'body' => $body, 'json' => $decoded];
    }

    /**
     * Chiamata API con gestione errori centralizzata, equivalente a _call_api().
     */
    private function api(string $path, string $method = 'GET', ?array $fields = null, bool $binary = false): mixed
    {
        if (!$this->isLoggedIn()) {
            throw new AuthException('Sessione scaduta');
        }
        $response = $this->request($method, self::REST . $path, $fields, $binary);
        $status = $response['status'];
        if ($status === 401 || $status === 422) {
            $this->loggedIn = false;
            throw new AuthException('Sessione scaduta');
        }
        if ($binary) {
            if ($status === 200) {
                return $response['body'];
            }
            if ($status === 404) {
                return null;
            }
            throw new ApiException('Errore ClasseViva HTTP ' . $status);
        }
        if ($status === 404) {
            return [];
        }
        if ($status !== 200) {
            throw new ApiException('Errore ClasseViva HTTP ' . $status);
        }
        if (!is_array($response['json'])) {
            return [];
        }
        $json = $response['json'];
        if (isset($json['error']) && is_string($json['error']) && str_contains(strtolower($json['error']), 'senzadati')) {
            return [];
        }
        return $json;
    }

    private function student(string $suffix): string
    {
        return '/students/' . rawurlencode((string) $this->uid) . $suffix;
    }

    public function getProfile(): array
    {
        $result = $this->api('/misc/whoami');
        return is_array($result) ? $result : [];
    }

    public function getGrades(?string $anno = null): array
    {
        if ($anno === null) {
            $now = new DateTimeImmutable('now', new DateTimeZone('Europe/Rome'));
            $start = (int) $now->format('Y');
            if ((int) $now->format('n') < 9) {
                $start--;
            }
            $anno = substr((string) $start, -2);
        }
        $result = $this->api($this->student('/grades' . $anno));
        $grades = is_array($result) ? ($result['grades'] ?? []) : [];
        if (!is_array($grades)) {
            return [];
        }
        $formatted = [];
        foreach ($grades as $g) {
            $g = is_array($g) ? $g : [];
            $formatted[] = [
                'id' => $g['evtId'] ?? null,
                'subject' => $g['subjectDesc'] ?? null,
                'value' => $g['displayValue'] ?? null,
                'decimal_value' => is_numeric($g['decimalValue'] ?? null) ? (float) $g['decimalValue'] : null,
                'weight_factor' => is_numeric($g['weightFactor'] ?? null) ? (float) $g['weightFactor'] : null,
                'no_average' => filter_var($g['noAverage'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'canceled' => filter_var($g['canceled'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'date' => $g['evtDate'] ?? null,
                'description' => $g['notesForFamily'] ?? $g['componentDesc'] ?? $g['evtDesc'] ?? null,
                'type' => $g['componentDesc'] ?? $g['tipo'] ?? 'Verifica',
                'period' => $g['periodDesc'] ?? $g['periodo'] ?? 'Trimestre',
                'teacher' => $g['teacherName'] ?? $g['docente'] ?? '—',
                'color' => $g['color'] ?? null,
            ];
        }
        usort($formatted, static fn(array $a, array $b): int => strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? '')));
        return $formatted;
    }

    public function getHomework(): array
    {
        $result = $this->api($this->student('/homeworks/index'));
        $items = is_array($result) ? ($result['items'] ?? []) : [];
        if (!is_array($items)) {
            return [];
        }
        $formatted = [];
        foreach ($items as $h) {
            $h = is_array($h) ? $h : [];
            $formatted[] = [
                'id' => $h['evtId'] ?? null,
                'subject' => $h['subjectDesc'] ?? null,
                'title' => $h['homeworkDesc'] ?? 'Compito',
                'description' => $h['homeworkDesc'] ?? null,
                'teacher' => $h['teacherName'] ?? null,
                'date' => $h['assignmentDate'] ?? null,
                'due_date' => $h['expiryDate'] ?? $h['assignmentDate'] ?? null,
                'completed' => !empty($h['homeworkDone']),
            ];
        }
        return $formatted;
    }

    /** Eventi agenda grezzi, come restituiti al frontend. */
    public function getAgenda(): array
    {
        $year = (int) (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Y');
        $month = (int) (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('n');
        $start = ($month >= 9 ? $year : $year - 1) . '0901';
        $end = ($month >= 9 ? $year + 1 : $year) . '0630';
        $result = $this->api($this->student('/agendav2/all/' . $start . '/' . $end));
        $agenda = is_array($result) ? ($result['agenda'] ?? []) : [];
        return is_array($agenda) ? $agenda : [];
    }

    public function getAgendaRange(string $from, string $to): array
    {
        $events = array_map([self::class, 'formatAgendaEvent'], $this->getAgenda());
        return array_values(array_filter(
            $events,
            static fn(array $event): bool => !empty($event['date']) && $event['date'] >= $from && $event['date'] <= $to
        ));
    }

    public function getAbsences(): array
    {
        $result = $this->api($this->student('/absences/details'));
        $events = is_array($result) ? ($result['events'] ?? []) : [];
        if (!is_array($events)) {
            return [];
        }
        return array_map([self::class, 'formatAbsence'], $events);
    }

    public function getAbsencesRange(string $from, string $to): array
    {
        return array_values(array_filter(
            $this->getAbsences(),
            static fn(array $event): bool => !empty($event['date']) && $event['date'] >= $from && $event['date'] <= $to
        ));
    }

    public function getNoticeboard(): array
    {
        $result = $this->api($this->student('/noticeboard'));
        $items = is_array($result) ? ($result['items'] ?? []) : [];
        if (!is_array($items)) {
            return [];
        }
        $formatted = [];
        foreach ($items as $n) {
            $n = is_array($n) ? $n : [];
            $pub = (string) ($n['pubDT'] ?? $n['dinsert_allegato'] ?? '');
            // Testo della comunicazione: cntText (cntValidFrom è una data, non il corpo).
            $bodyText = trim((string) ($n['cntText'] ?? ''));
            $attachments = [];
            foreach (($n['attachments'] ?? []) as $attachment) {
                if (is_array($attachment) && !empty($attachment['fileName'])) {
                    $attachments[] = $attachment['fileName'];
                }
            }
            $formatted[] = [
                'id' => $n['pubId'] ?? $n['id'] ?? null,
                'title' => $n['cntTitle'] ?? $n['pubDesc'] ?? $n['title'] ?? null,
                'date' => strlen($pub) >= 10 ? substr($pub, 0, 10) : null,
                'read' => (bool) ($n['readStatus'] ?? false),
                'category' => $n['cntCategory'] ?? null,
                'number' => $n['cntNum'] ?? null,
                'evtCode' => $n['evtCode'] ?? null,
                'has_attachment' => !empty($n['cntHasAttach']),
                'message' => $bodyText !== '' ? $bodyText : ($n['pubText'] ?? null),
                'attachments' => $attachments,
            ];
        }
        return $formatted;
    }

    public function markNoticeRead(string $code, int $id): array
    {
        $result = $this->api($this->student('/noticeboard/readmulti/' . rawurlencode($code) . '/' . $id . '/101'), 'POST');
        return is_array($result) ? $result : [];
    }

    public function getNoticeAttachment(int $id, string $code = 'CF'): ?string
    {
        $result = $this->api(
            $this->student('/noticeboard/attach/' . rawurlencode($code) . '/' . $id . '/1'),
            'GET',
            null,
            true
        );
        return is_string($result) && $result !== '' ? $result : null;
    }

    /**
     * Materiali di didattica condivisi dai docenti: docenti → cartelle → contenuti.
     * L'API restituisce la chiave "didacticts" (refuso originale di ClasseViva).
     */
    public function getDidactics(): array
    {
        $result = $this->api($this->student('/didactics'));
        $items = is_array($result) ? ($result['didacticts'] ?? $result['didactics'] ?? []) : [];
        if (!is_array($items)) {
            return [];
        }
        $formatted = [];
        foreach ($items as $t) {
            $t = is_array($t) ? $t : [];
            $folders = [];
            foreach (($t['folders'] ?? []) as $f) {
                $f = is_array($f) ? $f : [];
                $contents = [];
                foreach (($f['contents'] ?? []) as $c) {
                    $c = is_array($c) ? $c : [];
                    $id = $c['contentId'] ?? $c['objectId'] ?? null;
                    if ($id === null) {
                        continue;
                    }
                    $contents[] = [
                        'id' => $id,
                        'object_id' => $c['objectId'] ?? null,
                        'name' => $c['contentName'] ?? null,
                        'type' => $c['objectType'] ?? 'file',
                        'share_dt' => $c['shareDT'] ?? null,
                        // I link puntano a un URL esterno: il nome del campo
                        // varia per version/API, quindi si provano i candidati.
                        'url' => $c['contentUrl'] ?? $c['objectUrl'] ?? $c['linkUrl'] ?? $c['url'] ?? null,
                    ];
                }
                $folders[] = [
                    'name' => $f['folderName'] ?? null,
                    'contents' => $contents,
                ];
            }
            $formatted[] = [
                'teacher_id' => $t['teacherId'] ?? null,
                'teacher_name' => $t['teacherName'] ?? $t['teacherLastName'] ?? null,
                'folders' => $folders,
            ];
        }

        // Materia scolastica per docente: la didattica non la espone per cartella/elemento,
        // si ricava da /subjects (docente -> descrizioni, ordine naturale A-Z; la prima
        // fa da chiave primaria, le altre restano in 'subjects'). Se il join fallisce,
        // subject resta null e la pagina usa il raggruppamento docente/cartella com'e.
        try {
            $byTeacher = [];
            foreach ($this->getSubjects() as $s) {
                if (!is_array($s)) {
                    continue;
                }
                $desc = trim((string) ($s['description'] ?? ''));
                if ($desc === '') {
                    continue;
                }
                foreach (($s['teachers'] ?? []) as $entry) {
                    if (is_array($entry) && isset($entry['teacherId'])) {
                        $byTeacher[(string) $entry['teacherId']][$desc] = true;
                    }
                }
            }
            foreach ($formatted as &$teacher) {
                $descs = array_keys($byTeacher[(string) ($teacher['teacher_id'] ?? '')] ?? []);
                usort($descs, static fn(string $a, string $b): int => strnatcasecmp($a, $b));
                $teacher['subjects'] = $descs;
                $teacher['subject'] = $descs[0] ?? null;
            }
            unset($teacher);
        } catch (Throwable $e) {
            foreach ($formatted as &$teacher) {
                $teacher['subjects'] = [];
                $teacher['subject'] = null;
            }
            unset($teacher);
        }

        return $formatted;
    }

    public function getDidacticItem(int $id): ?string
    {
        $result = $this->api(
            $this->student('/didactics/item/' . $id),
            'GET',
            null,
            true
        );
        return is_string($result) && $result !== '' ? $result : null;
    }

    public function getSubjects(): array
    {
        $result = $this->api($this->student('/subjects'));
        $subjects = is_array($result) ? ($result['subjects'] ?? []) : [];
        if (!is_array($subjects)) {
            return [];
        }
        return array_map(static function ($subject): array {
            $subject = is_array($subject) ? $subject : [];
            $subject['subjectId'] = $subject['subjectId'] ?? $subject['id'] ?? null;
            return $subject;
        }, $subjects);
    }

    public function getScrutini(): array
    {
        $documents = $this->api($this->student('/documents'), 'POST');
        if (is_array($documents['schoolReports'] ?? null)) {
            return self::formatSchoolReports($documents['schoolReports']);
        }

        // Compatibilità con la lista e gli allegati usati dalle installazioni precedenti.
        $result = $this->api($this->student('/scrutini'));
        $items = $result['scrutini'] ?? $result['items'] ?? [];
        if (!is_array($items)) {
            return [];
        }
        $formatted = [];
        foreach ($items as $item) {
            $id = filter_var($item['evtId'] ?? $item['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                continue;
            }
            $formatted[] = [
                'id' => $id,
                'title' => $item['title'] ?? $item['scrutinioDesc'] ?? 'Pagella',
                'period' => $item['periodDesc'] ?? $item['periodo'] ?? '',
                'date' => $item['evtDate'] ?? $item['date'] ?? null,
            ];
        }
        return $formatted;
    }

    private static function formatSchoolReports(array $reports): array
    {
        $formatted = [];
        foreach ($reports as $report) {
            $url = $report['viewLink'] ?? null;
            if (!is_string($url) || !str_starts_with($url, self::BASE . '/sol/app/default/') || filter_var($url, FILTER_VALIDATE_URL) === false) {
                continue;
            }
            $formatted[$url] = [
                'title' => $report['desc'] ?? 'Documento di scrutinio',
                'period' => $report['periodDesc'] ?? '',
                'date' => $report['evtDate'] ?? null,
                'url' => $url,
            ];
        }
        return array_values($formatted);
    }

    public function getScrutinioAttachment(int $id): ?string
    {
        $result = $this->api(
            $this->student('/scrutini/attach/' . $id . '/1'),
            'GET',
            null,
            true
        );
        return is_string($result) && $result !== '' ? $result : null;
    }

    public function getLessons(string $start, string $end): array
    {
        // L'endpoint di ClasseViva vuole le date in YYYYMMDD, non ISO (YYYY-MM-DD).
        $normalize = static fn(string $date): string => strlen($date) === 10 ? str_replace('-', '', $date) : $date;
        $result = $this->api($this->student('/lessons/' . $normalize($start) . '/' . $normalize($end)));
        $lessons = is_array($result) ? ($result['lessons'] ?? []) : [];
        if (!is_array($lessons)) {
            return [];
        }
        $rows = [];
        foreach ($lessons as $lesson) {
            $lesson = is_array($lesson) ? $lesson : [];
            $rows[] = [
                'date' => $lesson['evtDate'] ?? null,
                'title' => $lesson['subjectDesc'] ?? $lesson['lessonType'] ?? 'Lezione',
                'description' => $lesson['lessonArg'] ?? null,
                'author' => $lesson['authorName'] ?? null,
                'hour' => $lesson['evtHPos'] ?? null,
            ];
        }
        return $rows;
    }

    public function getNotes(): array
    {
        $result = $this->api($this->student('/notes/all'));
        $raw = is_array($result) ? $result : [];
        $labels = [
            'NTTE' => 'Annotazione',
            'NTCL' => 'Nota disciplinare',
            'NTWN' => 'Richiamo',
            'NTST' => 'Sanzione disciplinare',
        ];
        $rows = [];
        foreach ($labels as $code => $label) {
            foreach (($raw[$code] ?? []) as $note) {
                $note = is_array($note) ? $note : [];
                $rows[] = [
                    'id' => $note['evtId'] ?? null,
                    'date' => $note['evtDate'] ?? null,
                    'title' => $label,
                    'description' => $note['evtText'] ?? null,
                    'author' => $note['authorName'] ?? null,
                    'kind' => $code === 'NTTE' ? 'annotation' : 'disciplinary',
                ];
            }
        }
        return $rows;
    }

    public static function formatAgendaEvent(array $event): array
    {
        $dt = (string) ($event['evtDatetimeBegin'] ?? '');
        $date = strlen($dt) >= 10 ? substr($dt, 0, 10) : null;
        $notes = trim((string) ($event['notes'] ?? ''));
        $lines = $notes !== '' ? preg_split('/\r?\n/', $notes) : [];
        $title = $lines ? trim($lines[0]) : null;
        return [
            'id' => $event['evtId'] ?? null,
            'date' => $date,
            'title' => $title ?: ($event['subjectDesc'] ?? 'Evento'),
            'subject' => $event['subjectDesc'] ?? null,
            'description' => $notes !== '' ? $notes : null,
            'author' => $event['authorName'] ?? null,
            'code' => $event['evtCode'] ?? null,
            'all_day' => (bool) ($event['isFullDay'] ?? true),
            'time' => empty($event['isFullDay']) && strlen($dt) >= 16 ? substr($dt, 11, 5) : null,
        ];
    }

    public static function formatAbsence(array $absence): array
    {
        $code = strtoupper((string) ($absence['evtCode'] ?? ''));
        $title = cm_lowercase((string) ($absence['evtText'] ?? $absence['evtDesc'] ?? ''));
        if (str_starts_with($code, 'ABR')) {
            // "Ritardo breve": il codice è lo stesso del ritardo (ABR*), lo distingue il titolo.
            $kind = str_contains($title, 'breve') ? 'Rb' : 'R';
        } elseif (str_starts_with($code, 'ABU')) {
            $kind = 'U';
        } elseif (str_starts_with($code, 'ABA')) {
            $kind = 'A';
        } else {
            $kind = null;
        }
        $justified = $absence['isJustified'] ?? null;
        $webJustif = $absence['webJustifStatus'] ?? null;
        if ($justified === true) {
            $status = 'justified';
        } elseif ($webJustif === 1 || $webJustif === '1') {
            $status = 'pending';
        } elseif ($justified === false) {
            $status = 'unjustified';
        } else {
            $status = 'unknown';
        }
        return [
            'id' => $absence['evtId'] ?? null,
            'date' => $absence['evtDate'] ?? null,
            'type' => $kind,
            'code' => $code,
            'description' => $absence['justifReasonDesc'] ?? $absence['evtText'] ?? $absence['evtDesc'] ?? null,
            'hour' => $absence['evtHPos'] ?? null,
            'justified' => (bool) $justified,
            'status' => $status,
        ];
    }
}
