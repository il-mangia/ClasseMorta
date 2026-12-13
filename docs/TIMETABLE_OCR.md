# Orario automatico

La pagina Orario legge scuola e classe dalla sessione autorizzata di ClasseViva. Cerca soltanto una pubblicazione PNG sul dominio HTTPS `cspace.spaggiari.eu` e usa TLS verificato, senza redirect. Nessun upload, PDF o URL indicato dallo studente. La fonte originale è mostrata quando la conversione non è disponibile. L'orario ufficiale resta la fonte autorevole.

La cache SQLite `class_timetables` è condivisa per codice scuola, classe e anno scolastico; non contiene chiavi utente. Un lease SQLite evita richieste OCR simultanee. La cache viene rinnovata al prossimo lunedì alle 06:00 (Europe/Rome) su richiesta e scade comunque dopo 7 giorni senza aggiornamento. Il risultato contiene soltanto classe, giorno, ore, materia e aula; mai campi di nomi, note o altri identificativi. Il modello deve restituire gli orari reali: nessun orario fisso di una singola scuola viene applicato agli altri istituti.

## Abilitazione in produzione

Predefinito: OCR esterno disabilitato; resta l'immagine originale. In `config.php` privato, dopo verifica effettiva del fornitore, del DPA, delle condizioni applicabili anche agli utenti minorenni, del trattamento/trasferimento dei dati e dell'idoneità delle pubblicazioni:

```php
'school_ocr_verified' => true,
'school_ocr_base_url' => 'https://api.mistral.ai/v1', // esempio di endpoint, non una conferma dei termini applicabili
'school_ocr_model' => 'ID_MODELLO_MINISTRAL_ESATTO', // sostituire con ID effettivo del modello vision autorizzato
'school_ocr_api_key' => 'CHIAVE_PRIVATA',
'school_ocr_allowed_schools' => ['CODICESCUOLA'], // solo fonti verificate e approvate
```

Non abilitare fonti scolastiche che contengono informazioni personali degli studenti o dati particolari. Se il documento contiene altri dati personali (es. docenti), verificare necessità, base e accordi del provider prima di inviarlo. Nessuna integrazione diretta Gemini, nessun modello auto, fallback o URL HTTP. Se si impiega un router compatibile, deve essere configurato e documentato per inoltrare esclusivamente al fornitore e ID modello approvati, senza recall né altri destinatari. Il modello dichiarato nell'eventuale risposta deve coincidere con l'ID configurato. Pubblicare i dettagli effettivi nell'informativa prima dell'abilitazione. Non inviare chiavi in repository, chat o log.

## API e test

`GET /api/timetable`, `GET /api/timetable/class` e `GET /api/timetable-image` richiedono sessione; classe e scuola derivano dal profilo autenticato. `POST /api/timetable/scan` risponde 410 e non può avviare scansioni; `DELETE /api/timetable` risponde 410 perché la cache è condivisa. Il codice storico di upload/Gemini è stato rimosso. La manutenzione rimuove le vecchie cache per utente alla loro scadenza.

Test offline: `php tests/test_timetable_ocr.php` e `php tests/test_privacy_regressions.php`. Nessun test invia documenti o chiavi reali a servizi AI.
