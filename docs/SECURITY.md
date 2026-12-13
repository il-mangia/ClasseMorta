# Sicurezza e privacy

- Il server PHP riceve temporaneamente username/password e le inoltra a Spaggiari tramite HTTPS con verifica TLS. Non scrive la password su DB. Sono vietati log di credenziali e debug in produzione.
- Il token locale è memorizzato come hash SHA-256; il cookie remoto è cifrato AES-256-GCM con chiave privata separata dall'archivio. `HttpOnly`, `SameSite=Lax` e `Secure` su HTTPS. Sessioni massime 8 ore, 7 giorni con Ricordami. Logout cancella la sessione locale. Controlli di origine proteggono le mutazioni; consenso assenze con token CSRF e opzione separata.
- Accesso alle API solo con sessione, file scaricabili solo se l'ID è nella lista accessibile all'utente; i link esterni ammettono solo HTTP(S). Rate limit per IP e utenza. No-store per dati riservati, HSTS su HTTPS, CSP con nonce, referrer-policy no-referrer. Anteprime degli allegati isolate; non pubblicare dati scolastici.
- Preferenze pseudonime con scadenza e reset, orari per scuola/classe, pulizia periodica. Vedi [DATABASE.md](DATABASE.md). Consenso per motivazioni facoltative validato anche in Agenda, versione e scadenza; revoca sempre disponibile. Nessun dato del registro personale viene inoltrato all'OCR.
- L'OCR esterno e il SQL esterno sono negati per impostazione predefinita e devono essere abilitati solo dopo le verifiche documentate. Vedi [TIMETABLE_OCR.md](TIMETABLE_OCR.md).
- Conservare configurazioni, archivi e chiavi fuori da aree accessibili; non includerli nei commit o nel deploy. Verificare protezioni del web server, log, backup, privilegi e MFA degli amministratori sulla reale installazione. Non usare la preview locale in produzione.
- Informative: [Privacy](../privacy.html) e [Cookie](../cookie.html), contatto classemorta.privacy@gmail.com. Non inserire dati scolastici o screenshot non anonimizzati in issue pubbliche.

## Prima del deploy

Controllare il config effettivo, l'HTTPS autenticato, i permessi dei file, debug e log, e programmare la manutenzione SQLite. Se si abilita un fornitore esterno, identificare destinatari, sede e trasferimenti, DPA, piano e retention, aggiornare l'informativa. Il team deve tenere la DPIA e il registro dei trattamenti in un archivio interno e aggiornare l'esito dopo test di produzione; il repository non sostituisce l'approvazione del titolare. Per un incidente: contenimento, registrazione, valutazione e notifiche quando necessarie ai sensi degli artt. 33–34 GDPR.
