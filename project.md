# ClasseMorta

**Client Python non ufficiale per ClasseViva**  
**Versione del progetto:** 0.1 — Specifica iniziale  
**Interfaccia attuale:** CLI (terminale)  
**Obiettivo futuro:** GUI completa basata sullo stesso motore Python

---

## 1. Visione del progetto

ClasseMorta nasce per offrire un client alternativo e completo per consultare le informazioni disponibili nel registro elettronico ClasseViva.

La prima fase sarà interamente da terminale. L'obiettivo non è realizzare un semplice visualizzatore di circolari, ma un'applicazione modulare che raccolga tutte le sezioni accessibili tramite le API e la libreria Python utilizzata dal progetto.

In una fase successiva verrà sviluppata una GUI, senza dover riscrivere la logica di accesso ai dati.

> ClasseMorta è un progetto indipendente e non ufficiale: non è affiliato a Spaggiari o a ClasseViva.

## 2. Funzionalità previste

Le funzionalità dipendono dagli endpoint effettivamente disponibili, dai permessi dell'account e dai servizi attivati dalla scuola. Ogni sezione dovrà mostrare chiaramente quando i dati non sono disponibili.

### 2.1 Dashboard

- Riepilogo delle informazioni principali.
- Ultimi voti registrati.
- Compiti in scadenza.
- Prossimi eventi in agenda.
- Ultime circolari pubblicate.
- Riepilogo di assenze e ritardi, se disponibile.
- Stato dell'ultimo aggiornamento dei dati.

### 2.2 Voti e valutazioni

- Elenco dei voti.
- Visualizzazione per materia.
- Data e tipologia della valutazione.
- Descrizione o argomento, se forniti.
- Calcolo delle medie come elaborazione locale, distinguendole dalle medie ufficiali.
- Filtri per materia, periodo e tipologia.
- Statistiche sull'andamento.

### 2.3 Agenda e calendario

- Eventi e appuntamenti scolastici.
- Verifiche e interrogazioni, se presenti.
- Visualizzazione per giorno e intervallo temporale.
- Filtri per categoria.
- Ricerca degli eventi.

### 2.4 Compiti

- Elenco delle assegnazioni.
- Materia e docente, quando disponibili.
- Data di assegnazione e scadenza.
- Descrizione completa.
- Filtri per materia e data.
- Evidenza dei compiti in scadenza.

### 2.5 Circolari e bacheca

- Elenco delle comunicazioni.
- Titolo, data, categoria e numero.
- Lettura del contenuto nel terminale.
- Ricerca e filtri.
- Download degli allegati.
- Salvataggio locale delle comunicazioni, quando possibile.

### 2.6 Didattica e materiali

- Consultazione dei materiali didattici.
- Elenco dei file condivisi.
- Download degli allegati disponibili.
- Organizzazione per materia o docente, se i dati lo consentono.

### 2.7 Lezioni e argomenti svolti

- Registro degli argomenti trattati.
- Data della lezione.
- Materia e docente.
- Filtri per periodo e materia.

### 2.8 Assenze, ritardi e uscite

- Consultazione delle assenze.
- Ritardi e uscite anticipate.
- Date e dettagli disponibili.
- Riepilogo delle ore o giornate, se fornito dal servizio.

### 2.9 Note

- Consultazione delle note visibili all'account.
- Data, materia e docente, se disponibili.
- Distinzione tra tipologie di annotazione quando prevista dall'API.

### 2.10 Materie e docenti

- Elenco delle materie.
- Informazioni sui docenti associate alle materie.
- Dati della classe e dell'anno scolastico, se disponibili.

### 2.11 Libri e documenti

- Libri di testo adottati, se disponibili.
- Documenti scolastici accessibili.
- Pagelle e schede di valutazione, se esposte dalle API.
- Download dei documenti consentiti.

### 2.12 Profilo e impostazioni

- Informazioni essenziali del profilo.
- Stato della sessione.
- Aggiornamento dei dati.
- Preferenze locali.
- Disconnessione.

## 3. Funzioni trasversali

