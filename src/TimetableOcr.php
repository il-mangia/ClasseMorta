<?php
/**
 * Motore OCR Orario scolastico in PHP puro tramite AI Vision API (Gemini-compatible) e cache settimanale SQLite.
 *
 * Porta in PHP 8.2 (solo estensioni standard: curl, json, pdo_sqlite, openssl)
 * la pipeline di estrazione e normalizzazione di OrarioScuola:
 * - Estrazione strutturata JSON da immagini (PNG/JPG/WebP) o PDF (upload o URL pubblico)
 * - Rilevamento automatico di tutte le classi in documenti multi-pagina (list_classes)
 * - Normalizzazione giorni canonici, pulizia aule, rimozione ricreazioni e split ore doppie/triple
 * - Cache settimanale per utente in SQLite + deduplicazione SHA-256 tra utenti della stessa classe
 */
declare(strict_types=1);

class TimetableOcrException extends RuntimeException
{
    public readonly int $httpStatus;

    public function __construct(string $message, int $httpStatus = 500, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->httpStatus = $httpStatus;
    }
}

final class TimetableOcr
{
    public const MAX_FILE_BYTES = 10 * 1024 * 1024; // 10 MB

    public const ALLOWED_MIMES = [
        'image/png',
        'image/jpeg',
        'image/webp',
        'application/pdf',
    ];

    private const TRANSIENT_HTTP_STATUS = [408, 425, 429, 500, 502, 503, 504];

    private const DEFAULT_SCHOOL_HOURS = [
        ['ora' => 1, 'start' => '08:00', 'end' => '08:54', 'startMin' => 480, 'endMin' => 534],
        ['ora' => 2, 'start' => '08:58', 'end' => '09:48', 'startMin' => 538, 'endMin' => 588],
        ['ora' => 3, 'start' => '09:58', 'end' => '10:48', 'startMin' => 598, 'endMin' => 648],
        ['ora' => 4, 'start' => '10:52', 'end' => '11:42', 'startMin' => 652, 'endMin' => 702],
        ['ora' => 5, 'start' => '11:52', 'end' => '12:42', 'startMin' => 712, 'endMin' => 762],
        ['ora' => 6, 'start' => '12:46', 'end' => '13:36', 'startMin' => 766, 'endMin' => 816],
        ['ora' => 7, 'start' => '14:00', 'end' => '14:50', 'startMin' => 840, 'endMin' => 890],
        ['ora' => 8, 'start' => '14:50', 'end' => '15:40', 'startMin' => 890, 'endMin' => 940],
        ['ora' => 9, 'start' => '15:40', 'end' => '16:30', 'startMin' => 940, 'endMin' => 990],
    ];

    private const CANONICAL_ITALIAN_DAYS = [
        'domenica' => 'Domenica',
        'dom' => 'Domenica',
        'lunedi' => 'Lunedì',
        'lun' => 'Lunedì',
        'martedi' => 'Martedì',
        'mar' => 'Martedì',
        'mercoledi' => 'Mercoledì',
        'mer' => 'Mercoledì',
        'giovedi' => 'Giovedì',
        'gio' => 'Giovedì',
        'venerdi' => 'Venerdì',
        'ven' => 'Venerdì',
        'sabato' => 'Sabato',
        'sab' => 'Sabato',
    ];

    private const TIMETABLE_SCHEMA = [
        'type' => 'object',
        'properties' => [
            'classe' => ['type' => 'string', 'description' => 'Classe scolastica rilevata (es. 4 BINF, 3 ALS, ecc.)'],
            'istituto' => ['type' => 'string', 'description' => "Nome dell'istituto o scuola se presente nel foglio"],
            'stato_orario' => ['type' => 'string', 'description' => "Stato (es. 'Orario Provvisorio' o 'Orario Definitivo')"],
            'data_decorrenza' => ['type' => 'string', 'description' => "Data da cui ha validità l'orario se presente"],
            'data_aggiornamento' => ['type' => 'string', 'description' => "Data o ora di aggiornamento/stampa dell'orario"],
            'giorni' => [
                'type' => 'array',
                'description' => 'Giorni della settimana presenti (Lunedì, Martedì, Mercoledì, Giovedì, Venerdì, Sabato)',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'giorno' => ['type' => 'string'],
                        'lezioni' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'object',
                                'properties' => [
                                    'ora' => ['type' => 'integer', 'description' => "Numero ordinale dell'ora di lezione (1, 2, 3, ...)"],
                                    'inizio' => ['type' => 'string', 'description' => 'Orario inizio in formato HH:MM (es. 08:00 o 08:15)'],
                                    'fine' => ['type' => 'string', 'description' => 'Orario fine in formato HH:MM (es. 08:55 o 09:10)'],
                                    'materia' => ['type' => 'string', 'description' => 'Nome della materia scolastica'],
                                    'docenti' => [
                                        'type' => 'array',
                                        'items' => ['type' => 'string'],
                                        'description' => 'Cognome dei docenti',
                                    ],
                                    'aula' => ['type' => 'string', 'description' => 'Codice aula o laboratorio'],
                                    'is_lab' => ['type' => 'boolean', 'description' => 'True se è laboratorio o compresenza con due docenti'],
                                    'note' => ['type' => 'string', 'description' => 'Eventuali note'],
                                ],
                                'required' => ['ora', 'inizio', 'fine', 'materia'],
                            ],
                        ],
                    ],
                    'required' => ['giorno', 'lezioni'],
                ],
            ],
        ],
        'required' => ['classe', 'giorni'],
    ];

    private const DISCOVER_CLASSES_SCHEMA = [
        'type' => 'object',
        'properties' => [
            'school' => ['type' => 'string', 'description' => "Nome dell'istituto scolastico se rilevato nel documento"],
            'classes' => [
                'type' => 'array',
                'description' => "Elenco univoco di tutte le classi scolastiche presenti nell'orario (es. ['1 AINF', '2 BINF', '4 BINF', ...])",
                'items' => ['type' => 'string'],
            ],
        ],
        'required' => ['classes'],
    ];

    private const PROMPT_INSTRUCTIONS = <<<'PROMPT'
Sei un assistente specializzato nell'estrazione precisa di tabelle orario scolastiche da immagini e documenti PDF (es. Spaggiari, EDT, Argo, circolari scolastiche).
Analizza attentamente il documento fornito ed estrai la struttura oraria completa.

