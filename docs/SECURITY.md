# Sicurezza e privacy

## Sessioni

Il cookie `cm_session` contiene un identificatore opaco generato dal server.
È `HttpOnly`, `SameSite=Lax` e `Secure` per impostazione predefinita. Il
server associa l'identificatore a un utente locale e a un client ClasseViva
dedicato. La durata massima è di 8 ore, oppure 7 giorni con «Ricordami».
Il logout revoca la sessione del browser. Un riavvio richiede un nuovo login.

Tutti i metodi di scrittura verificano l'origine. Un client API che effettua
richieste manuali deve inviare `Origin` con l'origine configurata
dell'applicazione. I tentativi di login sono limitati per indirizzo e account.

## Dati

SQLite conserva gli identificativi locali e le attività personali. Le
credenziali vengono passate al client ClasseViva e rimangono in memoria per
la sessione. Le risposte dinamiche usano `Cache-Control: no-store`. Voti,
compiti e assenze vengono letti da ClasseViva. L'apertura di una circolare può
aggiornare il suo stato di lettura sul registro.

## Interfaccia e deploy

Gli script e i fogli di stile sono serviti dall'applicazione. La policy CSP
richiede un nonce per gli script inline e consente `unsafe-eval` per
l'interprete di espressioni di Alpine. Le versioni delle dipendenze dirette
sono fissate nei manifest; le dipendenze transitive dipendono dalla
risoluzione dei gestori di pacchetti.

Per HTTPS, configurazione del proxy e vincoli del singolo processo WSGI,
vedi [Installazione](INSTALL.md).
