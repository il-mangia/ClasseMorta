<?php
/**
 * Discovery URL immagine orario scolastico da cspace.spaggiari.eu
 * Usa il codice meccanografico e il nome classe per trovare l'URL PNG.
 */
declare(strict_types=1);

/**
 * Estrae l'URL dell'immagine PNG dell'orario per la classe.
 *
 * @param string $schoolCode Codice meccanografico (es. PGIT0005)
 * @param string $className Nome classe (es. "4 DINF")
 * @return string|null URL PNG dell'orario o null se non trovato
 */
function getSchoolTimetableImage(string $schoolCode, string $className): ?string
{
    $className = trim($className);
    $schoolCode = trim($schoolCode);

    if (!preg_match('/^[A-Za-z0-9_-]{1,32}$/D', $schoolCode) || $className === '' || strlen($className) > 64) {
        return null;
    }

    // 1) Discovery URL base cspace con il codice Spaggiari
    $cspaceBase = discoverCspaceBase($schoolCode);
    if ($cspaceBase === null) {
        return null;
    }

    // 2) Codice classe da _ressource.js
    $codiceClasse = findCodiceClasse($cspaceBase, $className);
    if ($codiceClasse === null) {
        return null;
    }

    // 3) Costruzione codage: "ed" + codiceClasse + suffisso
    $nomeNorm = strtolower(str_replace(' ', '_', $className));
    $codage = 'ed' . $codiceClasse . 'p00001s3fffffffffffffff_' . $nomeNorm . '_ac';

    // 4) URL PNG
    $pngUrl = rtrim($cspaceBase, '/') . '/classi/' . rawurlencode($codage) . '.png';

    return urlExists($pngUrl) ? $pngUrl : null;
}

/** Solo URL HTTPS della pubblicazione scolastica su CSpace, non input arbitrari. */
function school_public_url(string $url): bool
{
    $p = parse_url($url);
    return is_array($p) && ($p['scheme'] ?? '') === 'https'
        && ($p['host'] ?? '') === 'cspace.spaggiari.eu'
        && !isset($p['user'], $p['pass']) && !isset($p['user']) && !isset($p['pass'])
        && !isset($p['port']) && !isset($p['query']) && !isset($p['fragment'])
        && preg_match('#^/pub/[A-Za-z0-9_-]{1,32}/[A-Za-z0-9_/%.-]+$#D', $p['path'] ?? '') === 1
        && !str_contains(rawurldecode($p['path']), '..')
        && !str_contains(rawurldecode($p['path']), '\\');
}

function school_public_request(string $url, bool $head = false, int $maxBytes = 10485760): ?string
{
    if (!school_public_url($url) || !function_exists('curl_init')) return null;
    $body = '';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_NOBODY => $head, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 10,
        CURLOPT_USERAGENT => 'ClasseMorta timetable',
        CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$body, $maxBytes): int {
            if (strlen($body) + strlen($chunk) > $maxBytes) return 0;
            $body .= $chunk;
            return strlen($chunk);
        },
    ]);
    $ok = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $ok !== false && $status === 200 ? $body : null;
}

function httpGet(string $url): ?string
{
    return school_public_request($url, false, 2097152);
}

function urlExists(string $url): bool
{
    return school_public_request($url, true) !== null;
}

/** Discovery URL base cspace con il codice Spaggiari */
function discoverCspaceBase(string $codiceSp): ?string
{
    $start = (int) date('Y') - ((int) date('n') < 9 ? 1 : 0);
    $year = $start . '-' . substr((string) ($start + 1), -2);

    if (!preg_match('/^[A-Za-z0-9_-]{1,32}$/D', $codiceSp)) return null;
    $candidates = [
        "https://cspace.spaggiari.eu/pub/{$codiceSp}/orario/",
        "https://cspace.spaggiari.eu/pub/{$codiceSp}/{$year}/ORARIO/",
        "https://cspace.spaggiari.eu/pub/{$codiceSp}/{$year}/orario/",
        "https://cspace.spaggiari.eu/pub/{$codiceSp}/ORARIO/",
    ];

    foreach ($candidates as $base) {
        $test = rtrim($base, '/') . '/_ressource.js';
        if (httpGet($test) !== null) {
            return $base;
        }
    }

    return null;
}

/** Estrae il codice classe da _ressource.js */
function findCodiceClasse(string $cspaceBase, string $classe): ?string
{
    $js = httpGet(rtrim($cspaceBase, '/') . '/_ressource.js');
    if ($js === null) {
        return null;
    }

    $pattern = '/new\s+Ressource\s*\(\s*"grClasse"\s*,\s*"'
             . preg_quote($classe, '/')
             . '"\s*,\s*"([^"]+)"\s*\)/';

    if (preg_match($pattern, $js, $m)) {
        return $m[1];
    }

    return null;
}