# ClasseMorta — progetto e funzionalità

ClasseMorta è un client web PHP indipendente per consultare i dati disponibili sul registro ClasseViva. Non è affiliato né approvato da Spaggiari S.p.A. L’applicazione è principalmente in sola lettura; l’eccezione è la funzione che segna una circolare come letta.

## Funzioni

- **Dashboard**: riepilogo di voti, compiti, agenda e circolari, orologio e lista To-Do.
- **Voti**: voti, medie, periodi, filtri e materie da recuperare.
- **Lezioni**: argomenti svolti e co-docenze; viste filtrabili per note e assenze.
- **Agenda**: calendario mensile con eventi, compiti e presenze quando disponibili.
- **Bacheca e materiali**: circolari, allegati e materiali didattici.
- **Orario**: tabella settimanale della classe, da cache o immagine/PDF elaborati con OCR Vision; sorgente caricata dall’utente o URL pubblico. Vedi [TIMETABLE_OCR.md](TIMETABLE_OCR.md).
- **Preferenze**: tema, orologio e modalità di visualizzazione dei media.
- **To-Do**: attività personali con priorità, scadenza e completamento; richiede MySQL configurato.

## Architettura e requisiti

Il backend è PHP 8.2+ senza framework; le pagine sono template PHP con Alpine.js e CSS precompilato. Le chiamate ClasseViva usano cURL. SQLite conserva sessioni, preferenze, cache e orari quando il layer SQL non è configurato; MySQL abilita la To-Do e può conservare anche gli orari.

```text
index.php / router.php
  -> src/bootstrap.php
  -> src/Routes.php
       -> Session.php / Database.php
       -> ClasseVivaClient.php / TimetableOcr.php
       -> templates/*.php -> static/*
```

Dettagli: [architettura](ARCHITECTURE.md), [API](API.md), [database](DATABASE.md), [installazione](INSTALL.md) e [sicurezza](SECURITY.md).

## Sessioni e privacy

Il login usa le credenziali ClasseViva ma non le salva. Il cookie remoto di autenticazione viene conservato lato server, cifrato con Secretbox. Il cookie applicativo è opaco, `HttpOnly`, `SameSite=Lax` e `Secure` su HTTPS. Le chiamate API protette che rispondono `401` portano la pagina al login.

L’orario OCR può inviare immagini o documenti a un provider configurato dall’installatore. Prima di abilitarlo, identificare il destinatario dei dati, le condizioni applicabili ai minori e i tempi di conservazione: un endpoint compatibile OpenAI non identifica da solo il provider finale.

## Stato

La dashboard, le pagine per voti, agenda, bacheca, lezioni, materiali, sicurezza, impostazioni e orario sono implementate. La To-Do è utilizzabile quando MySQL è configurato. La copertura e l’esito dei test vanno verificati nella suite `tests/`; questa pagina non dichiara che ogni test sia eseguito automaticamente.
