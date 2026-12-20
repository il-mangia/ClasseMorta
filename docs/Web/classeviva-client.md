# Client PHP ClasseViva

`src/ClasseVivaClient.php` gestisce il login e le richieste HTTPS usate dal backend. Le credenziali sono mantenute solo durante il login; in seguito l’app conserva sul server UID, identificativo e cookie remoto cifrato nel database locale.

## Creazione e login

```php
$client = new ClasseVivaClient($username, $password);
$client->login();
$sessionData = $client->sessionData();
```

Per riaprire un client da una sessione già verificata:

```php
$client = new ClasseVivaClient($username, null, [
    'uid' => $session['cv_uid'],
    'ident' => $session['cv_ident'],
    'cookie' => $session['cv_cookie'],
]);
```

`sessionData()` restituisce `uid`, `ident` e `cookie`; non contiene la password. Non registrare o stampare i cookie.

## Metodi usati dall’app

`getProfile()`, `getGrades(?string $anno)`, `getHomework()`, `getAgenda()`, `getAgendaRange($from, $to)`, `getAbsences()`, `getAbsencesRange($from, $to)`, `getNoticeboard()`, `markNoticeRead($code, $id)`, `getNoticeAttachment($id, $code)`, `getDidactics()`, `getDidacticItem($id)`, `getSubjects()`, `getScrutini()`, `getScrutinioAttachment($id)`, `getLessons($start, $end)` e `getNotes()` restituiscono i dati normalizzati o il contenuto binario per i download.

I metodi di alto livello lanciano:

- `AuthException` per accesso rifiutato o sessione remota scaduta;
- `AccessDeniedException` quando ClasseViva segnala un blocco dell’indirizzo IP;
- `ApiException` per errori HTTP, cURL o risposte inattese.

Il client usa timeout cURL, verifica TLS in base a `verify_ssl` (true per default) e segue solo redirect HTTPS. Il codice API è specifico del servizio e può richiedere aggiornamenti se ClasseViva cambia formato.

## Dati correlati all’orario

L’orario scolastico e il riconoscimento OCR sono gestiti da `TimetableOcr`, non dal client ClasseViva. `SchoolTimetableImage.php` cerca una fonte pubblica usando il codice scuola e la classe del profilo. La scansione, la validazione della URL e la cache sono descritte in [TIMETABLE_OCR.md](TIMETABLE_OCR.md).
