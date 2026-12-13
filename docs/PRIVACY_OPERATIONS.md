# Controlli di rilascio privacy

Il progetto resta indipendente dal registro ufficiale. La valutazione d'impatto e il registro dei trattamenti vanno conservati privatamente dal titolare, con evidenze datate e decisioni. Non committare log, dati scolastici, credenziali o documenti privati.

## Configurazione e verifica

- [ ] Identificare effettivamente il titolare dietro Team ClasseMorta e l'eventuale rappresentanza; tenere aggiornata l'informativa con recapito, ruolo e responsabilità.
- [ ] Configurare privatamente `classeviva_api_key` autorizzata (necessario per il login), verificare le condizioni di accesso a ClasseViva, il bilanciamento del legittimo interesse per utenti minori, l'idoneità della scelta esplicita per dati particolari; non usare l'art. 9 senza base valida. Mantenere l'opzione motivazioni disabilitata se non verificata.
- [ ] Verificare DPA Netsons, effettivi tempi di log, backup e localizzazione; nessuna conservazione di dati sensibili/giudiziari non ammessa dal piano. Verificare autorizzazioni degli amministratori, MFA e accessi.
- [ ] Verificare config, TLS, Secure cookie, file non accessibili via web e permessi della chiave. Eseguire manutenzione SQLite periodica (se possibile con job). Verificare migrazione e scadenze con dati fittizi, senza pubblicare segreti.
- [ ] Lasciare OCR/SQL esterni disattivati finché il provider, l'endpoint, il modello, i trasferimenti, contratto e conservazione non sono verificati. Per OCR vedere [configurazione](TIMETABLE_OCR.md); nessun dato privato dello studente nel documento. Per SQL vedere [database](DATABASE.md). Verificare eventuali residui legacy sul server SQL; aggiornare informativa prima di abilitare.
- [ ] Documentare il servizio di posta (ruolo/accordi/trasferimenti) e applicare cancellazione dei messaggi secondo informativa. Applicare la procedura diritti: risposta di norma entro un mese, verifica proporzionata identità, niente richiesta di password. Non modificare dati del registro senza titolo.
- [ ] Registrare le violazioni, contenere, valutare rischio e notificare al Garante quando necessario entro 72 ore dalla conoscenza ove possibile; comunicare all'interessato quando rischio elevato salvo eccezioni. Rivedere la DPIA a ogni cambio rilevante e consultare l'Autorità prima del trattamento se permane rischio elevato non mitigato.
- [ ] Test di staging con account di prova autorizzato: login, logout, consenso/revoca, lettura circolari, download e isolamento degli oggetti, orari della classe e preferenze. Verificare Privacy e Cookie dal sito dopo il deploy. Nessuna prova con account o documenti di altri utenti.

Il checklist deve essere chiuso dal titolare con evidenze, non semplicemente spuntato sulla base del codice. La presenza di un'informativa o una DPIA non equivale a certificazione di conformità.
