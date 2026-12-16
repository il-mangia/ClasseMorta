# OCR Orario Scolastico (PHP + FreeLLMAPI / Gemini Vision)

> **Configurazione del servizio pubblico.** Le opzioni descritte qui sono compatibilità del codice, da verificare prima di attivarle in produzione. Per un sito rivolto o accessibile con probabilità a minorenni si applicano i [limiti di età dei termini di Gemini API](https://ai.google.dev/gemini-api/terms#age-requirements). Un endpoint compatibile con OpenAI identifica il formato delle richieste, non il fornitore finale. Prima di configurare un intermediario, identificare chi riceve i documenti, i modelli effettivi, i trasferimenti, i tempi di conservazione e le condizioni applicabili ai minori.

Modulo PHP puro (zero dipendenze esterne, solo estensioni `curl`, `json`, `pdo_sqlite`, `openssl`) per estrarre l'orario settimanale da immagini (`PNG`, `JPEG`, `WebP`) o `PDF` (incluse circolari/fascicoli multi-classe) e mantenerlo in cache settimanale su SQLite.

Supporta **due modalità di backend Vision**, selezionabili da `config.php`:
1. **FreeLLMAPI / OpenAI-compatible** (`/v1/chat/completions` con host e chiave Bearer unificata)
2. **Google Gemini Vision API nativa** (`generateContent` con JSON Schema nativo)

---

## 1. Configurazione in `config.php`

Aggiungi le chiavi nel `config.php` sul server (fuori dal repository Git).

### Opzione A — FreeLLMAPI / Proxy OpenAI-style (host e chiave unificati)

Con `ocr_provider => 'auto'` (default), basta impostare `frellmapi_link` e `frellmapi_api_key` perché il modulo usi automaticamente FreeLLMAPI con il modello `auto`:

```php
// --- OCR Orario (FreeLLMAPI / OpenAI-compatible) ---
'frellmapi_link' => 'HOSTFREELLMAPI', // es. 'https://tuo-host/v1' oppure '127.0.0.1/v1'
'frellmapi_api_key' => 'LA_TUA_CHIAVE',
// Opzionali:
// 'ocr_provider' => 'auto',        // 'auto', 'openai' (freellmapi) oppure 'gemini'
// 'ocr_main_model' => 'auto',      // default 'auto' (usa il routing automatico FreeLLMAPI)
// 'ocr_fallback_models' => [],
'timetable_cache_ttl_days' => 7,    // 7 = scadenza automatica al lunedì alle 06:00 Europe/Rome
```

> Sono supportati anche gli alias `freellmapi_link` / `freellmapi_api_key`, `ocr_api_base_url` / `ocr_api_key`, e le variabili d'ambiente `FRELLMAPI_LINK`, `FRELLMAPI_API_KEY`, `OCR_PROVIDER`, `OCR_API_BASE_URL`, `OCR_API_KEY`, `OCR_MAIN_MODEL`.

### Opzione B — Gemini Vision API diretta

Se `frellmapi_link` / `ocr_api_base_url` non è impostato (oppure `ocr_provider => 'gemini'`), usa l'endpoint diretto di Google:

```php
// --- OCR Orario (Gemini Vision API nativa) ---
'ocr_provider' => 'gemini',
'gemini_api_key' => 'LA_TUA_CHIAVE_GEMINI', // oppure variabile d'ambiente GEMINI_API_KEY
'gemini_main_model' => 'gemini-3.8-flash',
'gemini_fallback_models' => [
    'gemini-3.5-flash-lite',
    'gemini-4-hydrogen',
    'gemini-3.6-flash',
],
'timetable_cache_ttl_days' => 7,
```

> Non committare mai `config.php` o le chiavi API nel repository.

---

## 2. Modelli Vision consigliati (2026)

Per estrarre griglie orarie scolastiche (celle unite, colori, sigle aule) servono modelli **multimodali Vision** (non solo testo):

- **Gemini 3.8 Flash / Gemini 3.5 Flash-Lite** *(Google AI Studio / FreeLLMAPI)*: affidabilità più alta su tabelle dense e supporto nativo anche per **PDF multi-pagina**.
- **Qwen3-VL** *(OpenRouter / Ollama / provider open-weight)*: punto di riferimento open-weight per OCR strutturato e griglie multi-colonna.
- **Llama 4 Scout** *(Groq / OpenRouter / NVIDIA NIM)*: architettura multimodale nativa veloce per immagini PNG/JPG.
- **PaddleOCR-VL-1.6 / MinerU2.5-Pro / OCRia-1**: modelli compatti specializzati esclusivamente su parsing documentale e tabelle, ottimi se self-hostati in locale.

> Nota sui **PDF** con proxy OpenAI-style: se un modello open-weight dietro FreeLLMAPI non accetta PDF diretti (HTTP 400), conviene caricare uno screenshot `PNG`/`JPG` dell'orario da una fonte scolastica approvata.

---

## 3. Architettura e Cache Settimanale

1. **Tabella SQLite `timetables`** (`src/Database.php`):
   - Salva l'orario normalizzato (`timetable_json`) associato a ciascun `user_id`, insieme a `school_code`, `class_name`, `source_type` (`upload` o `url`), `source_url`, `source_hash` (SHA-256), `model_used`, `last_scanned_at`, `next_scan_after`.
2. **Rinnovo settimanale al lunedì mattina**:
   - Con `timetable_cache_ttl_days = 7`, `next_scan_after` viene impostato al prossimo **lunedì alle 06:00 (`Europe/Rome`)**.
   - Se l'utente ha configurato un `source_url` e la cache settimanale è scaduta, `GET /api/timetable` scarica il file dall'URL e ne confronta l'hash SHA-256:
     - **Hash identico**: rinnova `next_scan_after` alla settimana successiva **senza chiamare il modello Vision**.
     - **Hash diverso** (o `?refresh=1`): esegue la nuova estrazione e aggiorna la riga.
3. **Deduplicazione condivisa per classe (`source_hash`)**:
   - Se più studenti della stessa classe scansionano lo stesso PDF/immagine (stesso SHA-256 e stessa `class_name`) nella stessa settimana, il sistema riusa il JSON già estratto in cache senza ripetere la chiamata API.

---

## 4. Normalizzazione e Sicurezza (`src/TimetableOcr.php`)

- Canonizza i giorni italiani (`lun`, `lunedi`, ecc. → `Lunedì`..`Sabato`) e filtra `Ricreazione` / `Intervallo` / `Pausa pranzo`.
- Ricostruisce le fasce orarie reali della scuola dall'orario estratto e splitta le **celle unite verticalmente / ore doppie o triple** (`durata > 65 min`).
- Pulisce i codici aula e normalizza `docenti` e flag `is_lab`.
- **Validazione MIME tramite magic bytes**: accetta solo `PNG`, `JPEG`, `WebP` e `PDF`, fino a **10 MB**.
- **Protezione SSRF per `source_url`**: consente solo `http://` / `https://`, risolve gli IP dell'host e blocca IP privati, loopback (`127.0.0.1`, `localhost`), link-local (`169.254.169.254`) e intervalli riservati, inclusi gli hop di redirect (massimo 3).
- **CSP e autenticazione**: `/orario` e `/api/timetable*` richiedono sessione valida (`require_auth()`); tutti gli script inline usano il `nonce` CSP.

---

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
