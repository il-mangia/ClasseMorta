# ClasseMorta per Android

[Progetto](../../README.md) · [Documentazione web](../Web/index.md)

L’app usa il registro di ClasseMorta su [Netsons](https://classemorta.netsons.org/). Richiede Android 8 o successivo. Accedi con le credenziali ClasseViva. Con **Mantieni l’accesso**, Android Keystore protegge la chiave che cifra i dati salvati per rinnovare la sessione. **Esci** rimuove le credenziali locali e annulla gli avvisi programmati.

## Preparare la giornata

Configura [l’orario della classe](../Web/TIMETABLE_OCR.md) sul sito e apri **Orario** nell’app. Dalle iniziali in alto a destra scegli **Scuola**, poi la regione o la provincia autonoma. Senza questa scelta si applicano le festività nazionali, le domeniche e i giorni senza lezioni nell’orario disponibile.

La **To-do list** della dashboard raccoglie le attività personali. Le attività si sincronizzano col sito e puoi lasciarle senza data. Le attività completate o scadute spariscono dalla lista attiva.

In **Agenda → Compiti** tocca la casella accanto alla consegna. Il titolo viene barrato e puoi togliere la spunta in qualsiasi momento. La scelta resta sul telefono fino al logout e non modifica il registro. I compiti completati escono dal conteggio degli impegni pesanti.

- **Prossima ora** cerca la prima lezione utile della materia, saltando i giorni di chiusura. La scadenza assegnata dal docente rimane quella ufficiale anche se l’ora successiva cade più tardi. Se i nomi delle materie non corrispondono, il compito rimane visibile senza abbinamento.
- **Domani pronto** filtra le attività con scadenza domani e mostra materie, aule e indicazioni sui materiali presenti negli eventi. Verifica le consegne del docente per sapere quali libri o file servono.
- **Impegni pesanti** compare da due impegni nello stesso giorno. L’app riconosce parole come “verifica” o “interrogazione” e considera la spunta **Attività pesante** delle attività personali. Il riconoscimento automatico può sbagliare.
- **Orario** mostra anche l’ultimo argomento disponibile vicino alla prossima ora della materia. Il **Diario** mostra il docente associato a ciascun voto quando il registro lo comunica. Qui trovi anche assenze, lezioni, materiali e note. In **Bacheca** puoi leggere gli allegati e confermare la lettura delle circolari.

## Agenda e privacy

<img src="assets/agenda.png" width="340" alt="Agenda mensile con i pulsanti Collega calendario e Evento">

In **Agenda** premi **Collega calendario** e consenti la lettura. ClasseMorta legge sul telefono titolo e orari degli eventi dei calendari visibili, comprese le ricorrenze. I dati personali restano sul dispositivo e non entrano nel calcolo del carico scolastico. **Nascondi personali** interrompe la lettura. Puoi revocare il permesso dalle impostazioni Android.

Seleziona un giorno e usa **＋ Evento** per aprire il calendario Android. Scegli titolo, orario e calendario di destinazione e conferma il salvataggio. La sincronizzazione segue le impostazioni del calendario scelto.

## Avvisi e chiusure

<img src="assets/settings.png" width="310" alt="Impostazioni con regione della scuola e orario delle attività">

Apri il profilo e abilita le notifiche Android. Per ricevere avvisi puntuali autorizza anche sveglie e promemoria, se il telefono lo richiede. Per gli aggiornamenti in background dopo la chiusura del processo usa **Mantieni l’accesso**.

| Avviso | Quando arriva |
| --- | --- |
| Ora successiva | Dieci minuti prima del termine della lezione se ne segue un’altra nello stesso giorno |
| To-do per domani | All’ora scelta nel profilo se risultano attività personali aperte per domani. Inizialmente disattivato |
| Voti e circolari | Controlli previsti ogni cinque minuti con rete disponibile |
| Note | Controlli previsti ogni quindici minuti |

I controlli possono slittare con il risparmio energetico o senza rete. L’app calcola gli orari nel fuso di Roma. Il test manuale da dieci secondi usa dati di esempio anche a scuola chiusa.

Nei giorni di chiusura gli avvisi automatici sono sospesi, compreso quello serale. Da tre giorni consecutivi di pausa la dashboard mostra il conto alla rovescia. La regione di default è **Solo festività nazionali**. L’app aggiorna settimanalmente la copia locale da [OpenHolidays](https://www.openholidaysapi.org/en/) e integra per le scuole secondarie le date regionali [2026/27 di Tuttitalia](https://www.tuttitalia.it/scuole/calendario-scolastico-2026-2027/). Il servizio riceve paese, eventuale regione e intervallo di date. La copertura futura dipende dai dati pubblicati. Patroni, adattamenti di istituto, scioperi e chiusure straordinarie potrebbero mancare.

## Compilazione

Apri la cartella [Mobile](../../Mobile) in Android Studio e installa Android SDK 34. Con il JDK di Android Studio configurato, da PowerShell nella cartella Mobile esegui

```powershell
.\gradlew.bat :app:assembleDebug :app:testDebugUnitTest :app:lintDebug
adb install -r app/build/outputs/apk/debug/app-debug.apk
```

Per aggiornare un’installazione esistente serve la stessa firma. Usa schermate prive di nomi, iniziali, voti, aule e testi del registro quando condividi una segnalazione.
