# Documentazione ClasseMorta

ClasseMorta è un client web PHP per consultare i dati scolastici di ClasseViva e gestire funzionalità locali come preferenze, orari OCR e To-Do.

## Guide

- [Installazione e configurazione](INSTALL.md)
- [Panoramica del progetto](Project.md)
- [Architettura](ARCHITECTURE.md)
- [Riferimento API](API.md)
- [Database e persistenza](DATABASE.md)
- [Sicurezza](SECURITY.md)
- [Orario scolastico e OCR](TIMETABLE_OCR.md)
- [Client PHP ClasseViva](classeviva-client.md)
- [Helper PHP](helpers.md)

## Struttura

```text
index.php, router.php       front controller e router di sviluppo
config.example.php          valori di configurazione di esempio
src/                        logica PHP, route e integrazioni
templates/                  viste HTML e layout condiviso
static/                     CSS, JavaScript e immagini
data/                       SQLite e chiave locale (non versionati)
docs/                       guide tecniche
tests/                      test PHP e JavaScript
```
