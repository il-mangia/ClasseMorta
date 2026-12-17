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

    if ($className === '' || $schoolCode === '') {
        return null;
    }

    // 1) Discovery URL base cspace con il codice Spaggiari
    $discovery = discoverCspaceResources($schoolCode);
    if ($discovery === null) {
        return null;
    }
    $cspaceBase = $discovery['base'];

    // 2) Codice classe da _ressource.js
    $codiceClasse = findCodiceClasse($discovery['resources'], $className);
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

/** HTTP GET con supporto cURL o file_get_contents */
function httpGet(string $url): ?string
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT      => 'Mozilla/5.0',
        ]);
        $r    = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($r !== false && $code >= 200 && $code < 400) ? (string)$r : null;
    }
    $ctx = stream_context_create(['http' => ['timeout' => 15, 'user_agent' => 'Mozilla/5.0']]);
    $r   = @file_get_contents($url, false, $ctx);
    return $r === false ? null : $r;
}

/** Verifica se l'URL restituisce una risposta HTTP valida */
function urlExists(string $url): bool
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_NOBODY         => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT      => 'Mozilla/5.0',
        ]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $code >= 200 && $code < 400;
    }
    $headers = @get_headers($url);
    return $headers && strpos($headers[0], '200') !== false;
}

/** Trova la directory dell'orario e restituisce anche il file già scaricato. */
function discoverCspaceResources(string $codiceSp): ?array
{
    $year = date('Y') . '-' . substr((string)((int)date('Y') + 1), -2);

    $candidates = [
        "https://cspace.spaggiari.eu/pub/{$codiceSp}/orario/",
        "https://cspace.spaggiari.eu/pub/{$codiceSp}/{$year}/ORARIO/",
        "https://cspace.spaggiari.eu/pub/{$codiceSp}/{$year}/orario/",
        "https://cspace.spaggiari.eu/pub/{$codiceSp}/ORARIO/",
    ];

    foreach ($candidates as $base) {
        $test = rtrim($base, '/') . '/_ressource.js';
        $resources = httpGet($test);
        if ($resources !== null) {
            return ['base' => $base, 'resources' => $resources];
        }
    }

    return null;
}

/** Estrae il codice classe dal contenuto già scaricato di _ressource.js. */
function findCodiceClasse(string $resources, string $classe): ?string
{
    $pattern = '/new\s+Ressource\s*\(\s*"grClasse"\s*,\s*"'
             . preg_quote($classe, '/')
             . '"\s*,\s*"([^"]+)"\s*\)/';

    if (preg_match($pattern, $resources, $m)) {
        return $m[1];
    }

    return null;
}
