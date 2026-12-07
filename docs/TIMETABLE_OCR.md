# OCR Orario Scolastico (PHP + Gemini Vision API)

Modulo PHP puro (zero dipendenze esterne, solo estensioni `curl`, `json`, `pdo_sqlite`, `openssl`) per estrarre l'orario settimanale da immagini (`PNG`, `JPEG`, `WebP`) o `PDF` (incluse circolari/fascicoli multi-classe) e mantenerlo in cache settimanale su SQLite.

## 1. Configurazione in `config.php`

Aggiungi o verifica queste chiavi in `config.php` sul server (fuori dal repository Git):

```php
// --- OCR Orario (Gemini Vision API) ---
'gemini_api_key' => 'LA_TUA_CHIAVE_GEMINI', // oppure variabile d'ambiente GEMINI_API_KEY
'gemini_main_model' => 'gemini-3.8-flash',
'gemini_fallback_models' => [
    'gemini-3.5-flash-lite',
    'gemini-3.6-flash',
    'gemini-2.5-flash',
],
'timetable_cache_ttl_days' => 7, // 7 = scadenza automatica al lunedì alle 06:00 Europe/Rome
```

> Non committare mai `config.php` o la chiave `gemini_api_key` nel repository.

## 2. Architettura e Cache Settimanale

1. **Tabella SQLite `timetables`** (`src/Database.php`):
   - Salva l'orario normalizzato (`timetable_json`) associato a ciascun `user_id`, insieme a `school_code`, `class_name`, `source_type` (`upload` o `url`), `source_url`, `source_hash` (SHA-256), `model_used`, `last_scanned_at`, `next_scan_after`.
2. **Rinnovo settimanale al lunedì mattina**:
   - Con `timetable_cache_ttl_days = 7`, `next_scan_after` viene impostato al prossimo **lunedì alle 06:00 (`Europe/Rome`)**.
   - Se l'utente ha configurato un `source_url` e la cache settimanale è scaduta, `GET /api/timetable` scarica il file dall'URL e ne confronta l'hash SHA-256:
     - **Hash identico**: rinnova `next_scan_after` alla settimana successiva **senza chiamare Gemini**.
     - **Hash diverso** (o `?refresh=1`): esegue la nuova estrazione Gemini e aggiorna la riga.
3. **Deduplicazione condivisa per classe (`source_hash`)**:
   - Se più studenti della stessa classe scansionano lo stesso PDF/immagine (stesso SHA-256 e stessa `class_name`) nella stessa settimana, il sistema riusa il JSON già estratto in cache senza ripetere la chiamata API.

## 3. Normalizzazione dei dati (`src/TimetableOcr.php`)

- Canonizza i giorni italiani (`lun`, `lunedi`, ecc. → `Lunedì`..`Sabato`).
- Filtra eventuali caselle di `Ricreazione`, `Intervallo` o `Pausa pranzo`.
- Ricostruisce le fasce orarie reali della scuola dall'orario estratto (con fallback per fasce mancanti).
- Splitta automaticamente le **celle unite verticalmente / ore doppie o triple** (`durata > 65 min`) in singole ore consecutive con stessi docenti, materia e aula.
- Pulisce i codici aula e normalizza `docenti` e flag `is_lab`.

## 4. Sicurezza

- **Validazione MIME tramite magic bytes**: accetta solo `PNG`, `JPEG`, `WebP` e `PDF`, fino a **10 MB**.
- **Protezione SSRF per `source_url`**: consente solo `http://` / `https://`, risolve gli IP dell'host e blocca IP privati, loopback (`127.0.0.1`, `localhost`), link-local (`169.254.169.254`) e intervalli riservati, inclusi gli hop di redirect (massimo 3).
- **CSP e autenticazione**: `/orario` e `/api/timetable*` richiedono sessione valida (`require_auth()`); tutti gli script inline usano il `nonce` CSP.

## 5. Esempi `curl`

```bash
# Recupera orario salvato (con check settimanale automatico se ha source_url)
curl -b cookies.txt https://classemorta.netsons.org/api/timetable

# Rileva tutte le classi presenti in un PDF multi-classe
curl -b cookies.txt -X POST https://classemorta.netsons.org/api/timetable/scan \
  -F "file=@orario_istituto.pdf" \
  -F "mode=list_classes"

# Estrai e salva da file locale per una classe specifica
curl -b cookies.txt -X POST https://classemorta.netsons.org/api/timetable/scan \
  -F "file=@orario_4_BINF.png" \
  -F "target_class=4 BINF"

# Estrai e salva da URL pubblico scuola (JSON)
curl -b cookies.txt -X POST https://classemorta.netsons.org/api/timetable/scan \
  -H "Content-Type: application/json" \
  -d '{"source_url":"https://scuola.edu.it/orario/4BINF.pdf","target_class":"4 BINF","school_code":"PGIT00000"}'

# Elimina l'orario salvato per l'utente corrente
curl -b cookies.txt -X DELETE https://classemorta.netsons.org/api/timetable
```