- Ricerca globale nelle sezioni supportate.
- Filtri per data, materia e categoria.
- Download degli allegati.
- Esportazione dei dati in JSON e CSV, dove applicabile.
- Cache locale per ridurre le richieste ripetute.
- Aggiornamento manuale dei dati.
- Gestione centralizzata degli errori.
- Messaggi chiari quando una funzione non è supportata.
- Nessuna modifica ai dati del registro nella prima versione: il client sarà inizialmente in sola lettura.

## 4. Architettura del progetto

La logica di comunicazione con ClasseViva deve essere separata dall'interfaccia CLI. In questo modo sarà possibile sostituire il terminale con una GUI mantenendo gli stessi moduli.

```text
ClasseMorta/
│
├── main.py
├── requirements.txt
├── README.md
│
├── config/
│   └── settings.py
│
├── core/
│   ├── client.py
│   ├── auth.py
│   ├── cache.py
│   └── exceptions.py
│
├── modules/
│   ├── dashboard.py
│   ├── grades.py
│   ├── agenda.py
│   ├── homework.py
│   ├── noticeboard.py
│   ├── didactics.py
│   ├── lessons.py
│   ├── absences.py
│   ├── notes.py
│   ├── calendar.py
│   ├── subjects.py
│   ├── books.py
│   └── documents.py
│
├── cli/
│   ├── menu.py
│   ├── tables.py
│   └── colors.py
│
├── data/
│   └── .gitkeep
│
└── downloads/
    └── .gitkeep
```

La struttura è indicativa e potrà essere adattata quando saranno verificate le API effettivamente disponibili.
5. Tecnologie

    Python 3: linguaggio principale.

    Classeviva.py: wrapper Python per le API ClasseViva, da verificare funzione per funzione.

    Rich: possibile libreria per tabelle, pannelli, colori e menu CLI.

    SQLite o JSON: cache e preferenze locali, se necessarie.

    CSV e JSON: formati di esportazione.

Le dipendenze definitive saranno scelte durante l'implementazione, evitando pacchetti non necessari.
6. Sicurezza e privacy

    Non inserire credenziali nel codice sorgente.

    Non stampare la password nel terminale.

    Non salvare password o token in chiaro.

    Conservare localmente solo i dati strettamente necessari.

    Proteggere la cache e i file scaricati, soprattutto su computer condivisi.

    Non condividere log contenenti dati personali.

    Usare il client inizialmente in sola lettura.

    Non aggirare i permessi o le limitazioni dell'account.

7. Roadmap
Versione	Obiettivo
0.1	Struttura del progetto, autenticazione, dashboard e menu CLI
0.2	Voti, materie, medie e statistiche
0.3	Agenda, calendario e compiti
0.4	Circolari, didattica, materiali e download
0.5	Assenze, ritardi, note, lezioni e documenti
0.6	Ricerca globale, cache ed esportazioni
1.0	CLI completa e stabile
2.0	GUI basata sul motore Python già realizzato

Le versioni non implicano che ogni funzione sia già supportata dalle API: ogni modulo dovrà essere verificato con risposte reali e documentazione aggiornata.
8. Criteri di completamento

Una sezione sarà considerata completata quando:

    È stato individuato l'endpoint o il metodo corretto.

    La risposta è stata verificata senza esporre credenziali o dati personali.

    I campi sono interpretati correttamente.

    I dati sono mostrati in modo leggibile.

    Gli errori e l'assenza di dati sono gestiti.

    Sono presenti controlli per evitare di confondere dati mancanti con valori vuoti.

    Il modulo può essere riutilizzato da una futura GUI.

9. Stato attuale

    ☑

    Connessione iniziale alla libreria Classeviva.py verificata.
    ☑

    Recupero della bacheca verificato.
    ☑

    Lettura di alcune comunicazioni verificata.
    □

    Mappatura completa dei campi restituiti dalle API.
    □

    Architettura modulare definitiva.
    □

    Dashboard.
    □

    Moduli voti, agenda e compiti.
    □

    Restanti moduli.
    □

    Test e gestione degli errori.
    □

    GUI.