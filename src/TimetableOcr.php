<?php
/** Utility di validazione e normalizzazione dell’orario. Il trasporto OCR è in SchoolTimetable. */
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

    /** Estrae il JSON restituito dal modello. */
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

    /**
     * Corregge i nomi materia OCR evidentemente incollati/sbagliati.
     * "AAIRC"/"AIRC" nascono dalla lettura OCR della cella di religione
     * (4 BINF, martedì 1ª ora): la materia è IRC, da mostrare per esteso.
     * Gli altri nomi restano invariati (solo trim).
     */
    public static function normalizeSubjectName(string $subject): string
    {
        $subject = trim(preg_replace('/\s+/', ' ', $subject) ?? $subject);
        $key = strtoupper($subject);
        if (in_array($key, ['AAIRC', 'AIRC'], true)) {
            return 'IRC / RELIGIONE';
        }
        // OCR a volte spezza "MATEMATICA" in due token ("MATE MATICA", issue #37 secondaria).
        return $key === 'MATE MATICA' ? 'MATEMATICA' : $subject;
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
                $lesson['materia'] = self::normalizeSubjectName((string) ($lesson['materia'] ?? ''));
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

}
