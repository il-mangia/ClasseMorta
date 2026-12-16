# ClasseVivaClient

Il client per interagire con l'API ufficiale di ClasseViva (web.spaggiari.eu).

## Utilizzo Base

```php
// Creazione del client
$client = new ClasseVivaClient('username', 'password');

// Login
$client->login();

// Recupera dati
$profile = $client->getProfile();
$grades = $client->getGrades();
$homework = $client->getHomework();
$agenda = $client->getAgenda();
$noticeboard = $client->getNoticeboard();

// Login persistente (con cookie esistente)
$client = new ClasseVivaClient('username', null, [
    'uid' => 123456,
    'ident' => 'S11160298X',
    'cookie' => 'session_cookie_here'
]);
```

## Metodi Principali

### `login(): void`

Effettua l'autenticazione con username e password.

```php
$client = new ClasseVivaClient('student123', 'password123');
$client->login();
```

Lanci eccezioni:
- `AccessDeniedException` - Credenziali errate o IP segnalato
- `ApiException` - Server ClasseViva non disponibile

### `sessionData(): array`

Recupera i dati di sessione.

```php
$data = $client->sessionData();
// [
//     'uid' => 123456,
//     'ident' => 'S11160298X',
//     'cookie' => 'session_cookie',
//     'schoolpass' => 'codice_svolta'
// ]
```

### `getProfile(): array`

Recupera il profilo completo dello studente.

```php
$profile = $client->getProfile();
/*
[
    'id' => 'S11160298X',
    'uid' => 123456789,
    'nome' => 'Mario',
    'cognome' => 'Rossi',
    'classe_desc' => '4A Informatica',
    'data_nascita' => '2008-05-15',
    'sede_codice' => '040',
    'anno_scol' => '2024'
]
*/
```

### `getGrades(?string $anno = null): array`

Recupera i voti.

```php
// Voti dell'anno corrente
$grades = $client->getGrades();

// Voti di un anno specifico
$grades = $client->getGrades('23'); // 2023-2024
```

### `getHomework(): array`

Recupera i compiti.

```php
$homework = $client->getHomework();
/*
[
    [
        'id' => 12345,
        'title' => 'Esercitazione 5',
        'subject' => 'Matematica',
        'due_date' => '2024-01-20',
        'description' => 'Pag. 45, esercizi 1-10'
    ]
]
*/
```

### `getAgenda(): array`

Recupera l'agenda.

```php
$agenda = $client->getAgenda();
```

### `getNoticeboard(): array`

Recupera le circolari della bacheca.

```php
$notices = $client->getNoticeboard();
/*
[
    [
        'id' => 12345,
        'title' => 'Comunicazione studenti',
        'date' => '2024-01-15',
        'evtCode' => 'CF',
        'read' => false,
        'attachments' => [...]
    ]
]
*/
```

### `markNoticeRead(string $evtCode, int $noticeId): bool`

Segna una circolare come letta.

```php
$result = $client->markNoticeRead('CF', 12345);
```

### `getNoticeAttachment(int $noticeId, string $evtCode): string|null`

Download di un allegato circolare.

```php
$content = $client->getNoticeAttachment(12345, 'CF');
if ($content !== null) {
    file_put_contents('circolare.pdf', $content);
}
```

## Estensioni

### Orario Scuola (`TimetableOcr`)

```php
// Ottieni URL immagine orario
$url = getSchoolTimetableImage($schoolCode, $class);

// Scanning OCR
$result = TimetableOcr::scanFromInput($userKey, [
    'source_url' => $url,
    'target_class' => '4 DINF',
    'school_code' => '040'
]);
```

## Errori Comuni

| Errore | Causa | Soluzione |
|--------|-------|-----------|
| `AccessDeniedException` | Password errata | Verifica credenziali |
| `ApiException` | Server ClasseViva down | Riprova più tardi |
| Cookie scaduto | Sessione scaduta | Fai nuovo login |