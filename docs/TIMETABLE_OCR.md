# Orario scolastico e OCR

La pagina `/orario` mostra la griglia settimanale della classe. L’app usa prima la propria cache; per un nuovo orario può analizzare un’immagine o un PDF caricato, una URL pubblica fornita dall’utente oppure l’immagine pubblica individuata dal profilo ClasseViva. Il parser normalizza i giorni, gli intervalli e le celle unite; il risultato viene salvato per l’utente.

## Configurazione provider

Le chiavi vanno nel file locale `config.php` o nell’ambiente del processo, mai nei commit. Il modulo supporta un provider compatibile con API OpenAI e Gemini nativo.

### Endpoint OpenAI-compatible

Il provider viene selezionato automaticamente se è configurato un endpoint. Nomi supportati per compatibilità:

```php
'frellmapi_link' => 'https://provider.example/v1',
'frellmapi_api_key' => 'chiave-segreta',
'ocr_provider' => 'auto',
'ocr_main_model' => 'auto',
'ocr_fallback_models' => [],
```

Sono supportati anche `freellmapi_link`, `ocr_api_base_url`, `FRELLMAPI_LINK`, `FRELLMAPI_API_KEY`, `OCR_API_BASE_URL`, `OCR_API_KEY`, `OCR_PROVIDER`, `OCR_MAIN_MODEL` e `FREELLM_API_KEY`. Il valore del modello deve essere supportato dal provider configurato.

### Gemini nativo

```php
'ocr_provider' => 'gemini',
'gemini_api_key' => 'chiave-segreta', // oppure GEMINI_API_KEY
'gemini_main_model' => 'modello-supportato',
'gemini_fallback_models' => [],
```

Il codice usa modelli predefiniti e fallback se non specificati; controllare `src/TimetableOcr.php` e la disponibilità attuale del proprio account prima del deploy. Il supporto al formato API non identifica chi gestisce un endpoint proxy: determinare destinatari, modelli effettivi, trasferimenti e conservazione dei documenti. Per un’app che può essere usata da minori, verificare anche i termini del provider e i requisiti d’età applicabili.

## Route

Gli endpoint richiedono una sessione ClasseMorta valida. Gli alias `/api/orario*` e `/api/timetable*` sono equivalenti.

| Route | Uso |
|---|---|
| `GET /api/timetable` | Legge l’orario salvato; può rinnovare una sorgente URL scaduta. `?refresh=1` forza un nuovo fetch della fonte salvata. |
| `GET /api/timetable/class` | Legge classe, orario e metadati salvati. |
| `POST /api/timetable/scan` | Riceve un file, Base64 o URL; `mode=list_classes` individua le classi senza salvare un nuovo orario. |
| `DELETE /api/timetable` | Elimina l’orario dell’utente. |
| `GET /api/school-info` | Recupera le informazioni scolastiche dal profilo ClasseViva. |
| `GET /api/timetable-image` | Cerca l’URL dell’immagine pubblica; accetta `school_code` e `class`, altrimenti usa il profilo. Alias: `/api/orario-image`. |

La scansione accetta `multipart/form-data` (`file`, massimo 10 MiB) oppure JSON (`image_base64` o `source_url`). Campi facoltativi: `mime_type`, `target_class`, `school_code`, `mode` (`extract` o `list_classes`) e `force`. Il body JSON è limitato a 14 MiB. I contenuti vengono verificati con magic bytes; i MIME accettati sono PNG, JPEG, WebP e PDF.

## Fonti remote e protezioni

Per `source_url` sono permessi HTTP e HTTPS, ma non host o indirizzi IP locali, privati o riservati. Gli IP pubblici risolti vengono fissati alla connessione per limitare DNS rebinding; i redirect sono gestiti manualmente, con rivalidazione a ogni hop e massimo 3 redirect. Il download remoto è limitato a 10 MiB. Questi controlli non attestano che il documento sia affidabile o adatto all’invio al provider OCR.

Non inviare documenti che contengono dati personali senza avere valutato la necessità, il destinatario e i termini applicabili. La chiave provider è gestita dal backend; non inserirla nella richiesta browser o nei log.

## Cache e persistenza

L’orario normalizzato e i metadati sono salvati in `timetables`. In modalità standard la tabella è SQLite (`data/classemorta.db`); con il layer SQL attivo viene usata la tabella MySQL condivisa. La chiave utente mantiene separati gli orari dei diversi account.

Il rinnovo predefinito è ogni 7 giorni, al lunedì alle 06:00 nel fuso `Europe/Rome` (configurabile con `timetable_cache_ttl_days`). Quando esiste una `source_url`, alla scadenza si riscarica la fonte e se ne confronta l’hash SHA-256; se il file è invariato non serve una nuova chiamata Vision. `?refresh=1` forza il fetch e può forzare una nuova estrazione anche se il file non è cambiato. Senza una `source_url` salvata, l’endpoint non può rigenerare l’orario da solo. L’estrazione può riutilizzare una cache con hash e classe corrispondenti.

## Esempi

```bash
# Legge l'orario dell'account autenticato
curl -b cookies.txt https://registro.example.org/api/timetable

# Analizza un PDF e seleziona la classe
curl -b cookies.txt -X POST https://registro.example.org/api/timetable/scan \
  -F "file=@orario.pdf" -F "target_class=4 BINF"

# Rileva le classi presenti senza salvare un orario
curl -b cookies.txt -X POST https://registro.example.org/api/timetable/scan \
  -F "file=@orario.pdf" -F "mode=list_classes"

# Analizza una fonte HTTPS pubblica
curl -b cookies.txt -X POST https://registro.example.org/api/timetable/scan \
  -H "Content-Type: application/json" \
  -d '{"source_url":"https://scuola.example/orario.pdf","target_class":"4 BINF"}'

# Elimina l'orario dell'utente
curl -b cookies.txt -X DELETE https://registro.example.org/api/timetable
```

Altri dettagli delle risposte API sono in [API.md](API.md); schema e persistenza in [DATABASE.md](DATABASE.md).