REGOLE CRUCIALI:
1. Rileva gli ORARI ESATTI di inizio e fine per ciascuna ora (1ª, 2ª, 3ª...) esattamente come scritti nell'intestazione o a lato della tabella (es. 08:00-08:54, 08:58-09:48, 09:58-10:48, 10:52-11:42, ecc.). NON inventare gli orari, leggi quelli reali!
2. Rileva tutti i giorni della settimana presenti in forma canonica italiana con l'iniziale maiuscola e accento ("Lunedì", "Martedì", "Mercoledì", "Giovedì", "Venerdì", "Sabato").
3. CELLE UNITE VERTICALMENTE / ORE DOPPIE (CRUCIALE):
   Se una materia occupa un riquadro verticale unico che copre DUE O PIÙ ORE CONSECUTIVE (es. laboratorio o palestra, come 09:58-11:42 che attraversa la 3ª e la 4ª ora, o 08:00-09:48 che copre la 1ª e la 2ª ora, oppure 14:00-15:40 nel pomeriggio che copre la 7ª e l'8ª ora):
   DEVI GENERARE UNA VOCE SEPARATA PER CIASCUNA ORA DI LEZIONE (con stessa materia, aula e docenti).
   Esempio per blocco 09:58 - 11:42:
   - una lezione per la 3ª ora ("ora": 3, "inizio": "09:58", "fine": "10:48")
   - una lezione per la 4ª ora ("ora": 4, "inizio": "10:52", "fine": "11:42")
   Esempio per laboratorio pomeridiano 14:00 - 15:40 (7ª e 8ª ora):
   - una lezione per la 7ª ora ("ora": 7, "inizio": "14:00", "fine": "14:50")
   - una lezione per l'8ª ora ("ora": 8, "inizio": "14:50", "fine": "15:40")
   NON saltare mai ore e non unire più ore in un solo slot. Ogni giorno deve avere tutte le ore in sequenza (1, 2, 3, 4...).
4. Per ogni ora di lezione:
   - "ora": numero intero 1, 2, 3, 4, 5, 6, 7...
   - "inizio": HH:MM
   - "fine": HH:MM
   - "materia": nome chiaro della materia (es. INFORMATICA, MATEMATICA, SISTEMI E RETI). Se la cella è vuota o ora libera, ometti la lezione o imposta materia a "LIBERO".
   - "docenti": lista con i cognomi dei docenti indicati nella cella. Se in laboratorio / compresenza, includi tutti i docenti presenti.
   - "aula": codice aula/laboratorio se presente (es. "B 010", "B 045 - P.T. EST", "C 170").
   - "is_lab": true se ci sono due docenti in compresenza o la dicitura LAB.
5. Se ci sono più classi nel documento e l'utente ha specificato una classe target, estrai quella. Altrimenti estrai la classe principale visibile.
6. NON estrarre le caselle di ricreazione, intervallo o pause (es. 'Ricreazione', '1ª ricreazione', '2ª ricreazione', 'Terza ricreazione', 'Pausa pranzo', ecc.) come ore di lezione, anche se nella casella compaiono nominativi di docenti per la sorveglianza. Le ricreazioni sono pause e non lezioni. Le materie successive svolte dopo la ricreazione (es. Telecomunicazioni alle 14:00) sono normali ore di lezione progressive (es. 7ª ora).
7. Rispondi RIGOROSAMENTE con il JSON conforme allo schema richiesto.
PROMPT;

    private const DISCOVER_CLASSES_PROMPT = <<<'PROMPT'
Sei un assistente specializzato nell'analisi di documenti di orari scolastici (PDF o immagini), inclusi documenti multi-pagina o fascicoli di istituto.
Il tuo compito è scansionare l'intero documento e individuare TUTTE le classi scolastiche degli studenti presenti (ad es. '1 AINF', '1 BINF', '2 AM', '3 ALS', '4 BINF', '5 A', ecc.).
Regole:
1. Includi solo classi scolastiche (sezioni/corsi degli studenti). Escludi orari intestati a singoli docenti o codici di aule/laboratori.
2. Normalizza i nomi delle classi in maiuscolo e rimuovi duplicati.
3. Ordina l'elenco in ordine naturale per anno e sezione (es. 1 A, 1 B, 2 A, ...).
4. Rispondi esclusivamente in formato JSON con le proprietà 'classes' e 'school'.
PROMPT;

    /* ---------------- Validazione file e protezione SSRF ---------------- */

    /** Verifica dimensione e magic bytes di immagini (PNG/JPEG/WebP) o PDF. */
    public static function detectMimeFromBytes(string $bytes, ?string $declaredMime = null): string
    {
        $len = strlen($bytes);
        if ($len === 0) {
            throw new TimetableOcrException('Il file fornito è vuoto.', 400);
        }
        if ($len > self::MAX_FILE_BYTES) {
            throw new TimetableOcrException('Il file supera il limite massimo di 10 MB.', 400);
        }

        if (str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            return 'image/png';
        }
        if (str_starts_with($bytes, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }
        if ($len >= 12 && substr($bytes, 0, 4) === 'RIFF' && substr($bytes, 8, 4) === 'WEBP') {
            return 'image/webp';
        }
        if (str_starts_with($bytes, '%PDF-')) {
            return 'application/pdf';
        }

        // Controllo aggiuntivo se i primi byte contengono spazi prima di %PDF- (alcuni generatori PDF)
        $trimmedHead = ltrim(substr($bytes, 0, 32));
        if (str_starts_with($trimmedHead, '%PDF-')) {
            return 'application/pdf';
        }

        $hint = $declaredMime !== null && $declaredMime !== '' ? " ({$declaredMime})" : '';
        throw new TimetableOcrException(
            'Formato file non supportato' . $hint . '. Sono ammessi solo PNG, JPEG, WebP o PDF.',
            400
        );
    }

    /**
     * Valida un URL remoto contro SSRF: solo http/https, mai IP privati/loopback/riservati,
     * e restituisce gli IP pubblici risolti + voci CURLOPT_RESOLVE per prevenire DNS rebinding (TOCTOU).
     *
     * @return array{host: string, port: int, ips: list<string>, resolve_entries: list<string>}
     */
    public static function validateRemoteUrl(string $url): array
    {
        $url = trim($url);
        if ($url === '' || strlen($url) > 2048) {
            throw new TimetableOcrException('URL sorgente non valido.', 400);
        }
        $parts = parse_url($url);
        if (!is_array($parts)) {
            throw new TimetableOcrException('URL sorgente malformato.', 400);
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new TimetableOcrException('Sono consentiti solo URL http:// o https://.', 400);
        }
        $host = trim((string) ($parts['host'] ?? ''), '[]');
        if ($host === '') {
            throw new TimetableOcrException('Host mancante nell\'URL sorgente.', 400);
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new TimetableOcrException('Credenziali nell\'URL non consentite.', 400);
        }

        $port = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);
        if ($port < 1 || $port > 65535) {
            throw new TimetableOcrException('Porta nell\'URL non valida.', 400);
        }

        $hostLower = strtolower($host);
        if ($hostLower === 'localhost' || str_ends_with($hostLower, '.localhost') || str_ends_with($hostLower, '.local')) {
            throw new TimetableOcrException('URL verso host locali non consentito.', 403);
        }

        // Se è già un indirizzo IP letterale (IPv4 o IPv6)
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (!self::isPublicIp($host)) {
                throw new TimetableOcrException('URL verso indirizzi IP privati o riservati non consentito.', 403);
            }
            return [
                'host' => $host,
                'port' => $port,
                'ips' => [$host],
                'resolve_entries' => [],
            ];
        }

        $ips = self::resolvePublicIps($host);
        if ($ips === []) {
            throw new TimetableOcrException('Impossibile risolvere l\'host dell\'URL specificato.', 400);
        }
        $formattedIps = [];
        foreach ($ips as $ip) {
            if (!self::isPublicIp($ip)) {
                throw new TimetableOcrException('L\'URL risolve verso un indirizzo IP privato o riservato.', 403);
            }
            $formattedIps[] = str_contains($ip, ':') ? "[{$ip}]" : $ip;
        }

        return [
            'host' => $host,
            'port' => $port,
            'ips' => $ips,
            'resolve_entries' => ["{$host}:{$port}:" . implode(',', $formattedIps)],
        ];
    }

    private static function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }

    /** @return list<string> */
    private static function resolvePublicIps(string $host): array
    {
        $ips = [];
        $v4 = @gethostbynamel($host);
        if (is_array($v4)) {
            $ips = array_merge($ips, $v4);
        }
        if (function_exists('dns_get_record')) {
            $aaaa = @dns_get_record($host, DNS_AAAA);
            if (is_array($aaaa)) {
                foreach ($aaaa as $rec) {
                    if (!empty($rec['ipv6']) && is_string($rec['ipv6'])) {
                        $ips[] = $rec['ipv6'];
                    }
                }
            }
        }
        return array_values(array_unique($ips));
    }

    /**
     * Scarica un file remoto con gestione manuale dei redirect (max 3 hop, validati contro SSRF),
     * pinning DNS via CURLOPT_RESOLVE per ogni hop, limite 10 MB e retry su errori transitori.
     *
     * @return array{bytes: string, mime_type: string, hash: string}
     */
    public static function downloadRemoteSource(string $url, float $deadlineTs): array
    {
        if (!extension_loaded('curl')) {
            throw new TimetableOcrException('Estensione curl non disponibile sul server.', 503);
        }

        $currentUrl = trim($url);
        $maxRedirects = 3;
        $verifySsl = (bool) cm_config('verify_ssl', true);

        for ($hop = 0; $hop <= $maxRedirects; $hop++) {
            $resolved = self::validateRemoteUrl($currentUrl);
            $resp = self::curlFetchWithRetry($currentUrl, $deadlineTs, $verifySsl, $resolved['resolve_entries']);

            $status = $resp['status'];
            if ($status >= 300 && $status < 400 && $resp['location'] !== '') {
                if ($hop === $maxRedirects) {
                    throw new TimetableOcrException('Troppi redirect durante il download dell\'orario.', 400);
                }
                $currentUrl = self::resolveRedirectUrl($currentUrl, $resp['location']);
                continue;
            }

            if ($status < 200 || $status >= 300) {
                error_log("[ClasseMorta][TimetableOcr] Download URL fallito con HTTP {$status}");
                throw new TimetableOcrException("Impossibile scaricare il file dall'URL specificato.", 400);
            }

            $bytes = $resp['body'];
            $mime = self::detectMimeFromBytes($bytes, $resp['content_type']);
            return [
                'bytes' => $bytes,
                'mime_type' => $mime,
                'hash' => hash('sha256', $bytes),
            ];
        }

        throw new TimetableOcrException('Download dell\'orario non completato.', 400);
    }

    /**
     * @param list<string> $resolveEntries
     * @return array{status: int, body: string, content_type: ?string, location: string}
     */
    private static function curlFetchWithRetry(
        string $url,
        float $deadlineTs,
        bool $verifySsl,
        array $resolveEntries = []
    ): array {
        $maxAttempts = 3;
        $lastErr = 'Richiesta HTTP fallita';

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $remaining = $deadlineTs - microtime(true);
            if ($remaining <= 0.5) {
                throw new TimetableOcrException('Timeout durante il download dell\'orario.', 504);
            }
            $timeout = max(2, min(10, (int) floor($remaining)));

            $locationHeader = '';
            $contentType = null;
            $tooLarge = false;

            $ch = curl_init($url);
            $options = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_SSL_VERIFYPEER => $verifySsl,
                CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_HTTPHEADER => [
                    'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) ClasseMorta/0.3',
                    'Accept: image/png,image/jpeg,image/webp,application/pdf,*/*;q=0.8',
                ],
                CURLOPT_HEADERFUNCTION => static function ($ch, string $header) use (&$locationHeader, &$contentType): int {
                    $trimmed = trim($header);
                    $colon = strpos($trimmed, ':');
                    if ($colon !== false) {
                        $name = strtolower(trim(substr($trimmed, 0, $colon)));
                        $val = trim(substr($trimmed, $colon + 1));
                        if ($name === 'location') {
                            $locationHeader = $val;
                        } elseif ($name === 'content-type') {
                            $contentType = $val;
                        }
                    }
                    return strlen($header);
                },
                CURLOPT_NOPROGRESS => false,
                CURLOPT_PROGRESSFUNCTION => static function ($ch, int $dlTotal, int $dlNow) use (&$tooLarge): int {
                    if ($dlTotal > self::MAX_FILE_BYTES || $dlNow > self::MAX_FILE_BYTES) {
                        $tooLarge = true;
                        return 1; // interrompe cURL
                    }
                    return 0;
                },
            ];
            if ($resolveEntries !== []) {
                $options[CURLOPT_RESOLVE] = $resolveEntries;
            }
            curl_setopt_array($ch, $options);

            $body = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $primaryIp = (string) curl_getinfo($ch, CURLINFO_PRIMARY_IP);
            $errno = curl_errno($ch);
            $error = curl_error($ch);
            curl_close($ch);

            if ($tooLarge) {
                throw new TimetableOcrException('Il file remoto supera il limite massimo di 10 MB.', 400);
            }

            if ($body !== false && $primaryIp !== '' && !self::isPublicIp($primaryIp)) {
                error_log("[ClasseMorta][TimetableOcr] Bloccata connessione verso IP non pubblico: {$primaryIp}");
                throw new TimetableOcrException('Connessione verso indirizzo IP non consentito bloccata.', 403);
            }

            if ($body !== false && ($status < 400 || !in_array($status, self::TRANSIENT_HTTP_STATUS, true) || $attempt === $maxAttempts)) {
                return [
                    'status' => $status,
                    'body' => $body,
                    'content_type' => $contentType,
                    'location' => $locationHeader,
                ];
            }

            $lastErr = $body === false
                ? "Errore cURL ({$errno}): {$error}"
                : "HTTP {$status}";

            if ($attempt < $maxAttempts) {
                $sleepMs = min(300 * $attempt, (int) max(0, ($deadlineTs - microtime(true) - 0.5) * 1000));
                if ($sleepMs > 0) {
                    usleep($sleepMs * 1000);
                }
            }
        }

        error_log('[ClasseMorta][TimetableOcr] Download URL non riuscito: ' . $lastErr);
        throw new TimetableOcrException("Download dell'orario non riuscito.", 502);
    }

    private static function resolveRedirectUrl(string $baseUrl, string $location): string
    {
        if (preg_match('#^https?://#i', $location) === 1) {
            return $location;
        }
        $base = parse_url($baseUrl);
        if (!is_array($base) || empty($base['scheme']) || empty($base['host'])) {
            throw new TimetableOcrException('Redirect URL non valido.', 400);
        }
        $port = isset($base['port']) ? ':' . $base['port'] : '';
        $origin = $base['scheme'] . '://' . $base['host'] . $port;
        if (str_starts_with($location, '//')) {
            return $base['scheme'] . ':' . $location;
        }
        if (str_starts_with($location, '/')) {
            return $origin . $location;
        }
        $dir = rtrim(str_replace('\\', '/', dirname((string) ($base['path'] ?? '/'))), '/');
        return $origin . ($dir !== '' ? $dir : '') . '/' . $location;
    }

    /* ---------------- Routing Provider Vision (AI / OpenAI-compatible) ---------------- */

    private static function resolveOpenAiBaseUrl(): string
    {
        $candidates = [
            cm_config('ai_api_base_url', ''),
            cm_config('ocr_api_base_url', ''),
            getenv('OCR_API_BASE_URL') ?: '',
        ];
        foreach ($candidates as $val) {
            $trimmed = trim((string) $val);
            if ($trimmed !== '') {
                return $trimmed;
            }
        }
        return '';
    }

    private static function resolveOpenAiApiKey(?string $override = null): string
    {
        $candidates = [
            $override ?? '',
            cm_config('ai_api_key', ''),
            cm_config('ocr_api_key', ''),
            getenv('OCR_API_KEY') ?: '',
        ];
        foreach ($candidates as $val) {
            $trimmed = trim((string) $val);
            if ($trimmed !== '') {
                return $trimmed;
            }
        }
        return '';
    }

    /**
     * Determina il provider OCR attivo: 'openai' (OpenAI-compatible) oppure 'ai'.
     */
    public static function resolveProvider(): string
    {
        $configured = cm_lowercase(trim((string) (cm_config('ocr_provider', '') ?: (getenv('OCR_PROVIDER') ?: 'auto'))));
        if (in_array($configured, ['openai', 'openai-compatible'], true)) {
            return 'openai';
        }
        if ($configured === 'ai') {
            return 'ai';
        }

        return self::resolveOpenAiBaseUrl() !== '' ? 'openai' : 'ai';
    }

    /** Normalizza l'endpoint OpenAI Chat Completions a partire dal base URL (anche senza schema). */
    public static function buildOpenAiEndpoint(string $baseUrl): string
    {
        $trimmed = rtrim(trim($baseUrl), '/');
        if ($trimmed === '') {
            throw new TimetableOcrException(
                'URL API OpenAI non configurato (impostare ocr_api_base_url in config.php).',
                503
            );
        }
        if (preg_match('#^[a-zA-Z][a-zA-Z0-9+.-]*://#', $trimmed) !== 1) {
            $hostPart = explode('/', ltrim($trimmed, '/'))[0];
            $hostOnly = strtolower(trim((string) preg_replace('/:\d+$/', '', $hostPart), '[]'));
            $isLocal = $hostOnly === 'localhost'
                || str_ends_with($hostOnly, '.localhost')
                || str_ends_with($hostOnly, '.local')
                || (filter_var($hostOnly, FILTER_VALIDATE_IP) !== false && !self::isPublicIp($hostOnly));
            $trimmed = ($isLocal ? 'http://' : 'https://') . $trimmed;
        }
        $parts = parse_url($trimmed);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (!is_array($parts) || !in_array($scheme, ['http', 'https'], true) || empty($parts['host'])) {
            throw new TimetableOcrException('URL provider OpenAI non valido.', 500);
        }
        if (preg_match('#/chat/completions$#i', $trimmed) === 1) {
            return $trimmed;
        }
        return $trimmed . '/chat/completions';
    }

    /**
     * Inoltra la richiesta OCR al provider configurato (OpenAI-style o Gemini-compatible AI).
     *
     * @return array{data: array, model: string}
     */
    public static function callVisionModel(
        string $base64Data,
        string $mimeType,
        string $prompt,
        array $schema,
        ?string $apiKeyOverride = null,
        ?float $deadlineTs = null
    ): array {
        if (self::resolveProvider() === 'openai') {
            return self::callOpenAiCompatible($base64Data, $mimeType, $prompt, $schema, $apiKeyOverride, $deadlineTs);
        }
        return self::callAi($base64Data, $mimeType, $prompt, $schema, $apiKeyOverride, $deadlineTs);
    }

    /**
     * Chiama un endpoint OpenAI-compatible (/v1/chat/completions), es. FreeLLMAPI
     * con host e chiave unificata Bearer + fallback automatico tra modelli vision.
     *
     * @return array{data: array, model: string}
     */
    public static function callOpenAiCompatible(
        string $base64Data,
        string $mimeType,
        string $prompt,
        array $schema,
        ?string $apiKeyOverride = null,
        ?float $deadlineTs = null
    ): array {
        if (!extension_loaded('curl')) {
            throw new TimetableOcrException('Estensione curl non disponibile sul server.', 503);
        }

        $baseUrl = self::resolveOpenAiBaseUrl();
        $endpoint = self::buildOpenAiEndpoint($baseUrl);

        $apiKey = self::resolveOpenAiApiKey($apiKeyOverride);

        $deadline = $deadlineTs ?? (microtime(true) + 55.0);
        $mainModel = (string) (cm_config('ocr_main_model', '') ?: (getenv('OCR_MAIN_MODEL') ?: 'auto'));
        $fallbacks = cm_config('ocr_fallback_models', []);
        if (!is_array($fallbacks)) {
            $fallbacks = [];
        }
        $modelsToTry = array_values(array_unique(array_filter(array_map(
            static fn($m): string => trim((string) $m),
            array_merge([$mainModel], $fallbacks)
        ))));
        if ($modelsToTry === []) {
            $modelsToTry = ['auto'];
        }

        $schemaJson = json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $fullPrompt = $prompt . "\n\nRISPONDI ESCLUSIVAMENTE CON UN OGGETTO JSON VALIDO CONFORME A QUESTO SCHEMA:\n" . $schemaJson;

        $verifySsl = (bool) cm_config('verify_ssl', true);
        $isPdf = $mimeType === 'application/pdf';
        $lastError = 'Nessun modello vision disponibile';
        $totalModels = count($modelsToTry);

        foreach ($modelsToTry as $modelIdx => $model) {
            if (($deadline - microtime(true)) <= 1.5) {
                break;
            }
            if (preg_match('/^[a-zA-Z0-9._:\/-]+$/', $model) !== 1) {
                continue;
            }

            $hasMoreModels = $modelIdx < ($totalModels - 1);
            $useResponseFormat = true;
            $pdfPartMode = $isPdf ? 'file' : 'image_url';
            $attemptedNoRf = false;
            $attemptedPdfImgFallback = false;

            for ($attempt = 1; $attempt <= 3; $attempt++) {
                $remaining = $deadline - microtime(true);
                if ($remaining <= 1.0) {
                    break;
                }
                $timeout = max(3, min(25, (int) floor($remaining)));

                $mediaPart = $pdfPartMode === 'file'
                    ? [
                        'type' => 'file',
                        'file' => [
                            'filename' => 'orario.pdf',
                            'file_data' => 'data:application/pdf;base64,' . $base64Data,
                        ],
                    ]
                    : [
                        'type' => 'image_url',
                        'image_url' => [
                            'url' => 'data:' . $mimeType . ';base64,' . $base64Data,
                        ],
                    ];

                $payload = [
                    'model' => $model,
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => [
                                ['type' => 'text', 'text' => $fullPrompt],
                                $mediaPart,
                            ],
                        ],
                    ],
                ];
                if ($useResponseFormat) {
                    $payload['response_format'] = ['type' => 'json_object'];
                }

                $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                $headers = ['Content-Type: application/json'];
                if ($apiKey !== '') {
                    $headers[] = 'Authorization: Bearer ' . $apiKey;
                }

                $routedVia = '';
                $ch = curl_init($endpoint);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $jsonPayload,
                    CURLOPT_CONNECTTIMEOUT => min(8, $timeout),
                    CURLOPT_TIMEOUT => $timeout,
                    CURLOPT_SSL_VERIFYPEER => $verifySsl,
                    CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
                    CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                    CURLOPT_HTTPHEADER => $headers,
                    CURLOPT_HEADERFUNCTION => static function ($ch, string $header) use (&$routedVia): int {
                        $trimmed = trim($header);
                        $colon = strpos($trimmed, ':');
                        if ($colon !== false) {
                            $name = strtolower(trim(substr($trimmed, 0, $colon)));
                            if ($name === 'x-routed-via') {
                                $routedVia = trim(substr($trimmed, $colon + 1));
                            }
                        }
                        return strlen($header);
                    },
                ]);

                $body = curl_exec($ch);
                $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                $errno = curl_errno($ch);
                $error = curl_error($ch);
                curl_close($ch);

                if ($body === false) {
                    $lastError = "Modello {$model}: cURL {$errno} ({$error})";
                    error_log('[ClasseMorta][TimetableOcr][OpenAI] ' . $lastError);
                    if ($errno === CURLE_OPERATION_TIMEDOUT || $hasMoreModels || $attempt >= 2) {
                        break;
                    }
                    usleep(400_000);
                    continue;
                }

                if ($status === 200) {
                    $decoded = json_decode($body, true);
                    $content = $decoded['choices'][0]['message']['content'] ?? null;
                    $candidateText = self::extractOpenAiMessageText($content);
                    if ($candidateText !== '') {
                        $parsed = self::decodeModelJson($candidateText);
                        if (is_array($parsed)) {
                            $usedModel = $routedVia !== ''
                                ? $routedVia
                                : (trim((string) ($decoded['model'] ?? '')) ?: $model);
                            return ['data' => $parsed, 'model' => $usedModel];
                        }
                        $lastError = "Modello {$model}: JSON restituito non valido";
                    } else {
                        $lastError = "Modello {$model}: risposta vuota";
                    }
                    break;
                }

                $errPreview = substr(preg_replace('/\s+/', ' ', $body) ?? '', 0, 240);
                $lastError = "Modello {$model}: HTTP {$status} ({$errPreview})";
                error_log('[ClasseMorta][TimetableOcr][OpenAI] ' . $lastError);

                // Se il modello/proxy rifiuta response_format=json_object, ritenta senza
                if (in_array($status, [400, 422], true) && $useResponseFormat && !$attemptedNoRf
                    && preg_match('/response_format|json_object/i', $body) === 1
                ) {
                    $useResponseFormat = false;
                    $attemptedNoRf = true;
                    continue;
                }

                // Se il PDF inviato come type=file viene rifiutato (400/422), ritenta come data URL in image_url
                if (in_array($status, [400, 422], true) && $isPdf && $pdfPartMode === 'file' && !$attemptedPdfImgFallback) {
                    $pdfPartMode = 'image_url';
                    $attemptedPdfImgFallback = true;
                    continue;
                }

                if (in_array($status, [429, 503], true) && $hasMoreModels) {
                    break;
                }

                if (in_array($status, self::TRANSIENT_HTTP_STATUS, true) && $attempt < 2) {
                    $sleepMs = min(400 * $attempt, (int) max(0, ($deadline - microtime(true) - 1.0) * 1000));
                    if ($sleepMs > 0) {
                        usleep($sleepMs * 1000);
                    }
                    continue;
                }
                break;
            }
        }

        if ($isPdf && str_contains($lastError, 'HTTP 400')) {
            throw new TimetableOcrException(
                'Il modello/provider configurato non supporta i PDF diretti: carica uno screenshot PNG/JPG dell\'orario oppure usa un modello con supporto PDF. Dettagli: ' . $lastError,
                400
            );
        }

        throw new TimetableOcrException('Errore durante la chiamata al provider Vision (OpenAI/FreeLLMAPI): ' . $lastError, 502);
    }

    private static function extractOpenAiMessageText(mixed $content): string
    {
        if (is_string($content)) {
            return trim($content);
        }
        if (!is_array($content)) {
            return '';
        }
        $parts = [];
        foreach ($content as $item) {
            if (is_string($item)) {
                $parts[] = $item;
            } elseif (is_array($item) && isset($item['text']) && is_string($item['text'])) {
                $parts[] = $item['text'];
            }
        }
        return trim(implode("\n", $parts));
    }

    /* ---------------- AI Vision API (Gemini-compatible) ---------------- */

    /**
     * Chiama l'API Vision compatible Gemini con Structured Output e fallback automatico sui modelli.
     *
     * @return array{data: array, model: string}
     */
    public static function callAi(
        string $base64Data,
        string $mimeType,
        string $prompt,
        array $schema,
        ?string $apiKeyOverride = null,
        ?float $deadlineTs = null
    ): array {
        if (!extension_loaded('curl')) {
            throw new TimetableOcrException('Estensione curl non disponibile sul server.', 503);
        }

        $apiKey = trim((string) ($apiKeyOverride ?: cm_config('ai_api_key', '') ?: (getenv('AI_API_KEY') ?: getenv('GEMINI_API_KEY') ?: '')));
        if ($apiKey === '') {
            throw new TimetableOcrException(
                'Chiave API AI non configurata sul server (impostare ai_api_key in config.php).',
                503
            );
        }

        $deadline = $deadlineTs ?? (microtime(true) + 55.0);
        $mainModel = (string) cm_config('ai_main_model', 'gemini-3.8-flash');
        $fallbacks = cm_config('ai_fallback_models', ['gemini-3.5-flash-lite', 'gemini-4-hydrogen', 'gemini-3.6-flash']);
        if (!is_array($fallbacks)) {
            $fallbacks = ['gemini-3.5-flash-lite', 'gemini-4-hydrogen', 'gemini-3.6-flash'];
        }
        $modelsToTry = array_values(array_unique(array_filter(array_map(
            static fn($m): string => trim((string) $m),
            array_merge([$mainModel], $fallbacks)
        ))));

        $payload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $prompt],
                        [
                            'inlineData' => [
                                'mimeType' => $mimeType,
                                'data' => $base64Data,
                            ],
                        ],
                    ],
                ],
            ],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'responseSchema' => $schema,
            ],
        ];
        $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $verifySsl = (bool) cm_config('verify_ssl', true);

        $lastError = 'Nessun modello disponibile';
        $totalModels = count($modelsToTry);

        foreach ($modelsToTry as $modelIdx => $model) {
            if (($deadline - microtime(true)) <= 1.5) {
                break;
            }
            if (preg_match('/^[a-zA-Z0-9._-]+$/', $model) !== 1) {
                continue;
            }

            $hasMoreModels = $modelIdx < ($totalModels - 1);
            $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';

            for ($attempt = 1; $attempt <= 2; $attempt++) {
                $remaining = $deadline - microtime(true);
                if ($remaining <= 1.0) {
                    break;
                }
                $timeout = max(3, min(22, (int) floor($remaining)));

                $ch = curl_init($endpoint);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $jsonPayload,
                    CURLOPT_CONNECTTIMEOUT => min(8, $timeout),
                    CURLOPT_TIMEOUT => $timeout,
                    CURLOPT_SSL_VERIFYPEER => $verifySsl,
                    CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
                    CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                    CURLOPT_HTTPHEADER => [
                        'Content-Type: application/json',
                        'x-goog-api-key: ' . $apiKey,
                    ],
                ]);

                $body = curl_exec($ch);
                $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                $errno = curl_errno($ch);
                $error = curl_error($ch);
                curl_close($ch);

                if ($body === false) {
                    $lastError = "Modello {$model}: cURL {$errno} ({$error})";
                    error_log('[ClasseMorta][TimetableOcr] ' . $lastError);
                    // Su timeout (28) o se ci sono altri modelli di fallback, passa subito al successivo
                    if ($errno === CURLE_OPERATION_TIMEDOUT || $hasMoreModels || $attempt >= 2) {
                        break;
                    }
                    usleep(400_000);
                    continue;
                }

                if ($status === 200) {
                    $decoded = json_decode($body, true);
                    $candidateText = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;
                    if (is_string($candidateText) && trim($candidateText) !== '') {
                        $parsed = self::decodeModelJson($candidateText);
                        if (is_array($parsed)) {
                            return ['data' => $parsed, 'model' => $model];
                        }
                        $lastError = "Modello {$model}: JSON restituito non valido";
                    } else {
                        $lastError = "Modello {$model}: risposta vuota";
                    }
                    break;
                }

                $errPreview = substr(preg_replace('/\s+/', ' ', $body) ?? '', 0, 220);
                $lastError = "Modello {$model}: HTTP {$status} ({$errPreview})";
                error_log('[ClasseMorta][TimetableOcr] ' . $lastError);

                // Su 503/429 con fallback disponibili passa subito al modello successivo invece di aspettare
                if (in_array($status, [429, 503], true) && $hasMoreModels) {
                    break;
                }

                if (in_array($status, self::TRANSIENT_HTTP_STATUS, true) && $attempt < 2) {
                    $sleepMs = min(400 * $attempt, (int) max(0, ($deadline - microtime(true) - 1.0) * 1000));
                    if ($sleepMs > 0) {
                        usleep($sleepMs * 1000);
                    }
                    continue;
                }
                break;
            }
        }

        throw new TimetableOcrException('Errore durante la chiamata a Gemini Vision API: ' . $lastError, 502);
    }

    public static function decodeModelJson(string $text): ?array
    {
        $clean = trim($text);
        if (str_starts_with($clean, '```')) {
            $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean) ?? $clean;
            $clean = preg_replace('/\s*```$/', '', $clean) ?? $clean;
            $clean = trim($clean);
        }
        $decoded = json_decode($clean, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        $firstBrace = strpos($clean, '{');
        $lastBrace = strrpos($clean, '}');
        if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
            $slice = substr($clean, $firstBrace, $lastBrace - $firstBrace + 1);
            $decodedSlice = json_decode($slice, true);
            if (is_array($decodedSlice)) {
                return $decodedSlice;
            }
        }
        return null;
    }

    /* ---------------- Normalizzazione (port da OrarioScuola) ---------------- */

    /**
     * Normalizza il nome del giorno della settimana italiano nella forma canonica
     * con iniziale maiuscola e accento (es. "lunedi" / "LUN" -> "Lunedì").
     */
    public static function canonicalizeDayName(string $dayName): string
    {
        $trimmed = trim($dayName);
        if ($trimmed === '') {
            return '';
        }
        $lower = cm_lowercase($trimmed);
        $ascii = strtr($lower, [
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
        ]);
        $key = preg_replace('/[\.\s]+/', '', $ascii) ?? $ascii;
        return self::CANONICAL_ITALIAN_DAYS[$key] ?? $trimmed;
    }

    /**
     * Normalizza il codice aula/laboratorio (compatibile con scuole generiche e schema Volta/Olmo).
     */
    public static function cleanRoom(string $room): string
    {
        $cleaned = trim($room);
        if ($cleaned === '') {
            return '';
        }
        $lower = cm_lowercase($cleaned);

        foreach (['casa', 'partenza', 'scuola', 'uscita', 'rientro', 'terminata'] as $special) {
            if ($lower === $special) {
                return ucfirst($special);
            }
        }

        if (str_contains($lower, 'palestra')) {
            return 'Palestra';
        }

        if (preg_match('/\bolmo\b\s*(\d+)/i', $cleaned, $m) === 1) {
            return 'Olmo ' . $m[1];
        }

        if (preg_match('/([A-Za-z])\s*(\d{2,3})/', $cleaned, $m) === 1) {
            return strtoupper($m[1]) . ' ' . $m[2];
        }

        $fallback = preg_replace('/\(?[0-9]°?\s*p\.?\s*(est|ovest)\)?/i', '', $cleaned) ?? $cleaned;
        $fallback = preg_replace('/\(?p\.?\s*t\.?\s*(est|ovest)\)?/i', '', $fallback) ?? $fallback;
        $fallback = preg_replace('/\blab\b\.?\s*[^,;)]*/i', '', $fallback) ?? $fallback;
        $fallback = trim(str_replace(['(', ')', '-', '*'], '', $fallback));

        return $fallback !== '' ? $fallback : $cleaned;
    }

    public static function timeToMinutes(string $tStr): int
    {
        $tStr = trim($tStr);
        if ($tStr === '') {
            return 0;
        }
        $clean = str_replace(['h', 'H', '.'], ':', $tStr);
        $parts = explode(':', $clean);
        $h = isset($parts[0]) && is_numeric($parts[0]) ? (int) $parts[0] : 0;
        $m = isset($parts[1]) && is_numeric($parts[1]) ? (int) $parts[1] : 0;
        return ($h * 60) + $m;
    }

    /**
     * Normalizza l'orario estratto: canonizza giorni, rimuove ricreazioni,
     * splitta le celle multi-ora (blocchi da 2+ ore) usando le fasce reali della scuola.
     */
    public static function normalizeTimetableMultiHourSlots(array $timetable): array
    {
        if (!isset($timetable['giorni']) || !is_array($timetable['giorni'])) {
            $timetable['giorni'] = [];
        }

        // 0. Normalizza nomi dei giorni, rimuovi ricreazioni/pause e ordina lezioni per inizio
        foreach ($timetable['giorni'] as $dayIdx => $day) {
            if (!is_array($day)) {
                continue;
            }
            if (isset($day['giorno'])) {
                $day['giorno'] = self::canonicalizeDayName((string) $day['giorno']);
            }
            $lessons = isset($day['lezioni']) && is_array($day['lezioni']) ? $day['lezioni'] : [];
            $lessons = array_values(array_filter(
                $lessons,
                static function ($l): bool {
                    if (!is_array($l)) {
                        return false;
                    }
                    $materia = (string) ($l['materia'] ?? '');
                    return preg_match('/ricreazion|intervallo|pausa\s*pranzo/i', $materia) !== 1;
                }
            ));

            usort($lessons, static function (array $a, array $b): int {
                return self::timeToMinutes((string) ($a['inizio'] ?? '')) <=> self::timeToMinutes((string) ($b['inizio'] ?? ''));
            });

            foreach ($lessons as $idx => &$l) {
                $sMin = self::timeToMinutes((string) ($l['inizio'] ?? ''));
                $matchedStd = null;
                foreach (self::DEFAULT_SCHOOL_HOURS as $std) {
                    if ($sMin > 0 && abs($std['startMin'] - $sMin) <= 10) {
                        $matchedStd = $std;
                        break;
                    }
                }
                if ($matchedStd !== null) {
                    $l['ora'] = $matchedStd['ora'];
                } elseif (empty($l['ora']) || (int) $l['ora'] > $idx + 1) {
                    $l['ora'] = $idx + 1;
                } else {
                    $l['ora'] = (int) $l['ora'];
                }
            }
            unset($l);

            $day['lezioni'] = $lessons;
            $timetable['giorni'][$dayIdx] = $day;
        }

        // 1. Ricostruisci la mappa delle ore reali della scuola (durata 30-65 min)
        $knownHours = [];
        foreach ($timetable['giorni'] as $day) {
            if (!is_array($day) || !isset($day['lezioni']) || !is_array($day['lezioni'])) {
                continue;
            }
            foreach ($day['lezioni'] as $l) {
                $ora = (int) ($l['ora'] ?? 0);
                $start = (string) ($l['inizio'] ?? '');
                $end = (string) ($l['fine'] ?? '');
                if ($ora > 0 && $start !== '' && $end !== '') {
                    $sMin = self::timeToMinutes($start);
                    $eMin = self::timeToMinutes($end);
                    $dur = $eMin - $sMin;
                    if ($dur >= 30 && $dur <= 65 && !isset($knownHours[$ora])) {
                        $knownHours[$ora] = [
                            'ora' => $ora,
                            'start' => $start,
                            'end' => $end,
                            'startMin' => $sMin,
                            'endMin' => $eMin,
                        ];
                    }
                }
            }
        }

        foreach (self::DEFAULT_SCHOOL_HOURS as $std) {
            if (!isset($knownHours[$std['ora']])) {
                $knownHours[$std['ora']] = $std;
            }
        }

        $sortedSlots = array_values($knownHours);
        usort($sortedSlots, static fn(array $a, array $b): int => $a['ora'] <=> $b['ora']);

        // 2. Splitta celle multi-ora (dur > 65 min) e normalizza i campi di ogni lezione
        foreach ($timetable['giorni'] as $dayIdx => $day) {
            if (!is_array($day)) {
                continue;
            }
            $originalLessons = isset($day['lezioni']) && is_array($day['lezioni']) ? $day['lezioni'] : [];
            $newLessons = [];
            $occupiedHours = [];

            foreach ($originalLessons as $l) {
                $sMin = self::timeToMinutes((string) ($l['inizio'] ?? ''));
                $eMin = self::timeToMinutes((string) ($l['fine'] ?? ''));
                $dur = $eMin - $sMin;

                if ($dur > 65) {
                    $matched = [];
                    foreach ($sortedSlots as $slot) {
                        $overlapStart = max($sMin, $slot['startMin']);
                        $overlapEnd = min($eMin, $slot['endMin']);
                        if (($overlapEnd - $overlapStart) >= 25) {
                            $matched[] = $slot;
                        }
                    }

                    if (count($matched) > 1) {
                        foreach ($matched as $slot) {
                            if (!isset($occupiedHours[$slot['ora']])) {
                                $split = $l;
                                $split['ora'] = $slot['ora'];
                                $split['inizio'] = $slot['start'];
                                $split['fine'] = $slot['end'];
                                $newLessons[] = $split;
                                $occupiedHours[$slot['ora']] = true;
                            }
                        }
                        continue;
                    }
                }

                $ora = (int) ($l['ora'] ?? 0);
                if ($ora > 0) {
                    if (!isset($occupiedHours[$ora])) {
                        $newLessons[] = $l;
                        $occupiedHours[$ora] = true;
                    }
                } else {
                    $newLessons[] = $l;
                }
            }

            usort($newLessons, static fn(array $a, array $b): int => ((int) ($a['ora'] ?? 0)) <=> ((int) ($b['ora'] ?? 0)));

            foreach ($newLessons as &$lesson) {
                if (isset($lesson['aula']) && is_string($lesson['aula']) && $lesson['aula'] !== '') {
                    $lesson['aula'] = self::cleanRoom($lesson['aula']);
                }
                $docenti = $lesson['docenti'] ?? [];
                if (is_string($docenti)) {
                    $docenti = [$docenti];
                }
                $lesson['docenti'] = is_array($docenti)
                    ? array_values(array_filter(array_map(static fn($d): string => trim((string) $d), $docenti), static fn(string $d): bool => $d !== ''))
                    : [];
                $lesson['is_lab'] = (bool) ($lesson['is_lab'] ?? (count($lesson['docenti']) >= 2));
                $lesson['materia'] = trim((string) ($lesson['materia'] ?? ''));
            }
            unset($lesson);

            $day['lezioni'] = $newLessons;
            $timetable['giorni'][$dayIdx] = $day;
        }

        if (empty($timetable['data_aggiornamento'])) {
            $tz = new DateTimeZone('Europe/Rome');
            $timetable['data_aggiornamento'] = (new DateTimeImmutable('now', $tz))->format('d/m/Y');
        }

        return $timetable;
    }

    /* ---------------- Persistenza SQLite e Cache Settimanale ---------------- */

    /**
     * Calcola la prossima scadenza di cache settimanale in UTC (ISO Y-m-d\TH:i:s):
     * con TTL di 7 giorni punta al prossimo lunedì alle 06:00 Europe/Rome
     * (es. se oggi è lunedì prima delle 06:00 -> oggi 06:00; altrimenti lunedì prossimo 06:00).
     */
    public static function nextWeeklyScanAfter(?DateTimeImmutable $from = null): string
    {
        $ttlDays = (int) cm_config('timetable_cache_ttl_days', 7);
        $rome = new DateTimeZone('Europe/Rome');
        $utc = new DateTimeZone('UTC');
        $nowRome = ($from ?? new DateTimeImmutable('now', $rome))->setTimezone($rome);

        if ($ttlDays !== 7) {
            $days = max(1, $ttlDays);
            return $nowRome->modify("+{$days} days")->setTimezone($utc)->format('Y-m-d\TH:i:s');
        }

        $todaySixAm = $nowRome->setTime(6, 0, 0);
        if ((int) $nowRome->format('N') === 1 && $nowRome < $todaySixAm) {
            $nextMonday = $todaySixAm;
        } else {
            $nextMonday = $nowRome->modify('next monday')->setTime(6, 0, 0);
        }

        return $nextMonday->setTimezone($utc)->format('Y-m-d\TH:i:s');
    }

    /**
     * Legge l'orario dell'utente. Chiave: ident ClasseViva (string) su SQL,
     * users.id (int) su SQLite. Dispacciato da db_sql_enabled().
     */
    public static function getUserTimetable(string|int $userKey): ?array
    {
        if (db_sql_enabled()) {
            try {
                $row = sql_get_timetable((string) $userKey);
                return $row ? self::formatStoredRow($row) : null;
            } catch (PDOException | DatabaseUnavailable) {
                // DB SQL inaccessibile (es. hosting): fallback allo SQLite locale.
            }
        }
        $userId = self::local_user_id($userKey);
        $stmt = db()->prepare('SELECT * FROM timetables WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ? self::formatStoredRow($row) : null;
    }

    /**
     * Cerca un orario già estratto in questa settimana (next_scan_after > now)
     * con lo stesso hash SHA-256 e classe compatibile, evitando chiamate Gemini duplicate.
     */
    public static function findCachedByHash(string $sourceHash, ?string $targetClass = null): ?array
    {
        if (db_sql_enabled()) {
            try {
                $row = sql_find_timetable_by_hash($sourceHash, $targetClass);
                return $row ? self::formatStoredRow($row) : null;
            } catch (PDOException | DatabaseUnavailable) {
                // DB SQL inaccessibile: verifica la cache locale.
            }
        }
        $now = cm_datetime();
        $stmt = db()->prepare(
            'SELECT * FROM timetables WHERE source_hash = ? AND next_scan_after > ? ORDER BY last_scanned_at DESC'
        );
        $stmt->execute([$sourceHash, $now]);
        $rows = $stmt->fetchAll();
        if (!$rows) {
            return null;
        }

        $wanted = self::normalizeClassKey($targetClass);
        foreach ($rows as $row) {
            $storedClass = self::normalizeClassKey($row['class_name'] ?? null);
            if ($wanted === '' || $storedClass === $wanted) {
                return self::formatStoredRow($row);
            }
        }
        return null;
    }

    public static function saveUserTimetable(string|int $userKey, array $timetable, array $meta = []): array
    {
        if (db_sql_enabled()) {
            $meta['next_scan_after'] = $meta['next_scan_after'] ?? self::nextWeeklyScanAfter();
            try {
                sql_upsert_timetable((string) $userKey, $timetable, $meta);
                return self::getUserTimetable($userKey) ?? [
                    'timetable' => $timetable,
                    'meta' => array_merge([
                        'school_code' => null,
                        'class_name' => null,
                        'source_type' => 'upload',
                        'source_url' => null,
                        'source_hash' => null,
                        'model_used' => null,
                        'last_scanned_at' => cm_datetime(),
                        'next_scan_after' => cm_datetime(),
                    ], $meta),
                ];
            } catch (PDOException | DatabaseUnavailable) {
                // DB SQL inaccessibile: salva su SQLite locale e restituisce lo stesso orario
                // (il GET funziona grazie al fallback di getUserTimetable).
            }
        }
        $userId = self::local_user_id($userKey);
        $now = cm_datetime();
        $nextScan = (string) ($meta['next_scan_after'] ?? self::nextWeeklyScanAfter());
        $className = trim((string) ($meta['class_name'] ?? ($timetable['classe'] ?? '')));
        $schoolCode = trim((string) ($meta['school_code'] ?? ''));
        $sourceType = in_array(($meta['source_type'] ?? 'upload'), ['upload', 'url', 'cache'], true)
            ? (string) $meta['source_type']
            : 'upload';
        $sourceUrl = isset($meta['source_url']) && is_string($meta['source_url']) && trim($meta['source_url']) !== ''
            ? trim($meta['source_url'])
            : null;
        $sourceHash = isset($meta['source_hash']) && is_string($meta['source_hash']) && $meta['source_hash'] !== ''
            ? $meta['source_hash']
            : null;
        $modelUsed = isset($meta['model_used']) && is_string($meta['model_used']) && $meta['model_used'] !== ''
            ? $meta['model_used']
            : null;

        $json = json_encode($timetable, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $stmt = db()->prepare(
            'INSERT INTO timetables (user_id, school_code, class_name, source_type, source_url, source_hash, timetable_json, model_used, last_scanned_at, next_scan_after, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON CONFLICT(user_id) DO UPDATE SET
                school_code = excluded.school_code,
                class_name = excluded.class_name,
                source_type = excluded.source_type,
                source_url = excluded.source_url,
                source_hash = excluded.source_hash,
                timetable_json = excluded.timetable_json,
                model_used = excluded.model_used,
                last_scanned_at = excluded.last_scanned_at,
                next_scan_after = excluded.next_scan_after,
                updated_at = excluded.updated_at'
        );
        $stmt->execute([
            $userId,
            $schoolCode !== '' ? $schoolCode : null,
            $className !== '' ? $className : null,
            $sourceType,
            $sourceUrl,
            $sourceHash,
            $json,
            $modelUsed,
            $now,
            $nextScan,
            $now,
        ]);

        return self::getUserTimetable($userId) ?? [
            'timetable' => $timetable,
            'meta' => [
                'school_code' => $schoolCode !== '' ? $schoolCode : null,
                'class_name' => $className !== '' ? $className : null,
                'source_type' => $sourceType,
                'source_url' => $sourceUrl,
                'source_hash' => $sourceHash,
                'model_used' => $modelUsed,
                'last_scanned_at' => $now,
                'next_scan_after' => $nextScan,
            ],
        ];
    }

    public static function deleteUserTimetable(string|int $userKey): bool
    {
        if (db_sql_enabled()) {
            try {
                return sql_delete_timetable((string) $userKey);
            } catch (PDOException | DatabaseUnavailable) {
                // DB SQL inaccessibile: rimuovi dalla copia locale.
            }
        }
        $stmt = db()->prepare('DELETE FROM timetables WHERE user_id = ?');
        $stmt->execute([self::local_user_id($userKey)]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Restituisce l'orario dell'utente; se ha un source_url ed è scaduta la cache settimanale
     * (o $forceRefresh === true), controlla l'URL ed esegue Gemini solo se il file è cambiato.
     */
    public static function getOrRefreshUserTimetable(string|int $userKey, bool $forceRefresh = false): ?array
    {
        $stored = self::getUserTimetable($userKey);
        if ($stored === null) {
            return null;
        }

        $meta = $stored['meta'];
        $sourceUrl = $meta['source_url'] ?? null;
        $now = cm_datetime();
        $isExpired = ($meta['next_scan_after'] ?? '') <= $now;

        if ($sourceUrl === null || $sourceUrl === '' || (!$forceRefresh && !$isExpired)) {
            $stored['cached'] = true;
            return $stored;
        }

        try {
            $downloaded = self::downloadRemoteSource($sourceUrl, microtime(true) + 15.0);
            $newHash = $downloaded['hash'];

            // Se l'immagine/PDF remoto non è cambiato e non è stato richiesto un refresh forzato,
            // rinnoviamo la finestra settimanale senza sprecare chiamate Gemini.
            if (!$forceRefresh && $newHash === ($meta['source_hash'] ?? '')) {
                $nextScan = self::nextWeeklyScanAfter();
                try {
                    if (db_sql_enabled()) {
                        sql_refresh_timetable_scan((string) $userKey, $nextScan);
                    } else {
                        $stmt = db()->prepare(
                            'UPDATE timetables SET last_scanned_at = ?, next_scan_after = ?, updated_at = ? WHERE user_id = ?'
                        );
                        $stmt->execute([$now, $nextScan, $now, self::local_user_id($userKey)]);
                    }
                } catch (PDOException | DatabaseUnavailable) {
                    // Rinnovare la finestra di cache è migliorativo: non bloccare il GET.
                }
                $updated = self::getUserTimetable($userKey) ?? $stored;
                $updated['cached'] = true;
                return $updated;
            }

            $res = self::scanFromInput($userKey, [
                'bytes' => $downloaded['bytes'],
                'mime_type' => $downloaded['mime_type'],
                'source_type' => 'url',
                'source_url' => $sourceUrl,
                'target_class' => $meta['class_name'] ?? null,
                'school_code' => $meta['school_code'] ?? null,
                'force' => $forceRefresh,
            ]);

            return [
                'timetable' => $res['timetable'],
                'meta' => $res['meta'],
                'cached' => $res['cached'],
            ];
        } catch (Throwable $e) {
            if ($forceRefresh) {
                if ($e instanceof TimetableOcrException) {
                    throw $e;
                }
                throw new TimetableOcrException('Aggiornamento orario non riuscito: ' . $e->getMessage(), 502, $e);
            }
            error_log('[ClasseMorta][TimetableOcr] Refresh settimanale fallito: ' . $e->getMessage());
            $stored['cached'] = true;
            $stored['refresh_warning'] = $e->getMessage();
            return $stored;
        }
    }

    /**
     * Orchestratore principale di scansione: supporta upload binario, base64 o source_url,
     * sia in modalità 'extract' (salva su SQLite) sia 'list_classes'.
     *
     * @param array{
     *   bytes?: string,
     *   image_base64?: string,
     *   mime_type?: string,
     *   source_url?: string,
     *   source_type?: string,
     *   target_class?: ?string,
     *   school_code?: ?string,
     *   mode?: string,
     *   force?: bool,
     *   api_key?: ?string
     * } $input
     */
    public static function scanFromInput(string|int $userKey, array $input): array
    {
        $deadline = microtime(true) + 55.0;
        $mode = ($input['mode'] ?? 'extract') === 'list_classes' ? 'list_classes' : 'extract';
        $targetClass = isset($input['target_class']) ? trim((string) $input['target_class']) : '';
        $schoolCode = isset($input['school_code']) ? trim((string) $input['school_code']) : '';
        $force = !empty($input['force']);
        $apiKeyOverride = isset($input['api_key']) && is_string($input['api_key']) ? $input['api_key'] : null;

        $sourceType = 'upload';
        $sourceUrl = null;

        if (isset($input['bytes']) && is_string($input['bytes']) && $input['bytes'] !== '') {
            $bytes = $input['bytes'];
            $mime = self::detectMimeFromBytes($bytes, $input['mime_type'] ?? null);
            $sourceType = isset($input['source_type']) && $input['source_type'] === 'url' ? 'url' : 'upload';
            $sourceUrl = $input['source_url'] ?? null;
        } elseif (isset($input['image_base64']) && is_string($input['image_base64']) && trim($input['image_base64']) !== '') {
            $rawB64 = preg_replace('/^data:[^;]+;base64,/i', '', trim($input['image_base64'])) ?? '';
            $bytes = base64_decode($rawB64, true);
            if ($bytes === false) {
                throw new TimetableOcrException('Contenuto Base64 non valido.', 400);
            }
            $mime = self::detectMimeFromBytes($bytes, $input['mime_type'] ?? null);
        } elseif (isset($input['source_url']) && is_string($input['source_url']) && trim($input['source_url']) !== '') {
            $sourceUrl = trim($input['source_url']);
            $sourceType = 'url';
            $downloaded = self::downloadRemoteSource($sourceUrl, $deadline);
            $bytes = $downloaded['bytes'];
            $mime = $downloaded['mime_type'];
        } else {
            throw new TimetableOcrException('Fornire un file immagine/PDF, image_base64 oppure source_url.', 400);
        }

        $hash = hash('sha256', $bytes);
        $base64 = base64_encode($bytes);

        if ($mode === 'list_classes') {
            $result = self::callVisionModel(
                $base64,
                $mime,
                self::DISCOVER_CLASSES_PROMPT,
                self::DISCOVER_CLASSES_SCHEMA,
                $apiKeyOverride,
                $deadline
            );
            $rawClasses = $result['data']['classes'] ?? [];
            $classes = [];
            if (is_array($rawClasses)) {
                foreach ($rawClasses as $c) {
                    $c = trim((string) $c);
                    if ($c !== '') {
                        $classes[] = $c;
                    }
                }
            }
            $classes = array_values(array_unique($classes));
            return [
                'success' => true,
                'mode' => 'list_classes',
                'cached' => false,
                'school' => trim((string) ($result['data']['school'] ?? '')),
                'classes' => $classes,
                'model_used' => $result['model'],
            ];
        }

        // Cache hit settimanale su hash SHA-256 + classe (se non forzato)
        if (!$force) {
            $cached = self::findCachedByHash($hash, $targetClass !== '' ? $targetClass : null);
            if ($cached !== null) {
                $saved = self::saveUserTimetable($userKey, $cached['timetable'], [
                    'school_code' => $schoolCode !== '' ? $schoolCode : ($cached['meta']['school_code'] ?? ''),
                    'class_name' => $targetClass !== '' ? $targetClass : ($cached['meta']['class_name'] ?? ''),
                    'source_type' => $sourceType,
                    'source_url' => $sourceUrl ?? ($cached['meta']['source_url'] ?? null),
                    'source_hash' => $hash,
                    'model_used' => $cached['meta']['model_used'] ?? 'cache',
                    'next_scan_after' => $cached['meta']['next_scan_after'] ?? self::nextWeeklyScanAfter(),
                ]);
                return [
                    'success' => true,
                    'mode' => 'extract',
                    'cached' => true,
                    'timetable' => $saved['timetable'],
                    'meta' => $saved['meta'],
                ];
            }
        }

        $prompt = self::PROMPT_INSTRUCTIONS;
        if ($targetClass !== '') {
            $prompt .= "\n\nIMPORTANTE - CLASSE SPECIFICA DA ESTRARRE: \"{$targetClass}\".\n"
                . "Cerca attentamente nel documento la pagina, tabella o sezione intitolata o dedicata specificamente alla classe \"{$targetClass}\".\n"
                . "Estrai l'orario completo di tutti i giorni della settimana SOLO per la classe \"{$targetClass}\". Ignora le altre classi presenti.";
        }

        $aiResult = self::callVisionModel(
            $base64,
            $mime,
            $prompt,
            self::TIMETABLE_SCHEMA,
            $apiKeyOverride,
            $deadline
        );

        $normalized = self::normalizeTimetableMultiHourSlots($aiResult['data']);
        $saved = self::saveUserTimetable($userKey, $normalized, [
            'school_code' => $schoolCode,
            'class_name' => $targetClass !== '' ? $targetClass : ($normalized['classe'] ?? ''),
            'source_type' => $sourceType,
            'source_url' => $sourceUrl,
            'source_hash' => $hash,
            'model_used' => $aiResult['model'],
        ]);

        return [
            'success' => true,
            'mode' => 'extract',
            'cached' => false,
            'timetable' => $saved['timetable'],
            'meta' => $saved['meta'],
        ];
    }

    /**
     * Chiave del fallback SQLite quando il SQL è configurato ma inaccessibile:
     * l'utente locale è identificato dal username di sessione, non dall'ident CV.
     */
    private static function local_user_id(string|int $userKey): int
    {
        $name = current_username() ?: (string) $userKey;
        return (int) get_or_create_user($name)['id'];
    }

    private static function formatStoredRow(array $row): array
    {
        $decoded = json_decode((string) ($row['timetable_json'] ?? ''), true);
        $timetable = is_array($decoded) ? $decoded : ['classe' => $row['class_name'] ?? '', 'giorni' => []];
        return [
            'timetable' => $timetable,
            'meta' => [
                'school_code' => $row['school_code'] ?? null,
                'class_name' => $row['class_name'] ?? ($timetable['classe'] ?? null),
                'source_type' => $row['source_type'] ?? 'upload',
                'source_url' => $row['source_url'] ?? null,
                'source_hash' => $row['source_hash'] ?? null,
                'model_used' => $row['model_used'] ?? null,
                'last_scanned_at' => $row['last_scanned_at'] ?? null,
                'next_scan_after' => $row['next_scan_after'] ?? null,
            ],
        ];
    }

    private static function normalizeClassKey(?string $className): string
    {
        if ($className === null) {
            return '';
        }
        return strtoupper((string) preg_replace('/\s+/', '', trim($className)));
    }
}
